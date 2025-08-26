<?php
/**
 * CWST FREE GIFTS FEATURE - FOCUSED AUDIT
 * 
 * Quick audit of the gift selection feature:
 * 1. Find existing related methods
 * 2. Verify all called methods exist  
 * 3. Check for naming patterns
 * 4. Validate class structure
 * 5. Test for undefined calls
 */

echo "🔍 CWST FREE GIFTS FEATURE - FOCUSED AUDIT\n";
echo "========================================\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n\n";

// File paths
$js_file = __DIR__ . '/assets/js/cwst-free-gifts-frontend.js';
$php_file = __DIR__ . '/includes/class-cwst-free-gifts.php';

echo "📁 FILE DISCOVERY:\n";
echo "=================\n";

if (file_exists($js_file)) {
    $js_size = filesize($js_file);
    echo "✅ JavaScript file: " . number_format($js_size) . " bytes\n";
} else {
    echo "❌ JavaScript file: MISSING\n";
}

if (file_exists($php_file)) {
    $php_size = filesize($php_file);
    echo "✅ PHP class file: " . number_format($php_size) . " bytes\n";
} else {
    echo "❌ PHP class file: MISSING\n";
}

echo "\n";

// JavaScript Analysis
if (file_exists($js_file)) {
    echo "📜 JAVASCRIPT FUNCTIONS:\n";
    echo "=======================\n";
    
    $js_content = file_get_contents($js_file);
    
    // Extract all function definitions
    preg_match_all('/(?:function\s+(\w+)|window\.(\w+)\s*=\s*function|(\w+):\s*function)/i', $js_content, $matches);
    $functions = array_filter(array_merge($matches[1], $matches[2], $matches[3]));
    $functions = array_unique($functions);
    
    echo "Found " . count($functions) . " JavaScript functions:\n";
    foreach ($functions as $func) {
        echo "  • $func\n";
    }
    
    // Global functions
    preg_match_all('/window\.(\w+)\s*=/', $js_content, $global_matches);
    $global_functions = $global_matches[1];
    
    echo "\nGlobal window functions (" . count($global_functions) . "):\n";
    foreach ($global_functions as $func) {
        echo "  • window.$func\n";
    }
    
    // AJAX calls
    preg_match_all('/action:\s*[\'"](\w+)[\'"]/', $js_content, $ajax_matches);
    $ajax_calls = array_unique($ajax_matches[1]);
    
    echo "\nAJAX actions called (" . count($ajax_calls) . "):\n";
    foreach ($ajax_calls as $action) {
        echo "  • $action\n";
    }
    
    echo "\n";
}

// PHP Analysis
if (file_exists($php_file)) {
    echo "🔧 PHP CLASS METHODS:\n";
    echo "====================\n";
    
    $php_content = file_get_contents($php_file);
    
    // Extract all method definitions
    preg_match_all('/(public|private|protected)\s+function\s+(\w+)\s*\(/i', $php_content, $matches);
    
    $methods = [];
    for ($i = 0; $i < count($matches[2]); $i++) {
        $visibility = $matches[1][$i];
        $method = $matches[2][$i];
        $methods[$method] = $visibility;
    }
    
    echo "Found " . count($methods) . " PHP methods:\n";
    
    $categories = [
        'AJAX' => [],
        'Core' => [],
        'Render' => [],
        'Utility' => []
    ];
    
    foreach ($methods as $method => $visibility) {
        if (strpos($method, 'ajax_') === 0) {
            $categories['AJAX'][] = "$method ($visibility)";
        } elseif (strpos($method, 'render_') === 0 || strpos($method, 'display_') === 0) {
            $categories['Render'][] = "$method ($visibility)";
        } elseif (strpos($method, 'get_') === 0 || strpos($method, 'set_') === 0) {
            $categories['Utility'][] = "$method ($visibility)";
        } else {
            $categories['Core'][] = "$method ($visibility)";
        }
    }
    
    foreach ($categories as $category => $method_list) {
        if (!empty($method_list)) {
            echo "\n$category Methods (" . count($method_list) . "):\n";
            foreach ($method_list as $method) {
                echo "  • $method\n";
            }
        }
    }
    
    // AJAX action registrations
    preg_match_all('/add_action\s*\(\s*[\'"]wp_ajax_(\w+)[\'"].*?[\'"](\w+)[\'"]/', $php_content, $ajax_reg_matches);
    
    $ajax_registrations = [];
    for ($i = 0; $i < count($ajax_reg_matches[1]); $i++) {
        $action = $ajax_reg_matches[1][$i];
        $handler = $ajax_reg_matches[2][$i];
        $ajax_registrations[$action] = $handler;
    }
    
    echo "\nAJAX registrations (" . count($ajax_registrations) . "):\n";
    foreach ($ajax_registrations as $action => $handler) {
        $exists = array_key_exists($handler, $methods);
        $status = $exists ? "✅" : "❌";
        echo "  $status $action -> $handler\n";
    }
    
    echo "\n";
}

// Cross-reference check
echo "🔗 CROSS-REFERENCE ANALYSIS:\n";
echo "============================\n";

if (file_exists($js_file) && file_exists($php_file)) {
    // Check if JS AJAX calls match PHP registrations
    echo "AJAX endpoint validation:\n";
    foreach ($ajax_calls as $js_action) {
        if (array_key_exists($js_action, $ajax_registrations)) {
            $handler = $ajax_registrations[$js_action];
            $handler_exists = array_key_exists($handler, $methods);
            if ($handler_exists) {
                echo "  ✅ $js_action -> $handler (OK)\n";
            } else {
                echo "  ❌ $js_action -> $handler (HANDLER MISSING)\n";
            }
        } else {
            echo "  ❌ $js_action (NO ENDPOINT)\n";
        }
    }
    
    // Check for missing method calls
    preg_match_all('/\$this->(\w+)\s*\(/i', $php_content, $method_call_matches);
    $method_calls = array_unique($method_call_matches[1]);
    
    echo "\nInternal method call validation:\n";
    $issues = 0;
    foreach ($method_calls as $call) {
        if (!array_key_exists($call, $methods)) {
            echo "  ❌ \$this->$call() - METHOD NOT FOUND\n";
            $issues++;
        }
    }
    
    if ($issues === 0) {
        echo "  ✅ All internal method calls are valid\n";
    }
    
} else {
    echo "❌ Cannot perform cross-reference - missing files\n";
}

echo "\n";

// Summary
echo "📊 AUDIT SUMMARY:\n";
echo "================\n";

$js_func_count = isset($functions) ? count($functions) : 0;
$php_method_count = isset($methods) ? count($methods) : 0;
$ajax_count = isset($ajax_registrations) ? count($ajax_registrations) : 0;

echo "• JavaScript functions: $js_func_count\n";
echo "• PHP methods: $php_method_count\n";
echo "• AJAX endpoints: $ajax_count\n";

if (isset($issues) && $issues > 0) {
    echo "• Issues found: $issues\n";
    echo "Status: ⚠️  NEEDS ATTENTION\n";
} else {
    echo "• Issues found: 0\n";
    echo "Status: ✅ HEALTHY\n";
}

echo "\nAudit completed at " . date('Y-m-d H:i:s') . "\n";
?>
