@echo off
REM HMIS production optimize script (run on server after deploy)
cd /d "%~dp0"

php artisan optimize:clear
php artisan config:cache
REM Do NOT run route:cache when the app is served from a subdirectory
REM (e.g. http://localhost/hospital/public/). Laravel's compiled matcher
REM strips the trailing slash and breaks GET / with 405 Method Not Allowed.
REM php artisan route:cache
REM view:cache may fail if a vendor package misses views — skip is OK
php artisan view:cache

echo.
echo Done.
echo - Ensure APP_DEBUG=false in .env
echo - Ensure Apache mods: expires, headers, deflate
echo - Do not use route:cache under /hospital/public/ (causes 405 on /)
echo - Restart Apache/PHP-FPM if needed
pause
