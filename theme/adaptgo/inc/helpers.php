<?php
defined('ABSPATH') || exit;

/**
 * URL статического файла темы: adaptgo_asset('img/brand/logo.png').
 */
function adaptgo_asset(string $path): string
{
    return esc_url(ADAPTGO_URI . '/assets/' . ltrim($path, '/'));
}

/**
 * Ссылки на ключевые страницы. Страницы WP должны быть созданы с этими ярлыками (slug):
 * about, contacts, delivery, payment.
 */
function adaptgo_link(string $key, string $hash = ''): string
{
    $wc = function_exists('wc_get_page_permalink');

    switch ($key) {
        case 'home':
            $url = home_url('/');
            break;
        case 'catalog':
            $url = $wc ? wc_get_page_permalink('shop') : home_url('/shop/');
            break;
        case 'cart':
            $url = $wc ? wc_get_cart_url() : home_url('/cart/');
            break;
        case 'checkout':
            $url = $wc ? wc_get_checkout_url() : home_url('/checkout/');
            break;
        case 'about':
        case 'contacts':
        case 'delivery':
        case 'payment':
            $url = home_url('/' . $key . '/');
            break;
        default:
            $url = '#';
    }

    return esc_url($url . $hash);
}

/**
 * Иконка из SVG-спрайта (template-parts/sprite.php).
 */
function adaptgo_icon(string $name, string $class = 'icon'): string
{
    return sprintf('<svg class="%s" aria-hidden="true"><use href="#i-%s"/></svg>', esc_attr($class), esc_attr($name));
}

/**
 * Количество товаров в корзине (0, если Woo не активен).
 */
function adaptgo_cart_count(): int
{
    return (function_exists('WC') && WC()->cart) ? (int) WC()->cart->get_cart_contents_count() : 0;
}
