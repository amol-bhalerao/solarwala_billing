# Test login endpoint
$body = @{
    username = "admin"
    password = "Admin@123"
} | ConvertTo-Json

Write-Host "PAVTIBOOK API - Login Test" -ForegroundColor Green
Write-Host ""
Write-Host "Testing POST /api/auth/login with correct format" -ForegroundColor Cyan
Write-Host ""

try {
    $response = Invoke-WebRequest -Uri "http://localhost:8000/api/auth/login" `
        -Method POST `
        -ContentType "application/json" `
        -Body $body `
        -UseBasicParsing
    
    $result = $response.Content | ConvertFrom-Json
    
    Write-Host "SUCCESS!" -ForegroundColor Green
    Write-Host ""
    Write-Host "Token: $($result.data.token.Substring(0,20))..."
    Write-Host "Admin: $($result.data.admin.username)"
    Write-Host "Email: $($result.data.admin.email)"
    Write-Host ""
    
}
catch {
    Write-Host "FAILED - Error: $($_.Exception.Response.StatusCode)" -ForegroundColor Red
}
