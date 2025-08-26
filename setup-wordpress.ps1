# WordPress Local Setup Script
# Run this script to complete WordPress setup

Write-Host "Setting up WordPress locally..." -ForegroundColor Green

# Step 1: Create database via MySQL command line
Write-Host "Creating database..." -ForegroundColor Yellow
$mysqlPath = "C:\xampp\mysql\bin\mysql.exe"
$createDbCommand = @"
CREATE DATABASE IF NOT EXISTS wordpress_local;
CREATE USER IF NOT EXISTS 'wp_user'@'localhost' IDENTIFIED BY 'wp_password';
GRANT ALL PRIVILEGES ON wordpress_local.* TO 'wp_user'@'localhost';
FLUSH PRIVILEGES;
"@

# Save SQL commands to a temporary file
$createDbCommand | Out-File -FilePath "C:\xampp\htdocs\create_db.sql" -Encoding UTF8

# Execute the SQL commands
& $mysqlPath -u root -e "source C:\xampp\htdocs\create_db.sql"

# Step 2: Configure wp-config.php
Write-Host "Configuring WordPress..." -ForegroundColor Yellow
$wpConfigPath = "C:\xampp\htdocs\wordpress\wp-config.php"
$wpConfigContent = Get-Content $wpConfigPath

# Replace database settings
$wpConfigContent = $wpConfigContent -replace "database_name_here", "wordpress_local"
$wpConfigContent = $wpConfigContent -replace "username_here", "wp_user"
$wpConfigContent = $wpConfigContent -replace "password_here", "wp_password"
$wpConfigContent = $wpConfigContent -replace "localhost", "localhost"

# Add debug settings
$debugSettings = @"

// Enable WP debugging
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
"@

$wpConfigContent += $debugSettings

# Save the modified config
$wpConfigContent | Out-File -FilePath $wpConfigPath -Encoding UTF8

# Step 3: Copy our plugin
Write-Host "Installing CWST plugin..." -ForegroundColor Yellow
$pluginSource = "C:\Users\PC\Downloads\Quick Download Games\Self Plugins\VS Code Work\cw-stock-table-1.0.0.6"
$pluginDest = "C:\xampp\htdocs\wordpress\wp-content\plugins\cw-stock-table"

if (Test-Path $pluginDest) {
    Remove-Item $pluginDest -Recurse -Force
}

Copy-Item $pluginSource $pluginDest -Recurse -Force

Write-Host "WordPress setup complete!" -ForegroundColor Green
Write-Host "Next steps:" -ForegroundColor Cyan
Write-Host "1. Make sure Apache and MySQL are running in XAMPP Control Panel" -ForegroundColor White
Write-Host "2. Visit http://localhost/wordpress to complete WordPress installation" -ForegroundColor White
Write-Host "3. Install WooCommerce plugin" -ForegroundColor White
Write-Host "4. Activate the CWST plugin" -ForegroundColor White

# Clean up
Remove-Item "C:\xampp\htdocs\create_db.sql" -ErrorAction SilentlyContinue
