@echo off
cd /d "%~dp0"
where php >nul 2>nul
if errorlevel 1 (
 echo PHP not found. Install PHP 8.3+ and add its folder to PATH.
 pause
 exit /b 1
)
php artisan serve --host=127.0.0.1 --port=8000
goto end
:fail
echo Check PHP extensions and MySQL settings in .env.
:end
pause
