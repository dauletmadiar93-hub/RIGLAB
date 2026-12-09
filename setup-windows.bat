@echo off
cd /d "%~dp0"
where php >nul 2>nul
if errorlevel 1 (
 echo PHP not found. Install PHP 8.3+ and add its folder to PATH.
 pause
 exit /b 1
)
if not exist .env copy .env.example .env
php artisan key:generate
if errorlevel 1 goto fail
php artisan migrate --seed
if errorlevel 1 goto fail
echo RIGLAB ready. Run start-windows.bat.
goto end
:fail
echo Check PHP extensions and MySQL settings in .env.
:end
pause
