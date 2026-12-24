@echo off
setlocal
cd /d "C:\LaravelProjects\nextglobal"
"C:\xampp\php\php.exe" spark investment:accrue-daily >> "C:\LaravelProjects\nextglobal\writable\logs\investment-accrual.log" 2>&1
exit /b %ERRORLEVEL%
