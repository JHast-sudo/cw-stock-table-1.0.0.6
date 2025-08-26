<?php
defined( 'ABSPATH' ) || exit;

/**
 * Central Mapping Interface
 * Map WooCommerce platform and region attributes to CWS values
 * Steam Price Mapping for competitive pricing
 */

// Security check
if ( ! current_user_can( 'manage_options' ) ) {
    wp_die( 'Unauthorized access' );
}

// Handle form submissions
$message = '';
$message_type = '';

// Handle Steam mapping CSV upload
if ( isset( $_POST['upload_steam_csv'] ) && wp_verify_nonce( $_POST['_wpnonce'], 'upload_steam_csv' ) ) {
    // Debug info for file upload
    error_log('Steam CSV Upload attempt:');
    error_log('FILES array: ' . print_r($_FILES, true));
    error_log('POST array keys: ' . print_r(array_keys($_POST), true));
    
    $result = cwst_handle_steam_csv_upload();
    $message = $result['message'];
    $message_type = $result['success'] ? 'updated' : 'error';
    
    error_log('Upload result: ' . print_r($result, true));
}

// Handle Steam URL scan
if ( isset( $_POST['scan_steam_url'] ) ) {
    // Check if nonce is valid for any of our actions (since we're reusing the same form)
    $nonce_valid = wp_verify_nonce( $_POST['_wpnonce'], 'upload_steam_csv' ) || 
                   wp_verify_nonce( $_POST['_wpnonce'], 'scan_steam_url' ) ||
                   wp_verify_nonce( $_POST['_wpnonce'], 'save_steam_mapping' );
    
    if ($nonce_valid) {
        // Debug info for Steam scan
        error_log('Steam URL Scan attempt:');
        error_log('POST data: ' . print_r($_POST, true));
        
        $result = cwst_handle_steam_url_scan();
        $message = $result['message'];
        $message_type = $result['success'] ? 'updated' : 'error';
        
        error_log('Steam scan result: ' . print_r($result, true));
    } else {
        $message = 'Security verification failed. Please try again.';
        $message_type = 'error';
        error_log('Steam URL scan: Nonce verification failed');
    }
}

// Handle Steam mapping save
if ( isset( $_POST['save_steam_mapping'] ) && wp_verify_nonce( $_POST['_wpnonce'], 'save_steam_mapping' ) ) {
    error_log('Steam Mapping Save attempt:');
    error_log('POST data keys: ' . print_r(array_keys($_POST), true));
    
    $result = cwst_handle_steam_mapping_save();
    $message = $result['message'];
    $message_type = $result['success'] ? 'updated' : 'error';
    
    error_log('Steam mapping save result: ' . print_r($result, true));
}

// Handle Bulk Steam mapping save
if ( isset( $_POST['save_bulk_steam_mappings'] ) ) {
    // Use the upload_steam_csv nonce since we're using the same form area
    if ( wp_verify_nonce( $_POST['_wpnonce'], 'upload_steam_csv' ) ) {
        error_log('Bulk Steam Mapping Save attempt:');
        error_log('POST data keys: ' . print_r(array_keys($_POST), true));
        error_log('Full POST data: ' . print_r($_POST, true));
        
        $result = cwst_handle_bulk_steam_mapping_save();
        $message = $result['message'];
        $message_type = $result['success'] ? 'updated' : 'error';
        
        error_log('Bulk Steam mapping save result: ' . print_r($result, true));
    } else {
        $message = 'Security verification failed. Please try again.';
        $message_type = 'error';
        error_log('Bulk Steam mapping save: Nonce verification failed');
    }
}

// Handle Unified Platform Mapping
if ( isset( $_POST['save_unified_platform_mapping'] ) && wp_verify_nonce( $_POST['_wpnonce'], 'save_unified_platform_mapping' ) ) {
    $mappings = $_POST['unified_platform_mapping'] ?? [];
    
    error_log('Unified Platform Mapping Save:');
    error_log('Mappings: ' . print_r($mappings, true));
    
    foreach ( $mappings as $wc_platform => $data ) {
        $cws_platforms = $data['cws_platforms'] ?? [];
        $instructions_page = $data['instructions_page'] ?? '';
        $instructions_shortlink = $data['instructions_shortlink'] ?? '';
        
        // Save to database
        update_option( "cwst_unified_platform_{$wc_platform}", [
            'cws_platforms' => $cws_platforms,
            'instructions_page' => $instructions_page,
            'instructions_shortlink' => $instructions_shortlink
        ] );
    }
    
    $message = 'Unified platform mappings saved successfully!';
    $message_type = 'updated';
}

// Handle Region Mapping
if ( isset( $_POST['save_region_mapping'] ) && wp_verify_nonce( $_POST['_wpnonce'], 'save_region_mapping' ) ) {
    $mappings = $_POST['region_mapping'] ?? [];
    
    foreach ( $mappings as $wc_region => $cws_region ) {
        update_option( "cwst_region_map_{$wc_region}", $cws_region );
    }
    
    $message = 'Region mappings saved successfully!';
    $message_type = 'updated';
}

?>

<div class="wrap">
    <h1>🗺️ Platform & Region Central Mapping</h1>
    
    <?php if ( $message ): ?>
        <div class="notice notice-<?php echo esc_attr( $message_type ); ?> is-dismissible">
            <p><?php echo esc_html( $message ); ?></p>
        </div>
    <?php endif; ?>

    <!-- Steam Price Mapping Section - FIRST -->
    <div class="card" style="margin-bottom: 20px; width: 100%; max-width: none;">
        <h2>💰 Steam Price Mapping</h2>
        <p><strong>Competitive Pricing:</strong> Map your WooCommerce products to Steam store pages for automated price monitoring and competitive analysis.</p>
        
        <!-- Upload and Controls -->
        <div style="background:#f0f8ff;border:1px solid #0073aa;padding:15px;border-radius:8px;margin-bottom:20px;">
            <form method="post" action="" enctype="multipart/form-data" style="display:inline-block;margin-right:20px;">
                <?php wp_nonce_field( 'upload_steam_csv' ); ?>
                <label for="steam-csv-file"><strong>📤 CSV Upload:</strong></label>
                <input type="file" id="steam-csv-file" name="steam_csv" accept=".csv" required>
                <input type="submit" name="upload_steam_csv" class="button button-secondary" value="Upload & Scan Steam URLs">
                <small style="display:block;margin-top:5px;color:#666;">Format: WooCommerce ID, Steam URL</small>
            </form>
            
            <!-- Steam Mapping Controls -->
            <div style="margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #0073aa;">
                <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                    <button type="button" id="test-js-btn" class="button">🧪 Test JS</button>
                    <button type="button" id="scan-selected-btn" class="button button-primary">
                        🔍 Scan Selected Products
                    </button>
                    <button type="button" id="save-mappings-btn" class="button button-primary">
                        💾 Save All Steam Mappings
                    </button>
                    <div id="scan-progress" style="margin-left: 15px; font-weight: bold;"></div>
                </div>
            </div>

            <div style="display:inline-block;">
                <label for="woo-category-filter"><strong>🛍️ Woo Category Filter:</strong></label>
                <select id="woo-category-filter">
                    <option value="">All Products</option>
                    <option value="PC">PC</option>
                    <option value="PlayStation">PlayStation</option>
                    <option value="Xbox">Xbox</option>
                    <option value="Nintendo">Nintendo</option>
                    <option value="Mobile">Mobile</option>
                    <option value="DLC">DLC</option>
                    <option value="Bundle">Bundle</option>
                </select>
                
                <label for="steam-status-filter" style="margin-left:15px;"><strong>📊 Status Filter:</strong></label>
                <select id="steam-status-filter">
                    <option value="">All Statuses</option>
                    <option value="unmapped">Unmapped</option>
                    <option value="mapped">Mapped</option>
                    <option value="pending">Pending</option>
                    <option value="error">Error</option>
                </select>
            </div>
        </div>
        
        <!-- CSV Export Button for Steam Mappings -->
        <div style="margin-bottom: 10px;">
            <button type="button" id="export-steam-csv" class="button button-secondary" onclick="exportSteamMappingsCSV()">
                📊 Export Steam Mappings to CSV (Debug)
            </button>
        </div>
        
        <!-- Steam Mapping Table -->
        <div id="steam-mapping-table-container"><?php echo cwst_render_steam_mapping_table(); ?>
        </div>
    </div>

    <!-- Unified Platform Mapping - SECOND -->
    <div class="card" style="margin-bottom: 20px; width: 100%; max-width: none;">
        <h2>🎮 Unified Platform Mapping</h2>
        <p><strong>One-to-Many Mapping:</strong> Map each WooCommerce platform to multiple CodeswWholesale platforms and set delivery instructions.</p>
        
        <form method="post" action="">
            <?php wp_nonce_field( 'save_unified_platform_mapping' ); ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th style="width:20%;">WooCommerce Platform</th>
                        <th style="width:35%;">CWS Platforms</th>
                        <th style="width:25%;">Instructions Page</th>
                        <th style="width:20%;">Short Link</th>
                    </tr>
                </thead>
                        <tbody>
                            <?php
                            $wc_platforms = ['PC', 'PlayStation', 'Xbox', 'Nintendo', 'Mobile', 'VR', 'Steam', 'Epic Games', 'GOG', 'Origin', 'Uplay'];
                            $cws_platforms = cwst_get_cws_platforms();
                            $pages = get_pages();
                            
                            foreach ( $wc_platforms as $wc_platform_key => $wc_platform ) {
                                $current_mapping = get_option( "cwst_unified_platform_{$wc_platform_key}", [] );
                                $selected_platforms = $current_mapping['cws_platforms'] ?? [];
                                $current_instructions_page = $current_mapping['instructions_page'] ?? '';
                                $current_shortlink = $current_mapping['instructions_shortlink'] ?? '';
                                ?>
                                <tr>
                                    <td style="vertical-align:middle;"><strong><?php echo esc_html( $wc_platform ); ?></strong></td>
                                    <td>
                                        <div class="cwst-multi-select-wrapper">
                                            <div class="cwst-selected-tags" id="unified-platform-tags-<?php echo esc_attr( $wc_platform_key ); ?>">
                                                <?php foreach ( $selected_platforms as $selected_platform ) : ?>
                                                    <span class="cwst-tag" data-value="<?php echo esc_attr( $selected_platform ); ?>">
                                                        <?php echo esc_html( $selected_platform ); ?>
                                                        <span class="cwst-remove-tag">×</span>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                            
                                            <input type="text" class="cwst-dropdown-trigger" placeholder="Click to add CWS platforms..." readonly data-dropdown="unified-platform-dropdown-<?php echo esc_attr( $wc_platform_key ); ?>" data-tags="unified-platform-tags-<?php echo esc_attr( $wc_platform_key ); ?>" data-input-container="unified-platform-inputs-<?php echo esc_attr( $wc_platform_key ); ?>">
                                            <div class="cwst-dropdown-list" id="unified-platform-dropdown-<?php echo esc_attr( $wc_platform_key ); ?>">
                                                <?php foreach ( $cws_platforms as $cws_platform ) : ?>
                                                    <div class="cwst-dropdown-item" data-value="<?php echo esc_attr( $cws_platform ); ?>" data-tags="unified-platform-tags-<?php echo esc_attr( $wc_platform_key ); ?>" data-input-container="unified-platform-inputs-<?php echo esc_attr( $wc_platform_key ); ?>" data-input-name="unified_platform_mapping[<?php echo esc_attr( $wc_platform_key ); ?>][cws_platforms][]">
                                                        <?php echo esc_html( $cws_platform ); ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        
                                        <div class="cwst-hidden-inputs" id="unified-platform-inputs-<?php echo esc_attr( $wc_platform_key ); ?>">
                                            <?php foreach ( $selected_platforms as $selected_platform ) : ?>
                                                <input type="hidden" name="unified_platform_mapping[<?php echo esc_attr( $wc_platform_key ); ?>][cws_platforms][]" value="<?php echo esc_attr( $selected_platform ); ?>">
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <select name="unified_platform_mapping[<?php echo esc_attr( $wc_platform_key ); ?>][instructions_page]" style="width:100%;">
                                            <option value="">Select Instructions Page</option>
                                            <?php foreach ( $pages as $page ) : ?>
                                                <option value="<?php echo esc_attr( $page->ID ); ?>" <?php selected( $current_instructions_page, $page->ID ); ?>>
                                                    <?php echo esc_html( $page->post_title ); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" 
                                               name="unified_platform_mapping[<?php echo esc_attr( $wc_platform_key ); ?>][instructions_shortlink]"
                                               value="<?php echo esc_attr( $current_shortlink ); ?>"
                                               placeholder="https://short.link"
                                               style="width:100%;">
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                    
                    <p class="submit">
                        <input type="submit" name="save_unified_platform_mapping" class="button-primary" value="💾 Save Unified Platform Mappings">
                    </p>
                </form>
            </div>
        
        <!-- Region Mapping - Full Width -->
        <div class="card" style="margin-bottom: 20px; width: 100%; max-width: none;">
            <h2>🌍 Region Mapping</h2>
            <p><strong>Global Regions:</strong> Map WooCommerce regions to CodeswWholesale regional variants.</p>
            
            <form method="post" action="">
                <?php wp_nonce_field( 'save_region_mapping' ); ?>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th>WooCommerce Region</th>
                                <th>CWS Region</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $wc_regions = ['Global', 'US', 'EU', 'UK', 'Asia', 'ROW'];
                            $cws_regions = cwst_get_cws_regions();
                            
                            foreach ( $wc_regions as $wc_region ) {
                                $current_mapping = get_option( "cwst_region_map_{$wc_region}", '' );
                                ?>
                                <tr>
                                    <td><strong><?php echo esc_html( $wc_region ); ?></strong></td>
                                    <td>
                                        <select name="region_mapping[<?php echo esc_attr( $wc_region ); ?>]" style="width:100%;">
                                            <option value="">Select CWS Region</option>
                                            <?php foreach ( $cws_regions as $cws_region ) : ?>
                                                <option value="<?php echo esc_attr( $cws_region ); ?>" <?php selected( $current_mapping, $cws_region ); ?>>
                                                    <?php echo esc_html( $cws_region ); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                    
                    <p class="submit">
                        <input type="submit" name="save_region_mapping" class="button-primary" value="🌍 Save Region Mappings">
                    </p>
                </form>
            </div>
</div>
<!-- Include Modal CSS and JS -->
<link rel="stylesheet" type="text/css" href="<?php echo plugin_dir_url( dirname( __FILE__ ) ) . 'assets/cwst-modal.css'; ?>">

<style>
/* Force full width for all mapping cards */
.wrap .card {
    width: 100% !important;
    max-width: none !important;
    box-sizing: border-box;
}

/* Ensure tables are full width within cards */
.wrap .card .wp-list-table {
    width: 100% !important;
}

/* Override WordPress admin container constraints */
#wpbody-content .wrap {
    max-width: none !important;
}

/* Steam mapping table full width */
#steam-mapping-table-container {
    width: 100%;
    overflow-x: auto;
}

#steam-mapping-table-container table {
    width: 100%;
    min-width: 800px;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Steam Mapping JavaScript Loaded');
    
    // Initialize all event listeners
    initializeEventListeners();
    initializeMultiSelectDropdowns();
    initializeFilters();
});

function initializeEventListeners() {
    // Test JavaScript button
    const testBtn = document.getElementById('test-js-btn');
    if (testBtn) {
        testBtn.addEventListener('click', testJavaScript);
        console.log('✅ Test JS button listener attached');
    }
    
    // Scan selected products button
    const scanBtn = document.getElementById('scan-selected-btn');
    if (scanBtn) {
        scanBtn.addEventListener('click', scanSelectedProducts);
        console.log('✅ Scan selected button listener attached');
    }
    
    // Save all mappings button
    const saveBtn = document.getElementById('save-mappings-btn');
    if (saveBtn) {
        saveBtn.addEventListener('click', saveAllMappings);
        console.log('✅ Save mappings button listener attached');
    }
}

function initializeFilters() {
    // Category filter
    const categoryFilter = document.getElementById('woo-category-filter');
    if (categoryFilter) {
        categoryFilter.addEventListener('change', filterSteamMappingTable);
        console.log('✅ Category filter listener attached');
    }
    
    // Status filter
    const statusFilter = document.getElementById('steam-status-filter');
    if (statusFilter) {
        statusFilter.addEventListener('change', filterSteamMappingTable);
        console.log('✅ Status filter listener attached');
    }
}

function testJavaScript() {
    console.log('🧪 JavaScript Test Function Called');
    alert('✅ JavaScript is working! All event listeners are properly attached.');
    
    // Test DOM element access
    const testElements = [
        { id: 'test-js-btn', name: 'Test JS Button' },
        { id: 'scan-selected-btn', name: 'Scan Selected Button' },
        { id: 'save-mappings-btn', name: 'Save Mappings Button' },
        { id: 'woo-category-filter', name: 'Category Filter' },
        { id: 'steam-status-filter', name: 'Status Filter' },
        { id: 'steam-mapping-table-container', name: 'Table Container' }
    ];
    
    testElements.forEach(element => {
        const el = document.getElementById(element.id);
        console.log(`${element.name}: ${el ? '✅ Found' : '❌ Not Found'}`);
    });
    
    // Test checkbox selection
    const checkboxes = document.querySelectorAll('input.product-selector');
    console.log(`Steam product checkboxes found: ${checkboxes.length}`);
    const checkedBoxes = document.querySelectorAll('input.product-selector:checked');
    console.log(`Steam product checkboxes checked: ${checkedBoxes.length}`);
}

function scanSelectedProducts() {
    console.log('🔍 Scan Selected Products Called');
    
    const checkboxes = document.querySelectorAll('input.product-selector:checked');
    console.log('Found checkboxes:', checkboxes.length);
    
    if (checkboxes.length === 0) {
        alert('Please select products to scan.');
        return;
    }
    
    const progressDiv = document.getElementById('scan-progress');
    if (progressDiv) {
        progressDiv.innerHTML = `Scanning ${checkboxes.length} products...`;
    }
    
    let completedScans = 0;
    const totalScans = checkboxes.length;
    
    checkboxes.forEach((checkbox, index) => {
        setTimeout(() => {
            scanSingleProduct(checkbox.value)
                .then(result => {
                    completedScans++;
                    updateScanProgress(completedScans, totalScans, progressDiv);
                    console.log(`✅ Scan completed for product ${checkbox.value}`);
                })
                .catch(error => {
                    completedScans++;
                    updateScanProgress(completedScans, totalScans, progressDiv);
                    console.error(`❌ Scan failed for product ${checkbox.value}:`, error);
                });
        }, index * 2000); // 2 second delay between scans
    });
}

function scanSingleProduct(productId) {
    return new Promise((resolve, reject) => {
        const formData = new FormData();
        formData.append('scan_steam_url', '1');
        formData.append('woo_product_id', productId);
        formData.append('_wpnonce', document.querySelector('input[name="_wpnonce"]').value);
        
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.text())
        .then(html => {
            // Don't refresh table automatically - let user see the results
            // refreshSteamMappingTable();
            resolve({ success: true });
        })
        .catch(error => {
            reject(error);
        });
    });
}

function updateScanProgress(completed, total, progressDiv) {
    if (progressDiv) {
        progressDiv.innerHTML = `Scanning progress: ${completed}/${total} completed`;
        
        if (completed === total) {
            setTimeout(() => {
                progressDiv.innerHTML = '✅ Scan completed! <button onclick="window.location.reload()" class="button button-small">Refresh Table</button>';
                setTimeout(() => {
                    progressDiv.innerHTML = '';
                }, 10000); // Show for 10 seconds
            }, 500);
        }
    }
}

function saveAllMappings() {
    console.log('💾 Save All Steam Mappings Called');
    
    const mappings = collectSteamMappings();
    if (mappings.length === 0) {
        alert('No Steam mappings found to save. Make sure you have configured Steam products first.');
        return;
    }
    
    console.log('Collected mappings:', mappings);
    
    const progressDiv = document.getElementById('scan-progress');
    if (progressDiv) {
        progressDiv.innerHTML = `Preparing to save ${mappings.length} Steam mapping${mappings.length > 1 ? 's' : ''}...`;
    }
    
    // Create a form for traditional POST submission
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = window.location.href;
    
    // Add nonce field
    const nonceInput = document.createElement('input');
    nonceInput.type = 'hidden';
    nonceInput.name = '_wpnonce';
    nonceInput.value = document.querySelector('input[name="_wpnonce"]').value;
    form.appendChild(nonceInput);
    
    // Add save action field
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'save_bulk_steam_mappings';
    actionInput.value = '1';
    form.appendChild(actionInput);
    
    // Add all mappings as form fields
    mappings.forEach((mapping, index) => {
        console.log(`Adding mapping ${index + 1}: WooID=${mapping.wooId}, SteamAppID=${mapping.steamAppId}, SteamName="${mapping.steamProductName}"`);
        
        // Steam App ID
        const appIdInput = document.createElement('input');
        appIdInput.type = 'hidden';
        appIdInput.name = `steam_mappings[${mapping.wooId}][app_id]`;
        appIdInput.value = mapping.steamAppId;
        form.appendChild(appIdInput);
        
        // Steam Product Name
        const nameInput = document.createElement('input');
        nameInput.type = 'hidden';
        nameInput.name = `steam_mappings[${mapping.wooId}][product_name]`;
        nameInput.value = mapping.steamProductName;
        form.appendChild(nameInput);
        
        // Steam Category (default)
        const categoryInput = document.createElement('input');
        categoryInput.type = 'hidden';
        categoryInput.name = `steam_mappings[${mapping.wooId}][category]`;
        categoryInput.value = 'Base Game';
        form.appendChild(categoryInput);
    });
    
    // Add form to page and submit (this will cause normal page reload)
    document.body.appendChild(form);
    console.log(`Submitting form with ${mappings.length} mappings...`);
    form.submit();
}

function exportSteamMappingsCSV() {
    console.log('📊 CSV Export Started');
    
    const table = document.querySelector('#steam-mapping-table-container table');
    if (!table) {
        alert('No Steam mapping table found');
        return;
    }
    
    // Prepare CSV data
    const csvData = [];
    
    // Add headers
    csvData.push(['Woo_ID', 'Woo_Product_Name', 'Steam_URL', 'Steam_App_ID', 'Steam_Product_Name', 'Status', 'Available_Products_Count']);
    
    // Process each row
    const rows = table.querySelectorAll('tbody tr');
    rows.forEach((row) => {
        const checkbox = row.querySelector('input.product-selector');
        if (!checkbox) return;
        
        const wooId = checkbox.value;
        const wooName = row.cells[2]?.textContent?.trim() || '';
        const steamUrl = row.querySelector('td:nth-child(4) a')?.href || '';
        const statusCell = row.cells[5]?.textContent?.trim() || '';
        
        // Get steam product info from dropdown
        const dropdown = row.querySelector('select');
        let steamAppId = '';
        let steamProductName = '';
        let availableProductsCount = 0;
        
        if (dropdown) {
            const selectedOption = dropdown.querySelector('option:checked');
            if (selectedOption && selectedOption.value) {
                steamAppId = selectedOption.value;
                steamProductName = selectedOption.textContent.replace(/\([^)]*\)$/, '').trim();
            }
            
            // Count available products (excluding placeholder options)
            const validOptions = dropdown.querySelectorAll('option[value]:not([value=""])');
            availableProductsCount = validOptions.length;
        }
        
        csvData.push([wooId, wooName, steamUrl, steamAppId, steamProductName, statusCell, availableProductsCount]);
    });
    
    // Convert to CSV string
    const csvContent = csvData.map(row => 
        row.map(field => `"${String(field).replace(/"/g, '""')}"`).join(',')
    ).join('\n');
    
    // Create download
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `steam_mappings_debug_${new Date().toISOString().slice(0,10)}.csv`;
    link.style.display = 'none';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    console.log(`📊 CSV Export Complete: ${csvData.length - 1} mappings exported`);
    alert(`Steam mappings exported to CSV! ${csvData.length - 1} mappings included.`);
}

function collectSteamMappings() {
    const mappings = [];
    const table = document.querySelector('#steam-mapping-table-container table');
    
    if (!table) {
        console.error('Steam mapping table not found');
        return mappings;
    }
    
    const rows = table.querySelectorAll('tbody tr');
    console.log(`Checking ${rows.length} table rows for ALL mappings (no selection required)`);
    
    rows.forEach((row, index) => {
        // Get product ID from the row - no longer checking for selection
        const checkbox = row.querySelector('input.product-selector');
        if (!checkbox) return;
        
        const productId = checkbox.value;
        console.log(`Processing row ${index + 1} for product ID: ${productId}`);
        
        // Get steam data from different sources based on the row structure
        let steamAppId = '';
        let steamProductName = '';
        
        // Method 1: Look for select dropdown (pending/error status)
        const selectElement = row.querySelector('select');
        if (selectElement && selectElement.value) {
            steamAppId = selectElement.value;
            const selectedOption = selectElement.options[selectElement.selectedIndex];
            if (selectedOption && selectedOption.text) {
                steamProductName = selectedOption.text;
                console.log(`Found dropdown mapping: ${steamProductName} (${steamAppId})`);
            }
        } else {
            // Method 2: Extract from display text (completed mappings)
            const steamCell = row.cells[4]; // Steam Product column
            if (steamCell && steamCell.textContent) {
                const text = steamCell.textContent.trim();
                console.log(`Checking display text in cell: "${text}"`);
                // Extract app ID from text like "Game Name (12345)"
                const match = text.match(/^(.+)\s+\((\d+)\)$/);
                if (match) {
                    steamProductName = match[1].trim();
                    steamAppId = match[2].trim();
                    console.log(`Found display mapping: ${steamProductName} (${steamAppId})`);
                } else {
                    console.log(`Text format doesn't match expected pattern: "${text}"`);
                }
            } else {
                console.log('No steam cell or text content found');
            }
        }
        
        if (steamAppId && steamProductName) {
            mappings.push({
                wooId: productId,
                steamAppId: steamAppId,
                steamProductName: steamProductName
            });
            console.log(`✅ Added mapping: WooID ${productId} -> Steam ${steamAppId}`);
        } else {
            console.log(`⚠️ No valid Steam mapping found for product ${productId} (this may be normal for pending items)`);
        }
    });
    
    console.log(`Collected ${mappings.length} total mappings to save`);
    return mappings;
}

function filterSteamMappingTable() {
    console.log('🔍 Filtering Steam mapping table');
    
    const categoryFilter = document.getElementById('woo-category-filter');
    const statusFilter = document.getElementById('steam-status-filter');
    
    if (!categoryFilter || !statusFilter) {
        console.error('Filter elements not found');
        return;
    }
    
    const categoryValue = categoryFilter.value.toLowerCase();
    const statusValue = statusFilter.value.toLowerCase();
    
    console.log(`Filtering by category: "${categoryValue}", status: "${statusValue}"`);
    
    const table = document.querySelector('#steam-mapping-table-container table');
    if (!table) {
        console.error('Steam mapping table not found');
        return;
    }
    
    const rows = table.querySelectorAll('tbody tr');
    let visibleCount = 0;
    
    rows.forEach(row => {
        let showRow = true;
        
        // Category filter
        if (categoryValue) {
            const categoryCell = row.cells[2]; // Platform column
            if (categoryCell && !categoryCell.textContent.toLowerCase().includes(categoryValue)) {
                showRow = false;
            }
        }
        
        // Status filter
        if (statusValue && showRow) {
            const statusCell = row.cells[5]; // Status column
            if (statusCell) {
                const statusText = statusCell.textContent.toLowerCase();
                if (statusValue === 'unmapped' && !statusText.includes('unmapped')) {
                    showRow = false;
                } else if (statusValue === 'mapped' && !statusText.includes('mapped')) {
                    showRow = false;
                } else if (statusValue === 'pending' && !statusText.includes('pending')) {
                    showRow = false;
                } else if (statusValue === 'error' && !statusText.includes('error')) {
                    showRow = false;
                }
            }
        }
        
        row.style.display = showRow ? '' : 'none';
        if (showRow) visibleCount++;
    });
    
    console.log(`Filtered results: ${visibleCount} rows visible`);
}

function refreshSteamMappingTable() {
    console.log('🔄 Refreshing Steam mapping table');
    
    // Show loading indicator
    const container = document.getElementById('steam-mapping-table-container');
    if (container) {
        container.innerHTML = '<p>Loading updated data...</p>';
    }
    
    // Make AJAX call to get fresh table data
    const formData = new FormData();
    formData.append('action', 'refresh_steam_table');
    formData.append('_wpnonce', document.querySelector('input[name="_wpnonce"]').value);
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(html => {
        // Parse the response to extract just the table content
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        const newTableContainer = doc.querySelector('#steam-mapping-table-container');
        
        if (newTableContainer && container) {
            container.innerHTML = newTableContainer.innerHTML;
            console.log('✅ Steam table refreshed successfully');
        } else {
            console.error('❌ Could not find table container in response');
            // Fallback to reload if parsing fails
            window.location.reload();
        }
    })
    .catch(error => {
        console.error('❌ Error refreshing table:', error);
        if (container) {
            container.innerHTML = '<p>Error loading data. <button onclick="window.location.reload()">Reload Page</button></p>';
        }
    });
}

function initializeMultiSelectDropdowns() {
    console.log('🎮 Initializing multi-select dropdowns');
    
    // Handle dropdown triggers
    document.querySelectorAll('.cwst-dropdown-trigger').forEach(trigger => {
        trigger.addEventListener('click', function() {
            const dropdownId = this.getAttribute('data-dropdown');
            const dropdown = document.getElementById(dropdownId);
            if (dropdown) {
                dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
            }
        });
    });
    
    // Handle dropdown item clicks
    document.querySelectorAll('.cwst-dropdown-item').forEach(item => {
        item.addEventListener('click', function() {
            const value = this.getAttribute('data-value');
            const tagsId = this.getAttribute('data-tags');
            const inputContainerId = this.getAttribute('data-input-container');
            const inputName = this.getAttribute('data-input-name');
            
            selectItem(this, tagsId, inputContainerId, inputName);
        });
    });
    
    // Handle tag removal
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('cwst-remove-tag')) {
            const tag = e.target.parentElement;
            const value = tag.getAttribute('data-value');
            
            // Remove tag
            tag.remove();
            
            // Remove corresponding hidden input
            const tagContainer = e.target.closest('.cwst-selected-tags');
            const dropdownTrigger = tagContainer.nextElementSibling;
            const inputContainerId = dropdownTrigger.getAttribute('data-input-container');
            const inputContainer = document.getElementById(inputContainerId);
            
            if (inputContainer) {
                const hiddenInput = inputContainer.querySelector(`input[value="${value}"]`);
                if (hiddenInput) {
                    hiddenInput.remove();
                }
            }
        }
    });
    
    // Close dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.cwst-multi-select-wrapper')) {
            document.querySelectorAll('.cwst-dropdown-list').forEach(dropdown => {
                dropdown.style.display = 'none';
            });
        }
    });
}

function selectItem(element, tagsId, inputContainerId, inputName) {
    const value = element.getAttribute('data-value');
    const text = element.textContent;
    
    // Check if already selected
    const tagsContainer = document.getElementById(tagsId);
    const existingTag = tagsContainer.querySelector(`[data-value="${value}"]`);
    
    if (existingTag) {
        alert('This platform is already selected.');
        return;
    }
    
    // Add visual tag
    const tag = document.createElement('span');
    tag.className = 'cwst-tag';
    tag.setAttribute('data-value', value);
    tag.innerHTML = `${text} <span class="cwst-remove-tag">×</span>`;
    tagsContainer.appendChild(tag);
    
    // Add hidden input
    const inputContainer = document.getElementById(inputContainerId);
    const hiddenInput = document.createElement('input');
    hiddenInput.type = 'hidden';
    hiddenInput.name = inputName;
    hiddenInput.value = value;
    inputContainer.appendChild(hiddenInput);
    
    // Close dropdown
    const dropdown = element.closest('.cwst-dropdown-list');
    if (dropdown) {
        dropdown.style.display = 'none';
    }
    
    console.log(`Selected platform: ${text} (${value})`);
}

function toggleAllSelections() {
    const selectAllCheckbox = document.getElementById('select-all-products');
    const productCheckboxes = document.querySelectorAll('input.product-selector[type="checkbox"]');
    
    console.log(`Toggle all selections: ${selectAllCheckbox.checked}`);
    
    productCheckboxes.forEach(checkbox => {
        checkbox.checked = selectAllCheckbox.checked;
    });
    
    console.log(`Set ${productCheckboxes.length} checkboxes to ${selectAllCheckbox.checked}`);
}

function updateSteamMapping(wooProductId, steamAppId, steamProductName) {
    console.log(`🔄 Update Steam Mapping: Product ${wooProductId} -> Steam ${steamAppId} (${steamProductName})`);
    
    // Skip if no valid selection
    if (!steamAppId || steamAppId === '') {
        console.log('No Steam App ID selected, skipping update');
        return;
    }
    
    // Clean the product name - remove dropdown placeholder text and unescape
    let cleanProductName = steamProductName;
    
    // Remove the "Select Steam Product..." prefix if it exists
    if (cleanProductName.startsWith('Select Steam Product...')) {
        cleanProductName = cleanProductName.replace('Select Steam Product...', '');
    }
    
    // Handle multiple levels of escaping - more aggressive cleaning
    cleanProductName = cleanProductName
        .replace(/\\\\\\/g, '\\')  // Triple backslashes to single
        .replace(/\\\\/g, '\\')    // Double backslashes to single  
        .replace(/\\\'/g, "'")     // Escaped apostrophes
        .replace(/\\\"/g, '"')     // Escaped quotes
        .replace(/\\n/g, '\n')     // Escaped newlines
        .replace(/\\t/g, '\t');    // Escaped tabs
    
    // Unescape HTML entities  
    const tempElement = document.createElement('div');
    tempElement.innerHTML = cleanProductName;
    cleanProductName = tempElement.textContent || tempElement.innerText;
    
    console.log(`Cleaned product name: "${cleanProductName}"`);
    
    // Create form data for immediate save
    const formData = new FormData();
    formData.append('save_steam_mapping', '1');
    formData.append('woo_product_id', wooProductId);
    formData.append('steam_app_id', steamAppId);
    formData.append('steam_product_name', cleanProductName);
    formData.append('_wpnonce', document.querySelector('input[name="_wpnonce"]').value);
    
    // Send update request
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        console.log(`✅ Steam mapping updated for product ${wooProductId}`);
        // Optionally refresh the page or update UI
    })
    .catch(error => {
        console.error(`❌ Failed to update Steam mapping:`, error);
    });
}
</script>

<style>
.cwst-multi-select-wrapper {
    position: relative;
    width: 100%;
}

.cwst-selected-tags {
    min-height: 30px;
    border: 1px solid #ddd;
    padding: 5px;
    background: white;
    margin-bottom: 5px;
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
}

.cwst-tag {
    background: #0073aa;
    color: white;
    padding: 3px 8px;
    border-radius: 3px;
    font-size: 12px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.cwst-remove-tag {
    cursor: pointer;
    font-weight: bold;
    font-size: 14px;
}

.cwst-remove-tag:hover {
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    width: 16px;
    height: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
}

.cwst-dropdown-trigger {
    width: 100%;
    padding: 5px;
    border: 1px solid #ddd;
    background: white;
    cursor: pointer;
}

.cwst-dropdown-list {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #ddd;
    max-height: 200px;
    overflow-y: auto;
    z-index: 1000;
}

.cwst-dropdown-item {
    padding: 8px 12px;
    cursor: pointer;
    border-bottom: 1px solid #eee;
}

.cwst-dropdown-item:hover {
    background: #f0f8ff;
}

.cwst-dropdown-item:last-child {
    border-bottom: none;
}

.cwst-hidden-inputs {
    display: none;
}
</style>
