# PHP and Ngrok Serve Script
Write-Host "Starting Smart Church Finance PHP Server..." -ForegroundColor Cyan

# Start PHP server in a new window
# We use Start-Process to keep it running in the background/separate window
Start-Process php -ArgumentList "-S localhost:8080" -NoNewWindow

Write-Host "PHP Server started at http://localhost:8080" -ForegroundColor Green
Write-Host "Starting Ngrok..." -ForegroundColor Cyan

# Start Ngrok in the current window to show the URL
ngrok http 8080 --host-header=localhost:8080
