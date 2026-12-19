<?php
defined('ABSPATH') || exit;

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
});
