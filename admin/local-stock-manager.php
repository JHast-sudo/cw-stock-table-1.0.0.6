<?php
/**
 * Local Stock Manager Page
 * 
 * Provides interface for managing local keys stock inventory.
 * Allows bulk upload of keys and individual key management.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Display the Local Stock Manager page
 */
function cwst_display_local_stock_manager_page() {
    // Check if local stock system is enabled
    if ( ! function_exists('cwst_is_local_stock_enabled') || ! cwst_is_local_stock_enabled() ) {
        echo '<div class="notice notice-warning"><p>';
        echo '<strong>Local Stock System Disabled:</strong> ';
        echo 'Please enable the Local Stock System in <a href="' . admin_url('admin.php?page=cwst-settings') . '">Settings</a> first.';
        echo '</p></div>';
        return;
    }
    
    // Handle form submissions
    cwst_handle_local_stock_actions();
    
    echo '<div class="wrap">';
    echo '<h1>Local Stock Manager</h1>';
    echo '<p>Manage your local keys inventory. Upload bulk keys or manage individual products.</p>';
    
    // Display summary statistics
    cwst_display_stock_summary();
    
    // Tabs interface
    $active_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'bulk-upload';
    echo '<h2 class="nav-tab-wrapper">';
    echo '<a href="' . admin_url('admin.php?page=cwst-local-stock&tab=bulk-upload') . '" class="nav-tab' . ($active_tab == 'bulk-upload' ? ' nav-tab-active' : '') . '">Bulk Upload</a>';
    echo '<a href="' . admin_url('admin.php?page=cwst-local-stock&tab=manage') . '" class="nav-tab' . ($active_tab == 'manage' ? ' nav-tab-active' : '') . '">Manage Stock</a>';
    echo '</h2>';
    
    // Display tab content
    switch ($active_tab) {
        case 'manage':
            cwst_display_manage_stock_tab();
            break;
        default:
            cwst_display_bulk_upload_tab();
            break;
    }
    
    echo '</div>';
}

/**
 * Display stock summary statistics
 */
function cwst_display_stock_summary() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'cwst_local_keys';
    
    // Get summary statistics
    $stats = $wpdb->get_row($wpdb->prepare("
        SELECT 
            COUNT(*) as total_keys,
            COUNT(CASE WHEN status = 'available' THEN 1 END) as available_keys,
            COUNT(CASE WHEN status = 'delivered' THEN 1 END) as delivered_keys,
            COUNT(DISTINCT product_id) as products_with_stock
        FROM {$table_name}
    "));
    
    if (!$stats) {
        $stats = (object) [
            'total_keys' => 0,
            'available_keys' => 0,
            'delivered_keys' => 0,
            'products_with_stock' => 0
        ];
    }
    
    echo '<div style="display: flex; gap: 20px; margin: 20px 0; flex-wrap: wrap;">';
    
    // Total Keys
    echo '<div style="background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 15px; min-width: 150px;">';
    echo '<h3 style="margin: 0 0 5px; color: #23282d;">Total Keys</h3>';
    echo '<div style="font-size: 24px; font-weight: bold; color: #0073aa;">' . number_format($stats->total_keys) . '</div>';
    echo '</div>';
    
    // Available Keys
    echo '<div style="background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 15px; min-width: 150px;">';
    echo '<h3 style="margin: 0 0 5px; color: #23282d;">Available</h3>';
    echo '<div style="font-size: 24px; font-weight: bold; color: #28a745;">' . number_format($stats->available_keys) . '</div>';
    echo '</div>';
    
    // Delivered Keys
    echo '<div style="background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 15px; min-width: 150px;">';
    echo '<h3 style="margin: 0 0 5px; color: #23282d;">Delivered</h3>';
    echo '<div style="font-size: 24px; font-weight: bold; color: #6c757d;">' . number_format($stats->delivered_keys) . '</div>';
    echo '</div>';
    
    // Products with Stock
    echo '<div style="background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 15px; min-width: 150px;">';
    echo '<h3 style="margin: 0 0 5px; color: #23282d;">Products</h3>';
    echo '<div style="font-size: 24px; font-weight: bold; color: #0073aa;">' . number_format($stats->products_with_stock) . '</div>';
    echo '</div>';
    
    echo '</div>';
}

/**
 * Display bulk upload tab
 */
function cwst_display_bulk_upload_tab() {
    echo '<div class="cwst-tab-content">';
    echo '<h3>Bulk Upload Keys</h3>';
    
    echo '<form method="post" enctype="multipart/form-data" style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 4px;">';
    wp_nonce_field('cwst_bulk_upload', 'cwst_bulk_upload_nonce');
    
    echo '<table class="form-table">';
    
    // Product selection
    echo '<tr>';
    echo '<th scope="row"><label for="bulk_product_id">Product</label></th>';
    echo '<td>';
    echo '<select name="bulk_product_id" id="bulk_product_id" class="regular-text" required>';
    echo '<option value="">Select a product...</option>';
    
    // Get WooCommerce products
    $products = get_posts([
        'post_type' => 'product',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC'
    ]);
    
    foreach ($products as $product) {
        $cws_id = get_post_meta($product->ID, '_cwst_assoc_cws_id', true);
        $local_count = function_exists('cwst_get_local_stock_count') ? cwst_get_local_stock_count($product->ID) : 0;
        
        $display_name = $product->post_title;
        if ($cws_id) {
            $display_name .= ' (CWS: ' . $cws_id . ')';
        }
        if ($local_count > 0) {
            $display_name .= ' [' . $local_count . ' local keys]';
        }
        
        echo '<option value="' . $product->ID . '">' . esc_html($display_name) . '</option>';
    }
    
    echo '</select>';
    echo '<p class="description">Select the product these keys are for.</p>';
    echo '</td>';
    echo '</tr>';
    
    // Cost Price field (new)
    echo '<tr>';
    echo '<th scope="row"><label for="bulk_cost_price">Cost Price</label></th>';
    echo '<td>';
    echo '<input type="number" name="bulk_cost_price" id="bulk_cost_price" step="0.01" min="0" class="regular-text" placeholder="0.00">';
    echo '<p class="description">Cost price per key (used for profit calculation when switching from CWS to local stock). Leave empty for 0.00.</p>';
    echo '</td>';
    echo '</tr>';
    
    // Upload method selection
    echo '<tr>';
    echo '<th scope="row">Upload Method</th>';
    echo '<td>';
    echo '<label><input type="radio" name="upload_method" value="textarea" checked> Paste keys (one per line)</label><br>';
    echo '<label><input type="radio" name="upload_method" value="file"> Upload text file</label>';
    echo '</td>';
    echo '</tr>';
    
    // Textarea input
    echo '<tr id="textarea_input">';
    echo '<th scope="row"><label for="bulk_keys_text">Keys</label></th>';
    echo '<td>';
    echo '<textarea name="bulk_keys_text" id="bulk_keys_text" rows="10" cols="50" class="large-text" placeholder="Enter keys, one per line...&#10;&#10;For bundle products, use commas:&#10;KEY1,KEY2,KEY3&#10;KEY4,KEY5,KEY6"></textarea>';
    echo '<div class="description">';
    echo '<p><strong>Single Keys:</strong> Enter each key on a separate line.</p>';
    echo '<p><strong>Bundle Products:</strong> Use comma-separated keys on the same line (e.g., <code>STEAM-123,ORIGIN-456,EPIC-789</code>)</p>';
    echo '<p><strong>✅ Simple Bundle Pricing:</strong> Cost price applies to the <strong>entire bundle/line</strong>, not individual keys.</p>';
    echo '<p><strong>Example:</strong> Bundle <code>STEAM-123,ORIGIN-456,EPIC-789</code> with $20 cost = one $20 bundle entry.</p>';
    echo '<p>Empty lines will be ignored. Bundles appear as compact entries with 🎁 icon in the admin table.</p>';
    echo '</div>';
    echo '</td>';
    echo '</tr>';
    
    // File input (hidden by default)
    echo '<tr id="file_input" style="display: none;">';
    echo '<th scope="row"><label for="bulk_keys_file">Key File</label></th>';
    echo '<td>';
    echo '<input type="file" name="bulk_keys_file" id="bulk_keys_file" accept=".txt,.csv">';
    echo '<p class="description">Upload a text file with keys. Single keys (one per line) or bundle keys (comma-separated). <strong>Cost price is per line/bundle.</strong></p>';
    echo '</td>';
    echo '</tr>';
    
    echo '</table>';
    
    submit_button('Upload Keys', 'primary', 'submit_bulk_upload');
    echo '</form>';
    
    // JavaScript for upload method toggle
    echo '<script>
    document.addEventListener("DOMContentLoaded", function() {
        const radioButtons = document.querySelectorAll("input[name=\'upload_method\']");
        const textareaRow = document.getElementById("textarea_input");
        const fileRow = document.getElementById("file_input");
        
        radioButtons.forEach(function(radio) {
            radio.addEventListener("change", function() {
                if (this.value === "textarea") {
                    textareaRow.style.display = "";
                    fileRow.style.display = "none";
                } else {
                    textareaRow.style.display = "none";
                    fileRow.style.display = "";
                }
            });
        });
    });
    </script>';
    
    echo '</div>';
}

/**
 * Display manage stock tab
 */
function cwst_display_manage_stock_tab() {
    global $wpdb;
    
    echo '<div class="cwst-tab-content">';
    echo '<h3>Manage Local Stock</h3>';
    
    // Filters
    $product_filter = isset($_GET['product_filter']) ? intval($_GET['product_filter']) : 0;
    $status_filter = isset($_GET['status_filter']) ? sanitize_text_field($_GET['status_filter']) : '';
    
    echo '<div style="margin-bottom: 20px; background: #fff; padding: 15px; border: 1px solid #ccd0d4; border-radius: 4px;">';
    echo '<form method="get" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">';
    echo '<input type="hidden" name="page" value="cwst-local-stock">';
    echo '<input type="hidden" name="tab" value="manage">';
    
    // Product filter
    echo '<div>';
    echo '<label><strong>Product:</strong></label> ';
    echo '<select name="product_filter">';
    echo '<option value="0">All Products</option>';
    
    $products_with_stock = $wpdb->get_results($wpdb->prepare("
        SELECT DISTINCT p.ID, p.post_title, COUNT(lk.id) as key_count
        FROM {$wpdb->posts} p
        INNER JOIN {$wpdb->prefix}cwst_local_keys lk ON p.ID = lk.product_id
        WHERE p.post_type = 'product'
        GROUP BY p.ID, p.post_title
        ORDER BY p.post_title
    "));
    
    foreach ($products_with_stock as $product) {
        $selected = ($product_filter == $product->ID) ? ' selected' : '';
        echo '<option value="' . $product->ID . '"' . $selected . '>';
        echo esc_html($product->post_title) . ' (' . $product->key_count . ' keys)';
        echo '</option>';
    }
    
    echo '</select>';
    echo '</div>';
    
    // Status filter
    echo '<div>';
    echo '<label><strong>Status:</strong></label> ';
    echo '<select name="status_filter">';
    echo '<option value="">All Statuses</option>';
    echo '<option value="available"' . ($status_filter == 'available' ? ' selected' : '') . '>Available</option>';
    echo '<option value="delivered"' . ($status_filter == 'delivered' ? ' selected' : '') . '>Delivered</option>';
    echo '</select>';
    echo '</div>';
    
    submit_button('Filter', 'secondary', 'filter', false, ['style' => 'margin: 0;']);
    
    if ($product_filter || $status_filter) {
        echo '<a href="' . admin_url('admin.php?page=cwst-local-stock&tab=manage') . '" class="button" style="margin-left: 10px;">Clear Filters</a>';
    }
    
    echo '</form>';
    echo '</div>';
    
    // Build query for keys list
    $table_name = $wpdb->prefix . 'cwst_local_keys';
    $where_conditions = ['1=1'];
    $where_values = [];
    
    if ($product_filter) {
        $where_conditions[] = 'lk.product_id = %d';
        $where_values[] = $product_filter;
    }
    
    if ($status_filter) {
        $where_conditions[] = 'lk.status = %s';
        $where_values[] = $status_filter;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Pagination
    $per_page = 50;
    $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
    $offset = ($current_page - 1) * $per_page;
    
    // Get total count
    $total_query = $wpdb->prepare("
        SELECT COUNT(*)
        FROM {$table_name} lk
        INNER JOIN {$wpdb->posts} p ON lk.product_id = p.ID
        WHERE {$where_clause}
    ", $where_values);
    
    $total_keys = $wpdb->get_var($total_query);
    $total_pages = ceil($total_keys / $per_page);
    
    // Get keys for current page
    $keys_query = $wpdb->prepare("
        SELECT lk.*, p.post_title as product_title
        FROM {$table_name} lk
        INNER JOIN {$wpdb->posts} p ON lk.product_id = p.ID
        WHERE {$where_clause}
        ORDER BY lk.date_added DESC
        LIMIT %d OFFSET %d
    ", array_merge($where_values, [$per_page, $offset]));
    
    $keys = $wpdb->get_results($keys_query);
    
    // Debug information
    if (current_user_can('manage_options') && isset($_GET['debug'])) {
        echo '<div style="background: #f1f1f1; padding: 10px; margin: 10px 0; border-left: 4px solid #0073aa;">';
        echo '<h4>Debug Information:</h4>';
        echo '<p><strong>Product Filter:</strong> ' . $product_filter . '</p>';
        echo '<p><strong>Status Filter:</strong> ' . ($status_filter ?: 'All') . '</p>';
        echo '<p><strong>Where Clause:</strong> ' . $where_clause . '</p>';
        echo '<p><strong>Where Values:</strong> ' . print_r($where_values, true) . '</p>';
        echo '<p><strong>Total Keys Found:</strong> ' . $total_keys . '</p>';
        echo '<p><strong>Query:</strong> ' . str_replace(['%d', '%s'], $where_values, $keys_query) . '</p>';
        echo '<p><strong>Keys Retrieved:</strong> ' . count($keys) . '</p>';
        
        // Check what's actually in the local keys table
        $raw_keys = $wpdb->get_results("SELECT * FROM {$table_name} ORDER BY date_added DESC LIMIT 10");
        echo '<p><strong>Raw Keys Sample (first 10):</strong></p>';
        echo '<pre>' . print_r($raw_keys, true) . '</pre>';
        
        // If still empty, try without ORDER BY
        if (empty($raw_keys)) {
            $raw_keys_simple = $wpdb->get_results("SELECT * FROM {$table_name} LIMIT 10");
            echo '<p><strong>Raw Keys Sample (without ORDER BY):</strong></p>';
            echo '<pre>' . print_r($raw_keys_simple, true) . '</pre>';
            
            // Show table structure
            $table_structure = $wpdb->get_results("DESCRIBE {$table_name}");
            echo '<p><strong>Table Structure:</strong></p>';
            echo '<pre>' . print_r($table_structure, true) . '</pre>';
        }
        
        // Check if the product IDs exist in WordPress
        if (!empty($raw_keys)) {
            $product_ids = array_unique(array_column($raw_keys, 'product_id'));
            echo '<p><strong>Product IDs in keys table:</strong> ' . implode(', ', $product_ids) . '</p>';
            
            foreach ($product_ids as $pid) {
                $post = get_post($pid);
                if ($post) {
                    echo '<p>Product ID ' . $pid . ': "' . $post->post_title . '" (Status: ' . $post->post_status . ', Type: ' . $post->post_type . ')</p>';
                } else {
                    echo '<p>Product ID ' . $pid . ': <strong style="color:red;">NOT FOUND in WordPress posts table</strong></p>';
                }
            }
        }
        
        echo '</div>';
    }
    
    // Display keys table
    if ($keys) {
        echo '<form method="post">';
        wp_nonce_field('cwst_manage_keys', 'cwst_manage_keys_nonce');
        
        echo '<div style="margin-bottom: 10px;">';
        echo '<select name="bulk_action">';
        echo '<option value="">Bulk Actions</option>';
        echo '<option value="delete">Delete Selected</option>';
        echo '<option value="mark_available">Mark as Available</option>';
        echo '</select> ';
        submit_button('Apply', 'secondary', 'submit_bulk_action', false, ['style' => 'margin: 0;']);
        echo '</div>';
        
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead>';
        echo '<tr>';
        echo '<td class="manage-column column-cb check-column"><input type="checkbox" id="select_all_keys"></td>';
        echo '<th>Product</th>';
        echo '<th>Key</th>';
        echo '<th>Cost Price</th>';
        echo '<th>Status</th>';
        echo '<th>Added</th>';
        echo '<th>Delivered Date</th>';
        echo '<th>Order ID</th>';
        echo '<th>Notes</th>';
        echo '<th>Actions</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($keys as $key) {
            $status_color = $key->status == 'available' ? '#28a745' : '#6c757d';
            $status_text = ucfirst($key->status);
            
            // Check if this is a bundle (comma-separated keys)
            $is_bundle = strpos($key->key_value, ',') !== false;
            $display_key = $key->key_value;
            
            if ($is_bundle) {
                $individual_keys = explode(',', $key->key_value);
                $key_count = count($individual_keys);
                
                // Compact display: show first key + count if more than 1
                if ($key_count > 1) {
                    $first_key = trim($individual_keys[0]);
                    $bundle_id = 'bundle_' . $key->id;
                    
                    // Clickable bundle display
                    $display_key = '<span style="color: #0073aa; font-weight: bold; cursor: pointer;" onclick="toggleBundle(\'' . $bundle_id . '\')">';
                    $display_key .= '🎁 ' . $first_key . ' (+' . ($key_count - 1) . ' more) <small>[click to show]</small>';
                    $display_key .= '</span>';
                    $display_key .= '<div id="' . $bundle_id . '" style="display: none; margin-top: 5px; padding: 8px; background: #f9f9f9; border-left: 3px solid #0073aa;">';
                    $display_key .= '<strong>Bundle Keys:</strong><br>';
                    
                    foreach ($individual_keys as $idx => $individual_key) {
                        $clean_key = trim($individual_key);
                        $display_key .= '<code style="display: inline-block; margin: 2px 5px 2px 0; padding: 2px 5px; background: white; border: 1px solid #ddd; font-size: 11px;">' . esc_html($clean_key) . '</code>';
                    }
                    
                    $display_key .= '</div>';
                }
            } else {
                $display_key = '<code style="font-size: 12px;">' . esc_html($key->key_value) . '</code>';
            }
            
            echo '<tr>';
            echo '<th class="check-column"><input type="checkbox" name="selected_keys[]" value="' . $key->id . '"></th>';
            echo '<td><strong>' . esc_html($key->product_title) . '</strong></td>';
            echo '<td>' . $display_key . '</td>';
            echo '<td>' . (isset($key->cost_price) && $key->cost_price > 0 ? wc_price($key->cost_price) : '—') . '</td>';
            echo '<td><span style="color: ' . $status_color . '; font-weight: bold;">' . $status_text . '</span></td>';
            echo '<td>' . date('M j, Y g:i a', strtotime($key->date_added)) . '</td>';
            echo '<td>' . (isset($key->date_delivered) && $key->date_delivered && $key->date_delivered !== '0000-00-00 00:00:00' ? date('M j, Y g:i a', strtotime($key->date_delivered)) : '—') . '</td>';
            echo '<td>' . (isset($key->order_id) && $key->order_id ? '#' . $key->order_id : '—') . '</td>';
            echo '<td>' . (isset($key->notes) && !empty($key->notes) ? '<span title="' . esc_attr($key->notes) . '">' . esc_html(substr($key->notes, 0, 30)) . (strlen($key->notes) > 30 ? '...' : '') . '</span>' : '—') . '</td>';
            echo '<td>';
            if ($key->status == 'delivered') {
                echo '<span style="color: #666;">Delivered</span>';
            } else {
                echo '<a href="' . wp_nonce_url(admin_url('admin.php?page=cwst-local-stock&tab=manage&action=delete_key&key_id=' . $key->id), 'delete_key_' . $key->id) . '" class="button button-small" onclick="return confirm(\'Are you sure you want to delete this key?\')">Delete</a>';
            }
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        echo '</form>';
        
        // Pagination
        if ($total_pages > 1) {
            echo '<div class="tablenav bottom">';
            echo '<div class="tablenav-pages">';
            echo '<span class="displaying-num">' . number_format($total_keys) . ' items</span>';
            
            $base_url = admin_url('admin.php?page=cwst-local-stock&tab=manage');
            if ($product_filter) $base_url .= '&product_filter=' . $product_filter;
            if ($status_filter) $base_url .= '&status_filter=' . $status_filter;
            
            echo paginate_links([
                'base' => $base_url . '&paged=%#%',
                'format' => '',
                'current' => $current_page,
                'total' => $total_pages,
                'prev_text' => '‹ Previous',
                'next_text' => 'Next ›'
            ]);
            
            echo '</div>';
            echo '</div>';
        }
        
    } else {
        echo '<div class="notice notice-info"><p>';
        if ($product_filter) {
            $product_title = get_the_title($product_filter);
            echo 'No keys found for product "' . esc_html($product_title) . '"';
            if ($status_filter) {
                echo ' with status "' . esc_html($status_filter) . '"';
            }
            echo '.';
        } else {
            echo 'No keys found';
            if ($status_filter) {
                echo ' with status "' . esc_html($status_filter) . '"';
            }
            echo ' matching your criteria.';
        }
        echo '</p></div>';
        
        // Debug link for troubleshooting
        echo '<p><a href="' . admin_url('admin.php?page=cwst-local-stock&tab=manage&debug=1') . '">Enable Debug Mode</a> to see detailed information.</p>';
    }
    
    // JavaScript for select all
    echo '<script>
    document.addEventListener("DOMContentLoaded", function() {
        const selectAll = document.getElementById("select_all_keys");
        if (selectAll) {
            selectAll.addEventListener("change", function() {
                const checkboxes = document.querySelectorAll("input[name=\'selected_keys[]\']");
                checkboxes.forEach(function(checkbox) {
                    checkbox.checked = selectAll.checked;
                });
            });
        }
    });
    </script>';
    
    echo '</div>';
}

/**
 * Handle form submissions
 */
function cwst_handle_local_stock_actions() {
    // Handle bulk upload
    if (isset($_POST['submit_bulk_upload']) && wp_verify_nonce($_POST['cwst_bulk_upload_nonce'], 'cwst_bulk_upload')) {
        cwst_process_bulk_upload();
    }
    
    // Handle bulk key management actions
    if (isset($_POST['submit_bulk_action']) && wp_verify_nonce($_POST['cwst_manage_keys_nonce'], 'cwst_manage_keys')) {
        cwst_process_bulk_key_action();
    }
    
    // Handle single key deletion
    if (isset($_GET['action']) && $_GET['action'] == 'delete_key' && isset($_GET['key_id'])) {
        $key_id = intval($_GET['key_id']);
        if (wp_verify_nonce($_GET['_wpnonce'], 'delete_key_' . $key_id)) {
            cwst_delete_single_key($key_id);
        }
    }
}

/**
 * Process bulk upload of keys
 */
function cwst_process_bulk_upload() {
    $product_id = intval($_POST['bulk_product_id']);
    $upload_method = sanitize_text_field($_POST['upload_method']);
    $cost_price = floatval($_POST['bulk_cost_price']) ?: 0.00; // Get cost price
    
    if (!$product_id) {
        cwst_add_admin_notice('Please select a product.', 'error');
        return;
    }
    
    $keys = [];
    
    // Process keys with simple bundle support
    if ($upload_method == 'textarea' && !empty($_POST['bulk_keys_text'])) {
        $keys_text = sanitize_textarea_field($_POST['bulk_keys_text']);
        $lines = array_filter(array_map('trim', explode("\n", $keys_text)));
        $keys = cwst_process_key_lines_with_bundles($lines);
    } elseif ($upload_method == 'file' && !empty($_FILES['bulk_keys_file']['tmp_name'])) {
        $file_content = file_get_contents($_FILES['bulk_keys_file']['tmp_name']);
        if ($file_content !== false) {
            $lines = array_filter(array_map('trim', explode("\n", $file_content)));
            $keys = cwst_process_key_lines_with_bundles($lines);
        }
    }
    
    if (empty($keys)) {
        cwst_add_admin_notice('No keys provided.', 'error');
        return;
    }
    
    // Simple processing - each key/bundle gets full cost price
    $added_count = 0;
    $duplicate_count = 0;
    $bundles_count = 0;
    
    foreach ($keys as $key_or_bundle) {
        if (empty($key_or_bundle)) continue;
        
        // Determine if this is a bundle or single key
        $is_bundle = strpos($key_or_bundle, ',') !== false;
        $notes = $is_bundle ? 'Bundle product (' . count(explode(',', $key_or_bundle)) . ' keys)' : '';
        
        // Add to database with full cost price
        $result = cwst_add_local_keys($product_id, [$key_or_bundle], $notes, $cost_price);
        if ($result['added'] > 0) {
            $added_count++;
            if ($is_bundle) $bundles_count++;
        } else {
            $duplicate_count++;
        }
    }
    
    // Update product selling price if cost price provided and keys added
    if ($added_count > 0 && $cost_price > 0 && function_exists('cwst_update_local_cost_pricing')) {
        $selling_price = cwst_update_local_cost_pricing($product_id);
        if ($selling_price) {
            cwst_add_admin_notice("Product selling price updated to reflect local cost pricing: " . wc_price($selling_price), 'info');
        }
    }
    
    // Set fulfillment priority - Always default to CWS first
    // Priority is controlled via Associations page only
    if ($added_count > 0 && function_exists('cwst_set_fulfillment_priority')) {
        cwst_set_fulfillment_priority($product_id, 'cws_first');
    }
    
    $message = "Successfully processed " . count($keys) . " lines and added {$added_count} keys";
    if ($bundles_count > 0) {
        $message .= " ({$bundles_count} bundles processed)";
    }
    if ($cost_price > 0) {
        $message .= " with cost price " . wc_price($cost_price) . " per line";
    }
    $message .= ".";
    
    if ($duplicate_count > 0) {
        $message .= " <strong>⚠️ {$duplicate_count} duplicate keys/bundles were skipped</strong> (already exist for this product).";
    }
    
    // Simple breakdown
    $detailed_message = "📊 Upload Summary: " . count($keys) . " lines processed, {$added_count} new entries added";
    if ($bundles_count > 0) {
        $detailed_message .= " ({$bundles_count} bundles)";
    }
    if ($duplicate_count > 0) {
        $detailed_message .= ", {$duplicate_count} duplicates skipped";
    }
    
    cwst_add_admin_notice($message, 'success');
    if ($duplicate_count > 0) {
        cwst_add_admin_notice($detailed_message, 'warning');
    }
}

/**
 * Process bulk key management actions
 */
function cwst_process_bulk_key_action() {
    $action = sanitize_text_field($_POST['bulk_action']);
    $selected_keys = isset($_POST['selected_keys']) ? array_map('intval', $_POST['selected_keys']) : [];
    
    if (empty($action) || empty($selected_keys)) {
        cwst_add_admin_notice('Please select keys and an action.', 'error');
        return;
    }
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'cwst_local_keys';
    $affected_count = 0;
    
    switch ($action) {
        case 'delete':
            $placeholders = implode(',', array_fill(0, count($selected_keys), '%d'));
            
            // Debug: Log what we're about to delete
            $keys_to_delete = $wpdb->get_results($wpdb->prepare(
                "SELECT id, product_id, key_value FROM {$table_name} WHERE id IN ({$placeholders})",
                $selected_keys
            ));
            
            if (function_exists('cwst_log')) {
                foreach ($keys_to_delete as $key_data) {
                    cwst_log("🗑️ DELETING: ID {$key_data->id}, Product {$key_data->product_id}, Key: " . substr($key_data->key_value, 0, 10) . "...");
                }
            }
            
            $affected_count = $wpdb->query($wpdb->prepare(
                "DELETE FROM {$table_name} WHERE id IN ({$placeholders})",
                $selected_keys
            ));
            
            if (function_exists('cwst_log')) {
                cwst_log("✅ DELETION COMPLETE: {$affected_count} records physically removed from database");
            }
            
            cwst_add_admin_notice("Deleted {$affected_count} keys.", 'success');
            break;
            
        case 'mark_available':
            $placeholders = implode(',', array_fill(0, count($selected_keys), '%d'));
            $affected_count = $wpdb->query($wpdb->prepare(
                "UPDATE {$table_name} SET status = 'available', delivered_at = NULL WHERE id IN ({$placeholders})",
                $selected_keys
            ));
            
            // Update smart stock status for affected products
            if ($affected_count > 0) {
                $affected_products = $wpdb->get_col($wpdb->prepare(
                    "SELECT DISTINCT product_id FROM {$table_name} WHERE id IN ({$placeholders})",
                    $selected_keys
                ));
                
                foreach ($affected_products as $product_id) {
                    // Update local stock cache and smart stock status
                    if (function_exists('cwst_update_local_stock_count_cache')) {
                        cwst_update_local_stock_count_cache($product_id);
                    }
                    if (function_exists('cwst_update_smart_stock_status')) {
                        cwst_update_smart_stock_status($product_id);
                    }
                }
            }
            
            cwst_add_admin_notice("Marked {$affected_count} keys as available.", 'success');
            break;
    }
}

/**
 * Delete a single key
 */
function cwst_delete_single_key($key_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'cwst_local_keys';
    
    // Debug: Get key info before deletion
    $key_data = $wpdb->get_row($wpdb->prepare(
        "SELECT id, product_id, key_value FROM {$table_name} WHERE id = %d",
        $key_id
    ));
    
    if (function_exists('cwst_log') && $key_data) {
        cwst_log("🗑️ SINGLE DELETE: ID {$key_data->id}, Product {$key_data->product_id}, Key: " . substr($key_data->key_value, 0, 10) . "...");
    }
    
    $result = $wpdb->delete($table_name, ['id' => $key_id], ['%d']);
    
    if (function_exists('cwst_log')) {
        cwst_log($result ? "✅ SINGLE DELETE SUCCESS: Key physically removed" : "❌ SINGLE DELETE FAILED");
    }
    
    if ($result) {
        cwst_add_admin_notice('Key deleted successfully.', 'success');
    } else {
        cwst_add_admin_notice('Failed to delete key.', 'error');
    }
}

/**
 * Add admin notice
 */
function cwst_add_admin_notice($message, $type = 'info') {
    add_action('admin_notices', function() use ($message, $type) {
        echo '<div class="notice notice-' . $type . ' is-dismissible"><p>' . esc_html($message) . '</p></div>';
    });
}

?>
<script>
function toggleBundle(bundleId) {
    var element = document.getElementById(bundleId);
    if (element.style.display === 'none' || element.style.display === '') {
        element.style.display = 'block';
        // Change click text to indicate it can be hidden
        var clickText = element.previousElementSibling.querySelector('small');
        if (clickText) clickText.textContent = '[click to hide]';
    } else {
        element.style.display = 'none';
        var clickText = element.previousElementSibling.querySelector('small');
        if (clickText) clickText.textContent = '[click to show]';
    }
}

// Auto-hide file input functionality
jQuery(document).ready(function($) {
    $('input[name="upload_method"]').change(function() {
        if ($(this).val() === 'file') {
            $('#file_input').show();
            $('#textarea_input').hide();
        } else {
            $('#file_input').hide();
            $('#textarea_input').show();
        }
    });
    
    // Select all checkbox functionality
    $('#select_all_keys').change(function() {
        $('input[name="selected_keys[]"]').prop('checked', this.checked);
    });
});
</script>
