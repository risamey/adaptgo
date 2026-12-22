<?php
defined('ABSPATH') || exit;

/*
 * Главное меню (шапка + мобильное меню) выводится через wp_nav_menu с БЭМ-классами вёрстки.
 * WP сам проставляет aria-current="page" текущему пункту — стиль .menu__link[aria-current] уже есть.
 */

add_filter('nav_menu_css_class', function ($classes, $item, $args) {
    if (($args->theme_location ?? '') === 'header') {
        return ['menu__item'];
    }
    return $classes;
}, 10, 3);

add_filter('nav_menu_item_id', function ($id, $item, $args) {
    return (($args->theme_location ?? '') === 'header') ? '' : $id;
}, 10, 3);

add_filter('nav_menu_link_attributes', function ($atts, $item, $args) {
    if (($args->theme_location ?? '') === 'header') {
        $atts['class'] = 'menu__link';
        $atts['href'] = adaptgo_own_url($atts['href'] ?? '#');
    }
    return $atts;
}, 10, 3);

/**
 * Вывод главного меню. $extra — дополнительный класс для <ul> (например drawer__menu).
 * Пока меню не назначено в админке, показывается статичный список из вёрстки.
 */
function adaptgo_main_menu(string $extra = ''): void
{
    $class = trim('menu ' . $extra);

    if (has_nav_menu('header')) {
        wp_nav_menu([
            'theme_location' => 'header',
            'container'      => false,
            'menu_class'     => $class,
            'depth'          => 1,
            'fallback_cb'    => false,
        ]);
        return;
    }

    $items = [
        ['Каталог', adaptgo_link('catalog')],
        ['Популярные товары', adaptgo_link('home', '#popular')],
        ['Помощь в выборе', adaptgo_link('home', '#assistant')],
        ['Электронный сертификат', '#'],
        ['Оплата и доставка', adaptgo_link('delivery')],
        ['Услуги', adaptgo_link('about', '#services')],
        ['О магазине', adaptgo_link('about')],
        ['Контакты', adaptgo_link('contacts')],
    ];

    echo '<ul class="' . esc_attr($class) . '">';
    foreach ($items as [$title, $url]) {
        printf('<li class="menu__item"><a class="menu__link" href="%s">%s</a></li>', esc_url($url), esc_html($title));
    }
    echo '</ul>';
}

// Ссылки на блоки Главной (/#popular) — не «текущая страница»
add_filter('nav_menu_link_attributes', function ($atts) {
    if (strpos((string) ($atts['href'] ?? ''), '#') !== false) {
        unset($atts['aria-current']);
    }
    return $atts;
}, 20);
