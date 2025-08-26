<?php
defined( 'ABSPATH' ) || exit;

/**
 * Clean Steam Mapping Interface
 * Simplified version with working JavaScript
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
    $result = cwst_handle_steam_csv_upload();
    $message = $result['message'];
    $message_type = $result['success'] ? 'updated' : 'error';
}

// Handle Steam URL scan
if ( isset( $_POST['scan_steam_url'] ) ) {
    $nonce_valid = wp_verify_nonce( $_POST['_wpnonce'], 'upload_steam_csv' );
    if ($nonce_valid) {
        $result = cwst_handle_steam_url_scan();
        $message = $result['message'];
        $message_type = $result['success'] ? 'updated' : 'error';
    } else {
        $message = 'Security check failed. Please refresh the page and try again.';
        $message_type = 'error';
    }
}

// Handle Steam mapping save
if ( isset( $_POST['save_steam_mapping'] ) && wp_verify_nonce( $_POST['_wpnonce'], 'upload_steam_csv' ) ) {
    $result = cwst_handle_steam_mapping_save();
    $message = $result['message'];
    $message_type = $result['success'] ? 'updated' : 'error';
}

?>
<div class="wrap">
    <h1>💰 Steam Price Mapping - Clean Version</h1>
    
    <div class="notice notice-info">
        <p><strong>Purpose:</strong> Map your WooCommerce products to Steam store pages for competitive pricing analysis.</p>
    </div>

    <?php if ( ! empty( $message ) ) : ?>
        <div class="notice notice-<?php echo esc_attr( $message_type ); ?> is-dismissible">
            <p><?php echo esc_html( $message ); ?></p>
        </div>
    <?php endif; ?>

    <!-- Steam Price Mapping Section -->
    <div class="card" style="margin-bottom: 20px;">
        <h2>💰 Steam Price Mapping</h2>
        
        <!-- Upload Form -->
        <div style="background:#f0f8ff;border:1px solid #0073aa;padding:15px;border-radius:8px;margin-bottom:20px;">
            <form method="post" action="" enctype="multipart/form-data" style="display:inline-block;margin-right:20px;">
                <?php wp_nonce_field( 'upload_steam_csv' ); ?>
                <label for="steam-csv-file"><strong>📤 CSV Upload:</strong></label>
                <input type="file" id="steam-csv-file" name="steam_csv" accept=".csv" required>
                <input type="submit" name="upload_steam_csv" class="button button-secondary" value="Upload & Scan Steam URLs">
                <small style="display:block;margin-top:5px;color:#666;">Format: WooCommerce ID, Steam URL</small>
            </form>
        </div>
        
        <!-- Control Buttons -->
        <div style="margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #0073aa;">
            <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <button type="button" id="test-js-btn" class="button">🧪 Test JS</button>
                <button type="button" id="scan-selected-btn" class="button button-primary">
                    🔍 Scan Selected Products
                </button>
                <button type="button" id="save-mappings-btn" class="button button-secondary">
                    💾 Save All Mappings
                </button>
                <div id="scan-progress" style="margin-left: 15px; font-weight: bold;"></div>
            </div>
        </div>

        <!-- Filters -->
        <div style="margin-bottom: 15px;">
            <label for="woo-category-filter"><strong>🛍️ Category:</strong></label>
            <select id="woo-category-filter">
                <option value="">All Products</option>
                <option value="PC">PC</option>
                <option value="PlayStation">PlayStation</option>
                <option value="Xbox">Xbox</option>
                <option value="Nintendo">Nintendo</option>
            </select>
            
            <label for="steam-status-filter" style="margin-left:15px;"><strong>📊 Status:</strong></label>
            <select id="steam-status-filter">
                <option value="">All Statuses</option>
                <option value="pending">🔄 Pending</option>
                <option value="mapped">✅ Mapped</option>
                <option value="error">⚠️ Error</option>
            </select>
        </div>
        
        <!-- Steam Mapping Table -->
        <div id="steam-mapping-table-container">
            <?php cwst_render_steam_mapping_table(); ?>
        </div>
    </div>
</div>

<script>
// CLEAN STEAM MAPPING JAVASCRIPT
console.log('🚀 Steam Mapping JavaScript loading...');

// Test function
function testJavaScript() {
    console.log('✅ JavaScript test function called successfully!');
    alert('✅ JavaScript is working perfectly!');
}

// Toggle all product selections
function toggleAllSelections() {
    const masterCheckbox = document.getElementById('select-all-products');
    const checkboxes = document.querySelectorAll('.product-selector');
    
    if (!masterCheckbox || !checkboxes.length) {
        console.warn('Selection elements not found');
        return;
    }
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = masterCheckbox.checked;
    });
    console.log(`Toggled ${checkboxes.length} product selections:`, masterCheckbox.checked);
}

// Filter the Steam mapping table
function filterSteamMappingTable() {
    console.log('🔍 Filter function called');
    const wooFilter = document.getElementById('woo-category-filter')?.value || '';
    const statusFilter = document.getElementById('steam-status-filter')?.value || '';
    const table = document.getElementById('steam-mapping-table');
    
    if (!table) {
        console.error('❌ Steam mapping table not found');
        return;
    }
    
    const tbody = table.querySelector('tbody');
    if (!tbody) {
        console.error('❌ Table body not found');
        return;
    }
    
    const rows = tbody.querySelectorAll('tr');
    let visibleCount = 0;
    
    rows.forEach((row, index) => {
        const wooCategory = row.getAttribute('data-woo-category') || '';
        const rowStatus = getRowStatus(row);
        
        let showRow = true;
        
        // Filter by Woo category
        if (wooFilter && wooCategory.toLowerCase().indexOf(wooFilter.toLowerCase()) === -1) {
            showRow = false;
        }
        
        // Filter by status
        if (statusFilter && statusFilter !== rowStatus) {
            showRow = false;
        }
        
        row.style.display = showRow ? '' : 'none';
        if (showRow) visibleCount++;
    });
    
    console.log(`✅ Filtered table: ${visibleCount}/${rows.length} rows visible`);
}

// Get row status from table data
function getRowStatus(row) {
    const statusCell = row.cells[5]; // Assuming status is in 6th column
    if (!statusCell) return 'unknown';
    
    const statusText = statusCell.textContent || '';
    if (statusText.includes('✅')) return 'mapped';
    if (statusText.includes('🔄')) return 'pending';
    if (statusText.includes('⚠️')) return 'error';
    return 'pending';
}

// Scan selected products
function scanSelectedProducts() {
    console.log('🔍 Scan selected products called');
    const checkboxes = document.querySelectorAll('.product-selector:checked');
    const btn = document.getElementById('scan-selected-btn');
    const progress = document.getElementById('scan-progress');
    
    if (!btn || !progress) {
        console.error('❌ Button or progress elements not found');
        return;
    }
    
    console.log(`Found ${checkboxes.length} selected products`);
    
    if (checkboxes.length === 0) {
        alert('Please select products to scan first!');
        return;
    }
    
    btn.disabled = true;
    btn.innerHTML = '🔄 Scanning...';
    progress.innerHTML = `Starting scan of ${checkboxes.length} products...`;
    
    const selectedProducts = Array.from(checkboxes).map(cb => {
        const row = cb.closest('tr');
        const wooId = cb.value;
        const steamUrlLink = row.querySelector('td:nth-child(4) a');
        const steamUrl = steamUrlLink ? steamUrlLink.href : '';
        return { wooId, steamUrl };
    });
    
    console.log('Products to scan:', selectedProducts);
    
    // Scan products sequentially
    let currentIndex = 0;
    function scanNext() {
        if (currentIndex >= selectedProducts.length) {
            progress.innerHTML = `✅ Scan completed! Processed ${selectedProducts.length} products`;
            btn.disabled = false;
            btn.innerHTML = '🔍 Scan Selected Products';
            console.log('✅ Scan sequence completed successfully');
            return;
        }
        
        const product = selectedProducts[currentIndex];
        progress.innerHTML = `Scanning ${currentIndex + 1}/${selectedProducts.length}: Product ${product.wooId}`;
        
        const formData = new FormData();
        formData.append('scan_steam_url', '1');
        formData.append('woo_product_id', product.wooId);
        formData.append('steam_url', product.steamUrl);
        formData.append('_wpnonce', document.querySelector('input[name="_wpnonce"]').value);
        
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.text())
        .then(html => {
            console.log(`✅ Scan response received for product ${product.wooId}`);
            // Update the table with new data
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newContainer = doc.getElementById('steam-mapping-table-container');
            const oldContainer = document.getElementById('steam-mapping-table-container');
            
            if (newContainer && oldContainer) {
                oldContainer.innerHTML = newContainer.innerHTML;
                console.log(`✅ Table updated for product ${product.wooId}`);
            } else {
                console.warn(`⚠️ Could not update table for product ${product.wooId}`);
            }
            
            currentIndex++;
            setTimeout(scanNext, 1500); // Wait 1.5 seconds between scans
        })
        .catch(error => {
            console.error(`❌ Error scanning product ${product.wooId}:`, error);
            currentIndex++;
            setTimeout(scanNext, 1500);
        });
    }
    
    scanNext();
}

// Auto-save individual Steam mapping when user selects from dropdown
function updateSteamMapping(wooProductId, steamAppId, steamProductName) {
    console.log('💾 updateSteamMapping called:', { wooProductId, steamAppId, steamProductName });
    
    if (!steamAppId) {
        console.log('⚠️ No Steam app ID provided, skipping save');
        return;
    }
    
    const formData = new FormData();
    formData.append('save_steam_mapping', '1');
    formData.append('woo_product_id', wooProductId);
    formData.append('steam_app_id', steamAppId);
    formData.append('steam_product_name', steamProductName);
    formData.append('_wpnonce', document.querySelector('input[name="_wpnonce"]').value);
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(html => {
        console.log(`✅ Mapping saved successfully for product ${wooProductId}`);
        // Update the table to reflect changes
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        const newContainer = doc.getElementById('steam-mapping-table-container');
        const oldContainer = document.getElementById('steam-mapping-table-container');
        
        if (newContainer && oldContainer) {
            oldContainer.innerHTML = newContainer.innerHTML;
        }
    })
    .catch(error => {
        console.error('❌ Error saving mapping:', error);
        alert('Failed to save Steam mapping. Please try again.');
    });
}

// Save all current mapping selections
function saveAllMappings() {
    console.log('💾 Save all mappings called');
    const btn = document.getElementById('save-mappings-btn');
    const progress = document.getElementById('scan-progress');
    const selects = document.querySelectorAll('#steam-mapping-table select');
    
    if (!btn || !progress) {
        console.error('❌ Button or progress elements not found');
        return;
    }
    
    console.log(`Found ${selects.length} select elements`);
    
    let mappingsToSave = [];
    
    // Collect all current selections
    selects.forEach(select => {
        if (select.value && select.value !== '') {
            const row = select.closest('tr');
            const wooId = row.getAttribute('data-woo-id');
            const steamAppId = select.value;
            const steamProductName = select.options[select.selectedIndex].text;
            
            mappingsToSave.push({
                wooId: wooId,
                steamAppId: steamAppId,
                steamProductName: steamProductName
            });
        }
    });
    
    console.log(`Found ${mappingsToSave.length} mappings to save:`, mappingsToSave);
    
    if (mappingsToSave.length === 0) {
        alert('No mappings to save. Please select Steam products from the dropdowns first.');
        return;
    }
    
    btn.disabled = true;
    btn.innerHTML = '💾 Saving...';
    progress.innerHTML = `Saving ${mappingsToSave.length} mappings...`;
    
    // Save mappings sequentially
    let currentIndex = 0;
    let successCount = 0;
    let errorCount = 0;
    
    function saveNext() {
        if (currentIndex >= mappingsToSave.length) {
            progress.innerHTML = `✅ Save completed! ${successCount} saved, ${errorCount} errors`;
            btn.disabled = false;
            btn.innerHTML = '💾 Save All Mappings';
            console.log(`✅ Save sequence completed: ${successCount} successes, ${errorCount} errors`);
            return;
        }
        
        const mapping = mappingsToSave[currentIndex];
        progress.innerHTML = `Saving ${currentIndex + 1}/${mappingsToSave.length}: Product ${mapping.wooId}`;
        
        const formData = new FormData();
        formData.append('save_steam_mapping', '1');
        formData.append('woo_product_id', mapping.wooId);
        formData.append('steam_app_id', mapping.steamAppId);
        formData.append('steam_product_name', mapping.steamProductName);
        formData.append('_wpnonce', document.querySelector('input[name="_wpnonce"]').value);
        
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.text())
        .then(html => {
            console.log(`✅ Mapping saved: ${mapping.wooId}`);
            successCount++;
            currentIndex++;
            setTimeout(saveNext, 500);
        })
        .catch(error => {
            console.error(`❌ Error saving mapping ${mapping.wooId}:`, error);
            errorCount++;
            currentIndex++;
            setTimeout(saveNext, 500);
        });
    }
    
    saveNext();
}

// Event listeners - DOM ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 DOM loaded, setting up Steam Mapping interface...');
    
    // Add event listeners to buttons
    const testBtn = document.getElementById('test-js-btn');
    if (testBtn) {
        testBtn.addEventListener('click', testJavaScript);
        console.log('✅ Test button listener added');
    }
    
    const scanBtn = document.getElementById('scan-selected-btn');
    if (scanBtn) {
        scanBtn.addEventListener('click', scanSelectedProducts);
        console.log('✅ Scan button listener added');
    }
    
    const saveBtn = document.getElementById('save-mappings-btn');
    if (saveBtn) {
        saveBtn.addEventListener('click', saveAllMappings);
        console.log('✅ Save button listener added');
    }
    
    // Add event listeners to filter dropdowns
    const wooFilter = document.getElementById('woo-category-filter');
    if (wooFilter) {
        wooFilter.addEventListener('change', filterSteamMappingTable);
        console.log('✅ Woo category filter listener added');
    }
    
    const statusFilter = document.getElementById('steam-status-filter');
    if (statusFilter) {
        statusFilter.addEventListener('change', filterSteamMappingTable);
        console.log('✅ Status filter listener added');
    }
    
    console.log('✅ Steam Mapping JavaScript loaded successfully!');
});
</script>

<style>
/* Clean styling for Steam mapping interface */
.card {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    margin: 20px 0;
}

.wp-list-table {
    background: #fff;
    border: 1px solid #c3c4c7;
}

.wp-list-table th,
.wp-list-table td {
    padding: 8px 12px;
}

.product-selector {
    margin: 0;
}

#scan-progress {
    color: #2271b1;
    font-weight: bold;
}

.button:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* Status indicators */
.status-mapped { color: #00a32a; }
.status-pending { color: #dba617; }
.status-error { color: #d63638; }
</style>
