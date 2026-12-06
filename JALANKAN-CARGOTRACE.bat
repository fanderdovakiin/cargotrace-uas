
@echo off
title CargoTrace Server

REM Menggunakan PHP 8.3
set "PATH=C:\xampp83\php;%PATH%"

REM Masuk ke folder project
cd /d "%~dp0"

echo.
echo =================================
echo       CARGOTRACE STARTING
echo =================================
echo.

php artisan serve

pause