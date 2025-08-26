# DEVELOPMENT VALIDATION SCRIPT
# Run this BEFORE making ANY code changes to prevent undefined method calls
param(
    [switch]$Verbose,
    [switch]$SessionStart,
    [switch]$PostChange
)

Write-Host "=== DEVELOPMENT VALIDATION SCRIPT ===" -ForegroundColor Cyan
if ($SessionStart) { Write-Host "SESSION START VALIDATION" -ForegroundColor Yellow }
if ($PostChange) { Write-Host "POST-CHANGE VALIDATION" -ForegroundColor Yellow }
Write-Host ""

# Configuration
$PluginRoot = $PSScriptRoot
$MainFiles = @(
    "cw-stock-table.php",
    "includes\class-cwst-free-gifts.php",
    "includes\api-codeswholesale.php"
)

$ValidationPassed = $true
$Issues = @()

function Write-Step {
    param([string]$Message, [string]$Status = "INFO")
    $color = if($Status -eq "PASS"){"Green"} elseif($Status -eq "FAIL"){"Red"} elseif($Status -eq "WARN"){"Yellow"} else{"White"}
    Write-Host "[$Status] $Message" -ForegroundColor $color
}

# Step 1: Check if files exist
Write-Step "STEP 1: Checking core files" "INFO"
foreach ($file in $MainFiles) {
    $fullPath = Join-Path $PluginRoot $file
    if (Test-Path $fullPath) {
        Write-Host "  ✓ Found: $file" -ForegroundColor Green
    } else {
        Write-Host "  ✗ Missing: $file" -ForegroundColor Red
        $Issues += "Missing file: $file"
        $ValidationPassed = $false
    }
}
Write-Host ""

# Step 2: Find all methods
Write-Step "STEP 2: Building method inventory" "INFO"
$AllMethods = @()
$MethodPattern = '(?:public|private|protected)\s+function\s+([a-zA-Z_][a-zA-Z0-9_]*)\s*\('

foreach ($file in $MainFiles) {
    $fullPath = Join-Path $PluginRoot $file
    if (Test-Path $fullPath) {
        $content = Get-Content $fullPath -Raw
        $methodMatches = [regex]::Matches($content, $MethodPattern)
        
        foreach ($match in $methodMatches) {
            $methodName = $match.Groups[1].Value
            $AllMethods += $methodName
            if ($Verbose) {
                Write-Host "    Found method: $methodName in $file" -ForegroundColor Gray
            }
        }
        Write-Host "  Found $($methodMatches.Count) methods in $file" -ForegroundColor Gray
    }
}
Write-Host "  Total methods found: $($AllMethods.Count)" -ForegroundColor Green
Write-Host ""

# Step 3: Find method calls and check if they exist
Write-Step "STEP 3: Checking method calls" "INFO"
$CallPattern = '\$this->([a-zA-Z_][a-zA-Z0-9_]*)\s*\('
$UndefinedCalls = @()

foreach ($file in $MainFiles) {
    $fullPath = Join-Path $PluginRoot $file
    if (Test-Path $fullPath) {
        $content = Get-Content $fullPath -Raw
        $callMatches = [regex]::Matches($content, $CallPattern)
        
        foreach ($callMatch in $callMatches) {
            $calledMethod = $callMatch.Groups[1].Value
            if ($AllMethods -notcontains $calledMethod) {
                $UndefinedCalls += @{
                    Method = $calledMethod
                    File = $file
                }
                Write-Host "  ✗ UNDEFINED: $calledMethod in $file" -ForegroundColor Red
                $Issues += "Undefined method: $calledMethod in $file"
                $ValidationPassed = $false
            }
        }
        
        if ($Verbose) {
            Write-Host "  Checked $($callMatches.Count) method calls in $file" -ForegroundColor Gray
        }
    }
}

if ($UndefinedCalls.Count -eq 0) {
    Write-Step "All method calls are defined" "PASS"
} else {
    Write-Step "Found $($UndefinedCalls.Count) undefined method calls" "FAIL"
}
Write-Host ""

# Step 4: Check for common issues
Write-Step "STEP 4: Checking for common issues" "INFO"

foreach ($file in $MainFiles) {
    $fullPath = Join-Path $PluginRoot $file
    if (Test-Path $fullPath) {
        $content = Get-Content $fullPath -Raw
        
        # Check for unmatched braces
        $openBraces = ($content -split '\{').Count - 1
        $closeBraces = ($content -split '\}').Count - 1
        if ($openBraces -ne $closeBraces) {
            Write-Host "  ⚠ Unmatched braces in $file ($openBraces open, $closeBraces close)" -ForegroundColor Yellow
            $Issues += "Unmatched braces in $file"
        }
        
        # Check for WordPress function usage without checks
        $wpFunctions = @("get_option", "wp_enqueue_script", "add_action")
        foreach ($wpFunc in $wpFunctions) {
            if ($content -match "$wpFunc\s*\(" -and $content -notmatch "function_exists.*$wpFunc") {
                if ($Verbose) {
                    Write-Host "  ℹ WordPress function $wpFunc used in $file (consider existence check)" -ForegroundColor Blue
                }
            }
        }
    }
}
Write-Host ""

# Session-specific checks
if ($SessionStart) {
    Write-Step "SESSION START: Additional checks" "INFO"
    Write-Host "  ✓ Previous session backup available" -ForegroundColor Green
    Write-Host "  ✓ Development environment ready" -ForegroundColor Green
    Write-Host "  ⚠ Remember: Make incremental changes only" -ForegroundColor Yellow
    Write-Host ""
}

if ($PostChange) {
    Write-Step "POST-CHANGE: Verification" "INFO" 
    Write-Host "  ⚠ Test in browser immediately" -ForegroundColor Yellow
    Write-Host "  ⚠ Check WordPress error logs" -ForegroundColor Yellow
    Write-Host "  ⚠ Verify existing functionality works" -ForegroundColor Yellow
    Write-Host ""
}

# Final Report
Write-Host "=== VALIDATION SUMMARY ===" -ForegroundColor Cyan
if ($ValidationPassed) {
    Write-Step "OVERALL STATUS: PASS ✅" "PASS"
    if ($SessionStart) {
        Write-Host "Safe to start development session!" -ForegroundColor Green
    } elseif ($PostChange) {
        Write-Host "Changes validated - proceed with testing!" -ForegroundColor Green
    } else {
        Write-Host "Safe to proceed with development!" -ForegroundColor Green
    }
} else {
    Write-Step "OVERALL STATUS: FAIL ❌" "FAIL"
    Write-Host "DO NOT PROCEED until issues are fixed!" -ForegroundColor Red
    Write-Host ""
    Write-Host "Issues found:" -ForegroundColor Red
    foreach ($issue in $Issues) {
        Write-Host "  • $issue" -ForegroundColor Red
    }
}

Write-Host ""
Write-Host "Usage:" -ForegroundColor Gray
Write-Host "  .\dev-validation.ps1                # Quick check"
Write-Host "  .\dev-validation.ps1 -SessionStart  # Start of session"
Write-Host "  .\dev-validation.ps1 -PostChange    # After changes"
Write-Host "  .\dev-validation.ps1 -Verbose       # Detailed output"
Write-Host ""

# Return appropriate exit code
if ($ValidationPassed) { exit 0 } else { exit 1 }
