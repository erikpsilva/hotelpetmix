@echo off
cd /d "%~dp0"
C:\xampp\mysql\bin\mysqladmin.exe --defaults-file=C:/xampp/hotelpetmix-runtime/secrets/xampp.cnf ping >nul 2>&1
if errorlevel 1 (
    echo Inicie o MySQL no painel do XAMPP.
    exit /b 1
)
cd /d C:\xampp\htdocs\hotelpetmix
start "HotelPetMix Ativacao" /min C:\xampp\hotelpetmix-runtime\php\php.exe database\ativar_pedidos.php
C:\xampp\hotelpetmix-runtime\php\php.exe -S 127.0.0.1:8764 C:/xampp/hotelpetmix-runtime/router.php
