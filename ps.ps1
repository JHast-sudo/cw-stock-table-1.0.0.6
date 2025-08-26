# SIMPLE WORKING SNAPSHOT
param([string]$Achievement)

$timestamp = Get-Date -Format "yyyy-MM-dd_HH-mm-ss"
$backupName = "WORKING_Backup_${timestamp}_${Achievement}"
$backupPath = "backups\$backupName"

Write-Host "Creating backup: $backupName" -ForegroundColor Green

# Create directory
New-Item -ItemType Directory -Path $backupPath -Force

# Copy main file with explicit full paths
$currentDir = Get-Location
$sourceFile = Join-Path $currentDir "cw-stock-table.php"
$targetFile = Join-Path $currentDir "$backupPath\cw-stock-table.php"

Write-Host "Source: $sourceFile"
Write-Host "Target: $targetFile"

# Test source exists
if (Test-Path $sourceFile) {
    Write-Host "✅ Source file found" -ForegroundColor Green
    
    # Copy with explicit full paths
    Copy-Item -Path $sourceFile -Destination $targetFile -Force
    
    # Verify copy
    if (Test-Path $targetFile) {
        Write-Host "✅ MAIN FILE COPIED SUCCESSFULLY!" -ForegroundColor Green
    } else {
        Write-Host "❌ COPY FAILED!" -ForegroundColor Red
    }
} else {
    Write-Host "❌ Source file not found!" -ForegroundColor Red
}

# Copy directories simply
$directories = @("admin", "includes", "assets", "js", "templates")
foreach ($dir in $directories) {
    if (Test-Path $dir) {
        Copy-Item $dir "$backupPath\" -Recurse -Force
        Write-Host "✅ Copied $dir" -ForegroundColor Green
    }
}

Write-Host "✅ BACKUP COMPLETE: $backupPath" -ForegroundColor Green
