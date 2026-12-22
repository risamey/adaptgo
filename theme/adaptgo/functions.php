<?php
defined('ABSPATH') || exit;

define('ADAPTGO_DIR', get_template_directory());
define('ADAPTGO_URI', get_template_directory_uri());

require ADAPTGO_DIR . '/inc/helpers.php';
require ADAPTGO_DIR . '/inc/description.php';
require ADAPTGO_DIR . '/inc/setup.php';
require ADAPTGO_DIR . '/inc/assets.php';
require ADAPTGO_DIR . '/inc/menus.php';
require ADAPTGO_DIR . '/inc/acf/fields.php';
require ADAPTGO_DIR . '/inc/acf/groups.php';
require ADAPTGO_DIR . '/inc/acf/pages.php';
require ADAPTGO_DIR . '/inc/forms.php';
require ADAPTGO_DIR . '/inc/seed.php';
require ADAPTGO_DIR . '/inc/seed-pages.php';
require ADAPTGO_DIR . '/inc/seed-updates.php';
require ADAPTGO_DIR . '/inc/cf7.php';
require ADAPTGO_DIR . '/inc/assistant.php';

if (class_exists('WooCommerce')) {
    require ADAPTGO_DIR . '/inc/woocommerce.php';
}
