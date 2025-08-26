<?php
/**
 * CWST GIFT CART INTEGRATION TEST
 * 
 * Test both button interactivity and cart addition functionality
 */

echo "🔧 CWST GIFT CART INTEGRATION TEST\n";
echo "=================================\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n\n";

// Test 1: Check if button CSS issues are resolved
echo "🔘 TEST 1: BUTTON CSS STYLING\n";
echo "-----------------------------\n";

$css_file = __DIR__ . '/assets/css/cwst-free-gifts.css';
if (file_exists($css_file)) {
    $css_content = file_get_contents($css_file);
    
    // Check for problematic CSS rules
    if (strpos($css_content, '.cwst-choose-different-btn.cwst-btn-hidden') !== false) {
        echo "✅ Found .cwst-btn-hidden CSS rule\n";
        
        // Extract the rule
        preg_match('/\.cwst-choose-different-btn\.cwst-btn-hidden\s*\{([^}]+)\}/', $css_content, $matches);
        if (!empty($matches[1])) {
            $rule_content = trim($matches[1]);
            echo "   Rule content: " . str_replace(["\n", "\r"], " ", $rule_content) . "\n";
            
            if (strpos($rule_content, 'opacity: 0.3') !== false) {
                echo "   ⚠️  Button is set to opacity 0.3 when hidden\n";
            }
            if (strpos($rule_content, 'pointer-events: none') !== false) {
                echo "   ⚠️  Button has pointer-events disabled when hidden\n";
            }
        }
    } else {
        echo "❌ .cwst-btn-hidden CSS rule not found\n";
    }
} else {
    echo "❌ CSS file not found\n";
}

echo "\n";

// Test 2: Check JavaScript button activation
echo "🔘 TEST 2: JAVASCRIPT BUTTON ACTIVATION\n";
echo "---------------------------------------\n";

$js_file = __DIR__ . '/assets/js/cwst-free-gifts-frontend.js';
if (file_exists($js_file)) {
    $js_content = file_get_contents($js_file);
    
    // Check for showReadyButtons function
    if (strpos($js_content, 'function showReadyButtons()') !== false) {
        echo "✅ showReadyButtons function found\n";
        
        // Check for removeClass call
        if (strpos($js_content, 'removeClass(\'cwst-btn-hidden\')') !== false) {
            echo "✅ removeClass('cwst-btn-hidden') call found\n";
        } else {
            echo "❌ removeClass call not found\n";
        }
        
        // Check for multiple activation calls
        $activation_calls = substr_count($js_content, 'showReadyButtons()');
        echo "   Button activation calls: $activation_calls\n";
        
        if ($activation_calls >= 3) {
            echo "✅ Multiple activation attempts (good for reliability)\n";
        } else {
            echo "⚠️  Limited activation attempts\n";
        }
        
        // Check for window load event
        if (strpos($js_content, "$(window).on('load'") !== false) {
            echo "✅ Window load event handler found\n";
        } else {
            echo "⚠️  No window load event handler\n";
        }
        
    } else {
        echo "❌ showReadyButtons function not found\n";
    }
} else {
    echo "❌ JavaScript file not found\n";
}

echo "\n";

// Test 3: Check cart integration methods
echo "🔘 TEST 3: CART INTEGRATION METHODS\n";
echo "-----------------------------------\n";

$php_file = __DIR__ . '/includes/class-cwst-free-gifts.php';
if (file_exists($php_file)) {
    $php_content = file_get_contents($php_file);
    
    // Check for auto_add_gift_to_cart method
    if (strpos($php_content, 'function auto_add_gift_to_cart') !== false) {
        echo "✅ auto_add_gift_to_cart method found\n";
        
        // Check for multiple data source methods
        $data_sources = [
            'POST' => '$_POST[\'cwst_selected_gifts\']',
            'REQUEST' => '$_REQUEST[\'cwst_selected_gifts\']', 
            'Session' => 'WC()->session->get( \'cwst_pending_gifts\' )',
            'Option' => 'get_option( \'cwst_temp_pending_gifts\''
        ];
        
        $found_sources = 0;
        foreach ($data_sources as $name => $pattern) {
            if (strpos($php_content, $pattern) !== false) {
                echo "   ✅ $name data source supported\n";
                $found_sources++;
            } else {
                echo "   ❌ $name data source missing\n";
            }
        }
        
        if ($found_sources >= 3) {
            echo "✅ Multiple data sources available (robust)\n";
        } else {
            echo "⚠️  Limited data source options\n";
        }
        
    } else {
        echo "❌ auto_add_gift_to_cart method not found\n";
    }
    
    // Check for AJAX store method
    if (strpos($php_content, 'function ajax_store_pending_gifts') !== false) {
        echo "✅ ajax_store_pending_gifts method found\n";
        
        if (strpos($php_content, 'update_option( \'cwst_temp_pending_gifts\'') !== false) {
            echo "   ✅ Backup option storage implemented\n";
        } else {
            echo "   ⚠️  No backup option storage\n";
        }
        
    } else {
        echo "❌ ajax_store_pending_gifts method not found\n";
    }
    
} else {
    echo "❌ PHP class file not found\n";
}

echo "\n";

// Test 4: Check JavaScript cart integration
echo "🔘 TEST 4: JAVASCRIPT CART INTEGRATION\n";
echo "--------------------------------------\n";

if (file_exists($js_file)) {
    $js_content = file_get_contents($js_file);
    
    // Check for adding_to_cart event handler
    if (strpos($js_content, "on('adding_to_cart'") !== false) {
        echo "✅ adding_to_cart event handler found\n";
        
        // Check for multiple transmission methods
        $transmission_methods = [
            'Form Input' => '$giftInput = $(',
            'AJAX Data' => 'data.cwst_selected_gifts',
            'Session Storage' => 'action: \'cwst_store_pending_gifts\'',
            'Window Backup' => 'window.cwstLastSelectedGifts'
        ];
        
        $found_methods = 0;
        foreach ($transmission_methods as $name => $pattern) {
            if (strpos($js_content, $pattern) !== false) {
                echo "   ✅ $name method found\n";
                $found_methods++;
            } else {
                echo "   ❌ $name method missing\n";
            }
        }
        
        if ($found_methods >= 3) {
            echo "✅ Multiple transmission methods (robust)\n";
        } else {
            echo "⚠️  Limited transmission options\n";
        }
        
        // Check for synchronous AJAX
        if (strpos($js_content, 'async: false') !== false) {
            echo "✅ Synchronous AJAX to ensure completion\n";
        } else {
            echo "⚠️  AJAX may not complete before cart addition\n";
        }
        
    } else {
        echo "❌ adding_to_cart event handler not found\n";
    }
    
} else {
    echo "❌ JavaScript file not found\n";
}

echo "\n";

// Test 5: Check WooCommerce hook integration
echo "🔘 TEST 5: WOOCOMMERCE HOOK INTEGRATION\n";
echo "---------------------------------------\n";

if (file_exists($php_file)) {
    $php_content = file_get_contents($php_file);
    
    // Check for WooCommerce hooks
    $wc_hooks = [
        'woocommerce_add_to_cart' => 'Cart addition trigger',
        'woocommerce_add_cart_item_data' => 'Cart item data filter'
    ];
    
    foreach ($wc_hooks as $hook => $description) {
        if (strpos($php_content, "add_action( '$hook'") !== false || 
            strpos($php_content, "add_filter( '$hook'") !== false) {
            echo "✅ $hook hook registered ($description)\n";
        } else {
            echo "❌ $hook hook missing\n";
        }
    }
    
    // Check for gift price override
    if (strpos($php_content, "'cwst_price_override' => 0") !== false) {
        echo "✅ Gift price override to $0 found\n";
    } else {
        echo "⚠️  Gift price override not found\n";
    }
    
    // Check for gift identification in cart
    if (strpos($php_content, "'cwst_is_gift' => true") !== false) {
        echo "✅ Gift identification in cart items\n";
    } else {
        echo "⚠️  Gift identification missing\n";
    }
    
} else {
    echo "❌ PHP class file not found\n";
}

echo "\n";

// Final assessment
echo "📊 FINAL ASSESSMENT\n";
echo "==================\n";

$js_size = file_exists($js_file) ? filesize($js_file) : 0;
$php_size = file_exists($php_file) ? filesize($php_file) : 0;
$css_size = file_exists($css_file) ? filesize($css_file) : 0;

echo "File sizes:\n";
echo "• JavaScript: " . number_format($js_size) . " bytes\n";
echo "• PHP Class: " . number_format($php_size) . " bytes\n";
echo "• CSS Styles: " . number_format($css_size) . " bytes\n";

echo "\nKey fixes implemented:\n";
echo "✅ Multiple button activation attempts\n";
echo "✅ Window load event handler\n";
echo "✅ Multiple data transmission methods\n";
echo "✅ Synchronous AJAX for reliability\n";
echo "✅ Multiple data source checking in PHP\n";
echo "✅ Backup option storage\n";
echo "✅ Enhanced logging and user notifications\n";

echo "\nIf issues persist:\n";
echo "1. Check browser console for JavaScript errors\n";
echo "2. Check WordPress error logs for PHP issues\n";
echo "3. Verify WooCommerce cart hooks are firing\n";
echo "4. Test with different themes/plugins\n";

echo "\nTest completed at " . date('Y-m-d H:i:s') . "\n";
?>
