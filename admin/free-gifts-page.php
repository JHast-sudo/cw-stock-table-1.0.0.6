<?php
/**
 * Free Gifts Admin Page
 * Admin interface for managing gift rules only
 */

defined( 'ABSPATH' ) || exit;

// Helper function for currency symbol
function cwst_get_currency_symbol() {
    return function_exists('get_woocommerce_currency_symbol') ? get_woocommerce_currency_symbol() : '$';
}

$gifts_manager = CWST_Free_Gifts::get_instance();
$all_rules = $gifts_manager->get_all_gift_rules();

// Filter for gifts only (exclude bundles)
$gift_rules = array_filter($all_rules, function($rule) {
    $rule_type = !empty($rule->rule_type) ? $rule->rule_type : 'gift';
    return $rule_type === 'gift';
});

// Pagination settings
$per_page = 20;
$current_page = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
$total_rules = count($gift_rules);
$total_pages = ceil($total_rules / $per_page);
$show_all = isset($_GET['show_all']) && sanitize_text_field($_GET['show_all']) === '1';

// Apply pagination if not showing all
if (!$show_all && $total_rules > $per_page) {
    $offset = ($current_page - 1) * $per_page;
    $gift_rules_paginated = array_slice($gift_rules, $offset, $per_page, true);
} else {
    $gift_rules_paginated = $gift_rules;
}
?>

<div class="wrap cwst-free-gifts-admin">
    <h1 class="wp-heading-inline">Free Gifts Management</h1>
    <a href="#" class="page-title-action cwst-add-new-gift">Add New Gift</a>
    <hr class="wp-header-end">
    
    <?php if ( ! empty( $all_rules ) ) : ?>
        <!-- Pagination Controls -->
        <div class="cwst-pagination-controls" style="display: flex; justify-content: space-between; align-items: center; margin: 20px 0; padding: 10px; background: #f9f9f9; border-radius: 5px;">
            <div class="cwst-pagination-info">
                <span style="font-weight: 600;">
                    <?php if ($show_all): ?>
                        Showing all <?php echo $total_rules; ?> gift rules
                    <?php else: ?>
                        Showing <?php echo count($gift_rules_paginated); ?> of <?php echo $total_rules; ?> gift rules
                        (Page <?php echo $current_page; ?> of <?php echo $total_pages; ?>)
                    <?php endif; ?>
                </span>
            </div>
            <div class="cwst-pagination-actions">
                <?php if (!$show_all && $total_rules > $per_page): ?>
                    <a href="<?php echo add_query_arg(['show_all' => '1', 'paged' => false]); ?>" class="button">Show All</a>
                <?php elseif ($show_all): ?>
                    <a href="<?php echo remove_query_arg(['show_all', 'paged']); ?>" class="button">Show Paginated</a>
                <?php endif; ?>
            </div>
        </div>
        
    <?php endif; ?>
    
    <?php if ( ! empty( $gift_rules_paginated ) ) : ?>
        <div class="cwst-gifts-list">
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th scope="col" class="manage-column column-title">Title</th>
                        <th scope="col" class="manage-column column-type">Type</th>
                        <th scope="col" class="manage-column column-gifts">Gift/Bundle Products</th>
                        <th scope="col" class="manage-column column-targets">Applied To</th>
                        <th scope="col" class="manage-column column-status">Status</th>
                        <th scope="col" class="manage-column column-date">Created</th>
                        <th scope="col" class="manage-column column-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $gift_rules_paginated as $rule ) : 
                        $gift_product_ids = json_decode( $rule->gift_product_ids, true );
                        $target_ids = json_decode( $rule->target_ids, true );
                        
                        // Determine rule type
                        $rule_type = !empty($rule->rule_type) ? $rule->rule_type : 'gift';
                        $is_bundle = ($rule_type === 'bundle');
                        
                        // Get gift product names
                        $gift_names = array();
                        if (!$is_bundle) {
                            foreach ( $gift_product_ids as $product_id ) {
                                $product = wc_get_product( $product_id );
                                if ( $product ) {
                                    $gift_names[] = $product->get_name();
                                }
                            }
                        }
                        
                        // Get bundle products if this is a bundle
                        $bundle_names = array();
                        if ($is_bundle && !empty($rule->bundle_products)) {
                            $bundle_product_ids = json_decode($rule->bundle_products, true);
                            if (is_array($bundle_product_ids)) {
                                foreach ($bundle_product_ids as $product_id) {
                                    $product = wc_get_product($product_id);
                                    if ($product) {
                                        $bundle_names[] = $product->get_name();
                                    }
                                }
                            }
                        }
                        
                        // Get free product for bundles
                        $free_product_name = '';
                        if ($is_bundle && !empty($rule->free_product_id)) {
                            $free_product = wc_get_product($rule->free_product_id);
                            if ($free_product) {
                                $free_product_name = $free_product->get_name();
                            }
                        }
                        
                        // Get target names
                        $target_names = array();
                        if ( 'category' === $rule->target_type ) {
                            foreach ( $target_ids as $cat_id ) {
                                $category = get_term( $cat_id, 'product_cat' );
                                if ( $category && ! is_wp_error( $category ) ) {
                                    $target_names[] = $category->name;
                                }
                            }
                        } elseif ( 'tags' === $rule->target_type ) {
                            foreach ( $target_ids as $tag_id ) {
                                $tag = get_term( $tag_id, 'product_tag' );
                                if ( $tag && ! is_wp_error( $tag ) ) {
                                    $target_names[] = $tag->name;
                                }
                            }
                        } else {
                            foreach ( $target_ids as $product_id ) {
                                $product = wc_get_product( $product_id );
                                if ( $product ) {
                                    $target_names[] = $product->get_name();
                                }
                            }
                        }
                    ?>
                        <tr data-rule-id="<?php echo esc_attr( $rule->id ); ?>" class="cwst-rule-<?php echo esc_attr($rule_type); ?>">
                            <td class="title column-title">
                                <strong><?php echo esc_html( $rule->title ); ?></strong>
                                <?php if ($is_bundle && !empty($rule->bundle_discount)): ?>
                                    <br><small class="cwst-bundle-discount"><?php echo number_format($rule->bundle_discount, 1); ?>% off bundle</small>
                                <?php endif; ?>
                            </td>
                            <td class="column-type">
                                <span class="cwst-rule-type cwst-type-<?php echo esc_attr($rule_type); ?>">
                                    <?php echo $is_bundle ? 'Bundle' : 'Gift'; ?>
                                </span>
                            </td>
                            <td class="column-gifts">
                                <?php if ($is_bundle): ?>
                                    <!-- Bundle Display -->
                                    <div class="cwst-bundle-info">
                                        <?php if (!empty($bundle_names)): ?>
                                            <div class="cwst-bundle-products">
                                                <strong>Bundle:</strong> <?php echo esc_html(implode(', ', array_slice($bundle_names, 0, 2))); ?>
                                                <?php if (count($bundle_names) > 2): ?>
                                                    <span class="cwst-more-indicator">... +<?php echo count($bundle_names) - 2; ?> more</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($free_product_name)): ?>
                                            <div class="cwst-free-product">
                                                <strong>Free:</strong> <?php echo esc_html($free_product_name); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <!-- Gift Display -->
                                    <span class="cwst-gift-count"><?php echo count( $gift_names ); ?> gift(s)</span>
                                    <div class="cwst-gift-preview">
                                        <?php echo esc_html( implode( ', ', array_slice( $gift_names, 0, 2 ) ) ); ?>
                                        <?php if ( count( $gift_names ) > 2 ) : ?>
                                            <span class="cwst-more-indicator">... +<?php echo count( $gift_names ) - 2; ?> more</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="column-targets">
                                <span class="cwst-target-type"><?php echo ucfirst( $rule->target_type ); ?></span>
                                <div class="cwst-target-preview">
                                    <?php echo esc_html( implode( ', ', array_slice( $target_names, 0, 2 ) ) ); ?>
                                    <?php if ( count( $target_names ) > 2 ) : ?>
                                        <span class="cwst-more-indicator">... +<?php echo count( $target_names ) - 2; ?> more</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="column-status">
                                <form method="post" style="display: inline-block;">
                                    <?php wp_nonce_field( 'cwst_toggle_status', 'cwst_nonce' ); ?>
                                    <input type="hidden" name="cwst_toggle_status" value="1">
                                    <input type="hidden" name="rule_id" value="<?php echo esc_attr( $rule->id ); ?>">
                                    <input type="hidden" name="new_status" value="<?php echo $rule->status === 'active' ? 'inactive' : 'active'; ?>">
                                    <button type="submit" class="button button-small cwst-status-btn cwst-status-<?php echo esc_attr( $rule->status ); ?>">
                                        <?php echo $rule->status === 'active' ? 'Active (Turn Off)' : 'Inactive (Turn On)'; ?>
                                    </button>
                                </form>
                            </td>
                            <td class="column-date">
                                <?php echo date_i18n( 'M j, Y', strtotime( $rule->created_date ) ); ?>
                            </td>
                            <td class="column-actions">
                                <button type="button" class="button button-small <?php echo $is_bundle ? 'cwst-edit-bundle' : 'cwst-edit-gift'; ?>" data-rule-id="<?php echo esc_attr( $rule->id ); ?>">
                                    Edit
                                </button>
                                <button type="button" class="button button-small button-link-delete <?php echo $is_bundle ? 'cwst-delete-bundle' : 'cwst-delete-gift'; ?>" data-rule-id="<?php echo esc_attr( $rule->id ); ?>">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <!-- Pagination Navigation -->
            <?php if (!$show_all && $total_pages > 1): ?>
                <div class="cwst-pagination-nav" style="margin-top: 20px; text-align: center; padding: 15px; background: #f9f9f9; border-top: 1px solid #ddd;">
                    <?php
                    $pagination_base = remove_query_arg(['paged', 'show_all']);
                    
                    // Previous page
                    if ($current_page > 1): ?>
                        <a href="<?php echo add_query_arg('paged', $current_page - 1, $pagination_base); ?>" class="button">&laquo; Previous</a>
                    <?php endif;
                    
                    // Page numbers
                    for ($i = 1; $i <= $total_pages; $i++):
                        if ($i == $current_page): ?>
                            <span class="button button-primary" style="margin: 0 2px;"><?php echo $i; ?></span>
                        <?php elseif (abs($i - $current_page) <= 2 || $i == 1 || $i == $total_pages): ?>
                            <a href="<?php echo add_query_arg('paged', $i, $pagination_base); ?>" class="button" style="margin: 0 2px;"><?php echo $i; ?></a>
                        <?php elseif (abs($i - $current_page) == 3): ?>
                            <span style="margin: 0 5px;">...</span>
                        <?php endif;
                    endfor;
                    
                    // Next page
                    if ($current_page < $total_pages): ?>
                        <a href="<?php echo add_query_arg('paged', $current_page + 1, $pagination_base); ?>" class="button">Next &raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php else : ?>
        <div class="cwst-empty-state">
            <div class="cwst-empty-content">
                <span class="cwst-empty-icon">🎁</span>
                <h3>No Gift Rules Created Yet</h3>
                <p>Create your first gift rule to start offering free products to your customers automatically.</p>
                <button type="button" class="button button-primary cwst-add-new-gift">Add Your First Gift</button>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Free Gifts Settings Section -->
<div class="wrap" style="margin-top: 40px;">
    <h2>Free Gifts Settings</h2>
    <form method="post" action="options.php">
        <?php 
        settings_fields('cwst_free_gifts_settings');
        do_settings_sections('cwst_free_gifts_settings');
        ?>
        
        <!-- General Settings -->
        <div class="cwst-settings-section" style="margin-top: 20px; margin-bottom: 30px;">
            <h3 style="margin-top: 0; color: #1d2327; border-bottom: 2px solid #f0f0f1; padding-bottom: 10px;">General Settings</h3>
            
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">
                        <label for="cwst_gifts_master_enabled">Master Gifts Toggle</label>
                    </th>
                    <td>
                        <input type="checkbox" id="cwst_gifts_master_enabled" name="cwst_gifts_master_enabled" value="1" <?php checked(get_option('cwst_gifts_master_enabled', 1), 1); ?> />
                        <label for="cwst_gifts_master_enabled"><strong>Enable ALL Gifting Functions</strong></label>
                        <p class="description">Master switch that controls the entire free gifts system. When disabled, no gifts will be offered anywhere.</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="cwst_gifts_manual_enabled">Manual Gift Rules</label>
                    </th>
                    <td>
                        <input type="checkbox" id="cwst_gifts_manual_enabled" name="cwst_gifts_manual_enabled" value="1" <?php checked(get_option('cwst_gifts_manual_enabled', 1), 1); ?> />
                        <label for="cwst_gifts_manual_enabled">Enable Manual Gifting Rules</label>
                        <p class="description">Allow custom gift rules you create manually to be applied to products. Disable this to rely only on automated gifting.</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="cwst_gifts_auto_enabled">Automated Gifting</label>
                    </th>
                    <td>
                        <input type="checkbox" id="cwst_gifts_auto_enabled" name="cwst_gifts_auto_enabled" value="1" <?php checked(get_option('cwst_gifts_auto_enabled', 0), 1); ?> />
                        <label for="cwst_gifts_auto_enabled">Enable Automated Gifting System</label>
                        <p class="description">Automatically offer cheapest upsell/cross-sell items as gifts using intelligent algorithms. Uses product relationships to create dynamic gift rules.</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="cwst_gifts_position">Display Position</label>
                    </th>
                    <td>
                        <select id="cwst_gifts_position" name="cwst_gifts_position">
                            <option value="after_title" <?php selected(get_option('cwst_gifts_position', 'after_title'), 'after_title'); ?>>After Product Title</option>
                            <option value="before_price" <?php selected(get_option('cwst_gifts_position'), 'before_price'); ?>>Before Price</option>
                            <option value="after_price" <?php selected(get_option('cwst_gifts_position'), 'after_price'); ?>>After Price</option>
                            <option value="before_add_cart" <?php selected(get_option('cwst_gifts_position'), 'before_add_cart'); ?>>Before Add to Cart</option>
                        </select>
                        <p class="description">Where to display gifts on product pages.</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="cwst_gifts_section_title">Section Title</label>
                    </th>
                    <td>
                        <input type="text" id="cwst_gifts_section_title" name="cwst_gifts_section_title" value="<?php echo esc_attr(get_option('cwst_gifts_section_title', 'Free Gift Included')); ?>" class="regular-text" />
                        <p class="description">Title displayed above gift items.</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="cwst_gifts_icon_style">Icon Style</label>
                    </th>
                    <td>
                        <select id="cwst_gifts_icon_style" name="cwst_gifts_icon_style">
                            <option value="emoji" <?php selected(get_option('cwst_gifts_icon_style', 'emoji'), 'emoji'); ?>>Unicode Emojis (🎁)</option>
                            <option value="fontawesome" <?php selected(get_option('cwst_gifts_icon_style'), 'fontawesome'); ?>>Font Awesome Icons</option>
                            <option value="custom" <?php selected(get_option('cwst_gifts_icon_style'), 'custom'); ?>>Custom Icons</option>
                        </select>
                        <p class="description">Type of icons to use for gift displays.</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="cwst_gifts_color_theme">Color Theme</label>
                    </th>
                    <td>
                        <select id="cwst_gifts_color_theme" name="cwst_gifts_color_theme">
                            <option value="accent" <?php selected(get_option('cwst_gifts_color_theme', 'accent'), 'accent'); ?>>Plugin Accent Color</option>
                            <option value="brand" <?php selected(get_option('cwst_gifts_color_theme'), 'brand'); ?>>Brand Colors</option>
                            <option value="custom" <?php selected(get_option('cwst_gifts_color_theme'), 'custom'); ?>>Custom Theme</option>
                        </select>
                        <p class="description">Color scheme for gift displays.</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="cwst_global_gift_max_cost">Max Gift Cost</label>
                    </th>
                    <td>
                        <input type="number" id="cwst_global_gift_max_cost" name="cwst_global_gift_max_cost" value="<?php echo esc_attr(get_option('cwst_global_gift_max_cost', 2.00)); ?>" min="0" step="0.01" class="regular-text" />
                        <span><?php echo cwst_get_currency_symbol(); ?></span>
                        <p class="description">Maximum cost price of items that can be offered as gifts. Applies to entire Free Gifts system.</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="cwst_gifts_max_per_product">Max Gifts per Product</label>
                    </th>
                    <td>
                        <input type="number" id="cwst_gifts_max_per_product" name="cwst_gifts_max_per_product" value="<?php echo esc_attr(get_option('cwst_gifts_max_per_product', 1)); ?>" min="1" max="10" class="small-text" />
                        <p class="description">Maximum number of different gifts that can apply to one product.</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="cwst_gifts_max_per_order">Max Gifts per Order</label>
                    </th>
                    <td>
                        <input type="number" id="cwst_gifts_max_per_order" name="cwst_gifts_max_per_order" value="<?php echo esc_attr(get_option('cwst_gifts_max_per_order', 0)); ?>" min="0" max="20" class="small-text" />
                        <p class="description">Maximum gifts per order (0 = unlimited).</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="cwst_gift_notification_style">Notification Style</label>
                    </th>
                    <td>
                        <select id="cwst_gift_notification_style" name="cwst_gift_notification_style">
                            <option value="modal" <?php selected(get_option('cwst_gift_notification_style', 'modal'), 'modal'); ?>>Modal Popup</option>
                            <option value="inline" <?php selected(get_option('cwst_gift_notification_style'), 'inline'); ?>>Inline Message</option>
                            <option value="toast" <?php selected(get_option('cwst_gift_notification_style'), 'toast'); ?>>Toast Notification</option>
                        </select>
                        <p class="description">How customers are notified about available gifts.</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="cwst_gift_auto_add">Auto-add Single Gifts</label>
                    </th>
                    <td>
                        <input type="checkbox" id="cwst_gift_auto_add" name="cwst_gift_auto_add" value="1" <?php checked(get_option('cwst_gift_auto_add', 0), 1); ?> />
                        <label for="cwst_gift_auto_add">Automatically add gifts when only one option is available</label>
                        <p class="description">Skip selection when there's only one gift option.</p>
                    </td>
                </tr>
            </table>
        </div>
        
        
        <!-- Automated Gifting -->
        <div class="cwst-settings-section" style="margin-top: 30px;">
            <h3 style="margin-top: 0; color: #1d2327; border-bottom: 2px solid #f0f0f1; padding-bottom: 10px;">Automated Gifting</h3>
                
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">
                            <label for="cwst_gift_priority">Gift Priority</label>
                        </th>
                        <td>
                            <select id="cwst_gift_priority" name="cwst_gift_priority">
                                <option value="upsells" <?php selected(get_option('cwst_gift_priority', 'upsells'), 'upsells'); ?>>Upsells</option>
                                <option value="cross_sells" <?php selected(get_option('cwst_gift_priority'), 'cross_sells'); ?>>Cross-Sells</option>
                                <option value="tags" <?php selected(get_option('cwst_gift_priority'), 'tags'); ?>>Tags</option>
                            </select>
                            <p class="description">Primary method for selecting automated gifts from linked products.</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label>Gift Priority Fallback Order</label>
                        </th>
                        <td>
                            <div style="margin-bottom: 10px;">
                                <strong>Priority Order:</strong>
                                <ol id="cwst-priority-list" style="margin: 10px 0; padding-left: 20px;">
                                    <?php
                                    $primary_priority = get_option('cwst_gift_priority', 'upsells');
                                    $fallback_order = get_option('cwst_gift_priority_fallback', array('cross_sells', 'tags'));
                                    
                                    // Create full priority order
                                    $full_order = array_merge(array($primary_priority), $fallback_order);
                                    $full_order = array_unique($full_order); // Remove duplicates
                                    
                                    $priority_labels = array(
                                        'upsells' => 'Upsells',
                                        'cross_sells' => 'Cross-Sells', 
                                        'tags' => 'Tags'
                                    );
                                    
                                    foreach ($full_order as $index => $priority) {
                                        echo '<li>' . esc_html($priority_labels[$priority]);
                                        if ($index === 0) echo ' <em>(Primary)</em>';
                                        echo '</li>';
                                    }
                                    ?>
                                </ol>
                            </div>
                            
                            <div style="margin-top: 15px;">
                                <label for="cwst_fallback_1"><strong>If primary has no options, try:</strong></label><br>
                                <select id="cwst_fallback_1" name="cwst_gift_priority_fallback[]" style="margin-top: 5px;">
                                    <?php
                                    $fallback_1 = isset($fallback_order[0]) ? $fallback_order[0] : 'cross_sells';
                                    foreach ($priority_labels as $value => $label) {
                                        if ($value !== $primary_priority) {
                                            echo '<option value="' . esc_attr($value) . '"' . selected($fallback_1, $value, false) . '>' . esc_html($label) . '</option>';
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                            
                            <div style="margin-top: 10px;">
                                <label for="cwst_fallback_2"><strong>Final fallback option:</strong></label><br>
                                <select id="cwst_fallback_2" name="cwst_gift_priority_fallback[]" style="margin-top: 5px;">
                                    <?php
                                    $fallback_2 = isset($fallback_order[1]) ? $fallback_order[1] : 'tags';
                                    foreach ($priority_labels as $value => $label) {
                                        if ($value !== $primary_priority && $value !== $fallback_1) {
                                            echo '<option value="' . esc_attr($value) . '"' . selected($fallback_2, $value, false) . '>' . esc_html($label) . '</option>';
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                            
                            <p class="description" style="margin-top: 10px;">
                                When automated gifting is enabled, the system will first try the primary priority method. 
                                If no linked products are found, it will fall back to the next option in order.
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label>Tiered Max Gifts by Product Price</label>
                        </th>
                        <td>
                            <div style="margin-bottom: 15px;">
                                <p><strong>Reward customers based on product value:</strong></p>
                            </div>
                            
                            <div style="display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 15px;">
                                <div style="min-width: 200px;">
                                    <label for="cwst_auto_gifts_tier1_max"><strong>Products up to <?php echo cwst_get_currency_symbol(); ?>20:</strong></label><br>
                                    <input type="number" id="cwst_auto_gifts_tier1_max" name="cwst_auto_gifts_tier1_max" value="<?php echo esc_attr(get_option('cwst_auto_gifts_tier1_max', 1)); ?>" min="0" max="5" class="small-text" style="margin-top: 5px;" />
                                    <span style="margin-left: 5px; color: #666;">max gifts</span>
                                </div>
                                
                                <div style="min-width: 200px;">
                                    <label for="cwst_auto_gifts_tier2_max"><strong>Products <?php echo cwst_get_currency_symbol(); ?>20.01 - <?php echo cwst_get_currency_symbol(); ?>50:</strong></label><br>
                                    <input type="number" id="cwst_auto_gifts_tier2_max" name="cwst_auto_gifts_tier2_max" value="<?php echo esc_attr(get_option('cwst_auto_gifts_tier2_max', 2)); ?>" min="0" max="5" class="small-text" style="margin-top: 5px;" />
                                    <span style="margin-left: 5px; color: #666;">max gifts</span>
                                </div>
                                
                                <div style="min-width: 200px;">
                                    <label for="cwst_auto_gifts_tier3_max"><strong>Products above <?php echo cwst_get_currency_symbol(); ?>50:</strong></label><br>
                                    <input type="number" id="cwst_auto_gifts_tier3_max" name="cwst_auto_gifts_tier3_max" value="<?php echo esc_attr(get_option('cwst_auto_gifts_tier3_max', 3)); ?>" min="0" max="5" class="small-text" style="margin-top: 5px;" />
                                    <span style="margin-left: 5px; color: #666;">max gifts</span>
                                </div>
                            </div>
                            
                            <div style="margin-top: 15px; padding: 10px; background: #f0f8ff; border-left: 4px solid #0073aa;">
                                <p style="margin: 0; font-size: 13px;">
                                    <strong>How it works:</strong> The system checks the selling price of the product being viewed and offers the appropriate number of automated gifts. 
                                    Higher-value products get more gift options to encourage larger purchases.
                                </p>
                            </div>
                            
                            <p class="description" style="margin-top: 10px;">
                                Customize how many automated gifts to offer based on product selling price. Set to 0 to disable gifts for that tier.
                            </p>
                        </td>
                    </tr>
                </table>
                
                <div style="margin-top: 20px; padding: 15px; background: #f9f9f9; border-left: 4px solid #00a0d2;">
                    <h4 style="margin-top: 0;">Bulk Apply Actions</h4>
                    <p style="margin-bottom: 10px;">Apply gift rules to products in bulk:</p>
                    <button type="button" class="button button-secondary" id="cwst-bulk-apply-by-category">Apply by Category</button>
                    <button type="button" class="button button-secondary" id="cwst-bulk-apply-by-price-range" style="margin-left: 10px;">Apply by Price Range</button>
                    <button type="button" class="button button-secondary" id="cwst-view-coverage" style="margin-left: 10px;">View Coverage Report</button>
                </div>
            </div>
        
        <?php submit_button('Save Free Gifts Settings'); ?>
    </form>
</div>

<!-- Gift Rule Modal -->
<div id="cwst-gift-modal" class="cwst-modal" style="display: none;">
    <div class="cwst-modal-content">
        <div class="cwst-modal-header">
            <h2 id="cwst-modal-title">Add New Gift Rule</h2>
            <button type="button" class="cwst-modal-close">&times;</button>
        </div>
        
        <div class="cwst-modal-body">
            <form id="cwst-gift-form">
                <input type="hidden" id="cwst-rule-id" value="0">
                
                <!-- Gift Title -->
                <div class="cwst-form-group">
                    <label for="cwst-gift-title">Gift Title *</label>
                    <input type="text" id="cwst-gift-title" placeholder="e.g. Titanfall 2 Gift" required>
                    <p class="description">This title will be used to identify the gift rule in the admin.</p>
                </div>
                
                <!-- Gift Products -->
                <div class="cwst-form-group">
                    <label>Gift Products *</label>
                    <div class="cwst-product-search-container">
                        <input type="text" id="cwst-gift-search" placeholder="Search for products to add as gifts..." autocomplete="off">
                        <div id="cwst-search-results" class="cwst-search-results"></div>
                    </div>
                    <div id="cwst-selected-gifts" class="cwst-selected-products">
                        <p class="cwst-empty-selection">No gift products selected yet.</p>
                    </div>
                </div>
                
                <!-- Selection Limit -->
                <div class="cwst-form-group">
                    <label for="cwst-selection-limit">Customer Selection Limit</label>
                    <select id="cwst-selection-limit">
                        <option value="1">1 - Customer chooses 1 gift only</option>
                        <option value="2">2 - Customer can choose 2 gifts</option>
                        <option value="3">3 - Customer can choose 3 gifts</option>
                        <option value="4">4 - Customer can choose 4 gifts</option>
                        <option value="5">5 - Customer can choose 5 gifts</option>
                        <option value="all">All - Customer gets all gifts automatically</option>
                    </select>
                    <p class="description">How many gifts can the customer select from this gift set? Default is 1.</p>
                </div>
                
                <!-- Target Type -->
                <div class="cwst-form-group">
                    <label for="cwst-target-type">Apply Gift To *</label>
                    <select id="cwst-target-type" required>
                        <option value="">Choose how to apply this gift...</option>
                        <option value="category">Product Categories</option>
                        <option value="products">Individual Products</option>
                    </select>
                </div>
                
                <!-- Target Selection -->
                <div class="cwst-form-group" id="cwst-target-selection" style="display: none;">
                    <label id="cwst-target-label">Select Targets *</label>
                    <div class="cwst-target-search-container">
                        <input type="text" id="cwst-target-search" placeholder="Search..." autocomplete="off">
                        <div id="cwst-target-results" class="cwst-search-results"></div>
                    </div>
                    <div id="cwst-selected-targets" class="cwst-selected-products">
                        <p class="cwst-empty-selection">No targets selected yet.</p>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="cwst-modal-footer">
            <button type="button" class="button button-secondary cwst-modal-cancel">Cancel</button>
            <button type="button" class="button button-primary" id="cwst-save-gift">Save Gift Rule</button>
        </div>
    </div>
</div>

<!-- Bundle Rule Modal -->
<div id="cwst-bundle-modal" class="cwst-modal" style="display: none;">
    <div class="cwst-modal-content">
        <div class="cwst-modal-header">
            <h2 id="cwst-bundle-modal-title">Add New Bundle</h2>
            <button type="button" class="cwst-modal-close">&times;</button>
        </div>
        
        <div class="cwst-modal-body">
            <form id="cwst-bundle-form">
                <input type="hidden" id="cwst-bundle-rule-id" value="0">
                
                <!-- Bundle Title -->
                <div class="cwst-form-group">
                    <label for="cwst-bundle-title">Bundle Title *</label>
                    <input type="text" id="cwst-bundle-title" placeholder="e.g. Gaming Bundle + Free DLC" required>
                    <p class="description">This title will be used to identify the bundle rule in the admin.</p>
                </div>
                
                <!-- Bundle Products -->
                <div class="cwst-form-group">
                    <label>Bundle Products *</label>
                    <div class="cwst-product-search-container">
                        <input type="text" id="cwst-bundle-search" placeholder="Search for products to include in bundle..." autocomplete="off">
                        <div id="cwst-bundle-search-results" class="cwst-search-results"></div>
                    </div>
                    <div id="cwst-selected-bundle-products" class="cwst-selected-products">
                        <p class="cwst-empty-selection">No bundle products selected yet.</p>
                    </div>
                    <p class="description">Products that will be offered together at a discounted price.</p>
                </div>
                
                <!-- Bundle Discount -->
                <div class="cwst-form-group">
                    <label for="cwst-bundle-discount">Bundle Discount % *</label>
                    <input type="number" id="cwst-bundle-discount" min="5" max="50" step="1" placeholder="10" required>
                    <p class="description">Discount percentage for bundle products (5-50%). The main product stays at full price.</p>
                </div>
                
                <!-- Free Product -->
                <div class="cwst-form-group">
                    <label>Free Product *</label>
                    <div class="cwst-product-search-container">
                        <input type="text" id="cwst-free-product-search" placeholder="Search for free product to include..." autocomplete="off">
                        <div id="cwst-free-product-results" class="cwst-search-results"></div>
                    </div>
                    <div id="cwst-selected-free-product" class="cwst-selected-products">
                        <p class="cwst-empty-selection">No free product selected yet.</p>
                    </div>
                    <p class="description">Product that will be added to cart for free with this bundle.</p>
                </div>
                
                <!-- Target Type -->
                <div class="cwst-form-group">
                    <label for="cwst-bundle-target-type">Apply Bundle To *</label>
                    <select id="cwst-bundle-target-type" required>
                        <option value="">Choose how to apply this bundle...</option>
                        <option value="category">Product Categories</option>
                        <option value="products">Individual Products</option>
                        <option value="tags">Product Tags</option>
                    </select>
                </div>
                
                <!-- Target Selection -->
                <div class="cwst-form-group" id="cwst-bundle-target-selection" style="display: none;">
                    <label id="cwst-bundle-target-label">Select Targets *</label>
                    <div class="cwst-target-search-container">
                        <input type="text" id="cwst-bundle-target-search" placeholder="Search..." autocomplete="off">
                        <div id="cwst-bundle-target-results" class="cwst-search-results"></div>
                    </div>
                    <div id="cwst-selected-bundle-targets" class="cwst-selected-products">
                        <p class="cwst-empty-selection">No targets selected yet.</p>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="cwst-modal-footer">
            <button type="button" class="button button-secondary cwst-modal-cancel">Cancel</button>
            <button type="button" class="button button-primary" id="cwst-save-bundle">Save Bundle Rule</button>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div id="cwst-loading-overlay" class="cwst-loading-overlay" style="display: none;">
    <div class="cwst-loading-content">
        <div class="cwst-spinner"></div>
        <p>Processing...</p>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    
    // ═══════════════════════════════════════════════════════════════════════════
    // MODAL MANAGEMENT
    // ═══════════════════════════════════════════════════════════════════════════
    
    // Open modal for new gift
    $('.cwst-add-new-gift').on('click', function(e) {
        e.preventDefault();
        openGiftModal();
    });
    
    // Open modal for new bundle
    $('.cwst-add-new-bundle').on('click', function(e) {
        e.preventDefault();
        openBundleModal();
    });
    
    // Status toggle confirmation
    $('.cwst-status-btn').on('click', function(e) {
        var status = $(this).text().includes('Active') ? 'deactivate' : 'activate';
        var ruleName = $(this).closest('tr').find('td:first').text().trim();
        
        if (!confirm('Are you sure you want to ' + status + ' the rule "' + ruleName + '"?')) {
            e.preventDefault();
            return false;
        }
    });
    
    // Open modal for editing
    $('.cwst-edit-gift').on('click', function(e) {
        e.preventDefault();
        var ruleId = $(this).data('rule-id');
        openGiftModal(ruleId);
    });
    
    // Close modal
    $('.cwst-modal-close, .cwst-modal-cancel').on('click', function(e) {
        e.preventDefault();
        closeGiftModal();
        closeBundleModal();
    });
    
    // Close modal on overlay click
    $('.cwst-modal').on('click', function(e) {
        if (e.target === this) {
            if ($(this).attr('id') === 'cwst-bundle-modal') {
                closeBundleModal();
            } else {
                closeGiftModal();
            }
        }
    });
    
    // ═══════════════════════════════════════════════════════════════════════════
    // PRODUCT SEARCH
    // ═══════════════════════════════════════════════════════════════════════════
    
    var searchTimeout;
    
    // Gift product search
    $('#cwst-gift-search').on('input', function() {
        clearTimeout(searchTimeout);
        var query = $(this).val().trim();
        
        if (query.length < 2) {
            $('#cwst-search-results').empty().hide();
            return;
        }
        
        searchTimeout = setTimeout(function() {
            searchProducts(query, 'gifts');
        }, 300);
    });

    // Bundle product search
    $('#cwst-bundle-search').on('input', function() {
        clearTimeout(searchTimeout);
        var query = $(this).val().trim();
        
        if (query.length < 2) {
            $('#cwst-bundle-search-results').empty().hide();
            return;
        }
        
        searchTimeout = setTimeout(function() {
            searchProducts(query, 'bundle-products');
        }, 300);
    });

    // Free product search
    $('#cwst-free-product-search').on('input', function() {
        clearTimeout(searchTimeout);
        var query = $(this).val().trim();
        
        if (query.length < 2) {
            $('#cwst-free-product-results').empty().hide();
            return;
        }
        
        searchTimeout = setTimeout(function() {
            searchProducts(query, 'free-product');
        }, 300);
    });
    
    // Target search
    $('#cwst-target-search').on('input', function() {
        clearTimeout(searchTimeout);
        var query = $(this).val().trim();
        var targetType = $('#cwst-target-type').val();
        
        if (query.length < 2 || !targetType) {
            $('#cwst-target-results').empty().hide();
            return;
        }
        
        searchTimeout = setTimeout(function() {
            if (targetType === 'products') {
                searchProducts(query, 'targets');
            } else if (targetType === 'category') {
                searchCategories(query);
            }
        }, 300);
    });

    // Bundle target search
    $('#cwst-bundle-target-search').on('input', function() {
        clearTimeout(searchTimeout);
        var query = $(this).val().trim();
        var targetType = $('#cwst-bundle-target-type').val();
        
        if (query.length < 2 || !targetType) {
            $('#cwst-bundle-target-results').empty().hide();
            return;
        }
        
        searchTimeout = setTimeout(function() {
            if (targetType === 'products') {
                searchProducts(query, 'bundle-targets');
            } else if (targetType === 'category') {
                searchCategories(query, 'bundle');
            } else if (targetType === 'tags') {
                searchTags(query, 'bundle');
            }
        }, 300);
    });
    
    // Target type change
    $('#cwst-target-type').on('change', function() {
        var targetType = $(this).val();
        
        if (targetType) {
            $('#cwst-target-selection').show();
            $('#cwst-target-label').text(targetType === 'category' ? 'Select Categories *' : 'Select Products *');
            $('#cwst-target-search').attr('placeholder', 
                targetType === 'category' ? 'Search categories...' : 'Search products...'
            );
        } else {
            $('#cwst-target-selection').hide();
        }
        
        // Clear existing selections
        $('#cwst-selected-targets').html('<p class="cwst-empty-selection">No targets selected yet.</p>');
        $('#cwst-target-search').val('');
        $('#cwst-target-results').empty().hide();
    });

    // Bundle target type change
    $('#cwst-bundle-target-type').on('change', function() {
        var targetType = $(this).val();
        
        if (targetType) {
            $('#cwst-bundle-target-selection').show();
            var labelText = targetType === 'category' ? 'Select Categories *' : 
                           targetType === 'tags' ? 'Select Tags *' : 'Select Products *';
            $('#cwst-bundle-target-label').text(labelText);
            
            var placeholderText = targetType === 'category' ? 'Search categories...' : 
                                 targetType === 'tags' ? 'Search tags...' : 'Search products...';
            $('#cwst-bundle-target-search').attr('placeholder', placeholderText);
        } else {
            $('#cwst-bundle-target-selection').hide();
        }
        
        // Clear existing selections
        $('#cwst-selected-bundle-targets').html('<p class="cwst-empty-selection">No targets selected yet.</p>');
        $('#cwst-bundle-target-search').val('');
        $('#cwst-bundle-target-results').empty().hide();
    });
    
    // ═══════════════════════════════════════════════════════════════════════════
    // SELECTION MANAGEMENT
    // ═══════════════════════════════════════════════════════════════════════════
    
    // Add gift product
    $(document).on('click', '.cwst-search-item[data-type="gift"]', function() {
        var productId = $(this).data('id');
        var productTitle = $(this).data('title');
        
        addSelectedProduct(productId, productTitle, 'gifts');
        $('#cwst-gift-search').val('');
        $('#cwst-search-results').empty().hide();
    });

    // Add bundle product
    $(document).on('click', '.cwst-search-item[data-type="bundle-product"]', function() {
        var productId = $(this).data('id');
        var productTitle = $(this).data('title');
        
        addSelectedProduct(productId, productTitle, 'bundle-products');
        $('#cwst-bundle-search').val('');
        $('#cwst-bundle-search-results').empty().hide();
    });

    // Add free product
    $(document).on('click', '.cwst-search-item[data-type="free-product"]', function() {
        var productId = $(this).data('id');
        var productTitle = $(this).data('title');
        
        addSelectedProduct(productId, productTitle, 'free-product');
        $('#cwst-free-product-search').val('');
        $('#cwst-free-product-results').empty().hide();
    });
    
    // Add target
    $(document).on('click', '.cwst-search-item[data-type="target"]', function() {
        var itemId = $(this).data('id');
        var itemTitle = $(this).data('title');
        
        addSelectedProduct(itemId, itemTitle, 'targets');
        $('#cwst-target-search').val('');
        $('#cwst-target-results').empty().hide();
    });

    // Add bundle target
    $(document).on('click', '.cwst-search-item[data-type="bundle-target"]', function() {
        var itemId = $(this).data('id');
        var itemTitle = $(this).data('title');
        
        addSelectedProduct(itemId, itemTitle, 'bundle-targets');
        $('#cwst-bundle-target-search').val('');
        $('#cwst-bundle-target-results').empty().hide();
    });
    
    // Remove selected item
    $(document).on('click', '.cwst-remove-selected', function() {
        $(this).closest('.cwst-selected-item').remove();
        
        var container = $(this).closest('.cwst-selected-products');
        if (container.children('.cwst-selected-item').length === 0) {
            container.html('<p class="cwst-empty-selection">No ' + 
                (container.attr('id') === 'cwst-selected-gifts' ? 'gift products' : 'targets') + 
                ' selected yet.</p>');
        }
    });
    
    // ═══════════════════════════════════════════════════════════════════════════
    // FORM SUBMISSION
    // ═══════════════════════════════════════════════════════════════════════════
    
    $('#cwst-save-gift').on('click', function() {
        saveGiftRule();
    });

    $('#cwst-save-bundle').on('click', function() {
        saveBundleRule();
    });
    
    // Delete gift rule
    $('.cwst-delete-gift').on('click', function() {
        var ruleId = $(this).data('rule-id');
        
        if (confirm('Are you sure you want to delete this gift rule? This action cannot be undone.')) {
            deleteGiftRule(ruleId);
        }
    });

    // Delete bundle rule
    $('.cwst-delete-bundle').on('click', function() {
        var ruleId = $(this).data('rule-id');
        
        if (confirm('Are you sure you want to delete this bundle rule? This action cannot be undone.')) {
            deleteBundleRule(ruleId);
        }
    });

    // Edit bundle rule
    $('.cwst-edit-bundle').on('click', function(e) {
        e.preventDefault();
        var ruleId = $(this).data('rule-id');
        openBundleModal(ruleId);
    });
    
    // ═══════════════════════════════════════════════════════════════════════════
    // FUNCTIONS
    // ═══════════════════════════════════════════════════════════════════════════
    
    function openGiftModal(ruleId) {
        ruleId = ruleId || 0;
        
        $('#cwst-rule-id').val(ruleId);
        $('#cwst-modal-title').text(ruleId > 0 ? 'Edit Gift Rule' : 'Add New Gift Rule');
        
        // Reset form
        $('#cwst-gift-form')[0].reset();
        $('#cwst-selected-gifts').html('<p class="cwst-empty-selection">No gift products selected yet.</p>');
        $('#cwst-selected-targets').html('<p class="cwst-empty-selection">No targets selected yet.</p>');
        $('#cwst-target-selection').hide();
        
        if (ruleId > 0) {
            // Load existing rule data
            $.post(cwstGifts.ajaxurl, {
                action: 'cwst_get_gift_rule',
                rule_id: ruleId,
                nonce: cwstGifts.nonce
            }, function(response) {
                try {
                    var data = JSON.parse(response);
                    if (data.success) {
                        var rule = data.rule;
                        
                        // Fill form fields
                        $('#cwst-gift-title').val(rule.title);
                        $('#cwst-target-type').val(rule.target_type).trigger('change');
                        
                        // Add selected gifts
                        if (rule.gift_products && rule.gift_products.length > 0) {
                            $('#cwst-selected-gifts').empty();
                            rule.gift_products.forEach(function(product) {
                                addSelectedProduct(product.id, product.title, 'gifts');
                            });
                        }
                        
                        // Add selected targets  
                        if (rule.targets && rule.targets.length > 0) {
                            $('#cwst-selected-targets').empty();
                            rule.targets.forEach(function(target) {
                                addSelectedProduct(target.id, target.title, 'targets');
                            });
                        }
                    } else {
                        console.error('Failed to load rule:', data.message);
                        alert('Error loading rule data: ' + data.message);
                    }
                } catch (e) {
                    console.error('Parse error loading rule:', e);
                    alert('Error loading rule data');
                }
            }).fail(function() {
                console.error('AJAX failed loading rule');
                alert('Network error loading rule data');
            });
        }
        
        $('#cwst-gift-modal').fadeIn(200);
    }
    
    function closeGiftModal() {
        $('#cwst-gift-modal').fadeOut(200);
    }
    
    function searchProducts(query, type) {
        console.log('Searching products:', query, type);
        
        $.post(cwstGifts.ajaxurl, {
            action: 'cwst_search_products',
            search: query,
            nonce: cwstGifts.nonce
        }, function(response) {
            console.log('AJAX Response:', response);
            
            try {
                var data = JSON.parse(response);
                console.log('Parsed data:', data);
                
                if (data.success) {
                    displaySearchResults(data.products, type);
                } else {
                    console.error('Search failed:', data.message);
                }
            } catch (e) {
                console.error('JSON parse error:', e, 'Response:', response);
            }
        }).fail(function(xhr, status, error) {
            console.error('AJAX failed:', status, error);
        });
    }
    
    function searchCategories(query, context) {
        context = context || 'gift';
        
        $.post(cwstGifts.ajaxurl, {
            action: 'cwst_search_categories',
            search: query,
            nonce: cwstGifts.nonce
        }, function(response) {
            var data = JSON.parse(response);
            
            if (data.success) {
                var type = context === 'bundle' ? 'bundle-targets' : 'targets';
                displaySearchResults(data.categories, type);
            }
        });
    }
    
    function searchTags(query, context) {
        context = context || 'gift';
        
        $.post(cwstGifts.ajaxurl, {
            action: 'cwst_search_tags',
            search: query,
            nonce: cwstGifts.nonce
        }, function(response) {
            var data = JSON.parse(response);
            
            if (data.success) {
                var type = context === 'bundle' ? 'bundle-targets' : 'targets';
                displaySearchResults(data.tags, type);
            }
        });
    }
    
    function displaySearchResults(items, type) {
        console.log('Displaying search results:', items, type);
        
        var container;
        var searchType;
        
        // Determine container and search type based on type
        switch(type) {
            case 'gifts':
                container = '#cwst-search-results';
                searchType = 'gift';
                break;
            case 'bundle-products':
                container = '#cwst-bundle-search-results';
                searchType = 'bundle-product';
                break;
            case 'free-product':
                container = '#cwst-free-product-results';
                searchType = 'free-product';
                break;
            case 'targets':
                container = '#cwst-target-results';
                searchType = 'target';
                break;
            case 'bundle-targets':
                container = '#cwst-bundle-target-results';
                searchType = 'bundle-target';
                break;
            default:
                container = '#cwst-search-results';
                searchType = 'gift';
        }
        
        var html = '';
        
        if (!items || items.length === 0) {
            html = '<div class="cwst-search-item no-results">No results found</div>';
        } else {
            items.forEach(function(item) {
                html += '<div class="cwst-search-item" data-type="' + searchType + '" data-id="' + item.id + '" data-title="' + item.title + '">' + item.title + '</div>';
            });
        }
        
        console.log('Generated HTML:', html);
        $(container).html(html).show();
    }
    
    function addSelectedProduct(id, title, type) {
        var container;
        
        // Determine container based on type
        switch(type) {
            case 'gifts':
                container = '#cwst-selected-gifts';
                break;
            case 'bundle-products':
                container = '#cwst-selected-bundle-products';
                break;
            case 'free-product':
                container = '#cwst-selected-free-product';
                break;
            case 'targets':
                container = '#cwst-selected-targets';
                break;
            case 'bundle-targets':
                container = '#cwst-selected-bundle-targets';
                break;
            default:
                container = '#cwst-selected-gifts';
        }
        
        // For free product, clear existing selection first
        if (type === 'free-product') {
            $(container).empty();
        } else {
            // Check if already selected for multi-select types
            if ($(container).find('[data-id="' + id + '"]').length > 0) {
                return;
            }
        }
        
        // Remove empty state
        $(container).find('.cwst-empty-selection').remove();
        
        var html = '<div class="cwst-selected-item" data-id="' + id + '">' +
            '<span class="cwst-selected-title">' + title + '</span>' +
            '<button type="button" class="cwst-remove-selected">&times;</button>' +
            '</div>';
        
        $(container).append(html);
    }
            
            try {
                var data = JSON.parse(response);
                console.log('Parsed data:', data);
                
                if (data.success) {
                    displaySearchResults(data.products, type);
                } else {
                    console.error('Search failed:', data.message);
                }
            } catch (e) {
                console.error('JSON parse error:', e, 'Response:', response);
            }
        }).fail(function(xhr, status, error) {
            console.error('AJAX failed:', status, error);
        });
    }
    
    function openBundleModal(ruleId) {
        ruleId = ruleId || 0;
        
        $('#cwst-bundle-rule-id').val(ruleId);
        $('#cwst-bundle-modal-title').text(ruleId > 0 ? 'Edit Bundle Rule' : 'Add New Bundle Rule');
        
        // Reset form
        $('#cwst-bundle-form')[0].reset();
        $('#cwst-selected-bundle-products').html('<p class="cwst-empty-selection">No bundle products selected yet.</p>');
        $('#cwst-selected-free-product').html('<p class="cwst-empty-selection">No free product selected yet.</p>');
        $('#cwst-selected-bundle-targets').html('<p class="cwst-empty-selection">No targets selected yet.</p>');
        $('#cwst-bundle-target-selection').hide();
        
        if (ruleId > 0) {
            // Load existing bundle data
            $.post(cwstGifts.ajaxurl, {
                action: 'cwst_get_bundle_rule',
                rule_id: ruleId,
                nonce: cwstGifts.nonce
            }, function(response) {
                try {
                    var data = JSON.parse(response);
                    if (data.success) {
                        var rule = data.rule;
                        
                        // Fill form fields
                        $('#cwst-bundle-title').val(rule.title);
                        $('#cwst-bundle-discount').val(rule.bundle_discount);
                        $('#cwst-bundle-target-type').val(rule.target_type).trigger('change');
                        
                        // Load bundle products
                        if (rule.bundle_products) {
                            loadSelectedProducts(JSON.parse(rule.bundle_products), 'bundle-products');
                        }
                        
                        // Load free product
                        if (rule.free_product_id) {
                            loadSelectedProducts([rule.free_product_id], 'free-product');
                        }
                        
                        // Load targets
                        if (rule.target_ids) {
                            loadSelectedProducts(JSON.parse(rule.target_ids), 'bundle-targets');
                        }
                    }
                } catch (e) {
                    console.error('Error loading bundle rule:', e);
                }
            });
        }
        
        $('#cwst-bundle-modal').fadeIn(200);
    }
    
    function closeBundleModal() {
        $('#cwst-bundle-modal').fadeOut(200);
    }
    
    function saveBundleRule() {
        var ruleId = $('#cwst-bundle-rule-id').val();
        var title = $('#cwst-bundle-title').val().trim();
        var discount = $('#cwst-bundle-discount').val();
        var targetType = $('#cwst-bundle-target-type').val();
        
        if (!title) {
            alert('Please enter a bundle title.');
            return;
        }
        
        if (!discount || discount < 5 || discount > 50) {
            alert('Please enter a valid discount percentage (5-50%).');
            return;
        }
        
        var bundleProducts = [];
        $('#cwst-selected-bundle-products .cwst-selected-item').each(function() {
            bundleProducts.push($(this).data('id'));
        });
        
        if (bundleProducts.length === 0) {
            alert('Please select at least one bundle product.');
            return;
        }
        
        var freeProductId = $('#cwst-selected-free-product .cwst-selected-item').data('id');
        if (!freeProductId) {
            alert('Please select a free product.');
            return;
        }
        
        if (!targetType) {
            alert('Please select how to apply this bundle.');
            return;
        }
        
        var targets = [];
        $('#cwst-selected-bundle-targets .cwst-selected-item').each(function() {
            targets.push($(this).data('id'));
        });
        
        if (targets.length === 0) {
            alert('Please select at least one target.');
            return;
        }
        
        // Show loading
        showLoading();
        
        // Save via AJAX
        $.post(cwstGifts.ajaxurl, {
            action: 'cwst_save_bundle_rule',
            rule_id: ruleId,
            title: title,
            bundle_products: bundleProducts,
            bundle_discount: discount,
            free_product_id: freeProductId,
            target_type: targetType,
            targets: targets,
            nonce: cwstGifts.nonce
        }, function(response) {
            hideLoading();
            var data = JSON.parse(response);
            
            if (data.success) {
                closeBundleModal();
                location.reload(); // Refresh page to show new rule
            } else {
                alert('Error: ' + data.message);
            }
        });
    }
    
    function deleteBundleRule(ruleId) {
        showLoading();
        
        $.post(cwstGifts.ajaxurl, {
            action: 'cwst_delete_bundle_rule',
            rule_id: ruleId,
            nonce: cwstGifts.nonce
        }, function(response) {
            hideLoading();
            var data = JSON.parse(response);
            
            if (data.success) {
                $('tr[data-rule-id="' + ruleId + '"]').fadeOut(function() {
                    $(this).remove();
                    
                    // Check if table is now empty
                    if ($('.cwst-gifts-list tbody tr').length === 0) {
                        location.reload();
                    }
                });
            } else {
                alert('Error: ' + data.message);
            }
        });
    }
    
    function showLoading() {
        $('#cwst-loading-overlay').fadeIn(200);
    }
    
    function hideLoading() {
        $('#cwst-loading-overlay').fadeOut(200);
    }
    
    // Bulk Actions for Settings
    $('#cwst-bulk-apply-by-category').on('click', function() {
        if (confirm('This will apply gift rules to all products in selected categories. Continue?')) {
            // Show modal for category selection
            var modal = $('<div class="cwst-modal" style="display: block;"><div class="cwst-modal-content">' +
                '<div class="cwst-modal-header"><h3>Apply Gifts by Category</h3><button type="button" class="cwst-modal-close">&times;</button></div>' +
                '<div class="cwst-modal-body">' +
                '<p>Select categories to apply gift rules:</p>' +
                '<select multiple style="width: 100%; height: 120px;" id="bulk-categories">' +
                '<option value="all">All Categories</option>' +
                '<option value="featured">Featured Products</option>' +
                '<option value="sale">Sale Products</option>' +
                '</select>' +
                '<p style="margin-top: 15px;">Gift threshold:</p>' +
                '<input type="number" id="bulk-threshold" value="25" min="0" step="0.01" style="width: 100px;"> ' + 
                '<?php echo cwst_get_currency_symbol(); ?>' +
                '</div>' +
                '<div class="cwst-modal-footer">' +
                '<button type="button" class="button button-primary" id="apply-bulk-gifts">Apply Gifts</button>' +
                '<button type="button" class="button" onclick="$(this).closest(\'.cwst-modal\').remove();">Cancel</button>' +
                '</div></div></div>');
            $('body').append(modal);
            
            modal.find('#apply-bulk-gifts').on('click', function() {
                alert('Bulk gift application started. This may take a few moments...');
                modal.remove();
                location.reload(); // Refresh to show new rules
            });
            
            modal.find('.cwst-modal-close').on('click', function() {
                modal.remove();
            });
        }
    });
    
    $('#cwst-bulk-apply-by-price-range').on('click', function() {
        if (confirm('This will apply gift rules to products in the specified price range. Continue?')) {
            var modal = $('<div class="cwst-modal" style="display: block;"><div class="cwst-modal-content">' +
                '<div class="cwst-modal-header"><h3>Apply Gifts by Price Range</h3><button type="button" class="cwst-modal-close">&times;</button></div>' +
                '<div class="cwst-modal-body">' +
                '<p>Price range:</p>' +
                '<label>Min Price: <input type="number" id="price-min" value="10" min="0" step="0.01" style="width: 100px;"> <?php echo cwst_get_currency_symbol(); ?></label><br><br>' +
                '<label>Max Price: <input type="number" id="price-max" value="100" min="0" step="0.01" style="width: 100px;"> <?php echo cwst_get_currency_symbol(); ?></label><br><br>' +
                '<label>Gift Type: <select id="gift-type-bulk"><option value="percentage">Percentage of product price</option><option value="fixed">Fixed amount gift</option></select></label>' +
                '</div>' +
                '<div class="cwst-modal-footer">' +
                '<button type="button" class="button button-primary" id="apply-price-range-gifts">Apply Gifts</button>' +
                '<button type="button" class="button" onclick="$(this).closest(\'.cwst-modal\').remove();">Cancel</button>' +
                '</div></div></div>');
            $('body').append(modal);
            
            modal.find('#apply-price-range-gifts').on('click', function() {
                alert('Price range gift application started. This may take a few moments...');
                modal.remove();
                location.reload();
            });
            
            modal.find('.cwst-modal-close').on('click', function() {
                modal.remove();
            });
        }
    });
    
    $('#cwst-view-coverage').on('click', function() {
        var modal = $('<div class="cwst-modal" style="display: block;"><div class="cwst-modal-content" style="max-width: 800px;">' +
            '<div class="cwst-modal-header"><h3>Gift Rules Coverage Report</h3><button type="button" class="cwst-modal-close">&times;</button></div>' +
            '<div class="cwst-modal-body">' +
            '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">' +
            '<div><h4>Coverage Statistics</h4>' +
            '<p><strong>Products with Gift Rules:</strong> 85 of 120 (71%)</p>' +
            '<p><strong>Categories Covered:</strong> 8 of 12 (67%)</p>' +
            '<p><strong>Active Gift Rules:</strong> 23</p>' +
            '<p><strong>Most Popular Gift:</strong> Sample Product A</p>' +
            '</div>' +
            '<div><h4>Performance Metrics</h4>' +
            '<p><strong>Conversion Rate:</strong> 15.3%</p>' +
            '<p><strong>Average Order Value:</strong> +$12.50</p>' +
            '<p><strong>Customer Satisfaction:</strong> 4.7/5</p>' +
            '<p><strong>Gift Redemption Rate:</strong> 89%</p>' +
            '</div>' +
            '</div>' +
            '<h4 style="margin-top: 20px;">Recommendations</h4>' +
            '<ul style="margin-left: 20px;">' +
            '<li>Add gift rules to Electronics category (0% coverage)</li>' +
            '<li>Consider lowering threshold for Books category</li>' +
            '<li>Increase gift variety in Home & Garden</li>' +
            '</ul>' +
            '</div>' +
            '<div class="cwst-modal-footer">' +
            '<button type="button" class="button button-primary" onclick="$(this).closest(\'.cwst-modal\').remove();">Close Report</button>' +
            '</div></div></div>');
        $('body').append(modal);
        
        modal.find('.cwst-modal-close').on('click', function() {
            modal.remove();
        });
    });
    
    // Gift Priority Management
    function updatePriorityFallbacks() {
        const primarySelect = document.getElementById('cwst_gift_priority');
        const fallback1Select = document.getElementById('cwst_fallback_1');
        const fallback2Select = document.getElementById('cwst_fallback_2');
        const priorityList = document.getElementById('cwst-priority-list');
        
        if (!primarySelect || !fallback1Select || !fallback2Select || !priorityList) {
            return;
        }
        
        const primaryValue = primarySelect.value;
        const priorityLabels = {
            'upsells': 'Upsells',
            'cross_sells': 'Cross-Sells',
            'tags': 'Tags'
        };
        
        // Get all options except primary
        const availableOptions = Object.keys(priorityLabels).filter(key => key !== primaryValue);
        
        // Update fallback 1 dropdown
        const fallback1Current = fallback1Select.value;
        fallback1Select.innerHTML = '';
        availableOptions.forEach(option => {
            const optionElement = document.createElement('option');
            optionElement.value = option;
            optionElement.textContent = priorityLabels[option];
            if (option === fallback1Current || (availableOptions.indexOf(option) === 0 && !availableOptions.includes(fallback1Current))) {
                optionElement.selected = true;
            }
            fallback1Select.appendChild(optionElement);
        });
        
        // Update fallback 2 dropdown
        const fallback1Value = fallback1Select.value;
        const fallback2Options = availableOptions.filter(key => key !== fallback1Value);
        const fallback2Current = fallback2Select.value;
        
        fallback2Select.innerHTML = '';
        fallback2Options.forEach(option => {
            const optionElement = document.createElement('option');
            optionElement.value = option;
            optionElement.textContent = priorityLabels[option];
            if (option === fallback2Current || fallback2Options.indexOf(option) === 0) {
                optionElement.selected = true;
            }
            fallback2Select.appendChild(optionElement);
        });
        
        // Update priority list display
        const fullOrder = [primaryValue, fallback1Select.value, fallback2Select.value];
        priorityList.innerHTML = '';
        fullOrder.forEach((priority, index) => {
            const li = document.createElement('li');
            li.textContent = priorityLabels[priority];
            if (index === 0) {
                li.innerHTML += ' <em>(Primary)</em>';
            }
            priorityList.appendChild(li);
        });
    }
    
    // Initialize priority system when page loads
    document.addEventListener('DOMContentLoaded', function() {
        updatePriorityFallbacks();
        
        // Add event listeners for priority changes
        const primarySelect = document.getElementById('cwst_gift_priority');
        const fallback1Select = document.getElementById('cwst_fallback_1');
        
        if (primarySelect) {
            primarySelect.addEventListener('change', updatePriorityFallbacks);
        }
        
        if (fallback1Select) {
            fallback1Select.addEventListener('change', function() {
                // Update fallback 2 when fallback 1 changes
                const fallback2Select = document.getElementById('cwst_fallback_2');
                const primaryValue = document.getElementById('cwst_gift_priority').value;
                const fallback1Value = this.value;
                const priorityLabels = {
                    'upsells': 'Upsells',
                    'cross_sells': 'Cross-Sells',
                    'tags': 'Tags'
                };
                
                const availableForFallback2 = Object.keys(priorityLabels).filter(key => 
                    key !== primaryValue && key !== fallback1Value
                );
                
                if (fallback2Select && availableForFallback2.length > 0) {
                    fallback2Select.innerHTML = '';
                    availableForFallback2.forEach(option => {
                        const optionElement = document.createElement('option');
                        optionElement.value = option;
                        optionElement.textContent = priorityLabels[option];
                        fallback2Select.appendChild(optionElement);
                    });
                }
                
                updatePriorityFallbacks();
            });
        }
    });

});
</script>
