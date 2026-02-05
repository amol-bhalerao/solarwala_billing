# Test email-based login
$emailBody = @{
    email    = "admin@navepavtibook.com"
    password = "Admin@123"
} | ConvertTo-Json

Write-Host "Test 1: Login with EMAIL" -ForegroundColor Green
$r = Invoke-WebRequest -Uri "http://localhost:8000/api/auth/login" -Method POST -ContentType "application/json" -Body $emailBody -UseBasicParsing
$result = $r.Content | ConvertFrom-Json
Write-Host "✓ Success: $($result.data.admin.username)" -ForegroundColor Green
Write-Host ""

# Test username-based login
$userBody = @{
    username = "admin"
    password = "Admin@123"
} | ConvertTo-Json

Write-Host "Test 2: Login with USERNAME" -ForegroundColor Green
$r = Invoke-WebRequest -Uri "http://localhost:8000/api/auth/login" -Method POST -ContentType "application/json" -Body $userBody -UseBasicParsing
$result = $r.Content | ConvertFrom-Json
Write-Host "✓ Success: $($result.data.admin.username)" -ForegroundColor Green
