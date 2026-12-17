@echo off
REM CropAdvisory local starter (this PC: portable MariaDB + PHP built-in server)
REM Double-click this file after a restart, then open http://127.0.0.1:8000
set MARIA=C:\Users\maria\mariadb-11.4.4-winx64\bin\mysqld.exe
set DATA=C:\Users\maria\mariadb-data\my.ini
set PROJ=C:\Users\maria\Downloads\CROPADVISORY-master

echo Starting MariaDB (port 3306)...
start "CropAdvisory DB" cmd /k ""%MARIA%" --defaults-file="%DATA%" --console"
timeout /t 3 /nobreak >nul

echo Starting PHP server (port 8000)...
start "CropAdvisory PHP" cmd /k "php -S 127.0.0.1:8000 -t "%PROJ%""

echo.
echo Open: http://127.0.0.1:8000
echo Close the two server windows to stop.
pause
