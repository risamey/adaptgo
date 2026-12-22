<?php
/**
 * Plugin Name: AdaptGo — 301-редиректы со старого сайта
 * Description: Старые адреса adaptgo.ru (OpenCart: ЧПУ SEO Pro и index.php?route=…) ведут на новые страницы 301-м редиректом, чтобы не потерять позиции в поиске.
 * Author: ARTECT
 */
defined('ABSPATH') || exit;

function ag_redirect_find_product(string $oc_id): string
{
    $ids = get_posts([
        'post_type'   => 'product',
        'post_status' => 'publish',
        'numberposts' => 1,
        'fields'      => 'ids',
        'meta_key'    => '_oc_id',
        'meta_value'  => $oc_id,
    ]);
    return $ids ? (string) get_permalink($ids[0]) : '';
}

function ag_redirect_find_term(string $oc_id, string $taxonomy): string
{
    if (!taxonomy_exists($taxonomy)) {
        return '';
    }
    $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false, 'number' => 1, 'meta_key' => '_oc_id', 'meta_value' => $oc_id]);
    if (!$terms || is_wp_error($terms)) {
        return '';
    }
    $link = get_term_link($terms[0]);
    return is_wp_error($link) ? '' : (string) $link;
}

function ag_redirect_shop(): string
{
    return function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/');
}

function ag_redirect_page(string $slug): string
{
    $page = get_page_by_path($slug);
    return $page ? (string) get_permalink($page) : '';
}

/** Старые адреса вида index.php?route=… */
function ag_redirect_by_route(): string
{
    $route = sanitize_text_field(wp_unslash($_GET['route'] ?? ''));
    $get = fn($k) => sanitize_text_field(wp_unslash($_GET[$k] ?? ''));

    switch ($route) {
        case 'product/product':
            return ag_redirect_find_product($get('product_id'));
        case 'product/category':
            $path = explode('_', $get('path'));
            return ag_redirect_find_term((string) end($path), 'product_cat');
        case 'product/manufacturer/info':
            return ag_redirect_find_term($get('manufacturer_id'), 'product_brand') ?: ag_redirect_shop();
        case 'product/manufacturer':
        case 'product/special':
            return ag_redirect_shop();
        case 'product/search':
            return add_query_arg(['s' => $get('search'), 'post_type' => 'product'], home_url('/'));
        case 'information/information':
            $map = ['4' => 'about', '6' => 'delivery', '7' => 'payment'];
            return isset($map[$get('information_id')]) ? ag_redirect_page($map[$get('information_id')]) : '';
        case 'information/contact':
            return ag_redirect_page('contacts');
        case 'common/home':
            return home_url('/');
        case 'checkout/cart':
            return function_exists('wc_get_cart_url') ? wc_get_cart_url() : '';
        case 'checkout/checkout':
        case 'checkout/simplecheckout':
            return function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : '';
    }
    if (str_starts_with($route, 'account/') && function_exists('wc_get_page_permalink')) {
        return wc_get_page_permalink('myaccount');
    }
    return '';
}

/** Старые ЧПУ: /категория/подкатегория/товар — смотрим последний сегмент. */
function ag_redirect_by_keyword(): string
{
    $path = trim((string) wp_parse_url(rawurldecode($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
    if ($path === '') {
        return '';
    }
    $segments = explode('/', strtolower($path));
    $last = end($segments);

    $info = (array) get_option('adaptgo_old_info', []);
    if (isset($info[$last])) {
        return ag_redirect_page($info[$last]);
    }
    if (in_array($last, ['brands', 'specials'], true)) {
        return ag_redirect_shop();
    }

    $keywords = (array) get_option('adaptgo_old_keywords', []);
    if (!isset($keywords[$last])) {
        return '';
    }
    [$type, $oc_id] = $keywords[$last];
    switch ($type) {
        case 'product':
            return ag_redirect_find_product((string) $oc_id);
        case 'category':
            return ag_redirect_find_term((string) $oc_id, 'product_cat');
        case 'brand':
            return ag_redirect_find_term((string) $oc_id, 'product_brand');
    }
    return '';
}

add_action('template_redirect', function () {
    $target = '';
    if (!empty($_GET['route'])) {
        $target = ag_redirect_by_route();
    } elseif (is_404()) {
        $target = ag_redirect_by_keyword();
    }
    // Никогда не редиректим страницу на саму себя: если правила ссылок ещё не обновились,
    // получился бы бесконечный цикл, а браузер ещё и запомнил бы его.
    $path = fn($u) => untrailingslashit(rawurldecode((string) wp_parse_url($u, PHP_URL_PATH)));
    if ($target && empty($_GET['route']) && $path($target) === $path($_SERVER['REQUEST_URI'] ?? '')) {
        if (!get_transient('adaptgo_rules_flushed')) {
            set_transient('adaptgo_rules_flushed', 1, HOUR_IN_SECONDS);
            flush_rewrite_rules(false); // адрес верный, а правил нет — чиним, со следующего захода откроется
        }
        return;
    }
    if ($target) {
        header('Cache-Control: max-age=3600'); // не даём браузеру запомнить редирект навсегда
        wp_safe_redirect($target, 301, 'AdaptGo');
        exit;
    }
}, 0);
