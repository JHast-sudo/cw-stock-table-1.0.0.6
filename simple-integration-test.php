<?php
/**
 * Simple verification test for gift cart integration files
 */

echo "Gift Cart Integration Verification\n";
echo "=================================\n\n";

echo "Test 1: JavaScript file validation\n";

$js_file = 'assets/js/cwst-free-gifts-frontend.js';
if (file_exists($js_file)) {
    $js_content = file_get_contents($js_file);
    echo "✓ JavaScript file found: $js_file\n";
    
    // Check for key functionality
    $checks = [
        'adding_to_cart' => 'WooCommerce adding_to_cart event handler',
        'cwst_gifts' => 'Gift data injection code',
        'cwst_store_pending_gifts' => 'Session storage AJAX call',
        'window.cwstPendingGifts' => 'Window-level gift storage',
        'FormData' => 'Form data manipulation',
        'JSON.stringify' => 'JSON data serialization'
    ];
    
    foreach ($checks as $needle => $description) {
        if (strpos($js_content, $needle) !== false) {
            echo "✓ $description found\n";
        } else {
            echo "✗ $description not found\n";
        }
    }
    
} else {
    echo "✗ JavaScript file not found: $js_file\n";
}

echo "\nTest 2: PHP class file validation\n";

$php_file = 'includes/class-cwst-free-gifts.php';
if (file_exists($php_file)) {
    $php_content = file_get_contents($php_file);
    echo "✓ PHP class file found: $php_file\n";
    
    // Check for key functionality
    $checks = [
        'auto_add_gift_to_cart' => 'Auto add gift to cart method',
        'ajax_store_pending_gifts' => 'AJAX store pending gifts method',
        'cwst_store_pending_gifts' => 'AJAX action registration',
        'cwst_pending_gifts' => 'Session storage key',
        'POST.*cwst_gifts' => 'POST data handling',
        'REQUEST.*cwst_gifts' => 'REQUEST data handling',
        'session.*cwst_pending_gifts' => 'Session data handling'
    ];
    
    foreach ($checks as $pattern => $description) {
        if (preg_match('/' . $pattern . '/i', $php_content)) {
            echo "✓ $description found\n";
        } else {
            echo "✗ $description not found\n";
        }
    }
    
} else {
    echo "✗ PHP class file not found: $php_file\n";
}

echo "\nTest 3: File sizes and modification dates\n";

$files_to_check = [
    $js_file,
    $php_file
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        $size = filesize($file);
        $modified = date('Y-m-d H:i:s', filemtime($file));
        echo "✓ $file - Size: " . number_format($size) . " bytes, Modified: $modified\n";
    }
}

echo "\n=================================\n";
echo "Verification complete!\n";
echo "Key integration points to verify:\n";
echo "1. adding_to_cart event handler in JavaScript\n";
echo "2. Three data transmission methods (form, AJAX, session)\n";
echo "3. Server-side handlers for all data sources\n";
echo "4. WooCommerce hook integration\n";
?>
