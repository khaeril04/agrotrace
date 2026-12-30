@echo off
setlocal
cd /d "%~dp0"

rem Mode demo cepat: PHP built-in server + database SQLite.
rem Tidak membutuhkan MySQL. Data contoh dibuat otomatis di database\sipagu.sqlite.
set "SIPAGU_DRIVER=sqlite"

set "PHP_EXE="
where php >nul 2>nul
if not errorlevel 1 set "PHP_EXE=php"
if not defined PHP_EXE if exist "C:\xampp\php\php.exe" set "PHP_EXE=C:\xampp\php\php.exe"

if not defined PHP_EXE (
  echo.
  echo PHP tidak ditemukan.
  echo Install XAMPP terlebih dahulu, atau tambahkan php.exe ke PATH.
  echo.
  pause
  exit /b 1
)

echo Menjalankan server SIPAGU (SQLite) di http://localhost:8080 ...
start "SIPAGU Server" /min "%PHP_EXE%" -S localhost:8080
ping -n 3 127.0.0.1 >nul
start "" "http://localhost:8080"

echo.
echo SIPAGU dibuka di browser: http://localhost:8080
echo Jendela "SIPAGU Server" yang diminimalkan harus tetap terbuka.
echo Tutup jendela server tersebut untuk menghentikan aplikasi.
echo.
ping -n 5 127.0.0.1 >nul
endlocal
