<?php
defined( 'ABSPATH' ) || exit;

/**
 * Calculate & persist selling price for a product.
 */
function cwst_calculate_and_save_selling_price( $post_id, $buy_price ) {
    // 1) Fetch Business Settings
    $pp  = floatval( get_option( 'cwst_pp',  0 ) ); // Payment Processing %
    $adv = floatval( get_option( 'cwst_adv', 0 ) ); // Advertising (CPA)
    $gp1 = floatval( get_option( 'cwst_gp1', 0 ) ); // Global Profit 1
    $gp2 = floatval( get_option( 'cwst_gp2', 0 ) ); // Global Profit 2

    // 2) Determine per-product profit amount
    $ptype = get_post_meta( $post_id, '_cwst_profit_type', true ) ?: 'gp1';
    $custom = floatval( get_post_meta( $post_id, '_cwst_custom_profit', true ) );

    switch ( $ptype ) {
        case 'gp2':
            $profit = $gp2;
            break;
        case 'custom':
            $profit = $custom;
            break;
        case 'none':
            $profit = 0;
            break;
        case 'gp1':
        default:
            $profit = $gp1;
            break;
    }

    // 3) Run formula and round
    $sell = round(
        ( $buy_price + $adv + $profit ) * ( 1 + ( $pp / 100 ) ),
        wc_get_price_decimals()
    );

    // Debug logging
    if ( function_exists( 'cwse_log' ) ) {
        cwse_log( sprintf(
            "PID %d — buy=%.2f adv=%.2f profit=%.2f pp=%.2f%% => sell=%.2f (ptype=%s)",
            $post_id,
            $buy_price,
            $adv,
            $profit,
            $pp,
            $sell,
            $ptype
        ) );
    }

    // 4) Persist for other routines
    update_post_meta( $post_id, '_cwst_selling_price', $sell );

    return $sell;
}

/**
 * Forward a given selling price into WooCommerce product meta.
 */
function cwst_forward_selling_price_to_wc( $post_id, $sell ) {
    $current = floatval( get_post_meta( $post_id, '_regular_price', true ) );

    if ( $sell > 0 && $sell !== $current ) {
        update_post_meta( $post_id, '_regular_price', $sell );
        update_post_meta( $post_id, '_price',         $sell );
        delete_post_meta( $post_id, '_sale_price' );

        if ( function_exists( 'wc_delete_product_transients' ) ) {
            wc_delete_product_transients( $post_id );
        }
    }
}

/**
 * Convert EUR to store currency using selected method.
 */
function cwst_convert_eur_to_store_currency( $eur ) {
    $method   = get_option( 'cwst_rate_method', 'manual' );
    $currency = get_woocommerce_currency();
    $rate     = 1.0;

    if ( $method === 'host' ) {
        $rate = get_transient( 'cwst_rate_host' );
        if ( ! $rate ) {
            $response = wp_remote_get( "https://api.exchangerate.host/latest?base=EUR&symbols={$currency}" );
            if ( is_array( $response ) && ! is_wp_error( $response ) ) {
                $body = json_decode( wp_remote_retrieve_body( $response ), true );
                $rate = floatval( $body['rates'][ $currency ] ?? 1.0 );
                set_transient( 'cwst_rate_host', $rate, HOUR_IN_SECONDS );
            }
        }
    } elseif ( $method === 'era' ) {
        $key  = get_option( 'cwst_rate_api_key', '' );
        $rate = get_transient( 'cwst_rate_era' );
        if ( ! $rate && $key ) {
            $response = wp_remote_get( "https://v6.exchangerate-api.com/v6/{$key}/latest/EUR" );
            if ( is_array( $response ) && ! is_wp_error( $response ) ) {
                $body = json_decode( wp_remote_retrieve_body( $response ), true );
                $rate = floatval( $body['conversion_rates'][ $currency ] ?? 1.0 );
                set_transient( 'cwst_rate_era', $rate, HOUR_IN_SECONDS );
            }
        }
    } else {
        $rate = floatval( get_option( 'cwst_manual_rate', 1.0 ) );
    }

    return round( $eur * $rate, wc_get_price_decimals() );
}
