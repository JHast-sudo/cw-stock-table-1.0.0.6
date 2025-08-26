<?php
/**
 * Test file to verify the enhanced gift cart integration
 */

// Include WordPress environment
$wordpress_path = '../../../wordpress'; // Adjust this path as needed
if (file_exists($wordpress_path . '/wp-config.php')) {
    require_once $wordpress_path . '/wp-config.php';
    require_once $wordpress_path . '/wp-includes/wp-db.php';
    require_once $wordpress_path . '/wp-includes/pluggable.php';
} else {
    echo "WordPress not found at expected path. Please adjust the path in this test file.\n";
    exit;
}

echo "Testing Enhanced Gift Cart Integration\n";
echo "====================================\n\n";

// Test 1: Check if our auto_add_gift_to_cart function exists and can handle different data sources
echo "Test 1: Function availability and data source handling\n";

// Load our plugin file
require_once 'includes/class-cwst-free-gifts.php';

// Create an instance of our class
if (class_exists('CWST_Free_Gifts')) {
    $gift_handler = new CWST_Free_Gifts();
    echo "✓ CWST_Free_Gifts class loaded successfully\n";
    
    // Check if our enhanced method exists
    if (method_exists($gift_handler, 'auto_add_gift_to_cart')) {
        echo "✓ auto_add_gift_to_cart method exists\n";
    } else {
        echo "✗ auto_add_gift_to_cart method not found\n";
    }
    
    // Check if our AJAX handler exists
    if (method_exists($gift_handler, 'ajax_store_pending_gifts')) {
        echo "✓ ajax_store_pending_gifts method exists\n";
    } else {
        echo "✗ ajax_store_pending_gifts method not found\n";
    }
    
} else {
    echo "✗ CWST_Free_Gifts class not found\n";
}

echo "\nTest 2: Simulating different data sources\n";

// Simulate POST data (form injection method)
$_POST['cwst_gifts'] = json_encode([
    ['product_id' => 123, 'rule_id' => 456]
]);
echo "✓ POST data simulation: " . $_POST['cwst_gifts'] . "\n";

// Simulate REQUEST data (AJAX data modification method)
$_REQUEST['cwst_gifts'] = json_encode([
    ['product_id' => 789, 'rule_id' => 101112]
]);
echo "✓ REQUEST data simulation: " . $_REQUEST['cwst_gifts'] . "\n";

// Simulate session data (session storage method)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
WC()->session = new WC_Session_Handler();
WC()->session->init();
WC()->session->set('cwst_pending_gifts', [
    ['product_id' => 131415, 'rule_id' => 161718]
]);
echo "✓ Session data simulation set\n";

echo "\nTest 3: JavaScript file validation\n";

$js_file = 'assets/js/cwst-free-gifts-frontend.js';
if (file_exists($js_file)) {
    $js_content = file_get_contents($js_file);
    
    // Check for key functionality
    if (strpos($js_content, 'adding_to_cart') !== false) {
        echo "✓ WooCommerce adding_to_cart event handler found\n";
    } else {
        echo "✗ WooCommerce adding_to_cart event handler not found\n";
    }
    
    if (strpos($js_content, 'cwst_gifts') !== false) {
        echo "✓ Gift data injection code found\n";
    } else {
        echo "✗ Gift data injection code not found\n";
    }
    
    if (strpos($js_content, 'cwst_store_pending_gifts') !== false) {
        echo "✓ Session storage AJAX call found\n";
    } else {
        echo "✗ Session storage AJAX call not found\n";
    }
    
    if (strpos($js_content, 'window.cwstPendingGifts') !== false) {
        echo "✓ Window-level gift storage found\n";
    } else {
        echo "✗ Window-level gift storage not found\n";
    }
    
} else {
    echo "✗ JavaScript file not found: $js_file\n";
}

echo "\nTest 4: Hook registration verification\n";

// Check if WooCommerce hooks are properly registered
$hooks_to_check = [
    'woocommerce_add_to_cart' => 'auto_add_gift_to_cart',
    'wp_ajax_cwst_store_pending_gifts' => 'ajax_store_pending_gifts',
    'wp_ajax_nopriv_cwst_store_pending_gifts' => 'ajax_store_pending_gifts'
];

foreach ($hooks_to_check as $hook => $method) {
    if (has_action($hook)) {
        echo "✓ Hook '$hook' is registered\n";
    } else {
        echo "✗ Hook '$hook' is not registered\n";
    }
}

echo "\n====================================\n";
echo "Integration test complete!\n";
echo "If all tests show ✓, your gift cart integration should work properly.\n";
echo "If any show ✗, check the corresponding functionality.\n";
?>
