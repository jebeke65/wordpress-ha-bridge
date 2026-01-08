<?php
if (!defined('ABSPATH')) exit;

class WP_HA_Bridge_Admin
{
    public static function init()
    {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_init', array(__CLASS__, 'settings'));
        add_action('admin_post_wp_ha_bridge_regen_token', array(__CLASS__, 'regen_token'));
    }

    public static function menu()
    {
        add_options_page(
            'WordPress HA Bridge',
            'WordPress HA Bridge',
            'manage_options',
            'wp-ha-bridge',
            array(__CLASS__, 'page')
        );
    }

    public static function settings()
    {
        register_setting('wp_ha_bridge', 'wp_ha_bridge_token', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => '',
        ));

        register_setting('wp_ha_bridge', 'wp_ha_bridge_statuses', array(
            'type' => 'array',
            'sanitize_callback' => array(__CLASS__, 'sanitize_statuses'),
            'default' => array('pending','processing','on-hold'),
        ));
    }

    public static function sanitize_statuses($value)
    {
        if (!is_array($value)) return array('pending','processing','on-hold');
        $clean = array();
        foreach ($value as $v) {
            $v = sanitize_text_field($v);
            if ($v !== '') $clean[] = $v;
        }
        return !empty($clean) ? $clean : array('pending','processing','on-hold');
    }

    public static function regen_token()
    {
        if (!current_user_can('manage_options')) wp_die('Forbidden');
        check_admin_referer('wp_ha_bridge_regen_token');

        update_option('wp_ha_bridge_token', wp_generate_password(48, true, true));

        wp_redirect(add_query_arg(array('page' => 'wp-ha-bridge', 'token_regen' => '1'), admin_url('options-general.php')));
        exit;
    }

    public static function page()
    {
        if (!current_user_can('manage_options')) return;

        $token = (string) get_option('wp_ha_bridge_token', '');
        if ($token === '') {
            $token = wp_generate_password(48, true, true);
            update_option('wp_ha_bridge_token', $token);
        }

        $statuses = get_option('wp_ha_bridge_statuses', array('pending','processing','on-hold'));
        if (!is_array($statuses)) $statuses = array('pending','processing','on-hold');

        $endpoint = home_url('/wp-json/wp-ha/v1/open-orders');
        ?>
        <div class="wrap">
            <h1>WordPress HA Bridge</h1>

            <?php if (!empty($_GET['token_regen'])): ?>
                <div class="notice notice-success"><p>Token regenerated.</p></div>
            <?php endif; ?>

            <p><strong>Endpoint:</strong> <code><?php echo esc_html($endpoint); ?></code></p>
            <p>Home Assistant moet de header <code>X-HA-Token</code> meesturen.</p>

            <form method="post" action="options.php">
                <?php settings_fields('wp_ha_bridge'); ?>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Token</th>
                        <td>
                            <input type="text" class="regular-text" name="wp_ha_bridge_token" value="<?php echo esc_attr($token); ?>" />
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Open order statuses</th>
                        <td>
                            <label><input type="checkbox" name="wp_ha_bridge_statuses[]" value="pending" <?php checked(in_array('pending', $statuses, true)); ?> /> pending</label><br/>
                            <label><input type="checkbox" name="wp_ha_bridge_statuses[]" value="processing" <?php checked(in_array('processing', $statuses, true)); ?> /> processing</label><br/>
                            <label><input type="checkbox" name="wp_ha_bridge_statuses[]" value="on-hold" <?php checked(in_array('on-hold', $statuses, true)); ?> /> on-hold</label><br/>
                            <p class="description">Gebruik Woo status slugs zonder <code>wc-</code>. Voor custom statuses kan je ze ook manueel toevoegen via DB of later UI uitbreiden.</p>
                        </td>
                    </tr>
                </table>

                <?php submit_button('Save'); ?>
            </form>

            <hr/>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="wp_ha_bridge_regen_token"/>
                <?php wp_nonce_field('wp_ha_bridge_regen_token'); ?>
                <?php submit_button('Regenerate token', 'secondary'); ?>
            </form>

            <p><strong>Test:</strong></p>
            <pre>curl -H "X-HA-Token: <?php echo esc_html($token); ?>" "<?php echo esc_html($endpoint); ?>"</pre>
        </div>
        <?php
    }
}
