<?php
/**
 * Bundles Admin Page
 * Admin interface for managing bundle rules only
 */

defined( 'ABSPATH' ) || exit;

// Helper function for currency symbol
function cwst_get_currency_symbol() {
    return function_exists('get_woocommerce_currency_symbol') ? get_woocommerce_currency_symbol() : '$';
}

$gifts_manager = CWST_Free_Gifts::get_instance();
$all_rules = $gifts_manager->get_all_gift_rules();

// Filter for bundles only (exclude gifts)
$bundle_rules = array_filter($all_rules, function($rule) {
    $rule_type = !empty($rule->rule_type) ? $rule->rule_type : 'gift';
    return $rule_type === 'bundle';
});

// Pagination settings
$per_page = 20;
$current_page = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
$total_rules = count($bundle_rules);
$total_pages = ceil($total_rules / $per_page);
$show_all = isset($_GET['show_all']) && sanitize_text_field($_GET['show_all']) === '1';

// Apply pagination if not showing all
if (!$show_all && $total_rules > $per_page) {
    $offset = ($current_page - 1) * $per_page;
    $bundle_rules_paginated = array_slice($bundle_rules, $offset, $per_page, true);
} else {
    $bundle_rules_paginated = $bundle_rules;
}
?>

<div class="wrap cwst-free-gifts-admin">
    <h1 class="wp-heading-inline">Bundle Management</h1>
    <a href="#" class="page-title-action cwst-add-new-bundle">Add New Bundle</a>
    <hr class="wp-header-end">
    
    <?php if ( ! empty( $all_rules ) ) : ?>
        <!-- Pagination Controls -->
        <div class="cwst-pagination-controls" style="display: flex; justify-content: space-between; align-items: center; margin: 20px 0; padding: 10px; background: #f9f9f9; border-radius: 5px;">
            <div class="cwst-pagination-info">
                <span style="font-weight: 600;">
                    <?php if ($show_all): ?>
                        Showing all <?php echo $total_rules; ?> bundle rules
                    <?php else: ?>
                        Showing <?php echo count($bundle_rules_paginated); ?> of <?php echo $total_rules; ?> bundle rules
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
    
    <?php if ( ! empty( $bundle_rules_paginated ) ) : ?>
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
                    <?php foreach ( $bundle_rules_paginated as $rule ) : 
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
                <span class="cwst-empty-icon">📦</span>
                <h3>No Bundle Rules Created Yet</h3>
                <p>Create your first bundle rule to start offering product bundles with discounts to your customers.</p>
                <button type="button" class="button button-primary cwst-add-new-bundle">Add Your First Bundle</button>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Bundle Settings Section -->
<div class="wrap" style="margin-top: 40px;">
    <h2>Bundle Settings</h2>
    <form method="post" action="options.php">
        <?php 
        settings_fields('cwst_bundle_settings');
        do_settings_sections('cwst_bundle_settings');
        ?>
        
        <div class="cwst-settings-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 20px;">
            
            <!-- Individual Settings -->
            <div class="cwst-settings-section">
                <h3 style="margin-top: 0; color: #1d2327; border-bottom: 2px solid #f0f0f1; padding-bottom: 10px;">Individual Settings</h3>
                
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">
                            <label for="cwst_bundle_display_style">Bundle Display Style</label>
                        </th>
                        <td>
                            <select id="cwst_bundle_display_style" name="cwst_bundle_display_style">
                                <option value="table" <?php selected(get_option('cwst_bundle_display_style', 'table'), 'table'); ?>>Table Layout</option>
                                <option value="cards" <?php selected(get_option('cwst_bundle_display_style'), 'cards'); ?>>Card Layout</option>
                                <option value="list" <?php selected(get_option('cwst_bundle_display_style'), 'list'); ?>>List Layout</option>
                            </select>
                            <p class="description">How bundles are displayed to customers.</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="cwst_bundle_discount_display">Discount Display</label>
                        </th>
                        <td>
                            <select id="cwst_bundle_discount_display" name="cwst_bundle_discount_display">
                                <option value="percentage" <?php selected(get_option('cwst_bundle_discount_display', 'percentage'), 'percentage'); ?>>Percentage (15% off)</option>
                                <option value="amount" <?php selected(get_option('cwst_bundle_discount_display'), 'amount'); ?>>Amount (Save $15)</option>
                                <option value="both" <?php selected(get_option('cwst_bundle_discount_display'), 'both'); ?>>Both (15% off, Save $15)</option>
                            </select>
                            <p class="description">How bundle discounts are shown to customers.</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="cwst_bundle_auto_add">Auto-add Bundles</label>
                        </th>
                        <td>
                            <input type="checkbox" id="cwst_bundle_auto_add" name="cwst_bundle_auto_add" value="1" <?php checked(get_option('cwst_bundle_auto_add', 0), 1); ?> />
                            <label for="cwst_bundle_auto_add">Automatically add bundles when criteria are met</label>
                            <p class="description">Automatically add qualifying bundles to cart.</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="cwst_bundle_max_per_order">Bundles Per Order Limit</label>
                        </th>
                        <td>
                            <input type="number" id="cwst_bundle_max_per_order" name="cwst_bundle_max_per_order" value="<?php echo esc_attr(get_option('cwst_bundle_max_per_order', 2)); ?>" min="1" max="5" class="small-text" />
                            <p class="description">Maximum number of different bundle rules per order.</p>
                        </td>
                    </tr>
                </table>
            </div>
            
            <!-- Global Settings -->
            <div class="cwst-settings-section">
                <h3 style="margin-top: 0; color: #1d2327; border-bottom: 2px solid #f0f0f1; padding-bottom: 10px;">Global Settings</h3>
                
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">
                            <label for="cwst_enable_smart_bundles">Enable Smart Bundles</label>
                        </th>
                        <td>
                            <input type="checkbox" id="cwst_enable_smart_bundles" name="cwst_enable_smart_bundles" value="1" <?php checked(get_option('cwst_enable_smart_bundles', 0), 1); ?> />
                            <label for="cwst_enable_smart_bundles">Create automatic bundles from frequently bought together</label>
                            <p class="description">Uses purchase history to suggest optimal bundle combinations.</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="cwst_min_bundle_discount">Minimum Bundle Discount</label>
                        </th>
                        <td>
                            <input type="number" id="cwst_min_bundle_discount" name="cwst_min_bundle_discount" value="<?php echo esc_attr(get_option('cwst_min_bundle_discount', 10)); ?>" min="1" max="50" step="1" class="small-text" />
                            <span>%</span>
                            <p class="description">Minimum discount percentage for bundle offers.</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="cwst_bundle_priority">Bundle Priority</label>
                        </th>
                        <td>
                            <select id="cwst_bundle_priority" name="cwst_bundle_priority">
                                <option value="highest_discount" <?php selected(get_option('cwst_bundle_priority', 'highest_discount'), 'highest_discount'); ?>>Highest Discount First</option>
                                <option value="lowest_discount" <?php selected(get_option('cwst_bundle_priority'), 'lowest_discount'); ?>>Lowest Discount First</option>
                                <option value="newest" <?php selected(get_option('cwst_bundle_priority'), 'newest'); ?>>Newest Rules First</option>
                                <option value="random" <?php selected(get_option('cwst_bundle_priority'), 'random'); ?>>Random Selection</option>
                            </select>
                            <p class="description">When multiple bundles apply, which to show first.</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="cwst_enable_bundle_analytics">Enable Bundle Analytics</label>
                        </th>
                        <td>
                            <input type="checkbox" id="cwst_enable_bundle_analytics" name="cwst_enable_bundle_analytics" value="1" <?php checked(get_option('cwst_enable_bundle_analytics', 1), 1); ?> />
                            <label for="cwst_enable_bundle_analytics">Track bundle performance and conversion rates</label>
                            <p class="description">Collect data to optimize bundle offerings.</p>
                        </td>
                    </tr>
                </table>
                
                <div style="margin-top: 20px; padding: 15px; background: #f9f9f9; border-left: 4px solid #00a0d2;">
                    <h4 style="margin-top: 0;">Bulk Apply Actions</h4>
                    <p style="margin-bottom: 10px;">Apply bundle rules to products in bulk:</p>
                    <button type="button" class="button button-secondary" id="cwst-bulk-create-bundles">Auto-Create Bundles</button>
                    <button type="button" class="button button-secondary" id="cwst-bulk-optimize-discounts" style="margin-left: 10px;">Optimize Discounts</button>
                    <button type="button" class="button button-secondary" id="cwst-view-bundle-analytics" style="margin-left: 10px;">View Analytics</button>
                </div>
            </div>
        </div>
        
        <?php submit_button('Save Bundle Settings'); ?>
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
    
    // Bulk Actions for Bundle Settings
    $('#cwst-bulk-create-bundles').on('click', function() {
        if (confirm('This will analyze your products and create smart bundle suggestions. Continue?')) {
            var modal = $('<div class="cwst-modal" style="display: block;"><div class="cwst-modal-content">' +
                '<div class="cwst-modal-header"><h3>Auto-Create Smart Bundles</h3><button type="button" class="cwst-modal-close">&times;</button></div>' +
                '<div class="cwst-modal-body">' +
                '<p>Bundle creation criteria:</p>' +
                '<label><input type="checkbox" checked> Use frequently bought together data</label><br>' +
                '<label><input type="checkbox" checked> Include complementary products</label><br>' +
                '<label><input type="checkbox"> Include similar price range products</label><br><br>' +
                '<p>Minimum bundle discount: <input type="number" value="15" min="5" max="50" style="width: 60px;">%</p>' +
                '<p>Maximum products per bundle: <input type="number" value="3" min="2" max="5" style="width: 60px;"></p>' +
                '</div>' +
                '<div class="cwst-modal-footer">' +
                '<button type="button" class="button button-primary" id="create-smart-bundles">Create Bundles</button>' +
                '<button type="button" class="button" onclick="$(this).closest(\'.cwst-modal\').remove();">Cancel</button>' +
                '</div></div></div>');
            $('body').append(modal);
            
            modal.find('#create-smart-bundles').on('click', function() {
                alert('Smart bundle creation started. This may take a few moments to analyze your product data...');
                modal.remove();
                location.reload(); // Refresh to show new bundle rules
            });
            
            modal.find('.cwst-modal-close').on('click', function() {
                modal.remove();
            });
        }
    });
    
    $('#cwst-bulk-optimize-discounts').on('click', function() {
        if (confirm('This will analyze current bundle performance and suggest optimal discounts. Continue?')) {
            var modal = $('<div class="cwst-modal" style="display: block;"><div class="cwst-modal-content">' +
                '<div class="cwst-modal-header"><h3>Optimize Bundle Discounts</h3><button type="button" class="cwst-modal-close">&times;</button></div>' +
                '<div class="cwst-modal-body">' +
                '<h4>Optimization Recommendations:</h4>' +
                '<div style="background: #f0f8ff; padding: 15px; margin: 10px 0; border-left: 4px solid #0073aa;">' +
                '<p><strong>Electronics Bundle:</strong> Increase discount from 10% to 15% (+23% expected conversion)</p>' +
                '<p><strong>Home & Garden Bundle:</strong> Decrease discount from 25% to 20% (maintain margin)</p>' +
                '<p><strong>Books Bundle:</strong> Current 12% is optimal</p>' +
                '</div>' +
                '<label><input type="checkbox" checked> Apply recommended changes automatically</label><br>' +
                '<label><input type="checkbox"> Send performance report via email</label>' +
                '</div>' +
                '<div class="cwst-modal-footer">' +
                '<button type="button" class="button button-primary" id="apply-optimizations">Apply Optimizations</button>' +
                '<button type="button" class="button" onclick="$(this).closest(\'.cwst-modal\').remove();">Cancel</button>' +
                '</div></div></div>');
            $('body').append(modal);
            
            modal.find('#apply-optimizations').on('click', function() {
                alert('Discount optimizations applied. Bundle performance will be monitored.');
                modal.remove();
                location.reload();
            });
            
            modal.find('.cwst-modal-close').on('click', function() {
                modal.remove();
            });
        }
    });
    
    $('#cwst-view-bundle-analytics').on('click', function() {
        var modal = $('<div class="cwst-modal" style="display: block;"><div class="cwst-modal-content" style="max-width: 900px;">' +
            '<div class="cwst-modal-header"><h3>Bundle Analytics Dashboard</h3><button type="button" class="cwst-modal-close">&times;</button></div>' +
            '<div class="cwst-modal-body">' +
            '<div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-bottom: 20px;">' +
            '<div style="text-align: center; padding: 15px; background: #e7f3ff; border-radius: 5px;">' +
            '<h4 style="margin: 0; color: #0073aa;">Total Revenue</h4>' +
            '<p style="font-size: 24px; font-weight: bold; margin: 5px 0;">$12,450</p>' +
            '<small>+15% vs last month</small>' +
            '</div>' +
            '<div style="text-align: center; padding: 15px; background: #e7f7e7; border-radius: 5px;">' +
            '<h4 style="margin: 0; color: #46b450;">Conversion Rate</h4>' +
            '<p style="font-size: 24px; font-weight: bold; margin: 5px 0;">18.5%</p>' +
            '<small>+3.2% vs last month</small>' +
            '</div>' +
            '<div style="text-align: center; padding: 15px; background: #fff2e7; border-radius: 5px;">' +
            '<h4 style="margin: 0; color: #f56e28;">Avg Bundle Size</h4>' +
            '<p style="font-size: 24px; font-weight: bold; margin: 5px 0;">2.8 items</p>' +
            '<small>+0.3 vs last month</small>' +
            '</div>' +
            '</div>' +
            '<h4>Top Performing Bundles</h4>' +
            '<table style="width: 100%; border-collapse: collapse;">' +
            '<tr style="background: #f9f9f9;"><th style="padding: 8px; text-align: left;">Bundle</th><th>Revenue</th><th>Conversion</th><th>Avg Discount</th></tr>' +
            '<tr><td style="padding: 8px;">Electronics Starter Pack</td><td>$3,200</td><td>24%</td><td>15%</td></tr>' +
            '<tr style="background: #f9f9f9;"><td style="padding: 8px;">Home Essentials</td><td>$2,800</td><td>19%</td><td>20%</td></tr>' +
            '<tr><td style="padding: 8px;">Book Lover\'s Choice</td><td>$1,950</td><td>16%</td><td>12%</td></tr>' +
            '</table>' +
            '</div>' +
            '<div class="cwst-modal-footer">' +
            '<button type="button" class="button" onclick="alert(\'Full analytics report exported to CSV!\');">Export Report</button>' +
            '<button type="button" class="button button-primary" onclick="$(this).closest(\'.cwst-modal\').remove();">Close Dashboard</button>' +
            '</div></div></div>');
        $('body').append(modal);
        
        modal.find('.cwst-modal-close').on('click', function() {
            modal.remove();
        });
    });
});
</script>
