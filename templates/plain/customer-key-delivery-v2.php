<?php
/**
 * Gaming-Focused Plain Text Email Template v2.0
 * Enhanced readability with gaming personality
 */

if (!defined('ABSPATH')) exit;

echo $email_heading . "\n\n";

echo "🎮 Game On, " . $order->get_billing_first_name() . "!\n";
echo "Your order #" . $order->get_order_number() . " is complete and your keys are ready.\n\n";

echo "=" . str_repeat("=", 50) . "\n";
echo "YOUR ACTIVATION KEYS\n";
echo "=" . str_repeat("=", 50) . "\n\n";

foreach ($order->get_items() as $item) {
    $keys = $item->get_meta('Digital Product Keys', true);
    if (!$keys) continue;
    
    echo "🎯 " . strtoupper($item->get_name());
    if ($item->get_quantity() > 1) {
        echo " (Quantity: " . $item->get_quantity() . ")";
    }
    echo "\n";
    echo str_repeat("-", 40) . "\n";
    
    // Handle multiple keys
    if (is_array($keys)) {
        if (count($keys) > 1) {
            echo "🔑 ACTIVATION KEYS (" . count($keys) . "):\n";
            foreach ($keys as $index => $key) {
                echo "Key " . ($index + 1) . ": " . $key . "\n";
            }
        } else {
            echo "🔑 ACTIVATION KEY:\n";
            echo $keys[0] . "\n";
        }
    } else {
        // Handle both single key and multiple keys as string
        $formatted_keys_text = cwst_format_keys_as_numbered_list($keys, 'text');
        if (!empty($formatted_keys_text)) {
            // Check if numbering was applied (multiple keys) or not (single key)
            if (strpos($formatted_keys_text, 'Key 1:') !== false) {
                // Multiple keys with numbering
                $key_lines = explode("\n", $formatted_keys_text);
                echo "🔑 ACTIVATION KEYS (" . count($key_lines) . "):\n";
                echo $formatted_keys_text . "\n";
            } else {
                // Single key without numbering
                echo "🔑 ACTIVATION KEY:\n";
                echo $formatted_keys_text . "\n";
            }
        }
    }
    echo "\n";
    
    // Add download link note
    $show_how_to_download = get_option('cwst_show_download_links', true);
    if ($show_how_to_download) {
        echo "📥 Download Instructions: [Contact support for detailed instructions]\n\n";
    }
}

// Enhanced Cross-sell/Upsell Logic (same as HTML version)
$email_delivery_type = get_option('cwst_email_delivery_type', 'upsells');
$first_item = current($order->get_items());
$first_product = $first_item ? wc_get_product($first_item->get_product_id()) : null;

$recommended_products = [];

if ($first_product) {
    // Primary delivery type from settings
    if ($email_delivery_type === 'upsells') {
        $recommended_products = $first_product->get_upsell_ids();
    } elseif ($email_delivery_type === 'cross_sells') {
        $recommended_products = $first_product->get_cross_sell_ids();
    }
    
    // Fallback logic
    if (empty($recommended_products)) {
        $fallback_type = ($email_delivery_type === 'upsells') ? 'cross_sells' : 'upsells';
        $recommended_products = ($fallback_type === 'upsells') 
            ? $first_product->get_upsell_ids() 
            : $first_product->get_cross_sell_ids();
    }
    
    // Second fallback: similar tags
    if (empty($recommended_products)) {
        $product_tags = wp_get_post_terms($first_product->get_id(), 'product_tag', ['fields' => 'ids']);
        if (!empty($product_tags)) {
            $similar_products = wc_get_products([
                'tag' => $product_tags,
                'limit' => 4,
                'exclude' => [$first_product->get_id()],
                'status' => 'publish'
            ]);
            $recommended_products = wp_list_pluck($similar_products, 'id');
        }
    }
}

if (!empty($recommended_products)) {
    $recommended_products = array_slice($recommended_products, 0, 4);
    
    echo "\n" . str_repeat("=", 50) . "\n";
    echo "🥳 LEVEL UP YOUR GAMING\n";
    echo str_repeat("=", 50) . "\n\n";
    echo "Use coupon code: 10%OFFDLC for instant savings!\n\n";
    
    $count = 0;
    foreach ($recommended_products as $product_id) {
        if ($count++ >= 4) break;
        
        $product = wc_get_product($product_id);
        if (!$product) continue;
        
        echo "🎮 " . $product->get_name() . "\n";
        echo "   Price: " . strip_tags($product->get_price_html()) . "\n";
        echo "   Link: " . $product->get_permalink() . "\n\n";
    }
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "SUPPORT & INFO\n";
echo str_repeat("=", 50) . "\n\n";

// Footer with enhanced customer support
echo "=" . str_repeat("=", 50) . "\n";
echo "🎮 NEED HELP? WE'RE HERE FOR YOU!\n";
echo "=" . str_repeat("=", 50) . "\n\n";

echo "Questions? Contact us: " . get_option('admin_email') . "\n\n";

echo "⚡ FAST RESOLUTION: We resolve 95% of issues within 24 hours!\n";
echo "Before starting PayPal cases or bank disputes (which can take 30+ days),\n";
echo "please reach out to us first for instant support.\n\n";

// Social Media Links (if enabled)
$show_social_x = get_option('cwst_social_show_x', false);
$show_social_facebook = get_option('cwst_social_show_facebook', false);
$show_social_instagram = get_option('cwst_social_show_instagram', false);
$show_social_whatsapp = get_option('cwst_social_show_whatsapp', false);
$show_social_tiktok = get_option('cwst_social_show_tiktok', false);

$social_x_url = get_option('cwst_social_x_url', '');
$social_facebook_url = get_option('cwst_social_facebook_url', '');
$social_instagram_url = get_option('cwst_social_instagram_url', '');
$social_whatsapp_url = get_option('cwst_social_whatsapp_url', '');
$social_tiktok_url = get_option('cwst_social_tiktok_url', '');

$has_social = ($show_social_x && $social_x_url) || 
             ($show_social_facebook && $social_facebook_url) || 
             ($show_social_instagram && $social_instagram_url) || 
             ($show_social_whatsapp && $social_whatsapp_url) || 
             ($show_social_tiktok && $social_tiktok_url);

if ($has_social) {
    echo "🌐 FOLLOW US FOR GAMING UPDATES:\n";
    if ($show_social_x && $social_x_url) echo "X (Twitter): " . $social_x_url . "\n";
    if ($show_social_facebook && $social_facebook_url) echo "Facebook: " . $social_facebook_url . "\n";
    if ($show_social_instagram && $social_instagram_url) echo "Instagram: " . $social_instagram_url . "\n";
    if ($show_social_whatsapp && $social_whatsapp_url) echo "WhatsApp: " . $social_whatsapp_url . "\n";
    if ($show_social_tiktok && $social_tiktok_url) echo "TikTok: " . $social_tiktok_url . "\n";
    echo "\n";
}

echo "© " . date('Y') . " " . get_bloginfo('name') . "\n";
echo "Privacy Policy: " . wc_get_page_permalink('privacy') . "\n";
echo "Unsubscribe: " . wc_logout_url() . "\n";
?>
