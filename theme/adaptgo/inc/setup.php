<?php
defined('ABSPATH') || exit;

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('responsive-embeds');

    register_nav_menus([
        'header' => 'Главное меню (шапка и мобильное)',
    ]);
});

// Классы <body> из вёрстки
add_filter('body_class', function ($classes) {
    $classes[] = 'page';
    if (function_exists('is_woocommerce') && is_woocommerce() || is_page(['favorites', 'compare'])) {
        $classes[] = 'page--tinted';
    }
    return $classes;
});
