<?php
if (!defined('ABSPATH')) exit;

class WCWI_Admin {
    public static function init() {
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_init', [__CLASS__, 'register_settings']);
        // enqueue admin assets for our settings page
        add_action('admin_enqueue_scripts', [__CLASS__, 'admin_assets']);
    }

    public static function menu() {
        add_submenu_page(
            'woocommerce',
            __('WhatsApp Checkout', 'wcwi'),
            __('WhatsApp Checkout', 'wcwi'),
            'manage_woocommerce',
            'wcwi-settings',
            [__CLASS__, 'render_page']
        );
    }

    public static function register_settings() {
        register_setting('wcwi_settings_group', 'wcwi_settings', [
            'type' => 'array',
            'sanitize_callback' => [__CLASS__, 'sanitize'],
            'default' => []
        ]);

        add_settings_section('wcwi_main', __('General', 'wcwi'), function() {
            echo '<p>'.esc_html__('Configure WhatsApp number and message template.', 'wcwi').'</p>';
        }, 'wcwi-settings');

        add_settings_field('whatsapp_number', __('WhatsApp Number', 'wcwi'), [__CLASS__, 'field_number'], 'wcwi-settings', 'wcwi_main');
        add_settings_field(
            'button_label_checkout',
            __('Checkout Button Label', 'wcwi'),
            [__CLASS__, 'field_label_checkout'],
            'wcwi-settings',
            'wcwi_main'
        );
        
        add_settings_field(
            'button_label_product',
            __('Product Inquiry Button Label', 'wcwi'),
            [__CLASS__, 'field_label_product'],
            'wcwi-settings',
            'wcwi_main'
        );
        add_settings_field('clear_cart', __('Clear Cart after creating order', 'wcwi'), [__CLASS__, 'field_clear'], 'wcwi-settings', 'wcwi_main');
        add_settings_field(
            'hide_place_order',
            __('Hide Default Place Order Button', 'wcwi'),
            [__CLASS__, 'field_hide_place_order'],
            'wcwi-settings',
            'wcwi_main'
        );
        add_settings_field('message_template', __('Message Template', 'wcwi'), [__CLASS__, 'field_template'], 'wcwi-settings', 'wcwi_main');
        add_settings_field('button_color', __('Button Color', 'wcwi'), [__CLASS__, 'field_color'], 'wcwi-settings', 'wcwi_main');
        add_settings_field('logo_url', __('Invoice Logo URL', 'wcwi'), [__CLASS__, 'field_logo_url'], 'wcwi-settings', 'wcwi_main');
        add_settings_field('thankyou_text', __('Thank You Text', 'wcwi'), [__CLASS__, 'field_thankyou_text'], 'wcwi-settings', 'wcwi_main');
    }

    public static function sanitize($input) {
        $out = get_option('wcwi_settings', []);
        $out['whatsapp_number'] = isset($input['whatsapp_number']) ? preg_replace('/[^0-9]/', '', $input['whatsapp_number']) : '';
        $out['button_label_checkout'] = isset($input['button_label_checkout'])
        ? sanitize_text_field($input['button_label_checkout'])
        : 'Order via WhatsApp';
        $out['button_label_product'] = isset($input['button_label_product'])
            ? sanitize_text_field($input['button_label_product'])
            : 'Inquiry via WhatsApp';
        $out['clear_cart']      = (isset($input['clear_cart']) && $input['clear_cart'] === 'yes') ? 'yes' : 'no';
        $out['message_template']= isset($input['message_template']) ? wp_kses_post($input['message_template']) : '';
        $out['button_color'] = isset($input['button_color']) ? sanitize_hex_color($input['button_color']) : '#25D366'; // WhatsApp green default
        $out['hide_place_order'] = (isset($input['hide_place_order']) && $input['hide_place_order'] === 'yes') ? 'yes' : 'no';
        $out['logo_url']      = isset($input['logo_url']) ? esc_url_raw($input['logo_url']) : ($out['logo_url'] ?? '');
        $out['thankyou_text'] = isset($input['thankyou_text']) ? wp_kses_post($input['thankyou_text']) : ($out['thankyou_text'] ?? '');
        return $out;
    }

    public static function get_settings() {
        $defaults = [
            'whatsapp_number'       => '',
            'button_label_checkout' => __('Order via WhatsApp', 'wcwi'),
            'button_label_product'  => __('Inquiry via WhatsApp', 'wcwi'),
            'clear_cart'            => 'no',
            'message_template'      => "Hello! I'd like to place an order.\nOrder #{order_id}\nTotal: {total}\nItems:\n{items}\nInvoice: {invoice_url}",
            'button_color'          => '#25D366',
            'hide_place_order'      => 'yes',
            'logo_url'              => WCWI_URL . 'assets/img/logo.png',
            'thankyou_text'         => __('Thank you for your purchase!', 'wcwi'),
        ];
        $saved = get_option('wcwi_settings', []);
        return wp_parse_args(is_array($saved) ? $saved : [], $defaults);
    }

    public static function field_number() {
        $s = self::get_settings();
        echo '<input type="text" name="wcwi_settings[whatsapp_number]" value="'.esc_attr($s['whatsapp_number']).'" class="regular-text" placeholder="e.g. 918765432109">';
        echo '<p class="description">'.esc_html__('Enter full international number WITHOUT + (example: 918765432109 for India).', 'wcwi').'</p>';
    }

    public static function field_label() {
        $s = self::get_settings();
        echo '<input type="text" name="wcwi_settings[button_label]" value="'.esc_attr($s['button_label']).'" class="regular-text">';
    }
    public static function field_label_checkout() {
        $s = self::get_settings();
        echo '<input type="text" name="wcwi_settings[button_label_checkout]" value="'.esc_attr($s['button_label_checkout']).'" class="regular-text">';
    }
    
    public static function field_label_product() {
        $s = self::get_settings();
        echo '<input type="text" name="wcwi_settings[button_label_product]" value="'.esc_attr($s['button_label_product']).'" class="regular-text">';
    }

    public static function field_clear() {
        $s = self::get_settings();
        $checked = ($s['clear_cart'] === 'yes') ? 'checked' : '';
        echo '<label><input type="checkbox" name="wcwi_settings[clear_cart]" value="yes" '. $checked .' /> ' . __('Empty cart after creating the WhatsApp order', 'wcwi') . '</label>';
    }

    public static function field_template() {
        $s = self::get_settings();
        echo '<textarea name="wcwi_settings[message_template]" rows="7" class="large-text">'.esc_textarea($s['message_template']).'</textarea>';
        echo '<p class="description">'.__('Placeholders allowed: {order_id}, {total}, {invoice_url}, {items}, {name}, {phone}', 'wcwi').'</p>';
    }

    public static function render_page() {
        echo '<div class="wrap">';
        echo '<h1>'.esc_html__('WhatsApp Checkout', 'wcwi').'</h1>';
        echo '<form method="post" action="options.php">';
        settings_fields('wcwi_settings_group');
        do_settings_sections('wcwi-settings');
        submit_button();
        echo '</form>';
        echo '<hr />';
        echo '<h2>'.esc_html__('Shortcode', 'wcwi').'</h2>';
        echo '<p><code>[wa_order_button]</code> — shows WhatsApp button on checkout, creates a WooCommerce order.</p>';
        echo '<p><code>[wa_product_button]</code> — shows WhatsApp button on single product or product list (opens product info in WhatsApp).</p>';
        echo '<p>You can also pass a product ID: <code>[wa_product_button id="123"]</code>.</p>';
        echo '</div>';
    }

    public static function field_color() {
        $s = self::get_settings();
        echo '<input type="text" class="wcwi-color-field" name="wcwi_settings[button_color]" value="'.esc_attr($s['button_color']).'" />';
        echo '<p class="description">'.esc_html__('Pick a button background color.', 'wcwi').'</p>';

    }

    public static function field_hide_place_order() {
        $s = self::get_settings();
        $checked = (isset($s['hide_place_order']) && $s['hide_place_order'] === 'yes') ? 'checked' : '';
        echo '<label><input type="checkbox" name="wcwi_settings[hide_place_order]" value="yes" ' . $checked . ' /> ' . __('Hide the default Place Order button on checkout page', 'wcwi') . '</label>';
    }

    public static function admin_assets($hook) {
        if ($hook !== 'woocommerce_page_wcwi-settings') return;
        // Media uploader
        wp_enqueue_media();
        // Color picker
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wcwi-color-picker', WCWI_URL . 'assets/js/color-picker.js', ['wp-color-picker', 'jquery'], WCWI_VERSION, true);
    
        
        wp_enqueue_script('wcwi-admin-js', WCWI_URL . 'assets/js/fileupload.js', ['jquery'], WCWI_VERSION, true);
    }

    public static function field_logo_url() {
        $s = self::get_settings();
        $val = isset($s['logo_url']) ? $s['logo_url'] : '';
    
        echo '<input type="text" id="wcwi_logo_url" name="wcwi_settings[logo_url]" value="'.esc_attr($val).'" class="regular-text" placeholder="https://example.com/logo.png" />';
        echo ' <button type="button" class="button" id="wcwi_logo_upload">'.esc_html__('Upload', 'wcwi').'</button>';
        echo '<p class="description">'.esc_html__('Enter or upload your invoice logo URL.', 'wcwi').'</p>';
    
        // preview container
        $img_style = $val ? '' : 'display:none;';
        echo '<div style="margin-top:8px;"><img id="wcwi_logo_preview" src="'.esc_url($val).'" style="max-height:60px;'.$img_style.'" alt="Logo preview"></div>';
    }
    
    public static function field_thankyou_text() {
        $s   = self::get_settings();
        $val = isset($s['thankyou_text']) ? $s['thankyou_text'] : '';
        echo '<textarea name="wcwi_settings[thankyou_text]" rows="3" class="large-text">'.esc_textarea($val).'</textarea>';
        echo '<p class="description">'.esc_html__('Text shown at the bottom of invoices (HTML allowed).', 'wcwi').'</p>';
    }
    
    
}
