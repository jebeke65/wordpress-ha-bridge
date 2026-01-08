<?php
/**
 * Plugin Name: WordPress HA Bridge
 * Description: Secure REST endpoint for Home Assistant (WooCommerce open orders).
 * Version: 0.0.2
 * Author: Jan Verbeke
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) exit;

define('WP_HA_BRIDGE_VERSION', '0.0.2');
define('WP_HA_BRIDGE_DIR', plugin_dir_path(__FILE__));

require_once WP_HA_BRIDGE_DIR . 'includes/class-wp-ha-bridge-rest.php';
require_once WP_HA_BRIDGE_DIR . 'includes/class-wp-ha-bridge-admin.php';

add_action('plugins_loaded', function () {
    WP_HA_Bridge_REST::init();
    if (is_admin()) {
        WP_HA_Bridge_Admin::init();
    }
});

register_activation_hook(__FILE__, function () {
    if (get_option('wp_ha_bridge_token', '') === '') {
        update_option('wp_ha_bridge_token', wp_generate_password(48, true, true));
    }
    if (get_option('wp_ha_bridge_statuses', null) === null) {
        update_option('wp_ha_bridge_statuses', array('pending', 'processing', 'on-hold'));
    }
});
