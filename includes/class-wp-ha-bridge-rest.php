<?php
if (!defined('ABSPATH')) exit;

class WP_HA_Bridge_REST
{
    const NAMESPACE = 'wp-ha/v1';
    const ROUTE     = '/open-orders';

    public static function init()
    {
        add_action('rest_api_init', array(__CLASS__, 'register_routes'));
    }

    public static function register_routes()
    {
        register_rest_route(self::NAMESPACE, self::ROUTE, array(
            'methods'  => WP_REST_Server::READABLE,
            'callback' => array(__CLASS__, 'handle'),
            'permission_callback' => array(__CLASS__, 'permission_check'),
        ));
    }

    public static function permission_check(WP_REST_Request $request)
    {
        $saved = (string) get_option('wp_ha_bridge_token', '');
        $token = (string) $request->get_header('x-ha-token');

        if ($saved === '' || $token === '') {
            return new WP_Error('forbidden', 'Missing token', array('status' => 403));
        }
        if (!hash_equals($saved, $token)) {
            return new WP_Error('forbidden', 'Invalid token', array('status' => 403));
        }
        return true;
    }

    public static function handle()
    {
        if (!function_exists('wc_get_orders')) {
            return array('count' => 0, 'latest' => null, 'statuses' => array(), 'generated_at' => current_time('mysql'));
        }

        $statuses = get_option('wp_ha_bridge_statuses', array('pending','processing','on-hold'));
        if (!is_array($statuses) || empty($statuses)) {
            $statuses = array('pending','processing','on-hold');
        }

        $ids = wc_get_orders(array(
            'status' => $statuses,
            'limit' => -1,
            'return' => 'ids',
        ));

        $latest_orders = wc_get_orders(array(
            'status' => $statuses,
            'limit' => 1,
            'orderby' => 'date',
            'order' => 'DESC',
        ));

        $latest = null;
        if (!empty($latest_orders)) {
            $o = $latest_orders[0];
            $total = html_entity_decode(
                wp_strip_all_tags($o->get_formatted_order_total()),
                ENT_QUOTES,
                'UTF-8'
            );
            $latest = array(
                'id' => (int) $o->get_id(),
                'number' => (string) $o->get_order_number(),
                'total' => (string) $total,
                'status' => (string) $o->get_status(),
                'status_name' => function_exists('wc_get_order_status_name') ? (string) wc_get_order_status_name($o->get_status()) : (string) $o->get_status(),
                'created' => $o->get_date_created() ? (string) $o->get_date_created()->date_i18n('Y-m-d H:i') : '',
                'customer' => trim((string) $o->get_billing_first_name() . ' ' . (string) $o->get_billing_last_name()),
                'email' => (string) $o->get_billing_email(),
                'admin_url' => (string) admin_url('post.php?post=' . $o->get_id() . '&action=edit'),
            );
        }

        return array(
            'count' => is_array($ids) ? count($ids) : 0,
            'latest' => $latest,
            'statuses' => array_values($statuses),
            'generated_at' => current_time('mysql'),
        );
    }
}
