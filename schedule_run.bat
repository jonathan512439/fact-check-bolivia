@echo off
REM Ejecuta el programador de Laravel una vez
cd /d %~dp0
php artisan schedule:run >> storage\logs\schedule.log 2>>&1
