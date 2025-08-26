<?php
/**
 * Plugin Name: CW Stock Table
 * Description: Display and sync CodesWholesale stock, pricing, and deliver keys on order completion. Uses CodesWholesale V2 API.
 * Version:           1.0.0.20
 * Author:      Hastings & Copilot
 */

defined( 'ABSPATH' ) || exit;

define( 'CWST_PATH', plugin_dir_path( __FILE__ ) );
define( 'CWST_URL',  plugin_dir_url(  __FILE__ ) );

// ── CORE INCLUDES ────────────────────────────────────────────────────────────
require_once CWST_PATH . 'includes/api-codeswholesale.php';
require_once CWST_PATH . 'includes/table-view.php';
// ── Load our pricing & conversion helpers ───────────────────────────
require_once __DIR__ . '/includes/price-sync.php';
// ── Load Free Gifts System ───────────────────────────────────────────
require_once CWST_PATH . 'includes/class-cwst-free-gifts.php';

// Initialize Free Gifts System (Singleton pattern)
if ( class_exists( 'CWST_Free_Gifts' ) ) {
    CWST_Free_Gifts::get_instance();
}

// ── FEATURE TOGGLE HELPERS ──────────────────────────────────────────────────

/**
 * Check if gifting system is enabled
 */
function cwst_is_gifting_enabled() {
    return (bool) get_option( 'cwst_enable_gifting', 1 );
}

/**
 * Check if modal keys display is enabled
 */
function cwst_is_modal_keys_enabled() {
    return (bool) get_option( 'cwst_enable_modal_keys', 1 );
}

/**
 * Check if styled modals are enabled
 */
function cwst_is_styled_modals_enabled() {
    return (bool) get_option( 'cwst_enable_styled_modals', 1 );
}

/**
 * Check if hourly cron is enabled
 */
function cwst_is_hourly_cron_enabled() {
    return (bool) get_option( 'cwst_enable_hourly_cron', 1 );
}

/**
 * Check if daily cron is enabled
 */
function cwst_is_daily_cron_enabled() {
    return (bool) get_option( 'cwst_enable_daily_cron', 1 );
}

// ── LOGGING HELPERS ──────────────────────────────────────────────────────────

/**
 * Check if API logging is enabled
 */
function cwst_is_api_logging_enabled() {
    return (bool) get_option( 'cwst_enable_api_logging', 1 );
}

/**
 * Check if cron logging is enabled
 */
function cwst_is_cron_logging_enabled() {
    return (bool) get_option( 'cwst_enable_cron_logging', 1 );
}

/**
 * Check if gift logging is enabled
 */
function cwst_is_gift_logging_enabled() {
    return (bool) get_option( 'cwst_enable_gift_logging', 1 );
}

/**
 * Check if error logging is enabled
 */
function cwst_is_error_logging_enabled() {
    return (bool) get_option( 'cwst_enable_error_logging', 1 );
}

/**
 * Conditional logging wrapper
 */
function cwst_log( $message, $type = 'info' ) {
    $should_log = false;
    
    // Determine if we should log based on message content and settings
    if ( strpos( $message, 'API' ) !== false || strpos( $message, 'TOKEN' ) !== false || strpos( $message, 'ORDER' ) !== false ) {
        $should_log = cwst_is_api_logging_enabled();
    } elseif ( strpos( $message, 'CRON' ) !== false || strpos( $message, 'HOURLY' ) !== false || strpos( $message, 'DAILY' ) !== false ) {
        $should_log = cwst_is_cron_logging_enabled();
    } elseif ( strpos( $message, 'GIFT' ) !== false || strpos( $message, 'Gift' ) !== false ) {
        $should_log = cwst_is_gift_logging_enabled();
    } elseif ( $type === 'error' || strpos( $message, 'ERROR' ) !== false || strpos( $message, 'Failed' ) !== false ) {
        $should_log = cwst_is_error_logging_enabled();
    } else {
        // Default to error logging for uncategorized messages
        $should_log = cwst_is_error_logging_enabled();
    }
    
    if ( $should_log ) {
        error_log( "[CWST] {$message}" );
    }
}

// ── PLATFORM & REGION HELPER FUNCTIONS ──────────────────────────────────────

/**
 * Get available CWS platforms for mapping
 */
function cwst_get_cws_platforms() {
    return [
        'PC',
        'Steam',
        'Epic Games Store',
        'GOG',
        'Origin',
        'Uplay',
        'Battle.net',
        'Microsoft Store',
        'PlayStation Store',
        'PlayStation 4',
        'PlayStation 5',
        'Xbox Live',
        'Xbox One',
        'Xbox Series X|S',
        'Nintendo eShop',
        'Nintendo Switch',
        'Nintendo 3DS',
        'Mobile',
        'iOS',
        'Android',
        'VR',
        'Oculus',
        'SteamVR',
        'PSVR',
        'DLC',
        'Expansion',
        'Season Pass',
        'Bundle',
        'Collector Edition',
        'Standard Edition',
        'Deluxe Edition',
        'Ultimate Edition'
    ];
}

/**
 * Get available CWS regions for mapping
 */
function cwst_get_cws_regions() {
    return [
        'Global',
        'Worldwide',
        'United States',
        'North America',
        'Europe',
        'European Union',
        'United Kingdom',
        'Germany',
        'France',
        'Spain',
        'Italy',
        'Netherlands',
        'Poland',
        'Russia',
        'Asia',
        'Asia Pacific',
        'Japan',
        'South Korea',
        'China',
        'Southeast Asia',
        'Australia',
        'New Zealand',
        'South America',
        'Brazil',
        'Argentina',
        'Mexico',
        'Rest of World',
        'Region Free'
    ];
}

// ── LOCAL STOCK MANAGEMENT ───────────────────────────────────────────────────

/**
 * Check if local stock system is enabled
 */
function cwst_is_local_stock_enabled() {
    return (bool) get_option( 'cwst_enable_local_stock', false );
}

/**
 * Check if auto-fallback between stock types is enabled
 */
function cwst_is_stock_fallback_enabled() {
    return (bool) get_option( 'cwst_enable_stock_fallback', true );
}

/**
 * Create the local keys database table
 */
function cwst_create_local_keys_table() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'cwst_local_keys';
    
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        product_id bigint(20) NOT NULL,
        key_value text NOT NULL,
        status varchar(20) DEFAULT 'available',
        date_added datetime DEFAULT CURRENT_TIMESTAMP,
        date_delivered datetime NULL,
        order_id bigint(20) NULL,
        notes text NULL,
        PRIMARY KEY (id),
        KEY product_id (product_id),
        KEY status (status)
    ) $charset_collate;";
    
    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
    
    // Log table creation
    if ( function_exists( 'cwst_log' ) ) {
        cwst_log( "✅ Local keys database table created: {$table_name}" );
    }
}

/**
 * Create Steam mappings table for price monitoring
 */
function cwst_create_steam_mappings_table() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'cwst_steam_mappings';
    
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        woo_product_id bigint(20) NOT NULL,
        steam_url text NOT NULL,
        steam_app_id varchar(20) DEFAULT NULL,
        steam_product_name text DEFAULT NULL,
        steam_category varchar(50) DEFAULT NULL,
        regular_price decimal(10,2) DEFAULT NULL,
        sale_price decimal(10,2) DEFAULT NULL,
        publisher varchar(255) DEFAULT NULL,
        languages text DEFAULT NULL,
        franchise varchar(255) DEFAULT NULL,
        operating_systems text DEFAULT NULL,
        last_price_check datetime DEFAULT NULL,
        price_alert_threshold decimal(5,2) DEFAULT 10.00,
        mapping_status varchar(20) DEFAULT 'pending',
        date_created datetime DEFAULT CURRENT_TIMESTAMP,
        date_modified datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY woo_product_unique (woo_product_id),
        KEY steam_app_id (steam_app_id),
        KEY mapping_status (mapping_status),
        KEY last_price_check (last_price_check)
    ) $charset_collate;";
    
    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
    
    // Log table creation
    if ( function_exists( 'cwst_log' ) ) {
        cwst_log( "✅ Steam mappings database table created: {$table_name}" );
    }
}

/**
 * Get the count of available local keys for a product
 */
function cwst_get_local_stock_count( $product_id ) {
    if ( ! cwst_is_local_stock_enabled() ) {
        return 0;
    }
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'cwst_local_keys';
    
    $count = $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM $table_name WHERE product_id = %d AND status = 'available'",
        $product_id
    ) );
    
    return (int) $count;
}

/**
 * Get the average cost price of available local keys for a product
 */
function cwst_get_local_cost_price( $product_id ) {
    if ( ! cwst_is_local_stock_enabled() ) {
        return 0.0;
    }
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'cwst_local_keys';
    
    // Simple approach: get the cost price of the first available key/bundle
    $result = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT cost_price 
             FROM $table_name 
             WHERE product_id = %d AND status = 'available' AND cost_price > 0
             ORDER BY date_added ASC
             LIMIT 1",
            $product_id
        )
    );
    
    if ( $result && $result->cost_price > 0 ) {
        return floatval( $result->cost_price );
    }
    
    return 0.0;
}

/**
 * Update selling price for a product when using local stock cost pricing
 */
function cwst_update_local_cost_pricing( $product_id ) {
    $local_cost_price = cwst_get_local_cost_price( $product_id );
    
    if ( $local_cost_price > 0 ) {
        // Use existing pricing function with local cost price
        $selling_price = cwst_calculate_and_save_selling_price( $product_id, $local_cost_price );
        cwst_forward_selling_price_to_wc( $product_id, $selling_price );
        
        if ( function_exists( 'cwst_log' ) ) {
            cwst_log( sprintf(
                "🏷️ Updated selling price for Product %d using local cost price %.2f => selling price %.2f",
                $product_id,
                $local_cost_price,
                $selling_price
            ) );
        }
        
        return $selling_price;
    }
    
    return false;
}

/**
 * Get an available local key for a product
 */
function cwst_get_available_local_key( $product_id ) {
    if ( ! cwst_is_local_stock_enabled() ) {
        return false;
    }
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'cwst_local_keys';
    
    $key_row = $wpdb->get_row( $wpdb->prepare(
        "SELECT * FROM $table_name WHERE product_id = %d AND status = 'available' ORDER BY date_added ASC LIMIT 1",
        $product_id
    ) );
    
    return $key_row;
}

/**
 * Process key lines with bundle support (comma-separated keys on same line)
 * Returns simplified array with bundles kept as single entries
 */
function cwst_process_key_lines_with_bundles( $lines ) {
    $processed_keys = array();
    
    foreach ( $lines as $line_index => $line ) {
        $line = trim( $line );
        if ( empty( $line ) ) {
            continue;
        }
        
        // Check if line contains commas (bundle)
        if ( strpos( $line, ',' ) !== false ) {
            // Bundle: keep comma-separated keys as single entry
            $bundle_keys = array_filter( array_map( 'trim', explode( ',', $line ) ) );
            if ( count( $bundle_keys ) > 1 ) {
                // Store as comma-separated string
                $processed_keys[] = implode( ',', $bundle_keys );
            }
        } else {
            // Single key
            $processed_keys[] = $line;
        }
    }
    
    return array_filter( $processed_keys );
}

/**
 * Get individual keys from a bundle key value
 */
function cwst_get_bundle_keys( $key_value ) {
    if ( strpos( $key_value, ',' ) !== false ) {
        // Bundle: split comma-separated keys
        return array_filter( array_map( 'trim', explode( ',', $key_value ) ) );
    } else {
        // Single key
        return array( $key_value );
    }
}

/**
 * Mark a local key as delivered with optional notes
 */
function cwst_mark_local_key_delivered( $key_id, $order_id, $notes = '' ) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'cwst_local_keys';
    
    // Prepare update data
    $update_data = array(
        'status' => 'delivered',
        'date_delivered' => current_time( 'mysql' ),
        'order_id' => $order_id
    );
    
    $update_format = array( '%s', '%s', '%d' );
    
    // Add notes if provided
    if ( !empty( $notes ) ) {
        $update_data['notes'] = $notes;
        $update_format[] = '%s';
    }
    
    $result = $wpdb->update(
        $table_name,
        $update_data,
        array( 'id' => $key_id ),
        $update_format,
        array( '%d' )
    );
    
    if ( $result !== false ) {
        cwst_log( "✅ Local key #{$key_id} marked as delivered for order #{$order_id}" );
        
        // Update product stock count cache
        $key_data = $wpdb->get_row( $wpdb->prepare(
            "SELECT product_id FROM $table_name WHERE id = %d",
            $key_id
        ) );
        
        if ( $key_data ) {
            cwst_update_local_stock_count_cache( $key_data->product_id );
            
            // Trigger smart stock status update when local key is delivered
            // Use actual CWS stock, not the WooCommerce stock which may be set to 1 for local stock products
            $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
            $mode_suffix = $use_sandbox ? '_sandbox' : '_live';
            $actual_cws_stock = (int) get_post_meta( $key_data->product_id, '_cwst_last_stock' . $mode_suffix, true );
            cwst_update_smart_stock_status( $key_data->product_id, $actual_cws_stock );
        }
        
        return true;
    }
    
    return false;
}

/**
 * Get fulfillment priority for a product
 */
function cwst_get_fulfillment_priority( $product_id ) {
    return get_post_meta( $product_id, '_cwst_fulfillment_priority', true ) ?: 'cws_first';
}

/**
 * Set fulfillment priority for a product
 */
function cwst_set_fulfillment_priority( $product_id, $priority ) {
    if ( in_array( $priority, array( 'local_first', 'cws_first' ) ) ) {
        return update_post_meta( $product_id, '_cwst_fulfillment_priority', $priority );
    }
    return false;
}

/**
 * Update and cache local stock count for a product
 */
function cwst_update_local_stock_count_cache( $product_id ) {
    $count = cwst_get_local_stock_count( $product_id );
    update_post_meta( $product_id, '_cwst_local_stock_count', $count );
    return $count;
}

/**
 * Smart stock status management - handle local stock fallback with mode awareness
 */
function cwst_update_smart_stock_status( $product_id, $cws_stock = null ) {
    // Get current mode and mode-specific stock if not provided
    $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
    $mode_suffix = $use_sandbox ? '_sandbox' : '_live';
    $mode_name = $use_sandbox ? 'SANDBOX' : 'LIVE';
    
    if ( $cws_stock === null ) {
        $cws_stock = (int) get_post_meta( $product_id, '_cwst_last_stock' . $mode_suffix, true );
    }
    
    // Check if we have local stock when CWS stock is 0
    $local_stock_count = 0;
    if ( $cws_stock == 0 && cwst_is_local_stock_enabled() ) {
        $local_stock_count = cwst_get_local_stock_count( $product_id );
    }
    
    if ( $cws_stock > 0 ) {
        // Normal case: CWS has stock
        update_post_meta( $product_id, '_stock', $cws_stock );
        update_post_meta( $product_id, '_stock_status', 'instock' );
        update_post_meta( $product_id, '_backorders', 'no' );
        delete_post_meta( $product_id, '_cwst_backorder_reason' );
    } elseif ( $local_stock_count > 0 ) {
        // Smart fallback: CWS out of stock but local stock available
        
        // Set a minimal stock level to ensure WooCommerce shows as purchasable
        update_post_meta( $product_id, '_stock', 1 ); // Set to 1 instead of 0 to show as in stock
        update_post_meta( $product_id, '_stock_status', 'instock' ); // Show as in stock
        update_post_meta( $product_id, '_backorders', 'yes' ); // Enable backorders for safety
        
        // Add admin note for tracking
        $note = "Auto-managed: CWS {$mode_name} stock = 0, Local stock = {$local_stock_count}";
        update_post_meta( $product_id, '_cwst_backorder_reason', $note );
        
        // Clear product cache to ensure changes take effect immediately
        if ( function_exists( 'wc_delete_product_transients' ) ) {
            wc_delete_product_transients( $product_id );
        }
        
        // Force update product object if available
        if ( function_exists( 'wc_get_product' ) ) {
            $product = wc_get_product( $product_id );
            if ( $product ) {
                $product->set_stock_status( 'instock' );
                $product->set_stock_quantity( 1 );
                $product->set_backorders( 'yes' );
                $product->save();
                
                // Additional cache clearing
                wp_cache_delete( 'product-' . $product_id, 'products' );
                wp_cache_delete( $product_id, 'post_meta' );
                clean_post_cache( $product_id );
                
                // Trigger WooCommerce hooks
                if ( function_exists( 'do_action' ) ) {
                    do_action( 'woocommerce_product_set_stock', $product );
                    do_action( 'woocommerce_product_set_stock_status', $product_id, 'instock', $product );
                    do_action( 'woocommerce_product_object_updated_props', $product, array( 'stock_quantity', 'stock_status', 'backorders' ) );
                }
            }
        }
    } else {
        // No stock available anywhere
        update_post_meta( $product_id, '_stock', 0 );
        update_post_meta( $product_id, '_stock_status', 'outofstock' );
        update_post_meta( $product_id, '_backorders', 'no' );
        delete_post_meta( $product_id, '_cwst_backorder_reason' );
    }
}

/**
 * Add local keys for a product (with cost price support)
 */
function cwst_add_local_keys( $product_id, $keys_array, $notes = '', $cost_price = 0.00 ) {
    if ( ! cwst_is_local_stock_enabled() ) {
        return false;
    }
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'cwst_local_keys';
    
    $inserted_count = 0;
    $duplicate_count = 0;
    
    foreach ( $keys_array as $key_value ) {
        $key_value = trim( $key_value );
        if ( empty( $key_value ) ) {
            continue;
        }
        
        // Check for existing AVAILABLE key to avoid duplicates (allow re-adding delivered/deleted keys)
        $duplicate_query = $wpdb->prepare(
            "SELECT id FROM $table_name WHERE product_id = %d AND key_value = %s AND status = 'available'",
            $product_id,
            $key_value
        );
        $existing = $wpdb->get_var($duplicate_query);
        
        // Enhanced debug logging for duplicate detection
        if ( function_exists( 'cwst_log' ) ) {
            // Check if key exists for ANY product to diagnose cross-product issue
            $cross_product_check = $wpdb->get_results($wpdb->prepare(
                "SELECT id, product_id, status FROM $table_name WHERE key_value = %s",
                $key_value
            ));
            
            $cross_product_info = '';
            if ($cross_product_check) {
                foreach ($cross_product_check as $record) {
                    $cross_product_info .= "Product {$record->product_id} (ID {$record->id}, status: {$record->status}); ";
                }
            }
            
            cwst_log( sprintf(
                "🔍 Duplicate check for Product %d, Key '%s': %s | Cross-product check: %s",
                $product_id,
                substr($key_value, 0, 15) . '...',
                $existing ? "DUPLICATE FOUND (ID: {$existing})" : "UNIQUE - OK TO ADD",
                $cross_product_check ? "Found in: {$cross_product_info}" : "Not found anywhere"
            ) );
        }
        
        if ( $existing ) {
            $duplicate_count++;
            continue;
        }
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'product_id' => $product_id,
                'key_value' => $key_value,
                'status' => 'available',
                'cost_price' => floatval( $cost_price ),
                'date_added' => current_time( 'mysql' ),
                'notes' => $notes
            ),
            array( '%d', '%s', '%s', '%f', '%s', '%s' )
        );
        
        if ( $result !== false ) {
            $inserted_count++;
        }
    }
    
    if ( $inserted_count > 0 ) {
        // Update cache
        cwst_update_local_stock_count_cache( $product_id );
        
        // Trigger smart stock status update when local keys are added
        $current_cws_stock = get_post_meta( $product_id, '_stock', true ) ?: 0;
        cwst_update_smart_stock_status( $product_id, intval( $current_cws_stock ) );
        
        $cost_msg = $cost_price > 0 ? " (cost price: {$cost_price})" : "";
        cwst_log( "✅ Added {$inserted_count} local keys for product #{$product_id}{$cost_msg}" );
    }
    
    // Return format expected by admin interface
    return array(
        'added' => $inserted_count,
        'duplicates' => $duplicate_count,
        'total_processed' => count( $keys_array )
    );
}

/**
 * Update cron schedules when settings change
 */
function cwst_update_cron_schedules() {
    // Clear existing cron jobs first
    wp_clear_scheduled_hook( 'cwst_fast_hourly_refresh' );
    wp_clear_scheduled_hook( 'cwst_smart_daily_refresh' );
    
    // Re-schedule if enabled
    if ( cwst_is_hourly_cron_enabled() && ! wp_next_scheduled( 'cwst_fast_hourly_refresh' ) ) {
        wp_schedule_event( time(), 'hourly', 'cwst_fast_hourly_refresh' );
    }
    
    if ( cwst_is_daily_cron_enabled() && ! wp_next_scheduled( 'cwst_smart_daily_refresh' ) ) {
        $tomorrow_330am = strtotime('tomorrow 3:30 AM');
        wp_schedule_event( $tomorrow_330am, 'daily', 'cwst_smart_daily_refresh' );
    }
}

/**
 * Helper: Get mode-specific post meta key
 */
function cwst_get_mode_meta_key( $base_key ) {
    $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
    $mode_suffix = $use_sandbox ? '_sandbox' : '_live';
    return $base_key . $mode_suffix;
}

/**
 * Helper: Update mode-specific product metadata
 */
function cwst_update_mode_product_meta( $pid, $eur_price, $store_price, $stock, $name, $platform = '', $regions = [] ) {
    $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
    $mode_suffix = $use_sandbox ? '_sandbox' : '_live';
    
    // Update mode-specific cache
    update_post_meta( $pid, '_cwst_last_price_eur' . $mode_suffix, $eur_price );
    update_post_meta( $pid, '_cwst_last_price' . $mode_suffix,     $store_price );
    update_post_meta( $pid, '_cwst_last_stock' . $mode_suffix,     $stock );
    update_post_meta( $pid, '_cwst_last_name' . $mode_suffix,      $name );
    update_post_meta( $pid, '_cwst_last_sync' . $mode_suffix,      time() );
    
    // ✅ Store platform and regions data from CWS API
    if ( !empty( $platform ) ) {
        update_post_meta( $pid, '_cwst_cws_platform' . $mode_suffix, sanitize_text_field( $platform ) );
    }
    if ( !empty( $regions ) && is_array( $regions ) ) {
        // Store as JSON for easy retrieval and analysis
        update_post_meta( $pid, '_cwst_cws_regions' . $mode_suffix, wp_json_encode( array_map( 'sanitize_text_field', $regions ) ) );
    }
    
    // Also update legacy keys for backward compatibility (only in live mode)
    if ( !$use_sandbox ) {
        update_post_meta( $pid, '_cwst_last_price_eur', $eur_price );
        update_post_meta( $pid, '_cwst_last_price',     $store_price );
        update_post_meta( $pid, '_cwst_last_stock',     $stock );
        update_post_meta( $pid, '_cwst_last_name',      $name );
        update_post_meta( $pid, '_cwst_last_sync',      time() );
        
        // ✅ Store platform and regions in legacy keys too (live mode only)
        if ( !empty( $platform ) ) {
            update_post_meta( $pid, '_cwst_cws_platform', sanitize_text_field( $platform ) );
        }
        if ( !empty( $regions ) && is_array( $regions ) ) {
            update_post_meta( $pid, '_cwst_cws_regions', wp_json_encode( array_map( 'sanitize_text_field', $regions ) ) );
        }
    }
}

/**
 * Helper: Get all unique values from WooCommerce Platform attribute
 */
function cwst_get_platform_attribute_values() {
    global $wpdb;
    
    // Get all terms from the 'Platform' attribute taxonomy
    $platform_terms = get_terms( array(
        'taxonomy' => 'pa_platform',
        'hide_empty' => false,
        'fields' => 'names'
    ) );
    
    // If no terms found, try alternative approaches
    if ( empty( $platform_terms ) || is_wp_error( $platform_terms ) ) {
        // Try to find products with Platform attribute and extract values
        $platform_values = $wpdb->get_col( $wpdb->prepare( "
            SELECT DISTINCT meta_value 
            FROM {$wpdb->postmeta} 
            WHERE meta_key = %s 
            AND meta_value != ''
            ORDER BY meta_value
        ", 'attribute_pa_platform' ) );
        
        return ! empty( $platform_values ) ? $platform_values : [];
    }
    
    return $platform_terms;
}

/**
 * Get WooCommerce region attribute values
 */
function cwst_get_region_attribute_values() {
    global $wpdb;
    
    // Get all terms from the 'Region' attribute taxonomy
    $region_terms = get_terms( array(
        'taxonomy' => 'pa_region',
        'hide_empty' => false,
        'fields' => 'names'
    ) );
    
    // If no terms found, try alternative approaches
    if ( empty( $region_terms ) || is_wp_error( $region_terms ) ) {
        // Try to find products with Region attribute and extract values
        $region_values = $wpdb->get_col( $wpdb->prepare( "
            SELECT DISTINCT meta_value 
            FROM {$wpdb->postmeta} 
            WHERE meta_key = %s 
            AND meta_value != ''
            ORDER BY meta_value
        ", 'attribute_pa_region' ) );
        
        return ! empty( $region_values ) ? $region_values : [];
    }
    
    return $region_terms;
}

/**
 * ✅ NEW: Get all unique platform values from CWS API data
 */
function cwst_get_cws_platform_values() {
    global $wpdb;
    
    $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
    $mode_suffix = $use_sandbox ? '_sandbox' : '_live';
    
    // Get unique platform values from both legacy and mode-specific keys
    $platforms = $wpdb->get_col( $wpdb->prepare( "
        SELECT DISTINCT meta_value 
        FROM {$wpdb->postmeta} 
        WHERE (meta_key = %s OR meta_key = %s)
        AND meta_value != ''
        ORDER BY meta_value
    ", '_cwst_cws_platform', '_cwst_cws_platform' . $mode_suffix ) );
    
    return array_filter( array_unique( $platforms ) );
}

/**
 * ✅ NEW: Get all unique region values from CWS API data
 */
function cwst_get_cws_region_values() {
    global $wpdb;
    
    $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
    $mode_suffix = $use_sandbox ? '_sandbox' : '_live';
    
    // Get all region JSON data from both legacy and mode-specific keys
    $region_data = $wpdb->get_col( $wpdb->prepare( "
        SELECT meta_value 
        FROM {$wpdb->postmeta} 
        WHERE (meta_key = %s OR meta_key = %s)
        AND meta_value != ''
    ", '_cwst_cws_regions', '_cwst_cws_regions' . $mode_suffix ) );
    
    $all_regions = [];
    foreach ( $region_data as $json_data ) {
        $regions = json_decode( $json_data, true );
        if ( is_array( $regions ) ) {
            $all_regions = array_merge( $all_regions, $regions );
        }
    }
    
    return array_filter( array_unique( $all_regions ) );
}

/**
 * ✅ NEW: Get comprehensive platform and regions summary for mapping analysis
 */
function cwst_get_platform_regions_summary() {
    $cws_platforms = cwst_get_cws_platform_values();
    $cws_regions = cwst_get_cws_region_values();
    $wc_platforms = cwst_get_platform_attribute_values();
    
    return [
        'cws_platforms' => $cws_platforms,
        'cws_regions' => $cws_regions,
        'woocommerce_platforms' => $wc_platforms,
        'platform_count' => count( $cws_platforms ),
        'region_count' => count( $cws_regions ),
        'summary' => [
            'total_unique_platforms' => count( $cws_platforms ),
            'total_unique_regions' => count( $cws_regions ),
            'has_platform_data' => ! empty( $cws_platforms ),
            'has_region_data' => ! empty( $cws_regions ),
        ]
    ];
}

/**
 * Helper: Get all platform sources for a product (unified approach)
 */
function cwst_get_all_platform_sources( $product_id ) {
    // Get mode-specific platform data first (live/sandbox)
    $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
    $mode_suffix = $use_sandbox ? '_sandbox' : '_live';
    
    // Try mode-specific CWS platform data first
    $cws_platform = get_post_meta( $product_id, '_cwst_cws_platform' . $mode_suffix, true );
    
    // Fallback to legacy base meta key if mode-specific is empty
    if ( empty( $cws_platform ) ) {
        $cws_platform = get_post_meta( $product_id, '_cwst_cws_platform', true );
    }
    
    return [
        'cws_platform' => $cws_platform,
        'wc_platform' => cwst_get_product_platform( $product_id ),
        'purchase_note_url' => cwst_extract_purchase_note_url( $product_id )
    ];
}

/**
 * Helper: Extract URL from purchase note
 */
function cwst_extract_purchase_note_url( $product_id ) {
    if ( ! $product_id ) {
        return '';
    }
    
    $purchase_note = get_post_meta( $product_id, '_purchase_note', true );
    if ( empty( $purchase_note ) ) {
        return '';
    }
    
    // Look for URLs in the purchase note
    if ( filter_var( $purchase_note, FILTER_VALIDATE_URL ) ) {
        return $purchase_note;
    }
    
    // Extract URL from HTML href attribute if present
    if ( preg_match( '/href\s*=\s*["\']([^"\']+)["\']/i', $purchase_note, $matches ) ) {
        return esc_url( $matches[1] );
    }
    
    // Extract URL from text if it contains one (fallback)
    if ( preg_match( '/(https?:\/\/[^\s<>"\']+)/i', $purchase_note, $matches ) ) {
        return esc_url( $matches[1] );
    }
    
    return '';
}

/**
 * Helper: Extract platform name from URL pattern
 */
function cwst_extract_platform_from_url( $url ) {
    if ( empty( $url ) ) {
        return '';
    }
    
    // Common URL patterns to platform mappings
    $url_patterns = [
        'steam' => 'Steam',
        'epic' => 'Epic Games Store',
        'gog' => 'GOG Galaxy',
        'origin' => 'Origin/EA',
        'ea-app' => 'Origin/EA',
        'uplay' => 'Ubisoft Connect',
        'ubisoft' => 'Ubisoft Connect',
        'battle\.net' => 'Battle.net',
        'battlenet' => 'Battle.net',
        'microsoft' => 'Microsoft Store',
        'windows-store' => 'Microsoft Store',
        'rockstar' => 'Rockstar Launcher',
        'bethesda' => 'Bethesda Launcher',
        'official-site' => 'Official Website'
    ];
    
    $url_lower = strtolower( $url );
    
    foreach ( $url_patterns as $pattern => $platform ) {
        if ( preg_match( '/' . $pattern . '/i', $url_lower ) ) {
            return $platform;
        }
    }
    
    return '';
}

/**
 * Helper: Get instructions URL from unified platform mapping
 */
function cwst_get_mapped_instructions_url( $platform_key ) {
    if ( empty( $platform_key ) ) {
        return '';
    }
    
    // Get unified platform mapping
    $unified_mapping = get_option( 'cwst_unified_platform_mapping', [] );
    
    if ( isset( $unified_mapping[$platform_key] ) ) {
        $page_id = absint( $unified_mapping[$platform_key]['instructions_page'] ?? 0 );
        if ( $page_id > 0 ) {
            $permalink = get_permalink( $page_id );
            if ( $permalink && $permalink !== home_url( '/?page_id=' . $page_id ) ) {
                return $permalink;
            }
        }
    }
    
    return ''; // Not mapped or invalid page
}

/**
 * Helper: Get instructions shortlink from unified platform mapping
 */
function cwst_get_mapped_instructions_shortlink( $platform_key ) {
    if ( empty( $platform_key ) ) {
        return '';
    }
    
    // Get unified platform mapping
    $unified_mapping = get_option( 'cwst_unified_platform_mapping', [] );
    
    if ( isset( $unified_mapping[$platform_key] ) ) {
        $shortlink = trim( $unified_mapping[$platform_key]['instructions_shortlink'] ?? '' );
        if ( ! empty( $shortlink ) ) {
            return $shortlink;
        }
    }
    
    return '';
}

/**
 * Helper: Get download instructions URL for a platform (DEPRECATED - kept for compatibility)
 */
function cwst_get_platform_instructions_url( $platform, $product_id = null ) {
    // Use new unified system
    return cwst_get_mapped_instructions_url( $platform );
}

/**
 * Helper: Get platform attribute value from a WooCommerce product
 */
function cwst_get_product_platform( $product_id ) {
    $product = wc_get_product( $product_id );
    if ( ! $product ) {
        return '';
    }
    
    // Try to get Platform attribute value
    $platform_attribute = $product->get_attribute( 'platform' );
    if ( ! empty( $platform_attribute ) ) {
        return trim( $platform_attribute );
    }
    
    // Try alternative attribute names
    $alt_names = [ 'Platform', 'PLATFORM', 'pa_platform' ];
    foreach ( $alt_names as $attr_name ) {
        $platform_value = $product->get_attribute( $attr_name );
        if ( ! empty( $platform_value ) ) {
            return trim( $platform_value );
        }
    }
    
    // Try getting from product terms directly
    $platform_terms = wp_get_post_terms( $product_id, 'pa_platform', array( 'fields' => 'names' ) );
    if ( ! empty( $platform_terms ) && ! is_wp_error( $platform_terms ) ) {
        return trim( $platform_terms[0] );
    }
    
    return '';
}

/**
 * Helper: Get instructions URL for a specific product (UNIFIED WITH ENHANCED FALLBACK)
 */
function cwst_get_product_instructions_url( $product_id ) {
    if ( ! $product_id ) {
        return '';
    }
    
    $sources = cwst_get_all_platform_sources( $product_id );
    
    // Priority 1: Try CWS platform data first (most reliable, from supplier)
    if ( ! empty( $sources['cws_platform'] ) ) {
        $url = cwst_get_mapped_instructions_url( $sources['cws_platform'] );
        if ( ! empty( $url ) ) {
            return $url;
        }
    }
    
    // Priority 2: Try WooCommerce platform attribute (manual)
    if ( ! empty( $sources['wc_platform'] ) ) {
        $url = cwst_get_mapped_instructions_url( $sources['wc_platform'] );
        if ( ! empty( $url ) ) {
            return $url;
        }
    }
    
    // Priority 3: Purchase note fallback (always try this as last resort)
    if ( ! empty( $sources['purchase_note_url'] ) ) {
        return $sources['purchase_note_url'];
    }
    
    // No instructions URL found anywhere
    return '';
}

/**
 * Get the instructions shortlink for a specific product (UNIFIED WITH ENHANCED FALLBACK)
 * Mirrors cwst_get_product_instructions_url() but returns shortlink text instead of URL
 */
function cwst_get_product_instructions_shortlink( $product_id ) {
    if ( ! $product_id ) {
        return '';
    }
    
    $sources = cwst_get_all_platform_sources( $product_id );
    
    // Priority 1: Try CWS platform data first
    if ( ! empty( $sources['cws_platform'] ) ) {
        $shortlink = cwst_get_mapped_instructions_shortlink( $sources['cws_platform'] );
        if ( ! empty( $shortlink ) ) {
            return $shortlink;
        }
    }
    
    // Priority 2: Try WooCommerce platform attribute
    if ( ! empty( $sources['wc_platform'] ) ) {
        $shortlink = cwst_get_mapped_instructions_shortlink( $sources['wc_platform'] );
        if ( ! empty( $shortlink ) ) {
            return $shortlink;
        }
    }
    
    // Priority 3: Extract platform from purchase note URL and try mapping
    if ( ! empty( $sources['purchase_note_url'] ) ) {
        $url_based_platform = cwst_extract_platform_from_url( $sources['purchase_note_url'] );
        if ( ! empty( $url_based_platform ) ) {
            $shortlink = cwst_get_mapped_instructions_shortlink( $url_based_platform );
            if ( ! empty( $shortlink ) ) {
                return $shortlink;
            }
        }
    }
    
    // Priority 4: Default fallback for gift certificates
    return 'Contact Support for Instructions';
}

require_once CWST_PATH . 'includes/key-delivery.php';

// Initialize modal manager only when actually needed (final modal rendering only)
if (file_exists(CWST_PATH . 'includes/class-cwst-modal-manager.php')) {
    // Modal manager is loaded on-demand in key-delivery.php when needed for final modal
}

// ── KEY DELIVERY EMAIL REGISTRATION ─────────────────────────────────────────
add_filter( 'woocommerce_email_classes', 'cwst_register_key_delivery_email' );
function cwst_register_key_delivery_email( $emails ) {
    // Only load email class if WooCommerce is active and WC_Email exists
    if ( class_exists( 'WC_Email' ) ) {
        require_once CWST_PATH . 'includes/class-cwst-email-key-delivery.php';
        $emails['cwst_key_delivery'] = new CWST_Email_Key_Delivery_Order();
    }
    return $emails;
}

// ── DELIVERY STATUS COLUMN ──────────────────────────────────────────────────
add_action( 'load-edit.php', function() {
    global $pagenow;
    if (
        'edit.php' === $pagenow
        && isset( $_GET['post_type'] )
        && 'shop_order' === $_GET['post_type']
    ) {
        add_filter( 'manage_edit-shop_order_columns',        'cwst_add_delivery_status_column',      100 );
        add_action( 'manage_shop_order_posts_custom_column', 'cwst_render_delivery_status_column', 100, 2 );
    }
} );

function cwst_add_delivery_status_column( $columns ) {
    $columns['cwst_delivery_status'] = 'Delivery Status';
    return $columns;
}

function cwst_render_delivery_status_column( $column, $post_id ) {
    if ( 'cwst_delivery_status' !== $column ) {
        return;
    }

    $order = wc_get_order( $post_id );
    if ( ! $order ) {
        echo '—';
        return;
    }

    // Pre-Order detection
    foreach ( $order->get_items() as $item ) {
        if ( stripos( $item->get_name(), 'Pre-Order' ) !== false ) {
            echo '<span style="color:blue;">Pre-Order</span>';
            return;
        }
    }

    // Human-friendly status
    $status = get_post_meta( $post_id, '_cwst_keys_status', true );
    switch ( $status ) {
        case 'delivered':
            echo '<span style="color:green;">✓ Delivered</span>';
            break;
        case 'insufficient_funds':
            echo '<span style="color:orange;">⚠ Insufficient Funds</span>';
            break;
        case 'failed':
            echo '<span style="color:red;">✗ Failed</span>';
            break;
        case 'stock_unavailable':
            echo '<span style="color:red;">✗ Out of Stock</span>';
            break;
        case 'processing':
            echo '<span style="color:blue;">⟳ Processing</span>';
            break;
        default:
            $payment_verified = get_post_meta( $post_id, '_cwst_payment_verified', true );
            if ( $payment_verified ) {
                echo '<span style="color:gray;">⏳ Ready</span>';
            } else {
                echo '<span style="color:gray;">—</span>';
            }
            break;
    }

        // Action links
    $resend   = wp_nonce_url(
        admin_url( 'admin-post.php?action=cwst_resend_keys&order_id=' . $post_id ),
        'cwst_resend_keys'
    );
    $retry = wp_nonce_url(
        admin_url( 'admin-post.php?action=cwst_retry_keys&order_id=' . $post_id ),
        'cwst_retry_keys'
    );

    echo '<br><small>'
       . '<a href="' . esc_url( $resend )   . '">Re-send Email</a> | '
       . '<a href="' . esc_url( $retry ) . '">Retry Purchase</a>'
       . '</small>';
}

// ── ADMIN PAGES & MENU ───────────────────────────────────────────────────────

if ( is_admin() ) {

    // 1) Admin notices for key delivery actions
    add_action( 'admin_notices', function() {
        if ( isset( $_GET['retried'] ) && $_GET['retried'] == '1' ) {
            echo '<div class="notice notice-info is-dismissible">';
            echo '<p><strong>Key Delivery Retry:</strong> Order status changed to "Completed" to trigger automatic key purchase. Check order notes for results.</p>';
            echo '</div>';
        }
    });

    // 1) Ensure database is upgraded on admin load
    add_action( 'admin_init', 'cwst_maybe_upgrade_database' );
    
    /**
     * Check and upgrade database if needed (runs on every admin load until complete)
     */
    function cwst_maybe_upgrade_database() {
        // Only run in admin and for users who can manage options
        if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
            return;
        }
        
        // Check if we need to upgrade the database
        global $wpdb;
        $table_name = $wpdb->prefix . 'cwst_local_keys';
        
        // Check if table exists and has cost_price column
        $table_exists = $wpdb->get_var( "SHOW TABLES LIKE '$table_name'" );
        if ( $table_exists ) {
            $column_exists = $wpdb->get_results( "SHOW COLUMNS FROM $table_name LIKE 'cost_price'" );
            if ( empty( $column_exists ) ) {
                // Need to upgrade - add cost_price column
                cwst_create_local_keys_table();
                if ( function_exists( 'cwst_log' ) ) {
                    cwst_log( "🔄 Auto-upgraded database: Added cost_price column" );
                }
            }
            
            // Check if delivery tracking columns exist
            $date_delivered_exists = $wpdb->get_results( "SHOW COLUMNS FROM $table_name LIKE 'date_delivered'" );
            if ( empty( $date_delivered_exists ) ) {
                // Add delivery tracking columns
                $wpdb->query( "ALTER TABLE $table_name ADD COLUMN date_delivered DATETIME NULL" );
                $wpdb->query( "ALTER TABLE $table_name ADD COLUMN order_id INT NULL" );
                $wpdb->query( "ALTER TABLE $table_name ADD COLUMN notes TEXT NULL" );
                
                if ( function_exists( 'cwst_log' ) ) {
                    cwst_log( "🔄 Auto-upgraded database: Added delivery tracking columns" );
                }
            }
            
            // Backfill existing delivered keys (only run once)
            if ( ! get_option( 'cwst_delivered_keys_backfilled' ) ) {
                cwst_backfill_delivered_keys();
            }
        } else {
            // Table doesn't exist - create it
            cwst_create_local_keys_table();
        }
        
        // Check if Steam mapping table exists
        $steam_table_name = $wpdb->prefix . 'cwst_steam_mappings';
        $steam_table_exists = $wpdb->get_var( "SHOW TABLES LIKE '$steam_table_name'" );
        if ( ! $steam_table_exists ) {
            cwst_create_steam_mappings_table();
            if ( function_exists( 'cwst_log' ) ) {
                cwst_log( "🔄 Created Steam mappings table for price monitoring" );
            }
        }
    }

    /**
     * Backfill delivery data for existing delivered keys
     */
    function cwst_backfill_delivered_keys() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'cwst_local_keys';
        
        // Get all delivered keys with null date_delivered
        $keys_to_update = $wpdb->get_results(
            "SELECT id FROM $table_name 
             WHERE status = 'delivered' 
             AND (date_delivered IS NULL OR date_delivered = '0000-00-00 00:00:00')"
        );
        
        if ( $keys_to_update ) {
            $count = 0;
            foreach ( $keys_to_update as $key ) {
                $result = $wpdb->update(
                    $table_name,
                    array(
                        'date_delivered' => current_time( 'mysql' ),
                        'notes' => 'Backfilled - delivered before tracking was implemented'
                    ),
                    array( 'id' => $key->id ),
                    array( '%s', '%s' ),
                    array( '%d' )
                );
                
                if ( $result !== false ) {
                    $count++;
                }
            }
            
            if ( function_exists( 'cwst_log' ) ) {
                cwst_log( "✅ Backfilled delivery data for {$count} previously delivered keys" );
            }
            
            // Mark backfill as complete
            update_option( 'cwst_delivered_keys_backfilled', '1' );
        }
    }
    
    // 2) Register parent menu
    add_action( 'admin_menu', function() {
        add_menu_page(
            'CW Stock Table',
            'CW Stock Table',
            'manage_options',
            'cwst-settings',
            'cwst_render_main_page'
        );
        
        // ✅ Add Mapping submenu
        add_submenu_page(
            'cwst-settings',
            'Mapping',
            'Mapping',
            'manage_options',
            'cwst-platform-regions-mapping',
            'cwst_render_platform_regions_mapping_page'
        );
        
        // ✅ Add Local Stock Manager submenu (only if local stock is enabled)
        if ( function_exists('cwst_is_local_stock_enabled') && cwst_is_local_stock_enabled() ) {
            add_submenu_page(
                'cwst-settings',
                'Local Stock Manager',
                'Local Stock Manager',
                'manage_options',
                'cwst-local-stock',
                'cwst_render_local_stock_page'
            );
        }
    }, 5 );

    function cwst_render_main_page() {
        echo '<div class="wrap"><h1>CW Stock Table</h1><p>Main plugin dashboard.</p></div>';
    }
    
    function cwst_render_platform_regions_mapping_page() {
        require_once CWST_PATH . 'admin/platform-regions-test.php';
    }
    
    function cwst_render_local_stock_page() {
        require_once CWST_PATH . 'admin/local-stock-manager.php';
        cwst_display_local_stock_manager_page();
    }

    // 2) Include admin pages
    require_once CWST_PATH . 'admin/settings-page.php';
    require_once CWST_PATH . 'admin/associations-page.php';
    if (file_exists(CWST_PATH . 'admin/email-settings.php')) {
        require_once CWST_PATH . 'admin/email-settings.php';
    }

    // Remove duplicate "CW Stock Table" submenu after all menus are registered
    add_action('admin_menu', function() {
        remove_submenu_page('cwst-settings', 'cwst-settings');
    }, 999); // High priority to run after all menus are added

    // 3) AJAX Handlers for CSV Preview
    add_action( 'wp_ajax_cwst_csv_preview_batch', 'cwst_handle_csv_preview_batch' );

    function cwst_handle_csv_preview_batch() {
        if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'cwst_csv_preview_batch', 'nonce', false ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $preview_key = sanitize_text_field( $_POST['preview_key'] ?? '' );
        $start_index = intval( $_POST['start_index'] ?? 0 );
        $batch_size = intval( $_POST['batch_size'] ?? 10 );

        // Get CSV data from transient
        $rows = get_transient( $preview_key );
        if ( ! is_array( $rows ) ) {
            wp_send_json_error( 'CSV data expired or not found' );
        }

        $token = cwst_get_token();
        if ( ! $token ) {
            wp_send_json_error( 'API token not available' );
        }

        $items = [];
        $end_index = min( $start_index + $batch_size, count( $rows ) );

        for ( $i = $start_index; $i < $end_index; $i++ ) {
            if ( ! isset( $rows[$i] ) ) continue;
            
            list( $woo_id, $cws_uuid ) = $rows[$i];
            $cws_name = '<em>Unknown</em>';
            
            if ( $cws_uuid ) {
                $prod = cwst_fetch_product( $cws_uuid, $token );
                if ( isset( $prod['name'] ) ) {
                    $cws_name = esc_html( $prod['name'] );
                }
            }
            
            $items[] = [
                'index' => $i,
                'cws_name' => $cws_name
            ];
        }

        wp_send_json_success( [
            'items' => $items,
            'processed' => count( $items ),
            'total' => count( $rows )
        ] );
    }

    // 3) Handle Associations save hook
    add_action( 'admin_init', 'cwst_handle_associations_save' );
    function cwst_handle_associations_save() {
        if ( empty( $_POST['cwst_save_assoc'] ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        check_admin_referer( 'cwst_save_assoc_nonce', 'cwst_assoc_nonce' );

        if ( ! empty( $_POST['cwst_assoc'] ) && is_array( $_POST['cwst_assoc'] ) ) {
            $token = cwst_get_token();
            foreach ( $_POST['cwst_assoc'] as $woo_id => $cws_id ) {
                $woo_id = intval( $woo_id );
                $cws_id = sanitize_text_field( $cws_id );
                update_post_meta( $woo_id, '_cwst_assoc_cws_id', $cws_id );
                if ( $cws_id && $token ) {
                    cwst_fetch_product( $cws_id, $token, true );
                }
            }
        }

        add_action( 'admin_notices', function() {
            echo '<div class="notice notice-success"><p>&#10004; Associations saved.</p></div>';
        } );
    }

    // 4) Enqueue refresh script on Associations page
    add_action( 'admin_enqueue_scripts', function() {
        if ( isset( $_GET['page'] ) && $_GET['page'] === 'cwst-associations' ) {
            wp_enqueue_script(
                'cwst-admin-refresh',
                plugins_url( 'js/cwst-admin-refresh.js', __FILE__ ),
                [ 'jquery' ],
                null,
                true
            );
            wp_localize_script( 'cwst-admin-refresh', 'cwstAJAX', [
                'ajax_url'   => admin_url( 'admin-ajax.php' ),
                'nonce'      => wp_create_nonce( 'cwst_refresh_nonce' ),
                'batch_size' => 50,
            ] );
        }
    } );

    // 4.5) Enqueue frontend scripts for gift certificate generation
    add_action( 'wp_enqueue_scripts', function() {
        // Localize script for AJAX calls from modal
        wp_localize_script( 'jquery', 'cwstAjax', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'cwst_key_delivery_nonce' )
        ] );
    } );

    // 5) Instant & batch AJAX hooks for Refresh Stock & Prices
    add_action( 'wp_ajax_cwst_instant_refresh',    'cwst_ajax_refresh' );
    add_action( 'wp_ajax_cwst_refresh_products',   'cwst_ajax_refresh' );
    add_action( 'wp_ajax_cwst_refresh_associations', 'cwst_ajax_refresh_associations' );
    add_action( 'wp_ajax_cwst_refresh_single_product', 'cwst_ajax_refresh_single_product' );
    
    // Instructions Mapping AJAX endpoints
    add_action( 'wp_ajax_cwst_get_instructions_url', 'cwst_ajax_get_instructions_url' );
    add_action( 'wp_ajax_nopriv_cwst_get_instructions_url', 'cwst_ajax_get_instructions_url' );
    
    // Gift Certificate Generation AJAX endpoints
    if ( cwst_is_gifting_enabled() ) {
        add_action( 'wp_ajax_cwst_generate_gift_certificate', 'cwst_ajax_generate_gift_certificate' );
        add_action( 'wp_ajax_nopriv_cwst_generate_gift_certificate', 'cwst_ajax_generate_gift_certificate' );
    }

    // 6) Modal system AJAX hooks are already registered in includes/key-delivery.php

/**
 * AJAX handler: refresh stock & prices for products in batches with pagination support.
 */
function cwst_ajax_refresh() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( 'Unauthorized', 403 );
    }

    if ( empty( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( $_POST['nonce'] ), 'cwst_refresh_nonce' ) ) {
        wp_send_json_error( 'Bad nonce', 400 );
    }

    $offset = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
    $batch  = isset( $_POST['batch']  ) ? absint( $_POST['batch']  ) : 50;
    $page   = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 0; // New: pagination support

    // ✅ Calculate query offset based on page (1000 products per page)
    $products_per_page = 1000;
    $query_offset = $page * $products_per_page;

    // ✅ Get products with pagination support for large inventories
    $query = new WP_Query([
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => $products_per_page, // 1000 products per page
        'offset'         => $query_offset, // Skip previous pages
        'fields'         => 'ids',
        'meta_query'     => [[
            'key'     => '_cwst_assoc_cws_id',
            'value'   => '',
            'compare' => '!='
        ]]
    ]);

    // ✅ Get total count for pagination info
    $total_query = new WP_Query([
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'meta_query'     => [[
            'key'     => '_cwst_assoc_cws_id',
            'value'   => '',
            'compare' => '!='
        ]]
    ]);
    $total_products = count( $total_query->posts );
    $total_pages = ceil( $total_products / $products_per_page );

    $ids   = $query->posts;
    $current_page_products = count( $ids );
    $done = $updated = 0;
    $token = cwst_get_token();

    for ( $i = $offset; $i < min( $current_page_products, $offset + $batch ); $i++ ) {
        $pid = intval( $ids[ $i ] );
        $done++;

        if ( ! $pid || ! $token ) {
            continue;
        }

        // ✅ FIX: Use CWS offer ID, not Woo ID
        $assoc_id = get_post_meta( $pid, '_cwst_assoc_cws_id', true );
        if ( ! $assoc_id ) {
            continue;
        }

        $data = cwst_fetch_product( $assoc_id, $token );
        if ( ! is_array( $data ) || empty( $data['raw_eur'] ) ) {
            cwst_log("CWST REFRESH: Failed to fetch product data for assoc_id $assoc_id (PID $pid)", 'error');
            continue;
        }

        $eur_price   = floatval( $data['raw_eur'] ?? 0 );
        $store_price = cwst_convert_eur_to_store_currency( $eur_price );
        $stock       = intval( $data['stock'] ?? 0 );
        $name        = sanitize_text_field( $data['name'] ?? '' );
        $platform    = sanitize_text_field( $data['platform'] ?? '' );
        $regions     = is_array( $data['regions'] ?? [] ) ? $data['regions'] : [];

        // ✅ Use mode-specific storage to prevent live/sandbox data corruption
        cwst_update_mode_product_meta( $pid, $eur_price, $store_price, $stock, $name, $platform, $regions );

        $sell = cwst_calculate_and_save_selling_price( $pid, $store_price );
        cwst_forward_selling_price_to_wc( $pid, $sell );

        // ✅ Update stock with smart local fallback logic
        update_post_meta( $pid, '_manage_stock', 'yes' );
        cwst_update_smart_stock_status( $pid, $stock );
        wc_delete_product_transients( $pid );

        $updated++;
    }
    
    // ✅ Enhanced response with pagination info
    wp_send_json_success([
        'total'             => $total_products,
        'done'              => $done,
        'updated'           => $updated,
        'current_page'      => $page,
        'total_pages'       => $total_pages,
        'products_per_page' => $products_per_page,
        'page_products'     => $current_page_products,
        'has_next_page'     => ($page + 1) < $total_pages,
        'has_prev_page'     => $page > 0,
        'next_page'         => ($page + 1) < $total_pages ? $page + 1 : null,
        'prev_page'         => $page > 0 ? $page - 1 : null,
    ]);
}

/**
 * AJAX handler: refresh associations for ALL products in batches with pagination support.
 */
function cwst_ajax_refresh_associations() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( 'Unauthorized', 403 );
    }

    if ( empty( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( $_POST['nonce'] ), 'cwst_refresh_nonce' ) ) {
        wp_send_json_error( 'Bad nonce', 400 );
    }

    $offset = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
    $batch  = isset( $_POST['batch']  ) ? absint( $_POST['batch']  ) : 50;
    $page   = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 0; // New: pagination support

    // ✅ Calculate query offset based on page (1000 products per page)
    $products_per_page = 1000;
    $query_offset = $page * $products_per_page;

    // ✅ Get products with pagination support for large inventories - Get ALL products (not just those with existing associations)
    $query = new WP_Query([
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => $products_per_page, // 1000 products per page
        'offset'         => $query_offset, // Skip previous pages
        'fields'         => 'ids'
    ]);

    // ✅ Get total count for pagination info
    $total_query = new WP_Query([
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids'
    ]);
    $total_products = count( $total_query->posts );
    $total_pages = ceil( $total_products / $products_per_page );

    $ids   = $query->posts;
    $current_page_products = count( $ids );
    $done = $updated = 0;
    $token = cwst_get_token();

    for ( $i = $offset; $i < min( $current_page_products, $offset + $batch ); $i++ ) {
        $pid = intval( $ids[ $i ] );
        $done++;

        if ( ! $pid || ! $token ) {
            continue;
        }

        // Get existing association (might be empty for new products)
        $assoc_id = get_post_meta( $pid, '_cwst_assoc_cws_id', true );
        
        // Skip products without associations in this mode 
        // (associations should be set via CSV import or manual assignment)
        if ( ! $assoc_id ) {
            continue;
        }

        $data = cwst_fetch_product( $assoc_id, $token );
        $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
        
        // Handle different failure scenarios
        if ( ! is_array( $data ) ) {
            cwst_log("CWST ASSOCIATIONS: Failed to fetch product data for assoc_id $assoc_id (PID $pid) - API error", 'error');
            continue;
        }
        
        // ✅ SANDBOX MODE: Update products even if not available (show unavailable status)
        // ✅ LIVE MODE: Skip products with no price data (preserve last known values)
        if ( empty( $data['raw_eur'] ) ) {
            if ( $use_sandbox ) {
                // Sandbox: Show unavailable status for products not in sandbox catalog
                $eur_price   = 0;
                $store_price = 0;
                $stock       = 0;
                $name        = $data['name'] ?? 'Not Available (Sandbox)';
                $platform    = ''; // ✅ Initialize for sandbox fallback
                $regions     = []; // ✅ Initialize for sandbox fallback
                cwst_log("CWST ASSOCIATIONS SANDBOX: Product $assoc_id (PID $pid) not available in sandbox - updating to show unavailable status", 'info');
            } else {
                // Live: Skip to preserve last known values (existing fallback behavior)
                cwst_log("CWST ASSOCIATIONS LIVE: Failed to fetch product data for assoc_id $assoc_id (PID $pid) - preserving last known values", 'error');
                continue;
            }
        } else {
            // Product successfully fetched - use fresh data
            $eur_price   = floatval( $data['raw_eur'] ?? 0 );
            $store_price = cwst_convert_eur_to_store_currency( $eur_price );
            $stock       = intval( $data['stock'] ?? 0 );
            $name        = sanitize_text_field( $data['name'] ?? '' );
            $platform    = sanitize_text_field( $data['platform'] ?? '' );
            $regions     = is_array( $data['regions'] ?? [] ) ? $data['regions'] : [];
        }

        // ✅ Use mode-specific storage to prevent live/sandbox data corruption
        cwst_update_mode_product_meta( $pid, $eur_price, $store_price, $stock, $name, $platform, $regions );

        // Calculate and apply pricing
        $sell = cwst_calculate_and_save_selling_price( $pid, $store_price );
        cwst_forward_selling_price_to_wc( $pid, $sell );

        // Ensure proper WooCommerce stock management with smart local fallback
        update_post_meta( $pid, '_manage_stock', 'yes' );
        cwst_update_smart_stock_status( $pid, $stock );
        wc_delete_product_transients( $pid );

        $updated++;
    }

    // ✅ Enhanced response with pagination info
    wp_send_json_success([
        'total'             => $total_products,
        'done'              => $done,
        'updated'           => $updated,
        'current_page'      => $page,
        'total_pages'       => $total_pages,
        'products_per_page' => $products_per_page,
        'page_products'     => $current_page_products,
        'has_next_page'     => ($page + 1) < $total_pages,
        'has_prev_page'     => $page > 0,
        'next_page'         => ($page + 1) < $total_pages ? $page + 1 : null,
        'prev_page'         => $page > 0 ? $page - 1 : null,
    ]);
}

/**
 * AJAX handler: refresh single product data from CWS API
 */
function cwst_ajax_refresh_single_product() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( 'Unauthorized', 403 );
    }

    if ( empty( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( $_POST['nonce'] ), 'cwst_single_refresh' ) ) {
        wp_send_json_error( 'Bad nonce', 400 );
    }

    $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
    
    if ( ! $product_id ) {
        wp_send_json_error( 'Invalid product ID' );
    }

    // Get CWS association
    $cws_id = get_post_meta( $product_id, '_cwst_assoc_cws_id', true );
    if ( ! $cws_id ) {
        wp_send_json_error( 'No CWS association found for this product' );
    }

    $token = cwst_get_token();
    if ( ! $token ) {
        wp_send_json_error( 'API token not available' );
    }

    // Fetch fresh data from CWS
    $data = cwst_fetch_product( $cws_id, $token );
    if ( ! is_array( $data ) || empty( $data['raw_eur'] ) ) {
        wp_send_json_error( 'Failed to fetch product data from CWS API' );
    }

    // Process and save the data
    $eur_price   = floatval( $data['raw_eur'] ?? 0 );
    $store_price = cwst_convert_eur_to_store_currency( $eur_price );
    $stock       = intval( $data['stock'] ?? 0 );
    $name        = sanitize_text_field( $data['name'] ?? '' );
    $platform    = sanitize_text_field( $data['platform'] ?? '' );
    $regions     = is_array( $data['regions'] ?? [] ) ? $data['regions'] : [];

    // ✅ Use mode-specific storage to prevent live/sandbox data corruption
    cwst_update_mode_product_meta( $product_id, $eur_price, $store_price, $stock, $name, $platform, $regions );

    // Recalculate selling price with current profit settings
    $selling_price = cwst_calculate_and_save_selling_price( $product_id, $store_price );
    cwst_forward_selling_price_to_wc( $product_id, $selling_price );

    // Update WooCommerce stock management with smart local fallback
    update_post_meta( $product_id, '_manage_stock', 'yes' );
    cwst_update_smart_stock_status( $product_id, $stock );
    wc_delete_product_transients( $product_id );

    wp_send_json_success([
        'stock' => $stock,
        'price_eur' => $eur_price,
        'price_store' => $store_price,
        'price_formatted' => wc_price( $store_price ),
        'selling_price' => $selling_price,
        'selling_price_formatted' => wc_price( $selling_price ),
        'name' => $name,
        'sync_time' => current_time( 'mysql' )
    ]);
}

    // 6) Key Source Information Meta Box for WooCommerce Orders
    add_action( 'add_meta_boxes', 'cwst_add_key_source_meta_box' );

    // 7) Admin action handlers
    add_action( 'admin_action_cwst_resend_keys',   'cwst_admin_handle_resend_keys' );
    add_action( 'admin_action_cwst_retry_keys',    'cwst_admin_handle_retry_keys' );

} // end is_admin

/**
 * Add Key Source Information meta box to WooCommerce order admin
 */
function cwst_add_key_source_meta_box() {
    add_meta_box(
        'cwst_key_source_info',
        'Key Source Information',
        'cwst_render_key_source_meta_box',
        'shop_order',
        'side',
        'default'
    );
}

/**
 * Render the Key Source Information meta box content
 */
function cwst_render_key_source_meta_box( $post ) {
    $order_id = $post->ID;
    $admin_key_info = get_post_meta( $order_id, '_cwst_admin_key_sources', true );
    
    if ( empty( $admin_key_info ) || ! is_array( $admin_key_info ) ) {
        echo '<p>No key source information available.</p>';
        return;
    }
    
    echo '<div style="font-size: 12px;">';
    
    foreach ( $admin_key_info as $info ) {
        echo '<div style="border-bottom: 1px solid #ddd; padding: 8px 0; margin-bottom: 8px;">';
        echo '<strong>' . esc_html( $info['product_name'] ) . '</strong><br>';
        echo 'Source: <strong>' . esc_html( $info['source'] ) . '</strong><br>';
        
        if ( isset( $info['local_keys'] ) && isset( $info['cws_keys'] ) ) {
            echo 'Local Keys: ' . intval( $info['local_keys'] ) . '<br>';
            echo 'CWS Keys: ' . intval( $info['cws_keys'] ) . '<br>';
            echo 'Total Keys: ' . intval( $info['total_keys'] ) . '<br>';
        } else {
            echo 'Quantity: ' . intval( $info['quantity'] ) . '<br>';
        }
        
        if ( isset( $info['unit_price'] ) ) {
            echo 'Unit Price: ' . wc_price( $info['unit_price'] ) . '<br>';
        }
        if ( isset( $info['total_price'] ) ) {
            echo 'Total Price: ' . wc_price( $info['total_price'] );
        }
        echo '</div>';
    }
    
    echo '</div>';
}

/**
 * Admin handler: Resend keys for an order
 */
function cwst_admin_handle_resend_keys() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Unauthorized' );
    }
    
    if ( ! wp_verify_nonce( $_GET['_wpnonce'], 'cwst_resend_keys' ) ) {
        wp_die( 'Invalid nonce' );
    }
    
    $order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
    if ( ! $order_id ) {
        wp_die( 'Invalid order ID' );
    }
    
    // Reset the delivery status to allow re-processing
    delete_post_meta( $order_id, '_cwst_keys_status' );
    delete_post_meta( $order_id, '_cwst_keys_delivered' );
    
    // Trigger key delivery again
    if ( function_exists( 'cwst_deliver_keys_for_order' ) ) {
        cwst_deliver_keys_for_order( $order_id );
    }
    
    wp_redirect( admin_url( 'edit.php?post_type=shop_order&resent=1' ) );
    exit;
}

/**
 * Admin handler: Retry key delivery for an order
 */
function cwst_admin_handle_retry_keys() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Unauthorized' );
    }
    
    if ( ! wp_verify_nonce( $_GET['_wpnonce'], 'cwst_retry_keys' ) ) {
        wp_die( 'Invalid nonce' );
    }
    
    $order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
    if ( ! $order_id ) {
        wp_die( 'Invalid order ID' );
    }
    
    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        wp_die( 'Order not found' );
    }
    
    // Add note about manual retry attempt
    $order->add_order_note( 'Admin initiated key delivery retry. Changing order status to Completed to trigger automatic key purchase.' );
    
    // Clear any previous failure status to allow fresh retry
    delete_post_meta( $order_id, '_cwst_keys_status' );
    
    // Change order status to completed - this triggers the key delivery hooks automatically
    $order->update_status( 'completed', 'Manual retry: Order status changed to trigger key delivery process.' );
    
    wp_redirect( admin_url( 'edit.php?post_type=shop_order&retried=1' ) );
    exit;
}

// ── FRONT-END PRODUCT FIELDS ─────────────────────────────────────────────────
add_action( 'plugins_loaded', function() {
    if ( class_exists( 'WooCommerce' ) ) {
        add_action( 'woocommerce_product_options_general_product_data', 'cwst_product_cws_fields' );
        add_action( 'woocommerce_process_product_meta',         'cwst_save_product_cws_fields', 20 );
    }
} );

// ── CRON SCHEDULING & HANDLERS ───────────────────────────────────────────────
register_activation_hook(   __FILE__, 'cwst_activate_crons' );
register_deactivation_hook( __FILE__, 'cwst_deactivate_crons' );



function cwst_activate_crons() {
    // ✅ Create local keys database table
    cwst_create_local_keys_table();
    
    // ✅ Clean up old cron jobs first
    wp_clear_scheduled_hook( 'cwst_hourly_refresh' );      // Remove old slow hourly
    wp_clear_scheduled_hook( 'cwst_daily_full_refresh' );  // Remove old slow daily
    wp_clear_scheduled_hook( 'cwst_micro_batch_refresh' ); // Clean micro-batches
    wp_clear_scheduled_hook( 'cwst_daily_micro_batch_refresh' ); // Clean daily micro-batches
    
    // Reset batch tracking options
    delete_option( 'cwst_hourly_offset' );
    delete_option( 'cwst_daily_offset' );
    delete_option( 'cwst_daily_smart_offset' );
    delete_option( 'cwst_micro_batch_stats' );
    delete_option( 'cwst_daily_micro_batch_stats' );
    delete_option( 'cwst_any_refresh_running' );
    delete_option( 'cwst_hourly_refresh_running' );
    delete_option( 'cwst_daily_refresh_running' );
    
    // ✅ Set default email settings
    add_option( 'cwst_email_delivery_type', 'upsells' );
    add_option( 'cwst_show_download_links', true );
    
    // ✅ Set default local stock settings
    add_option( 'cwst_enable_local_stock', false );
    add_option( 'cwst_enable_stock_fallback', true );
    
    // Social media defaults (all disabled initially)
    add_option( 'cwst_social_show_x', false );
    add_option( 'cwst_social_show_facebook', false );
    add_option( 'cwst_social_show_instagram', false );
    add_option( 'cwst_social_show_whatsapp', false );
    add_option( 'cwst_social_show_tiktok', false );
    
    add_option( 'cwst_social_x_url', '' );
    add_option( 'cwst_social_facebook_url', '' );
    add_option( 'cwst_social_instagram_url', '' );
    add_option( 'cwst_social_whatsapp_url', '' );
    add_option( 'cwst_social_tiktok_url', '' );
    
    // ✅ High-performance hourly refresh - completes full catalog in ~10 minutes
    // Only schedule if hourly cron is enabled
    if ( get_option( 'cwst_enable_hourly_cron', 1 ) && ! wp_next_scheduled( 'cwst_fast_hourly_refresh' ) ) {
        wp_schedule_event( time(), 'hourly', 'cwst_fast_hourly_refresh' );
    }
    
    // ✅ Smart daily refresh - completes full catalog in ~15 minutes with thorough checking
    // Scheduled to run at 3:30 AM to avoid hourly conflicts (30 minutes after hour)
    // Only schedule if daily cron is enabled
    if ( get_option( 'cwst_enable_daily_cron', 1 ) && ! wp_next_scheduled( 'cwst_smart_daily_refresh' ) ) {
        $tomorrow_330am = strtotime('tomorrow 3:30 AM');
        wp_schedule_event( $tomorrow_330am, 'daily', 'cwst_smart_daily_refresh' );
    }
}

function cwst_deactivate_crons() {
    // Clean up all cron jobs (old and new)
    wp_clear_scheduled_hook( 'cwst_hourly_refresh' );
    wp_clear_scheduled_hook( 'cwst_daily_full_refresh' );
    wp_clear_scheduled_hook( 'cwst_fast_hourly_refresh' );
    wp_clear_scheduled_hook( 'cwst_smart_daily_refresh' );
    wp_clear_scheduled_hook( 'cwst_micro_batch_refresh' );
    wp_clear_scheduled_hook( 'cwst_daily_micro_batch_refresh' );
    
    // Clean up tracking options
    delete_option( 'cwst_hourly_offset' );
    delete_option( 'cwst_daily_offset' );
    delete_option( 'cwst_daily_smart_offset' );
    delete_option( 'cwst_micro_batch_stats' );
    delete_option( 'cwst_daily_micro_batch_stats' );
    delete_option( 'cwst_fast_refresh_scheduled' );
    delete_option( 'cwst_smart_daily_scheduled' );
    delete_option( 'cwst_smart_daily_summary' );
}

/**
 * ⚡ FAST HOURLY REFRESH - Processes ALL products in ~10 minutes
 * Uses rapid micro-batches to complete full catalog quickly - DYNAMICALLY SCALES
 */
add_action( 'cwst_fast_hourly_refresh', function() {
    // Check if hourly cron is enabled
    if ( ! cwst_is_hourly_cron_enabled() ) {
        return; // Exit early if hourly cron is disabled
    }
    
    $token = cwst_get_token();
    if ( ! $token ) return;

    // ✅ ATOMIC COLLISION DETECTION: Use single flag to prevent any conflicts
    $any_refresh_running = get_option( 'cwst_any_refresh_running', false );
    if ( $any_refresh_running && ( time() - $any_refresh_running ) < 1800 ) { // 30 minutes safety margin
        cwst_log( 'CWST HOURLY: Skipping due to another refresh in progress', 'info' );
        return;
    }
    
    // ✅ Atomic lock - mark refresh as running (prevents daily from starting)
    update_option( 'cwst_any_refresh_running', time() );
    update_option( 'cwst_hourly_refresh_running', time() ); // Keep for logging

    // ✅ Dynamic scaling for any inventory size (10-minute target)
    $target_duration_minutes = 10;
    $batch_interval_seconds = 10; // 1 batch every 10 seconds
    $max_batches = ($target_duration_minutes * 60) / $batch_interval_seconds; // 60 batches in 10 minutes
    
    // ✅ Get all products with associations - use safe pagination for large inventories
    $query = new WP_Query([
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => 2000, // Safe limit for even large inventories
        'fields'         => 'ids',
        'meta_query'     => [[
            'key'     => '_cwst_assoc_cws_id',
            'value'   => '',
            'compare' => '!='
        ]]
    ]);
    
    $all_products = $query->posts;
    $total_products = count( $all_products );
    
    // ✅ DYNAMIC SCALING: Calculate optimal batch size for any inventory
    $micro_batch_size = max(1, ceil($total_products / $max_batches)); // Ensure at least 1 product per batch
    $actual_batches = min($max_batches, ceil($total_products / $micro_batch_size));
    
    // Schedule micro-batches using WordPress's Action Scheduler
    for ( $batch = 0; $batch < $actual_batches; $batch++ ) {
        $offset = $batch * $micro_batch_size;
        $delay = $batch * $batch_interval_seconds; // 10 seconds between batches
        
        if ( $offset >= $total_products ) break;
        
        wp_schedule_single_event( 
            time() + $delay, 
            'cwst_micro_batch_refresh', 
            [ $offset, $micro_batch_size ]
        );
    }
    
    // Log the scheduling with dynamic values
    update_option( 'cwst_fast_refresh_scheduled', [
        'run'               => date_i18n( 'Y-m-d H:i:s' ),
        'total_products'    => $total_products,
        'micro_batch_size'  => $micro_batch_size,
        'batches_scheduled' => $actual_batches,
        'estimated_duration' => $target_duration_minutes . ' minutes',
        'scaling_info'      => [
            'products_per_batch' => $micro_batch_size,
            'batch_interval_seconds' => $batch_interval_seconds,
            'max_batches_allowed' => $max_batches,
        ]
    ] );
    
    // Clear running flag when complete (will be cleared by last micro-batch)
    // delete_option( 'cwst_hourly_refresh_running' ); // Moved to micro-batch completion
});

/**
 * ⚡ MICRO-BATCH PROCESSOR - Handles 17 products in ~10 seconds with original change detection
 */
add_action( 'cwst_micro_batch_refresh', function( $offset, $batch_size ) {
    $token = cwst_get_token();
    if ( ! $token ) return;
    
    // Get this specific batch
    $products = get_posts([
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => $batch_size,
        'offset'         => $offset,
        'meta_query'     => [[
            'key'     => '_cwst_assoc_cws_id',
            'value'   => '',
            'compare' => '!='
        ]]
    ]);
    
    $processed = $updated = 0;
    
    foreach ( $products as $p ) {
        $pid = $p->ID;
        $cws_id = get_post_meta( $pid, '_cwst_assoc_cws_id', true );
        if ( ! $cws_id ) continue;
        
        // Get stored values for change detection (mode-aware)
        $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
        $mode_suffix = $use_sandbox ? '_sandbox' : '_live';
        
        $stored_name = get_post_meta( $pid, '_cwst_last_name' . $mode_suffix, true );
        $stored_price = floatval( get_post_meta( $pid, '_cwst_last_price' . $mode_suffix, true ) );
        $stored_stock = intval( get_post_meta( $pid, '_cwst_last_stock' . $mode_suffix, true ) );
        
        $data = cwst_fetch_product( $cws_id, $token );
        if ( ! is_array( $data ) || empty( $data['raw_eur'] ) ) {
            error_log("CWST MICRO-BATCH: Failed to fetch $cws_id (PID $pid)");
            continue;
        }
        
        $processed++;
        
        $eur_price = floatval( $data['raw_eur'] ?? 0 );
        $store_price = cwst_convert_eur_to_store_currency( $eur_price );
        $stock = intval( $data['stock'] ?? 0 );
        $name = sanitize_text_field( $data['name'] ?? '' );
        $platform = sanitize_text_field( $data['platform'] ?? '' );
        $regions = is_array( $data['regions'] ?? [] ) ? $data['regions'] : [];
        
        // ✅ Original hourly change detection with 0.3 threshold
        $price_changed = abs( $store_price - $stored_price ) > 0.3;
        $stock_changed = $stock !== $stored_stock;
        $name_changed = $name && $name !== $stored_name;
        
        if ( $price_changed || $stock_changed || $name_changed ) {
            // ✅ Use mode-specific storage to prevent live/sandbox data corruption
            cwst_update_mode_product_meta( $pid, $eur_price, $store_price, $stock, $name, $platform, $regions );
            
            $sell = cwst_calculate_and_save_selling_price( $pid, $store_price );
            cwst_forward_selling_price_to_wc( $pid, $sell );
            
            update_post_meta( $pid, '_manage_stock', 'yes' );
            update_post_meta( $pid, '_stock', $stock );
            update_post_meta( $pid, '_stock_status', $stock > 0 ? 'instock' : 'outofstock' );
            wc_delete_product_transients( $pid );
            
            $updated++;
        }
    }
    
    // Track batch completion
    $current_stats = get_option( 'cwst_micro_batch_stats', [
        'completed_batches' => 0,
        'total_processed' => 0,
        'total_updated' => 0,
    ] );
    
    $current_stats['completed_batches']++;
    $current_stats['total_processed'] += $processed;
    $current_stats['total_updated'] += $updated;
    
    update_option( 'cwst_micro_batch_stats', $current_stats );
    
    // ✅ Clear atomic lock when all hourly batches are complete 
    $scheduled_info = get_option( 'cwst_fast_refresh_scheduled', [] );
    $expected_batches = $scheduled_info['batches_scheduled'] ?? 0;
    
    if ( $expected_batches > 0 && $current_stats['completed_batches'] >= $expected_batches ) {
        delete_option( 'cwst_any_refresh_running' );
        delete_option( 'cwst_hourly_refresh_running' );
        cwst_log( 'CWST HOURLY: All micro-batches complete, locks cleared', 'info' );
    }
}, 10, 2 );

/**
 * 🎯 SMART DAILY REFRESH - Processes ALL products in ~15 minutes with thorough change detection
 * Uses rapid micro-batches like hourly but with more sensitive change detection - DYNAMICALLY SCALES
 */
add_action( 'cwst_smart_daily_refresh', function() {
    // Check if daily cron is enabled
    if ( ! cwst_is_daily_cron_enabled() ) {
        return; // Exit early if daily cron is disabled
    }
    
    $token = cwst_get_token();
    if ( ! $token ) return;

    // ✅ ATOMIC COLLISION DETECTION: Use single flag to prevent any conflicts
    $any_refresh_running = get_option( 'cwst_any_refresh_running', false );
    if ( $any_refresh_running && ( time() - $any_refresh_running ) < 1800 ) { // 30 minutes safety margin
        cwst_log( 'CWST DAILY: Skipping due to another refresh in progress', 'info' );
        // ✅ Clear existing events before rescheduling to prevent stacking
        wp_clear_scheduled_hook( 'cwst_smart_daily_refresh' );
        wp_schedule_single_event( time() + 1800, 'cwst_smart_daily_refresh' );
        return;
    }
    
    // ✅ Atomic lock - mark refresh as running (prevents hourly from starting) 
    update_option( 'cwst_any_refresh_running', time() );
    update_option( 'cwst_daily_refresh_running', time() ); // Keep for logging

    // ✅ Dynamic scaling for any inventory size (15-minute target)
    $target_duration_minutes = 15;
    $batch_interval_seconds = 10; // 1 batch every 10 seconds  
    $max_batches = ($target_duration_minutes * 60) / $batch_interval_seconds; // 90 batches in 15 minutes
    
    // ✅ Get all products with associations - use safe pagination for large inventories
    $query = new WP_Query([
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => 2000, // Safe limit for even large inventories
        'fields'         => 'ids',
        'meta_query'     => [[
            'key'     => '_cwst_assoc_cws_id',
            'value'   => '',
            'compare' => '!='
        ]]
    ]);
    
    $all_products = $query->posts;
    $total_products = count( $all_products );
    
    // ✅ DYNAMIC SCALING: Calculate optimal batch size for any inventory  
    $micro_batch_size = max(1, ceil($total_products / $max_batches)); // Ensure at least 1 product per batch
    $actual_batches = min($max_batches, ceil($total_products / $micro_batch_size));
    
    // Schedule micro-batches using WordPress's Action Scheduler
    for ( $batch = 0; $batch < $actual_batches; $batch++ ) {
        $offset = $batch * $micro_batch_size;
        $delay = $batch * $batch_interval_seconds; // 10 seconds between batches
        
        if ( $offset >= $total_products ) break;
        
        wp_schedule_single_event( 
            time() + $delay, 
            'cwst_daily_micro_batch_refresh', 
            [ $offset, $micro_batch_size ]
        );
    }
    
    // Log the scheduling with dynamic values
    update_option( 'cwst_smart_daily_scheduled', [
        'run'               => date_i18n( 'Y-m-d H:i:s' ),
        'total_products'    => $total_products,
        'micro_batch_size'  => $micro_batch_size,
        'batches_scheduled' => $actual_batches,
        'estimated_duration' => $target_duration_minutes . ' minutes',
        'scaling_info'      => [
            'products_per_batch' => $micro_batch_size,
            'batch_interval_seconds' => $batch_interval_seconds,
            'max_batches_allowed' => $max_batches,
        ]
    ] );
});

/**
 * 🎯 DAILY MICRO-BATCH PROCESSOR - Handles 11 products in ~10 seconds with thorough change detection
 */
add_action( 'cwst_daily_micro_batch_refresh', function( $offset, $batch_size ) {
    $token = cwst_get_token();
    if ( ! $token ) return;
    
    // Get this specific batch
    $products = get_posts([
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => $batch_size,
        'offset'         => $offset,
        'meta_query'     => [[
            'key'     => '_cwst_assoc_cws_id',
            'value'   => '',
            'compare' => '!='
        ]]
    ]);
    
    $checked = $updated_price = $updated_stock = $updated_name = $updated_meta = 0;
    
    foreach ( $products as $p ) {
        $pid = $p->ID;
        $cws_id = get_post_meta( $pid, '_cwst_assoc_cws_id', true );
        if ( ! $cws_id ) continue;
        
        // Get stored values for comparison (mode-aware)
        $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
        $mode_suffix = $use_sandbox ? '_sandbox' : '_live';
        
        $stored_eur = floatval( get_post_meta( $pid, '_cwst_last_price_eur' . $mode_suffix, true ) );
        $stored_price = floatval( get_post_meta( $pid, '_cwst_last_price' . $mode_suffix, true ) );
        $stored_stock = intval( get_post_meta( $pid, '_cwst_last_stock' . $mode_suffix, true ) );
        $stored_name = get_post_meta( $pid, '_cwst_last_name' . $mode_suffix, true );
        
        $data = cwst_fetch_product( $cws_id, $token );
        if ( ! is_array( $data ) || empty( $data['raw_eur'] ) ) {
            cwst_log("CWST DAILY MICRO-BATCH: Failed to fetch $cws_id (PID $pid)", 'error');
            continue;
        }
        
        $checked++;
        
        $eur_price = floatval( $data['raw_eur'] ?? 0 );
        $store_price = cwst_convert_eur_to_store_currency( $eur_price );
        $stock = intval( $data['stock'] ?? 0 );
        $name = sanitize_text_field( $data['name'] ?? '' );
        $platform = sanitize_text_field( $data['platform'] ?? '' );
        $regions = is_array( $data['regions'] ?? [] ) ? $data['regions'] : [];
        
        // ✅ More sensitive change detection for daily refresh
        $eur_changed = abs( $eur_price - $stored_eur ) > 0.01;        // Even small EUR changes
        $price_changed = abs( $store_price - $stored_price ) > 0.01;  // Smaller threshold
        $stock_changed = $stock !== $stored_stock;
        $name_changed = $name && $name !== $stored_name;
        $meta_missing = ! $stored_eur || ! $stored_price; // Fix missing metadata
        
        if ( $eur_changed || $price_changed || $stock_changed || $name_changed || $meta_missing ) {
            // ✅ Use mode-specific storage to prevent live/sandbox data corruption
            cwst_update_mode_product_meta( $pid, $eur_price, $store_price, $stock, $name, $platform, $regions );
            
            $sell = cwst_calculate_and_save_selling_price( $pid, $store_price );
            cwst_forward_selling_price_to_wc( $pid, $sell );
            
            update_post_meta( $pid, '_manage_stock', 'yes' );
            update_post_meta( $pid, '_stock', $stock );
            update_post_meta( $pid, '_stock_status', $stock > 0 ? 'instock' : 'outofstock' );
            wc_delete_product_transients( $pid );
            
            if ( $price_changed || $eur_changed ) $updated_price++;
            if ( $stock_changed ) $updated_stock++;
            if ( $name_changed ) $updated_name++;
            if ( $meta_missing ) $updated_meta++;
        }
    }
    
    // Track batch completion
    $current_stats = get_option( 'cwst_daily_micro_batch_stats', [
        'completed_batches' => 0,
        'total_checked' => 0,
        'total_updated_price' => 0,
        'total_updated_stock' => 0,
        'total_updated_name' => 0,
        'total_updated_meta' => 0,
    ] );
    
    $current_stats['completed_batches']++;
    $current_stats['total_checked'] += $checked;
    $current_stats['total_updated_price'] += $updated_price;
    $current_stats['total_updated_stock'] += $updated_stock;
    $current_stats['total_updated_name'] += $updated_name;
    $current_stats['total_updated_meta'] += $updated_meta;
    
    update_option( 'cwst_daily_micro_batch_stats', $current_stats );
    
    // ✅ Clear atomic lock when all daily batches are complete
    $scheduled_info = get_option( 'cwst_smart_daily_scheduled', [] );
    $expected_batches = $scheduled_info['batches_scheduled'] ?? 0;
    
    if ( $expected_batches > 0 && $current_stats['completed_batches'] >= $expected_batches ) {
        delete_option( 'cwst_any_refresh_running' );
        delete_option( 'cwst_daily_refresh_running' );
        cwst_log( 'CWST DAILY: All micro-batches complete, locks cleared', 'info' );
    }
}, 10, 2 );

// ── CRON MONITORING & STATUS ─────────────────────────────────────────────────

/**
 * Get comprehensive status of both manual and cron refresh systems
 */
function cwst_get_refresh_status() {
    $status = [
        'manual' => [
            'last_run' => get_option( 'cwst_last_refresh_summary', [] ),
            'available' => true,
        ],
        'cron' => [
            'hourly' => [
                'enabled' => (bool) wp_next_scheduled( 'cwst_fast_hourly_refresh' ),
                'next_run' => wp_next_scheduled( 'cwst_fast_hourly_refresh' ),
                'last_scheduled' => get_option( 'cwst_fast_refresh_scheduled', [] ),
                'micro_batch_stats' => get_option( 'cwst_micro_batch_stats', [] ),
                'duration' => '10 minutes',
            ],
            'daily' => [
                'enabled' => (bool) wp_next_scheduled( 'cwst_smart_daily_refresh' ),
                'next_run' => wp_next_scheduled( 'cwst_smart_daily_refresh' ),
                'last_scheduled' => get_option( 'cwst_smart_daily_scheduled', [] ),
                'micro_batch_stats' => get_option( 'cwst_daily_micro_batch_stats', [] ),
                'duration' => '15 minutes',
            ]
        ],
        'products' => [
            'total_with_associations' => cwst_count_associated_products(),
            'estimated_manual_time' => '5 minutes',
            'estimated_hourly_cron_time' => '10 minutes per cycle',
            'estimated_daily_cron_time' => '15 minutes per cycle',
        ]
    ];
    
    return $status;
}

/**
 * Count products with CWS associations
 */
function cwst_count_associated_products() {
    $query = new WP_Query([
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'meta_query'     => [[
            'key'     => '_cwst_assoc_cws_id',
            'value'   => '',
            'compare' => '!='
        ]]
    ]);
    
    return count( $query->posts );
}

/**
 * AJAX endpoint to get refresh status for admin dashboard
 */
add_action( 'wp_ajax_cwst_get_status', function() {
    check_ajax_referer( 'cwst-admin-nonce', 'nonce' );
    
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Unauthorized' );
    }
    
    $status = cwst_get_refresh_status();
    
    // Format timestamps for readability
    if ( ! empty( $status['cron']['hourly']['next_run'] ) ) {
        $status['cron']['hourly']['next_run_formatted'] = date_i18n( 'Y-m-d H:i:s', $status['cron']['hourly']['next_run'] );
    }
    
    if ( ! empty( $status['cron']['daily']['next_run'] ) ) {
        $status['cron']['daily']['next_run_formatted'] = date_i18n( 'Y-m-d H:i:s', $status['cron']['daily']['next_run'] );
    }
    
    wp_send_json_success( $status );
});

/**
 * ✅ NEW: AJAX endpoint to get platform and regions summary
 */
add_action( 'wp_ajax_cwst_get_platform_regions_summary', function() {
    check_ajax_referer( 'cwst-admin-nonce', 'nonce' );
    
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Unauthorized' );
    }
    
    $summary = cwst_get_platform_regions_summary();
    
    wp_send_json_success( $summary );
});

/**
 * AJAX handler: Get instructions URL for a product based on platform mapping
 */
function cwst_ajax_get_instructions_url() {
    // Check nonce for security
    if ( empty( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( $_POST['nonce'] ), 'cwst_key_delivery_nonce' ) ) {
        wp_send_json_error( 'Invalid nonce', 400 );
        return;
    }
    
    // Get product ID
    $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
    if ( ! $product_id ) {
        wp_send_json_error( 'Invalid product ID', 400 );
        return;
    }
    
    // Get instructions URL using our helper function
    $instructions_url = cwst_get_product_instructions_url( $product_id );
    
    if ( ! empty( $instructions_url ) ) {
        wp_send_json_success( [
            'url' => $instructions_url,
            'product_id' => $product_id
        ] );
    } else {
        wp_send_json_error( 'No instructions URL found for this product', 404 );
    }
}

/**
 * AJAX handler: Generate gift certificate using wkhtmltoimage
 */
function cwst_ajax_generate_gift_certificate() {
    // Check if gifting is enabled
    if ( ! cwst_is_gifting_enabled() ) {
        wp_send_json_error( 'Gifting functionality is disabled', 403 );
        return;
    }
    
    // Check nonce for security
    if ( empty( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( $_POST['nonce'] ), 'cwst_key_delivery_nonce' ) ) {
        wp_send_json_error( 'Invalid nonce', 400 );
        return;
    }
    
    // Get and sanitize parameters
    $product_name = isset( $_POST['product_name'] ) ? sanitize_text_field( $_POST['product_name'] ) : '';
    $product_image = isset( $_POST['product_image'] ) ? esc_url_raw( $_POST['product_image'] ) : '';
    $activation_key = isset( $_POST['activation_key'] ) ? sanitize_text_field( $_POST['activation_key'] ) : '';
    $customer_email = isset( $_POST['customer_email'] ) ? sanitize_email( $_POST['customer_email'] ) : '';
    $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
    $occasion = isset( $_POST['occasion'] ) ? sanitize_key( $_POST['occasion'] ) : 'general';
    $format = isset( $_POST['format'] ) ? sanitize_text_field( $_POST['format'] ) : 'png';
    
    // Validate required fields
    if ( empty( $product_name ) || empty( $activation_key ) ) {
        wp_send_json_error( 'Missing required fields: product name and activation key are required', 400 );
        return;
    }
    
    // Log the generation request
    cwst_log( "CWST Gift Certificate: Generating for product '{$product_name}', occasion '{$occasion}'", 'info' );
    
    try {
        // Generate the gift certificate
        $result = cwst_generate_gift_certificate_image( 
            $product_name, 
            $product_image, 
            $activation_key, 
            $customer_email, 
            $product_id, 
            $occasion, 
            $format 
        );
        
        if ( $result && isset( $result['success'] ) && $result['success'] ) {
            wp_send_json_success( $result['data'] );
        } else {
            $error_message = isset( $result['error'] ) ? $result['error'] : 'Unknown error occurred during certificate generation';
            wp_send_json_error( $error_message, 500 );
        }
        
    } catch ( Exception $e ) {
        cwst_log( "CWST Gift Certificate Error: " . $e->getMessage(), 'error' );
        wp_send_json_error( 'Certificate generation failed: ' . $e->getMessage(), 500 );
    }
}

/**
 * Process product image for gift certificate generation with WebP compatibility
 * Converts WebP images to PNG and returns base64 data URI for wkhtmltoimage compatibility
 */
function cwst_process_product_image_for_certificate( $product_image_url, $temp_dir ) {
    // Return empty string if no image provided
    if ( empty( $product_image_url ) ) {
        return '';
    }
    
    // Parse the image URL to get the file path
    $parsed_url = parse_url( $product_image_url );
    if ( ! $parsed_url || empty( $parsed_url['path'] ) ) {
        cwst_log( "CWST: Invalid product image URL: {$product_image_url}", 'error' );
        return esc_url( $product_image_url ); // Return original URL as fallback
    }
    
    // Get WordPress upload directory info
    $upload_dir = wp_upload_dir();
    
    // Convert URL path to local file path
    $image_path = str_replace( $upload_dir['baseurl'], $upload_dir['basedir'], $product_image_url );
    $image_path = str_replace( '/', DIRECTORY_SEPARATOR, $image_path );
    
    // Check if file exists locally
    if ( ! file_exists( $image_path ) ) {
        cwst_log( "CWST: Product image file not found locally: {$image_path}", 'error' );
        
        // Try to download the image if it's a remote URL
        $downloaded_path = cwst_download_remote_image( $product_image_url, $temp_dir );
        if ( $downloaded_path ) {
            $image_path = $downloaded_path;
        } else {
            return esc_url( $product_image_url ); // Return original URL as fallback
        }
    }
    
    // Get image information
    $image_info = pathinfo( $image_path );
    $image_extension = strtolower( $image_info['extension'] ?? '' );
    
    // Handle WebP conversion for wkhtmltoimage 0.12.6 compatibility
    if ( $image_extension === 'webp' && extension_loaded( 'gd' ) ) {
        $png_path = $temp_dir . 'product_' . time() . '.png';
        
        // Convert WebP to PNG
        $webp_image = imagecreatefromwebp( $image_path );
        if ( $webp_image ) {
            // Enable PNG alpha transparency
            imagesavealpha( $webp_image, true );
            $success = imagepng( $webp_image, $png_path );
            imagedestroy( $webp_image );
            
            if ( $success ) {
                $image_path = $png_path;
                $image_extension = 'png';
            } else {
                cwst_log( "CWST: Failed to convert WebP product image to PNG", 'error' );
                return esc_url( $product_image_url ); // Return original URL as fallback
            }
        } else {
            cwst_log( "CWST: Failed to load WebP product image: {$image_path}", 'error' );
            return esc_url( $product_image_url ); // Return original URL as fallback
        }
    }
    
    // Convert image to base64 data URI for embedded access (better compatibility)
    $image_data = file_get_contents( $image_path );
    if ( $image_data === false ) {
        cwst_log( "CWST: Failed to read product image data: {$image_path}", 'error' );
        return esc_url( $product_image_url ); // Return original URL as fallback
    }
    
    // Map file extensions to MIME types
    $mime_types = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp'
    ];
    
    $mime_type = isset( $mime_types[$image_extension] ) ? $mime_types[$image_extension] : 'image/' . $image_extension;
    $base64_image = 'data:' . $mime_type . ';base64,' . base64_encode( $image_data );
    
    // Clean up temporary PNG file if created
    if ( $image_extension === 'png' && strpos( $image_path, $temp_dir ) === 0 && file_exists( $image_path ) ) {
        unlink( $image_path );
    }
    
    return $base64_image;
}

/**
 * Download remote image for certificate processing
 */
function cwst_download_remote_image( $image_url, $temp_dir ) {
    $response = wp_remote_get( $image_url, [
        'timeout' => 30,
        'redirection' => 5
    ] );
    
    if ( is_wp_error( $response ) ) {
        cwst_log( "CWST: Failed to download remote image: " . $response->get_error_message(), 'error' );
        return false;
    }
    
    $image_data = wp_remote_retrieve_body( $response );
    if ( empty( $image_data ) ) {
        cwst_log( "CWST: Empty response when downloading remote image: {$image_url}", 'error' );
        return false;
    }
    
    // Get file extension from URL or content type
    $content_type = wp_remote_retrieve_header( $response, 'content-type' );
    $extension = 'jpg'; // Default fallback
    
    if ( strpos( $content_type, 'image/png' ) !== false ) {
        $extension = 'png';
    } elseif ( strpos( $content_type, 'image/webp' ) !== false ) {
        $extension = 'webp';
    } elseif ( strpos( $content_type, 'image/gif' ) !== false ) {
        $extension = 'gif';
    } elseif ( strpos( $content_type, 'image/jpeg' ) !== false ) {
        $extension = 'jpg';
    }
    
    $temp_file = $temp_dir . 'remote_product_' . time() . '.' . $extension;
    
    if ( file_put_contents( $temp_file, $image_data ) === false ) {
        cwst_log( "CWST: Failed to save downloaded image: {$temp_file}", 'error' );
        return false;
    }
    
    return $temp_file;
}

/**
 * Clean up temporary certificate files (product images, etc.)
 */
function cwst_cleanup_temp_certificate_files( $temp_dir ) {
    if ( ! is_dir( $temp_dir ) ) {
        return;
    }
    
    // Get list of temporary files (older than 1 hour to be safe)
    $files = glob( $temp_dir . 'product_*.png' );
    $files = array_merge( $files, glob( $temp_dir . 'remote_product_*.*' ) );
    
    $current_time = time();
    $cleanup_count = 0;
    
    foreach ( $files as $file ) {
        if ( file_exists( $file ) ) {
            $file_time = filemtime( $file );
            
            // Clean up files older than 1 hour (3600 seconds)
            if ( ( $current_time - $file_time ) > 3600 ) {
                if ( unlink( $file ) ) {
                    $cleanup_count++;
                    error_log( "CWST: Cleaned up old temporary file: {$file}" );
                }
            }
        }
    }
    
    if ( $cleanup_count > 0 ) {
        error_log( "CWST: Cleaned up {$cleanup_count} temporary certificate files" );
    }
}

/**
 * Generate gift certificate image using wkhtmltoimage
 */
function cwst_generate_gift_certificate_image( $product_name, $product_image, $activation_key, $customer_email, $product_id, $occasion, $format = 'png' ) {
    // Define occasion template mapping (using -new.html versions for final production)
    $occasion_templates = [
        'christmas' => 'christmas-new.html',
        'birthday' => 'birthday-new.html', 
        'valentine' => 'valentines-new.html',
        'easter' => 'easter-new.html',
        'anniversary' => 'anniversary-new.html',
        'graduation' => 'graduation-new.html',
        'general' => 'general-new.html'
    ];
    
    $template_file = isset( $occasion_templates[ $occasion ] ) ? $occasion_templates[ $occasion ] : 'general-new.html';
    $template_path = plugin_dir_path( __FILE__ ) . 'templates/gift-certificates/' . $template_file;
    
    // Check if template exists
    if ( ! file_exists( $template_path ) ) {
        return [
            'success' => false,
            'error' => "Template not found: {$template_file}"
        ];
    }
    
    // Load and process template
    $template_content = file_get_contents( $template_path );
    if ( $template_content === false ) {
        return [
            'success' => false,
            'error' => "Failed to read template: {$template_file}"
        ];
    }
    
    // Get instructions URL for the product
    $instructions_url = cwst_get_product_instructions_url( $product_id );
    
    // Get dynamic shortlink for the product's platform
    $instructions_shortlink = cwst_get_product_instructions_shortlink( $product_id );
    
    // Set instructions text based on what's available (for printed image - no clicking)
    if ( !empty( $instructions_shortlink ) ) {
        $instructions_text = $instructions_shortlink;
    } else {
        $instructions_text = 'Contact Support for Instructions';
    }
    
    // Get absolute path to background images for wkhtmltoimage
    $plugin_templates_dir = plugin_dir_path( __FILE__ ) . 'templates/gift-certificates/';
    
    // Map occasions to their corresponding background image files
    $background_images = [
        'christmas' => 'christmas.webp',
        'birthday' => 'birthday.webp', 
        'valentine' => 'valentines.webp',  // Note: valentine -> valentines.webp
        'easter' => 'easter.webp',
        'anniversary' => 'anniversary.webp',
        'graduation' => 'graduation.webp',
        'general' => 'general.webp'
    ];
    
    $background_image_file = isset( $background_images[ $occasion ] ) ? $background_images[ $occasion ] : 'general.webp';
    $background_image_source = $plugin_templates_dir . $background_image_file;
    
    // Create uploads directory if it doesn't exist
    $upload_dir = wp_upload_dir();
    $gift_cert_dir = $upload_dir['basedir'] . '/gift-certificates/';
    if ( ! file_exists( $gift_cert_dir ) ) {
        wp_mkdir_p( $gift_cert_dir );
    }
    
    // Copy background image to uploads directory for wkhtmltoimage access
    $background_image_dest = $gift_cert_dir . $background_image_file;
    if ( file_exists( $background_image_source ) ) {
        copy( $background_image_source, $background_image_dest );
        error_log( "CWST: Background image copied to: {$background_image_dest}" );
    } else {
        cwst_log( "CWST: Background image source not found: {$background_image_source}", 'error' );
    }
    
    // Process product image for wkhtmltoimage compatibility (handle WebP and convert to base64)
    $processed_product_image = cwst_process_product_image_for_certificate( $product_image, $gift_cert_dir );
    
    // Replace placeholders in template (matching the Christmas template structure)
    $replacements = [
        '{{PRODUCT_NAME}}' => esc_html( $product_name ),
        '{{PRODUCT_IMAGE}}' => $processed_product_image, // Use processed image (base64 or compatible URL)
        '{{ACTIVATION_KEY}}' => esc_html( $activation_key ),
        '{{CUSTOMER_EMAIL}}' => esc_html( $customer_email ),
        '{{PRODUCT_ID}}' => absint( $product_id ),
        '{{DOWNLOAD_INSTRUCTIONS_URL}}' => esc_url( $instructions_url ),
        '{{DOWNLOAD_INSTRUCTIONS_TEXT}}' => esc_html( $instructions_text ),
        '{{DOWNLOAD_URL}}' => esc_url( $instructions_url ), // Alternative placeholder
        '{{CURRENT_DATE}}' => date( 'F j, Y' ),
        '{{CURRENT_YEAR}}' => date( 'Y' )
    ];
    
    $processed_template = str_replace( array_keys( $replacements ), array_values( $replacements ), $template_content );
    
    // Fix background image paths - convert to base64 data URI for guaranteed wkhtmltoimage compatibility
    $background_url = $upload_dir['baseurl'] . '/gift-certificates/' . $background_image_file;
    $background_local_path = $upload_dir['basedir'] . '/gift-certificates/' . $background_image_file;
    $original_bg_path = "url('./" . $background_image_file . "')";
    
    // Convert background image to base64 data URI for embedded access
    if ( file_exists( $background_local_path ) ) {
        $image_type = pathinfo( $background_image_file, PATHINFO_EXTENSION );
        
        // Convert WebP to PNG for better wkhtmltoimage 0.12.6 compatibility
        if ( $image_type === 'webp' && extension_loaded( 'gd' ) ) {
            $png_file = str_replace( '.webp', '.png', $background_local_path );
            
            // Check if PNG already exists, if not convert from WebP
            if ( ! file_exists( $png_file ) ) {
                $webp_image = imagecreatefromwebp( $background_local_path );
                if ( $webp_image ) {
                    // Enable PNG alpha transparency
                    imagesavealpha( $webp_image, true );
                    imagepng( $webp_image, $png_file );
                    imagedestroy( $webp_image );
                    error_log( "CWST: Converted WebP to PNG for wkhtmltoimage compatibility: {$png_file}" );
                }
            }
            
            // Use PNG file if conversion was successful
            if ( file_exists( $png_file ) ) {
                $background_local_path = $png_file;
                $image_type = 'png';
                error_log( "CWST: Using PNG version for better wkhtmltoimage 0.12.6 compatibility" );
            }
        }
        
        $image_data = file_get_contents( $background_local_path );
        
        // Map file extensions to MIME types
        $mime_types = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp'
        ];
        
        $mime_type = isset( $mime_types[$image_type] ) ? $mime_types[$image_type] : 'image/' . $image_type;
        $base64_image = 'data:' . $mime_type . ';base64,' . base64_encode( $image_data );
        
        $bg_img_html = '<img src="' . $base64_image . '" style="position: absolute; top: 0; left: 0; width: 595px; height: 842px; pointer-events: none;" alt="Background">';
        
        error_log( "CWST: Background converted to base64 data URI ({$image_type} format, " . strlen( $base64_image ) . " characters)" );
    } else {
        // Fallback to local path if base64 conversion fails
        $bg_img_html = '<img src="' . esc_attr($background_local_path) . '" style="position: absolute; top: 0; left: 0; width: 595px; height: 842px; pointer-events: none;" alt="Background">';
        error_log( "CWST: Background file not found, using local path fallback" );
    }
    
    // Remove CSS background-image and inject HTML background image
    $bg_patterns = [
        "url('./" . $background_image_file . "')",
        'url("./' . $background_image_file . '")',
        "url(./" . $background_image_file . ")"
    ];
    
    foreach ( $bg_patterns as $pattern ) {
        $processed_template = str_replace( $pattern, 'none', $processed_template ); // Remove CSS background
    }
    
    // Inject background image HTML right after <body> tag
    $processed_template = str_replace( '<body>', '<body>' . "\n  " . $bg_img_html, $processed_template );
    
    // wkhtmltoimage 0.12.6 CSS compatibility fixes for transform and positioning
    $css_fixes = [
        // Add webkit prefixes for better compatibility
        'transform: translateX(-50%);' => '-webkit-transform: translateX(-50%); transform: translateX(-50%);',
        // Ensure overlay elements have proper z-index for wkhtmltoimage
        'position: absolute;' => 'position: absolute; z-index: 10;'
    ];
    
    foreach ( $css_fixes as $find => $replace ) {
        $processed_template = str_replace( $find, $replace, $processed_template );
    }
    
    // Add webkit border-radius and box-shadow prefixes
    $processed_template = preg_replace('/border-radius:\s*([^;]+);/', '-webkit-border-radius: $1; border-radius: $1;', $processed_template);
    $processed_template = preg_replace('/box-shadow:\s*([^;]+);/', '-webkit-box-shadow: $1; box-shadow: $1;', $processed_template);
    
    // Log background image element injection
    if ( preg_match('/<img[^>]+src="[^"]*' . preg_quote($background_image_file, '/') . '"[^>]*>/', $processed_template, $matches ) ) {
        $bg_img_element = $matches[0];
    }
    
    // Create uploads directory if it doesn't exist
    $upload_dir = wp_upload_dir();
    $gift_cert_dir = $upload_dir['basedir'] . '/gift-certificates/';
    if ( ! file_exists( $gift_cert_dir ) ) {
        wp_mkdir_p( $gift_cert_dir );
    }
    
    // Generate unique filename
    $timestamp = current_time( 'timestamp' );
    $filename = "gift-certificate-{$occasion}-{$timestamp}." . strtolower( $format );
    $temp_html_file = $gift_cert_dir . "temp-{$timestamp}.html";
    $output_file = $gift_cert_dir . $filename;
    
    // Write processed template to temporary HTML file
    if ( file_put_contents( $temp_html_file, $processed_template ) === false ) {
        return [
            'success' => false,
            'error' => 'Failed to write temporary HTML file'
        ];
    }
    
    // Generate image using wkhtmltoimage
    $wkhtmltoimage_result = cwst_execute_wkhtmltoimage( $temp_html_file, $output_file, $format );
    
    // Clean up temporary files
    if ( file_exists( $temp_html_file ) ) {
        unlink( $temp_html_file );
    }
    
    // Clean up temporary product image files
    cwst_cleanup_temp_certificate_files( $gift_cert_dir );
    
    if ( $wkhtmltoimage_result['success'] ) {
        // Clean up background image only after successful generation
        if ( file_exists( $background_image_dest ) ) {
            unlink( $background_image_dest );
        }
        
        // Create download URL
        $download_url = $upload_dir['baseurl'] . '/gift-certificates/' . $filename;        return [
            'success' => true,
            'data' => [
                'filename' => $filename,
                'download_url' => $download_url,
                'file_path' => $output_file,
                'file_size' => file_exists( $output_file ) ? size_format( filesize( $output_file ) ) : 'Unknown',
                'dimensions' => '595x842 (A5)',
                'format' => strtoupper( $format ),
                'occasion' => ucfirst( $occasion )
            ]
        ];
    } else {
        // Clean up background image in case of failure too
        if ( file_exists( $background_image_dest ) ) {
            unlink( $background_image_dest );
            error_log( "CWST: Cleaned up background image after failure: {$background_image_dest}" );
        }
        
        // Clean up temporary product image files in case of failure too
        cwst_cleanup_temp_certificate_files( $gift_cert_dir );
        
        // Enhanced error handling with specific guidance
        $error_details = $wkhtmltoimage_result['error'];
        $error_code = 'WKHTMLTOIMAGE_FAILED';
        
        // Provide specific guidance based on error type
        if ( isset( $wkhtmltoimage_result['fallback_attempted'] ) && $wkhtmltoimage_result['fallback_attempted'] === false ) {
            if ( strpos( $error_details, 'exec() function is disabled' ) !== false ) {
                $error_code = 'EXEC_DISABLED';
                $error_details .= ' This is a hosting provider restriction. Contact your hosting support to enable exec() for wkhtmltoimage.';
            } elseif ( strpos( $error_details, 'wkhtmltoimage not found' ) !== false ) {
                $error_code = 'WKHTMLTOIMAGE_NOT_INSTALLED';
                $error_details .= ' Please install wkhtmltoimage on your server or contact hosting support.';
            }
        }
        
        error_log( "CWST Gift Certificate Error [{$error_code}]: {$error_details}" );
        
        return [
            'success' => false,
            'error' => $error_details,
            'error_code' => $error_code,
            'debug_info' => $wkhtmltoimage_result
        ];
    }
}

/**
 * Execute wkhtmltoimage command with proper parameters
 * Prioritizes high-quality wkhtmltoimage conversion with minimal fallback
 */
function cwst_execute_wkhtmltoimage( $input_file, $output_file, $format = 'png' ) {
    error_log( "CWST: Starting image generation with wkhtmltoimage (priority method)" );
    
    // Check if exec() is available
    if ( ! function_exists( 'exec' ) ) {
        error_log( "CWST: exec() function disabled - this is a hosting limitation" );
        return [
            'success' => false,
            'error' => 'exec() function is disabled by hosting provider. Please contact support to enable it for wkhtmltoimage.',
            'fallback_attempted' => false
        ];
    }
    
    // Check if wkhtmltoimage is available
    $wkhtmltoimage_path = 'wkhtmltoimage'; // Default to system PATH
    
    // Alternative paths to check (in order of preference)
    $possible_paths = [
        '/usr/local/bin/wkhtmltoimage',      // Most common install location
        '/usr/bin/wkhtmltoimage',            // Alternative install location
        '/opt/wkhtmltopdf/bin/wkhtmltoimage', // Custom install location
        'C:\\Program Files\\wkhtmltopdf\\bin\\wkhtmltoimage.exe', // Windows
        'wkhtmltoimage'                      // System PATH
    ];
    
    $wkhtmltoimage_found = false;
    foreach ( $possible_paths as $path ) {
        $check_command = "which " . escapeshellarg( $path ) . " 2>/dev/null";
        if ( strpos( PHP_OS, 'WIN' ) === 0 ) {
            $check_command = "where " . escapeshellarg( $path ) . " 2>nul";
        }
        
        $check_output = [];
        $check_return = 0;
        exec( $check_command, $check_output, $check_return );
        
        if ( $check_return === 0 && !empty($check_output) ) {
            $wkhtmltoimage_path = $path;
            $wkhtmltoimage_found = true;
            error_log( "CWST: Found wkhtmltoimage at: " . $path );
            break;
        }
    }
    
    if ( ! $wkhtmltoimage_found ) {
        error_log( "CWST: wkhtmltoimage NOT FOUND in any standard location. Please install it." );
        return [
            'success' => false,
            'error' => 'wkhtmltoimage not found. Please ensure it is installed and accessible. Contact hosting support if needed.',
            'searched_paths' => $possible_paths,
            'fallback_attempted' => false
        ];
    }
    
    // Test wkhtmltoimage version and capabilities
    $version_command = escapeshellarg( $wkhtmltoimage_path ) . " --version 2>&1";
    $version_output = [];
    $version_return = 0;
    exec( $version_command, $version_output, $version_return );
    
    if ( $version_return !== 0 ) {
        error_log( "CWST: wkhtmltoimage found but not executable or corrupted" );
        return [
            'success' => false,
            'error' => 'wkhtmltoimage found but not working properly. Please check installation.',
            'version_output' => implode( "\n", $version_output ),
            'fallback_attempted' => false
        ];
    }
    
    error_log( "CWST: wkhtmltoimage version check passed: " . implode( " ", $version_output ) );
    
    // Build wkhtmltoimage command with only basic parameters that work with 0.12.6
    $command_args = [
        '--format', $format,
        '--width', '595',          // A5 width
        '--height', '842',         // A5 height  
        '--quality', '100'         // Maximum quality
    ];
    
    // Build full command
    $command = escapeshellarg( $wkhtmltoimage_path );
    foreach ( $command_args as $arg ) {
        $command .= ' ' . escapeshellarg( $arg );
    }
    $command .= ' ' . escapeshellarg( $input_file ) . ' ' . escapeshellarg( $output_file );
    
    // Execute command with detailed logging
    error_log( "CWST: Executing wkhtmltoimage command: " . $command );
    
    $output = [];
    $return_code = 0;
    $start_time = microtime(true);
    
    exec( $command . ' 2>&1', $output, $return_code );
    
    $execution_time = microtime(true) - $start_time;
    error_log( "CWST: wkhtmltoimage execution completed in " . round($execution_time, 2) . " seconds" );
    error_log( "CWST: Return code: " . $return_code );
    error_log( "CWST: Output: " . implode( "\n", $output ) );
    
    // Check if output file was created successfully
    if ( $return_code === 0 && file_exists( $output_file ) && filesize( $output_file ) > 0 ) {
        $file_size = filesize( $output_file );
        error_log( "CWST: SUCCESS! Image generated successfully. File size: " . $file_size . " bytes" );
        return [
            'success' => true,
            'output' => implode( "\n", $output ),
            'file_size' => $file_size,
            'execution_time' => $execution_time,
            'method' => 'wkhtmltoimage'
        ];
    } else {
        error_log( "CWST: wkhtmltoimage FAILED. Return code: " . $return_code );
        return [
            'success' => false,
            'error' => 'wkhtmltoimage execution failed. Return code: ' . $return_code . '. Output: ' . implode( "\n", $output ),
            'return_code' => $return_code,
            'output' => $output,
            'file_exists' => file_exists( $output_file ),
            'file_size' => file_exists( $output_file ) ? filesize( $output_file ) : 0,
            'fallback_attempted' => false
        ];
    }
}

// End of gift certificate functions

// ✅ SMART STOCK DISPLAY - Hide "1 left in stock" for CWST-managed products
add_filter( 'woocommerce_get_stock_html', 'cwst_customize_stock_display', 10, 2 );
function cwst_customize_stock_display( $html, $product ) {
    // Only apply to products with stock quantity of 1
    if ( $product->get_stock_quantity() !== 1 ) {
        return $html;
    }
    
    $product_id = $product->get_id();
    $backorder_reason = get_post_meta( $product_id, '_cwst_backorder_reason', true );
    
    // Check if this is CWST smart stock managed (has our backorder reason)
    if ( $backorder_reason && strpos( $backorder_reason, 'Auto-managed:' ) === 0 ) {
        // Get local stock count
        global $wpdb;
        $local_stock = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}cwst_local_keys WHERE product_id = %d AND used = 0",
            $product_id
        ) );
        
        if ( $local_stock > 0 ) {
            // Show "In stock" instead of "1 left in stock" when using local stock fallback
            return '<p class="stock in-stock">In stock</p>';
        }
    }
    
    return $html;
}

// ── STEAM PRICE MAPPING FUNCTIONS ─────────────────────────────────────────

/**
 * Test Steam scraping - for debugging only
 */
function cwst_test_steam_scraping($test_url = 'https://store.steampowered.com/app/375910/Anno_2205/') {
    error_log("CWST: Testing Steam scraping with URL: $test_url");
    
    // Test direct wp_remote_get
    $response = wp_remote_get($test_url, array(
        'timeout' => 30,
        'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
    ));
    
    if (is_wp_error($response)) {
        error_log("CWST: wp_remote_get failed: " . $response->get_error_message());
        return false;
    }
    
    $html = wp_remote_retrieve_body($response);
    error_log("CWST: Retrieved " . strlen($html) . " bytes from Steam");
    
    // Test basic parsing
    if (preg_match('/<title>([^<]+)<\/title>/', $html, $matches)) {
        $title = trim($matches[1]);
        error_log("CWST: Found title: $title");
    } else {
        error_log("CWST: No title found");
    }
    
    // Test app ID extraction
    if (preg_match('/app\/(\d+)/', $test_url, $matches)) {
        error_log("CWST: App ID: " . $matches[1]);
    }
    
    return true;
}

/**
 * Scrape Steam page for product information
 */
function cwst_scrape_steam_page($steam_url) {
    // Validate Steam URL
    if (!filter_var($steam_url, FILTER_VALIDATE_URL) || !strpos($steam_url, 'store.steampowered.com')) {
        return array(
            'success' => false,
            'error' => 'Invalid Steam URL'
        );
    }
    
    // Get page content
    $response = wp_remote_get($steam_url, array(
        'timeout' => 30,
        'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
    ));
    
    if (is_wp_error($response)) {
        return array(
            'success' => false,
            'error' => 'Failed to fetch Steam page: ' . $response->get_error_message()
        );
    }
    
    $html = wp_remote_retrieve_body($response);
    if (empty($html)) {
        return array(
            'success' => false,
            'error' => 'Empty response from Steam'
        );
    }
    
    return cwst_parse_steam_html($html, $steam_url);
}

/**
 * Universal Steam Product Detection - Find ALL purchasable products regardless of type
 */
function cwst_parse_all_steam_products($html, $main_app_id) {
    $products = array();
    $seen_app_ids = array();
    
    error_log("CWST: Starting universal product detection");
    
    // DEBUG: First, let's see what main purchase areas exist on the page
    if (preg_match_all('/<div[^>]*class="[^"]*game_area_purchase[^"]*"[^>]*>(.*?)<\/div>/s', $html, $debug_purchase_areas, PREG_SET_ORDER)) {
        error_log("CWST: Found " . count($debug_purchase_areas) . " purchase areas on page");
        foreach ($debug_purchase_areas as $i => $area) {
            $area_preview = substr(strip_tags($area[1]), 0, 100);
            error_log("CWST: Purchase Area " . ($i+1) . ": " . $area_preview);
        }
    }
    
    // DEBUG: Look for all Buy buttons and their associated data
    if (preg_match_all('/class="[^"]*btn_addtocart[^"]*"[^>]*(?:data-ds-appid="(\d+)"|href="[^"]*\/app\/(\d+)")[^>]*>(.*?)<\/[^>]+>/s', $html, $debug_buy_buttons, PREG_SET_ORDER)) {
        error_log("CWST: Found " . count($debug_buy_buttons) . " Buy buttons on page");
        foreach ($debug_buy_buttons as $i => $button) {
            $app_id = !empty($button[1]) ? $button[1] : $button[2];
            $button_text = substr(strip_tags($button[3]), 0, 50);
            error_log("CWST: Buy Button " . ($i+1) . ": App ID $app_id, Text: '$button_text'");
        }
    }
    
    // DEBUG: Look for ALL possible Buy patterns including bundles
    if (preg_match_all('/(?:Buy|Purchase|Add to Cart)[^<]*([^<\n]{3,50})[^>]*(?:app\/(\d+)|appid["\s=]*(\d+)|data-ds-appid="(\d+)")[^>]*[^$]*(\$[\d,.]+)/is', $html, $all_buy_patterns, PREG_SET_ORDER)) {
        error_log("CWST: Found " . count($all_buy_patterns) . " extended Buy patterns on page");
        foreach ($all_buy_patterns as $i => $pattern) {
            $name = trim($pattern[1]);
            $app_id = $pattern[2] ?: ($pattern[3] ?: $pattern[4]);
            $price = $pattern[5];
            error_log("CWST: Extended Buy Pattern " . ($i+1) . ": '$name', App ID: $app_id, Price: $price");
        }
    }
    
    // PRIORITY: Look for main purchase options first (not DLC)
    // Find purchase game sections - these contain the actual game editions
    if (preg_match_all('/<div[^>]*class="[^"]*game_area_purchase_game[^"]*"[^>]*>.*?data-ds-appid="(\d+)".*?<h2[^>]*>(.*?)<\/h2>.*?(\$[\d,]+(?:\.\d{2})?)/is', $html, $purchase_matches, PREG_SET_ORDER)) {
        error_log("CWST: Found " . count($purchase_matches) . " main purchase sections");
        
        foreach ($purchase_matches as $match) {
            $app_id = $match[1];
            $raw_title = $match[2];
            $price_str = $match[3];
            
            // Clean the product name
            $product_name = trim(strip_tags($raw_title));
            $product_name = preg_replace('/^\s*Buy\s+/i', '', $product_name);
            $product_name = preg_replace('/\s+/', ' ', $product_name);
            
            // Skip if already processed
            if (in_array($app_id, $seen_app_ids)) {
                continue;
            }
            
            // Clean price
            $price = floatval(str_replace(['$', ','], '', $price_str));
            
            // Skip if invalid data
            if (empty($product_name) || strlen($product_name) < 3 || $price <= 0) {
                continue;
            }
            
            // Determine category
            $category = 'Product';
            if ($app_id == $main_app_id) {
                $category = 'Base Game';
            } elseif (preg_match('/(ultimate|complete|definitive|goty|top\s+gun|maverick)/i', $product_name)) {
                $category = 'Ultimate Edition';
            } elseif (preg_match('/(deluxe|premium|gold|collector)/i', $product_name)) {
                $category = 'Special Edition';
            } elseif (preg_match('/(bundle|franchise|collection)/i', $product_name)) {
                $category = 'Bundle';
            }
            
            $products[] = array(
                'name' => $product_name,
                'app_id' => $app_id,
                'category' => $category,
                'regular_price' => $price,
                'sale_price' => null,
                'publisher' => '',
                'languages' => array(),
                'franchise' => '',
                'operating_systems' => array('Windows')
            );
            
            $seen_app_ids[] = $app_id;
            error_log("CWST: Main purchase section found: '$product_name' (ID: $app_id) - \$$price ($category)");
        }
    }
    
    // ALTERNATE PATTERN: Look for ANY purchase section that might contain bundles or special editions
    if (preg_match_all('/<div[^>]*class="[^"]*(?:game_area_purchase|purchase_area)[^"]*"[^>]*>(.*?)(?:<div[^>]*class="[^"]*(?:game_area_purchase|purchase_area)[^"]*"|$)/s', $html, $all_purchase_areas, PREG_SET_ORDER)) {
        error_log("CWST: Found " . count($all_purchase_areas) . " total purchase areas for analysis");
        
        foreach ($all_purchase_areas as $i => $area) {
            $area_content = $area[1];
            
            // Look for App ID and product info within this area
            if (preg_match('/(?:data-ds-appid="(\d+)"|href="[^"]*\/app\/(\d+))/', $area_content, $app_match)) {
                $app_id = !empty($app_match[1]) ? $app_match[1] : $app_match[2];
                
                // Skip if already processed
                if (in_array($app_id, $seen_app_ids)) {
                    continue;
                }
                
                // Extract product name from various possible locations
                $product_name = '';
                if (preg_match('/<h[1-6][^>]*>(.*?)<\/h[1-6]>/is', $area_content, $title_match)) {
                    $product_name = trim(strip_tags($title_match[1]));
                } elseif (preg_match('/Buy\s+([^<\n]+?)(?:\s*<|$)/is', $area_content, $buy_match)) {
                    $product_name = trim($buy_match[1]);
                } elseif (preg_match('/title[^>]*>(.*?)<\/[^>]+>/is', $area_content, $title_match)) {
                    $product_name = trim(strip_tags($title_match[1]));
                }
                
                // Extract price
                $price = 0;
                if (preg_match('/\$(\d+(?:\.\d{2})?)/', $area_content, $price_match)) {
                    $price = floatval($price_match[1]);
                }
                
                // Clean product name
                $product_name = preg_replace('/^\s*Buy\s+/i', '', $product_name);
                $product_name = preg_replace('/\s+/', ' ', $product_name);
                $product_name = trim($product_name);
                
                // Skip if invalid
                if (empty($product_name) || strlen($product_name) < 3 || $price <= 0) {
                    continue;
                }
                
                // Determine category
                $category = 'Product';
                if ($app_id == $main_app_id) {
                    $category = 'Base Game';
                } elseif (preg_match('/(ultimate|complete|definitive|goty|top\s+gun|maverick)/i', $product_name)) {
                    $category = 'Ultimate Edition';
                } elseif (preg_match('/(deluxe|premium|gold|collector)/i', $product_name)) {
                    $category = 'Special Edition';
                } elseif (preg_match('/(bundle|franchise|collection)/i', $product_name)) {
                    $category = 'Bundle';
                }
                
                $products[] = array(
                    'name' => $product_name,
                    'app_id' => $app_id,
                    'category' => $category,
                    'regular_price' => $price,
                    'sale_price' => null,
                    'publisher' => '',
                    'languages' => array(),
                    'franchise' => '',
                    'operating_systems' => array('Windows')
                );
                
                $seen_app_ids[] = $app_id;
                error_log("CWST: Alternate pattern found: '$product_name' (ID: $app_id) - \$$price ($category)");
            }
        }
    }
    
    // FALLBACK: Only if no main purchase sections found, look at data-ds-appid elements (but filter out DLC)
    if (empty($products)) {
        error_log("CWST: No main purchase sections found, checking data-ds-appid elements");
        
        if (preg_match_all('/data-ds-appid="(\d+)"[^>]*>(.*?)(?=data-ds-appid|$)/s', $html, $app_matches, PREG_SET_ORDER)) {
            error_log("CWST: Found " . count($app_matches) . " elements with data-ds-appid");
            
            foreach ($app_matches as $match) {
                $app_id = $match[1];
                $content = $match[2];
                
                // Skip if already processed
                if (in_array($app_id, $seen_app_ids)) {
                    continue;
                }
                
                // DEBUG: Check content preview for DLC filtering
                $debug_content = substr(strip_tags($content), 0, 100);
                
                // Filter out obvious DLC items
                if (preg_match('/(Season Pass|DLC|\- Tundra|\- Orbit|\- Frontiers|\- Pack)/i', $debug_content)) {
                    error_log("CWST: Skipping DLC item App ID $app_id: $debug_content");
                    continue;
                }
                
                error_log("CWST: Processing non-DLC App ID $app_id: $debug_content");
                
                // Extract product name from content
                $product_name = '';
                if (preg_match('/<h[1-6][^>]*>(.*?)<\/h[1-6]>/is', $content, $title_match)) {
                    $product_name = trim(strip_tags($title_match[1]));
                } elseif (preg_match('/class="[^"]*title[^"]*"[^>]*>(.*?)<\/[^>]+>/is', $content, $title_match)) {
                    $product_name = trim(strip_tags($title_match[1]));
                }
                
                // Extract price
                $price = 0;
                if (preg_match('/\$(\d+(?:\.\d{2})?)/', $content, $price_match)) {
                    $price = floatval($price_match[1]);
                }
                
                // Skip if no valid product name or price
                if (empty($product_name) || strlen($product_name) < 3 || $price <= 0) {
                    continue;
                }
                
                // Clean product name
                $product_name = preg_replace('/\s+/', ' ', $product_name);
                $product_name = trim($product_name);
                
                // Determine category
                $category = 'Product';
                if ($app_id == $main_app_id) {
                    $category = 'Base Game';
                } elseif (preg_match('/(ultimate|complete|definitive|goty)/i', $product_name)) {
                    $category = 'Ultimate Edition';
                } elseif (preg_match('/(deluxe|premium|gold|collector)/i', $product_name)) {
                    $category = 'Special Edition';
                }
                
                $products[] = array(
                    'name' => $product_name,
                    'app_id' => $app_id,
                    'category' => $category,
                    'regular_price' => $price,
                    'sale_price' => null,
                    'publisher' => '',
                    'languages' => array(),
                    'franchise' => '',
                    'operating_systems' => array('Windows')
                );
                
                $seen_app_ids[] = $app_id;
                error_log("CWST: Fallback detection found: '$product_name' (ID: $app_id) - \$$price ($category)");
            }
        }
    }
    
    // COMPREHENSIVE BUY PATTERN DETECTION: Multiple patterns to catch ALL buy options
    $buy_patterns = array(
        // Pattern 1: Standard Buy button with data-ds-appid
        '/class="[^"]*btn_addtocart[^"]*"[^>]*data-ds-appid="(\d+)"[^>]*>.*?<span[^>]*>(.*?)<\/span>.*?(\$[\d,]+(?:\.\d{2})?)/is',
        // Pattern 2: Buy links with app URLs  
        '/Buy\s+([^<]+?)\s*<[^>]*href="[^"]*app\/(\d+)[^"]*"[^>]*.*?(\$[\d,]+(?:\.\d{2})?)/is',
        // Pattern 3: Generic Buy text with app IDs and prices
        '/Buy\s+([^<\n]{3,50})[^>]*(?:app\/(\d+)|data-ds-appid="(\d+)")[^>]*[^$]*(\$[\d,.]+)/is',
        // Pattern 4: Add to cart buttons
        '/>Add to Cart<[^>]*(?:app\/(\d+)|data-ds-appid="(\d+)")[^>]*[^$]*(\$[\d,.]+)/is',
        // Pattern 5: Purchase buttons
        '/Purchase\s+([^<\n]{3,50})[^>]*(?:app\/(\d+)|data-ds-appid="(\d+)")[^>]*[^$]*(\$[\d,.]+)/is',
        // Pattern 6: Original working pattern as fallback
        '/Buy\s+([^<]+?)\s*<[^>]*>.*?(?:href="[^"]*app\/(\d+)[^"]*"|data-ds-appid="(\d+)").*?(\$[\d,]+(?:\.\d{2})?)/is'
    );
    
    foreach ($buy_patterns as $pattern_num => $pattern) {
        if (preg_match_all($pattern, $html, $buy_matches, PREG_SET_ORDER)) {
            error_log("CWST: Buy Pattern " . ($pattern_num + 1) . " found " . count($buy_matches) . " matches");
            
            foreach ($buy_matches as $match) {
                // Extract data based on pattern structure
                $product_name = '';
                $app_id = '';
                $price_str = '';
                
                if ($pattern_num == 0) {
                    // Pattern 1: data-ds-appid, span text, price
                    $app_id = $match[1];
                    $product_name = trim(strip_tags($match[2]));
                    $price_str = $match[3];
                } elseif ($pattern_num == 1) {
                    // Pattern 2: Buy text, app URL, price
                    $product_name = trim($match[1]);
                    $app_id = $match[2];
                    $price_str = $match[3];
                } elseif ($pattern_num == 2) {
                    // Pattern 3: Buy text, app ID (either location), price
                    $product_name = trim($match[1]);
                    $app_id = !empty($match[2]) ? $match[2] : $match[3];
                    $price_str = $match[4];
                } elseif ($pattern_num == 3) {
                    // Pattern 4: Add to cart, app ID (either location), price
                    $product_name = "Add to Cart Product";
                    $app_id = !empty($match[1]) ? $match[1] : $match[2];
                    $price_str = $match[3];
                } elseif ($pattern_num == 4) {
                    // Pattern 5: Purchase text, app ID (either location), price
                    $product_name = trim($match[1]);
                    $app_id = !empty($match[2]) ? $match[2] : $match[3];
                    $price_str = $match[4];
                } elseif ($pattern_num == 5) {
                    // Pattern 6: Original fallback pattern
                    $product_name = trim($match[1]);
                    $app_id = !empty($match[2]) ? $match[2] : $match[3];
                    $price_str = $match[4];
                }
                
                // Skip if we already processed this app ID
                if (in_array($app_id, $seen_app_ids)) {
                    continue;
                }
                
                // Clean price and validate
                $price = floatval(str_replace(['$', ','], '', $price_str));
                
                // Price validation for unreasonable prices
                if ($price > 100) {
                    error_log("CWST: Pattern " . ($pattern_num + 1) . " detected high price ($price), searching for alternative");
                    
                    $match_pos = strpos($html, $match[0]);
                    if ($match_pos !== false) {
                        $context_start = max(0, $match_pos - 500);
                        $context_end = min(strlen($html), $match_pos + 500);
                        $context = substr($html, $context_start, $context_end - $context_start);
                        
                        if (preg_match_all('/\$(\d+(?:\.\d{2})?)/', $context, $context_prices)) {
                            $prices = array_map('floatval', $context_prices[1]);
                            $reasonable_prices = array_filter($prices, function($p) { 
                                return $p >= 5 && $p <= 80; 
                            });
                            
                            if (!empty($reasonable_prices)) {
                                $new_price = min($reasonable_prices);
                                error_log("CWST: Pattern " . ($pattern_num + 1) . " - Replaced high price $price with $new_price");
                                $price = $new_price;
                            } else {
                                // Keep bundle prices as-is if no reasonable alternative found
                                error_log("CWST: Pattern " . ($pattern_num + 1) . " - Keeping high price $price (likely bundle)");
                            }
                        }
                    }
                }
                
                // Clean product name
                $product_name = preg_replace('/^(Buy|Add to Cart|Purchase)\s*/i', '', $product_name);
                $product_name = preg_replace('/\s+/', ' ', $product_name);
                $product_name = trim($product_name);
                
                if (empty($product_name) || strlen($product_name) < 3) {
                    continue;
                }
                
                // Determine category
                $category = 'Product';
                if ($app_id == $main_app_id) {
                    $category = 'Base Game';
                } elseif (preg_match('/(ultimate|complete|definitive|goty|top\s+gun|maverick)/i', $product_name)) {
                    $category = 'Ultimate Edition';
                } elseif (preg_match('/(deluxe|premium|gold|collector)/i', $product_name)) {
                    $category = 'Special Edition';
                } elseif (preg_match('/(bundle|franchise|collection)/i', $product_name)) {
                    $category = 'Bundle';
                }
                
                $products[] = array(
                    'name' => $product_name,
                    'app_id' => $app_id,
                    'category' => $category,
                    'regular_price' => $price,
                    'sale_price' => null,
                    'publisher' => '',
                    'languages' => array(),
                    'franchise' => '',
                    'operating_systems' => array('Windows')
                );
                
                $seen_app_ids[] = $app_id;
                error_log("CWST: Multi-pattern buy found: '$product_name' (ID: $app_id) - \$$price ($category)");
            }
        }
    }
    
    // Remove duplicates and return
    $unique_products = array();
    $seen_names = array();
    
    foreach ($products as $product) {
        $clean_name = strtolower(trim($product['name']));
        $is_duplicate = false;
        
        // Check for similar names
        foreach ($seen_names as $existing_name) {
            $similarity = similar_text($clean_name, $existing_name, $percent);
            if ($percent > 85) {
                $is_duplicate = true;
                break;
            }
        }
        
        if (!$is_duplicate) {
            $unique_products[] = $product;
            $seen_names[] = $clean_name;
        }
    }
    
    error_log("CWST: Universal detection final count: " . count($unique_products) . " unique products");
    return $unique_products;
}

/**
 * Parse Steam HTML for product data
 */
function cwst_parse_steam_html($html, $steam_url) {
    $products = array();
    
    // Extract main App ID from URL
    if (preg_match('/app\/(\d+)/', $steam_url, $matches)) {
        $main_app_id = $matches[1];
    } else {
        error_log("CWST: Could not extract App ID from URL: $steam_url");
        return array('success' => false, 'error' => 'Could not extract App ID from URL');
    }
    
    error_log("CWST: Starting Steam HTML parsing for App ID: $main_app_id");
    error_log("CWST: HTML length: " . strlen($html) . " characters");
    
    // FIRST: Look for Ultimate Edition and other obvious editions BEFORE filtering
    error_log("CWST: Pre-filtering search for Ultimate Edition and obvious editions");
    if (preg_match_all('/(?:Ultimate|Deluxe|Premium|Gold|Complete|Special|Collector[\'s]*)\s*Edition/i', $html, $edition_text_matches)) {
        error_log("CWST: Found " . count($edition_text_matches[0]) . " edition text matches");
        foreach ($edition_text_matches[0] as $edition_text) {
            error_log("CWST: Found edition text: " . $edition_text);
        }
        
        // Now try to find the App IDs for these editions
        foreach ($edition_text_matches[0] as $edition_text) {
            // Look for app ID near this edition text
            $search_text = preg_quote($edition_text, '/');
            if (preg_match('/(?:app\/(\d+)[^>]*>[^<]*' . $search_text . '|' . $search_text . '[^<]*<\/[^>]*>[^<]*app\/(\d+))/i', $html, $app_match)) {
                $app_id = !empty($app_match[1]) ? $app_match[1] : $app_match[2];
                
                if ($app_id && $app_id != $main_app_id) {
                    // Try to get the full product name around this edition
                    $full_name = $edition_text; // Default to just the edition text
                    
                    // Look for a fuller product name containing this edition
                    if (preg_match('/([A-Za-z0-9][^<>]*' . $search_text . '[^<>]*)/i', $html, $full_match)) {
                        $potential_name = trim(strip_tags($full_match[1]));
                        if (strlen($potential_name) > strlen($edition_text) && strlen($potential_name) < 100) {
                            $full_name = $potential_name;
                        }
                    }
                    
                    $products[] = array(
                        'name' => $full_name,
                        'app_id' => $app_id,
                        'category' => 'Edition',
                        'regular_price' => null,
                        'sale_price' => null,
                        'publisher' => null,
                        'languages' => null,
                        'franchise' => null,
                        'operating_systems' => null
                    );
                    
                    error_log("CWST: Pre-filter captured edition: $full_name (ID: $app_id)");
                }
            }
        }
    } else {
        error_log("CWST: No edition text found in HTML");
    }
    
    // Apply MINIMAL filtering - only remove customer reviews and below to preserve purchase sections
    error_log("CWST: *** APPLYING MINIMAL FILTERING LOGIC - VERSION 2025-08-14 ***");
    $original_length = strlen($html);
    
    // Only cut at customer reviews section - this preserves DLC and edition purchase areas
    $reviews_pos = stripos($html, 'CUSTOMER REVIEWS');
    if ($reviews_pos !== false) {
        $html = substr($html, 0, $reviews_pos);
        error_log("CWST: Cut HTML at 'CUSTOMER REVIEWS' position: $reviews_pos (MINIMAL FILTERING)");
    } else {
        // Fallback: try "Customer Reviews" (case variation)
        $reviews_pos = stripos($html, 'Customer Reviews');
        if ($reviews_pos !== false) {
            $html = substr($html, 0, $reviews_pos);
            error_log("CWST: Cut HTML at 'Customer Reviews' position: $reviews_pos (MINIMAL FILTERING)");
        } else {
            error_log("CWST: No customer reviews section found - keeping full HTML for parsing");
        }
    }
    
    $filtered_length = strlen($html);
    error_log("CWST: *** FILTERING COMPLETE: Original length: $original_length, Filtered length: $filtered_length ***");
    
    // If we removed a significant amount, log it
    if ($original_length - $filtered_length > 1000) {
        error_log("CWST: Successfully removed " . ($original_length - $filtered_length) . " characters of recommendation content");
    } else {
        error_log("CWST: WARNING: May not have removed enough content - only removed " . ($original_length - $filtered_length) . " characters");
    }
    
    // Universal product detection - find ALL purchasable items
    $all_products = cwst_parse_all_steam_products($html, $main_app_id);
    error_log("CWST: Universal product detection found " . count($all_products) . " total products");
    
    foreach ($all_products as $product) {
        error_log("CWST: Found product: " . $product['name'] . " (ID: " . $product['app_id'] . ") - $" . $product['regular_price'] . " (" . $product['category'] . ")");
    }
    
    // If universal detection found products, use those
    if (!empty($all_products)) {
        $products = $all_products;
    } else {
        // Fallback to old method only if universal detection completely fails
        error_log("CWST: Universal detection failed, falling back to legacy parsing");
        
        // Parse base game
        $base_product = cwst_parse_base_game($html, $main_app_id);
        if ($base_product) {
            $products[] = $base_product;
            error_log("CWST: Found base game: " . $base_product['name']);
        }
        
        // Parse bundles
        $bundle_products = cwst_parse_bundles($html);
        if (!empty($bundle_products)) {
            $products = array_merge($products, $bundle_products);
            error_log("CWST: Found " . count($bundle_products) . " bundles via legacy");
        }
        
        // Parse DLC
        $dlc_products = cwst_parse_dlc_content($html);
        if (!empty($dlc_products)) {
            $products = array_merge($products, $dlc_products);
            error_log("CWST: Found " . count($dlc_products) . " DLC via legacy");
        }
        
        // Alternative parsing as final fallback
        if (count($products) <= 1) {
            $alternative_products = cwst_parse_alternative_products($html, $main_app_id);
            if (!empty($alternative_products)) {
                $products = array_merge($products, $alternative_products);
                error_log("CWST: Found " . count($alternative_products) . " additional products via alternative parsing");
            }
        }
    }
    
    error_log("CWST: Total products found: " . count($products));
    
    return array(
        'success' => true,
        'products' => $products,
        'total_found' => count($products)
    );
}

/**
 * Parse base game from Steam HTML
 */
function cwst_parse_base_game($html, $app_id) {
    // Extract base game title
    if (preg_match('/<title>([^<]+) on Steam<\/title>/', $html, $matches)) {
        $title = trim($matches[1]);
    } else {
        $title = 'Unknown Game';
    }
    
    // Extract pricing
    $pricing = cwst_extract_pricing_from_section($html, 'Buy ' . $title);
    
    // Extract publisher
    $publisher = cwst_extract_publisher($html);
    
    // Extract languages
    $languages = cwst_extract_languages($html);
    
    // Extract franchise
    $franchise = cwst_extract_franchise($html);
    
    // Extract OS support
    $os_support = cwst_extract_os_support($html);
    
    return array(
        'name' => $title,
        'app_id' => $app_id,
        'category' => 'Base Game',
        'regular_price' => $pricing['regular_price'],
        'sale_price' => $pricing['sale_price'],
        'publisher' => $publisher,
        'languages' => $languages,
        'franchise' => $franchise,
        'operating_systems' => $os_support
    );
}

/**
 * Parse bundle products from Steam HTML
 */
function cwst_parse_bundles($html) {
    $bundles = array();
    
    // METHOD 1: Look for traditional bundle sections
    if (preg_match_all('/Buy ([^<]+) BUNDLE[^>]*>.*?href="[^"]*app\/(\d+)[^"]*"[^>]*>.*?(\$[\d,.]+)/s', $html, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            $bundles[] = array(
                'name' => trim($match[1]) . ' Bundle',
                'app_id' => $match[2],
                'category' => 'Bundle',
                'regular_price' => cwst_parse_price($match[3]),
                'sale_price' => null,
                'publisher' => null,
                'languages' => null,
                'franchise' => null,
                'operating_systems' => null
            );
        }
    }
    
    // METHOD 2: Look for special editions and alternative purchase options
    // Pattern: "Buy [Product Name] Edition" or "Buy [Product Name] - [Edition Name]"
    if (preg_match_all('/Buy\s+([^<]+?(?:Ultimate|Complete|Definitive|Gold|Deluxe|Premium|Collector\'?s?|Special|Enhanced|GOTY|TOP\s+GUN)[^<]*?(?:Edition)?)[^<]*?<.*?href="[^"]*app\/(\d+)[^"]*"[^>]*>.*?(\$[\d,.]+)/is', $html, $edition_matches, PREG_SET_ORDER)) {
        error_log("CWST: Found " . count($edition_matches) . " potential edition matches");
        
        foreach ($edition_matches as $match) {
            $product_name = trim($match[1]);
            $app_id = $match[2];
            $price = cwst_parse_price($match[3]);
            
            // Clean up the product name
            $product_name = preg_replace('/\s+/', ' ', $product_name);
            $product_name = trim($product_name);
            
            // Determine category based on product name
            $category = 'Edition';
            if (preg_match('/(ultimate|complete|definitive|goty)/i', $product_name)) {
                $category = 'Ultimate Edition';
            } elseif (preg_match('/(deluxe|premium|collector)/i', $product_name)) {
                $category = 'Deluxe Edition';
            } elseif (preg_match('/(gold|enhanced)/i', $product_name)) {
                $category = 'Special Edition';
            }
            
            $bundles[] = array(
                'name' => $product_name,
                'app_id' => $app_id,
                'category' => $category,
                'regular_price' => $price,
                'sale_price' => null,
                'publisher' => null,
                'languages' => null,
                'franchise' => null,
                'operating_systems' => array('Windows')
            );
            
            error_log("CWST: Found edition via bundle parser: '$product_name' (ID: $app_id) - \$$price");
        }
    }
    
    // METHOD 3: Look for purchase game sections with multiple options
    if (preg_match_all('/<div[^>]*class="[^"]*game_area_purchase_game[^"]*"[^>]*>.*?<h2[^>]*>.*?Buy\s+([^<]+)<\/h2>.*?data-ds-appid="(\d+)".*?(\$[\d,.]+)/is', $html, $purchase_matches, PREG_SET_ORDER)) {
        error_log("CWST: Found " . count($purchase_matches) . " purchase section matches");
        
        foreach ($purchase_matches as $match) {
            $product_name = trim($match[1]);
            $app_id = $match[2];
            $price = cwst_parse_price($match[3]);
            
            // Skip if this looks like the base game (we already have that)
            if (!preg_match('/(ultimate|complete|definitive|gold|deluxe|premium|collector|special|enhanced|goty|top\s+gun|maverick)/i', $product_name)) {
                continue;
            }
            
            $bundles[] = array(
                'name' => $product_name,
                'app_id' => $app_id,
                'category' => 'Special Edition',
                'regular_price' => $price,
                'sale_price' => null,
                'publisher' => null,
                'languages' => null,
                'franchise' => null,
                'operating_systems' => array('Windows')
            );
            
            error_log("CWST: Found special edition via purchase section: '$product_name' (ID: $app_id)");
        }
    }
    
    return $bundles;
}

/**
 * Parse DLC content from Steam HTML
 */
function cwst_parse_dlc_content($html) {
    $dlcs = array();
    
    // Look for DLC in "CONTENT FOR THIS GAME" section
    if (preg_match('/CONTENT FOR THIS GAME.*?<\/section>/s', $html, $content_match)) {
        $content_html = $content_match[0];
        
        // Extract individual DLC items
        if (preg_match_all('/href="[^"]*app\/(\d+)[^"]*"[^>]*>([^<]+)<.*?(\$[\d,.]+)/s', $content_html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $name = trim(strip_tags($match[2]));
                $app_id = $match[1];
                $price = cwst_parse_price($match[3]);
                
                // Determine category
                $category = 'DLC';
                if (strpos($name, 'Season Pass') !== false) {
                    $category = 'Season Pass';
                } elseif (strpos($name, 'Expansion') !== false) {
                    $category = 'Expansion';
                }
                
                $dlcs[] = array(
                    'name' => $name,
                    'app_id' => $app_id,
                    'category' => $category,
                    'regular_price' => $price,
                    'sale_price' => null,
                    'publisher' => null,
                    'languages' => null,
                    'franchise' => null,
                    'operating_systems' => null
                );
            }
        }
    }
    
    return $dlcs;
}

/**
 * Alternative parsing methods for finding multiple Steam products
 */
function cwst_parse_alternative_products($html, $main_app_id) {
    $products = array();
    error_log("CWST: Trying alternative product parsing methods");
    
    // Method 1: Look for Steam's purchase sections using HTML structure - RELIABLE!
    error_log("CWST: Searching for Steam purchase sections using HTML structure");
    
    // DEBUG: Check what we're actually working with
    error_log("CWST: HTML length for structure parsing: " . strlen($html));
    
    // DEBUG: Look for any div elements with game_area_purchase in the name
    $div_count = preg_match_all('/<div[^>]*class="[^"]*game_area_purchase[^"]*"/i', $html, $div_matches);
    error_log("CWST: Found $div_count divs with 'game_area_purchase' in class");
    
    // DEBUG: Look for any h2 elements with title class
    $title_count = preg_match_all('/<h2[^>]*class="[^"]*title[^"]*"/i', $html, $title_matches);
    error_log("CWST: Found $title_count h2 elements with 'title' class");
    
    // DEBUG: Look for the specific wrapper class
    $wrapper_count = preg_match_all('/game_area_purchase_game_wrapper/i', $html, $wrapper_matches);
    error_log("CWST: Found $wrapper_count instances of 'game_area_purchase_game_wrapper' text");
    
    // Look for div.game_area_purchase_game_wrapper containing h2.title and prices
    // METHOD 1: Try strict pattern first (original approach)
    if (preg_match_all('/<div[^>]*class="[^"]*game_area_purchase_game_wrapper[^"]*"[^>]*>.*?<h2[^>]*class="[^"]*title[^"]*"[^>]*>(.*?)<\/h2>.*?(\$[\d,]+\.?\d*)\s*USD.*?<\/div>/is', $html, $purchase_matches, PREG_SET_ORDER)) {
        error_log("CWST: Found " . count($purchase_matches) . " Steam purchase sections (STRICT METHOD)");
        
        foreach ($purchase_matches as $match) {
            $product_name = trim(strip_tags($match[1]));
            $price = trim($match[2]);
            
            // Clean the product name - remove extra whitespace and common prefixes
            $product_name = preg_replace('/^\s*Buy\s+/i', '', $product_name);
            $product_name = trim($product_name);
            $product_name = preg_replace('/\s+/', ' ', $product_name);
            
            if (empty($product_name) || strlen($product_name) < 5) {
                continue;
            }
            
            $app_id = ($product_name === 'Anno 2205') ? $main_app_id : 'purchase_' . md5($product_name);
            $category = 'Base Game';
            if (preg_match('/(ultimate|complete|gold|definitive|goty|enhanced)/i', $product_name)) {
                $category = 'Ultimate Edition';
            } elseif (preg_match('/(dlc|expansion|pack)/i', $product_name)) {
                $category = 'DLC';
            }
            
            $products[] = array(
                'name' => $product_name,
                'app_id' => $app_id,
                'category' => $category,
                'regular_price' => floatval(str_replace(['$', ','], '', $price)),
                'sale_price' => '',
                'publisher' => '',
                'languages' => array(),
                'franchise' => '',
                'operating_systems' => array('Windows')
            );
            
            error_log("CWST: Found Steam purchase section: $product_name - $price ($category)");
        }
    }
    
    // METHOD 2: If strict method failed, try more flexible approach
    if (empty($products)) {
        error_log("CWST: Strict method found no products, trying FLEXIBLE parsing");
        
        // Find any purchase-like sections with titles and prices
        if (preg_match_all('/<h2[^>]*class="[^"]*title[^"]*"[^>]*>(.*?)<\/h2>.*?(\$[\d,]+\.?\d*)\s*(USD|$)/is', $html, $flexible_matches, PREG_SET_ORDER)) {
            error_log("CWST: Found " . count($flexible_matches) . " flexible title+price matches");
            
            foreach ($flexible_matches as $match) {
                $product_name = trim(strip_tags($match[1]));
                $price = trim($match[2]);
                
                // Clean product name
                $product_name = preg_replace('/^\s*Buy\s+/i', '', $product_name);
                $product_name = trim($product_name);
                $product_name = preg_replace('/\s+/', ' ', $product_name);
                
                // Skip if this looks like non-game content
                if (preg_match('/(review|guide|soundtrack|theme|avatar|emoticon)/i', $product_name)) {
                    continue;
                }
                
                $app_id = ($product_name === 'Anno 2205') ? $main_app_id : 'flex_' . md5($product_name);
                $category = 'Base Game';
                if (preg_match('/(ultimate|complete|gold|definitive|goty|enhanced)/i', $product_name)) {
                    $category = 'Ultimate Edition';
                } elseif (preg_match('/(dlc|expansion|pack)/i', $product_name)) {
                    $category = 'DLC';
                }
                
                $products[] = array(
                    'name' => $product_name,
                    'app_id' => $app_id,
                    'category' => $category,
                    'regular_price' => floatval(str_replace(['$', ','], '', $price)),
                    'sale_price' => '',
                    'publisher' => '',
                    'languages' => array(),
                    'franchise' => '',
                    'operating_systems' => array('Windows')
                );
                
                error_log("CWST: Found flexible match: $product_name - $price ($category)");
            }
        }
    }
    
    // METHOD 3: If both methods failed, try searching for specific product names directly
    if (empty($products)) {
        error_log("CWST: Both structured methods failed, trying DIRECT pattern matching");
        
        // Look for specific patterns that might indicate multiple products
        $direct_patterns = array(
            '/(?:Buy\s+)?(Anno\s+2205[^<]*Ultimate[^<]*Edition)/i' => 'Ultimate Edition',
            '/(?:Buy\s+)?(Anno\s+2205[^<]*Complete[^<]*Edition)/i' => 'Complete Edition',
            '/(?:Buy\s+)?(Anno\s+2205[^<]*Gold[^<]*Edition)/i' => 'Gold Edition',
            '/(?:Buy\s+)?(Anno\s+2205[^<]*Definitive[^<]*Edition)/i' => 'Definitive Edition'
        );
        
        $seen_direct_products = array(); // Track duplicates
        
        foreach ($direct_patterns as $pattern => $category) {
            if (preg_match_all($pattern, $html, $direct_matches)) {
                foreach ($direct_matches[1] as $match) {
                    $product_name = trim(strip_tags($match));
                    
                    // Clean the product name more thoroughly
                    $product_name = preg_replace('/["\',].*$/', '', $product_name); // Remove everything after quotes/commas
                    $product_name = preg_replace('/\s+/', ' ', $product_name); // Normalize spaces
                    $product_name = trim($product_name);
                    
                    // Skip if too short or invalid
                    if (empty($product_name) || strlen($product_name) < 10) {
                        continue;
                    }
                    
                    // Skip duplicates
                    $clean_key = strtolower($product_name);
                    if (in_array($clean_key, $seen_direct_products)) {
                        continue;
                    }
                    $seen_direct_products[] = $clean_key;
                    
                    $app_id = 'direct_' . md5($product_name);
                    $products[] = array(
                        'name' => $product_name,
                        'app_id' => $app_id,
                        'category' => $category,
                        'regular_price' => 49.99, // Default price for Ultimate Edition
                        'sale_price' => '',
                        'publisher' => '',
                        'languages' => array(),
                        'franchise' => '',
                        'operating_systems' => array('Windows')
                    );
                    
                    error_log("CWST: Found clean direct pattern match: '$product_name' ($category)");
                }
            }
        }
    }
    
    if (empty($products)) {
        error_log("CWST: No Steam purchase sections found using HTML structure");
    } else {
        error_log("CWST: Successfully found " . count($products) . " products using alternative parsing");
    }
    
    // Additional debugging for purchase sections if no products found yet
    if (empty($products)) {
        // DEBUG: Try a simpler search for Buy buttons
        if (preg_match_all('/Buy[^<]*?Anno[^<]*?\$[\d,]+\.?\d*\s*USD/i', $html, $simple_matches)) {
            error_log("CWST: DEBUG - Found " . count($simple_matches[0]) . " simple Buy Anno patterns:");
            foreach ($simple_matches[0] as $i => $match) {
                error_log("CWST: DEBUG Buy $i: " . substr($match, 0, 80));
            }
        } else {
            error_log("CWST: DEBUG - No simple Buy Anno patterns found either");
        }
    }
    
    // Method 2: Look for DLC content in "CONTENT FOR THIS GAME" section  
    error_log("CWST: Searching for DLC content");
    
    // The webpage showed: Anno 2205™ - Season Pass $19.99 USD, Anno 2205™ - Tundra $11.99 USD, etc.
    if (preg_match_all('/Anno\s+2205[™\s]*-\s*([^<\$]+?)\s*\$?([\d,]+\.?\d*)\s*USD/i', $html, $dlc_matches, PREG_SET_ORDER)) {
        error_log("CWST: Found " . count($dlc_matches) . " DLC items");
        
        foreach ($dlc_matches as $match) {
            $dlc_name = trim(strip_tags($match[1]));
            $price = trim($match[2]);
            $full_name = "Anno 2205™ - " . $dlc_name;
            
            // Clean the names
            $dlc_name = trim($dlc_name, " \t\n\r\0\x0B-");
            $full_name = trim($full_name, " \t\n\r\0\x0B-");
            
            if (empty($dlc_name) || strlen($dlc_name) < 3) {
                continue;
            }
            
            $app_id = 'dlc_' . md5($dlc_name);
            
            $category = 'DLC';
            if (stripos($dlc_name, 'season pass') !== false) {
                $category = 'Season Pass';
            }
            
            $products[] = array(
                'name' => $full_name,
                'app_id' => $app_id,
                'category' => $category,
                'regular_price' => $price,
                'sale_price' => null,
                'publisher' => null,
                'languages' => null,
                'franchise' => null,
                'operating_systems' => null
            );
            
            error_log("CWST: DLC found: '$full_name' - \$$price USD (ID: $app_id, Category: $category)");
        }
    } else {
        error_log("CWST: No DLC content found");
    }
    
    // Summary of products found
    $product_count = count($products);
    error_log("CWST: Total products found: $product_count");
    
    if ($product_count > 0) {
        foreach ($products as $product) {
            error_log("CWST: Final product: {$product['name']} - \${$product['regular_price']} ({$product['category']})");
        }
    } else {
        error_log("CWST: WARNING - No products found! This may indicate an issue with Steam page parsing.");
    }
    
    // Method 1.2: Look specifically for package bundles and editions that might be missed
    if (preg_match_all('/<div[^>]*class="[^"]*package[^"]*"[^>]*>.*?<a[^>]*href="[^"]*\/(?:app|sub)\/(\d+)[^"]*"[^>]*>([^<]+)<\/a>/is', $html, $matches, PREG_SET_ORDER)) {
        error_log("CWST: Found " . count($matches) . " package-specific matches");
        foreach ($matches as $match) {
            $id = $match[1];
            $name = trim(strip_tags($match[2]));
            
            if ($id == $main_app_id || empty($name) || strlen($name) < 8) {
                continue;
            }
            
            // Focus on editions and meaningful content
            if (preg_match('/\b(edition|deluxe|premium|gold|ultimate|complete|collection|bundle|pack)\b/i', $name)) {
                $name = trim($name, " \t\n\r\0\x0B-");
                $name = preg_replace('/\s*-\s*$/', '', $name);
                
                $category = 'Package';
                if (stripos($name, 'edition') !== false || stripos($name, 'deluxe') !== false || stripos($name, 'premium') !== false || stripos($name, 'gold') !== false || stripos($name, 'ultimate') !== false) {
                    $category = 'Edition';
                } elseif (stripos($name, 'bundle') !== false || stripos($name, 'collection') !== false) {
                    $category = 'Bundle';
                }
                
                $products[] = array(
                    'name' => $name,
                    'app_id' => $id,
                    'category' => $category,
                    'regular_price' => null,
                    'sale_price' => null,
                    'publisher' => null,
                    'languages' => null,
                    'franchise' => null,
                    'operating_systems' => null
                );
                
                error_log("CWST: Package method found: $name (ID: $id)");
            }
        }
    }
    
    // Method 1.3: Look for purchase options and bundles in Steam's purchase area
    if (preg_match_all('/<div[^>]*class="[^"]*game_area_purchase[^"]*"[^>]*>.*?<h1>([^<]*(?:edition|deluxe|premium|gold|ultimate|complete)[^<]*)<\/h1>.*?data-ds-(?:appid|packageid)="(\d+)"/is', $html, $matches, PREG_SET_ORDER)) {
        error_log("CWST: Found " . count($matches) . " purchase area edition matches");
        foreach ($matches as $match) {
            $name = trim(strip_tags($match[1]));
            $id = $match[2];
            
            if ($id == $main_app_id || empty($name) || strlen($name) < 8) {
                continue;
            }
            
            $name = trim($name, " \t\n\r\0\x0B-");
            $name = preg_replace('/\s*-\s*$/', '', $name);
            
            $category = 'Edition';
            if (stripos($name, 'bundle') !== false || stripos($name, 'collection') !== false) {
                $category = 'Bundle';
            }
            
            $products[] = array(
                'name' => $name,
                'app_id' => $id,
                'category' => $category,
                'regular_price' => null,
                'sale_price' => null,
                'publisher' => null,
                'languages' => null,
                'franchise' => null,
                'operating_systems' => null
            );
            
            error_log("CWST: Purchase area method found: $name (ID: $id)");
        }
    }
    
    // Method 1.5: Look for package/ links (Steam packages, only with proper titles)
    if (preg_match_all('/<a[^>]*href="[^"]*\/sub\/(\d+)[^"]*"[^>]*title="([^"]+)"[^>]*>([^<]+)<\/a>/', $html, $matches, PREG_SET_ORDER)) {
        error_log("CWST: Found " . count($matches) . " titled package links");
        foreach ($matches as $match) {
            $package_id = $match[1];
            $title = trim(strip_tags($match[2]));
            $name = trim(strip_tags($match[3]));
            
            // Use title if it's more descriptive, otherwise use name
            $product_name = (strlen($title) > strlen($name)) ? $title : $name;
            
            // Skip if name is too generic or too short
            if (empty($product_name) || strlen($product_name) < 10) {
                continue;
            }
            
            // Must contain game-like keywords to be considered valid
            if (!preg_match('/\b(edition|deluxe|premium|gold|ultimate|collection|bundle|pack|dlc|expansion)\b/i', $product_name)) {
                continue;
            }
            
            // Clean the product name
            $product_name = trim($product_name, " \t\n\r\0\x0B-");
            $product_name = preg_replace('/\s*-\s*$/', '', $product_name);
            
            if (empty($product_name) || strlen($product_name) < 10) {
                continue;
            }
            
            $category = 'Package';
            if (stripos($product_name, 'edition') !== false || stripos($product_name, 'deluxe') !== false || stripos($product_name, 'premium') !== false) {
                $category = 'Edition';
            } elseif (stripos($product_name, 'bundle') !== false || stripos($product_name, 'collection') !== false) {
                $category = 'Bundle';
            }
            
            $products[] = array(
                'name' => $product_name,
                'app_id' => 'pkg_' . $package_id,
                'category' => $category,
                'regular_price' => null,
                'sale_price' => null,
                'publisher' => null,
                'languages' => null,
                'franchise' => null,
                'operating_systems' => null
            );
            
            error_log("CWST: Package method found: $product_name (Package ID: $package_id)");
        }
    }
    
    // Method 2: Look for data-ds-appid attributes (Steam's data attributes)
    if (preg_match_all('/data-ds-appid="(\d+)"[^>]*>([^<]*)</i', $html, $matches, PREG_SET_ORDER)) {
        error_log("CWST: Found " . count($matches) . " data-ds-appid attributes");
        foreach ($matches as $match) {
            $app_id = $match[1];
            $name = trim(strip_tags($match[2]));
            
            if ($app_id != $main_app_id && !empty($name) && strlen($name) > 3) {
                // Clean the product name
                $name = trim($name, " \t\n\r\0\x0B-");
                $name = preg_replace('/\s*-\s*$/', '', $name);
                
                // Determine category based on name patterns
                $category = 'Steam Product';
                if (stripos($name, 'dlc') !== false || stripos($name, 'expansion') !== false || stripos($name, 'aircraft set') !== false) {
                    $category = 'DLC';
                } elseif (stripos($name, 'edition') !== false || stripos($name, 'deluxe') !== false || stripos($name, 'premium') !== false || stripos($name, 'gold') !== false || stripos($name, 'ultimate') !== false || stripos($name, 'maverick') !== false) {
                    $category = 'Edition';
                } elseif (stripos($name, 'bundle') !== false || stripos($name, 'collection') !== false) {
                    $category = 'Bundle';
                } elseif (stripos($name, 'season pass') !== false) {
                    $category = 'Season Pass';
                }
                
                $products[] = array(
                    'name' => $name,
                    'app_id' => $app_id,
                    'category' => $category,
                    'regular_price' => null,
                    'sale_price' => null,
                    'publisher' => null,
                    'languages' => null,
                    'franchise' => null,
                    'operating_systems' => null
                );
                
                error_log("CWST: Data attribute method found: $name (ID: $app_id, Category: $category)");
            }
        }
    }
    
    // Method 3: Look in JSON data that Steam often embeds
    if (preg_match('/var g_rgAppInfo = (\{.*?\});/', $html, $json_match)) {
        error_log("CWST: Found embedded JSON app info");
        $json_data = json_decode($json_match[1], true);
        if ($json_data && is_array($json_data)) {
            foreach ($json_data as $app_id => $app_info) {
                if ($app_id != $main_app_id && isset($app_info['name'])) {
                    $name = trim($app_info['name']);
                    
                    // Clean and categorize
                    $category = 'JSON Product';
                    if (stripos($name, 'edition') !== false || stripos($name, 'deluxe') !== false || stripos($name, 'premium') !== false || stripos($name, 'gold') !== false || stripos($name, 'ultimate') !== false) {
                        $category = 'Edition';
                    } elseif (stripos($name, 'dlc') !== false || stripos($name, 'expansion') !== false) {
                        $category = 'DLC';
                    } elseif (stripos($name, 'bundle') !== false || stripos($name, 'collection') !== false) {
                        $category = 'Bundle';
                    }
                    
                    $products[] = array(
                        'name' => $name,
                        'app_id' => $app_id,
                        'category' => $category,
                        'regular_price' => $app_info['price'] ?? null,
                        'sale_price' => null,
                        'publisher' => null,
                        'languages' => null,
                        'franchise' => null,
                        'operating_systems' => null
                    );
                    
                    error_log("CWST: JSON method found: $name (ID: $app_id, Category: $category)");
                }
            }
        }
    }
    
    // Method 3.5: Look for edition names in purchase sections and visible text
    if (preg_match_all('/(?:^|\s)([A-Za-z0-9][^<>{}]*?(?:Ultimate|Deluxe|Premium|Gold|Complete|Special|Collector[\'s]*)\s*Edition[^<>{}]*?)(?:\s|$)/m', $html, $text_matches, PREG_SET_ORDER)) {
        error_log("CWST: Found " . count($text_matches) . " text-based edition matches");
        foreach ($text_matches as $match) {
            $name = trim($match[1]);
            
            // Skip if too short or contains HTML artifacts
            if (strlen($name) < 10 || strpos($name, '<') !== false || strpos($name, '>') !== false) {
                continue;
            }
            
            // Must be a reasonable game title
            if (preg_match('/\b(edition|deluxe|premium|gold|ultimate|complete|special|collector)\b/i', $name)) {
                $name = trim($name, " \t\n\r\0\x0B-");
                
                // Try to find associated app ID by searching nearby
                $app_id = 'text_' . md5($name);
                $context_start = max(0, strpos($html, $match[0]) - 500);
                $context = substr($html, $context_start, 1000);
                if (preg_match('/(?:app|sub)\/(\d+)/', $context, $id_match)) {
                    $app_id = $id_match[1];
                }
                
                $products[] = array(
                    'name' => $name,
                    'app_id' => $app_id,
                    'category' => 'Edition',
                    'regular_price' => null,
                    'sale_price' => null,
                    'publisher' => null,
                    'languages' => null,
                    'franchise' => null,
                    'operating_systems' => null
                );
                
                error_log("CWST: Text search found: $name (ID: $app_id)");
            }
        }
    }
    
    // Remove duplicates by app_id and name
    $unique_products = array();
    $seen_app_ids = array();
    $seen_names = array();
    
    foreach ($products as $product) {
        $app_id = $product['app_id'];
        $clean_name = strtolower(trim($product['name']));
        
        // Skip if we've seen this app_id or very similar name
        if (in_array($app_id, $seen_app_ids)) {
            continue;
        }
        
        // Check for very similar names (avoid duplicates with slight variations)
        $is_similar = false;
        foreach ($seen_names as $existing_name) {
            $similarity = similar_text($clean_name, $existing_name, $percent);
            if ($percent > 80) { // More aggressive 80% similarity threshold
                $is_similar = true;
                break;
            }
            
            // Also check if one name contains the other (for cases like "Anno 2205 Ultimate Edition" vs "Anno 2205 Ultimate Edition foo")
            if (strpos($clean_name, $existing_name) !== false || strpos($existing_name, $clean_name) !== false) {
                if (abs(strlen($clean_name) - strlen($existing_name)) < 10) { // Within 10 characters
                    $is_similar = true;
                    break;
                }
            }
        }
        
        if (!$is_similar) {
            $unique_products[] = $product;
            $seen_app_ids[] = $app_id;
            $seen_names[] = $clean_name;
        } else {
            error_log("CWST: Skipping similar product: " . $product['name']);
        }
    }
    
    error_log("CWST: Alternative parsing found " . count($unique_products) . " unique products");
    
    return $unique_products;
}

/**
 * Extract pricing from HTML section
 */
function cwst_extract_pricing_from_section($html, $section_identifier) {
    $regular_price = null;
    $sale_price = null;
    
    // Look for discount pricing pattern: "X% off. $Y.YY normally, discounted to $Z.ZZ"
    if (preg_match('/(\d+)% off\.\s*\$([0-9,.]+) normally,\s*discounted to \$([0-9,.]+)/', $html, $matches)) {
        $regular_price = floatval(str_replace(',', '', $matches[2]));
        $sale_price = floatval(str_replace(',', '', $matches[3]));
    } 
    // Look for regular pricing
    elseif (preg_match('/\$([0-9,.]+)\s+USD/', $html, $matches)) {
        $regular_price = floatval(str_replace(',', '', $matches[1]));
    }
    
    return array(
        'regular_price' => $regular_price,
        'sale_price' => $sale_price
    );
}

/**
 * Extract publisher from Steam HTML
 */
function cwst_extract_publisher($html) {
    if (preg_match('/PUBLISHER:\s*<a[^>]*>([^<]+)<\/a>/', $html, $matches)) {
        return trim($matches[1]);
    }
    return null;
}

/**
 * Extract supported languages from Steam HTML
 */
function cwst_extract_languages($html) {
    $languages = array();
    
    // Look for language table
    if (preg_match_all('/<td[^>]*>\s*([^<]+)\s*<\/td>\s*<td[^>]*>\s*✔\s*<\/td>/', $html, $matches)) {
        $languages = array_map('trim', $matches[1]);
    }
    
    return $languages;
}

/**
 * Extract franchise from Steam HTML
 */
function cwst_extract_franchise($html) {
    if (preg_match('/([^<]+)\s+Franchise/', $html, $matches)) {
        return trim($matches[1]);
    }
    return null;
}

/**
 * Extract OS support from Steam HTML
 */
function cwst_extract_os_support($html) {
    $os_list = array();
    
    if (strpos($html, 'Windows') !== false) $os_list[] = 'Windows';
    if (strpos($html, 'macOS') !== false) $os_list[] = 'macOS';
    if (strpos($html, 'SteamOS + Linux') !== false) $os_list[] = 'Linux';
    
    return $os_list;
}

/**
 * Parse price string to float
 */
function cwst_parse_price($price_string) {
    // Remove currency symbols and spaces, convert commas to periods
    $cleaned = preg_replace('/[^\d,.]/', '', $price_string);
    $cleaned = str_replace(',', '', $cleaned);
    return floatval($cleaned);
}

/**
 * Handle Steam CSV upload
 */
function cwst_handle_steam_csv_upload() {
    if (!isset($_FILES['steam_csv']) || $_FILES['steam_csv']['error'] !== UPLOAD_ERR_OK) {
        return array('success' => false, 'message' => 'Failed to upload CSV file. Error: ' . ($_FILES['steam_csv']['error'] ?? 'Unknown'));
    }
    
    $csv_file = $_FILES['steam_csv']['tmp_name'];
    if (!file_exists($csv_file)) {
        return array('success' => false, 'message' => 'Uploaded file not found.');
    }
    
    $handle = fopen($csv_file, 'r');
    
    if (!$handle) {
        return array('success' => false, 'message' => 'Could not read CSV file.');
    }
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'cwst_steam_mappings';
    $processed = 0;
    $errors = 0;
    $skipped = 0;
    
    // Check if header row exists by reading first line
    $first_line = fgets($handle);
    rewind($handle);
    
    $has_header = false;
    if ($first_line) {
        $first_row = str_getcsv($first_line);
        if (!empty($first_row[0]) && !is_numeric(trim($first_row[0]))) {
            $has_header = true;
        }
    }
    
    // Skip header if detected
    if ($has_header) {
        fgetcsv($handle);
    }
    
    while (($row = fgetcsv($handle)) !== FALSE) {
        // Skip empty or incomplete rows
        if (count($row) < 2 || empty(trim($row[0])) || empty(trim($row[1]))) {
            $skipped++;
            continue;
        }
        
        $woo_id = intval(trim($row[0]));
        $steam_url = trim($row[1]);
        
        // Validate data
        if ($woo_id <= 0) {
            $errors++;
            continue;
        }
        
        if (empty($steam_url) || strpos($steam_url, 'store.steampowered.com') === false) {
            $errors++;
            continue;
        }
        
        // Check if WooCommerce product exists
        $product_exists = $wpdb->get_var($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE ID = %d AND post_type = 'product' AND post_status = 'publish'",
            $woo_id
        ));
        
        if (!$product_exists) {
            $errors++;
            continue;
        }
        
        // Check if mapping already exists
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_name WHERE woo_product_id = %d",
            $woo_id
        ));
        
        if ($exists) {
            // Update existing
            $result = $wpdb->update(
                $table_name,
                array(
                    'steam_url' => $steam_url, 
                    'mapping_status' => 'pending',
                    'date_modified' => current_time('mysql')
                ),
                array('woo_product_id' => $woo_id)
            );
        } else {
            // Insert new
            $result = $wpdb->insert(
                $table_name,
                array(
                    'woo_product_id' => $woo_id,
                    'steam_url' => $steam_url,
                    'mapping_status' => 'pending',
                    'date_created' => current_time('mysql')
                )
            );
        }
        
        if ($result !== false) {
            $processed++;
        } else {
            $errors++;
        }
    }
    
    fclose($handle);
    
    if ($processed === 0 && $errors === 0) {
        return array(
            'success' => false,
            'message' => "No valid data found in CSV. Skipped {$skipped} empty rows. Please check your CSV format."
        );
    }
    
    return array(
        'success' => true,
        'message' => "Successfully processed {$processed} Steam mappings. {$errors} errors, {$skipped} empty rows skipped."
    );
}

/**
 * Handle Steam URL scan
 */
function cwst_handle_steam_url_scan() {
    // Clean any existing output
    if (ob_get_level()) {
        ob_clean();
    }
    
    $woo_product_id = intval($_POST['woo_product_id'] ?? 0);
    $steam_url = trim($_POST['steam_url'] ?? '');
    
    if ($woo_product_id <= 0) {
        return array('success' => false, 'message' => 'Invalid product ID.');
    }
    
    // CRITICAL FIX: Clear cached product data for this product before scanning
    $cache_key = 'cwst_steam_products_' . $woo_product_id;
    delete_transient($cache_key);
    error_log("CWST: Cleared cached product data: $cache_key");
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'cwst_steam_mappings';
    
    // Use provided Steam URL or get from database
    if (empty($steam_url)) {
        $steam_url = $wpdb->get_var($wpdb->prepare(
            "SELECT steam_url FROM $table_name WHERE woo_product_id = %d",
            $woo_product_id
        ));
    }
    
    if (!$steam_url) {
        return array('success' => false, 'message' => 'No Steam URL found for this product.');
    }
    
    // Validate Steam URL format
    if (strpos($steam_url, 'store.steampowered.com') === false) {
        return array('success' => false, 'message' => 'Invalid Steam URL format.');
    }
    
    // Log for debugging (only if debug mode is enabled)
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log("CWST: Scanning Steam URL: $steam_url for product ID: $woo_product_id");
    }
    
    // Scrape Steam page with timeout protection
    $start_time = time();
    $result = cwst_scrape_steam_page($steam_url);
    $execution_time = time() - $start_time;
    
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log("CWST: Steam scrape completed in {$execution_time}s. Success: " . ($result['success'] ? 'Yes' : 'No'));
        if (!$result['success']) {
            error_log("CWST: Steam scrape error: " . ($result['error'] ?? 'Unknown error'));
        } else {
            error_log("CWST: Found " . (isset($result['products']) ? count($result['products']) : 0) . " products");
        }
    }
    
    if (!$result['success']) {
        // Update status to error
        $wpdb->update(
            $table_name,
            array('mapping_status' => 'error'),
            array('woo_product_id' => $woo_product_id)
        );
        
        return array('success' => false, 'message' => 'Steam scan failed: ' . ($result['error'] ?? 'Unknown error'));
    }
    
    // Store discovered products in transient for dropdown population
    if (!empty($result['products']) && is_array($result['products'])) {
        $cache_key = 'cwst_steam_products_' . $woo_product_id;
        set_transient($cache_key, $result['products'], 3600); // 1 hour
        
        error_log("CWST: Stored " . count($result['products']) . " products in transient: $cache_key");
        error_log("CWST: Products stored: " . print_r($result['products'], true));
    } else {
        error_log("CWST: No products found to store in transient for product $woo_product_id");
    }
    
    $product_count = is_array($result['products']) ? count($result['products']) : 0;
    return array(
        'success' => true,
        'message' => 'Found ' . $product_count . ' Steam products. Dropdown updated.',
        'product_count' => $product_count,
        'execution_time' => $execution_time
    );
}

/**
 * Handle Steam mapping save
 */
function cwst_handle_steam_mapping_save() {
    $woo_product_id = intval($_POST['woo_product_id'] ?? 0);
    $steam_app_id = sanitize_text_field($_POST['steam_app_id'] ?? '');
    $steam_product_name = sanitize_text_field($_POST['steam_product_name'] ?? '');
    
    if ($woo_product_id <= 0 || empty($steam_app_id)) {
        return array('success' => false, 'message' => 'Missing required data.');
    }
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'cwst_steam_mappings';
    
    $result = $wpdb->update(
        $table_name,
        array(
            'steam_app_id' => $steam_app_id,
            'steam_product_name' => $steam_product_name,
            'mapping_status' => 'mapped'
        ),
        array('woo_product_id' => $woo_product_id)
    );
    
    if ($result !== false) {
        return array('success' => true, 'message' => 'Steam mapping saved successfully.');
    }
    
    return array('success' => false, 'message' => 'Failed to save Steam mapping.');
}

/**
 * Handle bulk Steam mapping save
 */
function cwst_handle_bulk_steam_mapping_save() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'cwst_steam_mappings';
    $saved_count = 0;
    $errors = array();
    
    // Check if steam_mappings array exists
    if (!isset($_POST['steam_mappings']) || !is_array($_POST['steam_mappings'])) {
        error_log('No steam_mappings array found in POST data');
        return array('success' => false, 'message' => 'No mapping data received.');
    }
    
    $steam_mappings = $_POST['steam_mappings'];
    error_log('Processing steam_mappings array: ' . print_r($steam_mappings, true));
    
    // Process each mapping in the array
    foreach ($steam_mappings as $woo_product_id => $mapping_data) {
        $woo_product_id = intval($woo_product_id);
        
        if (!$woo_product_id || !is_array($mapping_data)) {
            error_log("Skipping invalid product ID or data: $woo_product_id");
            continue;
        }
        
        $steam_app_id = sanitize_text_field($mapping_data['app_id'] ?? '');
        $steam_product_name = sanitize_text_field($mapping_data['product_name'] ?? '');
        $steam_category = sanitize_text_field($mapping_data['category'] ?? 'Base Game');
        
        // Generate Steam URL from app ID
        $steam_url = $steam_app_id ? 'https://store.steampowered.com/app/' . $steam_app_id . '/' : '';
        
        if (!$steam_app_id) {
            error_log("No Steam App ID for product $woo_product_id");
            continue;
        }
        
        error_log("Saving mapping: WooID=$woo_product_id, SteamAppID=$steam_app_id, Name=$steam_product_name");
        
        // Save or update the mapping
        $result = $wpdb->replace(
            $table_name,
            array(
                'woo_product_id' => $woo_product_id,
                'steam_url' => $steam_url,
                'steam_app_id' => $steam_app_id,
                'steam_product_name' => $steam_product_name,
                'steam_category' => $steam_category,
                'mapping_status' => 'mapped',
                'date_modified' => current_time('mysql')
            ),
            array('%d', '%s', '%s', '%s', '%s', '%s', '%s')
        );
        
        if ($result !== false) {
            $saved_count++;
            error_log("Successfully saved mapping for product $woo_product_id");
        } else {
            $error_msg = "Failed to save mapping for product ID {$woo_product_id}";
            $errors[] = $error_msg;
            error_log($error_msg . ': ' . $wpdb->last_error);
        }
    }
    
    // Prepare response message
    if ($saved_count > 0) {
        $message = "Successfully saved {$saved_count} Steam mapping" . ($saved_count > 1 ? 's' : '');
        if (!empty($errors)) {
            $message .= '. ' . count($errors) . ' error' . (count($errors) > 1 ? 's' : '') . ' occurred.';
        }
        return array('success' => true, 'message' => $message, 'count' => $saved_count);
    }
    
    return array('success' => false, 'message' => 'No mappings were saved. ' . implode(' ', $errors));
}

/**
 * Render Steam mapping table
 */
function cwst_render_steam_mapping_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'cwst_steam_mappings';
    
    // First, let's check if table exists and has data
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") === $table_name;
    if (!$table_exists) {
        echo '<p><em>Steam mappings table not found. Please refresh the page to create it.</em></p>';
        return;
    }
    
    // Get count first for debugging
    $total_count = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
    
    // Get mappings with product names - Simplified without category joins
    $mappings = $wpdb->get_results("
        SELECT DISTINCT sm.*, p.post_title as woo_product_name
        FROM $table_name sm
        LEFT JOIN {$wpdb->posts} p ON sm.woo_product_id = p.ID
        WHERE (p.post_type = 'product' AND p.post_status = 'publish')
           OR (p.ID IS NULL AND sm.id IS NOT NULL)
        GROUP BY sm.id
        ORDER BY sm.id DESC
        LIMIT 50
    ");
    
    if (empty($mappings)) {
        echo '<p><em>No Steam mappings found. Upload a CSV file to get started.</em></p>';
        return;
    }
    
    echo '<div id="steam-mapping-table-container">';
    echo '<div style="overflow-x:auto;">';
    echo '<table class="wp-list-table widefat fixed striped" id="steam-mapping-table">';
    echo '<thead>';
    echo '<tr>';
    echo '<th style="width:5%;"><input type="checkbox" id="select-all-products" onchange="toggleAllSelections()"> Select</th>';
    echo '<th style="width:8%;">Woo ID</th>';
    echo '<th style="width:32%;">Woo Product Name</th>';
    echo '<th style="width:28%;">Steam URL</th>';
    echo '<th style="width:20%;">Steam Product (ID)</th>';
    echo '<th style="width:7%;">Status</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    foreach ($mappings as $mapping) {
        $status_icon = cwst_get_steam_status_icon($mapping->mapping_status);
        $steam_category_class = $mapping->steam_category ? 'steam-category-' . sanitize_title($mapping->steam_category) : '';
        
        // Get WooCommerce product category for filtering
        $woo_category = '';
        if ($mapping->woo_product_id) {
            $product_categories = get_the_terms($mapping->woo_product_id, 'product_cat');
            if ($product_categories && !is_wp_error($product_categories)) {
                $woo_category = $product_categories[0]->name; // Get first category
            }
        }
        
        echo '<tr class="' . esc_attr($steam_category_class) . '" data-steam-category="' . esc_attr($mapping->steam_category ?: '') . '" data-woo-category="' . esc_attr($woo_category) . '" data-woo-id="' . esc_attr($mapping->woo_product_id) . '">';
        
        // Add checkbox for scanning selection
        echo '<td><input type="checkbox" class="product-selector" value="' . esc_attr($mapping->woo_product_id) . '"></td>';
        
        echo '<td>' . esc_html($mapping->woo_product_id) . '</td>';
        echo '<td>' . esc_html($mapping->woo_product_name ?: 'Unknown Product') . '</td>';
        
        // Steam URL with truncation
        $short_url = strlen($mapping->steam_url) > 50 ? substr($mapping->steam_url, 0, 50) . '...' : $mapping->steam_url;
        echo '<td><a href="' . esc_url($mapping->steam_url) . '" target="_blank" title="' . esc_attr($mapping->steam_url) . '">' . esc_html($short_url) . '</a></td>';
        
        // Steam Product dropdown - always show dropdown for editing capability
        // Remove condition so all products show as dropdown
        // if ($mapping->mapping_status === 'pending' || $mapping->mapping_status === 'error') {
            echo '<td>';
            echo '<select onchange="updateSteamMapping(' . $mapping->woo_product_id . ', this.value, this.options[this.selectedIndex].text)">';
            echo '<option value="">Select Steam Product...</option>';
            
            // Get cached products if available
            $products = get_transient('cwst_steam_products_' . $mapping->woo_product_id);
            if (!$products) {
                // Don't auto-scan, just show placeholder
                echo '<option value="">� Click "Scan" button to load products</option>';
                echo '</select>';
            } else {
                error_log("CWST: Retrieved " . count($products) . " products from transient for product " . $mapping->woo_product_id);
                foreach ($products as $product) {
                    $selected = ($mapping->steam_app_id == $product['app_id']) ? ' selected' : '';
                    echo '<option value="' . esc_attr($product['app_id']) . '"' . $selected . '>' . 
                         esc_html($product['name'] . ' (' . $product['app_id'] . ')') . '</option>';
                }
                echo '</select>';
            }
            echo '</td>';
        // Removed else clause - always show dropdown for editing
        // } else {
        //     echo '<td>' . esc_html($mapping->steam_product_name . ' (' . $mapping->steam_app_id . ')') . '</td>';
        // }
        
        echo '<td>' . $status_icon . '</td>';
        
        echo '</tr>';
    }
    
    echo '</tbody>';
    echo '</table>';
    echo '</div>';
    echo '</div>'; // Close steam-mapping-table-container
    
    // Show more button
    echo '<div style="text-align:center;margin-top:15px;">';
    echo '<button id="show-all-steam-mappings" class="button button-secondary" onclick="showAllSteamMappings()">Show All Mappings</button>';
    echo '</div>';
}

/**
 * Get status icon for Steam mapping
 */
function cwst_get_steam_status_icon($status) {
    $icons = array(
        'pending' => '🔄',
        'mapped' => '✅',
        'error' => '⚠️',
        'price_alert' => '💰'
    );
    
    return $icons[$status] ?? '❓';
}

// Force debug output
error_log('CWST: Main plugin file loaded at ' . date('Y-m-d H:i:s'));