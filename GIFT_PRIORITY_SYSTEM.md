# Gift Priority System Implementation

## Overview
Added a comprehensive Gift Priority system to the Automated Gifting section that allows users to control which linked products are used for automated gifts.

## Features Added

### 1. Primary Priority Selection
- **Setting**: `cwst_gift_priority`
- **Options**: Upsells, Cross-Sells, Tags
- **Default**: Upsells
- **Purpose**: Determines the primary method for finding automated gift products

### 2. Fallback Priority Order
- **Setting**: `cwst_gift_priority_fallback`
- **Type**: Array of remaining options
- **Purpose**: Defines what happens when primary method has no products
- **Smart Logic**: Automatically excludes the primary option from fallback choices

### 3. Dynamic Admin Interface
- **Real-time Updates**: Dropdowns update automatically when primary priority changes
- **Visual Priority List**: Shows the complete priority order (Primary → Fallback 1 → Fallback 2)
- **Conflict Prevention**: Ensures no duplicate priorities in the fallback chain

## How It Works

### Priority Resolution Process
1. **Primary Check**: System tries the selected primary priority method first
2. **Fallback 1**: If primary yields no products, tries first fallback option
3. **Fallback 2**: If fallback 1 also fails, tries final fallback option
4. **No Results**: If all methods fail, no automated gifts are shown

### Priority Methods

#### Upsells
- Uses WooCommerce product upsells (`get_upsell_ids()`)
- Products manually linked as "You may also like"
- Best for strategic product recommendations

#### Cross-Sells
- Uses WooCommerce cross-sells (`get_cross_sell_ids()`)
- Products shown in cart as "You may be interested in"
- Good for complementary products

#### Tags
- Finds products sharing the same product tags
- Automatic product discovery based on taxonomy
- Useful when manual linking isn't available
- Limited to 20 products for performance

### Cost-Based Filtering
- All priority methods respect the "Max Gift Cost" setting
- Only products under the cost threshold are eligible as gifts
- Uses proper cost price detection (CWS vs local stock)
- Sorts by price (cheapest first) for best value gifts

## Admin Interface

### Settings Location
- **Section**: Automated Gifting (in Free Gifts admin page)
- **Position**: After main toggles, before bulk actions

### User Experience
- **Primary Priority**: Single dropdown selection
- **Fallback Order**: Two sequential dropdowns that update automatically
- **Visual Feedback**: Priority list shows current order with clear labels
- **Smart Validation**: JavaScript prevents conflicting selections

### Setting Storage
- `cwst_gift_priority`: Single string value
- `cwst_gift_priority_fallback`: Array of two fallback options
- Both properly sanitized and validated

## Backend Implementation

### Updated Methods
- `get_automated_gifts()`: Now uses priority system instead of hardcoded upsells/cross-sells
- `get_products_by_priority_method()`: New helper method for each priority type
- `register_settings()`: Added new settings with proper validation

### Performance Considerations
- Tag-based queries limited to 20 products
- Early termination when products found (doesn't try all methods unnecessarily)
- Proper caching through WooCommerce product objects

### Error Handling
- Graceful fallback when products don't exist
- Logging for debugging priority method usage
- Safe defaults if settings are missing

## Example Usage Scenarios

### Scenario 1: Strategic Upselling
- **Primary**: Upsells (manually curated premium options)
- **Fallback 1**: Cross-Sells (related accessories)
- **Fallback 2**: Tags (similar products)

### Scenario 2: Category-Based Gifting
- **Primary**: Tags (automatic similar products)
- **Fallback 1**: Cross-Sells (complementary items)
- **Fallback 2**: Upsells (premium alternatives)

### Scenario 3: Accessories First
- **Primary**: Cross-Sells (accessories and add-ons)
- **Fallback 1**: Tags (similar products)
- **Fallback 2**: Upsells (upgrade options)

## Benefits
- **Flexibility**: Store owners can choose the best strategy for their products
- **Automation**: Reduces manual gift rule creation
- **Intelligence**: Falls back gracefully when preferred methods have no products
- **Performance**: Only tries methods until products are found
- **User-Friendly**: Clear interface with real-time feedback

## Technical Notes
- Fully integrated with existing cost price detection system
- Respects all existing gift limits (per product, per order)
- Compatible with both CWS and local stock products
- JavaScript-enhanced admin interface with no external dependencies
