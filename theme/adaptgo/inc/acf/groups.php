<?php
/**
 * Группы полей ACF. Описаны в коде — структура версионируется в git и одинакова на всех серверах.
 */
defined('ABSPATH') || exit;

add_action('acf/init', function () {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    // ---------- Настройки сайта (страница опций) ----------
    if (function_exists('acf_add_options_page')) {
        acf_add_options_page([
            'page_title' => 'Настройки сайта',
            'menu_title' => 'Настройки сайта',
            'menu_slug'  => 'adaptgo-settings',
            'capability' => 'manage_options',
            'icon_url'   => 'dashicons-admin-generic',
            'position'   => 59,
            'redirect'   => false,
        ]);
    }

    acf_add_local_field_group([
        'key'      => 'group_ag_settings',
        'title'    => 'Контакты',
        'fields'   => [
            ag_text('phone', 'Телефон', ['instructions' => 'Как показывать на сайте, например 8 (831) 212-90-50']),
            ag_text('messengers', 'Мессенджеры (строка в мобильном меню)', ['instructions' => 'Например: WhatsApp, Telegram: +7 906 352 20 60']),
            ag_text('email', 'Email'),
            ag_textarea('address', 'Адрес'),
            ag_text('mobile', 'Мобильный для мессенджеров'),
            ag_text('whatsapp_url', 'Ссылка на WhatsApp', ['instructions' => 'Пусто — кнопка не показывается']),
            ag_text('telegram_url', 'Ссылка на Telegram', ['instructions' => 'Пусто — кнопка не показывается']),
            ag_repeater('services_paid', 'Платные услуги к заказу', [
                ag_text('title', 'Название'),
                ag_f('number', 'price', 'Цена, ₽', ['min' => 0]),
                ag_f('select', 'where', 'Где предлагать', ['choices' => ['cart' => 'В корзине и при оформлении', 'checkout' => 'Только при оформлении'], 'default_value' => 'cart']),
            ], ['layout' => 'table', 'button_label' => 'Добавить услугу']),
            ag_text('tagline', 'Подпись в шапке'),
            ag_text('footer_about', 'Текст под логотипом в подвале'),
        ],
        'location' => [[['param' => 'options_page', 'operator' => '==', 'value' => 'adaptgo-settings']]],
    ]);

    // ---------- Товар ----------
    acf_add_local_field_group([
        'key'      => 'group_ag_product',
        'title'    => 'AdaptGo: товар',
        'fields'   => [
            ag_f('true_false', 'cert_eligible', 'Можно купить по электронному сертификату', ['ui' => 1]),
            ag_textarea('kit', 'Комплектация (каждый пункт с новой строки)', ['rows' => 5]),
            ag_repeater('docs', 'Документация', [
                ag_text('title', 'Название'),
                ag_f('file', 'file', 'Файл', ['return_format' => 'id']),
            ], ['layout' => 'table', 'button_label' => 'Добавить документ']),
        ],
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'product']]],
    ]);

    // ---------- Главная ----------
    $btn_sub = [ag_text('text', 'Текст'), ag_text('url', 'Ссылка')];

    acf_add_local_field_group([
        'key'        => 'group_ag_home',
        'title'      => 'Главная страница',
        'hide_on_screen' => ['the_content'],
        'fields'     => [
            // Первый экран
            ag_tab('Первый экран', 'hero'),
            ag_repeater('hero_slides', 'Слайды', [
                ag_text('badge', 'Бейдж'),
                ag_text('title', 'Заголовок'),
                ag_textarea('text', 'Текст'),
                ag_link('btn_primary', 'Кнопка (белая)'),
                ag_link('btn_secondary', 'Кнопка (прозрачная)'),
                ag_f('select', 'media', 'Правая часть', [
                    'choices'       => ['image' => 'Картинка', 'cert' => 'Иллюстрация сертификата', 'steps' => 'Шаги'],
                    'default_value' => 'image',
                ]),
                ag_image('image', 'Картинка (PNG без фона)'),
                ag_textarea('steps', 'Шаги (каждый с новой строки)', ['new_lines' => '']),
            ], ['min' => 1, 'button_label' => 'Добавить слайд', 'collapsed' => 'field_ag_hero_slides__title']),

            // Преимущества
            ag_tab('Преимущества', 'benefits'),
            ag_show('benefits'),
            ag_repeater('benefits', 'Плашки под слайдером', [
                ag_text('title', 'Заголовок'), ag_text('text', 'Текст'), ag_text('url', 'Ссылка'),
            ], ['max' => 3, 'layout' => 'table']),

            // Каталог
            ag_tab('Каталог', 'catalog'),
            ag_show('catalog'),
            ag_text('catalog_title', 'Заголовок', ['default_value' => 'Каталог']),
            ag_f('taxonomy', 'catalog_terms', 'Категории', [
                'taxonomy'      => 'product_cat',
                'field_type'    => 'multi_select',
                'return_format' => 'object',
                'add_term'      => 0,
                'instructions'  => 'Порядок — как выбрано. Если пусто — все категории верхнего уровня. Картинка берётся из миниатюры категории.',
            ]),

            // Популярные товары
            ag_tab('Популярные товары', 'popular'),
            ag_show('popular'),
            ag_text('popular_title', 'Заголовок', ['default_value' => 'Популярные товары']),
            ag_f('relationship', 'popular_products', 'Товары', [
                'post_type'     => ['product'],
                'filters'       => ['search', 'taxonomy'],
                'return_format' => 'id',
                'max'           => 8,
                'instructions'  => 'Если пусто — 4 самых продаваемых товара.',
            ]),

            // Сертификат
            ag_tab('Сертификат', 'cert'),
            ag_show('cert'),
            ag_text('cert_title', 'Заголовок'),
            ag_textarea('cert_text', 'Текст'),
            ag_link('cert_link', 'Кнопка'),

            // ИИ-консультант
            ag_tab('ИИ-консультант', 'assistant'),
            ag_show('assistant'),
            ag_text('assistant_title', 'Заголовок'),
            ag_textarea('assistant_text', 'Текст'),
            ag_link('assistant_link', 'Кнопка'),

            // Услуги
            ag_tab('Услуги', 'services'),
            ag_show('services'),
            ag_text('services_title', 'Заголовок', ['default_value' => 'Услуги AdaptGo']),
            ag_repeater('services', 'Услуги', [
                ag_text('title', 'Название'), ag_textarea('text', 'Описание', ['rows' => 2]), ag_link('link', 'Ссылка'),
            ], ['button_label' => 'Добавить услугу', 'collapsed' => 'field_ag_services__title']),

            // Производители
            ag_tab('Производители', 'brands'),
            ag_show('brands'),
            ag_text('brands_title', 'Заголовок', ['default_value' => 'Производители']),
            ag_repeater('brands', 'Логотипы', [
                ag_image('logo', 'Логотип'), ag_text('name', 'Название'), ag_text('url', 'Ссылка'),
            ], ['layout' => 'table', 'button_label' => 'Добавить производителя']),

            // Маркетплейс
            ag_tab('Маркетплейс б/у', 'market'),
            ag_show('market'),
            ag_text('market_title', 'Заголовок'),
            ag_textarea('market_text', 'Текст'),
            ag_link('market_link_primary', 'Кнопка (синяя)'),
            ag_link('market_link_secondary', 'Кнопка (контурная)'),
            ag_textarea('market_steps', 'Шаги (каждый с новой строки)'),

            // Статьи
            ag_tab('Полезные материалы', 'articles'),
            ag_show('articles'),
            ag_text('articles_title', 'Заголовок', ['default_value' => 'Полезные материалы']),
            ag_f('relationship', 'articles_posts', 'Статьи', [
                'post_type'     => ['post'],
                'return_format' => 'id',
                'max'           => 3,
                'instructions'  => 'Если пусто — 3 последние записи блога. Если записей нет, блок скрыт.',
            ]),

            // FAQ
            ag_tab('Частые вопросы', 'faq'),
            ag_show('faq'),
            ag_text('faq_title', 'Заголовок', ['default_value' => 'Частые вопросы']),
            ag_textarea('faq_text', 'Текст слева'),
            ag_link('faq_link', 'Кнопка'),
            ag_repeater('faq_items', 'Вопросы', [
                ag_text('question', 'Вопрос'),
                ag_f('wysiwyg', 'answer', 'Ответ', ['tabs' => 'visual', 'toolbar' => 'basic', 'media_upload' => 0]),
            ], ['button_label' => 'Добавить вопрос', 'collapsed' => 'field_ag_faq_items__question']),

            // О компании
            ag_tab('О компании', 'about'),
            ag_show('about'),
            ag_text('about_title', 'Заголовок'),
            ag_f('wysiwyg', 'about_text', 'Текст', ['tabs' => 'visual', 'toolbar' => 'basic', 'media_upload' => 0]),
            ag_repeater('about_links', 'Ссылки', [ag_link('link', 'Ссылка')], ['layout' => 'table', 'button_label' => 'Добавить ссылку']),
        ],
        'location'   => [[['param' => 'page_type', 'operator' => '==', 'value' => 'front_page']]],
        'style'      => 'seamless',
    ]);
});

// Без ACF Pro — предупреждение в админке
add_action('admin_notices', function () {
    if (!function_exists('acf_add_local_field_group') && current_user_can('activate_plugins')) {
        echo '<div class="notice notice-error"><p><strong>AdaptGo:</strong> для настройки главной и контактов нужен плагин ACF Pro.</p></div>';
    }
});
