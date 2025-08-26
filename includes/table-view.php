<?php
defined( 'ABSPATH' ) || exit;

// ── Ensure our pricing helpers are loaded ─────────────────────────────
require_once __DIR__ . '/price-sync.php';

/**
 * Safe CSV export trigger.
 */
add_action( 'admin_init', function() {
    if ( isset( $_GET['cwst_export_csv'] ) && current_user_can( 'manage_options' ) ) {
        cwst_export_csv();
        exit;
    }
} );

/**
 * CSV Export Function
 */
function cwst_export_csv() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Unauthorized' );
    }
    if ( ob_get_length() ) {
        ob_clean();
    }
    flush();

    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename='
        . 'stock_export_' . date( 'Y-m-d_H-i-s' ) . '.csv' );
    echo "\xEF\xBB\xBF"; // UTF-8 BOM

    $output         = fopen( 'php://output', 'w' );
    $store_currency = get_woocommerce_currency();

    // Header row
    fputcsv( $output, [
        'Product ID',
        'Name',
        'Platform',
        'Stock',
        'Cost (EUR)',
        'Cost (' . $store_currency . ')',
        'Selling Price',
    ] );

    $raw   = get_option( 'cwst_product_ids', '' );
    $lines = preg_split( '/[\r\n,]+/', $raw );

    foreach ( $lines as $line ) {
        $id = trim( $line );
        if ( $id === '' ) {
            // Empty row
            fputcsv( $output, array_fill( 0, 7, '' ) );
            continue;
        }

        $cached = get_transient( 'cwst_product_' . md5( $id ) );
        if ( is_array( $cached ) ) {
            $stock      = $cached['stock'] ?? '';
            $raw_eur    = $cached['raw_eur'] ?? '';
            $converted  = $cached['price']   ?? '';
            $sell_price = get_post_meta( $id, '_cwst_selling_price', true ) ?: '';
            $platform   = get_post_meta( $id, '_cwst_cws_platform', true ) ?: ( $cached['platform'] ?? '' );
        } else {
            $stock      = '';
            $raw_eur    = '';
            $converted  = '';
            $sell_price = '';
            $platform   = '';
        }

        fputcsv( $output, [
            $id,
            get_the_title( $id ),
            $platform,
            $stock,
            $raw_eur,
            $converted,
            $sell_price,
        ] );
    }

    fclose( $output );
    exit;
}

/**
 * Admin Table Renderer
 */
function cwst_render_table() {
    $token = cwst_get_token();
    if ( ! $token ) {
        echo '<div class="notice notice-error"><p>Invalid CodesWholesale credentials.</p></div>';
        return;
    }

    $raw = get_option( 'cwst_product_ids', '' );
    $ids = preg_split( '/[\r\n,]+/', $raw );
    $ids = array_filter( array_map( 'trim', $ids ) );

    if ( empty( $ids ) ) {
        echo '<p>No product IDs configured yet.</p>';
        return;
    }

    $force      = ( isset( $_GET['cwst_force_refresh'] ) && $_GET['cwst_force_refresh'] === '1' );
    $sym_eur    = '€';
    $sym_base   = get_woocommerce_currency_symbol();
    $decimals   = wc_get_price_decimals();

    echo '<h2>Live Stock & Price Table</h2>';
    echo '<table class="widefat striped">';
    echo '<thead><tr>'
       . '<th>Product ID</th>'
       . '<th>Name</th>'
       . '<th>Platform</th>'
       . '<th>Stock</th>'
       . '<th>Cost (EUR)</th>'
       . '<th>Cost (' . esc_html( get_woocommerce_currency() ) . ')</th>'
       . '<th>Selling Price</th>'
       . '</tr></thead><tbody>';

    foreach ( $ids as $id ) {
        $p = cwst_fetch_product( $id, $token, $force );

        $raw_eur   = is_numeric( $p['raw_eur'] ) ? number_format( $p['raw_eur'],  $decimals ) : '—';
        $converted = is_numeric( $p['price'] )   ? number_format( $p['price'],    $decimals ) : '—';
        $sell_meta = get_post_meta( $id, '_cwst_selling_price', true );
        $sell      = is_numeric( $sell_meta )    ? number_format( floatval( $sell_meta ), $decimals ) : '—';
        
        // Get platform from CWS stored meta or from API response
        $cws_platform = get_post_meta( $id, '_cwst_cws_platform', true );
        if ( empty( $cws_platform ) && isset( $p['platform'] ) ) {
            $cws_platform = $p['platform'];
        }
        $platform_display = ! empty( $cws_platform ) ? $cws_platform : '—';

        echo '<tr>';
        echo '<td><code>'        . esc_html( $id )         . '</code></td>';
        echo '<td>'              . esc_html( $p['name'] )   . '</td>';
        echo '<td>'              . esc_html( $platform_display ) . '</td>';
        echo '<td>'              . esc_html( $p['stock'] )  . '</td>';
        echo '<td>' . $sym_eur    . esc_html( $raw_eur )    . '</td>';
        echo '<td>' . $sym_base   . esc_html( $converted )  . '</td>';
        echo '<td>' . $sym_base   . esc_html( $sell )       . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table>';

    // CSV Export button
    $export_url = esc_url(
        add_query_arg( 'cwst_export_csv', '1', menu_page_url( 'cwst-settings', false ) )
    );
    echo '<p><a href="' . $export_url . '" class="button button-primary">'
       . '📥 Download CSV Export'
       . '</a></p>';
}

/**
 * Inject editable CWS ID + profit type + stock + price into WooCommerce product editor
 */
add_action( 'woocommerce_product_options_general_product_data', 'cwst_product_cws_fields' );
function cwst_product_cws_fields() {
    global $post;

    if ( ! $post || 'product' !== get_post_type( $post ) ) {
        return;
    }

    $cws_id = get_post_meta( $post->ID, '_cwst_assoc_cws_id', true );
    
    // Use mode-specific stock display
    $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
    $mode_suffix = $use_sandbox ? '_sandbox' : '_live';
    $stock = get_post_meta( $post->ID, '_cwst_last_stock' . $mode_suffix, true );
    
    $price  = get_post_meta( $post->ID, '_cwst_last_price', true );
    $ptype  = get_post_meta( $post->ID, '_cwst_profit_type', true ) ?: 'gp1';
    $custom = get_post_meta( $post->ID, '_cwst_custom_profit', true );
    
    // Get global profit values for display
    $gp1 = floatval( get_option( 'cwst_gp1', 0 ) );
    $gp2 = floatval( get_option( 'cwst_gp2', 0 ) );

    echo '<div class="options_group">';
    echo '<h3>CodesWholesale Settings</h3>';
    
    woocommerce_wp_text_input([
        'id'          => '_cwst_assoc_cws_id',
        'label'       => 'CWS Offer ID',
        'desc_tip'    => true,
        'description' => 'CodesWholesale offer ID for this product.',
        'value'       => esc_attr( $cws_id ),
    ]);
    
    // Profit Type Selection
    woocommerce_wp_select([
        'id'          => '_cwst_profit_type',
        'label'       => 'Profit Type',
        'desc_tip'    => true,
        'description' => 'Choose which profit calculation to use for this product.',
        'value'       => esc_attr( $ptype ),
        'options'     => [
            'gp1'    => "Global Profit 1 (" . wc_price( $gp1 ) . ")",
            'gp2'    => "Global Profit 2 (" . wc_price( $gp2 ) . ")",
            'custom' => 'Custom Profit Amount',
            'none'   => 'No Profit (Disabled)'
        ]
    ]);
    
    // Custom Profit Amount (shown/hidden based on profit type)
    woocommerce_wp_text_input([
        'id'          => '_cwst_custom_profit',
        'label'       => 'Custom Profit Amount',
        'desc_tip'    => true,
        'description' => 'Enter custom profit amount (only used when Profit Type is set to Custom).',
        'value'       => esc_attr( $custom ),
        'type'        => 'number',
        'custom_attributes' => [
            'step' => '0.01',
            'min'  => '0'
        ]
    ]);
    
    echo '<p><strong>Current Stock:</strong> ' . esc_html( $stock ) . ' | <strong>Cost Price:</strong> ' . wc_price( $price ) . '</p>';
    
    // Add Gift & Bundle Toggle Options
    echo '<div class="cwst-gift-bundle-toggles" style="border-top: 1px solid #ddd; padding-top: 15px; margin-top: 15px;">';
    echo '<h4 style="margin-bottom: 10px;">Gift & Bundle Options</h4>';
    
    // Get current values
    $manual_gift = get_post_meta( $post->ID, '_cwst_manual_gift_enabled', true );
    $auto_gift = get_post_meta( $post->ID, '_cwst_auto_gift_enabled', true );
    $manual_bundle = get_post_meta( $post->ID, '_cwst_manual_bundle_enabled', true );
    $auto_bundle = get_post_meta( $post->ID, '_cwst_auto_bundle_enabled', true );
    
    // Manual Gift Toggle
    woocommerce_wp_checkbox([
        'id'          => '_cwst_manual_gift_enabled',
        'label'       => 'Manual Gift',
        'desc_tip'    => true,
        'description' => 'Enable manual gift selection for this product',
        'value'       => $manual_gift,
        'cbvalue'     => 'yes',
    ]);
    
    // Auto Gift Toggle
    woocommerce_wp_checkbox([
        'id'          => '_cwst_auto_gift_enabled',
        'label'       => 'Auto Gift',
        'desc_tip'    => true,
        'description' => 'Enable automated gift assignment based on priority rules',
        'value'       => $auto_gift,
        'cbvalue'     => 'yes',
    ]);
    
    // Manual Bundle Toggle
    woocommerce_wp_checkbox([
        'id'          => '_cwst_manual_bundle_enabled',
        'label'       => 'Manual Bundle',
        'desc_tip'    => true,
        'description' => 'Enable manual bundle creation for this product',
        'value'       => $manual_bundle,
        'cbvalue'     => 'yes',
    ]);
    
    // Auto Bundle Toggle
    woocommerce_wp_checkbox([
        'id'          => '_cwst_auto_bundle_enabled',
        'label'       => 'Auto Bundle',
        'desc_tip'    => true,
        'description' => 'Enable automated bundle assignment based on rules',
        'value'       => $auto_bundle,
        'cbvalue'     => 'yes',
    ]);
    
    echo '</div>';
    
    // Add refresh button for individual product
    echo '<p class="form-field" style="border-top: 1px solid #ddd; padding-top: 15px; margin-top: 15px;">';
    echo '<button type="button" id="cwst-refresh-single" class="button button-secondary" data-product-id="' . esc_attr( $post->ID ) . '">↻ Refresh from CWS</button>';
    echo '<span id="cwst-refresh-status" style="margin-left:10px;"></span>';
    echo '</p>';
    
    echo '</div>';
    
    // Add JavaScript for real-time profit type changes and refresh functionality
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Toggle custom profit field visibility
        function toggleCustomProfit() {
            var profitType = $('#_cwst_profit_type').val();
            var customField = $('#_cwst_custom_profit').closest('.form-field');
            
            if (profitType === 'custom') {
                customField.show();
            } else {
                customField.hide();
            }
        }
        
        // Initialize and bind change event
        toggleCustomProfit();
        $('#_cwst_profit_type').on('change', toggleCustomProfit);
        
        // Individual product refresh
        $('#cwst-refresh-single').on('click', function(e) {
            e.preventDefault();
            
            var $btn = $(this);
            var $status = $('#cwst-refresh-status');
            var productId = $btn.data('product-id');
            
            $btn.prop('disabled', true).text('Refreshing...');
            $status.html('<span style="color:#007cba;">Fetching latest data...</span>');
            
            $.post(ajaxurl, {
                action: 'cwst_refresh_single_product',
                product_id: productId,
                nonce: '<?php echo wp_create_nonce( "cwst_single_refresh" ); ?>'
            })
            .done(function(response) {
                if (response.success) {
                    $status.html('<span style="color:green;">✓ Updated: Stock=' + response.data.stock + ', Price=' + response.data.price_formatted + '</span>');
                    
                    // Update display values
                    var stockPriceText = 'Current Stock: ' + response.data.stock + ' | Cost Price: ' + response.data.price_formatted;
                    $btn.closest('.options_group').find('p').first().html('<strong>' + stockPriceText + '</strong>');
                } else {
                    $status.html('<span style="color:red;">✗ Error: ' + (response.data || 'Unknown error') + '</span>');
                }
            })
            .fail(function() {
                $status.html('<span style="color:red;">✗ Network error occurred</span>');
            })
            .always(function() {
                $btn.prop('disabled', false).text('↻ Refresh from CWS');
                
                setTimeout(function() {
                    $status.fadeOut();
                }, 5000);
            });
        });
    });
    </script>
    <?php
}

/**
 * Save individual product CWS fields including profit type
 */
add_action( 'woocommerce_process_product_meta', 'cwst_save_product_cws_fields', 20 );
function cwst_save_product_cws_fields( $post_id ) {
    // Save CWS Association ID
    if ( isset( $_POST['_cwst_assoc_cws_id'] ) ) {
        $cws_id = sanitize_text_field( $_POST['_cwst_assoc_cws_id'] );
        update_post_meta( $post_id, '_cwst_assoc_cws_id', $cws_id );
    }
    
    // Save Profit Type
    if ( isset( $_POST['_cwst_profit_type'] ) ) {
        $profit_type = sanitize_text_field( $_POST['_cwst_profit_type'] );
        
        // Validate profit type
        $valid_types = ['gp1', 'gp2', 'custom', 'none'];
        if ( in_array( $profit_type, $valid_types ) ) {
            update_post_meta( $post_id, '_cwst_profit_type', $profit_type );
            
            // Handle custom profit amount
            $custom_profit = 0; // Default value
            if ( $profit_type === 'custom' && isset( $_POST['_cwst_custom_profit'] ) ) {
                $custom_profit = floatval( $_POST['_cwst_custom_profit'] );
                update_post_meta( $post_id, '_cwst_custom_profit', $custom_profit );
            } elseif ( $profit_type !== 'custom' ) {
                // Clear custom profit if not using custom type
                delete_post_meta( $post_id, '_cwst_custom_profit' );
            } else {
                // Get existing custom profit value if profit type is custom but POST value not set
                $custom_profit = floatval( get_post_meta( $post_id, '_cwst_custom_profit', true ) );
            }
            
            // Recalculate selling price with new profit type
            $cost_price = floatval( get_post_meta( $post_id, '_cwst_last_price', true ) );
            if ( $cost_price > 0 ) {
                $selling_price = cwst_calculate_and_save_selling_price( $post_id, $cost_price );
                cwst_forward_selling_price_to_wc( $post_id, $selling_price );
            }
        }
    }
    
    // Save Gift & Bundle Toggle Options
    $gift_bundle_fields = [
        '_cwst_manual_gift_enabled',
        '_cwst_auto_gift_enabled', 
        '_cwst_manual_bundle_enabled',
        '_cwst_auto_bundle_enabled'
    ];
    
    foreach ( $gift_bundle_fields as $field ) {
        if ( isset( $_POST[$field] ) ) {
            update_post_meta( $post_id, $field, 'yes' );
        } else {
            update_post_meta( $post_id, $field, 'no' );
        }
    }
}