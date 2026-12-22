@echo off
setlocal
cd /d "%~dp0"
set "LIVRARIA_DB_DRIVER=sqlite"

set "PHP_EXE=php"
where php >nul 2>nul
if errorlevel 1 if exist "C:\xampp\php\php.exe" set "PHP_EXE=C:\xampp\php\php.exe"

echo Preparando banco local SQLite...
"%PHP_EXE%" ".\scripts\setup_demo.php"
if errorlevel 1 (
  echo.
  echo Nao foi possivel preparar o banco. Verifique PHP e PDO_SQLITE.
  pause
  exit /b 1
)

echo.
echo Iniciando a Livraria Universal...
echo Acesse http://localhost:8000
echo Para encerrar, pressione Ctrl+C.
echo.
"%PHP_EXE%" -S localhost:8000 -t .
pause
endlocal
