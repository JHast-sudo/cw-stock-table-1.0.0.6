# Development Validation System

## Quick Start

**Before ANY code changes:**
```powershell
.\dev-validation.ps1
```

**Only proceed if you see:**
```
[PASS] OVERALL STATUS: PASS ✅
Safe to proceed with development!
```

## What It Checks

1. **Method Inventory** - Finds all PHP methods in core files
2. **Method Calls** - Identifies `$this->method()` calls  
3. **Undefined Methods** - Flags methods that are called but don't exist
4. **Basic Syntax** - Checks for unmatched braces and common issues
5. **WordPress Integration** - Warns about unchecked function usage

## Files Analyzed

- `cw-stock-table.php` (main plugin file)
- `includes/class-cwst-free-gifts.php` (gifts system)
- `includes/api-codeswholesale.php` (API integration)

## Example Output

```
=== DEVELOPMENT VALIDATION SCRIPT ===

[INFO] STEP 1: Checking core files
  ✓ Found: cw-stock-table.php
  ✓ Found: includes\class-cwst-free-gifts.php
  ✓ Found: includes\api-codeswholesale.php

[INFO] STEP 2: Building method inventory
  Found 45 methods in cw-stock-table.php
  Found 67 methods in includes\class-cwst-free-gifts.php
  Found 23 methods in includes\api-codeswholesale.php
  Total methods found: 135

[INFO] STEP 3: Checking method calls
[PASS] All method calls are defined

[INFO] STEP 4: Checking for common issues

=== VALIDATION SUMMARY ===
[PASS] OVERALL STATUS: PASS ✅
Safe to proceed with development!
```

## If Validation Fails

**Example failure:**
```
[FAIL] STEP 3: Checking method calls
  ✗ UNDEFINED: get_product_tier_info in includes\class-cwst-free-gifts.php

[FAIL] OVERALL STATUS: FAIL ❌
DO NOT PROCEED until issues are fixed!

Issues found:
  • Undefined method: get_product_tier_info in includes\class-cwst-free-gifts.php
```

**Action required:**
1. **STOP** - Don't make any more changes
2. **FIX** - Add the missing method or use existing one
3. **RERUN** - `.\dev-validation.ps1` until it passes
4. **PROCEED** - Only when you get PASS status

## Usage Options

```powershell
# Quick validation (recommended for daily use)
.\dev-validation.ps1

# Detailed output (shows all methods found)
.\dev-validation.ps1 -Verbose
```

## Integration with Development Workflow

1. **Before starting work:** Run validation script
2. **After each change:** Run validation script
3. **Before committing:** Run validation script
4. **If building new features:** Run verbose validation

This prevents the exact issue we just faced - calling methods that don't exist!
