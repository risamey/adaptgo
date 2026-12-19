<?php
defined('ABSPATH') || exit;

define('ADAPTGO_DIR', get_template_directory());
define('ADAPTGO_URI', get_template_directory_uri());

require ADAPTGO_DIR . '/inc/helpers.php';
require ADAPTGO_DIR . '/inc/setup.php';
require ADAPTGO_DIR . '/inc/assets.php';
require ADAPTGO_DIR . '/inc/menus.php';

if (class_exists('WooCommerce')) {
    require ADAPTGO_DIR . '/inc/woocommerce.php';
}
