<?php
/**
 * Plugin Name: AdaptGo — чистка мусора WP
 * Description: Убирает лишнее из <head> и отключает XML-RPC. Только безопасные вещи, на работу магазина не влияет.
 * Author: ARTECT
 */
defined('ABSPATH') || exit;

// Эмодзи-скрипты
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('admin_print_scripts', 'print_emoji_detection_script');
remove_action('admin_print_styles', 'print_emoji_styles');

// Лишнее в <head>
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'wlwmanifest_link');
remove_action('wp_head', 'wp_shortlink_wp_head');
remove_action('wp_head', 'wp_oembed_add_discovery_links');

// XML-RPC — частая цель брутфорса
add_filter('xmlrpc_enabled', '__return_false');
