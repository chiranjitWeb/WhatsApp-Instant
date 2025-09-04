<?php
/*
 * Plugin Name: WhatsApp Instant Checkout for WooCommerce
 * Description: Create a pending order from the cart and open WhatsApp with a prefilled message + secure invoice link.
 * Version: 1.0.0
 * Author: Chiranjit Chatterjee
 * Text Domain: wcwi
 * Tested up to: 6.5
 * WC requires at least: 7.0
 * License: GPLv2 or later
 */

if (!defined('ABSPATH')) exit;

if (!defined('WCWI_VERSION')) define('WCWI_VERSION', '1.0.0');
if (!defined('WCWI_FILE'))    define('WCWI_FILE', __FILE__);
if (!defined('WCWI_DIR'))     define('WCWI_DIR', plugin_dir_path(__FILE__));
if (!defined('WCWI_URL'))     define('WCWI_URL', plugin_dir_url(__FILE__));

// includes
require_once WCWI_DIR . 'includes/class-wcwi-invoice.php';
require_once WCWI_DIR . 'includes/class-wcwi-admin.php';
require_once WCWI_DIR . 'includes/class-wcwi-frontend.php';

// activation: default settings + rewrite rules
register_activation_hook(__FILE__, function() {
    if (false === get_option('wcwi_settings')) {
        add_option('wcwi_settings', [
            'whatsapp_number' => '', // international no + e.g. 918123456789
            'button_label'    => 'Order via WhatsApp',
            'clear_cart'      => 'no',
            'message_template'=> "Hello! I'd like to place an order.\nOrder #{order_id}\nTotal: {total}\nItems:\n{items}\nInvoice: {invoice_url}"
        ]);
    }
    // ensure rewrite rule present
    WCWI_Invoice::add_rewrite_rules();
    flush_rewrite_rules();
});

// deactivation
register_deactivation_hook(__FILE__, function() {
    flush_rewrite_rules();
});

// init after plugins loaded
add_action('plugins_loaded', function() {
    if (!class_exists('WooCommerce')) {
        // if WooCommerce missing, do not init frontend/admin
        add_action('admin_notices', function() {
            ?>
            <div class="notice notice-error">
                <p>
                    <?php esc_html_e('WhatsApp Instant Checkout requires WooCommerce to be installed and active. Please install/activate WooCommerce.', 'wcwi'); ?>
                </p>
            </div>
            <?php
        });
        return;
    }
   
    WCWI_Admin::init();
    WCWI_Invoice::init();
    WCWI_Frontend::init();
});
