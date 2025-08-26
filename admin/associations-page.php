<?php
defined( 'ABSPATH' ) || exit;

// ── Load our pricing & conversion helpers ───────────────────────────
require_once __DIR__ . '/../includes/price-sync.php';

/**
 * Register “Associations” under our settings menu
 */
add_action( 'admin_menu', function() {
    add_submenu_page(
        'cwst-settings',
        'CWS Associations',
        'Associations',
        'manage_options',
        'cwst-associations',
        'cwst_render_associations_page'
    );
} );

// Bail early on any admin page except our Associations screen
if ( ! ( is_admin() && isset( $_GET['page'] ) && $_GET['page'] === 'cwst-associations' ) ) {
    return;
}

/**
 * Render the Associations UI
 */
function cwst_render_associations_page() {

    // ── Flush transients manually ─────────────────────────────────────
    if ( isset( $_GET['cwst_flush_assoc_cache'] ) ) {
        if ( function_exists( 'cwst_clear_mode_caches' ) ) {
            cwst_clear_mode_caches();
        } else {
            // Fallback: clear old-style caches
            global $wpdb;
            $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_cwst_product_%'" );
            $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_cwst_product_%'" );
            delete_transient( 'cwst_token' );
        }

        echo '<div class="notice notice-success is-dismissible cwst-auto-dismiss"><p><span class="cwst-icon-check">Association cache flushed.</span> Re-upload CSV to fetch fresh metadata.</p></div>';
    }

    // ── HANDLE POST: Save Business Settings ───────────────────────────
    if (
        isset( $_POST['cwst_business_nonce'] )
        && wp_verify_nonce( $_POST['cwst_business_nonce'], 'cwst_business' )
    ) {
        update_option( 'cwst_pp',       floatval( $_POST['cwst_pp']       ?? 0 ) );
        update_option( 'cwst_adv',      floatval( $_POST['cwst_adv']      ?? 0 ) );
        update_option( 'cwst_gp1',      floatval( $_POST['cwst_gp1']      ?? 0 ) );
        update_option( 'cwst_gp2',      floatval( $_POST['cwst_gp2']      ?? 0 ) );
        update_option( 'cwst_cust_def', floatval( $_POST['cwst_cust_def'] ?? 0 ) );

        $auto_refresh = isset( $_POST['cwst_auto_refresh_on_save'] );
        
        echo '<div class="notice notice-success is-dismissible cwst-auto-dismiss"><p>Business Pricing Settings Saved.</p></div>';
        
        // If auto-refresh is enabled, trigger client-side refresh
        if ( $auto_refresh ) {
            echo '<script>
                document.addEventListener("DOMContentLoaded", function() {
                    setTimeout(() => {
                        if (window.cwstRefresher) {
                            console.log("Auto-triggering stock & prices refresh after business settings save...");
                            window.cwstRefresher.startRefresh("stock_prices");
                        } else {
                            console.log("CWSTRefresher not available for auto-refresh");
                        }
                    }, 1500);
                });
            </script>';
        }
    }

    $pp  = get_option( 'cwst_pp',       0 );
    $adv = get_option( 'cwst_adv',      0 );
    $gp1 = get_option( 'cwst_gp1',      0 );
    $gp2 = get_option( 'cwst_gp2',      0 );
    $cd  = get_option( 'cwst_cust_def', 0 );

    echo '<div class="wrap" style="margin-top:0;"><h1 style="margin-top:0;">CWS Associations + Pricing</h1>';
    echo '<style>
        .profit-gp1      { background:#d1e7dd; color:#0f5132; }
        .profit-gp2      { background:#cff4fc; color:#055160; }
        .profit-custom   { background:#f8d7da; color:#842029; }
        .profit-none     { background:#e2e3e5; color:#41464b; }
        
        /* Enhanced Business Settings Styling - Ultra Compact Version */
        .cwst-business-settings {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border: 1px solid #e1e5e9;
            border-radius: 8px;
            padding: 12px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }
        .cwst-business-settings:hover {
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
            transform: translateY(-1px);
        }
        .cwst-business-settings h2 {
            color: #1a73e8;
            font-size: 16px;
            font-weight: 600;
            margin-top: 0 !important;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .cwst-business-settings h2::before {
            content: "⚙️";
            font-size: 14px;
        }
        .cwst-business-settings .form-table th {
            color: #5f6368;
            font-weight: 500;
            padding: 3px 0;
            width: 140px;
            font-size: 12px;
        }
        .cwst-business-settings .form-table td {
            padding: 3px 0;
        }
        .cwst-business-settings input[type="number"] {
            border: 1px solid #e8eaed;
            border-radius: 4px;
            padding: 4px 8px;
            font-size: 12px;
            transition: all 0.2s ease;
            width: 85px;
        }
        .cwst-business-settings input[type="number"]:focus {
            border-color: #1a73e8;
            box-shadow: 0 0 0 1px rgba(26, 115, 232, 0.1);
            outline: none;
        }
        .cwst-business-settings input[type="checkbox"] {
            transform: scale(1.0);
            margin-right: 5px;
        }
        .cwst-business-settings label {
            color: #5f6368;
            font-size: 12px;
            cursor: pointer;
        }
        .cwst-business-settings .button-primary {
            background: linear-gradient(135deg, #1a73e8 0%, #1557b0 100%);
            border: none;
            border-radius: 5px;
            padding: 6px 12px;
            font-weight: 500;
            font-size: 12px;
            box-shadow: 0 1px 3px rgba(26, 115, 232, 0.3);
            transition: all 0.2s ease;
            margin-bottom: 0 !important;
        }
        .cwst-business-settings .button-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(26, 115, 232, 0.4);
        }
        .cwst-business-settings .submit {
            margin-bottom: 0 !important;
            padding-bottom: 0 !important;
        }
        
        /* Enhanced Formula Box Styling - Ultra Compact Version */
        .cwst-formula-box {
            background: linear-gradient(135deg, #f8f9fa 0%, #e8f0fe 100%);
            border: 1px solid #dadce0;
            border-radius: 8px;
            padding: 12px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .cwst-formula-box::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, #1a73e8, #34a853, #fbbc04, #ea4335);
        }
        .cwst-formula-box:hover {
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
            transform: translateY(-1px);
        }
        .cwst-formula-box h2 {
            color: #1a73e8;
            font-size: 14px;
            font-weight: 600;
            margin-top: 0 !important;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .cwst-formula-box h2::before {
            content: "🧮";
            font-size: 12px;
        }
        .cwst-formula-box p {
            background: #ffffff;
            border: 1px solid #e8eaed;
            border-radius: 4px;
            padding: 8px;
            font-family: "SF Mono", "Monaco", "Inconsolata", "Roboto Mono", monospace !important;
            font-size: 11px !important;
            color: #202124;
            margin: 0;
            font-weight: 500;
            box-shadow: inset 0 1px 1px rgba(0, 0, 0, 0.1);
            line-height: 1.2;
        }
        
        /* API Mode Indicator Styling - Compact Version */
        .cwst-mode-indicator {
            background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
            border: 1px solid;
            border-radius: 6px;
            padding: 4px 8px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-weight: 600;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: all 0.2s ease;
            min-width: 70px;
            justify-content: center;
            margin-top: 6px;
        }
        .cwst-mode-indicator.cwst-mode-live {
            border-color: #34a853;
            color: #34a853;
            background: linear-gradient(135deg, #fff 0%, #e8f5e8 100%);
        }
        .cwst-mode-indicator.cwst-mode-sandbox {
            border-color: #d93025;
            color: #d93025;
            background: linear-gradient(135deg, #fff 0%, #fce8e6 100%);
        }
        .cwst-mode-indicator:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
        }
        .cwst-mode-indicator .mode-icon {
            font-size: 10px;
            animation: pulse 2s infinite;
        }
        .cwst-mode-indicator .mode-text {
            font-weight: 700;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        
        /* Refresh Status Indicator */
        .cwst-refresh-status {
            margin-left: 6px;
            font-size: 10px;
            opacity: 0.8;
            transition: all 0.3s ease;
        }
        .cwst-refresh-status.refreshing {
            color: #007cba;
            animation: spin 1s linear infinite;
        }
        .cwst-refresh-status.updated {
            color: #00a32a;
            animation: fadeSuccess 3s ease-out;
        }
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        @keyframes fadeSuccess {
            0% { opacity: 1; color: #00a32a; }
            70% { opacity: 1; color: #00a32a; }
            100% { opacity: 0.8; color: inherit; }
        }
        
        /* Icon Classes - CSS Content Approach for Consistent Display */
        .cwst-icon-refresh::before {
            content: "🔄";
            margin-right: 6px;
        }
        .cwst-icon-import::before {
            content: "📥";
            margin-right: 6px;
        }
        .cwst-icon-check::before {
            content: "✓";
            margin-right: 4px;
        }
        
        /* Fix rendering in table cells and indicators */
        .cwst-loading-text {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-style: normal;
        }
    </style>';
    echo '<div style="display:flex;gap:0.8em;margin-bottom:10px;">';

    echo '<div style="flex:1;" class="cwst-business-settings">';
    echo '<h2>Business Pricing Settings</h2>';
    echo '<form method="post">';
    wp_nonce_field( 'cwst_business', 'cwst_business_nonce' );
    echo '<table class="form-table">';
    echo '<tr><th>Payment Processing (%)</th><td><input type="number" step="0.01" name="cwst_pp" value="' . esc_attr( $pp ) . '" /></td></tr>';
    echo '<tr><th>Advertising (CPA)</th><td><input type="number" step="0.01" name="cwst_adv" value="' . esc_attr( $adv ) . '" /></td></tr>';
    echo '<tr><th>Global Profit 1</th><td><input type="number" step="0.01" name="cwst_gp1" value="' . esc_attr( $gp1 ) . '" /></td></tr>';
    echo '<tr><th>Global Profit 2</th><td><input type="number" step="0.01" name="cwst_gp2" value="' . esc_attr( $gp2 ) . '" /></td></tr>';
    echo '<tr><th>Default Custom Profit</th><td><input type="number" step="0.01" name="cwst_cust_def" value="' . esc_attr( $cd ) . '" /></td></tr>';
    echo '<tr><th>Auto-refresh Prices</th><td><label><input type="checkbox" name="cwst_auto_refresh_on_save" value="1" checked /> Automatically refresh stock & prices after saving settings</label></td></tr>';
    echo '</table>';
    submit_button( 'Save Settings' );
    echo '</form>';
    echo '</div>';

    $formula = '( Buy + ' . wc_price( $adv ) . ' + Profit ) × (1 + ' . esc_html( $pp ) . '%)';
    echo '<div style="flex:1;" class="cwst-formula-box">';
    echo '<h2>Selling Price Formula</h2>';
    echo '<p>' . $formula . '</p>';
    
    // API Mode Indicator - Compact version inside formula box
    $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
    $mode_class = $use_sandbox ? 'sandbox' : 'live';
    $mode_text = $use_sandbox ? 'SANDBOX' : 'LIVE';
    echo '<div class="cwst-mode-indicator cwst-mode-' . $mode_class . '">';
    echo '<span class="mode-icon">' . ($use_sandbox ? '🔴' : '🟢') . '</span>';
    echo '<span class="mode-text">' . $mode_text . '</span>';
    echo '<span class="cwst-refresh-status" id="cwst-mode-refresh-status"></span>';
    echo '</div>';
    
    echo '</div>';
    
    echo '</div><hr style="margin:10px 0;">';

    // CSV Preview
    if (
        ! empty( $_FILES['cwst_csv_file']['tmp_name'] )
        && isset( $_POST['cwst_csv_nonce'] )
        && wp_verify_nonce( $_POST['cwst_csv_nonce'], 'cwst_csv_preview' )
    ) {
        $upload = wp_upload_dir();
        $tmp = trailingslashit( $upload['basedir'] ) . 'cwst-import-' . time() . '.csv';
        move_uploaded_file( $_FILES['cwst_csv_file']['tmp_name'], $tmp );

        $rows = [];
        if ( $fh = fopen( $tmp, 'r' ) ) {
            while ( ( $line = fgetcsv( $fh ) ) !== false ) {
                $woo = trim( $line[0] ?? '' );
                $cws = trim( $line[1] ?? '' );
                if ( $woo && $cws ) {
                    $rows[] = [ intval( $woo ), sanitize_text_field( $cws ) ];
                }
            }
            fclose( $fh );
        }

        // Store CSV data in transient for AJAX batch processing
        $preview_key = 'cwst_csv_preview_' . time() . '_' . md5( uniqid( rand(), true ) );
        set_transient( $preview_key, $rows, 600 ); // 10 minutes
        
        echo '<h2>CSV Preview (' . count( $rows ) . ' rows)</h2>';
        echo '<div id="cwst-csv-preview-status">Loading preview data...</div>';
        echo '<table class="widefat striped" id="cwst-csv-preview-table"><thead><tr><th>Woo ID</th><th>Product</th><th>CWS UUID</th><th>CWS Name</th></tr></thead><tbody id="cwst-csv-preview-body">';
        
        // Pre-populate table with basic data (no API calls yet)
        foreach ( $rows as $index => list( $woo_id, $cws_uuid ) ) {
            $woo_name = get_the_title( $woo_id ) ?: '<em>Unknown ID</em>';
            echo '<tr id="cwst-row-' . $index . '"><td>' . esc_html( $woo_id ) . '</td><td>' . esc_html( $woo_name ) . '</td><td>' . esc_html( $cws_uuid ) . '</td><td class="cwst-cws-name">Loading...</td></tr>';
        }
        echo '</tbody></table>';
        
        // Add AJAX batch loader for CWS names
        ?>
        <script>
        jQuery(document).ready(function($) {
            const previewKey = '<?php echo esc_js( $preview_key ); ?>';
            const totalRows = <?php echo count( $rows ); ?>;
            let processedRows = 0;
            let currentBatch = 0;
            const batchSize = 10; // Smaller batches for CSV preview
            
            function updateStatus(message) {
                $('#cwst-csv-preview-status').html(message);
            }
            
            function processBatch() {
                const startIndex = currentBatch * batchSize;
                if (startIndex >= totalRows) {
                    updateStatus('✓ Preview complete - ' + totalRows + ' rows loaded');
                    return;
                }
                
                updateStatus('Loading batch ' + (currentBatch + 1) + '... (' + processedRows + '/' + totalRows + ')');
                
                $.post(ajaxurl, {
                    action: 'cwst_csv_preview_batch',
                    preview_key: previewKey,
                    start_index: startIndex,
                    batch_size: batchSize,
                    nonce: '<?php echo wp_create_nonce( 'cwst_csv_preview_batch' ); ?>'
                })
                .done(function(response) {
                    if (response.success && response.data.items) {
                        response.data.items.forEach(function(item) {
                            $('#cwst-row-' + item.index + ' .cwst-cws-name').html(item.cws_name);
                            processedRows++;
                        });
                        currentBatch++;
                        setTimeout(processBatch, 500); // Small delay between batches
                    } else {
                        updateStatus('Error loading batch: ' + (response.data || 'Unknown error'));
                    }
                })
                .fail(function() {
                    updateStatus('Network error loading batch ' + (currentBatch + 1));
                });
            }
            
            // Start processing
            processBatch();
        });
        </script>
        <?php

        echo '<form method="post">';
        wp_nonce_field( 'cwst_csv_import', 'cwst_csv_import_nonce' );
        echo '<input type="hidden" name="cwst_csv_tmp"  value="' . esc_attr( $tmp ) . '" />';
        echo '<input type="hidden" name="cwst_csv_data" value="' . esc_attr( wp_json_encode( $rows ) ) . '" />';
        submit_button( 'Confirm Import', 'primary', 'cwst_csv_import', false );
        echo '</form>';
        return;
    }
    
    
    
        // ── HANDLE POST: Bulk Profit Change & Priority Settings ──────────────────
    if (
        'POST' === $_SERVER['REQUEST_METHOD']
        && isset( $_POST['bulk_apply'], $_POST['cwst_bulk_nonce'] )
        && wp_verify_nonce( $_POST['cwst_bulk_nonce'], 'cwst_bulk_profit' )
    ) {
        $selected    = array_map( 'intval', $_POST['cwst_select'] ?? [] );
        $bulk_type   = sanitize_text_field( $_POST['cwst_bulk_type']   ?? 'gp1' );
        $bulk_custom = floatval( $_POST['cwst_bulk_custom'] ?? 0 );
        $count       = 0;
        $token       = cwst_get_token();

        foreach ( $selected as $pid ) {
            // Handle priority settings
            if ( $bulk_type === 'priority_local' ) {
                if ( function_exists( 'cwst_set_fulfillment_priority' ) ) {
                    cwst_set_fulfillment_priority( $pid, 'local_first' );
                    $count++;
                }
                continue;
            } elseif ( $bulk_type === 'priority_cws' ) {
                if ( function_exists( 'cwst_set_fulfillment_priority' ) ) {
                    cwst_set_fulfillment_priority( $pid, 'cws_first' );
                    $count++;
                }
                continue;
            }

            // Handle profit type changes (existing logic)
            update_post_meta( $pid, '_cwst_profit_type', $bulk_type );
            if ( $bulk_type === 'custom' ) {
                update_post_meta( $pid, '_cwst_custom_profit', $bulk_custom );
            } else {
                delete_post_meta( $pid, '_cwst_custom_profit' );
            }

            $raw_eur = floatval( get_post_meta( $pid, '_cwst_last_price_eur', true ) );
            if ( ! $raw_eur ) {
                $cws_id = get_post_meta( $pid, '_cwst_assoc_cws_id', true );
                if ( $cws_id && $token ) {
                    $data = cwst_fetch_product( $cws_id, $token );
                    $raw_eur = floatval( $data['raw_eur'] ?? 0 );
                    update_post_meta( $pid, '_cwst_last_price_eur', $raw_eur );
                }
            }

            $cost = cwst_convert_eur_to_store_currency( $raw_eur );
            update_post_meta( $pid, '_cwst_last_price', $cost );

            if ( $cost > 0 ) {
                $sell = cwst_calculate_and_save_selling_price( $pid, $cost );
                cwst_forward_selling_price_to_wc( $pid, $sell );
            }

            $count++;
        }

        // Display success message based on action type
        if ( $bulk_type === 'priority_local' ) {
            echo '<div class="notice notice-success is-dismissible cwst-auto-dismiss"><p><span class="cwst-icon-check">Set ' . esc_html( $count ) . ' products to Priority: Local First.</span></p></div>';
        } elseif ( $bulk_type === 'priority_cws' ) {
            echo '<div class="notice notice-success is-dismissible cwst-auto-dismiss"><p><span class="cwst-icon-check">Set ' . esc_html( $count ) . ' products to Priority: CWS First.</span></p></div>';
        } else {
            echo '<div class="notice notice-success is-dismissible cwst-auto-dismiss"><p><span class="cwst-icon-check">Applied profit to ' . esc_html( $count ) . ' products.</span></p></div>';
        }
    }

    // ── PRODUCT TABLE WITH PAGINATION & FILTERING ──────────────────────
    
    // Handle pagination and filtering parameters
    $per_page = isset( $_GET['per_page'] ) ? absint( $_GET['per_page'] ) : 50;
    $per_page = in_array( $per_page, [50, 100, 500, 1000, 1500, 2000] ) ? $per_page : 50;
    $current_page = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;
    $category_filter = isset( $_GET['product_cat'] ) ? sanitize_text_field( $_GET['product_cat'] ) : '';
    
    // Build query args
    $query_args = [
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => $per_page,
        'paged'          => $current_page,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ];
    
    // Add category filtering if selected
    if ( $category_filter ) {
        $query_args['tax_query'] = [[
            'taxonomy' => 'product_cat',
            'field'    => 'slug',
            'terms'    => $category_filter,
        ]];
    }
    
    $products_query = new WP_Query( $query_args );
    $products = $products_query->posts;
    $total_products = $products_query->found_posts;
    $total_pages = $products_query->max_num_pages;
    $token = cwst_get_token();

    echo '<form method="post">';
    wp_nonce_field( 'cwst_bulk_profit', 'cwst_bulk_nonce' );

    // ✅ FILTERING & PAGINATION CONTROLS
    echo '<div style="margin-bottom:1em;display:flex;gap:1em;align-items:center;flex-wrap:wrap;">';
    
    // Bulk profit controls
    echo '<div style="display:flex;gap:0.5em;align-items:center;">';
    echo '<strong>Change Selected to:</strong> ';
    echo '<select name="cwst_bulk_type">';
    echo   '<option value="gp1">Global Profit 1</option>';
    echo   '<option value="gp2">Global Profit 2</option>';
    echo   '<option value="custom">Custom Profit</option>';
    echo   '<option value="none">Disabled</option>';
    if ( function_exists('cwst_is_local_stock_enabled') && cwst_is_local_stock_enabled() ) {
        echo   '<optgroup label="Fulfillment Priority">';
        echo   '<option value="priority_local">Priority: Local First</option>';
        echo   '<option value="priority_cws">Priority: CWS First</option>';
        echo   '</optgroup>';
    }
    echo '</select> ';
    echo '<input type="number" step="0.01" name="cwst_bulk_custom" style="width:5em" value="' . esc_attr( $cd ) . '" /> ';
    submit_button( 'Apply to Selected', 'secondary', 'bulk_apply', false );
    echo '</div>';
    
    // Category filter
    echo '<div style="display:flex;gap:0.5em;align-items:center;">';
    echo '<strong>Filter by Category:</strong> ';
    echo '<select onchange="cwstHandleCategoryFilter(this.value)" name="product_cat" style="min-width:200px;">';
    echo '<option value=""' . ( empty( $category_filter ) ? ' selected' : '' ) . '>All Categories</option>';
    
    $categories = get_terms([
        'taxonomy' => 'product_cat',
        'hide_empty' => true,
    ]);
    
    foreach ( $categories as $cat ) {
        $is_selected = ( $category_filter === $cat->slug );
        echo '<option value="' . esc_attr( $cat->slug ) . '"' . ( $is_selected ? ' selected' : '' ) . '>' . esc_html( $cat->name ) . ' (' . $cat->count . ')</option>';
    }
    echo '</select>';
    
    // Show current filter status if active
    if ( $category_filter ) {
        $filtered_cat = get_term_by( 'slug', $category_filter, 'product_cat' );
        if ( $filtered_cat ) {
            echo '<span style="color:#007cba;font-weight:bold;margin-left:10px;">Filtered by: ' . esc_html( $filtered_cat->name ) . '</span>';
        }
    }
    
    echo '</div>';
    
    // Per page selector
    echo '<div style="display:flex;gap:0.5em;align-items:center;">';
    echo '<strong>Show:</strong> ';
    echo '<select onchange="cwstHandlePerPageFilter(this.value)" name="per_page">';
    foreach ( [50, 100, 500, 1000, 1500, 2000] as $option ) {
        $selected = ( $per_page == $option ) ? ' selected' : '';
        echo '<option value="' . $option . '"' . $selected . '>' . $option . ' products</option>';
    }
    echo '</select>';
    echo '</div>';
    
    echo '</div>';

    // Pagination info
    $start = ( $current_page - 1 ) * $per_page + 1;
    $end = min( $current_page * $per_page, $total_products );
    echo '<p><em>Showing ' . $start . '-' . $end . ' of ' . $total_products . ' products</em></p>';

    echo '<table class="widefat striped fixed cwst-assoc-table">'
       . '<thead><tr>'
       . '<th><input type="checkbox" id="cwst_select_all"/></th>'
       . '<th>Product</th>'
       . '<th>Woo ID</th>'
       . '<th>CodesWholesale ID</th>'
       . '<th>Name</th>'
       . '<th>Platform</th>'
       . '<th>Stock</th>'
       . '<th>Local Stock</th>'
       . '<th>Buy (EUR)</th>'
       . '<th>Buy (' . esc_html( get_woocommerce_currency() ) . ')</th>'
       . '<th>Sell (' . esc_html( get_woocommerce_currency() ) . ')</th>'
       . '<th>MSRP (' . esc_html( get_woocommerce_currency() ) . ')</th>'
       . '<th>Profit</th>'
       . '</tr></thead><tbody>';

    foreach ( $products as $p ) {
        $pid     = $p->ID;
        $title   = esc_html( get_the_title( $pid ) );
        $cws_map = get_post_meta( $pid, '_cwst_assoc_cws_id', true );

        // 📋 Mode-Specific Cached Data: Separate storage prevents cross-contamination
        $use_sandbox = (bool) get_option( 'cwst_use_sandbox', false );
        $mode_suffix = $use_sandbox ? '_sandbox' : '_live';
        
        $prod = [
            'price_eur' => get_post_meta( $pid, '_cwst_last_price_eur' . $mode_suffix, true ),
            'price'     => get_post_meta( $pid, '_cwst_last_price' . $mode_suffix,     true ),
            'stock'     => get_post_meta( $pid, '_cwst_last_stock' . $mode_suffix,     true ),
            'name'      => get_post_meta( $pid, '_cwst_last_name' . $mode_suffix,      true ),
        ];
        
        // 🔄 If mode-specific cache is empty, show appropriate fallback
        $has_mode_data = !empty( $prod['name'] ) || !empty( $prod['price_eur'] );
        if ( !$has_mode_data ) {
            if ( $use_sandbox ) {
                // SANDBOX: Show empty/loading state to indicate no sandbox data cached yet
                $prod = [
                    'price_eur' => 0,
                    'price'     => 0,
                    'stock'     => 0,
                    'name'      => '⏳ Loading sandbox data...',
                ];
            } else {
                // LIVE: Can fallback to legacy keys for backward compatibility
                $prod = [
                    'price_eur' => get_post_meta( $pid, '_cwst_last_price_eur', true ) ?: 0,
                    'price'     => get_post_meta( $pid, '_cwst_last_price',     true ) ?: 0,
                    'stock'     => get_post_meta( $pid, '_cwst_last_stock',     true ) ?: 0,
                    'name'      => get_post_meta( $pid, '_cwst_last_name',      true ) ?: 'Loading...',
                ];
            }
        }

        $sell = floatval( get_post_meta( $pid, '_cwst_selling_price', true ) );

        $cws_stock     = intval(   $prod['stock']     ?? 0 );
        $cws_price_eur = floatval( $prod['price_eur'] ?? 0 );
        $cws_price     = floatval( $prod['price']     ?? 0 );
        $name          = $prod['name']
                       ? esc_html( $prod['name'] )
                       : '<span style="color:red;">Unknown</span>';

        $ptype = get_post_meta( $pid, '_cwst_profit_type', true ) ?: 'gp1';
        $cp    = floatval( get_post_meta( $pid, '_cwst_custom_profit', true ) );
        switch ( $ptype ) {
            case 'gp2':    $label  = 'Profit 2'; $amount = $gp2; break;
            case 'custom': $label  = 'Custom';   $amount = $cp;  break;
            case 'none':   $label  = 'Disabled'; $amount = 0;    break;
            default:       $label  = 'Profit 1'; $amount = $gp1; break;
        }

        echo '<tr>';
        echo '<td><input type="checkbox" name="cwst_select[]" class="cwst_select_row" value="' . esc_attr( $pid ) . '"/></td>';
        echo '<td>' . $title . '</td>';
        echo '<td><code>' . esc_html( $pid ) . '</code></td>';
        echo '<td>' . esc_html( $cws_map ) . '</td>';
        echo '<td>' . esc_html( $name ) . '</td>';
        
        // Platform column - get from stored meta or mode-specific cache
        $cws_platform = get_post_meta( $pid, '_cwst_cws_platform' . $mode_suffix, true );
        if ( empty( $cws_platform ) ) {
            $cws_platform = get_post_meta( $pid, '_cwst_cws_platform', true ); // Fallback to legacy
        }
        $platform_display = ! empty( $cws_platform ) ? esc_html( $cws_platform ) : '—';
        echo '<td>' . $platform_display . '</td>';
        
        echo '<td>' . esc_html( $cws_stock ) . '</td>';
        
        // Local Stock Column
        $local_stock_count = function_exists('cwst_get_local_stock_count') ? cwst_get_local_stock_count( $pid ) : 0;
        $local_priority = function_exists('cwst_get_fulfillment_priority') ? cwst_get_fulfillment_priority( $pid ) : 'cws_first';
        
        // Color coding for local stock
        if ( $local_stock_count > 0 ) {
            $stock_color = '#28a745'; // Green for available stock
            $stock_display = $local_stock_count;
        } else {
            $stock_color = '#6c757d'; // Gray for no stock
            $stock_display = '0';
        }
        
        // Priority indicator - show when local stock exists
        $priority_indicator = '';
        if ( $local_stock_count > 0 && !empty( $cws_map ) ) {
            if ( $cws_stock > 0 ) {
                // Both CWS and local stock available - show configured priority
                $priority_indicator = $local_priority === 'local_first' 
                    ? ' <small style="color:#007cba;">(Local 1st)</small>' 
                    : ' <small style="color:#666;">(CWS 1st)</small>';
            } else {
                // CWS out of stock but local available - show local only
                $priority_indicator = ' <small style="color:#007cba;">(Local Only)</small>';
            }
        }
        
        echo '<td style="color:' . $stock_color . ';font-weight:bold;">' . $stock_display . $priority_indicator . '</td>';
        
        echo '<td>' . wc_price( $cws_price_eur, [ 'currency' => 'EUR' ] ) . '</td>';
        echo '<td>' . wc_price( $cws_price ) . '</td>';
        echo '<td>' . wc_price( $sell ) . '</td>';
        
        // Get MSRP from Ademti MSRP plugin
        $msrp_price = get_post_meta( $pid, '_msrp_price', true );
        if ( $msrp_price && is_numeric( $msrp_price ) && $msrp_price > 0 ) {
            echo '<td>' . wc_price( $msrp_price ) . '</td>';
        } else {
            echo '<td><span style="color:#999;">—</span></td>';
        }
        
        echo '<td class="profit-' . esc_attr( $ptype ) . '">' . esc_html( "{$label} ({$amount})" ) . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table>';

    // ✅ PAGINATION NAVIGATION
    if ( $total_pages > 1 ) {
        echo '<div style="margin:20px 0;text-align:center;">';
        
        $base_url = remove_query_arg( 'paged' );
        $base_url = add_query_arg( [
            'per_page' => $per_page,
            'product_cat' => $category_filter,
        ], $base_url );
        
        // Previous page
        if ( $current_page > 1 ) {
            $prev_url = add_query_arg( 'paged', $current_page - 1, $base_url );
            echo '<a href="' . esc_url( $prev_url ) . '" class="button">« Previous</a> ';
        }
        
        // Page numbers (show max 10 pages)
        $start_page = max( 1, $current_page - 5 );
        $end_page = min( $total_pages, $current_page + 5 );
        
        for ( $p = $start_page; $p <= $end_page; $p++ ) {
            if ( $p == $current_page ) {
                echo '<span class="button button-primary" style="margin:0 2px;">' . $p . '</span> ';
            } else {
                $page_url = add_query_arg( 'paged', $p, $base_url );
                echo '<a href="' . esc_url( $page_url ) . '" class="button" style="margin:0 2px;">' . $p . '</a> ';
            }
        }
        
        // Next page
        if ( $current_page < $total_pages ) {
            $next_url = add_query_arg( 'paged', $current_page + 1, $base_url );
            echo '<a href="' . esc_url( $next_url ) . '" class="button">Next »</a>';
        }
        
        echo '</div>';
    }

    // ── Buttons & Forms ────────────────────────────────────────────────
    echo '<div style="margin-top:1em;display:flex;gap:1em;align-items:center;flex-wrap:wrap;">',
         '<button id="cwst_refresh_price_stock" class="button button-secondary cwst-icon-refresh" type="button">'
           . 'Refresh Stock & Prices'
         . '</button>',
         '<button id="cwst_refresh_associations" class="button button-primary cwst-icon-refresh" type="button">'
           . 'Refresh All Associations'
         . '</button>',
         '<a href="' . esc_url( add_query_arg( 'cwst_flush_assoc_cache', '1' ) ) . '" class="button button-secondary">Clear Association Cache</a>',
         '<span style="color:#666;font-style:italic;">Stock & Prices: Updates existing associations only | All Associations: Processes all products with CWS IDs</span>',
         '</div>',
         '</form>';

    // ── JS: Select All & Filtering ─────────────────────────────────────
    ?>
    <script>
        document.getElementById("cwst_select_all").addEventListener("change", function(){
            document.querySelectorAll(".cwst_select_row").forEach(cb => cb.checked = this.checked);
        });
        
        function cwstHandleCategoryFilter(category) {
            const url = new URL(window.location);
            if (category) {
                url.searchParams.set("product_cat", category);
            } else {
                url.searchParams.delete("product_cat");
            }
            url.searchParams.delete("paged"); // Reset to page 1
            window.location.href = url.toString();
        }
        
        function cwstHandlePerPageFilter(perPage) {
            const url = new URL(window.location);
            url.searchParams.set("per_page", perPage);
            url.searchParams.delete("paged"); // Reset to page 1
            window.location.href = url.toString();
        }
        
        // Auto-dismiss notifications after 5 seconds
        document.addEventListener("DOMContentLoaded", function() {
            const autoDismissNotices = document.querySelectorAll(".cwst-auto-dismiss");
            autoDismissNotices.forEach(notice => {
                // Add close button
                if (!notice.querySelector(".notice-dismiss")) {
                    const closeBtn = document.createElement("button");
                    closeBtn.type = "button";
                    closeBtn.className = "notice-dismiss";
                    closeBtn.innerHTML = "<span class=\"screen-reader-text\">Dismiss this notice.</span>";
                    closeBtn.onclick = () => notice.style.display = "none";
                    notice.appendChild(closeBtn);
                }
                
                // Auto-dismiss after 5 seconds
                setTimeout(() => {
                    notice.style.transition = "opacity 0.3s ease-out";
                    notice.style.opacity = "0";
                    setTimeout(() => {
                        if (notice.parentNode) {
                            notice.style.display = "none";
                        }
                    }, 300);
                }, 5000);
            });
            
            // Connect spinner to "Refresh All Associations" button
            const refreshAllBtn = document.getElementById("cwst_refresh_associations");
            if (refreshAllBtn) {
                refreshAllBtn.addEventListener("click", function() {
                    // Show spinner in mode indicator
                    const refreshStatus = document.getElementById("cwst-mode-refresh-status");
                    if (refreshStatus) {
                        refreshStatus.innerHTML = "🔄";
                        refreshStatus.classList.add("refreshing");
                        refreshStatus.title = "Refreshing all associations...";
                    }
                    
                    // Start the normal refresh process
                    if (window.cwstRefresher) {
                        window.cwstRefresher.startRefresh("associations");
                        
                        // Set up completion handler for spinner
                        const originalComplete = window.cwstRefresher.onComplete;
                        window.cwstRefresher.onComplete = function() {
                            if (refreshStatus) {
                                refreshStatus.classList.remove("refreshing");
                                refreshStatus.classList.add("updated");
                                refreshStatus.innerHTML = "✓";
                                refreshStatus.title = "Associations refresh completed";
                                
                                // Auto-hide success indicator after 3 seconds
                                setTimeout(() => {
                                    refreshStatus.classList.remove("updated");
                                    refreshStatus.innerHTML = "";
                                    refreshStatus.title = "";
                                }, 3000);
                            }
                            
                            // Restore original callback
                            if (originalComplete) {
                                originalComplete.apply(this, arguments);
                            }
                        };
                    }
                });
            }
            
            // Also connect to "Refresh Stock & Prices" button
            const refreshStockBtn = document.getElementById("cwst_refresh_price_stock");
            if (refreshStockBtn) {
                refreshStockBtn.addEventListener("click", function() {
                    // Show spinner in mode indicator
                    const refreshStatus = document.getElementById("cwst-mode-refresh-status");
                    if (refreshStatus) {
                        refreshStatus.innerHTML = "🔄";
                        refreshStatus.classList.add("refreshing");
                        refreshStatus.title = "Refreshing stock & prices...";
                    }
                    
                    // Start the normal refresh process
                    if (window.cwstRefresher) {
                        window.cwstRefresher.startRefresh("stock_prices");
                        
                        // Set up completion handler for spinner
                        const originalComplete = window.cwstRefresher.onComplete;
                        window.cwstRefresher.onComplete = function() {
                            if (refreshStatus) {
                                refreshStatus.classList.remove("refreshing");
                                refreshStatus.classList.add("updated");
                                refreshStatus.innerHTML = "✓";
                                refreshStatus.title = "Stock & prices refresh completed";
                                
                                // Auto-hide success indicator after 3 seconds
                                setTimeout(() => {
                                    refreshStatus.classList.remove("updated");
                                    refreshStatus.innerHTML = "";
                                    refreshStatus.title = "";
                                }, 3000);
                            }
                            
                            // Restore original callback
                            if (originalComplete) {
                                originalComplete.apply(this, arguments);
                            }
                        };
                    }
                });
            }
        });
        
        // Separate function to check if background refresh should trigger
        function checkAndTriggerBackgroundRefresh() {
            // Check if we have any loading indicators for current mode
            const loadingCells = document.querySelectorAll("table tbody tr td");
            let hasLoadingIndicators = false;
            loadingCells.forEach(cell => {
                if (cell.textContent.includes("Loading sandbox data") || 
                    cell.textContent.includes("Loading...")) {
                    hasLoadingIndicators = true;
                }
            });
            
            if (!hasLoadingIndicators) {
                console.log("⏹️ No loading indicators found, skipping automatic background refresh");
                return; // No loading indicators, no need to refresh
            }
            
            console.log("� Found loading indicators, triggering automatic background refresh...");
            triggerBackgroundModeRefresh();
        }
        
        // Quick refresh function for loading items only
        function quickRefreshLoadingItems() {
            // Get all product rows that show loading indicators
            const loadingRows = [];
            const tableRows = document.querySelectorAll("table tbody tr");
            
            tableRows.forEach(row => {
                const nameCell = row.querySelector("td:nth-child(5)"); // Name column
                if (nameCell && (nameCell.textContent.includes("Loading sandbox data") || 
                                nameCell.textContent.includes("Loading..."))) {
                    const productIdCell = row.querySelector("td:nth-child(3) code"); // Woo ID column
                    if (productIdCell) {
                        loadingRows.push({
                            productId: productIdCell.textContent,
                            row: row
                        });
                    }
                }
            });
            
            if (loadingRows.length === 0) {
                alert("No products with loading indicators found to refresh.");
                return;
            }
            
            console.log(`⚡ Quick Refresh: Found ${loadingRows.length} products with loading indicators`);
            
            // Show progress
            const refreshStatus = document.getElementById("cwst-mode-refresh-status");
            if (refreshStatus) {
                refreshStatus.innerHTML = "⚡";
                refreshStatus.classList.add("refreshing");
                refreshStatus.title = `Quick refreshing ${loadingRows.length} products...`;
            }
            
            // Trigger targeted refresh via AJAX
            jQuery.post(ajaxurl, {
                action: "cwst_quick_refresh_loading",
                product_ids: loadingRows.map(item => item.productId),
                nonce: "<?php echo esc_js( wp_create_nonce('cwst_quick_refresh') ); ?>"
            })
            .done(function(response) {
                console.log("⚡ Quick Refresh completed:", response);
                if (refreshStatus) {
                    refreshStatus.classList.remove("refreshing");
                    refreshStatus.innerHTML = "✓";
                    refreshStatus.title = "Quick refresh completed";
                }
                
                // Reload page to show updated data
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            })
            .fail(function() {
                console.error("⚡ Quick Refresh failed");
                if (refreshStatus) {
                    refreshStatus.classList.remove("refreshing");
                    refreshStatus.innerHTML = "❌";
                    refreshStatus.title = "Quick refresh failed";
                }
            });
        }
        
        // Background refresh for mode-specific data
        function triggerBackgroundModeRefresh() {
            const refreshStatus = document.getElementById("cwst-mode-refresh-status");
            if (!refreshStatus) return;
            
            // Don't start if already refreshing
            if (refreshStatus.classList.contains("refreshing")) {
                console.log("⏸️ Background refresh already running, skipping");
                return;
            }
            
            // Check if we have any loading indicators for current mode
            const loadingCells = document.querySelectorAll("table tbody tr td");
            let hasLoadingIndicators = false;
            loadingCells.forEach(cell => {
                if (cell.textContent.includes("Loading sandbox data") || 
                    cell.textContent.includes("Loading...")) {
                    hasLoadingIndicators = true;
                }
            });
            
            if (!hasLoadingIndicators) {
                console.log("⏹️ No loading indicators found, skipping background refresh");
                return; // No loading indicators, no need to refresh
            }
            
            console.log("🔄 Found loading indicators, triggering background refresh...");
            
            // Show refreshing indicator
            refreshStatus.innerHTML = "⟳";
            refreshStatus.classList.add("refreshing");
            refreshStatus.title = "Background refresh in progress...";
            
            // Check if cwstRefresher is available
            if (!window.cwstRefresher) {
                console.error("❌ CWSTRefresher not available");
                refreshStatus.innerHTML = "❌";
                refreshStatus.classList.remove("refreshing");
                refreshStatus.title = "CWSTRefresher not available";
                return;
            }
            
            if (window.cwstRefresher.isRunning) {
                console.log("⏸️ CWSTRefresher already running, skipping");
                return;
            }
            
            // Clear any existing timeout
            if (window.cwstRefreshTimeout) {
                clearTimeout(window.cwstRefreshTimeout);
            }
            
            // Set timeout to prevent endless spinning (max 3 minutes)
            window.cwstRefreshTimeout = setTimeout(() => {
                console.log("⏰ Refresh timeout - stopping spinner");
                refreshStatus.classList.remove("refreshing");
                refreshStatus.innerHTML = "⏰";
                refreshStatus.title = "Refresh timed out - try manual refresh";
                
                // Force stop the refresh if it's still running
                if (window.cwstRefresher && window.cwstRefresher.isRunning) {
                    window.cwstRefresher.shouldStop = true;
                    window.cwstRefresher.isRunning = false;
                }
            }, 180000); // 3 minutes
            
            // Store original onComplete callback
            const originalComplete = window.cwstRefresher.onComplete;
            
            // Set up completion handler
            window.cwstRefresher.onComplete = function() {
                console.log("✅ Background refresh completed");
                
                // Clear timeout
                if (window.cwstRefreshTimeout) {
                    clearTimeout(window.cwstRefreshTimeout);
                    window.cwstRefreshTimeout = null;
                }
                
                refreshStatus.classList.remove("refreshing");
                refreshStatus.classList.add("updated");
                refreshStatus.innerHTML = "✓";
                refreshStatus.title = "Background refresh completed";
                
                // Check if loading indicators still exist
                const stillLoadingCells = document.querySelectorAll("table tbody tr td");
                let stillHasLoading = false;
                stillLoadingCells.forEach(cell => {
                    if (cell.textContent.includes("Loading sandbox data") || 
                        cell.textContent.includes("Loading...")) {
                        stillHasLoading = true;
                    }
                });
                
                if (stillHasLoading) {
                    console.log("⚠️ Still have loading indicators after refresh completion");
                    setTimeout(() => {
                        refreshStatus.classList.remove("updated");
                        refreshStatus.innerHTML = "🔄";
                        refreshStatus.title = "Refresh completed but data still loading - try manual refresh";
                    }, 2000);
                } else {
                    // Reload page to show updated data
                    setTimeout(() => {
                        console.log("🔄 Reloading page to show updated data...");
                        window.location.reload();
                    }, 1000);
                }
                
                // Restore original callback
                if (originalComplete) {
                    originalComplete.apply(this, arguments);
                }
            };
            
            // Start refresh with proper error handling
            try {
                console.log("🎯 Starting background refresh...");
                window.cwstRefresher.startRefresh("stock_prices");
            } catch (error) {
                console.error("❌ Error starting background refresh:", error);
                refreshStatus.classList.remove("refreshing");
                refreshStatus.innerHTML = "❌";
                refreshStatus.title = "Error starting refresh: " + error.message;
                
                if (window.cwstRefreshTimeout) {
                    clearTimeout(window.cwstRefreshTimeout);
                    window.cwstRefreshTimeout = null;
                }
            }
        }
    </script>
    <?php
    
    // ── NOTICE: Instructions Mapping Moved ─────────────────────────────
    echo '<div class="notice notice-info" style="margin:20px 0;padding:15px;border-left:4px solid #0073aa;">',
         '<h3 style="margin-top:0;">📍 Instructions Mapping Relocated</h3>',
         '<p><strong>Instructions Mapping has been moved to the <a href="', admin_url('admin.php?page=cwst-platform-regions'), '">Central Mapping Interface</a>.</strong></p>',
         '<p>All mapping functionality (Platform → CWS, Regions → CWS, and Instructions → Pages) is now centralized in one location for better organization and consistency.</p>',
         '</div>';
    
    // ── CSV IMPORT (bottom) ────────────────────────────────────────────
echo '<hr style="margin:40px 0;"><h2 class="cwst-icon-import">Bulk Import via CSV</h2>',
     '<p>Upload a CSV with two columns: Woo ID, CodesWholesale ID.</p>',
     '<form method="post" enctype="multipart/form-data">',
     wp_nonce_field( 'cwst_csv_preview', 'cwst_csv_nonce', true, false ),
     '<input type="file" name="cwst_csv_file" accept=".csv" required> ',
     submit_button( 'Check CSV for Confirmation' ),
     '</form>';

    
} // 🧩 End of cwst_render_associations_page