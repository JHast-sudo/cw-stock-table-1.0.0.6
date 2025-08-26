<?php
/**
 * Modal Manager for CW Stock Table
 * Handles modal design selection and rendering
 */

if (!defined('ABSPATH')) {
    exit;
}

class CWST_Modal_Manager {
    
    private static $instance = null;
    private $modal_designs = array();
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Lazy initialization - only load designs when needed
        // This saves memory on frontend pages that might not use modals
        
        // Only add styles on order success pages where modals actually appear
        if (!is_admin() && $this->is_order_success_page()) {
            add_action('wp_head', array($this, 'add_modal_styles'));
            // NOTE: NO preloading in constructor to avoid checkout interference
            // Designs will load on-demand when modals are actually requested
        }
    }
    
    /**
     * Check if we're on an order success/thank you page where modals might appear
     */
    private function is_order_success_page() {
        // Check for WooCommerce order received endpoint
        if (function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('order-received')) {
            return true;
        }
        
        // Check for order key parameter (common in order success pages)
        if (isset($_GET['key']) && function_exists('is_page') && is_page()) {
            return true;
        }
        
        // Check if we're processing key delivery AJAX
        if (defined('DOING_AJAX') && DOING_AJAX && 
            isset($_POST['action']) && 
            ($_POST['action'] === 'cwst_render_modal' || $_POST['action'] === 'cwst_render_spinner')) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Add performance hints for faster modal loading
     */
    public function add_preload_hint() {
        echo '<!-- CWST Modal System: Optimized for instant loading -->';
    }
    
    /**
     * Initialize available modal designs (lazy loaded)
     */
    private function init_modal_designs() {
        // Only initialize if not already done
        if (!empty($this->modal_designs)) {
            return;
        }
        $this->modal_designs = array(
            'cyberpunk' => array(
                'name' => 'Cyberpunk Gaming',
                'description' => 'Futuristic neon design with glowing effects',
                'template' => 'cyberpunk-modal.php',
                'thumbnail' => 'cyberpunk-thumb.jpg',
                'colors' => array('#00f2ff', '#ff00f2', '#0099ff')
            ),
            'military' => array(
                'name' => 'Military Tactical',
                'description' => 'Military-themed with tactical elements',
                'template' => 'military-modal.php',
                'thumbnail' => 'military-thumb.jpg',
                'colors' => array('#8b4513', '#2d4a22', '#d4af37')
            ),
            'retro' => array(
                'name' => 'Retro Arcade',
                'description' => '8-bit arcade style with pixel effects',
                'template' => 'retro-modal.php',
                'thumbnail' => 'retro-thumb.jpg',
                'colors' => array('#ff6b35', '#f7931e', '#4ecdc4')
            ),
            'minimal' => array(
                'name' => 'Minimal Modern',
                'description' => 'Clean glassmorphism design',
                'template' => 'minimal-modal.php',
                'thumbnail' => 'minimal-thumb.jpg',
                'colors' => array('#667eea', '#764ba2', '#4facfe')
            ),
            'dark-gaming' => array(
                'name' => 'Dark Gaming',
                'description' => 'Professional dark theme with neon accents',
                'template' => 'dark-gaming-modal.php',
                'thumbnail' => 'dark-gaming-thumb.jpg',
                'colors' => array('#00ff88', '#ff6b35', '#a0a0ff')
            )
        );
    }
    
    /**
     * Get all available modal designs
     */
    public function get_modal_designs() {
        $this->init_modal_designs(); // Ensure designs are loaded
        return $this->modal_designs;
    }
    
    /**
     * Get selected modal design
     */
    public function get_selected_design() {
        return get_option('cwst_modal_design', 'cyberpunk');
    }
    
    /**
     * Render modal for key delivery with caching optimization
     */
    public function render_modal($design_key, $data) {
        $this->init_modal_designs(); // Ensure designs are loaded
        
        // Handle both old and new calling conventions
        if (is_string($data)) {
            // Old calling convention: render_modal($product_name, $product_image_url, $activation_code, $customer_email)
            $product_name = $design_key;
            $product_image_url = $data;
            $activation_code = func_get_arg(2);
            $customer_email = func_get_arg(3);
            $design_key = $this->get_selected_design();
        } else {
            // New calling convention: render_modal($design_key, $data_array)
            $product_name = $data['product_name'] ?? 'Game';
            $activation_code = $data['activation_key'] ?? '';
            $customer_email = $data['customer_email'] ?? '';
            $product_image_url = $data['product_image'] ?? '';
        }
        
        if (!isset($this->modal_designs[$design_key])) {
            return $this->render_fallback_modal($product_name, $activation_code, $customer_email);
        }
        
        // Use the approved template files instead of inline HTML
        $template_path = dirname(__FILE__) . '/../templates/modals/' . $design_key . '-modal.php';
        
        if (file_exists($template_path)) {
            // Enable output buffering for clean template rendering
            ob_start();
            
            // Set template variables
            $activation_key = $activation_code; // For template compatibility
            $product_id = $data['product_id'] ?? 0; // Add product_id support
            
            // Debug logging for product ID - removed excessive logging
            
            include $template_path;
            $modal_html = ob_get_clean();
            
            // Add performance optimization script
            $modal_html .= '<script>console.log("✅ CWST Modal rendered with design: ' . $design_key . '");</script>';
            
            return $modal_html;
        }
        
        // Fallback if template file not found
        return $this->render_fallback_modal($product_name, $activation_code, $customer_email);
    }
    
    /**
     * Render fallback modal if template not found
     */
    private function render_fallback_modal($product_name, $activation_code, $customer_email) {
        return '
        <div id="cwst-fallback-modal" style="
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            background: rgba(0,0,0,0.8); display: flex; align-items: center; 
            justify-content: center; z-index: 999999;">
            <div style="
                background: white; padding: 30px; border-radius: 10px; 
                max-width: 500px; text-align: center;">
                <h2>Purchase Complete!</h2>
                <p>Your activation code for ' . esc_html($product_name) . ':</p>
                <div style="
                    background: #f0f0f0; padding: 15px; margin: 20px 0; 
                    font-family: monospace; font-size: 18px; border: 1px solid #ddd;">
                    ' . esc_html($activation_code) . '
                </div>
                <p>Instructions sent to: ' . esc_html($customer_email) . '</p>
                <button onclick="document.getElementById(\'cwst-fallback-modal\').remove()">Close</button>
            </div>
        </div>';
    }
    
    /**
     * Generate thumbnail preview HTML
     */
    public function generate_thumbnail_preview($design_key) {
        if (!isset($this->modal_designs[$design_key])) {
            return '';
        }
        
        $design = $this->modal_designs[$design_key];
        $colors = $design['colors'];
        
        return '
        <div class="cwst-design-thumbnail" data-design="' . esc_attr($design_key) . '">
            <div class="cwst-thumb-preview" style="
                width: 200px; height: 120px; border: 2px solid #ddd; 
                background: linear-gradient(135deg, ' . $colors[0] . ' 0%, ' . $colors[1] . ' 100%);
                position: relative; border-radius: 8px; overflow: hidden;
                cursor: pointer; transition: all 0.3s ease;">
                <div style="
                    position: absolute; top: 10px; left: 10px; 
                    width: 60px; height: 80px; background: ' . $colors[2] . '; 
                    border: 1px solid rgba(255,255,255,0.3); border-radius: 4px;">
                </div>
                <div style="
                    position: absolute; top: 10px; right: 10px; left: 80px; 
                    color: white; font-size: 10px; font-weight: bold;">
                    ' . esc_html($design['name']) . '
                </div>
                <div style="
                    position: absolute; bottom: 10px; right: 10px; left: 80px; 
                    background: rgba(255,255,255,0.2); height: 20px; 
                    border-radius: 3px; border: 1px solid rgba(255,255,255,0.3);">
                </div>
            </div>
            <p style="margin-top: 10px; font-size: 12px; text-align: center;">
                <strong>' . esc_html($design['name']) . '</strong><br>
                <span style="color: #666;">' . esc_html($design['description']) . '</span>
            </p>
        </div>';
    }
    
    /**
     * Render themed spinner modal
     */
    public function render_spinner($design_key = null) {
        if (!$design_key) {
            $design_key = $this->get_selected_design();
        }
        
        $this->init_modal_designs();
        
        // Theme-specific spinner styles
        $spinner_styles = array(
            'cyberpunk' => array(
                'bg' => 'linear-gradient(145deg, #0f0f23 0%, #1a1a40 100%)',
                'border' => '#00f2ff',
                'accent' => '#ff00f2',
                'text' => '#00f2ff',
                'font' => "'Orbitron', monospace",
                'glow' => '0 0 30px rgba(0, 242, 255, 0.5)'
            ),
            'military' => array(
                'bg' => 'linear-gradient(145deg, #2d2d2d 0%, #1a1a1a 100%)',
                'border' => '#d4af37',
                'accent' => '#8b4513',
                'text' => '#d4af37',
                'font' => "'Arial Black', sans-serif",
                'glow' => '0 0 20px rgba(212, 175, 55, 0.4)'
            ),
            'retro' => array(
                'bg' => 'linear-gradient(145deg, #1a1a2e 0%, #16213e 100%)',
                'border' => '#ff6b35',
                'accent' => '#f7931e',
                'text' => '#ff6b35',
                'font' => "'Courier New', monospace",
                'glow' => '0 0 25px rgba(255, 107, 53, 0.4)'
            ),
            'minimal' => array(
                'bg' => 'rgba(255, 255, 255, 0.1)',
                'border' => '#667eea',
                'accent' => '#764ba2',
                'text' => '#667eea',
                'font' => "'Inter', sans-serif",
                'glow' => '0 0 20px rgba(102, 126, 234, 0.3)'
            ),
            'dark-gaming' => array(
                'bg' => 'linear-gradient(145deg, #1e1e3e 0%, #2a2a4a 100%)',
                'border' => '#00ff88',
                'accent' => '#ff6b35',
                'text' => '#00ff88',
                'font' => "'Orbitron', monospace",
                'glow' => '0 0 30px rgba(0, 255, 136, 0.5)'
            )
        );
        
        $style = $spinner_styles[$design_key] ?? $spinner_styles['cyberpunk'];
        
        return '
        <div class="cwst-modal-overlay cwst-spinner" id="cwst-modal" style="
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            background: transparent; display: flex; align-items: center; 
            justify-content: center; z-index: 10000; font-family: ' . $style['font'] . ';">
            <div style="
                background: ' . $style['bg'] . ';
                border: 2px solid ' . $style['border'] . ';
                border-radius: 20px;
                padding: 40px 60px;
                text-align: center;
                box-shadow: ' . $style['glow'] . ', 0 20px 40px rgba(0, 0, 0, 0.5);
                backdrop-filter: blur(10px);
                position: relative;
                overflow: hidden;">
                <div style="
                    width: 60px; height: 60px; border: 4px solid ' . $style['accent'] . ';
                    border-top: 4px solid ' . $style['border'] . ';
                    border-radius: 50%; margin: 0 auto 20px;
                    animation: cwst-spin 1s linear infinite;
                    box-shadow: 0 0 20px rgba(0, 0, 0, 0.3);"></div>
                <h3 style="
                    color: ' . $style['text'] . '; margin-bottom: 10px; 
                    font-weight: 700; text-transform: uppercase; 
                    letter-spacing: 1px; text-shadow: 0 0 10px rgba(0, 0, 0, 0.5);">
                    Processing Order
                </h3>
                <p id="cwst-modal-log" style="
                    color: ' . $style['accent'] . '; font-size: 14px; 
                    opacity: 0.9; margin: 0;">
                    Preparing your game keys...
                </p>
            </div>
        </div>
        <style>
        @keyframes cwst-spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        </style>';
    }


    /**
     * Add modal styles to head
     */
    public function add_modal_styles() {
        echo '
        <style>
        .cwst-design-thumbnail:hover .cwst-thumb-preview {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        .cwst-design-thumbnail.selected .cwst-thumb-preview {
            border-color: #0073aa;
            box-shadow: 0 0 0 3px rgba(0,115,170,0.3);
        }
        </style>';
    }
}

// Modal Manager is now initialized conditionally in main plugin file
