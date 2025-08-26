<?php
/**
 * CWST DIRECT DIAGNOSIS TEST
 * 
 * Test modal opening and cart integration step by step
 */

echo "🔍 CWST DIRECT DIAGNOSIS TEST\n";
echo "=============================\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n\n";

// Test 1: Check if simple JavaScript file exists
echo "🔘 TEST 1: SIMPLE JAVASCRIPT FILE\n";
echo "----------------------------------\n";

$simple_js_path = __DIR__ . '/assets/js/cwst-free-gifts-frontend-simple.js';
if (file_exists($simple_js_path)) {
    echo "✅ Simple JS file exists\n";
    echo "   File size: " . number_format(filesize($simple_js_path)) . " bytes\n";
    
    $js_content = file_get_contents($simple_js_path);
    
    // Check for key functions
    $functions_to_check = [
        'cwstShowGiftModal' => 'Modal opening function',
        'cwstOpenGiftModal' => 'Alternative modal function', 
        'cwstSelectGift' => 'Gift selection function',
        'adding_to_cart' => 'Cart event handler'
    ];
    
    foreach ($functions_to_check as $func => $desc) {
        if (strpos($js_content, $func) !== false) {
            echo "   ✅ $desc found\n";
        } else {
            echo "   ❌ $desc MISSING\n";
        }
    }
} else {
    echo "❌ Simple JS file NOT FOUND\n";
}

echo "\n";

// Test 2: Check PHP class enqueue settings
echo "🔘 TEST 2: PHP ENQUEUE SETTINGS\n";
echo "-------------------------------\n";

$php_class_path = __DIR__ . '/includes/class-cwst-free-gifts.php';
if (file_exists($php_class_path)) {
    echo "✅ PHP class file exists\n";
    
    $php_content = file_get_contents($php_class_path);
    
    // Check enqueue settings
    if (strpos($php_content, 'cwst-free-gifts-frontend-simple.js') !== false) {
        echo "   ✅ Enqueue points to simple JS file\n";
    } else {
        echo "   ❌ Enqueue still points to old JS file\n";
    }
    
    if (strpos($php_content, 'cwst_ajax') !== false) {
        echo "   ✅ cwst_ajax localization found\n";
    } else {
        echo "   ❌ cwst_ajax localization missing\n";
    }
    
    // Check cart hook
    if (strpos($php_content, "add_action( 'woocommerce_add_to_cart', array( \$this, 'auto_add_gift_to_cart' )") !== false) {
        echo "   ✅ WooCommerce cart hook registered\n";
    } else {
        echo "   ❌ WooCommerce cart hook missing\n";
    }
    
} else {
    echo "❌ PHP class file NOT FOUND\n";
}

echo "\n";

// Test 3: Check modal HTML structure
echo "🔘 TEST 3: MODAL HTML STRUCTURE\n";
echo "-------------------------------\n";

if (file_exists($php_class_path)) {
    $php_content = file_get_contents($php_class_path);
    
    // Check for modal elements
    $modal_elements = [
        'cwst-gift-modal' => 'Modal container ID',
        'cwstShowGiftModal' => 'Modal trigger function',
        'cwst-choose-different-btn' => 'Modal trigger button',
        'cwst-btn-hidden' => 'Hidden button class'
    ];
    
    foreach ($modal_elements as $element => $desc) {
        if (strpos($php_content, $element) !== false) {
            echo "   ✅ $desc found\n";
        } else {
            echo "   ❌ $desc MISSING\n";
        }
    }
} else {
    echo "   ❌ Cannot check modal structure - PHP file missing\n";
}

echo "\n";

// Test 4: Check cart integration methods
echo "🔘 TEST 4: CART INTEGRATION METHODS\n";
echo "-----------------------------------\n";

if (file_exists($php_class_path)) {
    $php_content = file_get_contents($php_class_path);
    
    // Check auto_add_gift_to_cart method
    if (strpos($php_content, 'function auto_add_gift_to_cart') !== false) {
        echo "   ✅ auto_add_gift_to_cart method exists\n";
        
        // Check for data sources
        $data_sources = [
            '$_POST[\'cwst_selected_gifts\']' => 'POST data',
            '$_REQUEST[\'cwst_selected_gifts\']' => 'REQUEST data',
            'WC()->session->get( \'cwst_pending_gifts\' )' => 'Session data',
            'get_option( \'cwst_temp_pending_gifts\'' => 'Option backup data'
        ];
        
        foreach ($data_sources as $source => $desc) {
            if (strpos($php_content, $source) !== false) {
                echo "   ✅ $desc source available\n";
            } else {
                echo "   ❌ $desc source missing\n";
            }
        }
        
    } else {
        echo "   ❌ auto_add_gift_to_cart method NOT FOUND\n";
    }
    
    // Check AJAX handler
    if (strpos($php_content, 'function ajax_store_pending_gifts') !== false) {
        echo "   ✅ AJAX store method exists\n";
    } else {
        echo "   ❌ AJAX store method missing\n";
    }
    
} else {
    echo "   ❌ Cannot check cart integration - PHP file missing\n";
}

echo "\n";

// Test 5: Generate diagnostic HTML for testing
echo "🔘 TEST 5: GENERATE TEST HTML\n";
echo "-----------------------------\n";

$test_html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CWST Function Test</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        .test-btn { background: #007cba; color: white; padding: 10px 20px; border: none; cursor: pointer; margin: 5px; }
        .cwst-btn-hidden { opacity: 0.3; pointer-events: none; }
        .modal { display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; border: 2px solid #ccc; padding: 20px; z-index: 9999; }
    </style>
</head>
<body>
    <h1>CWST Function Direct Test</h1>
    
    <div style="margin: 20px; padding: 20px; border: 1px solid #ccc;">
        <h3>Modal Test</h3>
        <button class="test-btn cwst-choose-different-btn cwst-btn-hidden" onclick="cwstShowGiftModal(123, this)">
            Test Modal Opening
        </button>
        
        <button class="test-btn" onclick="testActivation()">
            Manual Button Activation
        </button>
    </div>
    
    <div style="margin: 20px; padding: 20px; border: 1px solid #ccc;">
        <h3>Cart Integration Test</h3>
        <input type="hidden" name="cwst_selected_gifts" value=\'[123, 456]\'>
        <button class="test-btn" onclick="testCartAddition()">
            Test Cart Addition
        </button>
    </div>
    
    <div id="cwst-gift-modal" class="modal">
        <h3>Test Modal</h3>
        <p>This modal should open when the button is clicked.</p>
        <button onclick="document.getElementById(\'cwst-gift-modal\').style.display=\'none\'">Close</button>
    </div>
    
    <div id="test-output" style="margin: 20px; padding: 20px; background: #f0f0f0;">
        <h3>Test Output:</h3>
        <div id="log"></div>
    </div>
    
    <script>
        function log(message) {
            document.getElementById("log").innerHTML += "<p>" + new Date().toLocaleTimeString() + ": " + message + "</p>";
        }
        
        // Mock cwst_ajax
        window.cwst_ajax = { ajax_url: "/test", nonce: "test123" };
        
        function testActivation() {
            $(".cwst-choose-different-btn.cwst-btn-hidden").removeClass("cwst-btn-hidden");
            log("Button activation test completed");
        }
        
        function testCartAddition() {
            const data = {};
            $("body").trigger("adding_to_cart", [null, data]);
            log("Cart addition event triggered with data: " + JSON.stringify(data));
        }
        
        // Load our functions if available
        if (typeof cwstShowGiftModal === "undefined") {
            window.cwstShowGiftModal = function(productId, buttonElement) {
                log("cwstShowGiftModal called with product ID: " + productId);
                document.getElementById("cwst-gift-modal").style.display = "block";
            };
        }
        
        // Test auto-activation
        $(document).ready(function() {
            log("Document ready - testing auto-activation");
            setTimeout(testActivation, 100);
        });
    </script>
</body>
</html>';

$test_file = __DIR__ . '/function-test.html';
file_put_contents($test_file, $test_html);
echo "✅ Created function test HTML: function-test.html\n";
echo "   Open this file in browser to test functions directly\n";

echo "\n";

echo "📊 DIAGNOSIS SUMMARY\n";
echo "====================\n";
echo "1. Check if simple JS file loads in browser\n";
echo "2. Test if modal opens with function-test.html\n";
echo "3. Verify button activation works\n";
echo "4. Test cart integration manually\n";
echo "5. Check browser console for JavaScript errors\n";

echo "\nDiagnosis completed at " . date('Y-m-d H:i:s') . "\n";
?>
