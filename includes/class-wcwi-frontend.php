<?php
if (!defined('ABSPATH')) exit;

class WCWI_Frontend {
    public static function init() {
        add_shortcode('wa_order_button', [__CLASS__, 'shortcode_button']);
        add_shortcode('wa_product_button', [__CLASS__, 'shortcode_product_button']);

        // Auto-inject for classic cart/checkout areas (for non-block themes)
        add_action('woocommerce_proceed_to_checkout', [__CLASS__, 'render_button_wrapper'], 99);
        add_action('woocommerce_review_order_after_submit', [__CLASS__, 'render_button_wrapper'], 9);

        // Also append to the block checkout (woocommerce/checkout)
        //add_filter('render_block', [__CLASS__, 'append_to_checkout_block'], 10, 2);

        // Scripts and AJAX
        add_action('wp_enqueue_scripts', [__CLASS__, 'scripts']);
        add_action('wp_ajax_wcwi_create_order', [__CLASS__, 'ajax_create_order']);
        add_action('wp_ajax_nopriv_wcwi_create_order', [__CLASS__, 'ajax_create_order']);

        // Enforce WhatsApp-only checkout on server-side
        add_action('woocommerce_checkout_process', function() {
            $s = WCWI_Admin::get_settings();
            if (!empty($s['whatsapp_number'])) {
                // Block normal checkout
                wc_add_notice(__('Please use the WhatsApp button to place your order.', 'wcwi'), 'error');
            }
        });

       
    }

    public static function scripts() {
        $post_id = get_queried_object_id();
        $has_shortcode = $post_id ? has_shortcode(get_post_field('post_content', $post_id), 'wa_order_button') : false;
        //$should = is_cart() || is_checkout() || $has_shortcode;
        $should = is_cart() || is_checkout() || is_product() || is_post_type_archive('product') || $has_shortcode;
        if (!$should) return;
       
    
        wp_enqueue_script('wcwi-js', WCWI_URL . 'assets/js/wcwi.js', ['jquery'], WCWI_VERSION, true);
          // Enqueue CSS
        wp_enqueue_style(
            'wcwi-css',
            WCWI_URL . 'assets/css/style.css', // Make sure this file exists in your plugin folder
            [],
            WCWI_VERSION
        );
    
        $s = WCWI_Admin::get_settings();
    
        wp_localize_script('wcwi-js', 'WCWI', [
            'ajax_url'     => admin_url('admin-ajax.php'),
            'nonce'        => wp_create_nonce('wcwi_nonce'),
            'creating'     => __('Creating WhatsApp order…', 'wcwi'),
            'button_label' => !empty($s['button_label_checkout']) ? $s['button_label_checkout'] : __('Place Order via WhatsApp', 'wcwi'),
            'button_color' => !empty($s['button_color']) ? $s['button_color'] : '#25D366',
            'hide_place_order' => !empty($s['hide_place_order']) && $s['hide_place_order'] === 'yes'
        ]);
    }

    public static function render_button_wrapper() {
        echo '<div class="wcwi-wrapper" style="margin-top:12px;">' . self::button_html() . '</div>';
    }

    public static function shortcode_button($atts = []) {
        $atts = shortcode_atts(['label' => ''], $atts, 'wa_order_button');
        return self::button_html($atts['label']);
    }

    private static function button_html($label = '') {
        $s = WCWI_Admin::get_settings();
        $text = $label ? $label : $s['button_label'];
        $disabled = empty($s['whatsapp_number']) ? ' disabled' : '';
        $title = empty($s['whatsapp_number']) ? esc_attr__('Set WhatsApp number in settings first', 'wcwi') : '';
        return '<button type="button" class="button alt wcwi-btn"'.$disabled.' title="'.$title.'">'.esc_html($text).'</button>';
    }

    /**
     * Append button into Block Checkout content
     */
    public static function append_to_checkout_block($block_content, $block) {
        // $block may be array or object; check blockName
        $block_name = is_array($block) && isset($block['blockName']) ? $block['blockName'] : (is_object($block) && isset($block->name) ? $block->name : '');
        if ($block_name === 'woocommerce/checkout') {
            return $block_content . '<div class="wcwi-wrapper" style="margin-top:12px;">' . self::button_html() . '</div>';
        }
        return $block_content;
    }
    /**
     * Show in product list page 
     */
    public static function shortcode_product_button($atts) {
        global $product;
    
        // if product is not set (e.g. on normal pages), allow passing id=""
        $atts = shortcode_atts(['id' => 0], $atts, 'wa_product_button');
        if (!$product && $atts['id']) {
            $product = wc_get_product(intval($atts['id']));
        }
        if (!$product) return '';
    
        $s = WCWI_Admin::get_settings();
        $wa_number = preg_replace('/\D+/', '', $s['whatsapp_number']);
    
        $msg = sprintf(
            __("Hello, I am interested in *%s* (%s).", "wcwi"),
            $product->get_name(),
            get_permalink($product->get_id())
        );
    
        $wa_url = "https://wa.me/{$wa_number}?text=" . rawurlencode($msg);
        $label = !empty($s['button_label_product']) ? $s['button_label_product'] : __('Inquiry via WhatsApp', 'wcwi');
    
        return '<a href="'.esc_url($wa_url).'" target="_blank" 
            class="wcwi-wa-product-btn wcwi-list-product" 
            style="background-color:'.esc_attr($s['button_color']).';">'
            . esc_html($label) .
            '</a>';
    }

    /**
     * AJAX: Create pending order + token + invoice + return WhatsApp URL
     */
    public static function ajax_create_order() {
        check_ajax_referer('wcwi_nonce', 'nonce');

        
    
        // Require WhatsApp button flag
            if (!isset($_POST['from_wcwi']) || $_POST['from_wcwi'] !== 'yes') {
                wp_send_json_error([
                    'message' => __('Please use the WhatsApp button to place your order.', 'wcwi')
                ]);
            }

        if (!WC()->cart || WC()->cart->is_empty()) {
            wp_send_json_error(['message' => __('Your cart is empty.', 'wcwi')]);
        }

        $s = WCWI_Admin::get_settings();
        $number = $s['whatsapp_number'];
        if (empty($number)) {
            wp_send_json_error(['message' => __('WhatsApp number not configured.', 'wcwi')]);
        }

        try {
            $order = wc_create_order();

            foreach (WC()->cart->get_cart() as $item) {
                $product = $item['data'];
                $qty = isset($item['quantity']) ? (int)$item['quantity'] : 1;
                $order->add_product($product, $qty, []);
            }

            // Prefill billing if logged in
            if (is_user_logged_in()) {
                $user_id = get_current_user_id();
                $user = get_userdata($user_id);
                if ($user) {
                    $order->set_customer_id($user_id);
                    $order->set_billing_first_name(get_user_meta($user_id, 'billing_first_name', true));
                    $order->set_billing_last_name(get_user_meta($user_id, 'billing_last_name', true));
                    $order->set_billing_email($user->user_email);
                    $order->set_billing_phone(get_user_meta($user_id, 'billing_phone', true));
                }
            }

            $order->calculate_totals();
            $order->set_status('pending');
            $order->save();

            // secure token
            $token = bin2hex(random_bytes(16));
            $order_id = $order->get_id();
            update_post_meta($order_id, '_wcwi_token', $token);

            $invoice_url = home_url(trailingslashit("wcwi-invoice/{$order_id}/{$token}"));

            $items_lines = [];
            foreach ($order->get_items() as $oi) {
                $items_lines[] = $oi->get_name() . ' × ' . $oi->get_quantity() . ' = ' . html_entity_decode(strip_tags(wc_price($oi->get_total(), ['currency' => $order->get_currency()])));
            }
            $items_str = implode("\n", $items_lines);

            $repl = [
                '{order_id}'   => $order_id,
                '{total}' => html_entity_decode(strip_tags(wc_price($order->get_total(), ['currency' => $order->get_currency()]))),
                '{invoice_url}'=> $invoice_url,
                '{items}'      => $items_str,
                '{name}'       => trim($order->get_billing_first_name().' '.$order->get_billing_last_name()),
                '{phone}'      => $order->get_billing_phone(),
            ];

            $message = strtr($s['message_template'], $repl);
            $wa_url = 'https://wa.me/' . rawurlencode($number) . '?text=' . rawurlencode($message);

            if ($s['clear_cart'] === 'yes') {
                WC()->cart->empty_cart();
            }

            wp_send_json_success(['wa_url' => $wa_url, 'invoice_url' => $invoice_url, 'order_id' => $order_id]);
        } catch (Throwable $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }


    

    
    
}



