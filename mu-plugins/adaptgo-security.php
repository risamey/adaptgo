<?php
/**
 * Plugin Name: AdaptGo — безопасность
 * Description: Закрывает перебор пользователей, ограничивает попытки входа, запрещает редактор файлов в админке, ставит защитные HTTP-заголовки.
 * Author: ARTECT
 */
defined('ABSPATH') || exit;

/* ------------------------------------------------------------------
 * 1. Перебор пользователей (логины админов не должны светиться)
 * ------------------------------------------------------------------ */

// REST /wp/v2/users — для анонимов маршрутов просто нет (в админке, где есть авторизация, работают)
add_filter('rest_endpoints', function ($endpoints) {
    if (is_user_logged_in()) {
        return $endpoints;
    }
    foreach (array_keys($endpoints) as $route) {
        if (str_starts_with($route, '/wp/v2/users')) {
            unset($endpoints[$route]);
        }
    }
    return $endpoints;
}, 99);

// Архивы авторов (?author=1 → /author/admin/) — в магазине не нужны
add_action('template_redirect', function () {
    if (is_author() || (isset($_GET['author']) && !is_admin())) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        nocache_headers();
    }
}, 1);

// Пользователи в карте сайта WP и логин автора в oEmbed
add_filter('wp_sitemaps_add_provider', fn($provider, $name) => $name === 'users' ? false : $provider, 10, 2);
add_filter('oembed_response_data', function ($data) {
    unset($data['author_name'], $data['author_url']);
    return $data;
});

/* ------------------------------------------------------------------
 * 2. Вход в админку
 * ------------------------------------------------------------------ */

// Одинаковая ошибка для неверного логина и неверного пароля
add_filter('login_errors', fn() => '<strong>Ошибка:</strong> неверный логин или пароль.');

// Ограничение попыток: 5 неудачных за 15 минут с одного IP → блок на 15 минут
const ADAPTGO_LOGIN_MAX_FAILS = 5;
const ADAPTGO_LOGIN_WINDOW    = 15 * MINUTE_IN_SECONDS;

function adaptgo_login_key(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    return 'adaptgo_login_' . md5($ip);
}

add_filter('authenticate', function ($user, $username) {
    if (empty($username)) {
        return $user;
    }
    $fails = (int) get_transient(adaptgo_login_key());
    if ($fails >= ADAPTGO_LOGIN_MAX_FAILS) {
        return new WP_Error('too_many_attempts', '<strong>Ошибка:</strong> слишком много попыток входа. Попробуйте через 15 минут.');
    }
    return $user;
}, 30, 2);

add_action('wp_login_failed', function () {
    $key = adaptgo_login_key();
    set_transient($key, (int) get_transient($key) + 1, ADAPTGO_LOGIN_WINDOW);
});

add_action('wp_login', function () {
    delete_transient(adaptgo_login_key());
});

// Пароли приложений (вход в REST по паролю) не используем.
// Если модулю обмена с 1С понадобится — убрать эту строку.
add_filter('wp_is_application_passwords_available', '__return_false');

/* ------------------------------------------------------------------
 * 3. Редактор файлов тем и плагинов в админке — выключен
 *    (взломанная учётка админа не должна давать запись PHP на сервер)
 * ------------------------------------------------------------------ */
add_filter('map_meta_cap', function ($caps, $cap) {
    return in_array($cap, ['edit_themes', 'edit_plugins', 'edit_files'], true) ? ['do_not_allow'] : $caps;
}, 10, 2);

/* ------------------------------------------------------------------
 * 4. Мелкие утечки и старьё
 * ------------------------------------------------------------------ */
add_filter('xmlrpc_enabled', '__return_false');
add_filter('wp_headers', function ($headers) {
    unset($headers['X-Pingback']);
    return $headers;
});
add_filter('the_generator', '__return_empty_string');

/* ------------------------------------------------------------------
 * 5. Защитные заголовки
 * ------------------------------------------------------------------ */
function adaptgo_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(self), payment=(self), interest-cohort=()');
    if (is_ssl()) {
        header('Strict-Transport-Security: max-age=15552000');
    }
}
add_action('send_headers', 'adaptgo_security_headers');
add_action('admin_init', 'adaptgo_security_headers');
add_action('login_init', 'adaptgo_security_headers');
