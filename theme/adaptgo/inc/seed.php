<?php
/**
 * Автонаполнение сайта контентом из вёрстки.
 *
 * Запускается само при заходе администратора в админку, если версия наполнения в теме
 * новее записанной в базе (опция adaptgo_seed_version). Повторный запуск ничего не дублирует:
 * страницы, рубрики, меню, картинки ищутся перед созданием, а поля заполняются ТОЛЬКО если пустые —
 * то, что поправили руками в админке, не перезаписывается.
 *
 * Чтобы прогнать заново: поднять ADAPTGO_SEED_VERSION (или удалить опцию adaptgo_seed_version).
 */
defined('ABSPATH') || exit;

const ADAPTGO_SEED_VERSION = 1;

add_action('admin_init', function () {
    if (wp_doing_ajax() || !current_user_can('manage_options')) {
        return;
    }
    if ((int) get_option('adaptgo_seed_version', 0) >= ADAPTGO_SEED_VERSION) {
        return;
    }
    if (!function_exists('update_field') || !taxonomy_exists('product_cat')) {
        return; // ждём ACF Pro и WooCommerce
    }
    if (get_transient('adaptgo_seed_lock')) {
        return;
    }
    set_transient('adaptgo_seed_lock', 1, 5 * MINUTE_IN_SECONDS);

    @set_time_limit(300);
    $log = adaptgo_seed_run();

    update_option('adaptgo_seed_version', ADAPTGO_SEED_VERSION, false);
    delete_transient('adaptgo_seed_lock');
    set_transient('adaptgo_seed_log', $log, HOUR_IN_SECONDS);
});

add_action('admin_notices', function () {
    $log = get_transient('adaptgo_seed_log');
    if (!$log || !current_user_can('manage_options')) {
        return;
    }
    delete_transient('adaptgo_seed_log');
    echo '<div class="notice notice-success is-dismissible"><p><strong>AdaptGo: сайт наполнен контентом из макета.</strong></p><ul style="list-style:disc;margin-left:20px">';
    foreach ($log as $line) {
        echo '<li>' . esc_html($line) . '</li>';
    }
    echo '</ul></div>';
});

/* ------------------------------------------------------------------ */

function adaptgo_seed_run(): array
{
    $log = [];
    $pages = adaptgo_seed_pages($log);
    $terms = adaptgo_seed_categories($log);
    adaptgo_seed_menu($pages, $log);
    adaptgo_seed_options($log);
    adaptgo_seed_home($pages['home'], $terms, $log);
    flush_rewrite_rules(false);
    return $log ?: ['Всё уже было на месте, ничего не менял.'];
}

/** Картинка из темы → медиатека (один раз; повторно находится по метке). */
function adaptgo_seed_media(string $rel, string $title = ''): int
{
    $found = get_posts([
        'post_type'   => 'attachment',
        'post_status' => 'inherit',
        'numberposts' => 1,
        'fields'      => 'ids',
        'meta_key'    => '_adaptgo_seed_src',
        'meta_value'  => $rel,
    ]);
    if ($found) {
        return (int) $found[0];
    }

    $src = ADAPTGO_DIR . '/assets/img/' . $rel;
    if (!is_readable($src)) {
        return 0;
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $tmp = wp_tempnam(basename($src));
    copy($src, $tmp);
    $id = media_handle_sideload(['name' => basename($src), 'tmp_name' => $tmp], 0, $title);
    if (is_wp_error($id)) {
        @unlink($tmp);
        return 0;
    }
    update_post_meta($id, '_adaptgo_seed_src', $rel);
    if ($title) {
        update_post_meta($id, '_wp_attachment_image_alt', $title);
    }
    return (int) $id;
}

/** Ссылка для поля ACF «Ссылка». */
function adaptgo_seed_link(string $title, string $url): array
{
    return ['title' => $title, 'url' => $url, 'target' => ''];
}

/** Заполнить поле, только если оно пустое. */
function adaptgo_seed_field(string $name, $value, $post_id, array &$filled): void
{
    $current = get_field($name, $post_id, false);
    if ($current !== null && $current !== '' && $current !== false && $current !== [] && $current !== '0') {
        return;
    }
    update_field('field_ag_' . $name, $value, $post_id);
    $filled[] = $name;
}

/* ---------- Страницы ---------- */

function adaptgo_seed_pages(array &$log): array
{
    $list = [
        'home'     => 'Главная',
        'about'    => 'О нас',
        'contacts' => 'Контакты',
        'delivery' => 'Услуги по доставке и сборке',
        'payment'  => 'Оплата',
    ];
    $ids = [];
    foreach ($list as $slug => $title) {
        $page = get_page_by_path($slug);
        if ($page) {
            $ids[$slug] = $page->ID;
            continue;
        }
        $ids[$slug] = wp_insert_post([
            'post_type'   => 'page',
            'post_status' => 'publish',
            'post_title'  => $title,
            'post_name'   => $slug,
        ]);
        $log[] = "Создана страница «{$title}»";
    }

    if (get_option('show_on_front') !== 'page' || (int) get_option('page_on_front') !== (int) $ids['home']) {
        update_option('show_on_front', 'page');
        update_option('page_on_front', (int) $ids['home']);
        $log[] = 'Страница «Главная» назначена главной';
    }
    return $ids;
}

/* ---------- Рубрики товаров ---------- */

function adaptgo_seed_categories(array &$log): array
{
    $list = [
        'Товары для слабовидящих'                               => 'categories/visually-impaired.jpg',
        'ТСР — региональный перечень Нижегородской области'     => 'categories/regional-list.jpg',
        'Кресло-коляски с ручным приводом'                      => 'categories/wheelchairs-manual.jpg',
        'Кресло-коляски с дополнительными поддержками (ДЦП)'    => 'categories/wheelchairs-cp.jpg',
        'Кресло-коляски активного типа'                         => 'categories/wheelchairs-active.jpg',
        'Кресло-коляски с электроприводом'                      => 'categories/wheelchairs-electric.jpg',
        'Трости и костыли'                                      => 'categories/canes-crutches.jpg',
        'Функциональные опоры, вертикализаторы'                 => 'categories/standing-frames.jpg',
        'Ортопедические изделия'                                => 'categories/orthopedic.png',
        'Коляски и стулья с санитарным оснащением'              => 'categories/sanitary-chairs.jpg',
        'Ходунки, роллаторы'                                    => 'categories/walkers.jpg',
        'Обувь'                                                 => 'categories/shoes.png',
    ];
    $ids = [];
    foreach ($list as $name => $img) {
        $term = get_term_by('name', $name, 'product_cat');
        if (!$term) {
            $res = wp_insert_term($name, 'product_cat');
            if (is_wp_error($res)) {
                continue;
            }
            $term_id = (int) $res['term_id'];
            $log[] = "Создана категория «{$name}»";
        } else {
            $term_id = (int) $term->term_id;
        }
        if (!get_term_meta($term_id, 'thumbnail_id', true) && ($att = adaptgo_seed_media($img, $name))) {
            update_term_meta($term_id, 'thumbnail_id', $att);
        }
        $ids[] = $term_id;
    }
    return $ids;
}

/* ---------- Меню ---------- */

function adaptgo_seed_menu(array $pages, array &$log): void
{
    $locations = get_theme_mod('nav_menu_locations', []);
    if (!empty($locations['header']) && wp_get_nav_menu_object($locations['header'])) {
        return;
    }

    $menu = wp_get_nav_menu_object('Главное меню');
    $menu_id = $menu ? $menu->term_id : wp_create_nav_menu('Главное меню');
    if (is_wp_error($menu_id)) {
        return;
    }

    if (!$menu || !wp_get_nav_menu_items($menu_id)) {
        $shop = function_exists('wc_get_page_id') ? (int) wc_get_page_id('shop') : 0;
        $items = [
            ['Каталог', 'page', $shop],
            ['Популярные товары', 'custom', home_url('/#popular')],
            ['Помощь в выборе', 'custom', home_url('/#assistant')],
            ['Электронный сертификат', 'custom', '#'],
            ['Оплата и доставка', 'page', $pages['delivery']],
            ['Услуги', 'custom', get_permalink($pages['about']) . '#services'],
            ['О магазине', 'page', $pages['about']],
            ['Контакты', 'page', $pages['contacts']],
        ];
        foreach ($items as $pos => [$title, $type, $target]) {
            $data = ['menu-item-title' => $title, 'menu-item-status' => 'publish', 'menu-item-position' => $pos + 1];
            if ($type === 'page' && $target > 0) {
                $data += ['menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $target];
            } else {
                $data += ['menu-item-type' => 'custom', 'menu-item-url' => is_string($target) ? $target : '#'];
            }
            wp_update_nav_menu_item($menu_id, 0, $data);
        }
        $log[] = 'Создано «Главное меню»';
    }

    $locations['header'] = $menu_id;
    set_theme_mod('nav_menu_locations', $locations);
    $log[] = 'Меню назначено в шапку';
}

/* ---------- Настройки сайта ---------- */

function adaptgo_seed_options(array &$log): void
{
    $filled = [];
    adaptgo_seed_field('phone', '8 (831) 212-90-50', 'option', $filled);
    adaptgo_seed_field('messengers', 'WhatsApp, Telegram: +7 906 352 20 60', 'option', $filled);
    adaptgo_seed_field('tagline', 'Интернет-магазин технических средств реабилитации', 'option', $filled);
    adaptgo_seed_field('footer_about', 'Интернет-магазин технических средств реабилитации.', 'option', $filled);
    if ($filled) {
        $log[] = 'Заполнены «Настройки сайта»: ' . implode(', ', $filled);
    }
}

/* ---------- Главная ---------- */

function adaptgo_seed_home(int $home, array $terms, array &$log): void
{
    $catalog  = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
    $contacts = get_permalink(get_page_by_path('contacts'));
    $delivery = get_permalink(get_page_by_path('delivery'));
    $about    = get_permalink(get_page_by_path('about'));
    $f = [];

    adaptgo_seed_field('hero_slides', [
        [
            'badge'         => 'Акция до 31 декабря',
            'title'         => 'Скидка до 6 500 ₽ на вертикализатор RTX18',
            'text'          => '5 000 ₽ на 1 и 2 размер, 6 500 ₽ на 3 размер. Доставка и сборка по Нижнему Новгороду и области.',
            'btn_primary'   => adaptgo_seed_link('Подробнее об акции', $catalog),
            'btn_secondary' => adaptgo_seed_link('Задать вопрос', $contacts . '#feedback'),
            'media'         => 'image',
            'image'         => adaptgo_seed_media('hero/rtx18.png', 'Вертикализатор RTX18'),
            'steps'         => '',
        ],
        [
            'badge'         => 'Электронный сертификат',
            'title'         => 'Приобретение ТСР по электронному сертификату',
            'text'          => 'Узнайте, какие средства реабилитации можно приобрести по электронному сертификату и как оформить покупку в AdaptGo.',
            'btn_primary'   => adaptgo_seed_link('Подробнее', '#'),
            'btn_secondary' => '',
            'media'         => 'cert',
            'image'         => '',
            'steps'         => '',
        ],
        [
            'badge'         => 'Маркетплейс б/у',
            'title'         => 'Маркетплейс б/у ТСР',
            'text'          => 'Продайте средство реабилитации, которое больше не нужно, или найдите подходящее среди объявлений других пользователей.',
            'btn_primary'   => adaptgo_seed_link('Разместить объявление', '#'),
            'btn_secondary' => adaptgo_seed_link('Смотреть объявления', '#'),
            'media'         => 'steps',
            'image'         => '',
            'steps'         => "Разместите объявление\nПроверка объявления\nДоговоритесь о сделке",
        ],
    ], $home, $f);

    adaptgo_seed_field('benefits', [
        ['title' => 'Большой каталог ТСР', 'text' => 'Все направления в одном месте', 'url' => $catalog],
        ['title' => 'Помощь с подбором', 'text' => 'Разберёмся в характеристиках', 'url' => '#assistant'],
        ['title' => 'Электронный сертификат', 'text' => 'Приобретение ТСР по сертификату', 'url' => '#cert'],
    ], $home, $f);

    adaptgo_seed_field('catalog_title', 'Каталог', $home, $f);
    adaptgo_seed_field('catalog_terms', $terms, $home, $f);
    adaptgo_seed_field('popular_title', 'Популярные товары', $home, $f);

    adaptgo_seed_field('cert_title', 'Приобретение ТСР по электронному сертификату', $home, $f);
    adaptgo_seed_field('cert_text', 'Узнайте, какие средства реабилитации можно приобрести по электронному сертификату и как оформить покупку в AdaptGo.', $home, $f);
    adaptgo_seed_field('cert_link', adaptgo_seed_link('Подробнее', '#'), $home, $f);

    adaptgo_seed_field('assistant_title', 'Не знаете, что выбрать?', $home, $f);
    adaptgo_seed_field('assistant_text', 'ИИ-консультант поможет разобраться в ассортименте, сравнить модели и найти подходящие варианты. Просто задайте свой вопрос.', $home, $f);
    adaptgo_seed_field('assistant_link', adaptgo_seed_link('Начать диалог', '#'), $home, $f);

    adaptgo_seed_field('services_title', 'Услуги AdaptGo', $home, $f);
    adaptgo_seed_field('services', [
        ['title' => 'Индивидуальный подбор ТСР', 'text' => 'Подбор оборудования с учётом размеров и потребностей пользователя.', 'link' => adaptgo_seed_link('Связаться с нами', $contacts)],
        ['title' => 'Прокат оборудования', 'text' => 'Средства реабилитации во временное пользование.', 'link' => adaptgo_seed_link('Подробнее', '#')],
        ['title' => 'Ремонт и обслуживание', 'text' => 'Сервисная поддержка технических средств реабилитации.', 'link' => adaptgo_seed_link('Связаться с нами', $contacts)],
        ['title' => 'Помощь с документами', 'text' => 'Консультации по ИПРА и электронному сертификату.', 'link' => adaptgo_seed_link('Подробнее', '#')],
        ['title' => 'Доставка и сборка', 'text' => 'Сборка и наладка приобретённого оборудования.', 'link' => adaptgo_seed_link('Подробнее', $delivery)],
        ['title' => 'Настройка оборудования', 'text' => 'Индивидуальная настройка ТСР под пользователя.', 'link' => adaptgo_seed_link('Связаться с нами', $contacts)],
    ], $home, $f);

    $brands = [];
    foreach (['Ortonica' => 'ortonica', 'Caterwil' => 'caterwil', 'Vermeiren' => 'vermeiren', 'Meyra' => 'meyra', 'Remedica' => 'remedica', 'Rebotec' => 'rebotec'] as $name => $file) {
        $brands[] = ['logo' => adaptgo_seed_media("brand/{$file}.png", $name), 'name' => $name, 'url' => $catalog];
    }
    adaptgo_seed_field('brands_title', 'Производители', $home, $f);
    adaptgo_seed_field('brands', $brands, $home, $f);

    adaptgo_seed_field('market_title', 'Маркетплейс б/у ТСР', $home, $f);
    adaptgo_seed_field('market_text', 'Продайте средство реабилитации, которое больше не нужно, или найдите подходящее среди объявлений других пользователей. Объявления размещают сами люди.', $home, $f);
    adaptgo_seed_field('market_link_primary', adaptgo_seed_link('Разместить объявление', '#'), $home, $f);
    adaptgo_seed_field('market_link_secondary', adaptgo_seed_link('Смотреть объявления', '#'), $home, $f);
    adaptgo_seed_field('market_steps', "Разместите объявление\nПроверка объявления\nДоговоритесь о сделке", $home, $f);

    adaptgo_seed_field('articles_title', 'Полезные материалы', $home, $f);

    adaptgo_seed_field('faq_title', 'Частые вопросы', $home, $f);
    adaptgo_seed_field('faq_text', 'Нужна помощь с конкретной моделью? Задайте вопрос через консультанта или свяжитесь с магазином.', $home, $f);
    adaptgo_seed_field('faq_link', adaptgo_seed_link('Задать вопрос', $contacts . '#feedback'), $home, $f);
    $faq = [];
    foreach ([
        'Как правильно выбрать размер кресла-коляски?',
        'Как уточнить характеристики товара?',
        'Как узнать стоимость доставки?',
        'Как оплатить ТСР электронным сертификатом?',
        'Можно ли взять оборудование напрокат?',
    ] as $q) {
        $faq[] = ['question' => $q, 'answer' => '<p>[ЗАПРОСИТЬ: ответ на вопрос]</p>'];
    }
    adaptgo_seed_field('faq_items', $faq, $home, $f);

    adaptgo_seed_field('about_title', 'О компании AdaptGo', $home, $f);
    adaptgo_seed_field('about_text',
        '<p>AdaptGo — специализированный интернет-магазин технических средств реабилитации для детей и взрослых. В ассортименте — оборудование российских и зарубежных производителей: механические и электрические кресла-коляски, функциональные опоры, кровати, ходунки, трости, костыли, подъёмники, средства ухода и реабилитационные тренажёры.</p>'
        . '<p>Специалисты AdaptGo помогают подобрать ТСР с учётом индивидуальных особенностей пользователя и консультируют по ИПРА и электронным сертификатам. Компания также занимается прокатом, ремонтом и сервисным обслуживанием оборудования, его сборкой и настройкой.</p>',
        $home, $f);
    adaptgo_seed_field('about_links', [
        ['link' => adaptgo_seed_link('Каталог ТСР', $catalog)],
        ['link' => adaptgo_seed_link('Услуги AdaptGo', $about . '#services')],
        ['link' => adaptgo_seed_link('Контакты', $contacts)],
    ], $home, $f);

    if ($f) {
        $log[] = 'Заполнены поля главной: ' . count($f);
    }
}
