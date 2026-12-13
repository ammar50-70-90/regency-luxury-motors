@echo off
title Regency Luxury Motors
cd /d "%~dp0"

rem Already running? Then only open the browser.
netstat -an | find "LISTENING" | find ":8000 " >nul && (start "" http://localhost:8000/ & exit /b)

set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" for /f "delims=" %%P in ('where php 2^>nul') do set "PHP=%%P"
if not exist "%PHP%" (
    echo PHP was not found. Install XAMPP from https://www.apachefriends.org and try again.
    pause
    exit /b 1
)

echo The website is open at http://localhost:8000/
echo The admin panel is at http://localhost:8000/admin/
echo Keep this window open. Close it to stop the website.
echo.
start "" /min cmd /c "ping -n 3 127.0.0.1 >nul & start http://localhost:8000/"
"%PHP%" -S localhost:8000 router.php
pause
