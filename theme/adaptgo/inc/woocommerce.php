<?php
defined('ABSPATH') || exit;

add_action('after_setup_theme', function () {
    add_theme_support('woocommerce');
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');
});

// Стандартные стили Woo отключаем — вся вёрстка своя.
add_filter('woocommerce_enqueue_styles', '__return_empty_array');

// Шаблоны Woo переопределяем в theme/adaptgo/woocommerce/ только там, где этого требует дизайн.
// Остальное правим через хуки здесь.
