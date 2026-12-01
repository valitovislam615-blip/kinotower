@echo off
chcp 65001 >nul
cd /d "%~dp0"
"%~dp0runtime\php\php.exe" "%~dp0tools\stop-db.php" 3307
echo MySQL остановлен.
pause
