<?php
/**
 * CWST FREE GIFTS FEATURE - DETAILED FUNCTION CALL ANALYSIS
 * 
 * Deep dive into function calls and dependencies
 */

echo "🔍 CWST FREE GIFTS - DETAILED FUNCTION CALL ANALYSIS\n";
echo "===================================================\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n\n";

$js_file = __DIR__ . '/assets/js/cwst-free-gifts-frontend.js';
$php_file = __DIR__ . '/includes/class-cwst-free-gifts.php';

if (!file_exists($js_file) || !file_exists($php_file)) {
    echo "❌ Required files missing\n";
    exit(1);
}

$js_content = file_get_contents($js_file);
$php_content = file_get_contents($php_file);

echo "📞 JAVASCRIPT FUNCTION CALL ANALYSIS:\n";
echo "=====================================\n";

// All CWST-related function calls in JS
preg_match_all('/(\w*cwst\w*)\s*\(/i', $js_content, $cwst_calls);
$cwst_function_calls = array_unique($cwst_calls[1]);

echo "CWST function calls found (" . count($cwst_function_calls) . "):\n";
foreach ($cwst_function_calls as $call) {
    echo "  • $call()\n";
}

// jQuery/$ calls
preg_match_all('/\$\s*\(\s*[\'"]([^\'\"]*)[\'"]/', $js_content, $jquery_selectors);
$unique_selectors = array_unique($jquery_selectors[1]);

echo "\njQuery selectors used (" . count($unique_selectors) . "):\n";
foreach (array_slice($unique_selectors, 0, 10) as $selector) {
    echo "  • '$selector'\n";
}
if (count($unique_selectors) > 10) {
    echo "  ... and " . (count($unique_selectors) - 10) . " more\n";
}

// Check for onclick handlers
preg_match_all('/onclick\s*=\s*[\'"]([^\'\"]*)[\'"]/', $js_content, $onclick_matches);
$onclick_handlers = array_unique($onclick_matches[1]);

echo "\nOnclick handlers (" . count($onclick_handlers) . "):\n";
foreach ($onclick_handlers as $handler) {
    echo "  • $handler\n";
}

echo "\n📡 AJAX CALL DETAILS:\n";
echo "====================\n";

// Find all AJAX calls with their data
preg_match_all('/\$\.ajax\s*\(\s*\{([^}]+)\}/', $js_content, $ajax_blocks);

echo "AJAX call blocks found: " . count($ajax_blocks[1]) . "\n";

for ($i = 0; $i < count($ajax_blocks[1]); $i++) {
    $block = $ajax_blocks[1][$i];
    
    // Extract action
    if (preg_match('/action:\s*[\'"](\w+)[\'"]/', $block, $action_match)) {
        $action = $action_match[1];
        echo "\nAJAX Call #" . ($i + 1) . ":\n";
        echo "  Action: $action\n";
        
        // Extract data parameters
        if (preg_match_all('/(\w+):\s*([^,\n}]+)/', $block, $param_matches)) {
            echo "  Parameters:\n";
            for ($j = 0; $j < count($param_matches[1]); $j++) {
                $param = $param_matches[1][$j];
                $value = trim($param_matches[2][$j]);
                if ($param !== 'action') {
                    echo "    • $param: $value\n";
                }
            }
        }
    }
}

echo "\n🔧 PHP METHOD CALL ANALYSIS:\n";
echo "============================\n";

// Internal method calls
preg_match_all('/\$this->(\w+)\s*\(/i', $php_content, $internal_calls);
$internal_method_calls = array_count_values($internal_calls[1]);

echo "Most called internal methods:\n";
arsort($internal_method_calls);
foreach (array_slice($internal_method_calls, 0, 10, true) as $method => $count) {
    echo "  • \$this->$method() - called $count times\n";
}

// WordPress function calls
$wp_functions = ['get_option', 'add_action', 'add_filter', 'wp_enqueue_script', 'wp_enqueue_style', 'wp_localize_script'];
echo "\nWordPress function usage:\n";
foreach ($wp_functions as $wp_func) {
    $count = substr_count($php_content, $wp_func);
    if ($count > 0) {
        echo "  • $wp_func() - used $count times\n";
    }
}

// Global WordPress variables
$wp_globals = ['$wpdb', '$post', '$product', '$woocommerce'];
echo "\nWordPress global usage:\n";
foreach ($wp_globals as $global) {
    $count = substr_count($php_content, $global);
    if ($count > 0) {
        echo "  • $global - used $count times\n";
    }
}

echo "\n🎯 NAMING PATTERN ANALYSIS:\n";
echo "==========================\n";

// JavaScript naming patterns
echo "JavaScript naming patterns:\n";
$js_patterns = [
    'cwst prefix' => '/\bcwst\w*/i',
    'modal related' => '/\w*modal\w*/i',
    'gift related' => '/\w*gift\w*/i',
    'camelCase' => '/\b[a-z]+[A-Z]\w*/',
];

foreach ($js_patterns as $pattern_name => $regex) {
    preg_match_all($regex, $js_content, $matches);
    $unique_matches = array_unique($matches[0]);
    echo "  • $pattern_name: " . count($unique_matches) . " instances\n";
}

// PHP naming patterns
echo "\nPHP naming patterns:\n";
$php_patterns = [
    'cwst prefix' => '/\bcwst\w*/i',
    'ajax_ prefix' => '/\bajax_\w*/',
    'get_ prefix' => '/\bget_\w*/',
    'render_ prefix' => '/\brender_\w*/',
    'snake_case' => '/\b[a-z]+_[a-z_]+/',
];

foreach ($php_patterns as $pattern_name => $regex) {
    preg_match_all($regex, $php_content, $matches);
    $unique_matches = array_unique($matches[0]);
    echo "  • $pattern_name: " . count($unique_matches) . " instances\n";
}

echo "\n🔍 DEPENDENCY VALIDATION:\n";
echo "========================\n";

// Check for required JavaScript dependencies
$js_dependencies = [
    'jQuery' => '\$\(',
    'AJAX' => '\.ajax\(',
    'JSON' => 'JSON\.',
    'console' => 'console\.',
];

echo "JavaScript dependencies:\n";
foreach ($js_dependencies as $dep => $pattern) {
    $count = preg_match_all("/$pattern/", $js_content);
    $status = $count > 0 ? "✅" : "❌";
    echo "  $status $dep - $count usages\n";
}

// Check for required PHP dependencies
$php_dependencies = [
    'WordPress' => 'function_exists.*wordpress|WP_\w+|wp_\w+',
    'WooCommerce' => 'WC\w+|wc_\w+|woocommerce',
    'Database' => '\$wpdb',
    'Sessions' => 'session_|WC\(\)->session',
];

echo "\nPHP dependencies:\n";
foreach ($php_dependencies as $dep => $pattern) {
    $count = preg_match_all("/$pattern/i", $php_content);
    $status = $count > 0 ? "✅" : "❌";
    echo "  $status $dep - $count usages\n";
}

echo "\n🚨 POTENTIAL ISSUES CHECK:\n";
echo "=========================\n";

$issues_found = 0;

// Check for hardcoded values
if (preg_match_all('/[\'"]http:\/\/[^\'"]*[\'"]/', $js_content . $php_content, $http_matches)) {
    echo "⚠️  Hardcoded HTTP URLs found (" . count($http_matches[0]) . "):\n";
    foreach (array_slice($http_matches[0], 0, 5) as $url) {
        echo "  • $url\n";
    }
    $issues_found++;
}

// Check for console.log in production
if (preg_match_all('/console\.log\s*\(/', $js_content, $console_matches)) {
    echo "⚠️  Console.log statements found (" . count($console_matches[0]) . ") - consider removing for production\n";
    $issues_found++;
}

// Check for missing error handling
if (!preg_match('/try\s*\{.*catch/', $js_content)) {
    echo "⚠️  No try-catch blocks found in JavaScript\n";
    $issues_found++;
}

// Check for SQL injection risks
if (preg_match_all('/\$wpdb->(?:query|get_|prepare).*\$[^)]+\)/', $php_content, $sql_matches)) {
    echo "✅ Database queries found (" . count($sql_matches[0]) . ") - verify they use prepare() for user input\n";
} else {
    echo "✅ No obvious database query patterns found\n";
}

if ($issues_found === 0) {
    echo "✅ No critical issues detected\n";
}

echo "\n📊 SUMMARY METRICS:\n";
echo "==================\n";

$js_lines = substr_count($js_content, "\n") + 1;
$php_lines = substr_count($php_content, "\n") + 1;

echo "• JavaScript: $js_lines lines\n";
echo "• PHP: $php_lines lines\n";
echo "• Total function calls analyzed: " . count($cwst_function_calls) . "\n";
echo "• AJAX endpoints: " . count(array_unique($ajax_blocks[1])) . "\n";
echo "• Potential issues: $issues_found\n";

echo "\nAnalysis completed at " . date('Y-m-d H:i:s') . "\n";
?>
