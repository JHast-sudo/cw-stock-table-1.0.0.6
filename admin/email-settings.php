<?php
/**
 * Enhanced Email Settings for CW Stock Table
 * Add email delivery and visual configuration options
 */

// Add email configuration settings to the existing settings sections
add_action('admin_init', 'cwst_register_email_admin_settings');

function cwst_register_email_admin_settings() {
    // Email delivery type setting
    register_setting('cwst_settings_group', 'cwst_email_delivery_type', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => 'upsells',
    ]);
    
    // Show download links setting
    register_setting('cwst_settings_group', 'cwst_show_download_links', [
        'type' => 'boolean',
        'sanitize_callback' => 'absint',
        'default' => 1,
    ]);
    
    // Email design setting
    register_setting('cwst_settings_group', 'cwst_email_design', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => 'v2',
    ]);
    
    // Social Media Settings
    register_setting('cwst_settings_group', 'cwst_social_show_x', [
        'type' => 'boolean',
        'sanitize_callback' => 'absint',
        'default' => 0,
    ]);
    
    register_setting('cwst_settings_group', 'cwst_social_show_facebook', [
        'type' => 'boolean',
        'sanitize_callback' => 'absint',
        'default' => 0,
    ]);
    
    register_setting('cwst_settings_group', 'cwst_social_show_instagram', [
        'type' => 'boolean',
        'sanitize_callback' => 'absint',
        'default' => 0,
    ]);
    
    register_setting('cwst_settings_group', 'cwst_social_show_whatsapp', [
        'type' => 'boolean',
        'sanitize_callback' => 'absint',
        'default' => 0,
    ]);
    
    register_setting('cwst_settings_group', 'cwst_social_show_tiktok', [
        'type' => 'boolean',
        'sanitize_callback' => 'absint',
        'default' => 0,
    ]);
    
    register_setting('cwst_settings_group', 'cwst_social_x_url', [
        'type' => 'string',
        'sanitize_callback' => 'esc_url_raw',
        'default' => '',
    ]);
    
    register_setting('cwst_settings_group', 'cwst_social_facebook_url', [
        'type' => 'string',
        'sanitize_callback' => 'esc_url_raw',
        'default' => '',
    ]);
    
    register_setting('cwst_settings_group', 'cwst_social_instagram_url', [
        'type' => 'string',
        'sanitize_callback' => 'esc_url_raw',
        'default' => '',
    ]);
    
    register_setting('cwst_settings_group', 'cwst_social_whatsapp_url', [
        'type' => 'string',
        'sanitize_callback' => 'esc_url_raw',
        'default' => '',
    ]);
    
    register_setting('cwst_settings_group', 'cwst_social_tiktok_url', [
        'type' => 'string',
        'sanitize_callback' => 'esc_url_raw',
        'default' => '',
    ]);

    // Add new email section
    add_settings_section('cwst_email', 'Email Configuration', 'cwst_email_section_callback', 'cwst-settings');
    
    // Add new social media section
    add_settings_section('cwst_social', 'Social Media Links', 'cwst_social_section_callback', 'cwst-settings');

    // Email delivery type field
    add_settings_field('cwst_email_delivery_type', 'Recommendation Type', function() {
        $current = get_option('cwst_email_delivery_type', 'upsells');
        echo '<select name="cwst_email_delivery_type" style="min-width: 200px;">';
        echo '<option value="upsells"' . selected($current, 'upsells', false) . '>Upsells (Primary)</option>';
        echo '<option value="cross_sells"' . selected($current, 'cross_sells', false) . '>Cross-sells (Primary)</option>';
        echo '</select>';
        echo '<p class="description">Choose which product recommendations to show first. Falls back to the other type if empty, then similar tagged products.</p>';
    }, 'cwst-settings', 'cwst_email');

    // Show download links field
    add_settings_field('cwst_show_download_links', 'Show Download Links', function() {
        $enabled = get_option('cwst_show_download_links', 1);
        echo '<label><input type="checkbox" name="cwst_show_download_links" value="1" ' . checked(1, $enabled, false) . ' /> Show "How To Download" links under each key</label>';
        echo '<p class="description">When enabled, adds download instruction links below activation keys.</p>';
    }, 'cwst-settings', 'cwst_email');

    // Email design version field
    add_settings_field('cwst_email_design', 'Email Template', function() {
        $current = get_option('cwst_email_design', 'v2');
        echo '<select name="cwst_email_design" style="min-width: 200px;">';
        echo '<option value="v1"' . selected($current, 'v1', false) . '>Classic Template</option>';
        echo '<option value="v2"' . selected($current, 'v2', false) . '>Gaming Pro Template (Recommended)</option>';
        echo '</select>';
        echo '<p class="description">Choose email template design. Gaming Pro offers better visual appeal and deliverability.</p>';
    }, 'cwst-settings', 'cwst_email');
    
    // Social Media Fields
    add_settings_field('cwst_social_x', 'X (Twitter)', function() {
        $enabled = get_option('cwst_social_show_x', 0);
        $url = get_option('cwst_social_x_url', '');
        echo '<div style="display: flex; gap: 10px; align-items: center; margin-bottom: 8px;">';
        echo '<label><input type="checkbox" name="cwst_social_show_x" value="1" ' . checked(1, $enabled, false) . ' /> Show in emails</label>';
        echo '</div>';
        echo '<input type="url" name="cwst_social_x_url" value="' . esc_attr($url) . '" placeholder="https://x.com/yourusername" style="width: 300px;" />';
        echo '<p class="description">Enter your X (Twitter) profile URL</p>';
    }, 'cwst-settings', 'cwst_social');
    
    add_settings_field('cwst_social_facebook', 'Facebook', function() {
        $enabled = get_option('cwst_social_show_facebook', 0);
        $url = get_option('cwst_social_facebook_url', '');
        echo '<div style="display: flex; gap: 10px; align-items: center; margin-bottom: 8px;">';
        echo '<label><input type="checkbox" name="cwst_social_show_facebook" value="1" ' . checked(1, $enabled, false) . ' /> Show in emails</label>';
        echo '</div>';
        echo '<input type="url" name="cwst_social_facebook_url" value="' . esc_attr($url) . '" placeholder="https://facebook.com/yourpage" style="width: 300px;" />';
        echo '<p class="description">Enter your Facebook page URL</p>';
    }, 'cwst-settings', 'cwst_social');
    
    add_settings_field('cwst_social_instagram', 'Instagram', function() {
        $enabled = get_option('cwst_social_show_instagram', 0);
        $url = get_option('cwst_social_instagram_url', '');
        echo '<div style="display: flex; gap: 10px; align-items: center; margin-bottom: 8px;">';
        echo '<label><input type="checkbox" name="cwst_social_show_instagram" value="1" ' . checked(1, $enabled, false) . ' /> Show in emails</label>';
        echo '</div>';
        echo '<input type="url" name="cwst_social_instagram_url" value="' . esc_attr($url) . '" placeholder="https://instagram.com/yourusername" style="width: 300px;" />';
        echo '<p class="description">Enter your Instagram profile URL</p>';
    }, 'cwst-settings', 'cwst_social');
    
    add_settings_field('cwst_social_whatsapp', 'WhatsApp', function() {
        $enabled = get_option('cwst_social_show_whatsapp', 0);
        $url = get_option('cwst_social_whatsapp_url', '');
        echo '<div style="display: flex; gap: 10px; align-items: center; margin-bottom: 8px;">';
        echo '<label><input type="checkbox" name="cwst_social_show_whatsapp" value="1" ' . checked(1, $enabled, false) . ' /> Show in emails</label>';
        echo '</div>';
        echo '<input type="url" name="cwst_social_whatsapp_url" value="' . esc_attr($url) . '" placeholder="https://wa.me/yourphonenumber" style="width: 300px;" />';
        echo '<p class="description">Enter your WhatsApp contact URL (wa.me link)</p>';
    }, 'cwst-settings', 'cwst_social');
    
    add_settings_field('cwst_social_tiktok', 'TikTok', function() {
        $enabled = get_option('cwst_social_show_tiktok', 0);
        $url = get_option('cwst_social_tiktok_url', '');
        echo '<div style="display: flex; gap: 10px; align-items: center; margin-bottom: 8px;">';
        echo '<label><input type="checkbox" name="cwst_social_show_tiktok" value="1" ' . checked(1, $enabled, false) . ' /> Show in emails</label>';
        echo '</div>';
        echo '<input type="url" name="cwst_social_tiktok_url" value="' . esc_attr($url) . '" placeholder="https://tiktok.com/@yourusername" style="width: 300px;" />';
        echo '<p class="description">Enter your TikTok profile URL</p>';
    }, 'cwst-settings', 'cwst_social');
}

function cwst_email_section_callback() {
    echo '<div style="background: linear-gradient(135deg, #e8f0fe 0%, #f3e8ff 100%); border-left: 4px solid #9c27b0; padding: 12px 16px; margin: 15px 0; border-radius: 0 6px 6px 0;">';
    echo '<p style="margin: 0; color: #5f6368; font-size: 14px;"><strong class="cwst-icon-email">📧 Email Delivery</strong> - Configure how key delivery emails look and behave.</p>';
    echo '</div>';
}

function cwst_social_section_callback() {
    echo '<div style="background: linear-gradient(135deg, #e8f5e8 0%, #f0f8ff 100%); border-left: 4px solid #4caf50; padding: 12px 16px; margin: 15px 0; border-radius: 0 6px 6px 0;">';
    echo '<p style="margin: 0; color: #5f6368; font-size: 14px;"><strong class="cwst-icon-social">🌐 Social Media</strong> - Add social media links to your email footer for customer engagement.</p>';
    echo '</div>';
}
