<?php
/**
 * CWST Free Gifts System
 * Consolidated gift management system for WooCommerce integration
 * 
 * @since 1.0.0.20
 */

defined( 'ABSPATH' ) || exit;

class CWST_Free_Gifts {
    
    /**
     * @var string Database table name for gift rules
     */
    private $table_name;
    
    /**
     * @var array Cached settings
     */
    private $settings;
    
    /**
     * @var CWST_Free_Gifts Single instance
     */
    private static $instance = null;
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        error_log( 'CWST: get_instance() called' );
        if ( null === self::$instance ) {
            error_log( 'CWST: Creating new CWST_Free_Gifts instance' );
            self::$instance = new self();
            error_log( 'CWST: CWST_Free_Gifts instance created successfully' );
        } else {
            error_log( 'CWST: Returning existing CWST_Free_Gifts instance' );
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        error_log( 'CWST: CWST_Free_Gifts constructor called' );
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'cwst_gift_rules';
        error_log( 'CWST: About to call init() in constructor' );
        $this->init();
        error_log( 'CWST: Constructor completed successfully' );
    }
    
    /**
     * Initialize the free gifts system
     */
    private function init() {
        // Core hooks
        add_action( 'init', array( $this, 'load_settings' ) );
        add_action( 'plugins_loaded', array( $this, 'create_tables' ) );
        add_action( 'admin_init', array( $this, 'ensure_tables_exist' ) ); // Force table check on admin
        
        // Admin hooks
        if ( is_admin() ) {
            add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
            add_action( 'admin_init', array( $this, 'register_settings' ) );
            add_action( 'admin_init', array( $this, 'ensure_tables_exist' ) ); // Force table check on admin
            add_action( 'admin_init', array( $this, 'handle_status_toggle' ) ); // Handle form submissions
            add_action( 'wp_ajax_cwst_search_products', array( $this, 'ajax_search_products' ) );
            add_action( 'wp_ajax_cwst_search_categories', array( $this, 'ajax_search_categories' ) );
            add_action( 'wp_ajax_cwst_search_tags', array( $this, 'ajax_search_tags' ) );
            add_action( 'wp_ajax_cwst_save_gift_rule', array( $this, 'ajax_save_gift_rule' ) );
            add_action( 'wp_ajax_cwst_delete_gift_rule', array( $this, 'ajax_delete_gift_rule' ) );
            add_action( 'wp_ajax_cwst_get_gift_rule', array( $this, 'ajax_get_gift_rule' ) );
            add_action( 'wp_ajax_cwst_save_bundle_rule', array( $this, 'ajax_save_bundle_rule' ) );
            add_action( 'wp_ajax_cwst_delete_bundle_rule', array( $this, 'ajax_delete_bundle_rule' ) );
            add_action( 'wp_ajax_cwst_get_bundle_rule', array( $this, 'ajax_get_bundle_rule' ) );
            add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
            
            // Product meta box for global bundles
            add_action( 'add_meta_boxes', array( $this, 'add_product_meta_boxes' ) );
            add_action( 'save_post', array( $this, 'save_product_meta' ) );
        }
        
        // Add shortcodes (always register these regardless of WooCommerce)
        add_shortcode( 'cwst_test_gifts', array( $this, 'shortcode_test_gifts' ) );
        add_shortcode( 'cwst_free_gifts_selector', array( $this, 'shortcode_gift_selector' ) );
        
        error_log('CWST: Shortcodes registered - cwst_test_gifts and cwst_free_gifts_selector');
        
        // Frontend hooks (only if WooCommerce is active)
        if ( class_exists( 'WooCommerce' ) ) {
            error_log('CWST: WooCommerce detected - registering cart hooks');
            $this->register_woocommerce_hooks();
        } else {
            error_log('CWST: WooCommerce not detected yet - will try again after plugins_loaded');
            // Wait for all plugins to load, then try again
            add_action( 'plugins_loaded', array( $this, 'late_woocommerce_init' ), 20 );
        }
        
        // Scheduled price monitoring
        add_action( 'cwst_check_gift_prices', array( $this, 'monitor_price_changes' ) );
        if ( ! wp_next_scheduled( 'cwst_check_gift_prices' ) ) {
            wp_schedule_event( time(), 'hourly', 'cwst_check_gift_prices' );
        }
    }

    /**
     * Custom logging function for tier debugging
     */
    private function cwst_log($message) {
        $log_file = wp_upload_dir()['basedir'] . '/cwst-debug.log';
        $timestamp = date('Y-m-d H:i:s');
        $log_entry = "[{$timestamp}] {$message}" . PHP_EOL;
        file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
        error_log('CWST: Custom log written: ' . $message);
    }

    /**
     * Register WooCommerce-specific hooks
     * Separated into its own method for delayed initialization
     */
    public function register_woocommerce_hooks() {
        error_log('CWST: Registering MINIMAL WooCommerce hooks...');
        
        // Frontend assets
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
        
        // AJAX handlers for frontend (both logged in and guest users)
        add_action( 'wp_ajax_cwst_add_gift_to_cart', array( $this, 'ajax_add_gift_to_cart' ) );
        add_action( 'wp_ajax_nopriv_cwst_add_gift_to_cart', array( $this, 'ajax_add_gift_to_cart' ) );
        add_action( 'wp_ajax_cwst_get_gift_options', array( $this, 'ajax_get_gift_options' ) );
        add_action( 'wp_ajax_nopriv_cwst_get_gift_options', array( $this, 'ajax_get_gift_options' ) );
        
        // Hook into WoodMart AJAX cart actions for auto-gifts
        add_action( 'wp_ajax_woodmart_ajax_add_to_cart', array( $this, 'woodmart_auto_add_gifts' ), 5 );
        add_action( 'wp_ajax_nopriv_woodmart_ajax_add_to_cart', array( $this, 'woodmart_auto_add_gifts' ), 5 );
        
        // CRITICAL: Hook to fix WoodMart AJAX subtotal calculation for free gifts
        add_action( 'wp_ajax_woodmart_ajax_add_to_cart', array( $this, 'fix_woodmart_ajax_subtotal' ), 99 );
        add_action( 'wp_ajax_nopriv_woodmart_ajax_add_to_cart', array( $this, 'fix_woodmart_ajax_subtotal' ), 99 );
        
        // ONLY the main WooCommerce cart hook - NO AJAX INTERFERENCE
        add_action( 'woocommerce_add_to_cart', array( $this, 'handle_add_to_cart' ), 10, 6 );
        error_log( 'CWST: Main woocommerce_add_to_cart hook registered - NO INTERFERENCE' );
        
        add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_gift_cart_item_data' ), 10, 2 );
        
        error_log( 'CWST: MINIMAL hooks registered successfully - WoodMart should work normally' );
        
        // Cache invalidation hooks
        add_action( 'woocommerce_product_set_price', array( $this, 'invalidate_tier_cache' ), 10, 2 );
        add_action( 'woocommerce_product_set_regular_price', array( $this, 'invalidate_tier_cache' ), 10, 2 );
        add_action( 'woocommerce_product_set_sale_price', array( $this, 'invalidate_tier_cache' ), 10, 2 );
        
        // Clear tier caches when tier settings change
        add_action( 'update_option_cwst_auto_gifts_tier1_max', array( $this, 'clear_all_tier_caches' ) );
        add_action( 'update_option_cwst_auto_gifts_tier2_max', array( $this, 'clear_all_tier_caches' ) );
        add_action( 'update_option_cwst_auto_gifts_tier3_max', array( $this, 'clear_all_tier_caches' ) );
        
        // Clear gift product caches when relationships or settings change
        add_action( 'woocommerce_product_set_upsell_ids', array( $this, 'invalidate_gift_product_cache' ), 10, 2 );
        add_action( 'woocommerce_product_set_cross_sell_ids', array( $this, 'invalidate_gift_product_cache' ), 10, 2 );
        add_action( 'update_option_cwst_global_gift_max_cost', array( $this, 'clear_all_gift_product_caches' ) );
        add_action( 'update_option_cwst_gift_priority', array( $this, 'clear_all_gift_product_caches' ) );
        add_action( 'update_option_cwst_gift_priority_fallback', array( $this, 'clear_all_gift_product_caches' ) );
        
        error_log('CWST: All WooCommerce hooks registered successfully');
    }

    /**
     * Late initialization for when WooCommerce loads after our plugin
     */
    public function late_woocommerce_init() {
        error_log('CWST: Late initialization triggered - checking for WooCommerce again');
        
        if ( class_exists( 'WooCommerce' ) ) {
            error_log('CWST: WooCommerce now detected - registering cart hooks');
            $this->register_woocommerce_hooks();
        } else {
            error_log('CWST: WooCommerce STILL not detected after plugins_loaded - critical issue!');
            
            // Final attempt - check if WooCommerce function exists
            if ( function_exists( 'WC' ) ) {
                error_log('CWST: WC() function exists - WooCommerce is active but class not detected');
                $this->register_woocommerce_hooks();
            } else {
                error_log('CWST: WC() function also missing - WooCommerce not properly installed');
            }
        }
    }
    
    // ═══════════════════════════════════════════════════════════════════════════
    // DATABASE METHODS
    // ═══════════════════════════════════════════════════════════════════════════
    
    /**
     * Create database tables
     */
    public function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE {$this->table_name} (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            gift_product_ids text NOT NULL,
            target_type enum('category','products','tags') NOT NULL DEFAULT 'products',
            target_ids text NOT NULL,
            selection_limit varchar(10) NOT NULL DEFAULT '1',
            rule_type enum('gift','bundle') NOT NULL DEFAULT 'gift',
            bundle_products text,
            bundle_discount decimal(5,2) DEFAULT 0.00,
            free_product_id int(11) DEFAULT NULL,
            status enum('active','inactive') NOT NULL DEFAULT 'active',
            created_date datetime DEFAULT CURRENT_TIMESTAMP,
            updated_date datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY status (status),
            KEY target_type (target_type),
            KEY rule_type (rule_type)
        ) $charset_collate;";
        
        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );
        
        // Upgrade existing tables if needed
        $this->upgrade_database_schema();
        
        // Mark tables as created to avoid future checks
        update_option( 'cwst_gifts_tables_created', '1' );
    }
    
    /**
     * Upgrade database schema for bundle support
     */
    private function upgrade_database_schema() {
        global $wpdb;
        
        // Check if bundle columns exist
        $columns = $wpdb->get_results("SHOW COLUMNS FROM {$this->table_name}");
        $column_names = wp_list_pluck($columns, 'Field');
        
        // Add bundle columns if they don't exist
        if (!in_array('rule_type', $column_names)) {
            $wpdb->query("ALTER TABLE {$this->table_name} ADD COLUMN rule_type enum('gift','bundle') NOT NULL DEFAULT 'gift' AFTER selection_limit");
        }
        
        if (!in_array('bundle_products', $column_names)) {
            $wpdb->query("ALTER TABLE {$this->table_name} ADD COLUMN bundle_products text AFTER rule_type");
        }
        
        if (!in_array('bundle_discount', $column_names)) {
            $wpdb->query("ALTER TABLE {$this->table_name} ADD COLUMN bundle_discount decimal(5,2) DEFAULT 0.00 AFTER bundle_products");
        }
        
        if (!in_array('free_product_id', $column_names)) {
            $wpdb->query("ALTER TABLE {$this->table_name} ADD COLUMN free_product_id int(11) DEFAULT NULL AFTER bundle_discount");
        }
        
        // Update target_type enum to include 'tags'
        $target_type_column = array_filter($columns, function($col) { return $col->Field === 'target_type'; });
        if (!empty($target_type_column)) {
            $target_type_def = reset($target_type_column)->Type;
            if (strpos($target_type_def, 'tags') === false) {
                $wpdb->query("ALTER TABLE {$this->table_name} MODIFY COLUMN target_type enum('category','products','tags') NOT NULL DEFAULT 'products'");
            }
        }
        
        // Add indexes for new columns
        $indexes = $wpdb->get_results("SHOW INDEX FROM {$this->table_name}");
        $index_names = wp_list_pluck($indexes, 'Key_name');
        
        if (!in_array('rule_type', $index_names)) {
            $wpdb->query("ALTER TABLE {$this->table_name} ADD KEY rule_type (rule_type)");
        }
    }
    
    /**
     * Ensure tables exist - force check on admin load
     */
    public function ensure_tables_exist() {
        // Only check if we haven't already verified tables exist in this session
        if ( get_option( 'cwst_gifts_tables_created' ) !== '1' ) {
            global $wpdb;
            
            $table_exists = $wpdb->get_var( "SHOW TABLES LIKE '{$this->table_name}'" ) === $this->table_name;
            
            if ( ! $table_exists ) {
                $this->create_tables();
            } else {
                // Table exists, mark as created to avoid future checks
                update_option( 'cwst_gifts_tables_created', '1' );
            }
        }
    }
    
    // ═══════════════════════════════════════════════════════════════════════════
    // SETTINGS METHODS
    // ═══════════════════════════════════════════════════════════════════════════
    
    /**
     * Load gift settings into memory
     */
    public function load_settings() {
        $this->settings = array(
            // New three-tier control system
            'master_enabled'         => get_option( 'cwst_gifts_master_enabled', 1 ),
            'manual_enabled'         => get_option( 'cwst_gifts_manual_enabled', 1 ),
            'auto_enabled'           => get_option( 'cwst_gifts_auto_enabled', 0 ),
            
            // Display and behavior settings
            'position'               => get_option( 'cwst_gifts_position', 'after_title' ),
            'section_title'          => get_option( 'cwst_gifts_section_title', 'Free Gift Included' ),
            'icon_style'             => get_option( 'cwst_gifts_icon_style', 'emoji' ),
            'color_theme'            => get_option( 'cwst_gifts_color_theme', 'accent' ),
            'max_gifts_per_product'  => get_option( 'cwst_gifts_max_per_product', 1 ),
            'max_gifts_per_order'    => get_option( 'cwst_gifts_max_per_order', 0 ), // 0 = unlimited
            
            // Bundle Settings
            'bundle_section_title'   => get_option( 'cwst_bundle_section_title', 'Bundle & Save + Get 1 Free 🎁' ),
            'global_bundle_source'   => get_option( 'cwst_global_bundle_source', 'upsells' ), // 'upsells' or 'crosssells'
            'global_bundle_count'    => get_option( 'cwst_global_bundle_count', 1 ), // 1 or 2
            'global_free_threshold'  => get_option( 'cwst_global_gift_max_cost', 2.00 ), // Max cost for all gifts
            'global_bundle_exclusions' => get_option( 'cwst_global_bundle_exclusions', array() ), // product IDs, category IDs, etc.
        );
    }
    
    /**
     * Register settings in main plugin settings page
     */
    public function register_settings() {
        // Register Free Gifts settings for dedicated page
        $settings_fields = array(
            'cwst_gifts_master_enabled'       => array( 'title' => 'Master Gifts Toggle', 'type' => 'boolean', 'default' => 1 ),
            'cwst_gifts_manual_enabled'       => array( 'title' => 'Manual Gift Rules', 'type' => 'boolean', 'default' => 1 ),
            'cwst_gifts_auto_enabled'         => array( 'title' => 'Automated Gifting', 'type' => 'boolean', 'default' => 0 ),
            'cwst_gifts_position'             => array( 'title' => 'Display Position', 'type' => 'string', 'default' => 'after_title' ),
            'cwst_gifts_section_title'        => array( 'title' => 'Section Title', 'type' => 'string', 'default' => 'Free Gift Included' ),
            'cwst_gifts_icon_style'           => array( 'title' => 'Icon Style', 'type' => 'string', 'default' => 'emoji' ),
            'cwst_gifts_color_theme'          => array( 'title' => 'Color Theme', 'type' => 'string', 'default' => 'accent' ),
            'cwst_gifts_max_per_product'      => array( 'title' => 'Max Gifts per Product', 'type' => 'integer', 'default' => 1 ),
            'cwst_gifts_max_per_order'        => array( 'title' => 'Max Gifts per Order', 'type' => 'integer', 'default' => 0 ),
            'cwst_global_gift_max_cost'       => array( 'title' => 'Max Gift Cost', 'type' => 'number', 'default' => 2.00 ),
            'cwst_gift_notification_style'    => array( 'title' => 'Notification Style', 'type' => 'string', 'default' => 'modal' ),
            'cwst_gift_auto_add'              => array( 'title' => 'Auto-add Single Gifts', 'type' => 'boolean', 'default' => 0 ),
            'cwst_gift_priority'              => array( 'title' => 'Gift Priority', 'type' => 'string', 'default' => 'upsells' ),
            'cwst_gift_priority_fallback'     => array( 'title' => 'Gift Priority Fallback', 'type' => 'array', 'default' => array( 'cross_sells', 'tags' ) ),
            'cwst_auto_gifts_tier1_max'       => array( 'title' => 'Tier 1 Max Gifts (up to $20)', 'type' => 'integer', 'default' => 1 ),
            'cwst_auto_gifts_tier2_max'       => array( 'title' => 'Tier 2 Max Gifts ($20-$50)', 'type' => 'integer', 'default' => 2 ),
            'cwst_auto_gifts_tier3_max'       => array( 'title' => 'Tier 3 Max Gifts (above $50)', 'type' => 'integer', 'default' => 3 ),
        );
        
        // Register settings for Free Gifts page
        foreach ( $settings_fields as $field => $config ) {
            $sanitize_callback = 'sanitize_text_field';
            if ( $config['type'] === 'integer' ) {
                $sanitize_callback = 'absint';
            } elseif ( $config['type'] === 'number' ) {
                $sanitize_callback = function( $value ) { return floatval( $value ); };
            } elseif ( $config['type'] === 'array' ) {
                $sanitize_callback = function( $value ) { 
                    return is_array( $value ) ? array_map( 'sanitize_text_field', $value ) : array(); 
                };
            }
            
            register_setting( 'cwst_free_gifts_settings', $field, array(
                'type'              => $config['type'],
                'sanitize_callback' => $sanitize_callback,
                'default'           => $config['default'],
            ) );
        }
        
        // Register settings for Bundles page (existing settings)
        $bundle_settings = array(
            'cwst_bundle_auto_optimization' => array( 'type' => 'boolean', 'default' => 1 ),
            'cwst_bundle_analytics_enabled' => array( 'type' => 'boolean', 'default' => 1 ),
            'cwst_bundle_max_products'      => array( 'type' => 'integer', 'default' => 5 ),
            'cwst_bundle_discount_limit'    => array( 'type' => 'integer', 'default' => 50 ),
        );
        
        foreach ( $bundle_settings as $field => $config ) {
            register_setting( 'cwst_bundle_settings', $field, array(
                'type'              => $config['type'],
                'sanitize_callback' => $config['type'] === 'integer' ? 'absint' : 'sanitize_text_field',
                'default'           => $config['default'],
            ) );
        }
    }
    
    /**
     * Settings section description
     */
    public function settings_section_callback() {
        echo '<p>Configure automatic free gift display and pricing monitoring.</p>';
    }
    
    /**
     * Settings field callback
     */
    public function settings_field_callback( $args ) {
        $field = $args['field'];
        $value = get_option( $field, '' );
        
        switch ( $field ) {
            case 'cwst_gifts_master_enabled':
            case 'cwst_gifts_manual_enabled':
            case 'cwst_gifts_auto_enabled':
                echo '<input type="checkbox" name="' . $field . '" value="1" ' . checked( 1, $value, false ) . ' />';
                break;
                
            case 'cwst_gifts_position':
                $options = array(
                    'after_title'     => 'After Product Title',
                    'before_price'    => 'Before Price',
                    'after_price'     => 'After Price',
                    'before_add_cart' => 'Before Add to Cart'
                );
                echo '<select name="' . $field . '">';
                foreach ( $options as $key => $label ) {
                    echo '<option value="' . $key . '" ' . selected( $key, $value, false ) . '>' . $label . '</option>';
                }
                echo '</select>';
                break;
                
            case 'cwst_gifts_icon_style':
                $options = array(
                    'emoji'     => 'Unicode Emojis (🎁)',
                    'fontawesome' => 'Font Awesome Icons',
                    'custom'    => 'Custom Icons'
                );
                echo '<select name="' . $field . '">';
                foreach ( $options as $key => $label ) {
                    echo '<option value="' . $key . '" ' . selected( $key, $value, false ) . '>' . $label . '</option>';
                }
                echo '</select>';
                break;
                
            case 'cwst_gifts_color_theme':
                $options = array(
                    'accent'  => 'Plugin Accent Color',
                    'brand'   => 'Brand Colors',
                    'custom'  => 'Custom Theme'
                );
                echo '<select name="' . $field . '">';
                foreach ( $options as $key => $label ) {
                    echo '<option value="' . $key . '" ' . selected( $key, $value, false ) . '>' . $label . '</option>';
                }
                echo '</select>';
                break;
                
            case 'cwst_gifts_max_per_product':
            case 'cwst_gifts_max_per_order':
                echo '<input type="number" name="' . $field . '" value="' . esc_attr( $value ) . '" min="0" max="10" />';
                break;
                
            case 'cwst_global_gift_max_cost':
                echo '<input type="number" name="' . $field . '" value="' . esc_attr( $value ) . '" min="0" step="0.01" class="regular-text" />';
                echo ' <span>' . (function_exists('get_woocommerce_currency_symbol') ? get_woocommerce_currency_symbol() : '$') . '</span>';
                break;
                
            default:
                echo '<input type="text" name="' . $field . '" value="' . esc_attr( $value ) . '" class="regular-text" />';
                break;
        }
    }
    
    // ═══════════════════════════════════════════════════════════════════════════
    // ADMIN METHODS
    // ═══════════════════════════════════════════════════════════════════════════
    
    /**
     * Handle status toggle form submissions
     */
    public function handle_status_toggle() {
        if ( ! isset( $_POST['cwst_toggle_status'] ) || ! isset( $_POST['rule_id'] ) ) {
            return;
        }
        
        // Verify nonce for security
        if ( ! wp_verify_nonce( $_POST['cwst_nonce'], 'cwst_toggle_status' ) ) {
            wp_die( 'Security check failed' );
        }
        
        $rule_id = intval( $_POST['rule_id'] );
        $new_status = sanitize_text_field( $_POST['new_status'] );
        
        if ( $rule_id && in_array( $new_status, array( 'active', 'inactive' ) ) ) {
            global $wpdb;
            
            $wpdb->update(
                $this->table_name,
                array( 'status' => $new_status ),
                array( 'id' => $rule_id ),
                array( '%s' ),
                array( '%d' )
            );
        }
        
        // Redirect back to avoid resubmission
        wp_redirect( admin_url( 'admin.php?page=cwst-free-gifts' ) );
        exit;
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        // Free Gifts page (gifts only)
        add_submenu_page(
            'cwst-settings',
            'Free Gifts',
            'Free Gifts',
            'manage_options',
            'cwst-free-gifts',
            array( $this, 'admin_page_gifts' )
        );
        
        // Bundles page (bundles only)
        add_submenu_page(
            'cwst-settings',
            'Bundles',
            'Bundles',
            'manage_options',
            'cwst-bundles',
            array( $this, 'admin_page_bundles' )
        );
    }
    
    /**
     * Free Gifts admin page content (gifts only)
     */
    public function admin_page_gifts() {
        require_once CWST_PATH . 'admin/free-gifts-page.php';
    }
    
    /**
     * Bundles admin page content (bundles only)
     */
    public function admin_page_bundles() {
        require_once CWST_PATH . 'admin/bundles-page.php';
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets( $hook ) {
        // Load on both Free Gifts and Bundles admin pages
        if ( 'cw-stock-table_page_cwst-free-gifts' !== $hook && 'cw-stock-table_page_cwst-bundles' !== $hook ) {
            return;
        }
        
        wp_enqueue_style(
            'cwst-free-gifts-admin',
            CWST_URL . 'assets/css/cwst-free-gifts.css',
            array(),
            '1.0.0.20'
        );
        
        wp_enqueue_script(
            'cwst-free-gifts-admin',
            CWST_URL . 'assets/js/cwst-free-gifts-admin.js',
            array( 'jquery' ),
            '1.0.0.20',
            true
        );
        
        wp_localize_script( 'cwst-free-gifts-admin', 'cwstGifts', array(
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'cwst_gifts_nonce' )
        ) );
    }
    
    // ═══════════════════════════════════════════════════════════════════════════
    // AJAX METHODS
    // ═══════════════════════════════════════════════════════════════════════════
    
    /**
     * AJAX search for products
     */
    public function ajax_search_products() {
        check_ajax_referer( 'cwst_gifts_nonce', 'nonce' );
        
        $search = sanitize_text_field( $_POST['search'] );
        
        if ( empty( $search ) || strlen( $search ) < 2 ) {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Search term too short' ) ) );
        }
        
        // Use WP_Query for better compatibility with plugins like Polylang
        $args = array(
            'post_type'      => 'product',
            'post_status'    => 'publish',
            's'              => $search,
            'posts_per_page' => 20,
            'orderby'        => 'title',
            'order'          => 'ASC',
            'fields'         => 'ids'
        );
        
        $query = new WP_Query( $args );
        
        $results = array();
        if ( $query->have_posts() ) {
            foreach ( $query->posts as $product_id ) {
                $product_title = get_the_title( $product_id );
                $results[] = array(
                    'id'    => $product_id,
                    'title' => $product_title
                );
            }
        }
        
        wp_reset_postdata();
        
        // Add debug info
        $debug_info = array(
            'search_term' => $search,
            'found_posts' => $query->found_posts,
            'results_count' => count( $results )
        );
        
        wp_die( json_encode( array( 
            'success' => true, 
            'products' => $results,
            'debug' => $debug_info
        ) ) );
    }
    
    /**
     * AJAX search for categories
     */
    public function ajax_search_categories() {
        check_ajax_referer( 'cwst_gifts_nonce', 'nonce' );
        
        $search = sanitize_text_field( $_POST['search'] );
        
        if ( empty( $search ) || strlen( $search ) < 2 ) {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Search term too short' ) ) );
        }
        
        $categories = get_terms( array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
            'name__like' => $search,
            'number'     => 20
        ) );
        
        $results = array();
        if ( ! is_wp_error( $categories ) ) {
            foreach ( $categories as $category ) {
                $results[] = array(
                    'id'    => $category->term_id,
                    'title' => $category->name
                );
            }
        }
        
        wp_die( json_encode( array( 'success' => true, 'categories' => $results ) ) );
    }
    
    /**
     * AJAX save gift rule
     */
    public function ajax_save_gift_rule() {
        check_ajax_referer( 'cwst_gifts_nonce', 'nonce' );
        
        $rule_id = intval( $_POST['rule_id'] );
        $title = sanitize_text_field( $_POST['title'] );
        $gift_products = array_map( 'intval', $_POST['gift_products'] );
        $target_type = sanitize_text_field( $_POST['target_type'] );
        $targets = array_map( 'intval', $_POST['targets'] );
        $selection_limit = sanitize_text_field( $_POST['selection_limit'] );
        
        // Default selection limit to 1 if not provided
        if ( empty( $selection_limit ) ) {
            $selection_limit = '1';
        }
        
        if ( empty( $title ) || empty( $gift_products ) || empty( $targets ) ) {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Missing required fields' ) ) );
        }
        
        global $wpdb;
        
        $data = array(
            'title'            => $title,
            'gift_product_ids' => json_encode( $gift_products ),
            'target_type'      => $target_type,
            'target_ids'       => json_encode( $targets ),
            'selection_limit'  => $selection_limit,
            'status'           => 'active'
        );
        
        if ( $rule_id > 0 ) {
            // Update existing rule
            $result = $wpdb->update( $this->table_name, $data, array( 'id' => $rule_id ) );
        } else {
            // Create new rule
            $result = $wpdb->insert( $this->table_name, $data );
            $rule_id = $wpdb->insert_id;
        }
        
        if ( false === $result ) {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Database error' ) ) );
        }
        
        wp_die( json_encode( array( 'success' => true, 'rule_id' => $rule_id ) ) );
    }
    
    /**
     * AJAX delete gift rule
     */
    public function ajax_delete_gift_rule() {
        check_ajax_referer( 'cwst_gifts_nonce', 'nonce' );
        
        $rule_id = intval( $_POST['rule_id'] );
        
        if ( $rule_id <= 0 ) {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Invalid rule ID' ) ) );
        }
        
        global $wpdb;
        $result = $wpdb->delete( $this->table_name, array( 'id' => $rule_id ), array( '%d' ) );
        
        if ( false === $result ) {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Database error' ) ) );
        }
        
        wp_die( json_encode( array( 'success' => true ) ) );
    }
    
    /**
     * AJAX add gift to cart
     */
    public function ajax_add_gift_to_cart() {
        check_ajax_referer( 'cwst_gifts_frontend_nonce', 'nonce' );
        
        // Add no-cache headers to prevent resubmit warnings
        header('Cache-Control: no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // Get the data from the AJAX request
        $main_product_id = intval( $_POST['main_product_id'] ?? 0 );
        $selected_gifts = $_POST['selected_gifts'] ?? array();
        
        error_log('CWST: AJAX - Storing gift selection for product ' . $main_product_id);
        error_log('CWST: AJAX - Selected gifts: ' . print_r($selected_gifts, true));
        
        if ( ! $main_product_id ) {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Invalid main product ID' ) ) );
        }
        
        // Store the selected gifts in session for later processing
        if ( ! empty( $selected_gifts ) ) {
            WC()->session->set('cwst_selected_gifts_' . $main_product_id, $selected_gifts);
            error_log('CWST: AJAX - Stored ' . count($selected_gifts) . ' gifts in session for product ' . $main_product_id);
            
            wp_die( json_encode( array( 
                'success' => true, 
                'message' => 'Gift selection saved! Now add the main product to cart.',
                'stored_count' => count($selected_gifts)
            ) ) );
        } else {
            // Clear selection if no gifts selected
            WC()->session->set('cwst_selected_gifts_' . $main_product_id, null);
            error_log('CWST: AJAX - Cleared gift selection for product ' . $main_product_id);
            
            wp_die( json_encode( array( 
                'success' => true, 
                'message' => 'Gift selection cleared.',
                'stored_count' => 0
            ) ) );
        }
    }
    
    /**
     * AJAX get gift options for modal
     */
    public function ajax_get_gift_options() {
        error_log('CWST: ajax_get_gift_options called');
        
        check_ajax_referer( 'cwst_gifts_frontend_nonce', 'nonce' );
        
        // SOLUTION: Add no-cache headers to prevent resubmit warnings
        header('Cache-Control: no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        $rule_id = intval( $_POST['rule_id'] ?? 0 );
        $product_id = intval( $_POST['product_id'] ?? 0 );
        
        error_log('CWST: AJAX parameters - rule_id: ' . $rule_id . ', product_id: ' . $product_id);
        
        // Handle shortcode case (product_id provided, no rule_id)
        if ( ! $rule_id && $product_id > 0 ) {
            error_log('CWST: Shortcode case - getting gifts for product_id: ' . $product_id);
            $applicable_gifts = $this->get_applicable_gifts( $product_id );
            
            if ( empty( $applicable_gifts ) ) {
                error_log('CWST: No applicable gifts found for product: ' . $product_id);
                wp_die( json_encode( array( 'success' => false, 'message' => 'No gifts available for this product' ) ) );
            }
            
            // Use the first applicable gift rule
            $rule = $applicable_gifts[0];
            error_log('CWST: Using gift rule: ' . $rule->id . ' - ' . $rule->title);
        } 
        // Handle direct rule case (rule_id provided)
        else if ( $rule_id > 0 ) {
            error_log('CWST: Direct rule case - getting rule_id: ' . $rule_id);
            global $wpdb;
            
            $rule = $wpdb->get_row( $wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE id = %d AND status = 'active'",
                $rule_id
            ) );
        }
        // Handle generic case (no parameters - show all active rules)
        else {
            error_log('CWST: Generic case - getting all active gift rules');
            global $wpdb;
            $rules = $wpdb->get_results( "SELECT * FROM {$this->table_name} WHERE status = 'active' LIMIT 5" );
            
            if ( empty( $rules ) ) {
                error_log('CWST: No active gift rules found');
                wp_die( json_encode( array( 'success' => false, 'message' => 'No gifts available' ) ) );
            }
            
            // Use the first active rule
            $rule = $rules[0];
            error_log('CWST: Using first active rule: ' . $rule->id . ' - ' . $rule->title);
        }
        
        if ( ! $rule ) {
            error_log('CWST: No valid rule found');
            wp_die( json_encode( array( 'success' => false, 'message' => 'Gift rule not found' ) ) );
        }
        
        error_log('CWST: Processing gift rule: ' . $rule->id . ' - ' . $rule->title);
        
        // Handle automated vs manual gifts
        if ( isset( $rule->rule_type ) && $rule->rule_type === 'automated' ) {
            $gift_products = json_decode( $rule->gift_products, true );
        } else {
            $gift_products = json_decode( $rule->gift_product_ids, true );
        }
        error_log('CWST AJAX: Gift products loaded from rule');
        $options = array();
        
        foreach ( $gift_products as $product_id ) {
            $product = wc_get_product( $product_id );
            if ( $product ) {
                $options[] = array(
                    'id' => $product_id,
                    'name' => $product->get_name(),
                    'price' => $product->get_price(),
                    'formatted_price' => wc_price( $product->get_price() ),
                    'image' => $product->get_image( 'thumbnail' ),
                    'description' => $product->get_short_description()
                );
            }
        }
        
        wp_die( json_encode( array(
            'success' => true,
            'rule_title' => $rule->title,
            'options' => $options
        ) ) );
    }
    
    /**
     * Set gift price to 0 in cart
     */
    public function set_gift_price( $price, $cart_item, $cart_item_key ) {
        if ( isset( $cart_item['cwst_is_gift'] ) && $cart_item['cwst_is_gift'] ) {
            return wc_price( 0 ) . ' <small class="cwst-gift-indicator">(Free Gift)</small>';
        }
        return $price;
    }
    
    /**
     * AJAX get gift rule data for editing
     */
    public function ajax_get_gift_rule() {
        check_ajax_referer( 'cwst_gifts_nonce', 'nonce' );
        
        $rule_id = intval( $_POST['rule_id'] );
        
        if ( ! $rule_id ) {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Invalid rule ID' ) ) );
        }
        
        global $wpdb;
        
        $rule = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$this->table_name} WHERE id = %d",
            $rule_id
        ) );
        
        if ( ! $rule ) {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Rule not found' ) ) );
        }
        
        // Parse JSON data
        $gift_product_ids = json_decode( $rule->gift_product_ids, true );
        $target_ids = json_decode( $rule->target_ids, true );
        
        // Get product titles for gifts
        $gift_products = array();
        if ( $gift_product_ids ) {
            foreach ( $gift_product_ids as $product_id ) {
                $title = get_the_title( $product_id );
                if ( $title ) {
                    $gift_products[] = array(
                        'id' => $product_id,
                        'title' => $title
                    );
                }
            }
        }
        
        // Get target names (products or categories)
        $targets = array();
        if ( $target_ids ) {
            foreach ( $target_ids as $target_id ) {
                if ( $rule->target_type === 'category' ) {
                    $term = get_term( $target_id, 'product_cat' );
                    if ( $term && ! is_wp_error( $term ) ) {
                        $targets[] = array(
                            'id' => $target_id,
                            'title' => $term->name
                        );
                    }
                } else {
                    $title = get_the_title( $target_id );
                    if ( $title ) {
                        $targets[] = array(
                            'id' => $target_id,
                            'title' => $title
                        );
                    }
                }
            }
        }
        
        wp_die( json_encode( array(
            'success' => true,
            'rule' => array(
                'id' => $rule->id,
                'title' => $rule->title,
                'target_type' => $rule->target_type,
                'gift_products' => $gift_products,
                'targets' => $targets,
                'status' => $rule->status
            )
        ) ) );
    }
    
    // ═══════════════════════════════════════════════════════════════════════════
    // FRONTEND METHODS
    // ═══════════════════════════════════════════════════════════════════════════
    
    /**
     * Display gifts on product page
     */
    public function display_product_gifts() {
        echo '<!-- CWST: display_product_gifts() function called -->';
        
        // Hierarchy Level 1: Check Master Toggle
        if ( ! $this->settings['master_enabled'] ) {
            echo '<!-- CWST Free Gifts: Master toggle disabled - no gifts will be shown -->';
            return;
        }
        
        global $product;
        
        if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
            echo '<!-- CWST Free Gifts: No valid WooCommerce product found -->';
            return;
        }
        
        $product_id = $product->get_id();
        echo '<!-- CWST Free Gifts: Checking product ID ' . $product_id . ' -->';
        
        $all_applicable_gifts = array();
        
        // Hierarchy Level 2: Check Manual Rules (Priority 1)
        if ( $this->settings['manual_enabled'] ) {
            $manual_gifts = $this->get_manual_gifts( $product_id );
            if ( ! empty( $manual_gifts ) ) {
                $all_applicable_gifts = array_merge( $all_applicable_gifts, $manual_gifts );
                echo '<!-- CWST Free Gifts: Found ' . count( $manual_gifts ) . ' manual gift rules -->';
            }
        }
        
        // Hierarchy Level 3: Check Automated Gifts (Priority 2, fills gaps)
        if ( $this->settings['auto_enabled'] ) {
            $auto_gifts = $this->get_automated_gifts( $product_id );
            if ( ! empty( $auto_gifts ) ) {
                // Only add automated gifts if we haven't reached the max per product
                $remaining_slots = $this->settings['max_gifts_per_product'] - count( $all_applicable_gifts );
                if ( $remaining_slots > 0 ) {
                    $auto_gifts_to_add = array_slice( $auto_gifts, 0, $remaining_slots );
                    $all_applicable_gifts = array_merge( $all_applicable_gifts, $auto_gifts_to_add );
                    echo '<!-- CWST Free Gifts: Added ' . count( $auto_gifts_to_add ) . ' automated gifts -->';
                }
            }
        }
        
        if ( empty( $all_applicable_gifts ) ) {
            echo '<!-- CWST Free Gifts: No applicable gifts found for product ID ' . $product_id . ' -->';
            return;
        }
        
        echo '<!-- CWST Free Gifts: Found ' . count( $all_applicable_gifts ) . ' applicable gifts -->';
        
        echo '<div class="cwst-free-gifts-section">';
        echo '<div class="cwst-gifts-container">';
        echo '  <div class="cwst-gifts-header">';
        echo '    <h4 class="cwst-gifts-title">' . esc_html( $this->settings['section_title'] ) . '</h4>';
        echo '    <p class="cwst-gifts-subtitle">Choose your free gift with this purchase</p>';
        echo '  </div>';
        
        if ( count( $all_applicable_gifts ) === 1 ) {
            // Single gift rule - show directly
            $this->render_gift_selection( $all_applicable_gifts[0] );
        } else {
            // Multiple gift rules - show selection
            echo '  <div class="cwst-multiple-gifts">';
            foreach ( $all_applicable_gifts as $gift ) {
                $this->render_gift_preview( $gift );
            }
            echo '  </div>';
        }
        
        echo '</div>';
        echo '</div>';
        
        // Add the gift selection modal
        $this->render_gift_modal();
    }
    
    /**
     * Render gift selection for single rule
     */
    private function render_gift_selection( $gift ) {
        $gift_products = json_decode( $gift->gift_product_ids, true );
        
        if ( empty( $gift_products ) ) {
            return;
        }
        
        echo '<div class="cwst-gift-selection" data-rule-id="' . esc_attr( $gift->id ) . '">';
        
        if ( count( $gift_products ) === 1 ) {
            // Single gift product
            $this->render_single_gift( $gift_products[0], $gift );
        } else {
            // Multiple gift products - show grid
            echo '<div class="cwst-gift-grid">';
            foreach ( $gift_products as $product_id ) {
                $this->render_gift_card( $product_id, $gift );
            }
            echo '</div>';
        }
        
        echo '</div>';
    }
    
    /**
     * Render preview for multiple gift rules
     */
    private function render_gift_preview( $gift ) {
        $gift_products = json_decode( $gift->gift_product_ids, true );
        $first_product = wc_get_product( $gift_products[0] );
        
        if ( ! $first_product ) {
            return;
        }
        
        $gift_count = count( $gift_products );
        $icon = $this->get_gift_icon();
        
        echo '<div class="cwst-gift-preview" data-rule-id="' . esc_attr( $gift->id ) . '">';
        echo '  <div class="cwst-gift-preview-content">';
        echo '    <span class="cwst-gift-icon">' . $icon . '</span>';
        echo '    <div class="cwst-gift-preview-info">';
        echo '      <h5>' . esc_html( $gift->title ) . '</h5>';
        if ( $gift_count > 1 ) {
            echo '      <p>Choose from ' . $gift_count . ' free gifts</p>';
        } else {
            echo '      <p>' . esc_html( $first_product->get_name() ) . '</p>';
        }
        echo '    </div>';
        echo '  </div>';
        echo '  <button type="button" class="cwst-select-gift-btn" data-rule-id="' . esc_attr( $gift->id ) . '">';
        echo '    Select Gift';
        echo '  </button>';
        echo '</div>';
    }
    
    /**
     * Render single gift product
     */
    private function render_single_gift( $product_id, $gift ) {
        $product = wc_get_product( $product_id );
        
        if ( ! $product ) {
            return;
        }
        
        $icon = $this->get_gift_icon();
        $image = $product->get_image( 'thumbnail' );
        $price = $product->get_price();
        $formatted_price = wc_price( $price );
        
        echo '<div class="cwst-single-gift" data-product-id="' . esc_attr( $product_id ) . '">';
        echo '  <div class="cwst-gift-image">';
        echo '    ' . $image;
        echo '    <span class="cwst-gift-badge">' . $icon . ' FREE</span>';
        echo '  </div>';
        echo '  <div class="cwst-gift-info">';
        echo '    <h5 class="cwst-gift-name">' . esc_html( $product->get_name() ) . '</h5>';
        echo '    <p class="cwst-gift-price">Worth: <span class="cwst-price-value">' . $formatted_price . '</span></p>';
        echo '    <button type="button" class="cwst-add-gift-btn" data-product-id="' . esc_attr( $product_id ) . '" data-rule-id="' . esc_attr( $gift->id ) . '">';
        echo '      Add Free Gift to Cart';
        echo '    </button>';
        echo '  </div>';
        echo '</div>';
    }
    
    /**
     * Render gift card for grid display
     */
    private function render_gift_card( $product_id, $gift ) {
        $product = wc_get_product( $product_id );
        
        if ( ! $product ) {
            return;
        }
        
        $icon = $this->get_gift_icon();
        $image = $product->get_image( 'thumbnail' );
        $price = $product->get_price();
        $formatted_price = wc_price( $price );
        
        echo '<div class="cwst-gift-card" data-product-id="' . esc_attr( $product_id ) . '">';
        echo '  <div class="cwst-gift-card-image">';
        echo '    ' . $image;
        echo '    <span class="cwst-gift-badge">' . $icon . '</span>';
        echo '  </div>';
        echo '  <div class="cwst-gift-card-content">';
        echo '    <h6 class="cwst-gift-card-title">' . esc_html( $product->get_name() ) . '</h6>';
        echo '    <p class="cwst-gift-card-price"><del>' . $formatted_price . '</del> <span class="cwst-free-text">FREE</span></p>';
        echo '  </div>';
        echo '  <button type="button" class="cwst-select-this-gift" data-product-id="' . esc_attr( $product_id ) . '" data-rule-id="' . esc_attr( $gift->id ) . '">';
        echo '    Select This Gift';
        echo '  </button>';
        echo '</div>';
    }
    
    /**
     * Render gift selection modal
     */
    private function render_gift_modal() {
        echo '<div id="cwst-gift-modal" class="cwst-gift-modal" style="display: none;">';
        echo '  <div class="cwst-gift-modal-content">';
        echo '    <div class="cwst-gift-modal-header">';
        echo '      <h3>Choose Your Free Gift</h3>';
        echo '      <button type="button" class="cwst-modal-close">&times;</button>';
        echo '    </div>';
        echo '    <div class="cwst-gift-modal-body">';
        echo '      <!-- Gift options will be loaded here -->';
        echo '    </div>';
        echo '    <div class="cwst-gift-modal-footer">';
        echo '      <button type="button" class="cwst-modal-cancel">Cancel</button>';
        echo '      <button type="button" class="cwst-modal-confirm" disabled>Add Selected Gift</button>';
        echo '    </div>';
        echo '  </div>';
        echo '</div>';
    }
    
    /**
     * Get gift icon based on settings
     */
    private function get_gift_icon() {
        switch ( $this->settings['icon_style'] ) {
            case 'emoji':
                return '🎁';
            case 'fontawesome':
                return '<i class="fas fa-gift"></i>';
            case 'custom':
                return '<span class="cwst-custom-gift-icon"></span>';
            default:
                return '🎁';
        }
    }
    
    /**
     * Enqueue frontend assets
     */
    public function enqueue_frontend_assets() {
        if ( ! is_product() || ! $this->settings['master_enabled'] ) {
            return;
        }
        
        wp_enqueue_style(
            'cwst-free-gifts-frontend',
            CWST_URL . 'assets/css/cwst-free-gifts.css',
            array(),
            '1.0.0.20'
        );
        
        wp_enqueue_script(
            'cwst-free-gifts-frontend',
            CWST_URL . 'assets/js/cwst-free-gifts-frontend.js',
            array( 'jquery' ),
            '1.0.0.20',
            true
        );
        
        wp_localize_script( 'cwst-free-gifts-frontend', 'cwstGiftsFrontend', array(
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'cwst_gifts_frontend_nonce' ),
            'tier_info' => $this->get_frontend_tier_info(),
            'strings' => array(
                'adding_to_cart' => 'Adding to cart...',
                'added_to_cart' => 'Added to cart!',
                'error_adding' => 'Error adding gift to cart',
                'select_gift' => 'Please select a gift first'
            )
        ) );
    }
    
    /**
     * Enqueue assets specifically for shortcode usage
     */
    public function enqueue_shortcode_assets() {
        error_log('CWST: enqueue_shortcode_assets called');
        
        if ( ! $this->settings['master_enabled'] ) {
            error_log('CWST: Free Gifts system disabled, not enqueuing assets');
            return;
        }
        
        error_log('CWST: Enqueuing CSS: ' . CWST_URL . 'assets/css/cwst-free-gifts.css');
        wp_enqueue_style(
            'cwst-free-gifts-frontend',
            CWST_URL . 'assets/css/cwst-free-gifts.css',
            array(),
            '1.0.0.30'
        );
        
        error_log('CWST: Enqueuing JS: ' . CWST_URL . 'assets/js/cwst-free-gifts-frontend.js');
        wp_enqueue_script(
            'cwst-free-gifts-frontend',
            CWST_URL . 'assets/js/cwst-free-gifts-frontend.js',
            array( 'jquery' ),
            '1.0.0.31',
            true
        );
        
        $localize_data = array(
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'cwst_gifts_frontend_nonce' ),
            'strings' => array(
                'adding_to_cart' => 'Adding to cart...',
                'added_to_cart' => 'Added to cart!',
                'error_adding' => 'Error adding gift to cart',
                'select_gift' => 'Please select a gift first'
            )
        );
        
        error_log('CWST: Localizing script with data');
        wp_localize_script( 'cwst-free-gifts-frontend', 'cwstGiftsFrontend', $localize_data );
        error_log('CWST: Assets fully enqueued');
    }
    
    // ═══════════════════════════════════════════════════════════════════════════
    // CORE METHODS
    // ═══════════════════════════════════════════════════════════════════════════
    
    /**
     * Get manual gift rules that apply to this product
     */
    public function get_manual_gifts( $product_id ) {
        global $wpdb;
        
        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            return array();
        }
        
        // Get product categories
        $product_categories = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
        
        // Query for manual gift rules only (exclude automated)
        $rules = $wpdb->get_results(
            "SELECT * FROM {$this->table_name} 
             WHERE status = 'active' 
             AND (rule_type = 'gift' OR rule_type IS NULL OR rule_type = '')
             ORDER BY id ASC"
        );
        
        $applicable_gifts = array();
        
        foreach ( $rules as $rule ) {
            $target_ids = json_decode( $rule->target_ids, true );
            
            if ( empty( $target_ids ) ) {
                continue;
            }
            
            $is_applicable = false;
            
            if ( 'products' === $rule->target_type ) {
                $is_applicable = in_array( $product_id, $target_ids );
            } elseif ( 'category' === $rule->target_type ) {
                $is_applicable = ! empty( array_intersect( $product_categories, $target_ids ) );
            }
            
            if ( $is_applicable ) {
                $applicable_gifts[] = $rule;
            }
        }
        
        return $applicable_gifts;
    }
    
    /**
     * Get automated gift suggestions for this product
     */
    public function get_automated_gifts( $product_id ) {
        global $wpdb;
        
        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            return array();
        }
        
        // Check if auto gifts are enabled for this product
        $auto_gift_enabled = get_post_meta( $product_id, '_cwst_auto_gift_enabled', true );
        error_log( "CWST: Auto gift enabled for product {$product_id}: " . var_export( $auto_gift_enabled, true ) );
        if ( $auto_gift_enabled !== 'yes' ) {
            error_log( "CWST: Auto gifts disabled for product {$product_id}" );
            return array();
        }
        
        // Try to get cached gift products first
        $cached_gifts = get_transient( "cwst_gift_products_{$product_id}" );
        if ( $cached_gifts !== false ) {
            error_log( "CWST: Found cached gifts for product {$product_id}" );
            // Verify cached products are still valid (in stock, correct prices)
            $valid_cached_gifts = $this->validate_cached_gift_products( $cached_gifts, $product_id );
            if ( $valid_cached_gifts !== false && ! empty( $valid_cached_gifts ) ) {
                error_log( "CWST: Using valid cached gift products for product ID: " . $product_id );
                return $this->format_cached_gifts_as_rules( $valid_cached_gifts, $product_id );
            } else {
                // Cache is invalid or empty, delete it
                delete_transient( "cwst_gift_products_{$product_id}" );
                error_log( "CWST: Cached gift products invalid/empty for product ID: " . $product_id . ", regenerating" );
            }
        } else {
            error_log( "CWST: No cached gifts found for product {$product_id}, generating fresh" );
        }
        
        error_log( "CWST: Generating fresh gifts for product {$product_id}" );
        
        // Generate fresh gift products and cache them
        $gift_products = $this->generate_and_cache_gift_products( $product, $product_id );
        
        if ( empty( $gift_products ) ) {
            error_log( "CWST: No gift products found for product ID: " . $product_id );
            return array();
        }
        
        // Determine max gifts based on product selling price tier (with caching)
        $max_gifts = $this->get_max_gifts_for_product_price( $product->get_price(), $product_id );
        
        if ( $max_gifts <= 0 ) {
            error_log( "CWST: Product price tier allows 0 gifts for product ID: " . $product_id );
            return array();
        }
        
        // Pass ALL generated gifts to the rule, let the frontend handle selection limits
        // Don't pre-limit here - the modal should show all options
        error_log( "CWST: Tier allows {$max_gifts} gifts, but passing ALL " . count($gift_products) . " gifts for user choice" );
        return $this->format_cached_gifts_as_rules( $gift_products, $product_id, $max_gifts );
    }
    
    /**
     * Get products based on priority method
     */
    private function get_products_by_priority_method( $product, $method ) {
        $products = array();
        
        switch ( $method ) {
            case 'upsells':
                $products = $product->get_upsell_ids();
                break;
                
            case 'cross_sells':
                $products = $product->get_cross_sell_ids();
                break;
                
            case 'tags':
                // Get products with same tags
                $product_tags = wp_get_post_terms( $product->get_id(), 'product_tag', array( 'fields' => 'ids' ) );
                if ( ! empty( $product_tags ) ) {
                    $args = array(
                        'post_type'      => 'product',
                        'posts_per_page' => 20, // Limit to avoid performance issues
                        'post__not_in'   => array( $product->get_id() ), // Exclude current product
                        'tax_query'      => array(
                            array(
                                'taxonomy' => 'product_tag',
                                'field'    => 'term_id',
                                'terms'    => $product_tags,
                                'operator' => 'IN',
                            ),
                        ),
                    );
                    $tag_products = get_posts( $args );
                    $products = wp_list_pluck( $tag_products, 'ID' );
                }
                break;
        }
        
        return array_filter( $products ); // Remove any empty values
    }
    
    /**
     * Determine max gifts allowed based on product selling price tier (with caching)
     * @param float $product_price
     * @param int $product_id
     * @return int Maximum number of gifts allowed
     */
    private function get_max_gifts_for_product_price( $product_price, $product_id = null ) {
        $price = floatval( $product_price );
        
        // Try to get cached tier info if product ID is available
        if ( $product_id ) {
            $cached_tier_data = get_transient( "cwst_gift_tier_{$product_id}" );
            if ( $cached_tier_data !== false ) {
                // Check if cached price is still close to current price (within $1 threshold)
                $cached_price = $cached_tier_data['price'];
                $price_difference = abs( $price - $cached_price );
                
                if ( $price_difference <= 1.00 ) {
                    // Price hasn't changed significantly, use cached tier
                    error_log( "CWST: Using cached tier {$cached_tier_data['tier']} for product {$product_id} (price: ${price})" );
                    return intval( $cached_tier_data['max_gifts'] );
                } else {
                    // Price changed significantly, clear cache
                    delete_transient( "cwst_gift_tier_{$product_id}" );
                    error_log( "CWST: Price changed significantly for product {$product_id}, clearing cache" );
                }
            }
        }
        
        // Calculate tier based on current price
        $tier = $this->determine_price_tier( $price );
        
        if ( $tier === 'tier1' ) {
            $max_gifts = get_option( 'cwst_auto_gifts_tier1_max', 1 );
        } elseif ( $tier === 'tier2' ) {
            $max_gifts = get_option( 'cwst_auto_gifts_tier2_max', 2 );
        } else { // tier3
            $max_gifts = get_option( 'cwst_auto_gifts_tier3_max', 3 );
        }
        
        // Cache the tier information for 24 hours if product ID is available
        if ( $product_id ) {
            $tier_data = array(
                'price' => $price,
                'tier' => $tier,
                'max_gifts' => intval( $max_gifts ),
                'cached_at' => time()
            );
            set_transient( "cwst_gift_tier_{$product_id}", $tier_data, 24 * HOUR_IN_SECONDS );
            error_log( "CWST: Cached tier {$tier} for product {$product_id} (price: ${price}, max_gifts: {$max_gifts})" );
        }
        
        return intval( $max_gifts );
    }
    
    /**
     * Get complete tier information for a product including tier name and max gifts
     * @param int $product_id Product ID
     * @return array Tier info array with 'tier', 'max_gifts', 'price' keys
     */
    private function get_product_tier_info( $product_id ) {
        $wc_product = wc_get_product( $product_id );
        $price = $wc_product ? floatval( $wc_product->get_price() ) : 0;
        
        // Try to get cached tier info
        $cached_tier_data = get_transient( "cwst_gift_tier_{$product_id}" );
        if ( $cached_tier_data !== false ) {
            // Check if cached price is still close to current price (within $1 threshold)
            $cached_price = $cached_tier_data['price'];
            $price_difference = abs( $price - $cached_price );
            
            if ( $price_difference <= 1.00 ) {
                // Price hasn't changed significantly, use cached tier
                error_log( "CWST: Using cached tier info for product {$product_id}" );
                return $cached_tier_data;
            } else {
                // Price changed significantly, clear cache
                delete_transient( "cwst_gift_tier_{$product_id}" );
                error_log( "CWST: Price changed significantly for product {$product_id}, clearing tier cache" );
            }
        }
        
        error_log( "CWST: Calculating fresh tier for product {$product_id}" );
        
        // Calculate tier based on current price
        $tier = $this->determine_price_tier( $price );
        
        if ( $tier === 'tier1' ) {
            $max_gifts = get_option( 'cwst_auto_gifts_tier1_max', 1 );
        } elseif ( $tier === 'tier2' ) {
            $max_gifts = get_option( 'cwst_auto_gifts_tier2_max', 2 );
        } else { // tier3
            $max_gifts = get_option( 'cwst_auto_gifts_tier3_max', 3 );
        }
        
        // Build tier info array
        $tier_info = array(
            'price' => $price,
            'tier' => $tier,
            'max_gifts' => intval( $max_gifts ),
            'cached_at' => time()
        );
        
        // Cache the tier information for 24 hours
        set_transient( "cwst_gift_tier_{$product_id}", $tier_info, 24 * HOUR_IN_SECONDS );
        error_log( "CWST: Fresh tier info calculated for product {$product_id}" );
        
        return $tier_info;
    }
    
    /**
     * Generate and cache the 3 cheapest eligible gift products for a main product
     * @param WC_Product $product
     * @param int $product_id
     * @return array Top 3 cheapest eligible gift products
     */
    private function generate_and_cache_gift_products( $product, $product_id ) {
        // Get priority settings
        $primary_priority = get_option( 'cwst_gift_priority', 'upsells' );
        $fallback_order = get_option( 'cwst_gift_priority_fallback', array( 'cross_sells', 'tags' ) );
        
        // Create full priority order
        $full_priority_order = array_merge( array( $primary_priority ), $fallback_order );
        $full_priority_order = array_unique( $full_priority_order );
        
        // Try each priority method in order until we find products
        $related_products = array();
        $priority_method_used = '';
        foreach ( $full_priority_order as $priority_method ) {
            $related_products = $this->get_products_by_priority_method( $product, $priority_method );
            if ( ! empty( $related_products ) ) {
                $priority_method_used = $priority_method;
                error_log( "CWST: Found " . count( $related_products ) . " products using method: " . $priority_method );
                break;
            }
        }
        
        if ( empty( $related_products ) ) {
            // Cache empty result to avoid repeated processing
            set_transient( "cwst_gift_products_{$product_id}", array(), 6 * HOUR_IN_SECONDS );
            error_log( "CWST: No related products found for {$product_id}" );
            return array();
        }
        
        // Find all eligible products (in stock, under cost threshold)
        $cost_threshold = get_option( 'cwst_global_gift_max_cost', 2.00 );
        error_log( "CWST: Retrieved cost threshold from DB: " . var_export($cost_threshold, true) );
        error_log( "CWST: Raw option value: " . var_export(get_option( 'cwst_global_gift_max_cost' ), true) );
        $eligible_products = array();
        
        foreach ( $related_products as $related_id ) {
            $related_product = wc_get_product( $related_id );
            if ( ! $related_product ) {
                continue;
            }
            
            // Skip out-of-stock products
            if ( ! $related_product->is_in_stock() ) {
                error_log( "CWST: Product {$related_id} is out of stock, skipping" );
                continue;
            }
            
            // Check cost price threshold
            $cost_price = $this->get_product_cost_price( $related_product );
            error_log( "CWST: Product {$related_id} cost price: {$cost_price}, threshold: {$cost_threshold}" );
            
            // Allow products with 0 cost price for testing (remove in production)
            if ( $cost_price >= 0 && $cost_price <= $cost_threshold ) {
                $eligible_products[] = array(
                    'id' => $related_id,
                    'cost_price' => $cost_price,
                    'name' => $related_product->get_name(),
                    'stock_status' => $related_product->get_stock_status(),
                    'last_checked' => time()
                );
                error_log( "CWST: Product {$related_id} ({$related_product->get_name()}) added as eligible gift" );
            } else {
                error_log( "CWST: Product {$related_id} failed cost check - cost: {$cost_price}, threshold: {$cost_threshold}" );
            }
        }
        
        // Sort by cost price (cheapest first) and take top 3
        usort( $eligible_products, function( $a, $b ) {
            return $a['cost_price'] <=> $b['cost_price'];
        });
        
        // Get ALL eligible products (don't limit here - let the frontend handle selection limits)
        $all_gifts = $eligible_products;
        
        // Cache the results with metadata
        $cache_data = array(
            'gifts' => $all_gifts,
            'priority_method' => $priority_method_used,
            'cost_threshold' => $cost_threshold,
            'generated_at' => time(),
            'product_price' => $product->get_price()
        );
        
        // Cache for 12 hours (shorter than tier cache since stock can change)
        set_transient( "cwst_gift_products_{$product_id}", $cache_data, 12 * HOUR_IN_SECONDS );
        
        error_log( "CWST: Generated " . count( $all_gifts ) . " gift products for product {$product_id} using {$priority_method_used}" );
        
        return $all_gifts;
    }
    
    /**
     * Validate cached gift products to ensure they're still eligible
     * @param array $cached_data
     * @param int $product_id
     * @return array|false Valid gift products or false if cache is invalid
     */
    private function validate_cached_gift_products( $cached_data, $product_id ) {
        if ( ! isset( $cached_data['gifts'] ) || ! is_array( $cached_data['gifts'] ) ) {
            return false;
        }
        
        $cost_threshold = get_option( 'cwst_global_gift_max_cost', 2.00 );
        
        // Check if cost threshold has changed
        if ( isset( $cached_data['cost_threshold'] ) && $cached_data['cost_threshold'] != $cost_threshold ) {
            error_log( "CWST: Cost threshold changed for product {$product_id}, invalidating cache" );
            return false;
        }
        
        $valid_gifts = array();
        foreach ( $cached_data['gifts'] as $gift_data ) {
            $gift_product = wc_get_product( $gift_data['id'] );
            
            // Check if product still exists and is in stock
            if ( ! $gift_product || ! $gift_product->is_in_stock() ) {
                error_log( "CWST: Gift product {$gift_data['id']} no longer available, invalidating cache" );
                return false;
            }
            
            // Check if cost price hasn't changed significantly
            $current_cost = $this->get_product_cost_price( $gift_product );
            $cached_cost = $gift_data['cost_price'];
            
            if ( abs( $current_cost - $cached_cost ) > 0.50 ) {
                error_log( "CWST: Gift product {$gift_data['id']} cost changed significantly, invalidating cache" );
                return false;
            }
            
            // Update the cached data with current info
            $gift_data['cost_price'] = $current_cost;
            $gift_data['last_checked'] = time();
            $valid_gifts[] = $gift_data;
        }
        
        return $valid_gifts;
    }
    
    /**
     * Format cached gift products as gift rules for return
     * @param array $gift_products
     * @param int $product_id
     * @param int $max_selectable Maximum number of gifts that can be selected (from tier system)
     * @return array Formatted gift rules
     */
    private function format_cached_gifts_as_rules( $gift_products, $product_id, $max_selectable = null ) {
        if ( empty( $gift_products ) ) {
            return array();
        }
        
        // Create a single rule with multiple products instead of multiple rules with single products
        $product_ids = array();
        $product_names = array();
        
        foreach ( $gift_products as $gift_data ) {
            $product_ids[] = $gift_data['id'];
            $product_names[] = $gift_data['name'];
        }
        
        // Use tier limit if provided, otherwise allow all
        $selection_limit = $max_selectable ? $max_selectable : count( $product_ids );
        
        // Create one unified automated gift rule
        $gift_rules = array();
        $gift_rules[] = (object) array(
            'id' => 'auto_multi_' . $product_id,
            'title' => 'Free Automated Gifts (' . count($product_ids) . ' available, choose ' . $selection_limit . ')',
            'gift_products' => json_encode( $product_ids ),
            'target_type' => 'products',
            'target_ids' => json_encode( array( $product_id ) ),
            'status' => 'active',
            'rule_type' => 'automated',
            'selection_limit' => $selection_limit  // Use tier-based limit
        );
        
        error_log( "CWST: Created unified automated rule with " . count($product_ids) . " products (choose {$selection_limit}): " . implode(', ', $product_names) );
        
        return $gift_rules;
    }
    
    /**
     * Get the cost price for a product (works with both CWS and local stock)
     * @param WC_Product $product
     * @return float Cost price in store currency
     */
    private function get_product_cost_price( $product ) {
        if ( ! $product ) {
            return 0.0;
        }
        
        $product_id = $product->get_id();
        error_log( "CWST: Getting cost price for product {$product_id}" );
        
        // Try to get CWS cost price first
        $cws_cost = get_post_meta( $product_id, '_cwst_cost_price', true );
        error_log( "CWST: CWS cost price (_cwst_cost_price): " . var_export($cws_cost, true) );
        if ( $cws_cost && is_numeric( $cws_cost ) ) {
            return floatval( $cws_cost );
        }
        
        // Fallback to WooCommerce cost price (for local stock)
        $wc_cost = get_post_meta( $product_id, '_purchase_price', true );
        error_log( "CWST: WC purchase price (_purchase_price): " . var_export($wc_cost, true) );
        if ( ! $wc_cost ) {
            $wc_cost = get_post_meta( $product_id, '_cost', true );
            error_log( "CWST: WC cost (_cost): " . var_export($wc_cost, true) );
        }
        if ( ! $wc_cost ) {
            $wc_cost = get_post_meta( $product_id, '_cost_price', true );
            error_log( "CWST: WC cost price (_cost_price): " . var_export($wc_cost, true) );
        }
        
        if ( $wc_cost && is_numeric( $wc_cost ) ) {
            return floatval( $wc_cost );
        }
        
        // If no cost price found, return 0 (will be excluded from automated gifts)
        error_log( "CWST: No cost price found for product {$product_id}, returning 0" );
        return 0.0;
    }
    
    /**
     * Filter gift products by cost threshold (applies to all gifts)
     * @param array $gift_product_ids Array of product IDs
     * @return array Filtered array of product IDs that meet cost requirements
     */
    private function filter_gifts_by_cost( $gift_product_ids ) {
        if ( empty( $gift_product_ids ) || ! is_array( $gift_product_ids ) ) {
            return array();
        }
        
        $filtered_gifts = array();
        $max_cost = $this->settings['global_free_threshold'];
        
        foreach ( $gift_product_ids as $product_id ) {
            $product = wc_get_product( $product_id );
            if ( ! $product ) {
                continue;
            }
            
            $cost_price = $this->get_product_cost_price( $product );
            
            // Include gift if cost is within threshold (or 0 if no cost price found)
            if ( $cost_price <= $max_cost ) {
                $filtered_gifts[] = $product_id;
            }
        }
        
        return $filtered_gifts;
    }
    
    /**
     * Legacy method - kept for backward compatibility
     * @deprecated Use get_manual_gifts() instead
     */
    public function get_applicable_gifts( $product_id ) {
        $applicable_gifts = array();
        
        // Check for manual gifts
        $manual_gifts = $this->get_manual_gifts( $product_id );
        if ( ! empty( $manual_gifts ) ) {
            $applicable_gifts = array_merge( $applicable_gifts, $manual_gifts );
        }
        
        // Check for automated gifts
        $automated_gifts = $this->get_automated_gifts( $product_id );
        if ( ! empty( $automated_gifts ) ) {
            $applicable_gifts = array_merge( $applicable_gifts, $automated_gifts );
        }
        
        error_log( "CWST: get_applicable_gifts for product {$product_id}: " . count( $manual_gifts ) . " manual + " . count( $automated_gifts ) . " automated = " . count( $applicable_gifts ) . " total" );
        
        return $applicable_gifts;
    }
    
    /**
     * Monitor price changes and auto-disable gifts
     */
    public function monitor_price_changes() {
        global $wpdb;
        
        // Get all active gift rules
        $rules = $wpdb->get_results(
            "SELECT * FROM {$this->table_name} WHERE status = 'active'"
        );
        
        foreach ( $rules as $rule ) {
            $gift_product_ids = json_decode( $rule->gift_product_ids, true );
            
            foreach ( $gift_product_ids as $product_id ) {
                $this->check_product_price_change( $product_id, $rule->id );
            }
        }
    }
    
    /**
     * Check individual product price change
     */
    private function check_product_price_change( $product_id, $rule_id ) {
        $product = wc_get_product( $product_id );
        
        if ( ! $product ) {
            return;
        }
        
        // Skip local stock products (assuming they have a specific meta key)
        if ( get_post_meta( $product_id, '_cwst_is_local_stock', true ) ) {
            return;
        }
        
        $current_price = (float) $product->get_price();
        $cost_price = $this->get_product_cost_price( $product );
        
        // Disable gift if cost price exceeds Max Gift Cost threshold
        if ( $cost_price > $this->settings['global_free_threshold'] ) {
            global $wpdb;
            $wpdb->update(
                $this->table_name,
                array( 'status' => 'inactive' ),
                array( 'id' => $rule_id ),
                array( '%s' ),
                array( '%d' )
            );
            
            // Log the change
            error_log( "CWST Gifts: Rule {$rule_id} auto-disabled - cost price {$cost_price} exceeds Max Gift Cost threshold {$this->settings['global_free_threshold']} on product {$product_id}" );
        }
    }
    
    /**
     * Get all gift rules (for admin display)
     */
    public function get_all_gift_rules() {
        global $wpdb;
        
        return $wpdb->get_results(
            "SELECT * FROM {$this->table_name} ORDER BY created_date DESC"
        );
    }
    
    /**
     * Get single gift rule
     */
    public function get_gift_rule( $rule_id ) {
        global $wpdb;
        
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$this->table_name} WHERE id = %d",
            $rule_id
        ) );
    }
    
    /**
     * Shortcode for testing gifts display
     * Usage: [cwst_test_gifts product_id="123"]
     */
    public function shortcode_test_gifts( $atts ) {
        $atts = shortcode_atts( array(
            'product_id' => 0,
        ), $atts );
        
        $product_id = intval( $atts['product_id'] );
        
        ob_start();
        
        echo '<div style="border: 2px solid #ff6b6b; padding: 20px; margin: 20px 0; background: #fff;">';
        echo '<h3>🎁 Free Gifts Test Display</h3>';
        
        if ( ! $this->settings['master_enabled'] ) {
            echo '<p style="color: red;">❌ Free Gifts system is DISABLED</p>';
            echo '</div>';
            return ob_get_clean();
        }
        
        echo '<p style="color: green;">✅ Free Gifts system is ENABLED</p>';
        
        if ( $product_id > 0 ) {
            echo '<p>Testing with Product ID: ' . $product_id . '</p>';
            $applicable_gifts = $this->get_applicable_gifts( $product_id );
        } else {
            echo '<p>No product ID specified. Showing first available gift rule.</p>';
            global $wpdb;
            $rules = $wpdb->get_results( "SELECT * FROM {$this->table_name} WHERE status = 'active' LIMIT 1" );
            if ( ! empty( $rules ) ) {
                $applicable_gifts = $rules;
            } else {
                $applicable_gifts = array();
            }
        }
        
        if ( empty( $applicable_gifts ) ) {
            echo '<p style="color: orange;">⚠️ No applicable gifts found.</p>';
            echo '<p>Make sure you have:</p>';
            echo '<ul>';
            echo '<li>Created at least one gift rule</li>';
            echo '<li>Set the rule status to "Active"</li>';
            echo '<li>Added gift products to the rule</li>';
            if ( $product_id > 0 ) {
                echo '<li>Made sure the rule targets include product ID ' . $product_id . '</li>';
            }
            echo '</ul>';
        } else {
            echo '<p style="color: green;">✅ Found ' . count( $applicable_gifts ) . ' applicable gift(s)</p>';
            echo '<div style="border: 1px solid #ddd; padding: 10px; margin: 10px 0;">';
            
            // Temporarily set a global product for testing
            if ( $product_id > 0 ) {
                global $product;
                $original_product = $product;
                $product = wc_get_product( $product_id );
            }
            
            // Display each applicable gift (render_gift_selection expects single gift object)
            foreach ( $applicable_gifts as $gift ) {
                echo '<div style="margin: 10px 0; padding: 10px; border: 1px solid #eee; background: #f9f9f9;">';
                echo '<h4>Gift Rule: ' . esc_html( $gift->title ) . '</h4>';
                $this->render_gift_selection( $gift );
                echo '</div>';
            }
            
            // Restore original product
            if ( $product_id > 0 && isset( $original_product ) ) {
                $product = $original_product;
            }
            
            echo '</div>';
        }
        
        echo '</div>';
        
        return ob_get_clean();
    }

    /**
     * Shortcode for displaying free gifts selector modal
     * Usage: [cwst_free_gifts_selector]
     * 
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    public function shortcode_gift_selector( $atts ) {
        // Force log entry to confirm shortcode execution
        error_log("CWST: SHORTCODE EXECUTION START - " . date('H:i:s') . " - URL: " . $_SERVER['REQUEST_URI']);
        
        // Add error logging
        error_log('CWST: shortcode_gift_selector called');
        
        if ( ! $this->settings['master_enabled'] ) {
            error_log('CWST: Free Gifts system is disabled in settings');
            return '<!-- Free Gifts system is disabled -->';
        }

        error_log('CWST: Free Gifts system is enabled, processing shortcode');

        $atts = shortcode_atts( array(
            'product_id' => 0,
            'button_text' => '', // Will use settings if empty
            'style' => 'default'
        ), $atts );

        $product_id = intval( $atts['product_id'] );
        // Use settings title if no button_text specified
        $button_text = ! empty( $atts['button_text'] ) ? sanitize_text_field( $atts['button_text'] ) : $this->settings['section_title'];
        $style = sanitize_text_field( $atts['style'] );

        ob_start();
        
        // Enqueue frontend assets for shortcode
        error_log('CWST: Enqueuing frontend assets for shortcode');
        $this->enqueue_shortcode_assets();
        error_log('CWST: Assets enqueued successfully');
        
        // Get applicable gifts
        if ( $product_id > 0 ) {
            error_log('CWST: Getting gifts for specific product ID: ' . $product_id);
            $applicable_gifts = $this->get_applicable_gifts( $product_id );
        } else {
            // Try to get current product from global context
            global $product;
            if ( $product && is_a( $product, 'WC_Product' ) ) {
                $product_id = $product->get_id();
                error_log('CWST: Using global product ID: ' . $product_id);
                error_log("CWST: Current page URL: " . $_SERVER['REQUEST_URI']);
                error_log("CWST: Global product name: " . $product->get_name());
                error_log("CWST: Global product price: " . $product->get_price());
                $applicable_gifts = $this->get_applicable_gifts( $product_id );
            } else {
                // No product context - shortcode should not show gifts
                error_log('CWST: No product context found - gifts require product context');
                return '<div class="cwst-no-gifts"><p>Free gifts are only available on product pages.</p></div>';
            }
        }
        
        error_log('CWST: Found ' . count($applicable_gifts) . ' applicable gifts');
        
        if ( empty( $applicable_gifts ) ) {
            return '<div class="cwst-no-gifts"><p>No gifts available at this time.</p></div>';
        }

        // Check tiered gift limits based on product price
        $wc_product = wc_get_product($product_id);
        $product_price = $wc_product ? $wc_product->get_price() : 0;
        
        $tier_info = $this->get_product_tier_info($product_id);
        
        // Limit gifts based on tier
        $max_gifts = $tier_info['max_gifts'];
        
        $this->cwst_log("TIER DEBUG: Product ID: {$product_id}, Price: €{$product_price}, Tier: {$tier_info['tier']}, Max Gifts: {$max_gifts}");
        $this->cwst_log("TIER DEBUG: Applicable gifts before limit: " . count($applicable_gifts));
        
        if (count($applicable_gifts) > $max_gifts) {
            $applicable_gifts = array_slice($applicable_gifts, 0, $max_gifts);
            $this->cwst_log("TIER DEBUG: LIMITED to {$max_gifts} gifts based on tier {$tier_info['tier']}");
        }
        
        $this->cwst_log("TIER DEBUG: Applicable gifts after limit: " . count($applicable_gifts));

        // Get first gift for initial display
        $primary_gift = $applicable_gifts[0];
        $primary_gift_products = $this->get_gift_products( $primary_gift );
        
        // Get selection limit from gift rule
        $selection_limit = isset( $primary_gift->selection_limit ) ? $primary_gift->selection_limit : '1';
        $is_multiple_selection = ( $selection_limit !== '1' && $selection_limit !== 'all' );
        // Calculate limit numbers - use tier-based max_gifts for display limiting
        $limit_number = ( $selection_limit === 'all' ) ? count( $primary_gift_products ) : intval( $selection_limit );
        $tier_limited_display_count = min( $max_gifts, $limit_number, count( $primary_gift_products ) );
        
        $this->cwst_log("Limit calculation - selection_limit: {$selection_limit}, limit_number: {$limit_number}, max_gifts: {$max_gifts}, tier_limited_display_count: {$tier_limited_display_count}");
        
        // Dynamic gift/gifts text replacement
        if ( strpos( $button_text, '{gift}' ) !== false ) {
            $total_available_gifts = count( $primary_gift_products );
            $has_multiple_options = ( $total_available_gifts > 1 ) || ( $limit_number > 1 );
            $gift_text = $has_multiple_options ? 'Gifts' : 'Gift';
            $button_text = str_replace( '{gift}', $gift_text, $button_text );
        }
        
        error_log('CWST: Selection limit: ' . $selection_limit . ', Is multiple: ' . ($is_multiple_selection ? 'Yes' : 'No') . ', Button text: ' . $button_text);
        
        if ( empty( $primary_gift_products ) ) {
            error_log('CWST: No gift products found for primary gift');
            return '<div class="cwst-no-gifts"><p>No gift products available.</p></div>';
        }
        
        // For multiple selection, show tier-limited products on page but keep all available for modal
        $display_products = array();
        if ( $is_multiple_selection ) {
            // Page display: Show only up to tier limit (tier_limited_display_count respects both tier and rule limits)
            // Keep the cheapest-first order from the gift generation process
            $display_products = array_slice( $primary_gift_products, 0, $tier_limited_display_count );
            $this->cwst_log("Multiple selection - showing " . count($display_products) . " cheapest products on page (tier limit: {$tier_limited_display_count}), modal will show all " . count($primary_gift_products) . " options in cheapest-first order");
        } else {
            // Single selection - show first (cheapest) product
            $display_products = array( $primary_gift_products[0] );
        }
        
        error_log('CWST: Display products count: ' . count($display_products));
        
        // Handle display logic - always have products for display now
        if ( ! empty( $display_products ) ) {
            // Build selected gifts array for initial state
            $initial_selected = array();
            foreach ( $display_products as $dp ) {
                $initial_selected[] = $dp->product_id;
            }
            
            // For single selection, get the WC product for display
            if ( ! $is_multiple_selection ) {
                $wc_product = wc_get_product( $display_products[0]->product_id );
                if ( ! $wc_product ) {
                    return '<div class="cwst-no-gifts"><p>Gift product not found.</p></div>';
                }
            } else {
                $wc_product = null; // Will be handled in multi-selection display
            }
        } else {
            return '<div class="cwst-no-gifts"><p>No gift products available.</p></div>';
        }
        
        // Dynamic button text based on selection limit
        $choose_button_text = 'Change Gifts';
        if ( $is_multiple_selection ) {
            $choose_button_text = "Change Gifts";
        } elseif ( count( $primary_gift_products ) > 1 ) {
            $choose_button_text = 'Change Gifts';
        }
        
        // Start building the beautiful gift display
        ob_start();
        ?>
        <div class="cwst-beautiful-gift-display" data-product-id="<?php echo esc_attr( $product_id ); ?>" data-selection-limit="<?php echo esc_attr( $selection_limit ); ?>" data-limit-number="<?php echo esc_attr( $tier_limited_display_count ); ?>" data-max-gifts="<?php echo esc_attr( $max_gifts ); ?>">
            <!-- Beautiful Gift Header -->
            <div class="cwst-gift-header">
                <span class="cwst-gift-icon">🎁</span>
                <h3 class="cwst-gift-title"><?php echo esc_html( $button_text ); ?></h3>
            </div>
            
            <!-- Gift Product Display -->
            <div class="cwst-gift-product-display" id="cwst-primary-gift-display">
                <?php if ( $is_multiple_selection && empty( $display_products ) ): ?>
                    <!-- Multiple Selection - No Initial Products -->
                    <div class="cwst-multiple-gifts-placeholder">
                        <div class="cwst-placeholder-text">
                            <h4 class="cwst-gift-product-name">Select <?php echo $tier_limited_display_count; ?> Free Gifts</h4>
                            <button type="button" class="cwst-choose-different-btn cwst-btn-hidden" onclick="cwstShowGiftModal(<?php echo esc_attr( $product_id ); ?>, this)">
                                <?php echo esc_html( $choose_button_text ); ?>
                            </button>
                        </div>
                    </div>
                <?php elseif ( $is_multiple_selection ): ?>
                    <!-- Multiple Products Display -->
                    <div class="cwst-multiple-gifts-container">
                        <?php foreach ( $display_products as $index => $dp ): 
                            $dp_wc_product = wc_get_product( $dp->product_id );
                            if ( ! $dp_wc_product ) continue;
                        ?>
                            <div class="cwst-gift-thumbnail cwst-multiple-gift-item" data-product-id="<?php echo esc_attr( $dp->product_id ); ?>">
                                <?php echo $dp_wc_product->get_image( array( 80, 120 ) ); ?>
                                <div class="cwst-free-bubble">
                                    <span class="cwst-free-icon">🎁</span>
                                    <span class="cwst-free-text">FREE</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="cwst-gift-details">
                        <h4 class="cwst-gift-product-name"><?php echo sprintf( '%d Free Gifts Selected', count( $display_products ) ); ?></h4>
                        <button type="button" class="cwst-choose-different-btn cwst-btn-hidden" onclick="cwstShowGiftModal(<?php echo esc_attr( $product_id ); ?>, this)">
                            <?php echo esc_html( $choose_button_text ); ?>
                        </button>
                    </div>
                <?php else: ?>
                    <!-- Single Product Display -->
                    <div class="cwst-gift-thumbnail">
                        <?php echo $wc_product->get_image( array( 80, 120 ) ); ?>
                        <div class="cwst-free-bubble">
                            <span class="cwst-free-icon">🎁</span>
                            <span class="cwst-free-text">FREE</span>
                        </div>
                    </div>
                    
                    <div class="cwst-gift-details">
                        <h4 class="cwst-gift-product-name"><?php echo esc_html( $wc_product->get_name() ); ?></h4>
                        <div class="cwst-gift-price">
                            <span class="cwst-original-price"><?php echo $wc_product->get_price_html(); ?></span>
                        </div>
                        
                        <?php if ( count( $applicable_gifts ) > 1 || count( $primary_gift_products ) > 1 ): ?>
                            <button type="button" class="cwst-choose-different-btn cwst-btn-hidden" onclick="cwstShowGiftModal(<?php echo esc_attr( $product_id ); ?>, this)">
                                <?php echo esc_html( $choose_button_text ); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Hidden: Selected Gifts Data -->
            <input type="hidden" class="cwst-selected-gifts" value="<?php echo esc_attr( json_encode( $initial_selected ) ); ?>" />
        </div>
        
        <?php
        // Add modal for multiple gift selection if needed
        if ( count( $applicable_gifts ) > 1 || count( $primary_gift_products ) > 1 ) {
            $this->render_gift_selection_modal( $applicable_gifts, $max_gifts, $tier_limited_display_count );
        }
        
        return ob_get_clean();
        
        return ob_get_clean();
    }

    /**
     * Get gift products for a specific gift rule
     */
    private function get_gift_products( $gift ) {
        // Handle automated gifts (use gift_products) vs manual gifts (use gift_product_ids)
        if ( isset( $gift->rule_type ) && $gift->rule_type === 'automated' ) {
            $gift_products = json_decode( $gift->gift_products, true );
        } else {
            $gift_products = json_decode( $gift->gift_product_ids, true );
        }
        
        if ( empty( $gift_products ) ) {
            return array();
        }
        
        $products = array();
        foreach ( $gift_products as $product_id ) {
            $product_id = intval( $product_id );
            if ( $product_id > 0 ) {
                $products[] = (object) array( 'product_id' => $product_id );
            }
        }
        
        return $products;
    }

    /**
     * Render the gift selection modal for multiple choices
     */
    private function render_gift_selection_modal( $applicable_gifts, $max_gifts = null, $tier_limited_count = null ) {
        if ( empty( $applicable_gifts ) ) return;
        
        $primary_gift = $applicable_gifts[0];
        $selection_limit = isset( $primary_gift->selection_limit ) ? $primary_gift->selection_limit : '1';
        $is_multiple_selection = ( $selection_limit !== '1' && $selection_limit !== 'all' );
        
        // Use tier-limited count if provided, otherwise fall back to rule limit
        if ( $tier_limited_count !== null ) {
            $limit_number = $tier_limited_count;
            $modal_title = "Choose a total of {$limit_number}";
        } else {
            $limit_number = ( $selection_limit === 'all' ) ? 0 : intval( $selection_limit );
            // Modal title based on selection type
            $modal_title = 'Choose Your Free Gift';
            if ( $is_multiple_selection ) {
                $modal_title = "Choose a total of {$limit_number}";
            } elseif ( $selection_limit === 'all' ) {
                $modal_title = 'All Free Gifts Included';
            }
        }
        
        ?>
        <div id="cwst-gift-modal" class="cwst-modal" style="display: none;">
            <div class="cwst-modal-content">
                <div class="cwst-modal-header">
                    <h3><?php echo esc_html( $modal_title ); ?></h3>
                    <div class="cwst-modal-header-buttons">
                        <?php if ( $is_multiple_selection ): ?>
                            <button type="button" class="cwst-choose-different-btn" onclick="cwstConfirmMultipleSelection()" style="background: #27ae60; margin-right: 10px; padding: 8px 16px; font-size: 12px;">
                                Confirm Selection
                            </button>
                        <?php endif; ?>
                        <span class="cwst-modal-close" onclick="cwstCloseGiftModal()">&times;</span>
                    </div>
                </div>
                
                <div class="cwst-modal-body">
                    <?php if ( $is_multiple_selection ): ?>
                        <p style="text-align: center; margin-bottom: 15px; font-size: 13px; color: #666;">
                            Select <?php echo $limit_number; ?> gifts from the options below:
                        </p>
                    <?php elseif ( $selection_limit === 'all' ): ?>
                        <p style="text-align: center; margin-bottom: 15px; font-size: 13px; color: #666;">
                            All gifts below are automatically included with your purchase:
                        </p>
                    <?php endif; ?>
                    
                    <div class="cwst-gift-grid">
                        <?php foreach ( $applicable_gifts as $gift ): ?>
                            <?php $gift_products = $this->get_gift_products( $gift ); ?>
                            <?php foreach ( $gift_products as $gift_product ): ?>
                                <?php 
                                $wc_product = wc_get_product( $gift_product->product_id );
                                if ( ! $wc_product ) continue;
                                ?>
                                <div class="cwst-gift-option" data-product-id="<?php echo esc_attr( $gift_product->product_id ); ?>">
                                    <div class="cwst-gift-option-image">
                                        <?php echo $wc_product->get_image( array( 160, 240 ) ); // Portrait ?>
                                        <div class="cwst-free-bubble-small">FREE</div>
                                        <?php if ( $is_multiple_selection ): ?>
                                            <div class="cwst-selection-checkbox" data-product-id="<?php echo esc_attr( $gift_product->product_id ); ?>"></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="cwst-gift-option-details">
                                        <h5><?php echo esc_html( $wc_product->get_name() ); ?></h5>
                                        <div class="cwst-gift-option-price">
                                            <span class="cwst-crossed-price"><?php echo $wc_product->get_price_html(); ?></span>
                                        </div>
                                        <?php if ( $selection_limit !== 'all' ): ?>
                                            <button type="button" class="cwst-select-gift-btn" onclick="cwstSelectGift(<?php echo esc_attr( $gift_product->product_id ); ?>)">
                                                <?php echo $is_multiple_selection ? 'Select' : 'Select This Gift'; ?>
                                            </button>
                                        <?php else: ?>
                                            <div style="color: #27ae60; font-weight: 600; font-size: 11px;">✓ Included</div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    /**
     * WOODMART THEME: Handle WoodMart's custom AJAX add-to-cart
     * This is critical for WoodMart theme compatibility
     */
    public function handle_woodmart_ajax_cart() {
        error_log('CWST: ===== WOODMART AJAX ADD TO CART DETECTED =====');
        error_log('CWST: WoodMart AJAX action triggered');
        error_log('CWST: POST data: ' . print_r($_POST, true));
        error_log('CWST: Action: ' . $_REQUEST['action']);
        
        // Extract product ID from WoodMart's AJAX request - check multiple possible fields
        $product_id = 0;
        if (isset($_POST['product_id'])) {
            $product_id = intval($_POST['product_id']);
        } elseif (isset($_POST['add-to-cart'])) {
            $product_id = intval($_POST['add-to-cart']);
        } elseif (isset($_POST['product'])) {
            $product_id = intval($_POST['product']);
        }
        
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
        
        error_log('CWST: WoodMart - Product ID: ' . $product_id . ', Quantity: ' . $quantity);
        
        if ($product_id > 0) {
            // Check if this product has gifts enabled
            $auto_gifts_enabled = get_post_meta($product_id, '_cwst_auto_gifts_enabled', true);
            error_log('CWST: WoodMart - Auto gifts enabled: ' . $auto_gifts_enabled);
            
            if ($auto_gifts_enabled === 'yes') {
                // Process gifts for WoodMart theme
                $this->process_woodmart_gifts($product_id, $quantity);
            }
        }
        
        error_log('CWST: ===== END WOODMART AJAX PROCESSING =====');
    }
    
    /**
     * Process gifts specifically for WoodMart theme
     */
    private function process_woodmart_gifts($product_id, $quantity) {
        error_log('CWST: Processing WoodMart gifts for product ' . $product_id);
        
        // Get applicable gifts
        $applicable_gifts = $this->get_applicable_gifts($product_id);
        error_log('CWST: WoodMart - Found ' . count($applicable_gifts) . ' applicable gifts');
        
        if (!empty($applicable_gifts)) {
            // Check if user has selected gifts in session
            $selected_gifts = WC()->session->get('cwst_selected_gifts_' . $product_id);
            error_log('CWST: WoodMart - Selected gifts from session: ' . print_r($selected_gifts, true));
            
            if (!empty($selected_gifts)) {
                // Add gifts to cart using WoodMart's method
                $this->add_gifts_woodmart_compatible($selected_gifts, $product_id, $quantity);
            } else {
                error_log('CWST: WoodMart - No gifts selected, will need manual selection');
            }
        }
    }
    
    /**
     * Add gifts in a WoodMart-compatible way
     */
    private function add_gifts_woodmart_compatible($selected_gifts, $main_product_id, $main_quantity) {
        error_log('CWST: Adding gifts WoodMart-compatible way');
        
        foreach ($selected_gifts as $gift_id => $gift_quantity) {
            $cart_item_data = array(
                'cwst_is_gift' => true,
                'cwst_gift_for_product' => $main_product_id,
                'cwst_woodmart_gift' => true // Mark for WoodMart compatibility
            );
            
            // Use WooCommerce's standard add_to_cart which WoodMart should respect
            $result = WC()->cart->add_to_cart($gift_id, $gift_quantity, 0, array(), $cart_item_data);
            
            if ($result) {
                error_log('CWST: WoodMart - Successfully added gift ' . $gift_id);
            } else {
                error_log('CWST: WoodMart - Failed to add gift ' . $gift_id);
            }
        }
        
        // Clear session
        WC()->session->set('cwst_selected_gifts_' . $main_product_id, null);
    }
    
    /**
     * Debug all AJAX requests to identify WoodMart's actual endpoints
     */
    public function debug_all_ajax_requests() {
        if (defined('DOING_AJAX') && DOING_AJAX) {
            $action = isset($_REQUEST['action']) ? $_REQUEST['action'] : 'unknown';
            
            // Log all cart-related AJAX actions
            if (strpos($action, 'cart') !== false || strpos($action, 'woodmart') !== false || strpos($action, 'add') !== false) {
                error_log('CWST: AJAX REQUEST DETECTED - Action: ' . $action);
                error_log('CWST: POST: ' . print_r($_POST, true));
            }
        }
    }
    
    /**
     * Handle WoodMart cart fragments for AJAX responses
     */
    public function woodmart_cart_fragments($fragments) {
        error_log('CWST: WoodMart cart fragments called');
        return $fragments;
    }

    /**
     * CRITICAL: Main handler for all add-to-cart activity
     * This is the primary method that processes gifts when items are added to cart
     */
    public function handle_add_to_cart( $cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data ) {
        error_log('CWST: ===== CRITICAL ADD TO CART TRIGGERED =====');
        error_log('CWST: handle_add_to_cart called with product_id: ' . $product_id);
        error_log('CWST: Cart item key: ' . $cart_item_key);
        error_log('CWST: Quantity: ' . $quantity);
        error_log('CWST: Variation ID: ' . $variation_id);
        error_log('CWST: Variation data: ' . print_r($variation, true));
        error_log('CWST: Cart item data: ' . print_r($cart_item_data, true));
        
        // Check if this product has gifts enabled
        $auto_gifts_enabled = get_post_meta($product_id, '_cwst_auto_gifts_enabled', true);
        error_log('CWST: Auto gifts enabled for product ' . $product_id . ': ' . $auto_gifts_enabled);
        
        if ($auto_gifts_enabled === 'yes') {
            error_log('CWST: Processing gifts for product ' . $product_id);
            
            // Get applicable gifts for this product
            $applicable_gifts = $this->get_applicable_gifts($product_id);
            error_log('CWST: Found ' . count($applicable_gifts) . ' applicable gifts');
            
            if (!empty($applicable_gifts)) {
                // Check if user has selected gifts in session
                $selected_gifts = WC()->session->get('cwst_selected_gifts_' . $product_id);
                error_log('CWST: Selected gifts from session: ' . print_r($selected_gifts, true));
                
                if (!empty($selected_gifts)) {
                    error_log('CWST: Processing selected gifts for automatic addition');
                    $this->add_selected_gifts_to_cart($selected_gifts, $product_id, $quantity);
                } else {
                    error_log('CWST: No gifts selected in session - gifts will need to be selected via shortcode');
                }
            }
        } else {
            error_log('CWST: Auto gifts not enabled for product ' . $product_id);
        }
        
        error_log('CWST: ===== END ADD TO CART PROCESSING =====');
    }

    /**
     * Add selected gifts to cart
     */
    private function add_selected_gifts_to_cart($selected_gifts, $main_product_id, $main_quantity) {
        error_log('CWST: Adding selected gifts to cart');
        
        foreach ($selected_gifts as $gift_id) {
            $gift_quantity = 1; // Each gift gets quantity 1
            error_log('CWST: Adding gift product ' . $gift_id . ' with quantity ' . $gift_quantity);
            
            $cart_item_data = array(
                'cwst_is_gift' => true,
                'cwst_gift_for_product' => $main_product_id,
                'cwst_gift_quantity_ratio' => $gift_quantity / $main_quantity
            );
            
            $result = WC()->cart->add_to_cart($gift_id, $gift_quantity, 0, array(), $cart_item_data);
            
            if ($result) {
                error_log('CWST: Successfully added gift product ' . $gift_id . ' to cart');
            } else {
                error_log('CWST: Failed to add gift product ' . $gift_id . ' to cart');
            }
        }
        
        // Clear the selected gifts from session
        WC()->session->set('cwst_selected_gifts_' . $main_product_id, null);
        error_log('CWST: Cleared selected gifts from session');
    }

    
    /**
     * Automatically add selected gifts to cart when main product is added
     */
    public function auto_add_gift_to_cart( $cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data ) {
        // Debug log to check if method is being called
        error_log( 'CWST: auto_add_gift_to_cart called for product ' . $product_id );
        error_log( 'CWST: POST data: ' . print_r( $_POST, true ) );
        
        // Check if gift data was passed
        if ( isset( $_POST['cwst_selected_gifts'] ) ) {
            error_log( 'CWST: Found gift data in POST: ' . $_POST['cwst_selected_gifts'] );
            $selected_gifts = json_decode( stripslashes( $_POST['cwst_selected_gifts'] ), true );
            error_log( 'CWST: Decoded gifts: ' . print_r( $selected_gifts, true ) );
        } elseif ( isset( $_POST['cwst_gift_temp_key'] ) ) {
            // Check for transient data as backup
            error_log( 'CWST: Checking transient for gift data: ' . $_POST['cwst_gift_temp_key'] );
            $gift_data = get_transient( $_POST['cwst_gift_temp_key'] );
            if ( $gift_data ) {
                error_log( 'CWST: Found gift data in transient: ' . $gift_data );
                $selected_gifts = json_decode( stripslashes( $gift_data ), true );
                delete_transient( $_POST['cwst_gift_temp_key'] ); // Clean up
            }
        }
        
        if ( isset( $selected_gifts ) ) {
            if ( is_array( $selected_gifts ) && ! empty( $selected_gifts ) ) {
                error_log( 'CWST: Processing ' . count( $selected_gifts ) . ' gifts' );
                foreach ( array_values($selected_gifts) as $gift_product_id ) {
                    $gift_product_id = intval( $gift_product_id );
                    error_log( 'CWST: Adding gift product ID: ' . $gift_product_id );
                    
                    if ( $gift_product_id > 0 ) {
                        // Add gift with special cart item data
                        $result = WC()->cart->add_to_cart( 
                            $gift_product_id, 
                            1, 
                            0, 
                            array(), 
                            array( 
                                'cwst_is_gift' => true,
                                'cwst_main_product' => $product_id,
                                'cwst_price_override' => 0 
                            )
                        );
                        error_log( 'CWST: Gift add result: ' . ( $result ? 'SUCCESS' : 'FAILED' ) );
                    }
                }
            } else {
                error_log( 'CWST: Invalid or empty gifts array' );
            }
        } else {
            error_log( 'CWST: No gift data found in POST' );
        }
    }
    
    /**
     * Handle gift addition for AJAX cart requests
     */
    public function ajax_auto_add_gift_to_cart( $product_id ) {
        error_log( 'CWST: ajax_auto_add_gift_to_cart called for product ' . $product_id );
        error_log( 'CWST: POST data in AJAX handler: ' . print_r( $_POST, true ) );
        
        // Check if gift data was passed
        if ( isset( $_POST['cwst_selected_gifts'] ) ) {
            error_log( 'CWST: Found gift data in AJAX POST: ' . $_POST['cwst_selected_gifts'] );
            $selected_gifts = json_decode( stripslashes( $_POST['cwst_selected_gifts'] ), true );
            error_log( 'CWST: Decoded gifts in AJAX: ' . print_r( $selected_gifts, true ) );
            
            if ( is_array( $selected_gifts ) && ! empty( $selected_gifts ) ) {
                error_log( 'CWST: Processing ' . count( $selected_gifts ) . ' gifts in AJAX' );
                foreach ( array_values($selected_gifts) as $gift_product_id ) {
                    $gift_product_id = intval( $gift_product_id );
                    error_log( 'CWST: Adding gift product ID in AJAX: ' . $gift_product_id );
                    
                    if ( $gift_product_id > 0 ) {
                        // Add gift with special cart item data
                        $result = WC()->cart->add_to_cart( 
                            $gift_product_id, 
                            1, 
                            0, 
                            array(), 
                            array( 
                                'cwst_is_gift' => true,
                                'cwst_main_product' => $product_id,
                                'cwst_price_override' => 0 
                            )
                        );
                        error_log( 'CWST: Gift add result in AJAX: ' . ( $result ? 'SUCCESS' : 'FAILED' ) );
                    }
                }
            } else {
                error_log( 'CWST: Invalid or empty gifts array in AJAX' );
            }
        } else {
            error_log( 'CWST: No gift data found in AJAX POST' );
        }
    }
    
    /**
     * Intercept AJAX add to cart requests to process gifts
     */
    public function intercept_ajax_add_to_cart() {
        error_log( 'CWST: intercept_ajax_add_to_cart called' );
        error_log( 'CWST: POST data in intercept: ' . print_r( $_POST, true ) );
        
        // Check if gift data was passed
        if ( isset( $_POST['cwst_selected_gifts'] ) ) {
            error_log( 'CWST: Found gift data in intercept: ' . $_POST['cwst_selected_gifts'] );
            
            // Store gift data in a transient so we can access it after the main product is added
            $temp_key = 'cwst_gifts_' . uniqid();
            set_transient( $temp_key, $_POST['cwst_selected_gifts'], 60 ); // 1 minute expiry
            
            // Add the temp key to POST data so we can retrieve it later
            $_POST['cwst_gift_temp_key'] = $temp_key;
            
            error_log( 'CWST: Stored gifts in transient: ' . $temp_key );
        } else {
            error_log( 'CWST: No gift data found in intercept' );
        }
        
        // Don't stop the normal WooCommerce process, just let it continue
    }
    
    /**
     * Intercept form-based add to cart (non-AJAX)
     */
    public function intercept_form_add_to_cart( $product_id, $request_data = null ) {
        error_log( 'CWST: intercept_form_add_to_cart called for product ' . $product_id );
        error_log( 'CWST: Request data in form intercept: ' . print_r( $request_data, true ) );
        error_log( 'CWST: POST data in form intercept: ' . print_r( $_POST, true ) );
        
        // Check if gift data was passed
        if ( isset( $_POST['cwst_selected_gifts'] ) ) {
            error_log( 'CWST: Found gift data in form intercept: ' . $_POST['cwst_selected_gifts'] );
            
            // Store gift data in a transient so we can access it after the main product is added
            $temp_key = 'cwst_gifts_' . uniqid();
            set_transient( $temp_key, $_POST['cwst_selected_gifts'], 60 ); // 1 minute expiry
            
            // Add the temp key to POST data so we can retrieve it later
            $_POST['cwst_gift_temp_key'] = $temp_key;
            
            error_log( 'CWST: Stored gifts in form transient: ' . $temp_key );
        } else {
            error_log( 'CWST: No gift data found in form intercept' );
        }
    }
    
    /**
     * Debug all AJAX requests to identify the actual add-to-cart action being used
     */
    public function debug_all_ajax() {
        $action = isset($_REQUEST['action']) ? $_REQUEST['action'] : 'unknown';
        
        // Only log add-to-cart related actions to avoid spam
        if (strpos($action, 'cart') !== false || strpos($action, 'add') !== false) {
            error_log('CWST: AJAX DEBUG - Action: ' . $action);
            error_log('CWST: AJAX DEBUG - POST data: ' . print_r($_POST, true));
            error_log('CWST: AJAX DEBUG - REQUEST data: ' . print_r($_REQUEST, true));
        }
    }
    
    /**
     * Add debug hooks for all possible AJAX actions
     */
    public function add_ajax_debug_hooks() {
        error_log('CWST: add_ajax_debug_hooks() called at ' . date('H:i:s'));
        
        // Common WooCommerce AJAX actions that might be used for add to cart
        $ajax_actions = array(
            'woocommerce_add_to_cart',
            'wc_add_to_cart', 
            'add_to_cart',
            'ajax_add_to_cart',
            'product_add_to_cart',
            'woocommerce_ajax_add_to_cart'
        );
        
        foreach ($ajax_actions as $action) {
            add_action('wp_ajax_' . $action, array($this, 'debug_all_ajax'), 1);
            add_action('wp_ajax_nopriv_' . $action, array($this, 'debug_all_ajax'), 1);
        }
        
        // Add global request debugging
        add_action('wp', array($this, 'debug_all_requests'), 1);
        
        error_log('CWST: Added debug hooks for ' . count($ajax_actions) . ' AJAX actions');
    }
    
    /**
     * Debug all requests to catch any add-to-cart activity
     */
    public function debug_all_requests() {
        error_log('CWST: debug_all_requests() called at ' . date('H:i:s'));
        if (isset($_REQUEST['action']) || isset($_POST['add-to-cart']) || strpos($_SERVER['REQUEST_URI'], 'cart') !== false) {
            error_log('CWST: REQUEST DEBUG - URI: ' . $_SERVER['REQUEST_URI']);
            error_log('CWST: REQUEST DEBUG - Method: ' . $_SERVER['REQUEST_METHOD']);
            if (!empty($_POST)) {
                error_log('CWST: REQUEST DEBUG - POST: ' . print_r($_POST, true));
            }
            if (!empty($_GET)) {
                error_log('CWST: REQUEST DEBUG - GET: ' . print_r($_GET, true));
            }
        }
    }
    
    /**
     * Add gift identification data to cart items
     */
    public function add_gift_cart_item_data( $cart_item_data, $product_id ) {
        // This will be handled by auto_add_gift_to_cart
        return $cart_item_data;
    }
    
    /**
     * Add meta boxes to product edit page
     */
    public function add_product_meta_boxes() {
        add_meta_box(
            'cwst-global-bundle',
            'Global Bundle Settings',
            array( $this, 'global_bundle_meta_box_callback' ),
            'product',
            'side',
            'default'
        );
    }
    
    /**
     * Display global bundle meta box
     */
    public function global_bundle_meta_box_callback( $post ) {
        wp_nonce_field( 'cwst_global_bundle_meta', 'cwst_global_bundle_nonce' );
        
        $enabled = get_post_meta( $post->ID, '_cwst_global_bundle_enabled', true );
        ?>
        <p>
            <label for="cwst_global_bundle_enabled">
                <input type="checkbox" 
                       id="cwst_global_bundle_enabled" 
                       name="cwst_global_bundle_enabled" 
                       value="1" 
                       <?php checked( $enabled, '1' ); ?> />
                Enable Global Bundle
            </label>
        </p>
        <p class="description">
            When enabled, this product will use global bundle settings based on its upsells/cross-sells.
        </p>
        <?php
    }
    
    /**
     * Save product meta data
     */
    public function save_product_meta( $post_id ) {
        // Check if this is a product
        if ( get_post_type( $post_id ) !== 'product' ) {
            return;
        }
        
        // Check nonce
        if ( ! isset( $_POST['cwst_global_bundle_nonce'] ) || 
             ! wp_verify_nonce( $_POST['cwst_global_bundle_nonce'], 'cwst_global_bundle_meta' ) ) {
            return;
        }
        
        // Check user permissions
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        
        // Save global bundle setting
        $enabled = isset( $_POST['cwst_global_bundle_enabled'] ) ? '1' : '';
        update_post_meta( $post_id, '_cwst_global_bundle_enabled', $enabled );
        
        // Save the four toggle settings
        $manual_gift = isset( $_POST['_cwst_manual_gift_enabled'] ) ? 'yes' : '';
        update_post_meta( $post_id, '_cwst_manual_gift_enabled', $manual_gift );
        
        $auto_gift = isset( $_POST['_cwst_auto_gift_enabled'] ) ? 'yes' : '';
        update_post_meta( $post_id, '_cwst_auto_gift_enabled', $auto_gift );
        
        $manual_bundle = isset( $_POST['_cwst_manual_bundle_enabled'] ) ? 'yes' : '';
        update_post_meta( $post_id, '_cwst_manual_bundle_enabled', $manual_bundle );
        
        $auto_bundle = isset( $_POST['_cwst_auto_bundle_enabled'] ) ? 'yes' : '';
        update_post_meta( $post_id, '_cwst_auto_bundle_enabled', $auto_bundle );
    }
    
    /**
     * AJAX handler for searching product tags
     */
    public function ajax_search_tags() {
        if ( ! wp_verify_nonce( $_POST['nonce'], 'cwst_admin_nonce' ) ) {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Invalid nonce' ) ) );
        }
        
        $search = sanitize_text_field( $_POST['search'] );
        
        $tags = get_terms( array(
            'taxonomy' => 'product_tag',
            'search' => $search,
            'number' => 20,
            'hide_empty' => false
        ) );
        
        $results = array();
        foreach ( $tags as $tag ) {
            $results[] = array(
                'id' => $tag->term_id,
                'title' => $tag->name
            );
        }
        
        wp_die( json_encode( array( 'success' => true, 'tags' => $results ) ) );
    }
    
    /**
     * AJAX handler for saving bundle rules
     */
    public function ajax_save_bundle_rule() {
        if ( ! wp_verify_nonce( $_POST['nonce'], 'cwst_admin_nonce' ) ) {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Invalid nonce' ) ) );
        }
        
        $rule_id = intval( $_POST['rule_id'] );
        $title = sanitize_text_field( $_POST['title'] );
        $bundle_products = array_map( 'intval', $_POST['bundle_products'] );
        $bundle_discount = floatval( $_POST['bundle_discount'] );
        $free_product_id = intval( $_POST['free_product_id'] );
        $target_type = sanitize_text_field( $_POST['target_type'] );
        $targets = array_map( 'intval', $_POST['targets'] );
        
        // Validate input
        if ( empty( $title ) || empty( $bundle_products ) || empty( $free_product_id ) || 
             empty( $target_type ) || empty( $targets ) ) {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Missing required fields' ) ) );
        }
        
        if ( $bundle_discount < 5 || $bundle_discount > 50 ) {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Discount must be between 5% and 50%' ) ) );
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'cwst_gift_rules';
        
        $data = array(
            'title' => $title,
            'rule_type' => 'bundle',
            'gift_product_ids' => json_encode( array() ), // Empty for bundles
            'bundle_products' => json_encode( $bundle_products ),
            'bundle_discount' => $bundle_discount,
            'free_product_id' => $free_product_id,
            'target_type' => $target_type,
            'target_ids' => json_encode( $targets ),
            'selection_limit' => 1, // Default for bundles
            'status' => 'active',
            'created_date' => current_time( 'mysql' )
        );
        
        if ( $rule_id > 0 ) {
            // Update existing rule
            unset( $data['created_date'] ); // Don't update creation date
            $result = $wpdb->update( $table_name, $data, array( 'id' => $rule_id ) );
        } else {
            // Insert new rule
            $result = $wpdb->insert( $table_name, $data );
        }
        
        if ( $result !== false ) {
            wp_die( json_encode( array( 'success' => true, 'message' => 'Bundle rule saved successfully' ) ) );
        } else {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Database error: ' . $wpdb->last_error ) ) );
        }
    }
    
    /**
     * AJAX handler for deleting bundle rules
     */
    public function ajax_delete_bundle_rule() {
        if ( ! wp_verify_nonce( $_POST['nonce'], 'cwst_admin_nonce' ) ) {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Invalid nonce' ) ) );
        }
        
        $rule_id = intval( $_POST['rule_id'] );
        
        if ( $rule_id <= 0 ) {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Invalid rule ID' ) ) );
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'cwst_gift_rules';
        
        $result = $wpdb->delete( $table_name, array( 'id' => $rule_id, 'rule_type' => 'bundle' ) );
        
        if ( $result !== false ) {
            wp_die( json_encode( array( 'success' => true, 'message' => 'Bundle rule deleted successfully' ) ) );
        } else {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Failed to delete bundle rule' ) ) );
        }
    }
    
    /**
     * AJAX handler for getting bundle rule data
     */
    public function ajax_get_bundle_rule() {
        if ( ! wp_verify_nonce( $_POST['nonce'], 'cwst_admin_nonce' ) ) {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Invalid nonce' ) ) );
        }
        
        $rule_id = intval( $_POST['rule_id'] );
        
        if ( $rule_id <= 0 ) {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Invalid rule ID' ) ) );
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'cwst_gift_rules';
        
        $rule = $wpdb->get_row( $wpdb->prepare( 
            "SELECT * FROM $table_name WHERE id = %d AND rule_type = 'bundle'", 
            $rule_id 
        ) );
        
        if ( $rule ) {
            wp_die( json_encode( array( 'success' => true, 'rule' => $rule ) ) );
        } else {
            wp_die( json_encode( array( 'success' => false, 'message' => 'Bundle rule not found' ) ) );
        }
    }
    
    /**
     * Invalidate tier cache only when product price changes tier (not every price change)
     * @param mixed $value New price value
     * @param WC_Product $product Product object
     */
    public function invalidate_tier_cache( $value, $product ) {
        if ( ! $product || ! is_object( $product ) ) {
            return;
        }
        
        $product_id = $product->get_id();
        $new_price = floatval( $value );
        
        // Get cached tier info
        $cached_info = $this->get_cached_tier_info( $product_id );
        if ( ! $cached_info ) {
            // No cache exists, nothing to invalidate
            return;
        }
        
        $old_price = $cached_info['price'];
        $old_tier = $this->determine_price_tier( $old_price );
        $new_tier = $this->determine_price_tier( $new_price );
        
        // Only invalidate if the tier actually changed
        if ( $old_tier !== $new_tier ) {
            delete_transient( "cwst_gift_tier_{$product_id}" );
            error_log( "CWST: Invalidated tier cache for product {$product_id} - tier changed from {$old_tier} to {$new_tier} (price: {$old_price} → {$new_price})" );
        } else {
            error_log( "CWST: Price changed for product {$product_id} but tier unchanged ({$new_tier}), keeping cache (price: {$old_price} → {$new_price})" );
        }
    }
    
    /**
     * Determine which price tier a price falls into
     * @param float $price
     * @return string tier identifier
     */
    private function determine_price_tier( $price ) {
        $price = floatval( $price );
        
        if ( $price <= 20.00 ) {
            return 'tier1';
        } elseif ( $price <= 50.00 ) {
            return 'tier2';
        } else {
            return 'tier3';
        }
    }
    
    /**
     * Get cached tier information for frontend (for modal pre-loading)
     * @param int $product_id
     * @return array|false Cached tier data or false if not cached
     */
    public function get_cached_tier_info( $product_id ) {
        return get_transient( "cwst_gift_tier_{$product_id}" );
    }
    
    /**
     * Pre-cache tier information for a product (useful for bulk operations)
     * @param int $product_id
     * @return array|false Tier data or false on failure
     */
    public function pre_cache_tier_info( $product_id ) {
        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            return false;
        }
        
        // This will automatically cache the tier info
        $max_gifts = $this->get_max_gifts_for_product_price( $product->get_price(), $product_id );
        
        return $this->get_cached_tier_info( $product_id );
    }
    
    /**
     * Clear all tier caches (useful when tier settings change)
     */
    public function clear_all_tier_caches() {
        global $wpdb;
        
        // Delete all tier cache transients
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_cwst_gift_tier_%' OR option_name LIKE '_transient_timeout_cwst_gift_tier_%'" );
        
        error_log( "CWST: Cleared all tier caches due to settings change" );
    }
    
    /**
     * Invalidate gift product cache for a specific product
     *
     * @since 1.0.0
     * @param int $product_id The product ID whose relationships changed
     * @param array $related_ids The new relationship IDs
     */
    public function invalidate_gift_product_cache( $product_id, $related_ids ) {
        // Clear all cached gift products since product relationships can affect multiple caches
        $this->clear_all_gift_product_caches();
    }
    
    /**
     * Clear all gift product caches
     *
     * @since 1.0.0
     */
    public function clear_all_gift_product_caches() {
        global $wpdb;
        
        // Clear all gift product caches with our prefix
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
                '_transient_cwst_gift_products_%'
            )
        );
        
        // Also clear timeout transients
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
                '_transient_timeout_cwst_gift_products_%'
            )
        );
        
        error_log( "CWST: Cleared all gift product caches due to relationship/settings change" );
    }
    
    /**
     * Get tier information for frontend JavaScript
     * @return array Tier info for current product or empty array
     */
    private function get_frontend_tier_info() {
        global $product;
        
        if ( ! is_product() || ! $product || ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
            return array();
        }
        
        $product_id = $product->get_id();
        $cached_info = $this->get_cached_tier_info( $product_id );
        
        if ( $cached_info ) {
            return array(
                'product_id' => $product_id,
                'tier' => $cached_info['tier'],
                'max_gifts' => $cached_info['max_gifts'],
                'price' => $cached_info['price'],
                'cached' => true
            );
        }
        
        // If not cached, calculate and cache it
        $tier_info = $this->pre_cache_tier_info( $product_id );
        if ( $tier_info ) {
            return array(
                'product_id' => $product_id,
                'tier' => $tier_info['tier'],
                'max_gifts' => $tier_info['max_gifts'],
                'price' => $tier_info['price'],
                'cached' => false
            );
        }
    }
    
    /**
     * Handle WoodMart AJAX add to cart for auto-gifts
     */
    public function woodmart_auto_add_gifts() {
        error_log("CWST Debug: WoodMart AJAX cart detected");
        
        // Get the product ID from POST data
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        
        if (!$product_id) {
            error_log("CWST Debug: No product ID in WoodMart AJAX");
            return;
        }
        
        error_log("CWST Debug: WoodMart AJAX adding product {$product_id}");
        
        // Check if auto gifts are enabled for this product
        $auto_gifts_enabled = get_post_meta($product_id, '_cwst_auto_gifts_enabled', true);
        error_log("CWST Debug: Auto gifts enabled for product {$product_id}: " . ($auto_gifts_enabled ? 'yes' : 'no'));
        
        if ($auto_gifts_enabled === 'yes') {
            // Get available gifts for this product
            $applicable_gifts = $this->get_applicable_gifts($product_id);
            error_log("CWST Debug: Found " . count($applicable_gifts) . " applicable gifts");
            
            if (!empty($applicable_gifts)) {
                // Add the first available gift automatically
                $first_gift = $applicable_gifts[0];
                if (isset($first_gift['products']) && !empty($first_gift['products'])) {
                    $gift_products = $first_gift['products'];
                    error_log("CWST Debug: Auto-adding gift products: " . print_r($gift_products, true));
                    
                    foreach (array_values($gift_products) as $gift_product_id) {
                        $gift_product_id = intval($gift_product_id);
                        
                        if ($gift_product_id > 0) {
                            error_log("CWST Debug: Auto-adding gift product {$gift_product_id}");
                            
                            WC()->cart->add_to_cart( 
                                $gift_product_id, 
                                1, 
                                0, 
                                array(), 
                                array( 
                                    'cwst_is_gift' => true,
                                    'cwst_main_product' => $product_id,
                                    'cwst_price_override' => 0 
                                )
                            );
                        }
                    }
                }
            }
        } else {
            error_log("CWST Debug: No auto gifts enabled for product {$product_id}");
        }
    }
}