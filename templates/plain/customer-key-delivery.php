<?php if ( ! defined( 'ABSPATH' ) ) exit;

echo $email_heading . "\n\n";

echo "Hi " . $order->get_billing_first_name() . ",\n";
echo "Your order #" . $order->get_order_number() . " is complete.\n";
echo "Below are your license keys:\n\n";

foreach ( $order->get_items() as $item ) {
    $keys = $item->get_meta( 'Digital Product Keys', true );
    if ( ! $keys ) {
        continue;
    }
    echo $item->get_name() . " x" . $item->get_quantity() . "\n";
    echo "KEY:\n" . $keys . "\n\n";
}

$first   = current( $order->get_items() );
$upsells = $first ? wc_get_product( $first->get_product_id() )->get_upsell_ids() : [];

if ( $upsells ) {
    echo "Use Coupon: 10%OFFDLC to Enhance Your Game Even Further:\n";
    $count = 0;
    foreach ( $upsells as $upsell_id ) {
        if ( $count++ === 4 ) {
            break;
        }
        $prod = wc_get_product( $upsell_id );
        echo "- " . $prod->get_name() . " — " . wc_price( $prod->get_price() ) . "\n";
        echo "  " . $prod->get_permalink() . "\n";
    }
    echo "\n";
}

echo "Questions? Email " . get_option( 'admin_email' ) . "\n";
echo "© " . date( 'Y' ) . " " . get_bloginfo( 'name' ) . "\n";