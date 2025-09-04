<?php
/** @var WC_Order $order */
if (!defined('ABSPATH')) exit;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php echo esc_html__('Invoice', 'wcwi'); ?> #<?php echo esc_html($order->get_id()); ?></title>
<link rel="stylesheet" href="<?php echo esc_url( WCWI_URL . 'assets/css/invoice.css' ); ?>" />
</head>
<body>
<div class="container">
    <?php 
    $s = WCWI_Admin::get_settings();
    $logo     = !empty($s['logo_url']) ? $s['logo_url'] : WCWI_URL . 'assets/img/logo.png';
    $thankyou = !empty($s['thankyou_text']) ? $s['thankyou_text'] : 'Thank you for your purchase!';
    ?>
    <!-- Header -->
    <div class="header">
        <div class="logo">
        <img src="<?php echo esc_url($logo); ?>" alt="Logo" style="max-height:60px;">
        </div>
        <div class="company-info">
            <strong><?php bloginfo('name'); ?></strong><br>
            <?php echo nl2br(esc_html(get_option('wcwi_company_address', '123 Business Street, City'))); ?><br>
            Phone: <?php echo esc_html(get_option('wcwi_company_phone', '+91 9876543210')); ?><br>
            Email: <?php echo esc_html(get_option('wcwi_company_email', get_bloginfo('admin_email'))); ?>
        </div>
    </div>

    <!-- Invoice Meta -->
    <div style="display:flex; justify-content:space-between; margin-bottom: 16px;">
        <div>
            <div class="title">Invoice #<?php echo esc_html($order->get_id()); ?></div>
            <div class="muted small">Customer: <?php echo esc_html( $order->get_formatted_billing_full_name() ); ?></div>
            <div class="muted small">Date: <?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></div>
            <div class="muted small">Status: <?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></div>
        </div>
        <div>
            <button class="btn" onclick="window.print()">Print PDF</button>
            <a class="btn" href="?<?php echo esc_attr( http_build_query( array_merge($_GET, ['download' => '1']) ) ); ?>">Download</a>
        </div>
    </div>

    <!-- Addresses -->
    <div style="display:flex; gap:24px;">
        <div style="flex:1;">
            <h3>Billing</h3>
            <div class="small">
                <?php echo wp_kses_post( $order->get_formatted_billing_address() ?: '—' ); ?><br/>
                <?php echo esc_html( $order->get_billing_email() ); ?><br/>
                <?php echo esc_html( $order->get_billing_phone() ); ?>
            </div>
        </div>
        <div style="flex:1;">
            <h3>Shipping</h3>
            <div class="small">
                <?php echo wp_kses_post( $order->get_formatted_shipping_address() ?: '—' ); ?>
            </div>
        </div>
    </div>

    <!-- Order Items -->
    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($order->get_items() as $item): ?>
            <tr>
                <td><?php echo esc_html($item->get_name()); ?></td>
                <td><?php echo esc_html($item->get_quantity()); ?></td>
                <td><?php echo wp_kses_post( wc_price($item->get_total(), ['currency' => $order->get_currency()]) ); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2">Subtotal</td>
                <td><?php echo wp_kses_post( wc_price($order->get_subtotal(), ['currency' => $order->get_currency()]) ); ?></td>
            </tr>
            <?php foreach ($order->get_items('shipping') as $ship): ?>
            <tr>
                <td colspan="2">Shipping (<?php echo esc_html($ship->get_name()); ?>)</td>
                <td><?php echo wp_kses_post( wc_price($ship->get_total(), ['currency' => $order->get_currency()]) ); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php foreach ($order->get_taxes() as $tax): ?>
            <tr>
                <td colspan="2"><?php echo esc_html($tax->get_label()); ?></td>
                <td><?php echo wp_kses_post( wc_price($tax->get_tax_total(), ['currency' => $order->get_currency()]) ); ?></td>
            </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="2">Total</td>
                <td><?php echo wp_kses_post( wc_price($order->get_total(), ['currency' => $order->get_currency()]) ); ?></td>
            </tr>
        </tfoot>
    </table>

    <!-- Footer -->
    <div class="footer">
        <p style="font-size: 19px;font-weight: bold;"><?php echo esc_html($thankyou); ?><br>
        Powered by <strong><?php bloginfo('name'); ?></strong></p>
    </div>
</div>
</body>
</html>
