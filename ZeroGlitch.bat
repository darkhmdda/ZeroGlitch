@echo off
setlocal
cd /d "%~dp0"
title Zero Glitch - Menu

rem === Cambia esta ruta si XAMPP esta en otra carpeta ===
set "XAMPP=C:\xampp"
set "PHP=%XAMPP%\php\php.exe"
set "MYSQL=%XAMPP%\mysql\bin\mysql.exe"
set "DUMP=%XAMPP%\mysql\bin\mysqldump.exe"
set "BD=zero_glitch"
set "URL=http://127.0.0.1:8010"

:menu
cls
echo ==============================
echo        ZERO GLITCH
echo ==============================
echo  1. Encender la pagina
echo  2. Apagar la pagina
echo  3. Cargar la base de datos (primera vez)
echo  4. Respaldar la base de datos
echo  5. Crear o recuperar administrador
echo  6. Guardar cambios en GitHub
echo  7. Bajar cambios de GitHub
echo  0. Salir
echo.
set "OP="
set /p "OP=Elige una opcion: "
if "%OP%"=="1" goto encender
if "%OP%"=="2" goto apagar
if "%OP%"=="3" goto importar
if "%OP%"=="4" goto respaldar
if "%OP%"=="5" goto admin
if "%OP%"=="6" goto subir
if "%OP%"=="7" goto bajar
if "%OP%"=="0" exit /b
goto menu

:revisar
if exist "%PHP%" if exist "%MYSQL%" exit /b 0
echo No encontre XAMPP en %XAMPP%. Instalalo o edita la ruta en este archivo.
exit /b 1

:mysql_on
"%MYSQL%" -u root -e "select 1" >nul 2>&1 && exit /b 0
echo Iniciando MySQL...
start "ZeroGlitch-MySQL" /min "%XAMPP%\mysql\bin\mysqld.exe" --defaults-file="%XAMPP%\mysql\bin\my.ini" --standalone
for /l %%i in (1,1,20) do (
    timeout /t 1 /nobreak >nul
    "%MYSQL%" -u root -e "select 1" >nul 2>&1 && exit /b 0
)
echo MySQL no respondio. Abre el panel de XAMPP y revisa el error.
exit /b 1

:encender
call :revisar || goto fin
call :mysql_on || goto fin
"%MYSQL%" -u root %BD% -e "select 1 from usuarios limit 1" >nul 2>&1 || (
    echo Falta la base de datos. Usa primero la opcion 3.
    goto fin
)
netstat -ano | findstr /C:"127.0.0.1:8010 " | findstr /C:"0.0.0.0:0" >nul
if errorlevel 1 start "ZeroGlitch-PHP" /min "%PHP%" -S 127.0.0.1:8010 -t "%CD%"
timeout /t 2 /nobreak >nul
start "" %URL%/index.php
echo Pagina encendida en %URL%
goto fin

:apagar
for /f "tokens=5" %%p in ('netstat -ano ^| findstr /C:"127.0.0.1:8010 " ^| findstr /C:"0.0.0.0:0"') do taskkill /PID %%p /F >nul
"%XAMPP%\mysql\bin\mysqladmin.exe" -u root shutdown >nul 2>&1
echo Pagina y MySQL apagados.
goto fin

:importar
call :revisar || goto fin
call :mysql_on || goto fin
echo Esto REEMPLAZA los datos actuales por los de database.sql
set "OK="
set /p "OK=Escribe SI para continuar: "
if /i not "%OK%"=="SI" goto menu
"%MYSQL%" -u root -e "CREATE DATABASE IF NOT EXISTS %BD% CHARACTER SET utf8mb4" || goto fin
"%MYSQL%" -u root --default-character-set=utf8mb4 %BD% < database.sql && echo Base de datos cargada.
goto fin

:respaldar
call :revisar || goto fin
call :mysql_on || goto fin
"%DUMP%" -u root --default-character-set=utf8mb4 --add-drop-table --result-file=database.tmp %BD%
if errorlevel 1 (
    echo No se pudo respaldar. database.sql no se modifico.
    del database.tmp >nul 2>&1
    goto fin
)
move /y database.tmp database.sql >nul
echo Respaldo guardado en database.sql
goto fin

:admin
call :revisar || goto fin
call :mysql_on || goto fin
"%PHP%" herramientas\crear_admin.php
goto fin

:subir
where git >nul 2>&1 || (
    echo Instala Git desde https://git-scm.com y vuelve a abrir este menu.
    goto fin
)
if not exist ".git" git init -b main
git remote get-url origin >nul 2>&1
if not errorlevel 1 goto commit
echo Crea en github.com un repositorio PRIVADO y vacio, sin README.
set "REPO="
set /p "REPO=Pega su direccion (https://github.com/usuario/repo.git): "
if not defined REPO goto menu
git remote add origin "%REPO%"
:commit
git config user.name >nul || (
    set /p "NOM=Tu nombre para Git: "
    call git config user.name "%%NOM%%"
)
git config user.email >nul || (
    set /p "COR=Tu correo de GitHub: "
    call git config user.email "%%COR%%"
)
git add -A
git status --short
set "MSG="
set /p "MSG=Describe el cambio (sin comillas): "
if not defined MSG set "MSG=Actualizacion"
git commit -m "%MSG%"
git push -u origin main
if errorlevel 1 echo No se pudo subir. Lee el mensaje de arriba.
goto fin

:bajar
if not exist ".git" (
    echo Esta carpeta aun no es un repositorio.
    goto fin
)
git pull --ff-only origin main
goto fin

:fin
echo.
pause
goto menu
