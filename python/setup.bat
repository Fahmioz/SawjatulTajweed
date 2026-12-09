@echo off
setlocal
cd /d "%~dp0"

echo Installing optional standalone memorization-checker dependencies...
python -m pip install -r requirements.txt
if errorlevel 1 exit /b 1

echo Setup complete. These packages are not used for Tajweed feedback.
