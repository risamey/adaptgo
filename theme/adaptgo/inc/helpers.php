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
        case 'cert': // каталог с включённым фильтром «По электронному сертификату»
            $url = add_query_arg('stock[]', 'cert', $wc ? wc_get_page_permalink('shop') : home_url('/shop/'));
            break;
        case 'account':
            $url = $wc ? wc_get_page_permalink('myaccount') : home_url('/my-account/');
            break;
        case 'articles':
            $url = get_permalink((int) get_option('page_for_posts')) ?: home_url('/#articles');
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
        case 'favorites':
        case 'compare':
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

/**
 * Поле главной страницы (ACF). Работает и вне front-page.php.
 */
function adaptgo_home(string $name, $default = null)
{
    if (!function_exists('get_field')) {
        return $default;
    }
    $value = get_field($name, (int) get_option('page_on_front'));
    return ($value === null || $value === '' || $value === false || $value === []) ? $default : $value;
}

/**
 * Показывать ли блок главной (переключатель «Показывать блок»; по умолчанию — да).
 */
function adaptgo_home_show(string $section): bool
{
    if (!function_exists('get_field')) {
        return true;
    }
    $value = get_field($section . '_show', (int) get_option('page_on_front'));
    return $value === null || (bool) $value;
}

/**
 * Поле страницы «Настройки сайта».
 */
function adaptgo_option(string $name, $default = '')
{
    $value = function_exists('get_field') ? get_field($name, 'option') : null;
    return ($value === null || $value === '' || $value === false) ? $default : $value;
}

/**
 * Телефон из настроек: [текст, href для tel:].
 */
function adaptgo_phone(): array
{
    $text = (string) adaptgo_option('phone', '8 (831) 212-90-50');
    $digits = preg_replace('/\D+/', '', $text);
    if (strlen($digits) === 11 && $digits[0] === '8') {
        $digits = '7' . substr($digits, 1);
    }
    return [$text, 'tel:+' . $digits];
}

/**
 * Кнопка/ссылка из поля ACF «Ссылка» (массив url/title/target).
 */
function adaptgo_btn($link, string $class, string $icon = 'arrow', string $icon_class = 'icon btn__arrow'): string
{
    if (empty($link['url']) || empty($link['title'])) {
        return '';
    }
    $link['url'] = adaptgo_own_url($link['url']);
    $target = !empty($link['target']) ? ' target="_blank" rel="noopener"' : '';
    $svg = $icon ? adaptgo_icon($icon, $icon_class) : '';
    return sprintf('<a class="%s" href="%s"%s>%s%s</a>', esc_attr($class), esc_url($link['url']), $target, esc_html($link['title']), $svg);
}

/**
 * Строки textarea → массив непустых строк.
 */
function adaptgo_lines($text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $text) ?: [])));
}

/** Ссылка на свой сайт — всегда с тем же протоколом, что у сайта (в базе могли остаться http://). */
function adaptgo_own_url(string $url): string
{
    $host = wp_parse_url(home_url(), PHP_URL_HOST);
    return wp_parse_url($url, PHP_URL_HOST) === $host ? set_url_scheme($url, wp_parse_url(home_url(), PHP_URL_SCHEME)) : $url;
}
