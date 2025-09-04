<?php
if (!defined('ABSPATH')) exit;

class WCWI_Invoice {
    public static function init() {
        add_action('init', [__CLASS__, 'add_rewrite_rules']);
        add_filter('query_vars', [__CLASS__, 'query_vars']);
        add_action('template_redirect', [__CLASS__, 'maybe_render_invoice']);
    }

    public static function add_rewrite_rules() {
        add_rewrite_rule('^wcwi-invoice/([0-9]+)/([A-Fa-f0-9]{32})/?$', 'index.php?wcwi_invoice=1&order_id=$matches[1]&token=$matches[2]', 'top');
    }

    public static function query_vars($vars) {
        $vars[] = 'wcwi_invoice';
        $vars[] = 'order_id';
        $vars[] = 'token';
        $vars[] = 'download';
        return $vars;
    }

    public static function maybe_render_invoice() {
        if (intval(get_query_var('wcwi_invoice')) !== 1) return;

        $order_id = absint(get_query_var('order_id'));
        $token    = sanitize_text_field(get_query_var('token'));
        $download = sanitize_text_field(get_query_var('download'));

        if (!$order_id || !$token) self::forbidden('Missing parameters.');

        $saved = get_post_meta($order_id, '_wcwi_token', true);
        if (!$saved || !hash_equals($saved, $token)) self::forbidden('Invalid token.');

        $order = wc_get_order($order_id);
        if (!$order) self::forbidden('Order not found.');

        // theme override path: wp-content/themes/yourtheme/wcwi/invoice.php
        $template = self::locate_template('invoice.php');

        if ($download === '1') {
            nocache_headers();
            header('Content-Type: text/html; charset=' . get_bloginfo('charset'));
            header('Content-Disposition: attachment; filename="invoice-'.$order_id.'.html"');
        }

        include $template;
        exit;
    }

    private static function forbidden($msg) {
        status_header(403);
        wp_die(esc_html($msg), 403);
    }

    private static function locate_template($file) {
        $theme_path = trailingslashit(get_stylesheet_directory()) . 'wcwi/' . $file;
        if (file_exists($theme_path)) return $theme_path;
        return WCWI_DIR . 'templates/' . $file;
    }
}
