<?php
defined('ABSPATH') || exit;

add_action('after_setup_theme', function () {
    add_theme_support('woocommerce', ['thumbnail_image_width' => 600, 'single_image_width' => 1000]);
});

// Фото товаров не обрезаем: в карточках они вписываются целиком
add_filter('woocommerce_get_image_size_thumbnail', fn() => ['width' => 600, 'height' => 9999, 'crop' => 0]);
add_filter('woocommerce_get_image_size_gallery_thumbnail', fn() => ['width' => 200, 'height' => 200, 'crop' => 0]);

// Стандартные стили Woo отключаем — вся вёрстка своя.
add_filter('woocommerce_enqueue_styles', '__return_empty_array');

// 172 500 ₽ вместо 172 500,00 ₽ (письма, личный кабинет)
add_filter('woocommerce_price_trim_zeros', '__return_true');

require ADAPTGO_DIR . '/inc/catalog.php';
require ADAPTGO_DIR . '/inc/cart.php';
require ADAPTGO_DIR . '/inc/catalog-menu.php';
require ADAPTGO_DIR . '/inc/saved.php';
require ADAPTGO_DIR . '/inc/account.php';
