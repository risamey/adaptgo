<?php
/**
 * Разовые обновления наполнения (после первого запуска seed.php / seed-pages.php).
 * Меняем только незаполненное: пустые ссылки «#», отсутствующие записи. Правки из админки не трогаем.
 */
defined('ABSPATH') || exit;

const ADAPTGO_UPDATES_VERSION = 4;

add_action('wp_loaded', function () {
    if ((int) get_option('adaptgo_updates', 0) >= ADAPTGO_UPDATES_VERSION || !get_option('adaptgo_seed_version') || !function_exists('update_field')) {
        return;
    }
    if (!wp_doing_cron() && !(is_admin() && !wp_doing_ajax() && current_user_can('manage_options'))) {
        return;
    }
    if (!add_option('adaptgo_updates_lock', time(), '', false)) {
        if (time() - (int) get_option('adaptgo_updates_lock') < 300) {
            return;
        }
        update_option('adaptgo_updates_lock', time(), false);
    }
    if ((int) get_option('adaptgo_updates', 0) < 1) {
        adaptgo_update_cert_links();
        adaptgo_update_articles();
    }
    if ((int) get_option('adaptgo_updates', 0) < 3) {
        // Регистрация в личном кабинете: по e-mail, пароль придумывает покупатель
        update_option('woocommerce_enable_myaccount_registration', 'yes');
        update_option('woocommerce_registration_generate_username', 'yes');
        update_option('woocommerce_registration_generate_password', 'no');
        $account = (int) get_option('woocommerce_myaccount_page_id');
        if ($account && in_array(get_the_title($account), ['Мой аккаунт', 'My account'], true)) {
            wp_update_post(['ID' => $account, 'post_title' => 'Личный кабинет']);
        }
    }
    if ((int) get_option('adaptgo_updates', 0) < 4) {
        // Временное название, пока не подключена онлайн-оплата
        $cod = get_option('woocommerce_cod_settings');
        if (is_array($cod) && ($cod['title'] ?? '') === 'В магазине при получении') {
            $cod['title'] = 'Оплатить';
            update_option('woocommerce_cod_settings', $cod);
        }
    }
    // Правила адресов соберёт следующий запрос. Собирать их здесь нельзя: после смены структуры ссылок
    // в этом же запросе теряются адреса WooCommerce («Заказ принят», оплата, личный кабинет)
    delete_option('rewrite_rules');
    update_option('adaptgo_updates', ADAPTGO_UPDATES_VERSION, true);
    delete_option('adaptgo_updates_lock');
}, 40);

/** Пустые кнопки про электронный сертификат ведут в каталог с включённым фильтром. */
function adaptgo_update_cert_links(): void
{
    $home = (int) get_option('page_on_front');
    $url = html_entity_decode(adaptgo_link('cert'));
    $empty = fn($l) => is_array($l) && in_array($l['url'] ?? '', ['#', ''], true) && !empty($l['title']);

    $link = get_field('cert_link', $home);
    if ($empty($link)) {
        update_field('field_ag_cert_link', ['url' => $url] + $link, $home);
    }
    $slides = get_field('hero_slides', $home);
    $changed = false;
    foreach (is_array($slides) ? $slides : [] as $i => $s) {
        if (mb_stripos($s['title'] ?? '', 'сертификат') !== false && $empty($s['btn_primary'] ?? null)) {
            $slides[$i]['btn_primary']['url'] = $url;
            $changed = true;
        }
    }
    if ($changed) {
        update_field('field_ag_hero_slides', $slides, $home);
    }
    $menu = get_nav_menu_locations()['header'] ?? 0;
    foreach ($menu ? (wp_get_nav_menu_items($menu) ?: []) : [] as $item) {
        if ($item->url === '#' && mb_stripos($item->title, 'сертификат') !== false) {
            update_post_meta($item->ID, '_menu_item_url', $url);
        }
    }
}

/** «Полезные материалы»: статьи, страница со списком, адреса вида /articles/статья/. */
function adaptgo_update_articles(): void
{
    if (strpos((string) get_option('permalink_structure'), '%year%') !== false) {
        global $wp_rewrite;
        $wp_rewrite->set_permalink_structure('/articles/%postname%/');
    }
    $page = get_page_by_path('articles');
    $page_id = $page ? $page->ID : wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Полезные материалы', 'post_name' => 'articles']);
    if (!get_option('page_for_posts')) {
        update_option('page_for_posts', (int) $page_id);
    }

    // Порядок — от старых к новым; на Главную попадают три последние
    $list = [
        ['kvartira-dlya-kolyaski', 'Как подготовить квартиру для человека на коляске', 'kvartira', 'Проходы, ванная, кровать, кухня и подъезд: что можно изменить без большого ремонта.'],
        ['uhod-za-kreslo-kolyaskoj', 'Уход за креслом-коляской: что проверять и как часто', 'uhod', 'Короткий график осмотра: перед поездкой, раз в неделю и раз в месяц.'],
        ['kak-vybrat-elektrokolyasku', 'Как выбрать коляску с электроприводом', 'elektro', 'Запас хода, вес, управление и что измерить дома перед покупкой.'],
        ['trost-hodunki-ili-rollator', 'Трость, ходунки или роллатор: что выбрать', 'opory', 'Чем отличаются опоры для ходьбы, кому подходят и как настроить высоту.'],
        ['razmer-kreslo-kolyaski', 'Как подобрать размер кресла-коляски', 'razmer', 'Пять мерок, которые можно снять дома рулеткой, и таблица ширины сиденья.'],
        ['elektronnyj-sertifikat-na-tsr', 'Электронный сертификат на ТСР: как получить и купить', 'sertifikat', 'Как оформить сертификат, сколько он действует и что делать, если цена отличается.'],
    ];
    kses_remove_filters();
    foreach ($list as $i => [$slug, $title, $cover, $excerpt]) {
        $file = ADAPTGO_DIR . '/content/articles/' . $slug . '.html';
        if (get_page_by_path($slug, OBJECT, 'post') || !is_readable($file)) {
            continue;
        }
        $id = wp_insert_post([
            'post_type'     => 'post',
            'post_status'   => 'publish',
            'post_title'    => $title,
            'post_name'     => $slug,
            'post_excerpt'  => $excerpt,
            'post_content'  => trim((string) file_get_contents($file)),
            'post_date'     => wp_date('Y-m-d H:i:s', time() - (count($list) - $i) * MINUTE_IN_SECONDS),
            'comment_status' => 'closed',
            'ping_status'   => 'closed',
        ]);
        if ($id && !is_wp_error($id) && ($img = adaptgo_seed_media('covers/' . $cover . '.jpg', $title))) {
            set_post_thumbnail($id, $img);
        }
    }
    // Стандартная запись WordPress — в корзину
    $hello = get_post(1);
    if ($hello && $hello->post_type === 'post' && $hello->post_status === 'publish' && in_array($hello->post_title, ['Привет, мир!', 'Hello world!'], true)) {
        wp_trash_post(1);
    }
}
