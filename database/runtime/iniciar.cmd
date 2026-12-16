@echo off
cd /d "%~dp0"
mysql\bin\mysqladmin.exe --defaults-file=C:/xampp/hotelpetmix-runtime/secrets/admin.cnf ping >nul 2>&1
if errorlevel 1 start "HotelPetMix MySQL" /min mysql\bin\mysqld.exe --defaults-file=C:/xampp/hotelpetmix-runtime/my.ini
cd /d C:\xampp\htdocs\hotelpetmix
start "HotelPetMix Ativacao" /min C:\xampp\hotelpetmix-runtime\php\php.exe database\ativar_pedidos.php
C:\xampp\hotelpetmix-runtime\php\php.exe -S 127.0.0.1:8764 C:/xampp/hotelpetmix-runtime/router.php
