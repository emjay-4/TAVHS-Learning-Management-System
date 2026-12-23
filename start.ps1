# Starts MariaDB (XAMPP), the Laravel API (port 8000) and the Next.js app (port 3000), each in its own window.
$root = $PSScriptRoot
if (-not (Get-Process mysqld -ErrorAction SilentlyContinue)) {
    Start-Process C:\xampp\mysql\bin\mysqld.exe -ArgumentList '--defaults-file=C:\xampp\mysql\bin\my.ini', '--standalone' -WindowStyle Minimized
}
Start-Process powershell -ArgumentList '-NoExit', '-Command', "Set-Location '$root\backend'; C:\xampp\php\php.exe artisan serve --port=8000"
Start-Process powershell -ArgumentList '-NoExit', '-Command', "Set-Location '$root\frontend'; npm run dev"
Write-Host 'Open http://localhost:3000 in a few seconds.'
