<?php
defined( 'ABSPATH' ) || exit;

/**
 * Add our Settings page as a child of “CW Stock Table”
 */
add_action( 'admin_menu', function() {
    add_submenu_page(
        'cwst-settings',
        'Digital Key Provider Settings',
        'Settings',
        'manage_options',
        'cwst-settings',
        'cwst_settings_page'
    );
});

/**
 * Clear credential validation cache (useful for troubleshooting)
 */
function cwst_clear_validation_cache() {
    delete_transient( 'cwst_live_credentials_valid' );
    delete_transient( 'cwst_sandbox_credentials_valid' );
    delete_transient( 'cwst_token_live' );
    delete_transient( 'cwst_token_sandbox' );
}

/**
 * Validate API credentials after settings save
 */
function cwst_validate_credentials_after_save() {
    // Only validate if we're on the settings page and form was submitted
    if ( ! isset( $_POST['submit'] ) || ! isset( $_POST['option_page'] ) || $_POST['option_page'] !== 'cwst_settings_group' ) {
        return;
    }

    // Check if sandbox mode changed - if so, clear all mode-specific caches
    $old_sandbox = get_option( 'cwst_use_sandbox', false );
    $new_sandbox = isset( $_POST['cwst_use_sandbox'] ) ? 1 : 0;
    
    if ( $old_sandbox != $new_sandbox ) {
        cwse_log( "🔄 Sandbox mode changed from {$old_sandbox} to {$new_sandbox}, clearing mode caches" );
        if ( function_exists( 'cwst_clear_mode_caches' ) ) {
            cwst_clear_mode_caches();
        }
    }

    // Check if cron settings changed and update schedules
    $cron_settings_changed = false;
    $old_hourly = get_option( 'cwst_enable_hourly_cron', 1 );
    $old_daily = get_option( 'cwst_enable_daily_cron', 1 );
    $new_hourly = isset( $_POST['cwst_enable_hourly_cron'] ) ? 1 : 0;
    $new_daily = isset( $_POST['cwst_enable_daily_cron'] ) ? 1 : 0;
    
    if ( $old_hourly != $new_hourly || $old_daily != $new_daily ) {
        $cron_settings_changed = true;
    }

    // Clear any existing validation cache
    delete_transient( 'cwst_live_credentials_valid' );
    delete_transient( 'cwst_sandbox_credentials_valid' );
    delete_transient( 'cwst_token_live' ); // Clear both token caches
    delete_transient( 'cwst_token_sandbox' ); // Clear both token caches
    
    // Validate Live credentials (use saved options since they're already processed)
    $live_id = get_option( 'cwst_client_id' );
    $live_secret = get_option( 'cwst_client_secret' );
    if ( $live_id && $live_secret ) {
        $live_valid = cwst_test_api_credentials( $live_id, $live_secret, false );
        set_transient( 'cwst_live_credentials_valid', $live_valid ? 'valid' : 'invalid', 300 ); // 5 minutes cache
    } elseif ( $live_id || $live_secret ) {
        // If only one field is filled, mark as invalid
        set_transient( 'cwst_live_credentials_valid', 'invalid', 300 );
    }
    
    // Validate Sandbox credentials  
    $sandbox_id = get_option( 'cwst_sandbox_client' );
    $sandbox_secret = get_option( 'cwst_sandbox_secret' );
    if ( $sandbox_id && $sandbox_secret ) {
        $sandbox_valid = cwst_test_api_credentials( $sandbox_id, $sandbox_secret, true );
        set_transient( 'cwst_sandbox_credentials_valid', $sandbox_valid ? 'valid' : 'invalid', 300 ); // 5 minutes cache
    } elseif ( $sandbox_id || $sandbox_secret ) {
        // If only one field is filled, mark as invalid
        set_transient( 'cwst_sandbox_credentials_valid', 'invalid', 300 );
    }
    
    // Update cron schedules if cron settings changed
    if ( $cron_settings_changed && function_exists( 'cwst_update_cron_schedules' ) ) {
        cwst_update_cron_schedules();
    }
}
add_action( 'admin_init', 'cwst_validate_credentials_after_save', 20 ); // Late priority after options are processed

/**
 * Test API credentials by attempting token retrieval
 */
function cwst_test_api_credentials( $client_id, $client_secret, $is_sandbox = false ) {
    $base_url = $is_sandbox 
        ? 'https://sandbox.codeswholesale.com' 
        : 'https://api.codeswholesale.com';
    
    $url = $base_url . '/oauth/token';
    $response = wp_remote_post( $url, [
        'body'    => [
            'grant_type'    => 'client_credentials',
            'client_id'     => $client_id,
            'client_secret' => $client_secret,
        ],
        'timeout' => 10,
        'sslverify' => true,
    ] );

    if ( is_wp_error( $response ) ) {
        return false;
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );
    return ! empty( $body['access_token'] );
}

/**
 * Section callback functions for beautiful headers
 */
function cwst_api_section_callback() {
    echo '<div style="background: linear-gradient(135deg, #e8f0fe 0%, #f8f9fa 100%); border-left: 4px solid #1a73e8; padding: 12px 16px; margin: 15px 0; border-radius: 0 6px 6px 0;">';
    echo '<p style="margin: 0; color: #5f6368; font-size: 14px;"><strong class="cwst-icon-lock">Connect to Digital Key Provider API</strong> - Enter your Live and Sandbox credentials below.</p>';
    echo '</div>';
}

function cwst_features_section_callback() {
    echo '<div style="background: linear-gradient(135deg, #e8f5e8 0%, #f8f9fa 100%); border-left: 4px solid #34a853; padding: 12px 16px; margin: 15px 0; border-radius: 0 6px 6px 0;">';
    echo '<p style="margin: 0; color: #5f6368; font-size: 14px;"><strong class="cwst-icon-gear">Plugin Features</strong> - Configure key delivery and order automation settings.</p>';
    echo '</div>';
}

function cwst_currency_section_callback() {
    echo '<div style="background: linear-gradient(135deg, #fef7e0 0%, #f8f9fa 100%); border-left: 4px solid #fbbc04; padding: 12px 16px; margin: 15px 0; border-radius: 0 6px 6px 0;">';
    echo '<p style="margin: 0; color: #5f6368; font-size: 14px;"><strong class="cwst-icon-currency">Currency Settings</strong> - Configure EUR to store currency conversion.</p>';
    echo '</div>';
}

function cwst_modal_design_section_callback() {
    echo '<div style="background: linear-gradient(135deg, #f3e8ff 0%, #f8f9fa 100%); border-left: 4px solid #9c27b0; padding: 12px 16px; margin: 15px 0; border-radius: 0 6px 6px 0;">';
    echo '<p style="margin: 0; color: #5f6368; font-size: 14px;"><strong class="cwst-icon-design">Success Modal Design</strong> - Choose the visual theme for your key delivery modal.</p>';
    echo '</div>';
}

function cwst_logging_section_callback() {
    echo '<div style="background: linear-gradient(135deg, #e8f5e8 0%, #f8f9fa 100%); border-left: 4px solid #4caf50; padding: 12px 16px; margin: 15px 0; border-radius: 0 6px 6px 0;">';
    echo '<p style="margin: 0; color: #5f6368; font-size: 14px;"><strong class="cwst-icon-logs">🔍 Logging Controls</strong> - Enable or disable specific types of logging to control what gets recorded in your WordPress error logs.</p>';
    echo '</div>';
}

/**
 * Get validation status display HTML
 */
function cwst_get_validation_status_html( $type ) {
    $status = get_transient( "cwst_{$type}_credentials_valid" );
    
    if ( $status === 'valid' ) {
        return ' <span class="cwst-validation-status cwst-valid cwst-icon-check">Valid</span>';
    } elseif ( $status === 'invalid' ) {
        return ' <span class="cwst-validation-status cwst-invalid cwst-icon-cross">Invalid</span>';
    }
    
    return ' <span class="cwst-validation-status cwst-pending cwst-icon-clock">Save to validate</span>';
}

/**
 * Register plugin settings and fields
 */
function cwst_register_settings() {
    register_setting( 'cwst_settings_group', 'cwst_client_id' );
    register_setting( 'cwst_settings_group', 'cwst_client_secret' );

    register_setting( 'cwst_settings_group', 'cwst_use_sandbox', [
        'type'              => 'boolean',
        'sanitize_callback' => 'absint',
        'default'           => 0,
    ] );
    register_setting( 'cwst_settings_group', 'cwst_sandbox_client' );
    register_setting( 'cwst_settings_group', 'cwst_sandbox_secret' );

    register_setting( 'cwst_settings_group', 'cwst_auto_complete_orders', [
        'type'              => 'boolean',
        'sanitize_callback' => 'absint',
        'default'           => 0,
    ] );

    register_setting( 'cwst_settings_group', 'cwst_enable_key_delivery', [
        'type'              => 'boolean',
        'sanitize_callback' => 'absint',
        'default'           => 1,
    ] );

    // New Feature Toggle Settings
    register_setting( 'cwst_settings_group', 'cwst_enable_gifting', [
        'type'              => 'boolean',
        'sanitize_callback' => 'absint',
        'default'           => 1,
    ] );

    register_setting( 'cwst_settings_group', 'cwst_enable_modal_keys', [
        'type'              => 'boolean',
        'sanitize_callback' => 'absint',
        'default'           => 1,
    ] );

    register_setting( 'cwst_settings_group', 'cwst_enable_styled_modals', [
        'type'              => 'boolean',
        'sanitize_callback' => 'absint',
        'default'           => 1,
    ] );

    register_setting( 'cwst_settings_group', 'cwst_enable_hourly_cron', [
        'type'              => 'boolean',
        'sanitize_callback' => 'absint',
        'default'           => 1,
    ] );

    register_setting( 'cwst_settings_group', 'cwst_enable_daily_cron', [
        'type'              => 'boolean',
        'sanitize_callback' => 'absint',
        'default'           => 1,
    ] );

    // Local Stock Management Settings
    register_setting( 'cwst_settings_group', 'cwst_enable_local_stock', [
        'type'              => 'boolean',
        'sanitize_callback' => 'absint',
        'default'           => 0,
    ] );

    register_setting( 'cwst_settings_group', 'cwst_enable_stock_fallback', [
        'type'              => 'boolean',
        'sanitize_callback' => 'absint',
        'default'           => 1,
    ] );

    register_setting( 'cwst_settings_group', 'cwst_rate_method', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => 'manual',
    ] );
    register_setting( 'cwst_settings_group', 'cwst_manual_rate', [
        'type'              => 'number',
        'sanitize_callback' => 'floatval',
        'default'           => 1.0,
    ] );
    register_setting( 'cwst_settings_group', 'cwst_rate_api_key', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
    ] );

    register_setting( 'cwst_settings_group', 'cwst_modal_design', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => 'cyberpunk',
    ] );

    // Logging Settings
    register_setting( 'cwst_settings_group', 'cwst_enable_api_logging', [
        'type' => 'boolean',
        'default' => 1
    ] );
    register_setting( 'cwst_settings_group', 'cwst_enable_cron_logging', [
        'type' => 'boolean',
        'default' => 1
    ] );
    register_setting( 'cwst_settings_group', 'cwst_enable_gift_logging', [
        'type' => 'boolean',
        'default' => 1
    ] );
    register_setting( 'cwst_settings_group', 'cwst_enable_error_logging', [
        'type' => 'boolean',
        'default' => 1
    ] );

    add_settings_section( 'cwst_main', 'API Credentials', 'cwst_api_section_callback', 'cwst-settings' );
    add_settings_section( 'cwst_features', 'Feature Settings', 'cwst_features_section_callback', 'cwst-settings' );
    add_settings_section( 'cwst_currency', 'Currency Conversion', 'cwst_currency_section_callback', 'cwst-settings' );
    add_settings_section( 'cwst_modal_design', 'Success Modal Design', 'cwst_modal_design_section_callback', 'cwst-settings' );
    add_settings_section( 'cwst_logging', 'Logging', 'cwst_logging_section_callback', 'cwst-settings' );

    // Live credentials
    add_settings_field( 'cwst_client_id', 'Live Client ID', function() {
        $value = esc_attr( get_option( 'cwst_client_id' ) );
        $status = cwst_get_validation_status_html( 'live' );
        echo '<input type="text" name="cwst_client_id" value="' . $value . '" class="regular-text" />' . $status;
    }, 'cwst-settings', 'cwst_main' );

    add_settings_field( 'cwst_client_secret', 'Live Client Secret', function() {
        $value = esc_attr( get_option( 'cwst_client_secret' ) );
        $status = cwst_get_validation_status_html( 'live' );
        echo '<input type="password" name="cwst_client_secret" value="' . $value . '" class="regular-text" />' . $status;
        echo '<button type="button" id="cwst-test-live" class="button cwst-test-btn" onclick="testCredentials(\'live\')">Test</button>';
        echo '<span id="cwst-live-result" class="cwst-test-result"></span>';
    }, 'cwst-settings', 'cwst_main' );

    add_settings_field( 'cwst_use_sandbox', 'Enable Sandbox Mode', function() {
        $checked = get_option( 'cwst_use_sandbox', 0 ) ? 'checked' : '';
        echo '<label><input type="checkbox" name="cwst_use_sandbox" value="1" ' . $checked . ' /> Use the sandbox environment</label>';
    }, 'cwst-settings', 'cwst_main' );

    add_settings_field( 'cwst_sandbox_client', 'Sandbox Client ID', function() {
        $value = esc_attr( get_option( 'cwst_sandbox_client' ) );
        $status = cwst_get_validation_status_html( 'sandbox' );
        echo '<input type="text" name="cwst_sandbox_client" value="' . $value . '" class="regular-text" />' . $status;
    }, 'cwst-settings', 'cwst_main' );

    add_settings_field( 'cwst_sandbox_secret', 'Sandbox Client Secret', function() {
        $value = esc_attr( get_option( 'cwst_sandbox_secret' ) );
        $status = cwst_get_validation_status_html( 'sandbox' );
        echo '<input type="password" name="cwst_sandbox_secret" value="' . $value . '" class="regular-text" />' . $status;
        echo '<button type="button" id="cwst-test-sandbox" class="button cwst-test-btn" onclick="testCredentials(\'sandbox\')">Test</button>';
        echo '<span id="cwst-sandbox-result" class="cwst-test-result"></span>';
    }, 'cwst-settings', 'cwst_main' );

    add_settings_field( 'cwst_auto_complete_orders', 'Auto-complete Paid Orders', function() {
        $enabled = get_option( 'cwst_auto_complete_orders', 0 );
        echo '<label><input type="checkbox" name="cwst_auto_complete_orders" value="1" '
             . checked( 1, $enabled, false )
             . ' /> When enabled, orders move from Processing → Completed automatically</label>';
        echo '<p class="description">Triggers key delivery only after successful payment.</p>';
    }, 'cwst-settings', 'cwst_features' );

    add_settings_field( 'cwst_enable_key_delivery', 'Enable Key Delivery', function() {
        $enabled = get_option( 'cwst_enable_key_delivery', 1 );
        echo '<label><input type="checkbox" name="cwst_enable_key_delivery" value="1" '
             . checked( 1, $enabled, false )
             . ' /> When enabled, reserve & deliver keys via CWS API.</label>';
        echo '<p class="description">When unchecked, orders use default WooCommerce flow.</p>';
    }, 'cwst-settings', 'cwst_features' );

    // New Feature Toggle Settings
    add_settings_field( 'cwst_enable_gifting', 'Enable Gifting System', function() {
        $enabled = get_option( 'cwst_enable_gifting', 1 );
        echo '<label><input type="checkbox" name="cwst_enable_gifting" value="1" '
             . checked( 1, $enabled, false )
             . ' /> Enable Gift It button, gift image creation, and all gifting features.</label>';
        echo '<p class="description">Disabling removes all gifting functionality from modals and prevents gift image generation.</p>';
    }, 'cwst-settings', 'cwst_features' );

    add_settings_field( 'cwst_enable_modal_keys', 'Enable Modal Keys Display', function() {
        $enabled = get_option( 'cwst_enable_modal_keys', 1 );
        echo '<label><input type="checkbox" name="cwst_enable_modal_keys" value="1" '
             . checked( 1, $enabled, false )
             . ' /> Display keys/codes in modals on Thank You page.</label>';
        echo '<p class="description">When disabled, keys are only available via email. Also disables gifting system.</p>';
    }, 'cwst-settings', 'cwst_features' );

    add_settings_field( 'cwst_enable_styled_modals', 'Enable Styled Modals', function() {
        $enabled = get_option( 'cwst_enable_styled_modals', 1 );
        echo '<label><input type="checkbox" name="cwst_enable_styled_modals" value="1" '
             . checked( 1, $enabled, false )
             . ' /> Use custom styled modals with themes.</label>';
        echo '<p class="description">When disabled, uses simple fallback modals or standard WooCommerce checkout flow.</p>';
    }, 'cwst-settings', 'cwst_features' );

    add_settings_field( 'cwst_enable_hourly_cron', 'Enable Hourly Refresh Cron', function() {
        $enabled = get_option( 'cwst_enable_hourly_cron', 1 );
        echo '<label><input type="checkbox" name="cwst_enable_hourly_cron" value="1" '
             . checked( 1, $enabled, false )
             . ' /> Run automated hourly product refresh.</label>';
        echo '<p class="description">Fast hourly refresh that processes all products in ~10 minutes.</p>';
    }, 'cwst-settings', 'cwst_features' );

    add_settings_field( 'cwst_enable_daily_cron', 'Enable Daily Refresh Cron', function() {
        $enabled = get_option( 'cwst_enable_daily_cron', 1 );
        echo '<label><input type="checkbox" name="cwst_enable_daily_cron" value="1" '
             . checked( 1, $enabled, false )
             . ' /> Run automated daily comprehensive refresh.</label>';
        echo '<p class="description">Thorough daily refresh at 3:30 AM that completes in ~15 minutes with detailed checking.</p>';
    }, 'cwst-settings', 'cwst_features' );

    // Local Stock Management Fields
    add_settings_field( 'cwst_enable_local_stock', 'Enable Local Stock System', function() {
        $enabled = get_option( 'cwst_enable_local_stock', 0 );
        echo '<label><input type="checkbox" name="cwst_enable_local_stock" value="1" '
             . checked( 1, $enabled, false )
             . ' /> Enable local key inventory management.</label>';
        echo '<p class="description">Allows storing and managing game keys locally alongside CodesWholesale stock.</p>';
    }, 'cwst-settings', 'cwst_features' );

    add_settings_field( 'cwst_enable_stock_fallback', 'Enable Stock Fallback', function() {
        $enabled = get_option( 'cwst_enable_stock_fallback', 1 );
        echo '<label><input type="checkbox" name="cwst_enable_stock_fallback" value="1" '
             . checked( 1, $enabled, false )
             . ' /> Automatically fallback when preferred stock unavailable.</label>';
        echo '<p class="description">When a product\'s preferred stock (local/CWS) runs out, try the other source.</p>';
    }, 'cwst-settings', 'cwst_features' );

    add_settings_field( 'cwst_rate_method', 'Currency Conversion Method', function() {
        $m = get_option( 'cwst_rate_method', 'manual' );
        echo '<select name="cwst_rate_method">'
           . '<option value="manual" ' . selected( $m, 'manual', false ) . '>Manual multiplier</option>'
           . '<option value="host" ' . selected( $m, 'host', false ) . '>exchangerate.host (free)</option>'
           . '<option value="era" ' . selected( $m, 'era', false ) . '>ExchangeRate-API.com</option>'
           . '</select>'
           . '<p class="description">Choose how to convert EUR → store currency.</p>';
    }, 'cwst-settings', 'cwst_currency' );

    add_settings_field( 'cwst_manual_rate', 'Manual EUR→Store Rate', function() {
        $r = get_option( 'cwst_manual_rate', 1.0 );
        echo '<input type="number" step="0.0001" name="cwst_manual_rate" value="' . esc_attr( $r ) . '" class="small-text" />';
    }, 'cwst-settings', 'cwst_currency' );

    add_settings_field( 'cwst_rate_api_key', 'ExchangeRate-API.com Key', function() {
        $k = get_option( 'cwst_rate_api_key', '' );
        echo '<input type="text" name="cwst_rate_api_key" value="' . esc_attr( $k ) . '" class="regular-text" />';
        echo '<p class="description">Required only for ExchangeRate-API.com.</p>';
    }, 'cwst-settings', 'cwst_currency' );

    // Modal Design Selection Field
    add_settings_field( 'cwst_modal_design', 'Choose Design', 'cwst_modal_design_field_callback', 'cwst-settings', 'cwst_modal_design' );

    // Logging Settings Fields
    add_settings_field( 'cwst_enable_api_logging', 'Enable API Logging', function() {
        $enabled = get_option( 'cwst_enable_api_logging', 1 );
        echo '<input type="checkbox" name="cwst_enable_api_logging" value="1" '
             . checked( 1, $enabled, false )
             . ' /> Log API operations (token requests, product fetching, orders)';
    }, 'cwst-settings', 'cwst_logging' );

    add_settings_field( 'cwst_enable_cron_logging', 'Enable Cron Logging', function() {
        $enabled = get_option( 'cwst_enable_cron_logging', 1 );
        echo '<input type="checkbox" name="cwst_enable_cron_logging" value="1" '
             . checked( 1, $enabled, false )
             . ' /> Log cron operations (price sync, batch processing)';
    }, 'cwst-settings', 'cwst_logging' );

    add_settings_field( 'cwst_enable_gift_logging', 'Enable Gift Logging', function() {
        $enabled = get_option( 'cwst_enable_gift_logging', 1 );
        echo '<input type="checkbox" name="cwst_enable_gift_logging" value="1" '
             . checked( 1, $enabled, false )
             . ' /> Log gift certificate generation and processing';
    }, 'cwst-settings', 'cwst_logging' );

    add_settings_field( 'cwst_enable_error_logging', 'Enable Error Logging', function() {
        $enabled = get_option( 'cwst_enable_error_logging', 1 );
        echo '<input type="checkbox" name="cwst_enable_error_logging" value="1" '
             . checked( 1, $enabled, false )
             . ' /> Log errors and warnings (always recommended)';
    }, 'cwst-settings', 'cwst_logging' );
}
add_action( 'admin_init', 'cwst_register_settings' );

/**
 * Show admin notice after credentials validation
 */
function cwst_show_validation_notices() {
    $screen = get_current_screen();
    if ( $screen->id !== 'cw-stock-table_page_cwst-settings' ) {
        return;
    }
    
    $live_status = get_transient( 'cwst_live_credentials_valid' );
    $sandbox_status = get_transient( 'cwst_sandbox_credentials_valid' );
    
    if ( $live_status === 'valid' || $sandbox_status === 'valid' ) {
        echo '<div class="notice notice-success is-dismissible cwst-auto-dismiss"><p><strong>✓ API Credentials Validated Successfully!</strong></p></div>';
    } elseif ( $live_status === 'invalid' || $sandbox_status === 'invalid' ) {
        echo '<div class="notice notice-error is-dismissible cwst-auto-dismiss"><p><strong>✗ Some API credentials are invalid.</strong> Please check your Client ID and Secret values.</p></div>';
    }
}
add_action( 'admin_notices', 'cwst_show_validation_notices' );

/**
 * Handle manual credential testing via AJAX
 */
function cwst_ajax_test_credentials() {
    check_ajax_referer( 'cwst_test_credentials', 'nonce' );
    
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Unauthorized' );
    }
    
    $type = sanitize_text_field( $_POST['type'] ?? '' );
    $client_id = sanitize_text_field( $_POST['client_id'] ?? '' );
    $client_secret = sanitize_text_field( $_POST['client_secret'] ?? '' );
    
    if ( ! $client_id || ! $client_secret ) {
        wp_send_json_error( 'Missing credentials' );
    }
    
    $is_sandbox = ( $type === 'sandbox' );
    $valid = cwst_test_api_credentials( $client_id, $client_secret, $is_sandbox );
    
    // Cache the result
    set_transient( "cwst_{$type}_credentials_valid", $valid ? 'valid' : 'invalid', 300 );
    
    wp_send_json_success( [
        'valid' => $valid,
        'message' => $valid ? 'Credentials are valid!' : 'Invalid credentials - check your Client ID and Secret'
    ] );
}
add_action( 'wp_ajax_cwst_test_credentials', 'cwst_ajax_test_credentials' );

/**
 * Generate design thumbnail preview
 */
function cwst_generate_design_thumbnail($design_key, $design) {
    // Check if actual screenshot exists
    $plugin_url = plugin_dir_url(__FILE__);
    $screenshot_path = $plugin_url . '../assets/screenshots/' . $design_key . '-thumbnail.png';
    
    // For now, create a styled preview card that represents each design
    $previews = array(
        'cyberpunk' => '
            <div style="background: linear-gradient(135deg, #111 0%, #222 100%); border: 2px solid #00ffff; padding: 20px; border-radius: 4px; color: #00ffff; font-family: monospace; text-align: center; min-height: 120px; display: flex; flex-direction: column; justify-content: center;">
                <div style="color: #ff0080; font-size: 14px; font-weight: bold; margin-bottom: 8px;">🚀 GAME KEY DELIVERED</div>
                <div style="border: 1px solid #00ffff; padding: 8px; margin: 5px 0; background: rgba(0,255,255,0.1); font-size: 11px;">
                    <div style="color: #fff;">DEMO-GAME-KEY-12345</div>
                </div>
                <div style="color: #888; font-size: 9px; margin-top: 5px;">NEON CYBERPUNK THEME</div>
            </div>',
        'military' => '
            <div style="background: linear-gradient(135deg, #2d4a22 0%, #1a2e14 100%); border: 3px solid #d4af37; padding: 20px; border-radius: 4px; color: #d4af37; font-family: \'Courier New\', monospace; text-align: center; min-height: 120px; display: flex; flex-direction: column; justify-content: center;">
                <div style="color: #ff6b35; font-size: 14px; font-weight: bold; margin-bottom: 8px;">🎖️ MISSION COMPLETE</div>
                <div style="border: 2px solid #8b4513; padding: 8px; margin: 5px 0; background: rgba(139,69,19,0.2); font-size: 11px;">
                    <div style="color: #fff;">DEMO-GAME-KEY-12345</div>
                </div>
                <div style="color: #888; font-size: 9px; margin-top: 5px;">TACTICAL MILITARY THEME</div>
            </div>',
        'retro' => '
            <div style="background: linear-gradient(135deg, #2d1b69 0%, #0f0f23 100%); border: 4px solid #ff6b35; padding: 20px; border-radius: 4px; color: #4ecdc4; font-family: \'Courier New\', monospace; text-align: center; min-height: 120px; display: flex; flex-direction: column; justify-content: center;">
                <div style="color: #f7931e; font-size: 14px; font-weight: bold; margin-bottom: 8px; text-shadow: 1px 1px 0px #ff6b35;">🕹️ LEVEL COMPLETE!</div>
                <div style="border: 3px solid #4ecdc4; padding: 8px; margin: 5px 0; background: rgba(78,205,196,0.1); font-size: 11px;">
                    <div style="color: #fff;">DEMO-GAME-KEY-12345</div>
                </div>
                <div style="color: #888; font-size: 9px; margin-top: 5px;">8-BIT ARCADE THEME</div>
            </div>',
        'minimal' => '
            <div style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.2); border-radius: 16px; padding: 20px; color: #333; text-align: center; min-height: 120px; display: flex; flex-direction: column; justify-content: center; box-shadow: 0 10px 20px rgba(0,0,0,0.1);">
                <div style="color: #667eea; font-size: 14px; font-weight: 300; margin-bottom: 8px;">✨ Key Delivered</div>
                <div style="background: rgba(102,126,234,0.1); border: 1px solid rgba(102,126,234,0.2); border-radius: 8px; padding: 8px; margin: 5px 0; font-size: 11px;">
                    <div style="color: #667eea; font-family: monospace;">DEMO-GAME-KEY-12345</div>
                </div>
                <div style="color: #999; font-size: 9px; margin-top: 5px;">GLASSMORPHISM THEME</div>
            </div>',
        'dark-gaming' => '
            <div style="background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%); border: 2px solid #00ff88; border-radius: 6px; padding: 20px; color: #fff; text-align: center; min-height: 120px; display: flex; flex-direction: column; justify-content: center;">
                <div style="color: #00ff88; font-size: 14px; font-weight: bold; margin-bottom: 8px;">🎮 Game Key Ready</div>
                <div style="background: rgba(0,255,136,0.1); border: 1px solid #00ff88; border-radius: 4px; padding: 8px; margin: 5px 0; font-size: 11px;">
                    <div style="color: #00ff88; font-family: \'Courier New\', monospace;">DEMO-GAME-KEY-12345</div>
                </div>
                <div style="color: #888; font-size: 9px; margin-top: 5px;">DARK GAMING THEME</div>
            </div>'
    );
    
    return isset($previews[$design_key]) ? $previews[$design_key] : '<div style="padding: 40px; text-align: center; color: #666;">Preview not available</div>';
}

/**
 * Modal Design Field Callback
 */
function cwst_modal_design_field_callback() {
    // Check if modal manager file exists before including
    $modal_manager_file = plugin_dir_path(__FILE__) . '../includes/class-cwst-modal-manager.php';
    
    if (!class_exists('CWST_Modal_Manager') && file_exists($modal_manager_file)) {
        require_once $modal_manager_file;
    }
    
    // If modal manager is not available, show a simple fallback
    if (!class_exists('CWST_Modal_Manager')) {
        echo '<p><em>Modal design selection is currently unavailable. Please ensure all plugin files are uploaded correctly.</em></p>';
        echo '<input type="hidden" name="cwst_modal_design" value="retro" />';
        return;
    }
    
    $modal_manager = CWST_Modal_Manager::get_instance();
    $designs = $modal_manager->get_modal_designs();
    $selected = get_option('cwst_modal_design', 'cyberpunk');
    
    echo '<div class="cwst-modal-selector" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin: 20px 0;">';
    
    foreach ($designs as $design_key => $design) {
        $checked = checked($selected, $design_key, false);
        $is_selected = $selected === $design_key;
        $border_style = $is_selected ? 'border: 3px solid #0073aa; box-shadow: 0 0 0 1px #0073aa;' : 'border: 2px solid #ddd;';
        
        echo '<label class="cwst-design-option" style="' . $border_style . ' border-radius: 12px; padding: 0; cursor: pointer; transition: all 0.3s ease; background: #fff; overflow: hidden; position: relative;" data-design="' . esc_attr($design_key) . '">';
        
        // Header with radio button and title
        echo '<div style="padding: 15px 15px 10px 15px; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-bottom: 1px solid #dee2e6;">';
        echo '<div style="display: flex; align-items: center; gap: 10px;">';
        echo '<input type="radio" name="cwst_modal_design" value="' . esc_attr($design_key) . '" ' . $checked . ' style="margin: 0;" />';
        echo '<strong style="color: #495057; font-size: 16px;">' . esc_html($design['name']) . '</strong>';
        echo '</div>';
        echo '<p style="margin: 5px 0 0 30px; color: #6c757d; font-size: 13px;">' . esc_html($design['description']) . '</p>';
        echo '</div>';
        
        // Thumbnail placeholder area
        echo '<div style="padding: 20px; text-align: center; min-height: 160px; display: flex; align-items: center; justify-content: center; background: #f8f9fa;">';
        
        // Generate design-specific preview thumbnails
        $thumbnail_html = cwst_generate_design_thumbnail($design_key, $design);
        echo $thumbnail_html;
        
        echo '</div>';
        
        // Color palette indicator
        echo '<div style="padding: 10px 15px; background: #fff; border-top: 1px solid #dee2e6;">';
        echo '<div style="display: flex; gap: 6px; align-items: center;">';
        echo '<span style="font-size: 12px; color: #6c757d; margin-right: 8px;">Colors:</span>';
        foreach ($design['colors'] as $color) {
            echo '<div style="width: 20px; height: 20px; border-radius: 50%; background: ' . esc_attr($color) . '; border: 2px solid #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.2);"></div>';
        }
        echo '</div>';
        echo '</div>';
        
        echo '</label>';
    }
    
    echo '</div>';
    echo '<p class="description">Select a visual theme for the success modal that appears after key delivery.</p>';
    
    // Add simple JavaScript for selection styling
    echo '<script>
    document.addEventListener("DOMContentLoaded", function() {
        // Update border color when selection changes
        document.querySelectorAll(\'input[name="cwst_modal_design"]\').forEach(input => {
            input.addEventListener("change", function() {
                document.querySelectorAll(".cwst-design-option").forEach(label => {
                    label.style.borderColor = "#ddd";
                    label.style.boxShadow = "none";
                });
                if (this.checked) {
                    this.closest(".cwst-design-option").style.borderColor = "#0073aa";
                    this.closest(".cwst-design-option").style.boxShadow = "0 0 0 1px #0073aa";
                }
            });
        });
        
        // Set initial selection styling
        const checkedInput = document.querySelector(\'input[name="cwst_modal_design"]:checked\');
        if (checkedInput) {
            checkedInput.dispatchEvent(new Event("change"));
        }
    });
    </script>';
}

/**
 * Render the stripped-down settings page
 */
function cwst_settings_page() {
    // Display local stock test results if requested
    if ( isset( $_GET['cwst_test_local_stock'] ) && current_user_can( 'manage_options' ) ) {
        $results = array();
        
        // Test 1: Check system status
        $results[] = "🔧 Local Stock Enabled: " . ( function_exists('cwst_is_local_stock_enabled') && cwst_is_local_stock_enabled() ? 'YES' : 'NO' );
        $results[] = "🔧 Stock Fallback Enabled: " . ( function_exists('cwst_is_stock_fallback_enabled') && cwst_is_stock_fallback_enabled() ? 'YES' : 'NO' );
        
        // Test 2: Check database table
        global $wpdb;
        $table_name = $wpdb->prefix . 'cwst_local_keys';
        $table_exists = $wpdb->get_var( "SHOW TABLES LIKE '$table_name'" ) === $table_name;
        $results[] = "📊 Database Table: " . ( $table_exists ? 'EXISTS' : 'MISSING' );
        
        if ( $table_exists ) {
            $count = $wpdb->get_var( "SELECT COUNT(*) FROM $table_name" );
            $results[] = "🔢 Total Local Keys: " . $count;
            
            // Show table structure
            $columns = $wpdb->get_results( "DESCRIBE $table_name" );
            $results[] = "📋 Table Columns: " . count( $columns );
        }
        
        // Test 3: Test core functions
        $function_tests = array(
            'cwst_is_local_stock_enabled' => function_exists('cwst_is_local_stock_enabled'),
            'cwst_get_local_stock_count' => function_exists('cwst_get_local_stock_count'),
            'cwst_get_available_local_key' => function_exists('cwst_get_available_local_key'),
            'cwst_mark_local_key_delivered' => function_exists('cwst_mark_local_key_delivered'),
            'cwst_add_local_keys' => function_exists('cwst_add_local_keys'),
        );
        
        $loaded_functions = array_filter( $function_tests );
        $results[] = "✅ Core Functions Loaded: " . count( $loaded_functions ) . "/" . count( $function_tests );
        
        echo '<div class="notice notice-info is-dismissible" style="margin: 20px 0;">';
        echo '<h3>🧪 Local Stock System - Test Results</h3>';
        foreach ( $results as $result ) {
            echo '<p>' . esc_html( $result ) . '</p>';
        }
        echo '<p><strong>✅ Step 1: Database Foundation - ' . ( $table_exists ? 'COMPLETE' : 'NEEDS PLUGIN REACTIVATION' ) . '</strong></p>';
        if ( ! $table_exists ) {
            echo '<p style="color: #d93025;"><strong>⚠️ Please deactivate and reactivate the plugin to create the database table.</strong></p>';
        }
        echo '</div>';
    }
    
    ?>
    <div class="wrap" style="margin-top:0;">
        <h1 style="margin-top:0;">Digital Key Provider Plugin Settings</h1>
        
        <style>
        /* Main container styling matching associations page */
        .cwst-settings-container {
            max-width: 1200px;
        }
        
        /* Credentials section styling */
        .cwst-credentials-section {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border: 1px solid #e1e5e9;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .cwst-credentials-section::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #1a73e8, #34a853, #fbbc04, #ea4335);
        }
        .cwst-credentials-section:hover {
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
            transform: translateY(-1px);
        }
        .cwst-credentials-section h3 {
            color: #1a73e8;
            font-size: 18px;
            font-weight: 600;
            margin-top: 0 !important;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        /* Form styling */
        .form-table th {
            color: #5f6368;
            font-weight: 500;
            padding: 12px 0;
            width: 180px;
            font-size: 14px;
        }
        .form-table td {
            padding: 12px 0;
        }
        .form-table input[type="text"],
        .form-table input[type="password"],
        .form-table input[type="number"],
        .form-table select {
            border: 1px solid #e8eaed;
            border-radius: 4px;
            padding: 8px 12px;
            font-size: 14px;
            transition: all 0.2s ease;
        }
        .form-table input[type="text"]:focus,
        .form-table input[type="password"]:focus,
        .form-table input[type="number"]:focus,
        .form-table select:focus {
            border-color: #1a73e8;
            box-shadow: 0 0 0 1px rgba(26, 115, 232, 0.1);
            outline: none;
        }
        
        /* Validation status styling */
        .cwst-validation-status {
            margin-left: 12px;
            font-weight: 600;
            font-size: 14px;
            padding: 4px 8px;
            border-radius: 4px;
            display: inline-block;
        }
        .cwst-valid { 
            color: #137333;
            background-color: #e6f4ea;
        }
        .cwst-invalid { 
            color: #d93025;
            background-color: #fce8e6;
        }
        .cwst-pending {
            color: #8f5a00;
            background-color: #fef7e0;
        }
        
        /* Test button styling */
        .cwst-test-btn {
            margin-left: 12px;
            vertical-align: middle;
            background: linear-gradient(135deg, #34a853 0%, #2d8a47 100%);
            border: none;
            border-radius: 5px;
            padding: 6px 12px;
            color: white;
            font-weight: 500;
            font-size: 12px;
            box-shadow: 0 1px 3px rgba(52, 168, 83, 0.3);
            transition: all 0.2s ease;
            cursor: pointer;
        }
        .cwst-test-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(52, 168, 83, 0.4);
        }
        .cwst-test-btn:disabled {
            opacity: 0.6;
            transform: none;
            cursor: not-allowed;
        }
        .cwst-test-result {
            margin-left: 12px;
            font-weight: 600;
        }
        
        /* Save button styling */
        .button-primary {
            background: linear-gradient(135deg, #1a73e8 0%, #1557b0 100%) !important;
            border: none !important;
            border-radius: 5px !important;
            padding: 10px 20px !important;
            font-weight: 500 !important;
            font-size: 14px !important;
            box-shadow: 0 1px 3px rgba(26, 115, 232, 0.3) !important;
            transition: all 0.2s ease !important;
        }
        .button-primary:hover {
            transform: translateY(-1px) !important;
            box-shadow: 0 2px 4px rgba(26, 115, 232, 0.4) !important;
        }
        
        /* Checkbox styling */
        input[type="checkbox"] {
            transform: scale(1.1);
            margin-right: 8px;
        }
        
        /* Description styling */
        .description {
            color: #5f6368;
            font-size: 13px;
            margin-top: 5px;
        }
        
        /* Help section styling */
        .cwst-help-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e8f0fe 100%);
            border: 1px solid #dadce0;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .cwst-help-section::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, #1a73e8, #34a853, #fbbc04, #ea4335);
        }
        .cwst-help-section:hover {
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
            transform: translateY(-1px);
        }
        .cwst-help-section h3 {
            color: #1a73e8;
            font-size: 16px;
            font-weight: 600;
            margin-top: 0 !important;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .cwst-help-section ul {
            margin: 10px 0;
            padding-left: 20px;
        }
        .cwst-help-section li {
            margin-bottom: 8px;
            color: #5f6368;
        }
        
        /* Auto-dismiss notice animation */
        .cwst-auto-dismiss {
            animation: slideIn 0.3s ease-out;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Icon Classes - CSS Content Approach for Consistent Display */
        .cwst-icon-lock::before {
            content: "🔐";
            margin-right: 6px;
        }
        .cwst-icon-gear::before {
            content: "⚙️";
            margin-right: 6px;
        }
        .cwst-icon-currency::before {
            content: "💱";
            margin-right: 6px;
        }
        .cwst-icon-check::before {
            content: "✓";
            margin-right: 4px;
        }
        .cwst-icon-cross::before {
            content: "✗";
            margin-right: 4px;
        }
        .cwst-icon-clock::before {
            content: "⏳";
            margin-right: 4px;
        }
        </style>
        
        <script>
        function testCredentials(type) {
            const clientField = document.querySelector(`[name="cwst_${type === 'live' ? 'client_id' : 'sandbox_client'}"]`);
            const secretField = document.querySelector(`[name="cwst_${type === 'live' ? 'client_secret' : 'sandbox_secret'}"]`);
            const resultSpan = document.querySelector(`#cwst-${type}-result`);
            const button = document.querySelector(`#cwst-test-${type}`);
            
            if (!clientField.value || !secretField.value) {
                alert('Please enter both Client ID and Client Secret');
                return;
            }
            
            button.disabled = true;
            button.textContent = 'Testing...';
            resultSpan.innerHTML = '';
            
            const formData = new FormData();
            formData.append('action', 'cwst_test_credentials');
            formData.append('nonce', '<?php echo wp_create_nonce( 'cwst_test_credentials' ); ?>');
            formData.append('type', type);
            formData.append('client_id', clientField.value);
            formData.append('client_secret', secretField.value);
            
            fetch('<?php echo admin_url( 'admin-ajax.php' ); ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                button.disabled = false;
                button.textContent = 'Test';
                
                if (data.success) {
                    resultSpan.innerHTML = data.data.valid 
                        ? '<span class="cwst-valid">✓ Valid</span>'
                        : '<span class="cwst-invalid">✗ Invalid</span>';
                } else {
                    resultSpan.innerHTML = '<span class="cwst-invalid">✗ Error</span>';
                }
            })
            .catch(error => {
                button.disabled = false;
                button.textContent = 'Test';
                resultSpan.innerHTML = '<span class="cwst-invalid">✗ Error</span>';
            });
        }
        
        // Auto-dismiss notices after 4 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const notices = document.querySelectorAll('.notice.cwst-auto-dismiss');
            notices.forEach(notice => {
                setTimeout(() => {
                    notice.style.transition = 'opacity 0.3s ease-out';
                    notice.style.opacity = '0';
                    setTimeout(() => notice.remove(), 300);
                }, 4000);
            });
        });
        </script>
        
        <div class="cwst-settings-container">
            <div class="cwst-credentials-section">
                <h3 class="cwst-icon-lock">API Configuration</h3>
                <form method="post" action="options.php">
                    <?php
                    settings_fields( 'cwst_settings_group' );
                    do_settings_sections( 'cwst-settings' );
                    submit_button( 'Save Settings' );
                    ?>
                </form>
            </div>
            
            <div class="cwst-help-section">
                <h3>� How Validation Works</h3>
                <p><strong>Two Ways to Test Your Credentials:</strong></p>
                <ul>
                    <li><strong>Test Button:</strong> Click "Test" next to any credential pair for instant validation</li>
                    <li><strong>Save Settings:</strong> All credentials are validated automatically when you save</li>
                </ul>
                <p><strong>Status Indicators:</strong></p>
                <ul>
                    <li><span class="cwst-valid">✓ Valid</span> = Credentials work correctly</li>
                    <li><span class="cwst-invalid">✗ Invalid</span> = Check your Client ID and Secret</li>
                    <li><span class="cwst-pending">⏳ Save to validate</span> = Enter credentials and test or save</li>
                </ul>
                <p><em>Validation results are cached for 5 minutes to avoid repeated API calls.</em></p>
            </div>
        </div>
    </div>
    <?php
}