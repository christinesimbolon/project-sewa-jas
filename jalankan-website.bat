@echo off
title Sewa Jas Tanjungpinang
cd /d "%~dp0"

echo ============================================
echo   Menjalankan Website Sewa Jas Tanjungpinang
echo ============================================
echo.

rem ---------- 1. Pastikan MySQL (XAMPP) menyala ----------
powershell -NoProfile -Command "if (Get-NetTCPConnection -LocalPort 3306 -State Listen -ErrorAction SilentlyContinue) { exit 0 } else { exit 1 }"
if errorlevel 1 (
    echo [1/3] MySQL belum jalan, menyalakan...
    start "MySQL" /min "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini" --standalone
    powershell -NoProfile -Command "Start-Sleep -Seconds 8"
) else (
    echo [1/3] MySQL sudah jalan.
)

rem ---------- 2. Pastikan Apache (XAMPP) menyala ----------
powershell -NoProfile -Command "if (Get-NetTCPConnection -LocalPort 80 -State Listen -ErrorAction SilentlyContinue) { exit 0 } else { exit 1 }"
if errorlevel 1 (
    echo [2/3] Apache belum jalan, menyalakan...
    start "Apache" /min "C:\xampp\apache\bin\httpd.exe"
    powershell -NoProfile -Command "Start-Sleep -Seconds 5"
) else (
    echo [2/3] Apache sudah jalan.
)

rem ---------- 3. Buka website ----------
echo [3/3] Membuka http://localhost ...
start "" "http://localhost"

powershell -NoProfile -Command "Start-Sleep -Seconds 2"
exit
