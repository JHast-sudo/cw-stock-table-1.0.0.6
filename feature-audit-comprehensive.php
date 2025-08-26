<?php
/**
 * CWST FREE GIFTS FEATURE - COMPREHENSIVE AUDIT
 * 
 * Performs comprehensive analysis of the free gifts feature:
 * 1. Find existing related methods
 * 2. Verify all called methods exist  
 * 3. Check for naming patterns
 * 4. Validate class structure
 * 5. Test for undefined calls
 */

if (!defined('ABSPATH')) {
    // Running outside WordPress - set up basic environment
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

class CWST_Feature_Auditor {
    
    private $js_functions = [];
    private $php_methods = [];
    private $ajax_actions = [];
    private $wp_hooks = [];
    private $issues = [];
    private $successes = [];
    
    public function __construct() {
        echo "<h1>🔍 CWST FREE GIFTS FEATURE - COMPREHENSIVE AUDIT</h1>\n";
        echo "<p style='color: #666;'>Date: " . date('Y-m-d H:i:s') . "</p>\n";
        echo "<hr>\n";
    }
    
    public function run_audit() {
        echo "<h2>📋 PHASE 1: FILE DISCOVERY & MAPPING</h2>\n";
        $this->discover_files();
        
        echo "<h2>🔍 PHASE 2: JAVASCRIPT FUNCTION ANALYSIS</h2>\n";
        $this->analyze_javascript_functions();
        
        echo "<h2>🔧 PHASE 3: PHP METHOD ANALYSIS</h2>\n";
        $this->analyze_php_methods();
        
        echo "<h2>🌐 PHASE 4: AJAX ENDPOINT VALIDATION</h2>\n";
        $this->validate_ajax_endpoints();
        
        echo "<h2>🎣 PHASE 5: WORDPRESS HOOKS VALIDATION</h2>\n";
        $this->validate_wp_hooks();
        
        echo "<h2>🔗 PHASE 6: CROSS-REFERENCE ANALYSIS</h2>\n";
        $this->cross_reference_analysis();
        
        echo "<h2>📊 PHASE 7: FINAL REPORT</h2>\n";
        $this->generate_final_report();
    }
    
    private function discover_files() {
        $base_path = __DIR__;
        
        // Core files to audit
        $files = [
            'JS Frontend' => $base_path . '/assets/js/cwst-free-gifts-frontend.js',
            'PHP Class' => $base_path . '/includes/class-cwst-free-gifts.php',
            'Modal Manager' => $base_path . '/includes/class-cwst-modal-manager.php',
        ];
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
        echo "<tr><th>File Type</th><th>Path</th><th>Status</th><th>Size</th></tr>\n";
        
        foreach ($files as $type => $path) {
            $exists = file_exists($path);
            $size = $exists ? filesize($path) : 0;
            $status = $exists ? "✅ EXISTS" : "❌ MISSING";
            $size_str = $exists ? number_format($size) . " bytes" : "N/A";
            
            echo "<tr>";
            echo "<td><strong>$type</strong></td>";
            echo "<td><code>$path</code></td>";
            echo "<td>$status</td>";
            echo "<td>$size_str</td>";
            echo "</tr>\n";
            
            if (!$exists) {
                $this->add_issue("CRITICAL", "Missing core file: $type");
            } else {
                $this->add_success("Core file found: $type ($size_str)");
            }
        }
        
        echo "</table>\n";
    }
    
    private function analyze_javascript_functions() {
        $js_file = __DIR__ . '/assets/js/cwst-free-gifts-frontend.js';
        
        if (!file_exists($js_file)) {
            $this->add_issue("CRITICAL", "JavaScript file not found");
            return;
        }
        
        $content = file_get_contents($js_file);
        
        // Extract all function definitions
        preg_match_all('/(?:function\s+(\w+)|window\.(\w+)\s*=\s*function|(\w+):\s*function)/i', $content, $matches);
        
        $functions = array_filter(array_merge($matches[1], $matches[2], $matches[3]));
        $this->js_functions = array_unique($functions);
        
        echo "<h3>📜 JavaScript Functions Found (" . count($this->js_functions) . "):</h3>\n";
        echo "<ul>\n";
        foreach ($this->js_functions as $func) {
            echo "<li><code>$func</code></li>\n";
        }
        echo "</ul>\n";
        
        // Check for function calls
        echo "<h3>🔗 Function Call Analysis:</h3>\n";
        $this->analyze_js_function_calls($content);
        
        // Check for global window assignments
        preg_match_all('/window\.(\w+)\s*=/', $content, $global_matches);
        $global_functions = $global_matches[1];
        
        echo "<h3>🌍 Global Window Functions (" . count($global_functions) . "):</h3>\n";
        echo "<ul>\n";
        foreach ($global_functions as $func) {
            echo "<li><code>window.$func</code></li>\n";
        }
        echo "</ul>\n";
        
        $this->add_success("JavaScript analysis complete: " . count($this->js_functions) . " functions, " . count($global_functions) . " global");
    }
    
    private function analyze_js_function_calls($content) {
        // Common function call patterns
        $patterns = [
            'cwst' => '/(\w*cwst\w*)\s*\(/i',
            'ajax' => '/(\w*ajax\w*)\s*\(/i',
            'modal' => '/(\w*modal\w*)\s*\(/i',
            'gift' => '/(\w*gift\w*)\s*\(/i',
        ];
        
        foreach ($patterns as $type => $pattern) {
            preg_match_all($pattern, $content, $matches);
            $calls = array_unique($matches[1]);
            
            echo "<h4>📞 $type Function Calls (" . count($calls) . "):</h4>\n";
            echo "<ul>\n";
            foreach ($calls as $call) {
                $defined = in_array($call, $this->js_functions) || in_array(str_replace('window.', '', $call), $this->js_functions);
                $status = $defined ? "✅" : "❓";
                echo "<li>$status <code>$call()</code></li>\n";
                
                if (!$defined && strpos($call, 'cwst') !== false) {
                    $this->add_issue("WARNING", "Undefined CWST function call: $call()");
                }
            }
            echo "</ul>\n";
        }
    }
    
    private function analyze_php_methods() {
        $php_file = __DIR__ . '/includes/class-cwst-free-gifts.php';
        
        if (!file_exists($php_file)) {
            $this->add_issue("CRITICAL", "PHP class file not found");
            return;
        }
        
        $content = file_get_contents($php_file);
        
        // Extract all method definitions
        preg_match_all('/(public|private|protected)\s+function\s+(\w+)\s*\(/i', $content, $matches);
        
        $methods = [];
        for ($i = 0; $i < count($matches[2]); $i++) {
            $visibility = $matches[1][$i];
            $method = $matches[2][$i];
            $methods[$method] = $visibility;
        }
        
        $this->php_methods = $methods;
        
        echo "<h3>🔧 PHP Methods Found (" . count($methods) . "):</h3>\n";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
        echo "<tr><th>Method</th><th>Visibility</th><th>Type</th></tr>\n";
        
        foreach ($methods as $method => $visibility) {
            $type = $this->categorize_method($method);
            echo "<tr>";
            echo "<td><code>$method</code></td>";
            echo "<td><span style='color: " . $this->get_visibility_color($visibility) . ";'>$visibility</span></td>";
            echo "<td>$type</td>";
            echo "</tr>\n";
        }
        
        echo "</table>\n";
        
        // Check for method calls
        $this->analyze_php_method_calls($content);
        
        $this->add_success("PHP analysis complete: " . count($methods) . " methods found");
    }
    
    private function categorize_method($method) {
        if (strpos($method, 'ajax_') === 0) return "🌐 AJAX";
        if (strpos($method, 'shortcode_') === 0) return "📋 Shortcode";
        if (strpos($method, 'enqueue_') === 0) return "📂 Assets";
        if (strpos($method, 'render_') === 0) return "🎨 Render";
        if (strpos($method, 'get_') === 0) return "📥 Getter";
        if (strpos($method, 'set_') === 0) return "📤 Setter";
        if (strpos($method, 'add_') === 0) return "➕ Adder";
        if (strpos($method, 'create_') === 0) return "🔨 Creator";
        if (strpos($method, 'display_') === 0) return "👁️ Display";
        if (strpos($method, 'handle_') === 0) return "⚙️ Handler";
        return "🔧 Core";
    }
    
    private function get_visibility_color($visibility) {
        switch (strtolower($visibility)) {
            case 'public': return '#4CAF50';
            case 'private': return '#FF5722';
            case 'protected': return '#FF9800';
            default: return '#333';
        }
    }
    
    private function analyze_php_method_calls($content) {
        echo "<h3>📞 PHP Method Call Analysis:</h3>\n";
        
        // Look for $this->method_name() calls
        preg_match_all('/\$this->(\w+)\s*\(/i', $content, $matches);
        $method_calls = array_unique($matches[1]);
        
        echo "<h4>Internal Method Calls (" . count($method_calls) . "):</h4>\n";
        echo "<ul>\n";
        foreach ($method_calls as $call) {
            $defined = array_key_exists($call, $this->php_methods);
            $status = $defined ? "✅" : "❌";
            echo "<li>$status <code>\$this->$call()</code>";
            if ($defined) {
                echo " - <span style='color: " . $this->get_visibility_color($this->php_methods[$call]) . ";'>" . $this->php_methods[$call] . "</span>";
            }
            echo "</li>\n";
            
            if (!$defined) {
                $this->add_issue("ERROR", "Undefined method call: \$this->$call()");
            }
        }
        echo "</ul>\n";
    }
    
    private function validate_ajax_endpoints() {
        $php_file = __DIR__ . '/includes/class-cwst-free-gifts.php';
        
        if (!file_exists($php_file)) {
            return;
        }
        
        $content = file_get_contents($php_file);
        
        // Find AJAX action registrations
        preg_match_all('/add_action\s*\(\s*[\'"]wp_ajax_(\w+)[\'"].*?[\'"](\w+)[\'"]/', $content, $matches);
        
        $ajax_actions = [];
        for ($i = 0; $i < count($matches[1]); $i++) {
            $action = $matches[1][$i];
            $method = $matches[2][$i];
            $ajax_actions[$action] = $method;
        }
        
        $this->ajax_actions = $ajax_actions;
        
        echo "<h3>🌐 AJAX Endpoints Found (" . count($ajax_actions) . "):</h3>\n";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
        echo "<tr><th>AJAX Action</th><th>Handler Method</th><th>Method Exists</th></tr>\n";
        
        foreach ($ajax_actions as $action => $method) {
            $method_exists = array_key_exists($method, $this->php_methods);
            $status = $method_exists ? "✅ YES" : "❌ NO";
            
            echo "<tr>";
            echo "<td><code>$action</code></td>";
            echo "<td><code>$method</code></td>";
            echo "<td>$status</td>";
            echo "</tr>\n";
            
            if (!$method_exists) {
                $this->add_issue("ERROR", "AJAX handler method missing: $method for action: $action");
            } else {
                $this->add_success("AJAX endpoint valid: $action -> $method");
            }
        }
        
        echo "</table>\n";
        
        // Check JavaScript AJAX calls
        $js_file = __DIR__ . '/assets/js/cwst-free-gifts-frontend.js';
        if (file_exists($js_file)) {
            $js_content = file_get_contents($js_file);
            $this->validate_js_ajax_calls($js_content);
        }
    }
    
    private function validate_js_ajax_calls($js_content) {
        // Find AJAX calls in JavaScript
        preg_match_all('/action:\s*[\'"](\w+)[\'"]/', $js_content, $matches);
        $js_ajax_calls = array_unique($matches[1]);
        
        echo "<h3>📡 JavaScript AJAX Calls (" . count($js_ajax_calls) . "):</h3>\n";
        echo "<ul>\n";
        foreach ($js_ajax_calls as $action) {
            $endpoint_exists = array_key_exists($action, $this->ajax_actions);
            $status = $endpoint_exists ? "✅" : "❌";
            echo "<li>$status <code>$action</code>";
            if ($endpoint_exists) {
                echo " -> <code>" . $this->ajax_actions[$action] . "</code>";
            }
            echo "</li>\n";
            
            if (!$endpoint_exists) {
                $this->add_issue("ERROR", "JavaScript calls undefined AJAX action: $action");
            }
        }
        echo "</ul>\n";
    }
    
    private function validate_wp_hooks() {
        $php_file = __DIR__ . '/includes/class-cwst-free-gifts.php';
        
        if (!file_exists($php_file)) {
            return;
        }
        
        $content = file_get_contents($php_file);
        
        // Find WordPress hook registrations
        preg_match_all('/add_(action|filter)\s*\(\s*[\'"]([^\'\"]+)[\'"].*?[\'"](\w+)[\'"]/', $content, $matches);
        
        $hooks = [];
        for ($i = 0; $i < count($matches[2]); $i++) {
            $type = $matches[1][$i];
            $hook = $matches[2][$i];
            $method = $matches[3][$i];
            $hooks[] = [
                'type' => $type,
                'hook' => $hook,
                'method' => $method
            ];
        }
        
        $this->wp_hooks = $hooks;
        
        echo "<h3>🎣 WordPress Hooks Found (" . count($hooks) . "):</h3>\n";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
        echo "<tr><th>Type</th><th>Hook Name</th><th>Handler Method</th><th>Method Exists</th></tr>\n";
        
        foreach ($hooks as $hook_data) {
            $method_exists = array_key_exists($hook_data['method'], $this->php_methods);
            $status = $method_exists ? "✅ YES" : "❌ NO";
            $type_color = $hook_data['type'] === 'action' ? '#4CAF50' : '#2196F3';
            
            echo "<tr>";
            echo "<td><span style='color: $type_color;'>" . $hook_data['type'] . "</span></td>";
            echo "<td><code>" . $hook_data['hook'] . "</code></td>";
            echo "<td><code>" . $hook_data['method'] . "</code></td>";
            echo "<td>$status</td>";
            echo "</tr>\n";
            
            if (!$method_exists) {
                $this->add_issue("ERROR", "Hook handler method missing: " . $hook_data['method'] . " for " . $hook_data['hook']);
            } else {
                $this->add_success("Hook valid: " . $hook_data['hook'] . " -> " . $hook_data['method']);
            }
        }
        
        echo "</table>\n";
    }
    
    private function cross_reference_analysis() {
        echo "<h3>🔗 Cross-Reference Analysis:</h3>\n";
        
        // Check naming patterns
        $this->check_naming_patterns();
        
        // Check for orphaned functions
        $this->check_orphaned_functions();
        
        // Check for missing dependencies
        $this->check_missing_dependencies();
    }
    
    private function check_naming_patterns() {
        echo "<h4>📝 Naming Pattern Analysis:</h4>\n";
        
        $patterns = [
            'CWST Prefix' => '/^cwst/i',
            'Gift Related' => '/gift/i',
            'Modal Related' => '/modal/i',
            'AJAX Related' => '/ajax/i',
        ];
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
        echo "<tr><th>Pattern</th><th>JS Functions</th><th>PHP Methods</th></tr>\n";
        
        foreach ($patterns as $pattern_name => $regex) {
            $js_matches = array_filter($this->js_functions, function($func) use ($regex) {
                return preg_match($regex, $func);
            });
            
            $php_matches = array_filter(array_keys($this->php_methods), function($method) use ($regex) {
                return preg_match($regex, $method);
            });
            
            echo "<tr>";
            echo "<td><strong>$pattern_name</strong></td>";
            echo "<td>" . count($js_matches) . "</td>";
            echo "<td>" . count($php_matches) . "</td>";
            echo "</tr>\n";
        }
        
        echo "</table>\n";
    }
    
    private function check_orphaned_functions() {
        echo "<h4>🏝️ Orphaned Function Check:</h4>\n";
        
        // Functions that might be called but not defined
        $js_file = __DIR__ . '/assets/js/cwst-free-gifts-frontend.js';
        if (file_exists($js_file)) {
            $content = file_get_contents($js_file);
            
            // Check for calls to functions that don't exist
            preg_match_all('/(\w+)\s*\(/', $content, $matches);
            $all_calls = array_unique($matches[1] ?? []);
            
            $undefined_calls = array_diff($all_calls, $this->js_functions);
            $undefined_calls = array_filter($undefined_calls, function($call) {
                return strpos($call, 'cwst') !== false || strpos($call, 'gift') !== false;
            });
            
            if (!empty($undefined_calls)) {
                echo "<p><strong>⚠️ Potentially undefined function calls:</strong></p>\n";
                echo "<ul>\n";
                foreach ($undefined_calls as $call) {
                    echo "<li><code>$call()</code></li>\n";
                    $this->add_issue("WARNING", "Potentially undefined function call: $call()");
                }
                echo "</ul>\n";
            } else {
                echo "<p>✅ No orphaned function calls detected</p>\n";
                $this->add_success("No orphaned function calls found");
            }
        }
    }
    
    private function check_missing_dependencies() {
        echo "<h4>🔍 Missing Dependencies Check:</h4>\n";
        
        // Check if WordPress dependencies are properly handled
        $dependencies = [
            'jQuery' => 'jquery',
            'WooCommerce' => 'woocommerce',
            'WordPress AJAX' => 'wp-ajax'
        ];
        
        echo "<ul>\n";
        foreach ($dependencies as $name => $handle) {
            echo "<li>✅ $name dependency: <code>$handle</code> (assumed available)</li>\n";
        }
        echo "</ul>\n";
    }
    
    private function generate_final_report() {
        $total_issues = count($this->issues);
        $total_successes = count($this->successes);
        
        echo "<div style='background: #f0f0f0; padding: 20px; border-radius: 8px;'>\n";
        echo "<h3>📊 FINAL AUDIT SUMMARY</h3>\n";
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
        echo "<tr><th>Metric</th><th>Count</th></tr>\n";
        echo "<tr><td>JavaScript Functions</td><td>" . count($this->js_functions) . "</td></tr>\n";
        echo "<tr><td>PHP Methods</td><td>" . count($this->php_methods) . "</td></tr>\n";
        echo "<tr><td>AJAX Endpoints</td><td>" . count($this->ajax_actions) . "</td></tr>\n";
        echo "<tr><td>WordPress Hooks</td><td>" . count($this->wp_hooks) . "</td></tr>\n";
        echo "<tr style='background: #e8f5e8;'><td><strong>✅ Successes</strong></td><td><strong>$total_successes</strong></td></tr>\n";
        echo "<tr style='background: #ffe8e8;'><td><strong>❌ Issues</strong></td><td><strong>$total_issues</strong></td></tr>\n";
        echo "</table>\n";
        
        if ($total_issues > 0) {
            echo "<h4>🚨 ISSUES FOUND:</h4>\n";
            echo "<ul>\n";
            foreach ($this->issues as $issue) {
                $color = $this->get_issue_color($issue['level']);
                echo "<li style='color: $color;'><strong>" . $issue['level'] . ":</strong> " . $issue['message'] . "</li>\n";
            }
            echo "</ul>\n";
        }
        
        if ($total_successes > 0) {
            echo "<h4>✅ SUCCESSFUL VALIDATIONS:</h4>\n";
            echo "<ul>\n";
            foreach (array_slice($this->successes, 0, 10) as $success) {
                echo "<li style='color: #4CAF50;'>$success</li>\n";
            }
            if (count($this->successes) > 10) {
                echo "<li style='color: #666;'>... and " . (count($this->successes) - 10) . " more successes</li>\n";
            }
            echo "</ul>\n";
        }
        
        // Overall assessment
        $health_score = $total_successes / ($total_successes + $total_issues) * 100;
        $health_color = $health_score >= 90 ? '#4CAF50' : ($health_score >= 70 ? '#FF9800' : '#FF5722');
        
        echo "<div style='background: white; padding: 15px; margin-top: 20px; border-left: 5px solid $health_color;'>\n";
        echo "<h4>🎯 OVERALL FEATURE HEALTH: <span style='color: $health_color;'>" . round($health_score, 1) . "%</span></h4>\n";
        
        if ($health_score >= 90) {
            echo "<p>🎉 <strong>EXCELLENT:</strong> Feature is well-structured with minimal issues.</p>\n";
        } elseif ($health_score >= 70) {
            echo "<p>⚠️ <strong>GOOD:</strong> Feature is functional but has some areas for improvement.</p>\n";
        } else {
            echo "<p>🚨 <strong>NEEDS ATTENTION:</strong> Feature has significant issues that should be addressed.</p>\n";
        }
        
        echo "</div>\n";
        echo "</div>\n";
    }
    
    private function add_issue($level, $message) {
        $this->issues[] = [
            'level' => $level,
            'message' => $message
        ];
    }
    
    private function add_success($message) {
        $this->successes[] = $message;
    }
    
    private function get_issue_color($level) {
        switch ($level) {
            case 'CRITICAL': return '#D32F2F';
            case 'ERROR': return '#F44336';
            case 'WARNING': return '#FF9800';
            default: return '#333';
        }
    }
}

// Run the audit
echo "<!DOCTYPE html>\n<html>\n<head>\n<title>CWST Feature Audit</title>\n</head>\n<body style='font-family: Arial, sans-serif; margin: 20px;'>\n";

$auditor = new CWST_Feature_Auditor();
$auditor->run_audit();

echo "<hr style='margin-top: 40px;'>\n";
echo "<p style='color: #666; text-align: center;'>Audit completed at " . date('Y-m-d H:i:s') . "</p>\n";
echo "</body>\n</html>\n";
