@echo off
rem Chay web, Core mo phong tru sac va App bang Docker, roi mo trinh duyet.
rem Cong bi chiem thi dat WEB_PORT, CORE_PORT hoac APP_PORT truoc khi chay.
setlocal
cd /d "%~dp0"
if not defined WEB_PORT set "WEB_PORT=8000"
if not defined CORE_PORT set "CORE_PORT=8100"
if not defined APP_PORT set "APP_PORT=8200"

docker info >nul 2>&1
if errorlevel 1 (
  echo Chua mo Docker Desktop. Hay mo Docker Desktop, cho "Engine running" roi chay lai.
  pause
  exit /b 1
)

echo [1/2] Web va database...
docker compose up -d --build --wait
if errorlevel 1 goto loi

echo [2/2] Core va App...
docker compose -f App/docker-compose.yml up -d --wait --force-recreate
if errorlevel 1 goto loi

start "" "http://localhost:%WEB_PORT%/"
start "" "http://localhost:%CORE_PORT%/"
start "" "http://localhost:%APP_PORT%/"
echo Xong. Tai khoan demo: an@wtcharge.test / demo12345
pause
exit /b 0

:loi
echo Co loi, xem thong bao o tren.
pause
exit /b 1
