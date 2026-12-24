@echo off
setlocal
cd /d "%~dp0"
title My Shop

if not exist "tools\start.php" (
    echo.
    echo   Please extract the ZIP first: right click on it, then "Extract All".
    echo   Then open start.bat in the new folder.
    echo.
    pause
    exit /b 1
)

set "PHP="
set "OLD="
for /f "delims=" %%P in ('where php 2^>nul') do call :try "%%P"
if exist "..\..\php\php.exe" call :try "..\..\php\php.exe"
for %%D in (C D E F) do call :try "%%D:\xampp\php\php.exe"
for /d %%D in ("C:\laragon\bin\php\php-8*") do call :try "%%D\php.exe"
call :try "%USERPROFILE%\.config\herd\bin\php.bat"
if not defined PHP set "PHP=%OLD%"
if not defined PHP (
    echo.
    echo   PHP was not found on this computer.
    echo   Please install XAMPP from https://www.apachefriends.org and open this file again.
    echo.
    pause
    exit /b 1
)

call "%PHP%" tools/start.php %*
if errorlevel 1 pause
exit /b

rem Takes the first PHP that is new enough for the shop.
:try
if defined PHP exit /b
if not exist "%~1" exit /b
set "OLD=%~1"
call "%~1" -r "exit(version_compare(PHP_VERSION, '8.2', 'ge') ? 0 : 1);" >nul 2>nul
if not errorlevel 1 set "PHP=%~1"
exit /b
