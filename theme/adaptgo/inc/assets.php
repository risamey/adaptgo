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
