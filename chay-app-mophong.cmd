@echo off
rem Mo Core mo phong tru sac (8100) va App (8200), roi mo trinh duyet.
rem Them --lan de dien thoai cung Wi-Fi vao App:  chay-app-mophong.cmd --lan
setlocal
cd /d "%~dp0"
set "PYTHONIOENCODING=utf-8"

rem --- Tim python.exe (khong dua vao PATH, vi PATH co the bi loi dau ngoac kep) ---
set "PY="
for /f "delims=" %%i in ('where python.exe 2^>nul ^| findstr /v /i "WindowsApps"') do if not defined PY set "PY=%%i"
if not defined PY for /d %%d in ("%LOCALAPPDATA%\Programs\Python\Python3*") do if exist "%%d\python.exe" set "PY=%%d\python.exe"
if not defined PY for /d %%d in ("%ProgramFiles%\Python3*") do if exist "%%d\python.exe" set "PY=%%d\python.exe"
if not defined PY (
  echo Khong tim thay Python 3. Cai tu https://www.python.org/downloads/ roi chay lai.
  pause
  exit /b 1
)
echo Dung Python: %PY%

rem --- Bao truoc neu cong da bi chiem (vd. da chay mot lan roi) ---
netstat -ano | findstr /r /c:":8100 .*LISTENING" >nul && echo [!] Cong 8100 dang duoc dung - co the Core da chay san.
netstat -ano | findstr /r /c:":8200 .*LISTENING" >nul && echo [!] Cong 8200 dang duoc dung - co the App da chay san.

start "WT Charge - Core mo phong (8100)" /D "%~dp0MoPhong" cmd /k ""%PY%" server.py"
ping -n 3 127.0.0.1 >nul
start "WT Charge - App (8200)" /D "%~dp0App" cmd /k ""%PY%" serve.py %1"
ping -n 3 127.0.0.1 >nul
start "" "http://127.0.0.1:8100/"
start "" "http://127.0.0.1:8200/"
endlocal
