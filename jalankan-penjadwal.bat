@echo off
title Penjadwal Ekspor Sewa Jas
cd /d "%~dp0"

echo ============================================
echo   Penjadwal Ekspor Harian Sewa Jas
echo ============================================
echo.
echo Biarkan jendela ini tetap terbuka (boleh diminimize).
echo Ekspor akan dibuat otomatis setiap hari pukul 23.59 WIB.
echo.

:loop
php artisan schedule:work
echo.
echo Penjadwal berhenti. Menjalankan ulang dalam 10 detik...
timeout /t 10 /nobreak >nul
goto loop
