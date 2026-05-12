@echo off
title NDIA E-Commerce - Development Startup
echo ===================================================
echo    NDIA E-Commerce - Startup Script
echo ===================================================
echo.

:: Kill old Node.js processes to free up ports
echo [INFO] Terminating previous Node servers...
taskkill /F /IM node.exe >nul 2>nul

:: Check if Node.js is installed
where node >nul 2>nul
if %errorlevel% neq 0 (
    echo [ERROR] Node.js is not installed. Please install Node.js to run the Express API.
    pause
    exit /b
)

:: Check if XAMPP Apache is running (Assuming default XAMPP port 80)
echo [1/3] Checking Apache server status...
netstat -ano | findstr ":80 " >nul
if %errorlevel% neq 0 (
    echo [WARNING] Apache might not be running on port 80.
    echo Please make sure XAMPP Apache is started to serve the PHP frontend.
    echo.
) else (
    echo [OK] Apache is running.
)

:: Navigate to server directory and start Express API
echo [2/3] Starting Express.js Backend API...
cd "server"

:: Install dependencies if node_modules doesn't exist
if not exist "node_modules\" (
    echo [INFO] First time setup: Installing dependencies...
    cmd /c "npm install"
)

:: Start the api in a new window
echo Starting API in a new window...
start "NDIA API Server" cmd /k "npm run dev"

cd ..
echo [OK] Express API started.

:: Open frontend in default browser
echo [3/3] Opening Frontend in browser...
timeout /t 2 /nobreak >nul
start http://localhost:8081/NDIA/index.php

echo.
echo ===================================================
echo Startup complete! 
echo Frontend: http://localhost:8081/NDIA/index.php
echo Backend API: http://localhost:3000/api/
echo ===================================================
pause
