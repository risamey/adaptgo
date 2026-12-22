<?php
defined('ABSPATH') || exit;

// Класс .js на <html> до отрисовки (на нём завязаны анимации появления в вёрстке)
add_action('wp_head', function () {
    echo "<script>document.documentElement.classList.add('js')</script>\n";
}, 0);

// Preload основных шрифтов
add_action('wp_head', function () {
    foreach (['onest-cyrillic-400-normal', 'onest-cyrillic-700-normal'] as $font) {
        printf(
            '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
            esc_url(ADAPTGO_URI . '/dist/fonts/' . $font . '.woff2')
        );
    }
    echo '<meta name="theme-color" content="#2D4FD6">' . "\n";
}, 1);

add_action('wp_enqueue_scripts', function () {
    $css = '/dist/main.css';
    $js  = '/dist/main.js';

    if (file_exists(ADAPTGO_DIR . $css)) {
        wp_enqueue_style('adaptgo', ADAPTGO_URI . $css, [], filemtime(ADAPTGO_DIR . $css));
    }
    if (file_exists(ADAPTGO_DIR . $js)) {
        wp_enqueue_script('adaptgo', ADAPTGO_URI . $js, [], filemtime(ADAPTGO_DIR . $js), [
            'in_footer' => true,
            'strategy'  => 'defer',
        ]);
    }

    // Блочные стили Gutenberg на фронте не нужны: контент стилизуется через .content
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('wp-block-library-theme');
    wp_dequeue_style('global-styles');
    wp_dequeue_style('classic-theme-styles');
}, 20);

/* ---------- Фавиконки ---------- */

// Если в «Настройки → Общие» задана своя иконка сайта, WordPress выводит её, иначе — из темы
$adaptgo_favicon = function () {
    if (has_site_icon()) {
        return;
    }
    echo '<link rel="icon" href="' . adaptgo_asset('favicon/favicon.ico') . '" sizes="32x32">' . "\n"
        . '<link rel="icon" href="' . adaptgo_asset('favicon/favicon.svg') . '" type="image/svg+xml">' . "\n"
        . '<link rel="apple-touch-icon" href="' . adaptgo_asset('favicon/apple-touch-icon.png') . '">' . "\n";
};
add_action('wp_head', $adaptgo_favicon, 2);
add_action('admin_head', $adaptgo_favicon);
add_action('login_head', $adaptgo_favicon);
add_action('wp_head', function () {
    echo '<link rel="manifest" href="' . adaptgo_asset('favicon/site.webmanifest') . '">' . "\n";
}, 2);

// Запросы к /favicon.ico в корне (поисковики, закладки)
add_action('do_faviconico', function () {
    if (!has_site_icon()) {
        header('Content-Type: image/x-icon');
        header('Cache-Control: public, max-age=604800');
        readfile(ADAPTGO_DIR . '/assets/favicon/favicon.ico');
        exit;
    }
}, 1);
