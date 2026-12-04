@echo off
rem ============================================================
rem  Ekspor Excel otomatis - Sewa Jas Tanjungpinang
rem  Dijalankan oleh Windows Task Scheduler setiap hari 23.59
rem  Bisa juga dijalankan manual dengan double-click file ini.
rem ============================================================
title Ekspor Harian Sewa Jas
cd /d "%~dp0"

rem ---------- 1. Pastikan MySQL menyala ----------
powershell -NoProfile -Command "if (Get-NetTCPConnection -LocalPort 3306 -State Listen -ErrorAction SilentlyContinue) { exit 0 } else { exit 1 }"
if errorlevel 1 (
    echo [i] MySQL belum jalan, menyalakan...
    start "MySQL" /min "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini" --standalone
    powershell -NoProfile -Command "Start-Sleep -Seconds 10"
)

rem ---------- 2. Buat file Excel ----------
echo. >> "storage\logs\ekspor-harian.log"
echo ===== %date% %time% ===== >> "storage\logs\ekspor-harian.log"
"C:\xampp\php\php.exe" artisan ekspor:harian >> "storage\logs\ekspor-harian.log" 2>&1

echo Selesai. File Excel ada di storage\app\exports\
