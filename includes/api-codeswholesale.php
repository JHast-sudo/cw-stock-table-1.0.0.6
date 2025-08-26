<?php
defined( 'ABSPATH' ) || exit;

/**
 * Clear all mode-specific caches (useful when switching between live/sandbox)
 */
function cwst_clear_mode_caches() {
    // Clear tokens for both modes
    delete_transient( 'cwst_token_live' );
    delete_transient( 'cwst_token_sandbox' );
    
    // Clear all product caches (both live and sandbox)
    global $wpdb;
    $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_cwst_product_live_%'" );
    $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_cwst_product_live_%'" );
    $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_cwst_product_sandbox_%'" );
    $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_cwst_product_sandbox_%'" );
    
    cwse_log( "🧹 Cleared all mode-specific caches (live & sandbox)" );
}

/**
 * Simple logger to cwse-export.log in wp-content.
 * Updated to use conditional logging based on settings
 */
if ( ! function_exists( 'cwse_log' ) ) {
    function cwse_log( $message, $level = 'info', $context = [] ) {
        // Use the new conditional logging system
        if ( function_exists( 'cwst_log' ) ) {
            cwst_log( $message, $level );
        } else {
            // Fallback for early loading
            if ( function_exists( 'wc_get_logger' ) ) {
                wc_get_logger()->log( $level, $message, array_merge( [ 'source' => 'cwse-export' ], (array) $context ) );
            } else {
                error_log( "[cwse-export] {$message}" );
            }
        }
    }
}

/**
 * Check account balance via V2 API
 * Returns the balance amount or WP_Error on failure
 */
function cwst_check_account_balance( $token ) {
    $cfg = cwst_get_cws_config();
    
    // Prepare the request URL for account balance
    $url = $cfg['base'] . '/v2/accounts/current';
    
    cwse_log( "🏦 Checking account balance via {$url}" );
    
    $response = wp_remote_get( $url, [
        'headers' => [ 'Authorization' => "Bearer {$token}" ],
        'timeout' => 15,
    ] );

    if ( is_wp_error( $response ) ) {
        cwse_log( "❌ Balance check failed: " . $response->get_error_message() );
        return new WP_Error( 'balance_check_failed', 'Unable to check account balance: ' . $response->get_error_message() );
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( $code !== 200 ) {
        cwse_log( "❌ Balance check HTTP error: {$code} - Response: " . wp_remote_retrieve_body( $response ) );
        return new WP_Error( 'balance_check_error', "Balance check failed with HTTP {$code}" );
    }

    // V2 API returns account info with money.value field
    if ( ! isset( $body['money']['value'] ) ) {
        cwse_log( "❌ No money.value field in response: " . print_r( $body, true ) );
        return new WP_Error( 'balance_missing', 'Balance information not available' );
    }

    $balance = floatval( $body['money']['value'] );
    cwse_log( "✅ Account balance: €{$balance}" );
    
    return $balance;
}

/**
 * Pre-flight check: Validate if order can be fulfilled
 * Checks both stock availability and account balance before auto-completing
 */
function cwst_preflight_check_order( $order_id, $token ) {
    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        return new WP_Error( 'order_not_found', 'Order not found' );
    }

    $results = [
        'stock_available' => true,
        'balance_sufficient' => true,
        'total_cost' => 0,
        'balance' => 0,
        'issues' => []
    ];

    // 1. Check stock availability for all CWS products and calculate total cost
    foreach ( $order->get_items() as $item ) {
        $prod_id = $item->get_product_id();
        $cws_id = get_post_meta( $prod_id, '_cwst_assoc_cws_id', true );
        $quantity = $item->get_quantity();

        if ( ! $cws_id ) {
            continue; // Skip non-CWS products
        }

        cwse_log( "Pre-flight: Checking stock for CWS ID {$cws_id} qty={$quantity}" );
        $stock_check = cwst_check_stock_availability( $cws_id, $quantity, $token );

        if ( is_wp_error( $stock_check ) ) {
            // ✅ CHECK LOCAL STOCK BEFORE MARKING AS UNAVAILABLE
            $local_stock_available = false;
            if ( function_exists('cwst_is_local_stock_enabled') && cwst_is_local_stock_enabled() ) {
                $local_stock_count = function_exists('cwst_get_local_stock_count') ? 
                    cwst_get_local_stock_count( $prod_id ) : 0;
                
                if ( $local_stock_count >= $quantity ) {
                    $local_stock_available = true;
                    cwse_log( "Pre-flight: CWS stock failed, but local stock sufficient: {$local_stock_count} >= {$quantity}" );
                    // Don't add to total_cost since local stock doesn't require CWS purchase
                } else {
                    cwse_log( "Pre-flight: CWS stock failed, local stock insufficient: {$local_stock_count} < {$quantity}" );
                }
            }
            
            if ( !$local_stock_available ) {
                $results['stock_available'] = false;
                $results['issues'][] = "Stock unavailable: {$item->get_name()} - " . $stock_check->get_error_message();
                cwse_log( "Pre-flight: Stock check failed for {$cws_id}: " . $stock_check->get_error_message() );
            }
        } else {
            // Get product data to calculate cost
            $product_data = cwst_fetch_product( $cws_id, $token );
            if ( isset( $product_data['raw_eur'] ) && $product_data['raw_eur'] > 0 ) {
                $cost_per_item = floatval( $product_data['raw_eur'] );
                $results['total_cost'] += $cost_per_item * $quantity;
                cwse_log( "Pre-flight: Product {$cws_id} cost: €{$cost_per_item} x {$quantity}" );
            }
        }
    }

    // 2. Check account balance if stock is available (optional check - don't block on API issues)
    if ( $results['stock_available'] && $results['total_cost'] > 0 ) {
        $balance_check = cwst_check_account_balance( $token );
        
        if ( is_wp_error( $balance_check ) ) {
            // Don't block the order if balance check fails - just warn
            $results['issues'][] = "Balance verification unavailable: " . $balance_check->get_error_message();
            cwse_log( "Pre-flight: Balance check failed (non-blocking): " . $balance_check->get_error_message(), 'warning' );
            // Keep balance_sufficient as true since we can't verify
        } else {
            $results['balance'] = $balance_check;
            
            if ( $balance_check < $results['total_cost'] ) {
                $results['balance_sufficient'] = false;
                $results['issues'][] = "Insufficient funds: €{$balance_check} available, €{$results['total_cost']} required";
                cwse_log( "Pre-flight: Insufficient balance - need €{$results['total_cost']}, have €{$balance_check}" );
            } else {
                cwse_log( "Pre-flight: Balance sufficient - have €{$balance_check}, need €{$results['total_cost']}" );
            }
        }
    }

    return $results;
}

/**
 * Return CWS config based on sandbox toggle.
 */
function cwst_get_cws_config() {
    $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
    $base        = $use_sandbox
        ? 'https://sandbox.codeswholesale.com'
        : 'https://api.codeswholesale.com';

    cwse_log( "🔧 CWS Config: base={$base}" );

    return [
        'base'   => $base,
        'client' => $use_sandbox
            ? get_option( 'cwst_sandbox_client', '' )
            : get_option( 'cwst_client_id' ),
        'secret' => $use_sandbox
            ? get_option( 'cwst_sandbox_secret', '' )
            : get_option( 'cwst_client_secret' ),
    ];
}


/**
 * Retrieve and cache OAuth token.
 */
function cwst_get_token() {
    $cfg       = cwst_get_cws_config();
    $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
    $cache_key = 'cwst_token_' . ( $use_sandbox ? 'sandbox' : 'live' );

    cwse_log( '🔧 Fetching token – config: ' . print_r( $cfg, true ) );

    if ( $token = get_transient( $cache_key ) ) {
        cwse_log( "✅ Token from cache: {$token}" );
        return $token;
    }

    $url      = $cfg['base'] . '/oauth/token';
    $response = wp_remote_post( $url, [
        'body'    => [
            'grant_type'    => 'client_credentials',
            'client_id'     => $cfg['client'],
            'client_secret' => $cfg['secret'],
        ],
        'timeout' => 15,
    ] );

    if ( is_wp_error( $response ) ) {
        cwse_log( "❌ Token request failed: " . $response->get_error_message() );
        return false;
    }

    $body = json_decode( wp_remote_retrieve_body( $response ) );
    if ( empty( $body->access_token ) ) {
        cwse_log( "❌ No access token returned: " . print_r( $body, true ) );
        return false;
    }

    set_transient( $cache_key, $body->access_token, $body->expires_in );
    cwse_log( "✅ New token retrieved: {$body->access_token}" );

    return $body->access_token;
}

/**
 * Fetch a product from the CWS API, with caching.
 */
function cwst_fetch_product( $id, $token, $force_refresh = false ) {
    $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
    $cache_key = 'cwst_product_' . ( $use_sandbox ? 'sandbox' : 'live' ) . '_' . md5( $id );

    if ( ! $force_refresh && ( $cached = get_transient( $cache_key ) ) !== false ) {
        cwse_log( "📦 Using cached product for {$id}" );
        return $cached;
    }

    $cfg      = cwst_get_cws_config();
    $endpoint = "{$cfg['base']}/v2/products/{$id}";
    $response = wp_remote_get( $endpoint, [
        'headers' => [ 'Authorization' => "Bearer {$token}" ],
        'timeout' => 20,
    ] );

    if ( is_wp_error( $response ) ) {
        cwse_log( "❌ HTTP error for product {$id}: " . $response->get_error_message() );
        return [
            'id'      => $id,
            'name'    => 'Fetch Error',
            'stock'   => 0,
            'raw_eur' => 0,
            'price'   => 0,
            'valid'   => false,
        ];
    }

    // ✅ Check HTTP status code for better error handling
    $http_code = wp_remote_retrieve_response_code( $response );
    $raw = wp_remote_retrieve_body( $response );
    cwse_log( "🔎 Fetched response for {$id} (HTTP {$http_code}): {$raw}" );

    // ✅ Handle 404 specifically for sandbox mode
    if ( $http_code === 404 ) {
        $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
        $name = $use_sandbox ? 'Not Available (Sandbox)' : 'Product Not Found';
        cwse_log( "🚫 Product {$id} not found (404) - returning unavailable status" );
        return [
            'id'      => $id,
            'name'    => $name,
            'stock'   => 0,
            'raw_eur' => 0,
            'price'   => 0,
            'valid'   => false,
        ];
    }

    // ✅ Handle other HTTP errors
    if ( $http_code !== 200 ) {
        cwse_log( "❌ HTTP {$http_code} error for product {$id}" );
        return [
            'id'      => $id,
            'name'    => "HTTP {$http_code} Error",
            'stock'   => 0,
            'raw_eur' => 0,
            'price'   => 0,
            'valid'   => false,
        ];
    }

    $data = json_decode( $raw );
    if ( ! is_object( $data ) ) {
        return [
            'id'      => $id,
            'name'    => 'Invalid JSON',
            'stock'   => 0,
            'raw_eur' => 0,
            'price'   => 0,
            'valid'   => false,
        ];
    }

    $stock   = property_exists( $data, 'quantity' ) && is_numeric( $data->quantity )
        ? (int) $data->quantity
        : 0;  // ✅ Changed from null to 0
    $raw_eur = isset( $data->prices[0]->value )
        ? (float) $data->prices[0]->value
        : 0.0;
    $price   = cwst_convert_from_eur( $raw_eur );

    // ✅ Extract platform information from CWS API
    $platform = '';
    if ( property_exists( $data, 'platform' ) && !empty( $data->platform ) ) {
        $platform = sanitize_text_field( $data->platform );
    }

    // ✅ Extract regions information from CWS API
    $regions = [];
    if ( property_exists( $data, 'regions' ) && is_array( $data->regions ) ) {
        foreach ( $data->regions as $region ) {
            if ( is_string( $region ) ) {
                $regions[] = sanitize_text_field( $region );
            } elseif ( is_object( $region ) && property_exists( $region, 'name' ) ) {
                $regions[] = sanitize_text_field( $region->name );
            }
        }
    }

    $parsed = [
        'id'      => $id,
        'name'    => $data->name ?? 'Unknown',
        'stock'   => $stock,
        'raw_eur' => $raw_eur,
        'price'   => $price,
        'platform' => $platform,
        'regions' => $regions,
        'valid'   => true,
    ];

    set_transient( $cache_key, $parsed, 12 * HOUR_IN_SECONDS );
    return $parsed;
}


/**
 * Reserve & purchase a product in one step via V2 /orders.
 */
function cwst_reserve_cws_product( $product_cws_id, $quantity, $token ) {
    cwse_log( 'RESERVE loaded from: ' . __FILE__ );
    $cfg = cwst_get_cws_config();
    $url = "{$cfg['base']}/v2/orders";

  
  // XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX
  // Build the payload per CodesWholesale V2 API documentation
  // V2 uses products array with productId instead of items array with offerId
    $body = [
        'products' => [
            [
                'productId' => $product_cws_id,
                'quantity'  => intval( $quantity ),
            ],
        ],
        // Removed currency, customerOrderId - not required for V2 balance orders
    ];
    
    // XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX

    $args = [
        'headers' => [
            'Authorization' => "Bearer {$token}",
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
        ],
        'body'    => wp_json_encode( $body ),
        'timeout' => 30,
    ];

    cwse_log( "→ ORDER REQUEST to {$url}" );
    cwse_log( "REQUEST ARGS: " . print_r( $args, true ) );

    $resp = wp_remote_post( $url, $args );
    cwse_log( "← ORDER RESPONSE RAW: " . print_r( $resp, true ) );

    // Handle HTTP errors
    if ( is_wp_error( $resp ) ) {
        cwse_log( "💥 ORDER HTTP ERROR: " . $resp->get_error_message() );
        return new WP_Error( 'http_error', $resp->get_error_message() );
    }

    $code          = wp_remote_retrieve_response_code( $resp );
    $response_body = wp_remote_retrieve_body( $resp );
    cwse_log( "← ORDER HTTP {$code}: {$response_body}" );

    if ( 200 !== $code ) {
        if ( 402 === $code ) {
            cwse_log( "⚠️ ORDER INSUFFICIENT FUNDS (402)" );
            return new WP_Error(
                'insufficient_funds',
                'Digital key provider account has insufficient funds.'
            );
        }

        $json = json_decode( $response_body, true );
        $msg  = $json['developerMessage'] ?? $json['message'] ?? $response_body;
        return new WP_Error( "cws_error_{$code}", $msg );
    }

    // Success: return decoded JSON (includes ['id'] and ['items'] with license keys)
    return json_decode( $response_body, true );
}

/**
 * Deprecate split reservation/checkout in V2; single /orders call covers both.
 */
function cwst_checkout_cws_reservation( $reservation_id, $token ) {
    return new WP_Error(
        'deprecated',
        'cwst_checkout_cws_reservation() is deprecated—use cwst_reserve_cws_product() with V2 API instead.'
    );
}

/**
 * Fetch a live EUR→Store currency exchange rate, with caching.
 */
function cwst_get_live_rate( $to ) {
    $method = get_option( 'cwst_rate_method', 'manual' );
    if ( 'manual' === $method ) {
        return floatval( get_option( 'cwst_manual_rate', 1.0 ) );
    }

    $transient_key = "cwst_exrate_EUR_{$to}";
    if ( $cached = get_transient( $transient_key ) ) {
        return $cached;
    }

    if ( 'host' === $method ) {
        $url = "https://api.exchangerate.host/latest?base=EUR&symbols={$to}";
    } elseif ( 'era' === $method ) {
        $key = get_option( 'cwst_rate_api_key', '' );
        if ( empty( $key ) ) {
            return new WP_Error( 'no_api_key', 'Missing ExchangeRate-API.com key.' );
        }
        $url = "https://v6.exchangerate-api.com/v6/{$key}/latest/EUR";
    } else {
        return new WP_Error( 'invalid_method', 'Unknown conversion method.' );
    }

    $resp = wp_remote_get( $url, [ 'timeout' => 10 ] );
    if ( is_wp_error( $resp ) ) {
        return $resp;
    }

    $body = json_decode( wp_remote_retrieve_body( $resp ), true );
    if ( ! is_array( $body ) ) {
        return new WP_Error( 'bad_response', 'Invalid JSON from rate provider.' );
    }

    $rate = ( 'host' === $method )
        ? floatval( $body['rates'][ $to ] ?? 0 )
        : floatval( $body['conversion_rates'][ $to ] ?? 0 );

    if ( $rate <= 0 ) {
        return new WP_Error( 'rate_zero', 'Received zero or missing rate.' );
    }

    set_transient( $transient_key, $rate, 12 * HOUR_IN_SECONDS );
    return $rate;
}

/**
 * Convert a price in EUR → the store’s base currency.
 */
function cwst_convert_from_eur( $eur_price ) : float {
    $to   = get_woocommerce_currency();
    $rate = cwst_get_live_rate( $to );
    if ( is_wp_error( $rate ) ) {
        $rate = floatval( get_option( 'cwst_manual_rate', 1.0 ) );
    }
    return $eur_price * $rate;
}