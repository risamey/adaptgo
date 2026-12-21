<?php
/**
 * Plugin Name: AdaptGo — данные только в РФ (152-ФЗ)
 * Description: Сервер ходит наружу только по белому списку адресов, браузер посетителя грузит ресурсы только с сайта и сервисов Яндекса (CSP). Отключены Gravatar, телеметрия и подсказки WooCommerce, новостные виджеты WP. Всё заблокированное пишется в «Инструменты → Внешние запросы».
 * Author: ARTECT
 */
defined('ABSPATH') || exit;

/* ==================================================================
 * 1. Исходящие запросы сервера — белый список
 * ================================================================== */

/**
 * Разрешённые хосты (и их поддомены). Новые интеграции добавляют свои через фильтр
 * adaptgo_allowed_hosts — например, модуль Ozon добавит ozon.ru.
 */
function adaptgo_allowed_hosts(): array
{
    $own = wp_parse_url(home_url(), PHP_URL_HOST);
    $hosts = [
        $own, 'localhost', '127.0.0.1',
        // Обновления ядра, плагинов, переводов: уходит адрес сайта и версии, персональных данных нет
        'api.wordpress.org', 'downloads.wordpress.org',
        // Лицензия и обновления ACF Pro: адрес сайта и ключ лицензии, персональных данных нет
        'connect.advancedcustomfields.com',
        // Российские сервисы проекта
        'yandex.ru', 'yandex.net', 'yandex.com',   // Метрика, Вебмастер, Карты, SmartCaptcha, почта
        'paykeeper.ru',                            // оплата
        'dellin.ru',                               // Деловые линии
        '5post.ru', 'x5.ru',                       // 5Post
        'ozon.ru',                                 // Ozon Seller API
    ];
    return array_values(array_filter(apply_filters('adaptgo_allowed_hosts', $hosts)));
}

function adaptgo_host_allowed(string $host): bool
{
    $host = strtolower($host);
    foreach (adaptgo_allowed_hosts() as $allowed) {
        $allowed = strtolower($allowed);
        if ($host === $allowed || str_ends_with($host, '.' . $allowed)) {
            return true;
        }
    }
    return false;
}

// Части api.wordpress.org, которые отправляют данные о пользователе (IP/браузер админа, его город)
const ADAPTGO_BLOCKED_WPORG_PATHS = ['/core/browse-happy/', '/core/serve-happy/', '/events/'];

add_filter('pre_http_request', function ($pre, $args, $url) {
    if ($pre !== false) {
        return $pre;
    }
    $host = (string) wp_parse_url($url, PHP_URL_HOST);
    $path = (string) wp_parse_url($url, PHP_URL_PATH);

    $blocked = !adaptgo_host_allowed($host);
    if (!$blocked && $host === 'api.wordpress.org') {
        foreach (ADAPTGO_BLOCKED_WPORG_PATHS as $p) {
            if (str_contains($path, $p)) {
                $blocked = true;
                break;
            }
        }
    }
    if (!$blocked) {
        return false;
    }

    adaptgo_privacy_log('http', $host, $path);
    return new WP_Error('adaptgo_blocked', sprintf('Запрос к %s заблокирован: передача данных за рубеж запрещена (AdaptGo).', $host));
}, 1, 3);

/* ==================================================================
 * 2. Браузер посетителя — Content-Security-Policy
 *    Ресурсы только с сайта и Яндекса. Нарушения пишутся в журнал.
 * ================================================================== */

add_action('send_headers', function () {
    if (is_admin() || is_customize_preview() || headers_sent()) {
        return;
    }
    $ya = 'https://*.yandex.ru https://*.yandex.net https://*.yandex.com https://yastatic.net';
    $csp = [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' {$ya}",
        "style-src 'self' 'unsafe-inline' {$ya}",
        "img-src 'self' data: blob: {$ya}",
        "font-src 'self' data:",
        "connect-src 'self' {$ya} wss://*.yandex.ru wss://*.yandex.com",
        "frame-src 'self' {$ya} https://yandex.ru",
        "media-src 'self'",
        "worker-src 'self' blob:",
        "object-src 'none'",
        "base-uri 'self'",
        "form-action 'self' https://*.paykeeper.ru",
        "frame-ancestors 'self'",
        'report-uri ' . rest_url('adaptgo/v1/csp'),
    ];
    header('Content-Security-Policy: ' . implode('; ', apply_filters('adaptgo_csp', $csp)));
});

add_action('rest_api_init', function () {
    register_rest_route('adaptgo/v1', '/csp', [
        'methods'             => 'POST',
        'permission_callback' => '__return_true',
        'callback'            => function (WP_REST_Request $request) {
            $data = json_decode($request->get_body(), true);
            $r = $data['csp-report'] ?? [];
            $blocked = (string) ($r['blocked-uri'] ?? '');
            if ($blocked !== '') {
                $host = wp_parse_url($blocked, PHP_URL_HOST) ?: $blocked;
                adaptgo_privacy_log('csp', substr((string) $host, 0, 120), substr((string) ($r['violated-directive'] ?? ''), 0, 60));
            }
            return new WP_REST_Response(null, 204);
        },
    ]);
});

/* ==================================================================
 * 3. Gravatar — аватарки шли на gravatar.com с хэшем email
 * ================================================================== */

add_filter('pre_get_avatar_data', function ($args) {
    $args['url'] = 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#E0E5F7"/><circle cx="32" cy="25" r="11" fill="#A3ADD6"/><path d="M12 58c3-12 11-18 20-18s17 6 20 18" fill="#A3ADD6"/></svg>');
    $args['found_avatar'] = true;
    return $args;
});
add_filter('pre_option_show_avatars', '__return_zero');

/* ==================================================================
 * 4. WordPress: новости и события (api.wordpress.org получает город админа), dns-prefetch
 * ================================================================== */

add_action('wp_dashboard_setup', function () {
    remove_meta_box('dashboard_primary', 'dashboard', 'side');
    remove_meta_box('dashboard_site_health', 'dashboard', 'normal');
}, 20);

add_filter('wp_resource_hints', function ($urls, $type) {
    if ($type !== 'dns-prefetch') {
        return $urls;
    }
    return array_filter($urls, function ($u) {
        $href = is_array($u) ? ($u['href'] ?? '') : $u;
        return !str_contains((string) $href, 's.w.org');
    });
}, 10, 2);

/* ==================================================================
 * 5. WooCommerce: телеметрия, подсказки маркетплейса, удалённые уведомления
 * ================================================================== */

add_filter('pre_option_woocommerce_allow_tracking', fn() => 'no');
add_filter('pre_option_woocommerce_show_marketplace_suggestions', fn() => 'no');
add_filter('woocommerce_allow_marketplace_suggestions', '__return_false');
add_filter('woocommerce_apps_promotion_enabled', '__return_false');
add_filter('woocommerce_admin_features', function ($features) {
    return array_values(array_diff($features, [
        'remote-inbox-notifications',
        'remote-free-extension',
        'payment-gateway-suggestions',
        'shipping-label-banner',
        'marketing',
        'mobile-app-banner',
        'wc-pay-promotion',
        'wc-pay-welcome-page',
    ]));
});

/* ==================================================================
 * 6. Журнал заблокированного: Инструменты → Внешние запросы
 * ================================================================== */

function adaptgo_privacy_log(string $type, string $host, string $detail): void
{
    $log = get_option('adaptgo_privacy_log', []);
    $key = $type . '|' . $host;
    // Не чаще раза в минуту на один адрес — чтобы поток отчётов не долбил базу
    if (isset($log[$key]) && time() - (int) $log[$key]['last'] < 60) {
        return;
    }
    $log[$key] = [
        'type'   => $type,
        'host'   => $host,
        'detail' => $detail,
        'count'  => ($log[$key]['count'] ?? 0) + 1,
        'last'   => time(),
    ];
    if (count($log) > 100) {
        uasort($log, fn($a, $b) => $b['last'] <=> $a['last']);
        $log = array_slice($log, 0, 100, true);
    }
    update_option('adaptgo_privacy_log', $log, false);
}

add_action('admin_menu', function () {
    add_management_page('Внешние запросы', 'Внешние запросы', 'manage_options', 'adaptgo-privacy', function () {
        if (isset($_POST['adaptgo_clear']) && check_admin_referer('adaptgo_privacy_clear')) {
            delete_option('adaptgo_privacy_log');
        }
        $log = get_option('adaptgo_privacy_log', []);
        uasort($log, fn($a, $b) => $b['last'] <=> $a['last']);
        echo '<div class="wrap"><h1>Внешние запросы</h1>';
        echo '<p>Что пыталось отправить данные за пределы белого списка и было заблокировано.<br>';
        echo '<b>Сервер</b> — запрос с сервера сайта (плагин, обновления). <b>Браузер</b> — ресурс, который страница пыталась загрузить у посетителя.</p>';
        echo '<p><small>* один и тот же адрес отмечается не чаще раза в минуту.</small></p><p>Разрешено: ' . esc_html(implode(', ', adaptgo_allowed_hosts())) . '</p>';
        if (!$log) {
            echo '<p><em>Пока ничего не заблокировано.</em></p></div>';
            return;
        }
        echo '<table class="widefat striped"><thead><tr><th>Где</th><th>Адрес</th><th>Подробности</th><th>Отмечено*</th><th>Последний</th></tr></thead><tbody>';
        foreach ($log as $row) {
            printf(
                '<tr><td>%s</td><td><code>%s</code></td><td>%s</td><td>%d</td><td>%s</td></tr>',
                $row['type'] === 'http' ? 'Сервер' : 'Браузер',
                esc_html($row['host']),
                esc_html($row['detail']),
                (int) $row['count'],
                esc_html(wp_date('d.m.Y H:i', (int) $row['last']))
            );
        }
        echo '</tbody></table><form method="post" style="margin-top:12px">';
        wp_nonce_field('adaptgo_privacy_clear');
        echo '<button class="button" name="adaptgo_clear" value="1">Очистить журнал</button></form></div>';
    });
});

/* ==================================================================
 * 7. Хвосты Jetpack: очередь синхронизации с WordPress.com.
 *    Отправить её нельзя (запрет передачи за рубеж), а копится она в базе и в памяти.
 *    Когда Jetpack удалён — чистим остатки.
 * ================================================================== */
add_action('admin_init', function () {
    if (class_exists('Jetpack') || get_option('adaptgo_jetpack_cleaned') || !current_user_can('manage_options')) {
        return;
    }
    global $wpdb;
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE 'jpsq\\_%' OR option_name LIKE 'jetpack\\_sync\\_%' OR option_name LIKE '\\_transient\\_jetpack\\_%' OR option_name LIKE '\\_transient\\_timeout\\_jetpack\\_%'");
    update_option('adaptgo_jetpack_cleaned', 1, false);
});
