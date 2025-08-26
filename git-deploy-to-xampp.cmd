@echo off
REM Git-based deployment to XAMPP
REM Replaces complex PowerShell workflow scripts

echo.
echo =====================================
echo   CW Stock Table - Git Deployment
echo =====================================
echo.

REM Get current branch name
for /f "tokens=*" %%i in ('git branch --show-current') do set CURRENT_BRANCH=%%i

echo Current branch: %CURRENT_BRANCH%
echo.

REM Safety check - don't deploy from experimental branches
if "%CURRENT_BRANCH%"=="experiment*" (
    echo WARNING: Cannot deploy experimental branch to XAMPP!
    echo Switch to a stable branch first.
    pause
    exit /b 1
)

echo Deploying %CURRENT_BRANCH% to XAMPP...
echo.

REM Deploy current branch state to XAMPP
robocopy . "C:\xampp\htdocs\wordpress\wp-content\plugins\cw-stock-table" /E /XD .git backups node_modules vendor

if %ERRORLEVEL% LSS 8 (
    echo.
    echo SUCCESS: Plugin deployed to XAMPP
    echo Branch: %CURRENT_BRANCH%
    echo Ready for testing at: http://localhost/wordpress
) else (
    echo.
    echo ERROR: Deployment failed
)

echo.
pause
