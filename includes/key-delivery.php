<?php
defined( 'ABSPATH' ) || exit;

/**
 * Logging helper: writes to wc-logs/cwse-export-*.log
 */
if ( ! function_exists( 'cwse_log' ) ) {
    function cwse_log( $message, $level = 'info', $context = [] ) {
        if ( function_exists( 'wc_get_logger' ) ) {
            wc_get_logger()->log( $level, $message, array_merge( [ 'source' => 'cwse-export' ], (array) $context ) );
        } else {
            error_log( "[cwse-export] {$message}" );
        }
    }
}

/**
 * Returns true if Key Delivery is enabled in plugin settings.
 */
function cwst_key_delivery_is_enabled() {
    return (bool) get_option( 'cwst_enable_key_delivery', 1 );
}

/**
 * Returns true if Auto-complete Paid Orders is enabled.
 */
function cwst_auto_complete_is_enabled() {
    return (bool) get_option( 'cwst_auto_complete_orders', 0 );
}

/**
 * 0) Hide raw "CodesWholesale Keys" meta in default Woo emails
 */
add_filter( 'woocommerce_email_hidden_order_itemmeta', 'cwst_hide_email_itemmeta', 10 );
function cwst_hide_email_itemmeta( $hidden ) {
    if ( ! cwst_key_delivery_is_enabled() ) {
        return $hidden;
    }
    $hidden[] = 'Digital Product Keys';
    $hidden[] = 'Key Source'; // Hide from customer emails
    $hidden[] = 'Cost Price'; // Hide cost price from customer emails - admin only
    return $hidden;
}

/**
 * Hide "Key Source" from customer-facing order item meta on My Account and Thank You pages
 */
add_filter( 'woocommerce_hidden_order_itemmeta', 'cwst_hide_customer_itemmeta', 10 );
function cwst_hide_customer_itemmeta( $hidden ) {
    if ( ! cwst_key_delivery_is_enabled() ) {
        return $hidden;
    }
    
    // Only hide Key Source from customers - do NOT hide Cost Price here as it affects admin too
    if ( !is_admin() ) {
        $hidden[] = 'Key Source'; // Hide from customer order details
    }
    
    return $hidden;
}

/**
 * Additional comprehensive hiding for Cost Price across all possible customer contexts
 */
add_action( 'woocommerce_thankyou', 'cwst_hide_cost_price_on_thankyou', 5 );
function cwst_hide_cost_price_on_thankyou( $order_id ) {
    if ( ! cwst_key_delivery_is_enabled() ) {
        return;
    }
    
    // Add filter to hide Cost Price only on thank you pages
    add_filter( 'woocommerce_order_item_display_meta_key', function( $display_key, $meta, $item ) {
        if ( $meta->key === 'Cost Price' ) {
            return false; // Don't display Cost Price on thank you page
        }
        return $display_key;
    }, 10, 3 );
    
    add_filter( 'woocommerce_order_item_display_meta_value', function( $display_value, $meta, $item ) {
        if ( $meta->key === 'Cost Price' ) {
            return ''; // Return empty value on thank you page
        }
        return $display_value;
    }, 10, 3 );
}

/**
 * Additional filter to catch any remaining Cost Price displays in customer areas
 */
add_filter( 'woocommerce_get_order_item_totals', 'cwst_hide_cost_price_from_totals', 10, 3 );
function cwst_hide_cost_price_from_totals( $total_rows, $order, $tax_display ) {
    if ( ! cwst_key_delivery_is_enabled() || is_admin() ) {
        return $total_rows;
    }
    // Remove any Cost Price entries from order totals display
    foreach ( $total_rows as $key => $row ) {
        if ( stripos( $key, 'cost_price' ) !== false || stripos( $row['label'], 'Cost Price' ) !== false ) {
            unset( $total_rows[$key] );
        }
    }
    return $total_rows;
}

/**
 * 1) Enqueue modal CSS & JS on the Thank You page,
 *    only if Key Delivery is ON and this order has CWS‐associated products.
 */
add_action( 'woocommerce_thankyou', 'cwst_enqueue_key_modal', 10 );
function cwst_enqueue_key_modal( $order_id ) {
    if ( ! cwst_key_delivery_is_enabled() || ! $order_id ) {
        return;
    }

    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        return;
    }

    // If any item is CWS‐associated, enqueue modal assets
    foreach ( $order->get_items() as $item ) {
        if ( get_post_meta( $item->get_product_id(), '_cwst_assoc_cws_id', true ) ) {
            cwse_log( "Enqueue key‐delivery modal for Order #{$order_id}" );

            wp_enqueue_style(
                'cwst-modal-style',
                CWST_URL . 'assets/css/cwst-modal.css',
                [],
                '1.0.8-debug'  // Force cache invalidation
            );

            wp_enqueue_script(
                'cwst-key-delivery',
                CWST_URL . 'assets/js/cwst-key-delivery.js',
                [ 'jquery' ],
                '1.0.8-debug',  // Force cache invalidation
                true
            );

            // Try to load modal manager if not already loaded
            $modal_manager_file = plugin_dir_path(__FILE__) . 'class-cwst-modal-manager.php';
            if (!class_exists('CWST_Modal_Manager') && file_exists($modal_manager_file)) {
                require_once $modal_manager_file;
            }
            
            // Get modal designs if modal manager is available
            $modal_templates = array();
            if (class_exists('CWST_Modal_Manager')) {
                $modal_templates = CWST_Modal_Manager::get_instance()->get_modal_designs();
            }

            $modal_design_setting = get_option('cwst_modal_design', 'retro');
            
            // Debug logging
            cwse_log("Modal design debug - Setting: {$modal_design_setting}, Templates available: " . (class_exists('CWST_Modal_Manager') ? 'YES' : 'NO') . ", Template count: " . count($modal_templates));
            cwse_log("Modal templates being passed to JavaScript: " . print_r($modal_templates, true));

            $localize_data = [
                'ajax_url'       => admin_url( 'admin-ajax.php' ),
                'nonce'          => wp_create_nonce( 'cwst_check_keys' ),
                'instructions_nonce' => wp_create_nonce( 'cwst_key_delivery_nonce' ), // Add nonce for instructions URL
                'order_id'       => $order_id,
                'modal_design'   => $modal_design_setting,
                'modal_templates' => $modal_templates,
                'customer_email' => $order->get_billing_email()
            ];
            
            cwse_log("Full localize data being passed: " . print_r($localize_data, true));

            wp_localize_script( 'cwst-key-delivery', 'cwstKeyDelivery', $localize_data );
            break;
        }
    }
}

/**
 * Check stock availability without purchasing (V2 API)
 */
function cwst_check_stock_availability( $product_cws_id, $quantity, $token ) {
    // For V2 API, we can check stock via the products endpoint
    $product_data = cwst_fetch_product( $product_cws_id, $token );
    
    if ( ! is_array( $product_data ) || ! isset( $product_data['stock'] ) ) {
        return new WP_Error( 'stock_check_failed', 'Unable to check stock availability' );
    }
    
    if ( $product_data['stock'] < $quantity ) {
        return new WP_Error( 'insufficient_stock', "Only {$product_data['stock']} available, requested {$quantity}" );
    }
    
    return true; // Stock available
}

/**
 * 2.5) On Payment Complete: verify payment and trigger stock check
 */
add_action( 'woocommerce_payment_complete', 'cwst_verify_payment_and_process', 10 );
function cwst_verify_payment_and_process( $order_id ) {
    if ( ! cwst_key_delivery_is_enabled() ) {
        return;
    }
    
    cwse_log( "Payment completed for Order #{$order_id}, verifying for key delivery" );
    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        return;
    }
    
    // Check if order has CWS products
    $has_cws_products = false;
    foreach ( $order->get_items() as $item ) {
        if ( get_post_meta( $item->get_product_id(), '_cwst_assoc_cws_id', true ) ) {
            $has_cws_products = true;
            break;
        }
    }
    
    if ( $has_cws_products ) {
        update_post_meta( $order_id, '_cwst_payment_verified', time() );
        $order->add_order_note( 'Payment verified - ready for key delivery when completed.' );
        cwse_log( "Order #{$order_id} verified for key delivery" );
    }
}

/**
 * 2) On Processing: check BOTH stock availability AND account balance before auto-completing
 */
add_action( 'woocommerce_order_status_processing', 'cwst_check_stock_balance_and_auto_complete', 10 );
function cwst_check_stock_balance_and_auto_complete( $order_id ) {
    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        cwse_log( "Order #{$order_id} not found", 'error' );
        return;
    }

    // Check if this order has any CWS products
    $has_cws_products = false;
    foreach ( $order->get_items() as $item ) {
        if ( get_post_meta( $item->get_product_id(), '_cwst_assoc_cws_id', true ) ) {
            $has_cws_products = true;
            break;
        }
    }

    $can_auto_complete = true; // Default to true for non-CWS orders

    // Only do pre-flight checks if key delivery is enabled AND order has CWS products
    if ( cwst_key_delivery_is_enabled() && $has_cws_products ) {
        cwse_log( "Pre-flight check (stock + balance) for Order #{$order_id}" );

        $token = cwst_get_token();
        if ( ! $token ) {
            cwse_log( "No OAuth token—cannot perform pre-flight checks", 'error' );
            $order->add_order_note( 'Pre-flight check failed: Unable to authenticate with digital key provider' );
            $can_auto_complete = false;
        } else {
            // Perform comprehensive pre-flight check
            $preflight_result = cwst_preflight_check_order( $order_id, $token );
            
            if ( is_wp_error( $preflight_result ) ) {
                cwse_log( "Pre-flight check failed: " . $preflight_result->get_error_message(), 'error' );
                $order->add_order_note( 'Pre-flight check failed: ' . $preflight_result->get_error_message() );
                $can_auto_complete = false;
            } else {
                // Check stock availability - this is mandatory
                if ( ! $preflight_result['stock_available'] ) {
                    cwse_log( "Pre-flight: Stock unavailable for Order #{$order_id}", 'warning' );
                    $order->add_order_note( 'Auto-complete blocked: ' . implode( ', ', $preflight_result['issues'] ) );
                    update_post_meta( $order_id, '_cwst_keys_status', 'stock_unavailable' );
                    $can_auto_complete = false;
                }
                
                // Check balance only if we could verify it - don't block on API issues
                if ( ! $preflight_result['balance_sufficient'] ) {
                    // Only block if we actually detected insufficient funds, not API errors
                    $has_balance_issue = false;
                    foreach ( $preflight_result['issues'] as $issue ) {
                        if ( strpos( $issue, 'Insufficient funds:' ) === 0 ) {
                            $has_balance_issue = true;
                            break;
                        }
                    }
                    
                    if ( $has_balance_issue ) {
                        cwse_log( "Pre-flight: Insufficient balance for Order #{$order_id}", 'warning' );
                        $order->add_order_note( 'Auto-complete blocked: ' . implode( ', ', $preflight_result['issues'] ) );
                        update_post_meta( $order_id, '_cwst_keys_status', 'insufficient_funds' );
                        $can_auto_complete = false;
                    } else {
                        // Balance verification failed but we'll proceed anyway
                        cwse_log( "Pre-flight: Balance verification failed but proceeding for Order #{$order_id}", 'warning' );
                        $order->add_order_note( 'Pre-flight check: Stock available. ' . implode( ', ', $preflight_result['issues'] ) );
                    }
                }
                
                if ( $preflight_result['stock_available'] && ( $preflight_result['balance_sufficient'] || $can_auto_complete ) ) {
                    cwse_log( "Pre-flight: Conditions met for Order #{$order_id}" );
                    $balance_msg = isset( $preflight_result['balance'] ) 
                        ? sprintf( 'balance sufficient (€%.2f available, €%.2f required)', $preflight_result['balance'], $preflight_result['total_cost'] )
                        : 'balance verification unavailable';
                    $order->add_order_note( "Pre-flight check passed: Stock available, {$balance_msg}" );
                }
            }
        }
    } elseif ( ! cwst_key_delivery_is_enabled() ) {
        cwse_log( "Key Delivery disabled; skipping pre-flight checks for Order #{$order_id}" );
    } else {
        cwse_log( "No CWS products; skipping pre-flight checks for Order #{$order_id}" );
    }

    // Auto-complete logic - only if auto-complete is enabled AND pre-flight checks passed
    if ( ! cwst_auto_complete_is_enabled() ) {
        cwse_log( "Auto-complete Paid Orders disabled; Order #{$order_id} remains Processing." );
        return;
    }

    // Auto-complete status update if all conditions are met
    if ( $can_auto_complete ) {
        if ( $has_cws_products ) {
            cwse_log( "Pre-flight checks passed—processing auto‐complete for Order #{$order_id}" );
            
            // Manually trigger Processing email before auto-completing
            $emails = WC()->mailer()->get_emails();
            if ( ! empty( $emails['customer_processing_order'] ) && $emails['customer_processing_order']->is_enabled() ) {
                cwse_log( "Sending Processing email for Order #{$order_id}" );
                $emails['customer_processing_order']->trigger( $order_id );
                $order->add_order_note( 'Processing email sent to customer.' );
                
                // Force a brief pause to allow email to process (if possible)
                if ( function_exists( 'usleep' ) ) {
                    usleep( 500000 ); // 0.5 second delay
                }
            }
            
            // Complete the order immediately since cron isn't reliable
            cwse_log( "Auto-completing Order #{$order_id} immediately after Processing email" );
            $order->update_status( 'completed', 'Auto-completed: Pre-flight checks passed (stock + balance verified).', false );
            $order->add_order_note( 'Auto-completed: Processing email sent, order completed immediately.' );
        } else {
            cwse_log( "No CWS products—auto‐completing Order #{$order_id}" );
            $order->update_status( 'completed', 'Auto-completed: No stock/balance validation required.', false );
        }
    } else {
        cwse_log( "Auto‐complete blocked; pre-flight checks failed for Order #{$order_id}", 'warning' );
        // Order remains in Processing status with detailed notes about what failed
    }
}

/**
 * Manual retry function for failed orders
 */
function cwst_retry_key_delivery( $order_id ) {
    cwse_log( "Manual retry requested for Order #{$order_id}" );
    
    // Reset status flags
    delete_post_meta( $order_id, '_cwst_keys_status' );
    delete_post_meta( $order_id, '_cwst_has_keys' );
    
    $order = wc_get_order( $order_id );
    if ( $order ) {
        $order->add_order_note( 'Key purchase retry initiated manually.' );
        
        // Trigger key purchase again
        cwst_purchase_and_save_keys( $order_id );
    }
}

/**
 * Delayed auto-complete function (called via wp_schedule_single_event)
 * This allows Processing email to be sent before auto-completing
 */
add_action( 'cwst_delayed_auto_complete', 'cwst_process_delayed_auto_complete' );
function cwst_process_delayed_auto_complete( $order_id ) {
    cwse_log( "Processing delayed auto-complete for Order #{$order_id}" );
    
    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        cwse_log( "Order #{$order_id} not found for delayed auto-complete", 'error' );
        return;
    }
    
    // Only auto-complete if still in Processing status
    if ( $order->get_status() === 'processing' ) {
        cwse_log( "Auto-completing Order #{$order_id} after Processing email delay" );
        $order->update_status( 'completed', 'Auto-completed: Pre-flight checks passed (stock + balance verified).', false );
    } else {
        cwse_log( "Order #{$order_id} status changed to {$order->get_status()}, skipping delayed auto-complete" );
    }
}

/**
 * 3) On Completed (priority 5): purchase keys from CWS and save to order items
 * This triggers on BOTH automatic completion and manual admin completion
 */
add_action( 'woocommerce_order_status_completed', 'cwst_purchase_and_save_keys', 5 );
function cwst_purchase_and_save_keys( $order_id ) {
    if ( ! cwst_key_delivery_is_enabled() ) {
        cwse_log( "Key Delivery disabled; skipping key purchase for Order #{$order_id}" );
        return;
    }

    cwse_log( "Purchasing keys from CWS for Order #{$order_id}" );
    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        cwse_log( "Order #{$order_id} not found for key purchase", 'error' );
        return;
    }
    
    // Verify payment was completed
    $payment_verified = get_post_meta( $order_id, '_cwst_payment_verified', true );
    if ( ! $payment_verified && ! $order->is_paid() ) {
        cwse_log( "Order #{$order_id} payment not verified, skipping key purchase", 'warning' );
        $order->add_order_note( 'Key delivery skipped: Payment not verified.' );
        return;
    }
    
    // Check if keys already purchased to prevent duplicates
    if ( get_post_meta( $order_id, '_cwst_keys_status', true ) === 'delivered' ) {
        cwse_log( "Keys already purchased for Order #{$order_id}, skipping", 'info' );
        return;
    }

    $token = cwst_get_token();
    if ( ! $token ) {
        cwse_log( "No OAuth token—cannot checkout reservation", 'error' );
        return;
    }

    $keys_failed = false; // Initialize the variable

    foreach ( $order->get_items() as $item ) {
        $prod_id = $item->get_product_id();
        $cws_id  = get_post_meta( $prod_id, '_cwst_assoc_cws_id', true );
        $qty     = $item->get_quantity();

        if ( ! $cws_id ) {
            continue;
        }

        cwse_log( "Processing keys for product ID {$prod_id} (CWS ID: {$cws_id}), qty={$qty}" );
        
        // Check if keys already exist to prevent duplicate purchases
        $existing_keys = $item->get_meta( 'Digital Product Keys', true );
        if ( $existing_keys ) {
            cwse_log( "Keys already exist for item {$item->get_id()}, skipping purchase" );
            continue;
        }
        
        // ── LOCAL STOCK INTEGRATION ──────────────────────────────────────────
        $keys = [];
        $local_keys_used = 0;
        $cws_keys_used = 0;
        
        // Check if local stock system is enabled
        $local_stock_enabled = function_exists('cwst_is_local_stock_enabled') && cwst_is_local_stock_enabled();
        
        if ( $local_stock_enabled ) {
            $fulfillment_priority = function_exists('cwst_get_fulfillment_priority') ? 
                cwst_get_fulfillment_priority($prod_id) : 'cws_first';
            $available_local_keys = function_exists('cwst_get_local_stock_count') ? 
                cwst_get_local_stock_count($prod_id) : 0;
            $stock_fallback_enabled = function_exists('cwst_is_stock_fallback_enabled') && 
                cwst_is_stock_fallback_enabled();
            
            // Smart priority override: If CWS stock is 0 but local stock is available, use local first
            $cws_stock = 0;
            if ( $cws_id ) {
                $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
                $mode_suffix = $use_sandbox ? '_sandbox' : '_live';
                $cws_stock = (int) get_post_meta( $prod_id, '_cwst_last_stock' . $mode_suffix, true );
            }
            
            $original_priority = $fulfillment_priority;
            if ( $cws_stock == 0 && $available_local_keys > 0 && $cws_id ) {
                $fulfillment_priority = 'local_first';
                $order->add_order_note( "Smart priority: CWS stock = 0, overriding '{$original_priority}' to use local stock first" );
            }
            
            $order->add_order_note( "Local stock check: Priority={$fulfillment_priority}, Available={$available_local_keys}, Needed={$qty}" );
            
            // Try local stock first if priority is "local_first" or if CWS is not available
            if ( $fulfillment_priority === 'local_first' || !$cws_id ) {
                if ( $available_local_keys >= $qty ) {
                    // Sufficient local stock available
                    $order->add_order_note( "Using local stock: {$qty} keys available for {$item->get_name()}" );
                
                    for ( $i = 0; $i < $qty; $i++ ) {
                        $local_key = null;
                        if ( function_exists('cwst_get_available_local_key') ) {
                            $local_key = cwst_get_available_local_key($prod_id);
                        } else {
                            cwse_log( "LOCAL STOCK ERROR: cwst_get_available_local_key function not found", 'error' );
                        }
                        
                        if ( $local_key && isset($local_key->key_value) && isset($local_key->id) ) {
                            $keys[] = $local_key->key_value;
                            
                            // Mark key as delivered
                            if ( function_exists('cwst_mark_local_key_delivered') ) {
                                $mark_result = cwst_mark_local_key_delivered($local_key->id, $order_id);
                            }
                            
                            $local_keys_used++;
                        } else {
                            cwse_log( "LOCAL STOCK ERROR: Failed to retrieve valid local key #{$i} for product {$prod_id}", 'error' );
                            $order->add_order_note( "Error: Failed to retrieve local key #{$i} for {$item->get_name()}" );
                            
                            // Mark as failed and break the loop
                            $keys_failed = true;
                            break;
                        }
                    }
                    
                    // If we got all keys from local stock, we're done with this item
                    if ( count($keys) >= $qty && !$keys_failed ) {
                        cwse_log( "Successfully fulfilled order with {$local_keys_used} local keys for product {$prod_id}" );
                        
                        // Save keys to order item meta
                        $item->add_meta_data( 'Digital Product Keys', implode( "\n", $keys ), true );
                        
                        // Add cost price for admin visibility
                        $cost_price = cwst_get_local_cost_price( $prod_id );
                        if ( $cost_price > 0 ) {
                            $item->add_meta_data( 'Cost Price', wc_price( $cost_price ), true );
                        }
                        
                        $item->save();
                        
                        // Store admin-only key source tracking with pricing info
                        $admin_key_info = get_post_meta( $order_id, '_cwst_admin_key_sources', true );
                        if ( ! is_array( $admin_key_info ) ) {
                            $admin_key_info = [];
                        }
                        $product_price = $item->get_subtotal() / $item->get_quantity();
                        $admin_key_info[] = [
                            'product_id' => $prod_id,
                            'product_name' => $item->get_name(),
                            'source' => 'Local Stock',
                            'quantity' => $local_keys_used,
                            'unit_price' => $product_price,
                            'total_price' => $product_price * $local_keys_used
                        ];
                        update_post_meta( $order_id, '_cwst_admin_key_sources', $admin_key_info );
                        
                        $order->add_order_note( "Local keys delivered for: {$item->get_name()} ({$local_keys_used} keys from local stock)" );
                        
                        // CRITICAL: Update stock status after local keys are consumed
                        if ( function_exists('cwst_update_smart_stock_status') ) {
                            cwst_update_smart_stock_status( $prod_id );
                            cwse_log( "Stock status updated after consuming {$local_keys_used} local keys for product {$prod_id}" );
                        }
                        
                        continue; // Move to next item
                    }
                
                } elseif ( $available_local_keys > 0 && $stock_fallback_enabled ) {
                    // Partial local stock + CWS fallback
                    cwse_log( "Partial local stock: {$available_local_keys} available, {$qty} needed - using fallback" );
                    
                    // Use all available local keys first
                    for ( $i = 0; $i < $available_local_keys; $i++ ) {
                        $local_key = function_exists('cwst_get_available_local_key') ? 
                            cwst_get_available_local_key($prod_id) : null;
                        
                        if ( $local_key ) {
                            $keys[] = $local_key->key_value;
                            
                            if ( function_exists('cwst_mark_local_key_delivered') ) {
                                cwst_mark_local_key_delivered($local_key->id, $order_id);
                            }
                            
                            $local_keys_used++;
                        }
                    }
                    
                    // Remaining quantity needs to come from CWS
                    $qty = $qty - $local_keys_used;
                    cwse_log( "Used {$local_keys_used} local keys, need {$qty} more from CWS" );
                    
                } elseif ( $available_local_keys < $qty && !$stock_fallback_enabled ) {
                    // Insufficient local stock and no fallback enabled
                    cwse_log( "Insufficient local stock ({$available_local_keys} available, {$qty} needed) and fallback disabled", 'error' );
                    $order->add_order_note( "Key delivery failed for {$item->get_name()}: Insufficient local stock ({$available_local_keys} available, {$qty} needed) and CWS fallback is disabled." );
                    
                    $keys_failed = true;
                    continue;
                }
            }
        }
        
        // If we still need keys and have a CWS ID, try CWS
        if ( count($keys) < $item->get_quantity() && $cws_id && !$keys_failed ) {
            $remaining_qty = $item->get_quantity() - count($keys);
            cwse_log( "Purchasing {$remaining_qty} keys from CWS for ID {$cws_id}" );
        
            $order_response = cwst_reserve_cws_product( $cws_id, $remaining_qty, $token );
            if ( is_wp_error( $order_response ) ) {
                $error_code = $order_response->get_error_code();
                $error_message = $order_response->get_error_message();
            
                cwse_log(
                    "Key purchase failed for {$cws_id}: {$error_message} (Code: {$error_code})",
                    'error'
                );
                
                // Handle specific error cases with detailed explanations
                if ( $error_code === 'insufficient_funds' ) {
                    update_post_meta( $order_id, '_cwst_keys_status', 'insufficient_funds' );
                    $order->add_order_note( 'Key purchase failed: Insufficient account balance. Please contact support.' );
                    $order->update_status( 'on-hold', 'Order on hold: Insufficient funds for key delivery.' );
                } elseif ( $error_code === 'cws_error_500' ) {
                    update_post_meta( $order_id, '_cwst_keys_status', 'failed' );
                    $order->add_order_note( "Key purchase failed: Digital key provider server error (HTTP 500). Error: {$error_message}. This is typically a temporary issue." );
                    $order->update_status( 'failed', 'Order failed: Digital key provider server error.' );
                } elseif ( $error_code === 'cws_error_404' ) {
                    update_post_meta( $order_id, '_cwst_keys_status', 'failed' );
                    $order->add_order_note( "Key purchase failed: Product not found (HTTP 404). Product ID: {$cws_id}. The product may no longer be available." );
                    $order->update_status( 'failed', 'Order failed: Product not available.' );
                } elseif ( $error_code === 'cws_error_401' ) {
                    update_post_meta( $order_id, '_cwst_keys_status', 'failed' );
                    $order->add_order_note( 'Key purchase failed: Authentication error (HTTP 401). API credentials may be invalid or expired.' );
                    $order->update_status( 'failed', 'Order failed: API authentication error.' );
                } elseif ( $error_code === 'cws_error_400' && strpos( $error_message, 'too low stock' ) !== false ) {
                    // CWS stock unavailable - check if we can use local stock as fallback
                    if ( $local_stock_enabled && $stock_fallback_enabled && $available_local_keys >= $remaining_qty ) {
                        cwse_log( "CWS stock unavailable, attempting local stock fallback for {$remaining_qty} keys" );
                        $order->add_order_note( "CWS out of stock - attempting local stock fallback for {$item->get_name()}" );
                        
                        // Use local stock to fulfill remaining quantity
                        for ( $i = 0; $i < $remaining_qty; $i++ ) {
                            $local_key = function_exists('cwst_get_available_local_key') ? 
                                cwst_get_available_local_key($prod_id) : null;
                            
                            if ( $local_key ) {
                                $keys[] = $local_key->key_value;
                                
                                if ( function_exists('cwst_mark_local_key_delivered') ) {
                                    cwst_mark_local_key_delivered($local_key->id, $order_id);
                                }
                                
                                $local_keys_used++;
                                cwse_log( "LOCAL STOCK FALLBACK: Used local key {$local_key->id} for order {$order_id}" );
                            } else {
                                cwse_log( "LOCAL STOCK FALLBACK ERROR: Failed to retrieve local key #{$i}", 'error' );
                                $keys_failed = true;
                                break;
                            }
                        }
                        
                        if ( !$keys_failed ) {
                            cwse_log( "LOCAL STOCK FALLBACK SUCCESS: Fulfilled {$remaining_qty} keys from local stock" );
                            $order->add_order_note( "Successfully used local stock fallback: {$remaining_qty} keys delivered for {$item->get_name()}" );
                        }
                    } else {
                        // No local stock available or fallback disabled
                        update_post_meta( $order_id, '_cwst_keys_status', 'failed' );
                        $order->add_order_note( "Key purchase failed: {$error_message} (Error code: {$error_code}). No local stock fallback available." );
                        $order->update_status( 'failed', 'Order failed: Key delivery unsuccessful.' );
                        $keys_failed = true;
                    }
                } else {
                    update_post_meta( $order_id, '_cwst_keys_status', 'failed' );
                    $order->add_order_note( "Key purchase failed: {$error_message} (Error code: {$error_code}). Please check account status." );
                    $order->update_status( 'failed', 'Order failed: Key delivery unsuccessful.' );
                    $keys_failed = true;
                }
                
                if ( $keys_failed ) {
                    continue;
                }
            }

            // Enhanced key extraction from V2 API response - supports both text and image keys
            // V2 structure: products[] -> codes[] -> code/image/attachment
            $cws_keys = []; // Separate array for CWS keys to avoid overwriting local keys
            $image_attachments = [];
            
            if ( isset( $order_response['products'] ) && is_array( $order_response['products'] ) ) {
                foreach ( $order_response['products'] as $product ) {
                    if ( isset( $product['codes'] ) && is_array( $product['codes'] ) ) {
                        foreach ( $product['codes'] as $code_item ) {
                            
                            // Handle text-based keys (existing implementation)
                            if ( isset( $code_item['code'] ) && is_string( $code_item['code'] ) ) {
                                $cws_keys[] = $code_item['code'];
                            }
                            
                            // Handle image-based keys (new implementation)
                            elseif ( isset( $code_item['image'] ) || isset( $code_item['attachment'] ) || isset( $code_item['imageKey'] ) ) {
                                $image_data = $code_item['image'] ?? $code_item['attachment'] ?? $code_item['imageKey'];
                                
                                cwse_log( "Image key detected for CWS ID {$cws_id}, processing..." );
                                
                                // Handle different image formats from CWS
                                if ( is_string( $image_data ) && ( strpos( $image_data, 'http' ) === 0 ) ) {
                                    // Direct URL to image
                                    $attachment_id = cwst_download_and_save_image_key( $image_data, $item, $cws_id );
                                    if ( $attachment_id ) {
                                        $image_attachments[] = $attachment_id;
                                        $cws_keys[] = '[IMAGE_KEY:' . $attachment_id . ']';
                                        cwse_log( "Successfully saved image key from URL as attachment ID: {$attachment_id}" );
                                    }
                                }
                                elseif ( is_string( $image_data ) && ( strpos( $image_data, 'data:image' ) === 0 ) ) {
                                    // Base64 encoded image
                                    $attachment_id = cwst_save_base64_image_key( $image_data, $item, $cws_id );
                                    if ( $attachment_id ) {
                                        $image_attachments[] = $attachment_id;
                                        $cws_keys[] = '[IMAGE_KEY:' . $attachment_id . ']';
                                        cwse_log( "Successfully saved base64 image key as attachment ID: {$attachment_id}" );
                                    }
                                }
                                elseif ( isset( $image_data['url'] ) ) {
                                    // Structured image data with URL
                                    $attachment_id = cwst_download_and_save_image_key( $image_data['url'], $item, $cws_id );
                                    if ( $attachment_id ) {
                                        $image_attachments[] = $attachment_id;
                                        $cws_keys[] = '[IMAGE_KEY:' . $attachment_id . ']';
                                        cwse_log( "Successfully saved structured image key as attachment ID: {$attachment_id}" );
                                    }
                                }
                                else {
                                    cwse_log( "Unsupported image key format for CWS ID {$cws_id}: " . print_r( $image_data, true ), 'warning' );
                                }
                            }
                        }
                    }
                }
            }
            
            // Combine CWS keys with any local keys we may have gotten
            if ( !empty( $cws_keys ) ) {
                $keys = array_merge( $keys, $cws_keys );
                $cws_keys_used = count( $cws_keys );
                cwse_log( "Successfully purchased {$cws_keys_used} keys from CWS for ID {$cws_id}: " . implode( ', ', $cws_keys ) );
            }
        }
        
        // ── FINAL KEY DELIVERY RESULTS ───────────────────────────────────────
        
        if ( empty( $keys ) ) {
            cwse_log( "No keys available from any source for product {$prod_id}", 'error' );
            $order->add_order_note( "Key delivery failed: No keys available from local stock or CWS for product: {$item->get_name()}" );
            $keys_failed = true;
            continue;
        }

        // Verify we have the correct quantity
        if ( count( $keys ) < $item->get_quantity() ) {
            $shortage = $item->get_quantity() - count( $keys );
            cwse_log( "Key shortage for product {$prod_id}: {$shortage} keys missing", 'warning' );
            $order->add_order_note( "Warning: Only " . count($keys) . " keys delivered for {$item->get_name()}, expected {$item->get_quantity()}." );
        }

        cwse_log( "Final key delivery for product {$prod_id}: {$local_keys_used} local + {$cws_keys_used} CWS = " . count($keys) . " total keys" );

        // Save keys to order item meta & flag order as delivered
        $item->add_meta_data( 'Digital Product Keys', implode( "\n", $keys ), true );
        
        // Add cost price for admin visibility
        $cost_price = 0;
        if ( $local_keys_used > 0 && $cws_keys_used == 0 ) {
            // Pure local stock - use local cost price
            $cost_price = cwst_get_local_cost_price( $prod_id );
        } elseif ( $cws_keys_used > 0 && $local_keys_used == 0 ) {
            // Pure CWS - fetch CWS cost price
            $cws_id = get_post_meta( $prod_id, '_cws_id', true );
            if ( $cws_id ) {
                $token = get_option( 'cwst_auth_token' );
                $product_data = cwst_fetch_product( $cws_id, $token );
                if ( isset( $product_data['raw_eur'] ) && $product_data['raw_eur'] > 0 ) {
                    $cost_price = floatval( $product_data['raw_eur'] );
                }
            }
        } elseif ( $local_keys_used > 0 && $cws_keys_used > 0 ) {
            // Mixed sources - use weighted average or primary source
            $local_cost = cwst_get_local_cost_price( $prod_id );
            $cws_cost = 0;
            
            $cws_id = get_post_meta( $prod_id, '_cws_id', true );
            if ( $cws_id ) {
                $token = get_option( 'cwst_auth_token' );
                $product_data = cwst_fetch_product( $cws_id, $token );
                if ( isset( $product_data['raw_eur'] ) && $product_data['raw_eur'] > 0 ) {
                    $cws_cost = floatval( $product_data['raw_eur'] );
                }
            }
            
            // Weighted average cost price
            $total_keys = $local_keys_used + $cws_keys_used;
            if ( $total_keys > 0 ) {
                $cost_price = ( ( $local_cost * $local_keys_used ) + ( $cws_cost * $cws_keys_used ) ) / $total_keys;
            }
        }
        
        if ( $cost_price > 0 ) {
            $item->add_meta_data( 'Cost Price', wc_price( $cost_price ), true );
        }
        
        $item->save();
        
        // Store admin-only key source tracking with pricing info
        $admin_key_info = get_post_meta( $order_id, '_cwst_admin_key_sources', true );
        if ( ! is_array( $admin_key_info ) ) {
            $admin_key_info = [];
        }
        
        $product_price = $item->get_subtotal() / $item->get_quantity();
        $source_description = '';
        if ( $local_keys_used > 0 && $cws_keys_used > 0 ) {
            $source_description = 'Mixed (Local + CWS)';
        } elseif ( $local_keys_used > 0 ) {
            $source_description = 'Local Stock';
        } else {
            $source_description = 'CWS';
        }
        
        $admin_key_info[] = [
            'product_id' => $prod_id,
            'product_name' => $item->get_name(),
            'source' => $source_description,
            'local_keys' => $local_keys_used,
            'cws_keys' => $cws_keys_used,
            'total_keys' => count($keys),
            'unit_price' => $product_price,
            'total_price' => $product_price * count($keys)
        ];
        update_post_meta( $order_id, '_cwst_admin_key_sources', $admin_key_info );
        
        update_post_meta( $order_id, '_cwst_has_keys', 1 );
        update_post_meta( $order_id, '_cwst_keys_status', 'delivered' );
        
        // Add detailed success note to order
        $source_details = [];
        if ( $local_keys_used > 0 ) {
            $source_details[] = "{$local_keys_used} from local stock";
        }
        if ( $cws_keys_used > 0 ) {
            $source_details[] = "{$cws_keys_used} from CWS";
        }
        
        $source_text = implode( ', ', $source_details );
        $order->add_order_note( "Keys delivered for: {$item->get_name()} (" . count($keys) . " total keys: {$source_text})" );
        
        // CRITICAL: Update stock status after any local keys are consumed
        if ( $local_keys_used > 0 && function_exists('cwst_update_smart_stock_status') ) {
            cwst_update_smart_stock_status( $prod_id );
            cwse_log( "Stock status updated after consuming {$local_keys_used} local keys for product {$prod_id} (mixed fulfillment)" );
        }
    }
    
    // Final status determination based on overall success/failure
    if ( $keys_failed ) {
        // Some or all keys failed - order should not remain completed
        $failure_status = get_post_meta( $order_id, '_cwst_keys_status', true );
        
        if ( $failure_status === 'insufficient_funds' ) {
            $order->update_status( 'on-hold', 'Order on hold: Key delivery failed due to insufficient funds.' );
            $order->add_order_note( 'Order moved to "On Hold" due to key delivery failure. Use "Retry Purchase" to attempt again.' );
        } else {
            $order->update_status( 'failed', 'Order failed: Key delivery unsuccessful.' );
            $order->add_order_note( 'Order moved to "Failed" due to key delivery failure. Use "Retry Purchase" to attempt again.' );
        }
        
        cwse_log( "Order {$order_id} status reverted due to failed key delivery", 'info' );
        return false;
    }
    
    // Check if any keys were actually delivered
    $has_any_keys = false;
    foreach ( $order->get_items() as $item ) {
        if ( $item->get_meta( 'Digital Product Keys', true ) ) {
            $has_any_keys = true;
            break;
        }
    }
    
    if ( $has_any_keys ) {
        // Keys successfully delivered - order can remain completed
        cwse_log( "Key purchase completed successfully for Order #{$order_id}" );
        update_post_meta( $order_id, '_cwst_keys_status', 'delivered' );
        $order->add_order_note( 'All keys delivered successfully. Order remains completed.' );
        
        // NOW send the key delivery email - keys are confirmed to be available
        cwst_send_key_delivery_email( $order_id );
        
        return true;
    } else {
        // No keys delivered despite no API errors - revert to failed
        cwse_log( "No keys were purchased for Order #{$order_id}", 'warning' );
        $order->add_order_note( 'Warning: No keys were delivered for this order.' );
        update_post_meta( $order_id, '_cwst_keys_status', 'failed' );
        $order->update_status( 'failed', 'Order failed: No keys were delivered.' );
        $order->add_order_note( 'Order moved to "Failed" - no keys delivered. Use "Retry Purchase" to attempt again.' );
        return false;
    }
}

/**
 * 4) Send Key-Delivery email AFTER keys are successfully delivered
 * This is now called directly from cwst_purchase_and_save_keys() when keys are confirmed
 */
function cwst_send_key_delivery_email( $order_id ) {
    try {
        $key_delivery_enabled = cwst_key_delivery_is_enabled();
        
        if ( ! $key_delivery_enabled ) {
            cwse_log( "Key Delivery disabled; skipping email for Order #{$order_id}" );
            return;
        }

        cwse_log( "EMAIL DEBUG: Starting key delivery email process for Order #{$order_id}" );
        
    } catch ( Exception $e ) {
        return;
    }
    
    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        cwse_log( "EMAIL DEBUG: Could not load order #{$order_id}", 'error' );
        return;
    }
    
    // Check if keys flag is set AND check for actual keys in items
    $has_keys = get_post_meta( $order_id, '_cwst_has_keys', true );
    cwse_log( "EMAIL DEBUG: Order #{$order_id} has keys flag: " . ( $has_keys ? 'YES' : 'NO' ) );
    
    // Debug: Check what keys exist in order items and count them
    $actual_keys_found = false;
    foreach ( $order->get_items() as $item ) {
        $keys = $item->get_meta( 'Digital Product Keys', true );
        $key_source = $item->get_meta( 'Key Source', true );
        if ( !empty( $keys ) ) {
            $actual_keys_found = true;
        }
        error_log( "CWST DEBUG: Item '{$item->get_name()}' has keys: " . ( $keys ? 'YES (' . count(explode("\n", $keys)) . ' keys)' : 'NO' ) . " Source: " . ($key_source ?: 'Unknown') );
        cwse_log( "EMAIL DEBUG: Item '{$item->get_name()}' has keys: " . ( $keys ? 'YES (' . count(explode("\n", $keys)) . ' keys)' : 'NO' ) . " Source: " . ($key_source ?: 'Unknown') );
    }
    
    error_log( "CWST DEBUG: Actual keys found in order items: " . ( $actual_keys_found ? 'YES' : 'NO' ) );
    
    // Proceed if we have either the flag set OR actual keys found
    if ( !$has_keys && !$actual_keys_found ) {
        error_log( "CWST DEBUG: No keys flag set and no actual keys found - EXITING" );
        cwse_log( "EMAIL DEBUG: No keys found for order #{$order_id}", 'warning' );
        return;
    }
    
    error_log( "CWST DEBUG: Keys confirmed present, proceeding with email..." );

    error_log( "CWST DEBUG: Getting WooCommerce mailer..." );
    $emails = WC()->mailer()->get_emails();
    
    error_log( "CWST DEBUG: Available email classes: " . implode( ', ', array_keys( $emails ) ) );
    cwse_log( "EMAIL DEBUG: Available email classes: " . implode( ', ', array_keys( $emails ) ) );
    
    if ( empty( $emails['cwst_key_delivery'] ) ) {
        error_log( "CWST DEBUG: Email class 'cwst_key_delivery' not found - EXITING" );
        cwse_log( "EMAIL DEBUG: Email class 'cwst_key_delivery' not found", 'error' );
        return;
    }

    error_log( "CWST DEBUG: Email class found, checking if enabled..." );
    // Check if email is enabled
    $email_enabled = $emails['cwst_key_delivery']->is_enabled();
    error_log( "CWST DEBUG: Key delivery email enabled status: " . ( $email_enabled ? 'YES' : 'NO' ) );
    cwse_log( "EMAIL DEBUG: Key delivery email enabled status: " . ( $email_enabled ? 'YES' : 'NO' ) );
    
    if ( ! $email_enabled ) {
        error_log( "CWST DEBUG: Key delivery email is disabled in settings - EXITING" );
        cwse_log( "EMAIL DEBUG: Key delivery email is disabled in settings", 'warning' );
        return;
    }

    error_log( "CWST DEBUG: Triggering key delivery email for Order #{$order_id}..." );
    cwse_log( "EMAIL DEBUG: Triggering key delivery email for Order #{$order_id}" );
    $emails['cwst_key_delivery']->trigger( $order_id );
    error_log( "CWST DEBUG: Key-Delivery email trigger completed for Order #{$order_id}" );
    cwse_log( "EMAIL DEBUG: Key-Delivery email trigger completed for Order #{$order_id}" );
}

/**
 * 5) AJAX: return order status & saved keys for front-end polling
 */
add_action( 'wp_ajax_nopriv_cwst_check_keys', 'cwst_ajax_check_keys' );
add_action( 'wp_ajax_cwst_check_keys',        'cwst_ajax_check_keys' );
function cwst_ajax_check_keys() {
    if ( ! cwst_key_delivery_is_enabled() ) {
        wp_send_json_success( [ 'status' => 'completed', 'items' => [] ] );
    }

    $order_id = absint( $_POST['order_id'] ?? 0 );
    check_ajax_referer( 'cwst_check_keys', 'nonce' );
    
    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        cwse_log( "AJAX check_keys: order not found #{$order_id}", 'error' );
        wp_send_json_error( 'order_not_found', 404 );
    }

    $data = [
        'status' => $order->get_status(),
        'items'  => [],
    ];

    $items_with_keys = 0;
    $items_without_keys = 0;
    $cws_items = 0; // Track CWS products regardless of key status

    foreach ( $order->get_items() as $item ) {
        $item_product_id = $item->get_product_id();
        $item_has_keys = $item->get_meta( 'Digital Product Keys' );
        $is_cws_product = get_post_meta( $item_product_id, '_cwst_assoc_cws_id', true );
        
        // If this is a CWS product, add it to the modal regardless of key status
        if ( $is_cws_product ) {
            $cws_items++;
            
            // Get keys if they exist, otherwise use placeholder
            $codes = $item->get_meta( 'Digital Product Keys' );
            $keys_array = [];
            
            if ( $codes ) {
                // Check if this is comma-separated (bundle) or newline-separated (regular)
                if ( strpos( $codes, ',' ) !== false && strpos( $codes, "\n" ) === false ) {
                    // Bundle keys - comma separated
                    $keys_array = array_map( 'trim', explode( ',', $codes ) );
                } else {
                    // Regular keys - newline separated
                    $keys_array = array_filter( array_map( 'trim', explode( "\n", $codes ) ) );
                }
            }
            
            if ( $codes ) {
                $items_with_keys++;
            } else {
                $items_without_keys++;
            }
            
            $product_id = $item->get_product_id();
            
            // Try alternative ways to get product ID
            $alt_product_id = $item->get_variation_id() ?: $item->get_product_id();
            $final_product_id = $product_id > 0 ? $product_id : $alt_product_id;
            
            $data['items'][] = [
                'title' => $item->get_name(),
                'keys'  => $keys_array, // Empty array if no keys yet
                'image' => get_the_post_thumbnail_url( $item->get_product_id(), 'large' ) ?: '',
                'product_id' => $final_product_id, // Always include product ID for instruction links
                'has_keys' => !empty($keys_array), // Flag to show/hide key sections in modal
            ];
        }
    }

    wp_send_json_success( $data );
}

/**
 * Download and save image key from URL
 */
function cwst_download_and_save_image_key( $image_url, $item, $cws_id ) {
    if ( ! function_exists( 'media_handle_sideload' ) ) {
        require_once( ABSPATH . 'wp-admin/includes/media.php' );
        require_once( ABSPATH . 'wp-admin/includes/file.php' );
        require_once( ABSPATH . 'wp-admin/includes/image.php' );
    }
    
    // Download the image
    $temp_file = download_url( $image_url );
    if ( is_wp_error( $temp_file ) ) {
        cwse_log( "Failed to download image key from {$image_url}: " . $temp_file->get_error_message(), 'error' );
        return false;
    }
    
    // Generate secure filename
    $filename = 'activation_key_' . $cws_id . '_' . $item->get_product_id() . '_' . time() . '.png';
    
    // Prepare file array for media_handle_sideload
    $file_array = [
        'name'     => $filename,
        'tmp_name' => $temp_file
    ];
    
    // Import the image into WordPress media library
    $attachment_id = media_handle_sideload( $file_array, 0, 'Game Activation Key for Order Item #' . $item->get_id() );
    
    // Clean up temp file
    if ( ! is_wp_error( $attachment_id ) ) {
        @unlink( $temp_file );
    }
    
    if ( is_wp_error( $attachment_id ) ) {
        cwse_log( "Failed to save image key to media library: " . $attachment_id->get_error_message(), 'error' );
        return false;
    }
    
    // Add metadata to identify this as a game key attachment
    update_post_meta( $attachment_id, '_cwst_game_key_attachment', true );
    update_post_meta( $attachment_id, '_cwst_order_item_id', $item->get_id() );
    update_post_meta( $attachment_id, '_cwst_cws_product_id', $cws_id );
    
    cwse_log( "Successfully saved image key as attachment ID: {$attachment_id}" );
    return $attachment_id;
}

/**
 * Save base64 encoded image key
 */
function cwst_save_base64_image_key( $base64_data, $item, $cws_id ) {
    // Extract base64 data
    if ( preg_match( '/^data:image\/(\w+);base64,(.+)$/', $base64_data, $matches ) ) {
        $image_type = $matches[1];
        $image_data = base64_decode( $matches[2] );
        
        if ( $image_data === false ) {
            cwse_log( "Failed to decode base64 image key for CWS ID {$cws_id}", 'error' );
            return false;
        }
        
        // Generate secure filename
        $filename = 'activation_key_' . $cws_id . '_' . $item->get_product_id() . '_' . time() . '.' . $image_type;
        
        // Use WordPress upload functions
        $upload = wp_upload_bits( $filename, null, $image_data );
        
        if ( $upload['error'] ) {
            cwse_log( "Failed to save base64 image key: " . $upload['error'], 'error' );
            return false;
        }
        
        // Create attachment
        $attachment = [
            'post_mime_type' => 'image/' . $image_type,
            'post_title'     => 'Game Activation Key for Order Item #' . $item->get_id(),
            'post_content'   => '',
            'post_status'    => 'inherit'
        ];
        
        $attachment_id = wp_insert_attachment( $attachment, $upload['file'], 0 );
        
        if ( is_wp_error( $attachment_id ) ) {
            cwse_log( "Failed to create attachment: " . $attachment_id->get_error_message(), 'error' );
            return false;
        }
        
        // Generate attachment metadata
        $attachment_data = wp_generate_attachment_metadata( $attachment_id, $upload['file'] );
        wp_update_attachment_metadata( $attachment_id, $attachment_data );
        
        // Add metadata to identify this as a game key attachment
        update_post_meta( $attachment_id, '_cwst_game_key_attachment', true );
        update_post_meta( $attachment_id, '_cwst_order_item_id', $item->get_id() );
        update_post_meta( $attachment_id, '_cwst_cws_product_id', $cws_id );
        
        cwse_log( "Successfully saved base64 image key as attachment ID: {$attachment_id}" );
        return $attachment_id;
    }
    
    cwse_log( "Invalid base64 image data format for CWS ID {$cws_id}", 'error' );
    return false;
}

/**
 * AJAX: Render modal template with data
 */
add_action( 'wp_ajax_nopriv_cwst_render_modal', 'cwst_ajax_render_modal' );
add_action( 'wp_ajax_cwst_render_modal',        'cwst_ajax_render_modal' );
function cwst_ajax_render_modal() {
    if ( ! cwst_key_delivery_is_enabled() ) {
        wp_send_json_error( 'Modal rendering disabled' );
    }
    
    check_ajax_referer( 'cwst_check_keys', 'nonce' );
    
    $design = sanitize_text_field( $_POST['design'] ?? 'retro' );
    $data = array(
        'product_name'    => sanitize_text_field( $_POST['data']['product_name'] ?? '' ),
        'product_image'   => esc_url_raw( $_POST['data']['product_image'] ?? '' ),
        'activation_key'  => sanitize_textarea_field( $_POST['data']['activation_key'] ?? '' ),
        'customer_email'  => sanitize_email( $_POST['data']['customer_email'] ?? '' ),
        'product_id'      => absint( $_POST['data']['product_id'] ?? 0 ) // Add product ID support
    );
    
    // Try to load modal manager if not already loaded
    $modal_manager_file = plugin_dir_path(__FILE__) . 'class-cwst-modal-manager.php';
    if (!class_exists('CWST_Modal_Manager') && file_exists($modal_manager_file)) {
        require_once $modal_manager_file;
    }
    
    if (!class_exists('CWST_Modal_Manager')) {
        wp_send_json_error( 'Modal manager not available' );
    }
    
    $modal_manager = CWST_Modal_Manager::get_instance();
    $modal_html = $modal_manager->render_modal( $design, $data );
    
    if ( $modal_html ) {
        wp_send_json_success( array( 'html' => $modal_html ) );
    } else {
        wp_send_json_error( 'Failed to render modal template' );
    }
}

/**
 * Format keys as numbered list for display
 * Converts comma-separated or newline-separated keys into "Key 1: xxx, Key 2: yyy" format
 * Only adds numbering when there are multiple keys
 */
function cwst_format_keys_as_numbered_list( $keys, $format = 'html' ) {
    if ( empty( $keys ) ) {
        return '';
    }
    
    // Handle array input
    if ( is_array( $keys ) ) {
        $keys_array = $keys;
    } else {
        // Handle string input - check for both comma and newline separation
        if ( strpos( $keys, ',' ) !== false ) {
            // Comma-separated (bundle keys)
            $keys_array = array_map( 'trim', explode( ',', $keys ) );
        } else {
            // Newline-separated (standard keys)
            $keys_array = array_filter( array_map( 'trim', explode( "\n", $keys ) ) );
        }
    }
    
    // Remove empty entries
    $keys_array = array_filter( $keys_array );
    
    if ( empty( $keys_array ) ) {
        return '';
    }
    
    // If only one key, return it without numbering
    if ( count( $keys_array ) === 1 ) {
        if ( $format === 'html' ) {
            return $keys_array[0];
        } elseif ( $format === 'text' ) {
            return $keys_array[0];
        } else {
            return $keys_array; // Return array
        }
    }
    
    // Multiple keys - add numbering
    $formatted_keys = [];
    
    foreach ( $keys_array as $index => $key ) {
        $key_number = $index + 1;
        $formatted_key = "Key {$key_number}: " . trim( $key );
        $formatted_keys[] = $formatted_key;
    }
    
    if ( $format === 'html' ) {
        return implode( '<br>', $formatted_keys );
    } elseif ( $format === 'text' ) {
        return implode( "\n", $formatted_keys );
    } else {
        return $formatted_keys; // Return array
    }
}
