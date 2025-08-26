# 🔧 Free Gifts Frontend Modal Troubleshooting Guide

## 🚨 **Issue:** Modal not showing on frontend

### **Immediate Testing Steps**

#### **Step 1: Check Basic System Status**
Upload `test-free-gifts-status.php` to your WordPress root and visit it in browser.
This will show you:
- ✅ If Free Gifts class is loaded
- ✅ If database table exists  
- ✅ If any gift rules exist
- ✅ If WooCommerce is active

#### **Step 2: Test with Shortcode**
Add this shortcode to any page or post:
```
[cwst_test_gifts]
```

Or test with specific product:
```
[cwst_test_gifts product_id="123"]
```

#### **Step 3: Check HTML Source**
View page source on product page and look for:
```html
<!-- CWST Free Gifts: System disabled in settings -->
<!-- CWST Free Gifts: No valid WooCommerce product found -->
<!-- CWST Free Gifts: No applicable gifts found for product ID X -->
<!-- CWST Free Gifts: Found X applicable gifts -->
```

---

## 🎯 **Most Likely Causes & Solutions**

### **1. No Gift Rules Created** ⭐ *MOST COMMON*
**Symptoms:** No modal, no debug output
**Solution:** 
1. Go to WP Admin → CW Stock Table → Free Gifts
2. Click "Add New Rule"  
3. Create a test rule:
   - Title: "Test Gift"
   - Select some gift products
   - Target: "All Products" or specific product
   - Status: Active
4. Save and test

### **2. Free Gifts System Disabled**
**Symptoms:** Debug shows "System disabled"
**Solution:**
1. Go to WP Admin → Settings → CWST Free Gifts
2. Make sure "Enable Free Gifts" is checked
3. Save settings

### **3. Gift Rules Target Wrong Products**
**Symptoms:** Debug shows "No applicable gifts found"
**Solution:**
1. Edit your gift rule
2. Change Target Type to "All Products" for testing
3. Or add the specific product ID you're testing

### **4. CSS/JS Not Loading**
**Symptoms:** HTML appears but no styling/functionality
**Solution:**
1. Check browser console for errors
2. Verify files exist:
   - `/wp-content/plugins/cw-stock-table/assets/css/cwst-free-gifts.css`
   - `/wp-content/plugins/cw-stock-table/assets/js/cwst-free-gifts-frontend.js`

### **5. Theme Compatibility**
**Symptoms:** Modal appears but layout broken
**Solution:**
1. Test with default WordPress theme
2. Check for CSS conflicts
3. Try different hook positions (see Advanced Solutions)

---

## 🔧 **Advanced Debugging**

### **Enable WordPress Debug Mode**
Add to `wp-config.php`:
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

### **Check Error Logs**
Look in `/wp-content/debug.log` for PHP errors

### **Test Different Hook Positions**
Edit `class-cwst-free-gifts.php` line 72:
```php
// Try different positions:
add_action( 'woocommerce_single_product_summary', array( $this, 'display_product_gifts' ), 5 );  // Very early
add_action( 'woocommerce_single_product_summary', array( $this, 'display_product_gifts' ), 35 ); // After price
add_action( 'woocommerce_after_single_product_summary', array( $this, 'display_product_gifts' ), 5 ); // After tabs
```

### **Force Display Test**
Add this to your theme's `functions.php` for testing:
```php
function force_cwst_gifts_test() {
    if (is_product() && class_exists('CWST_Free_Gifts')) {
        echo '<div style="background: yellow; padding: 20px;">FORCE TEST: Free Gifts should appear below</div>';
        $gifts = new CWST_Free_Gifts();
        $gifts->display_product_gifts();
    }
}
add_action('woocommerce_single_product_summary', 'force_cwst_gifts_test', 99);
```

---

## 📋 **Quick Checklist**

- [ ] Free Gifts system enabled in settings
- [ ] At least one gift rule created
- [ ] Gift rule status = "Active"  
- [ ] Gift rule has products assigned
- [ ] Gift rule targets correct products/categories
- [ ] WooCommerce is active
- [ ] Testing on actual product page
- [ ] No PHP errors in logs
- [ ] CSS/JS files accessible
- [ ] Browser console shows no errors

---

## 🚀 **Emergency Quick Fix**

If nothing works, try this **minimal test**:

1. **Create a simple gift rule:**
   - Title: "Emergency Test"
   - Target: "All Products"
   - Add ANY product as gift
   - Status: Active

2. **Add this code temporarily to your theme's `functions.php`:**
```php
function emergency_gift_test() {
    if (is_product()) {
        echo '<div style="background: red; color: white; padding: 20px; margin: 20px 0;">
                <h3>🎁 EMERGENCY GIFT TEST</h3>
                <p>If you see this, the hook is working!</p>
                <button onclick="alert(\'Gift modal would appear here\')">Test Gift Button</button>
              </div>';
    }
}
add_action('woocommerce_single_product_summary', 'emergency_gift_test', 25);
```

3. **If you see the red box:** Hook position works, issue is with Free Gifts logic
4. **If no red box:** Theme doesn't support WooCommerce hooks properly

---

## 📞 **Still Not Working?**

1. **Use the shortcode test:** `[cwst_test_gifts]` on any page
2. **Check the status file:** Upload and run `test-free-gifts-status.php`
3. **Look for debug comments:** View page source for `<!-- CWST Free Gifts: ... -->`
4. **Try emergency test:** Add the emergency code above

The debug output will tell us exactly where the issue is!
