@echo off
cd /d "%~dp0"
rem Antes: enciende la pagina con ZeroGlitch.bat (opcion 1) para que MySQL este activo
start "ZeroGlitch-publico" /min "C:\xampp\php\php.exe" -d display_errors=0 -S 127.0.0.1:8020 -t . router.php
cloudflared tunnel --url http://127.0.0.1:8020
pause
