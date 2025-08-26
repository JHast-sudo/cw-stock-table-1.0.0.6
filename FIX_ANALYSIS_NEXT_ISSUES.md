# Fix Analysis: Next Two Critical Issues

## Issue #1: Default Gift Selections Don't Auto-Add to Cart

### Problem
When the shortcode displays default gifts on page load, they are shown as selected but don't automatically get added to the cart when the main product is purchased. Users must manually interact with the gifts to select them before they're included.

### Root Cause
The shortcode sets up `$initial_selected` array with default gifts, but there's no mechanism to:
1. Store these default selections in the session
2. Auto-add these default gifts when the main product is added to cart

### Solution Strategy
1. **Auto-store default selections**: When shortcode loads, automatically set the default gift selections in the WooCommerce session
2. **Enhanced session management**: Ensure session data persists and is accessible during add-to-cart
3. **Fallback mechanism**: If no manual selection is made, use the default gifts during cart processing

### Implementation Location
- Line ~2110: After `$initial_selected` is built, store it in session
- Line ~2540: Enhanced session checking in `handle_add_to_cart` method

---

## Issue #2: Gift Items Added at Full Price Instead of Free

### Problem
Gift items are being added to the cart but show their full price instead of being free (€0.00). This defeats the purpose of the "free gifts" system.

### Root Cause
The critical `woocommerce_before_calculate_totals` hook is completely missing from the current implementation. While there's a display price filter (`set_gift_price`), it only affects the visual display and doesn't actually modify the cart calculations.

### Current Implementation Gap
```php
// MISSING: The crucial cart calculation hook
add_action( 'woocommerce_before_calculate_totals', array( $this, 'set_gift_cart_price' ), 10, 1 );
```

### Solution Strategy
1. **Add missing hook**: Register the `woocommerce_before_calculate_totals` action
2. **Create cart price method**: New method to set actual cart item prices to 0
3. **Enhanced gift detection**: Ensure proper identification of gift items in cart

### Implementation Location
- Line ~146: Add the missing hook in `register_woocommerce_hooks()`
- Line ~880: Create new `set_gift_cart_price()` method for actual price modification

---

## Documentation Reference
Based on STAGE-2A-INTEGRATION-GUIDE.md, the correct implementation should include:

```php
// Cart Item Structure
$cart_item_data = array(
    'cwst_free_gift' => true,
    'cwst_gift_id' => $gift_id,
    'cwst_original_price' => $gift->get_price(),
    'cwst_gift_rule_id' => $rule_id
);

// Price Override Hook
add_action('woocommerce_before_calculate_totals', array($this, 'set_gift_price'));

public function set_gift_price($cart) {
    foreach ($cart->get_cart() as $cart_item) {
        if (isset($cart_item['cwst_free_gift'])) {
            $cart_item['data']->set_price(0);
        }
    }
}
```

---

## Priority
Both issues are **CRITICAL** for user experience:
- Issue #1: Breaks the "default gift" user experience
- Issue #2: Breaks the "free" in "free gifts"

These should be fixed together as they're part of the core gift functionality.
