# API Test Script for Windows PowerShell
# Usage: .\test_api_windows.ps1 -Token "your-valid-token"

param(
    [string]$Token = "test-token"
)

$BaseUrl = "http://localhost:8000/api"

Write-Host "=== Testing Item & Customer API Routes ===" -ForegroundColor Cyan
Write-Host ""

# Headers
$headers = @{
    "Authorization" = "Bearer $Token"
    "Content-Type"  = "application/json"
}

# Test 1: List items
Write-Host "[1] GET /api/item (List all items)" -ForegroundColor Yellow
try {
    $response = Invoke-WebRequest -Uri "$BaseUrl/item" -Method Get -Headers $headers -ErrorAction SilentlyContinue
    Write-Host "Status: $($response.StatusCode) $($response.StatusDescription)" -ForegroundColor Green
    Write-Host "Response: $($response.Content | ConvertFrom-Json | ConvertTo-Json -Depth 2)" -ForegroundColor White
}
catch {
    Write-Host "Status: $($_.Exception.Response.StatusCode)" -ForegroundColor Red
    Write-Host "Error: $($_.Exception.Message)" -ForegroundColor Red
}
Write-Host ""

# Test 2: Get specific item
Write-Host "[2] GET /api/item/1 (Get item #1)" -ForegroundColor Yellow
try {
    $response = Invoke-WebRequest -Uri "$BaseUrl/item/1" -Method Get -Headers $headers -ErrorAction SilentlyContinue
    Write-Host "Status: $($response.StatusCode) $($response.StatusDescription)" -ForegroundColor Green
    Write-Host "Response: $($response.Content | ConvertFrom-Json | ConvertTo-Json -Depth 2)" -ForegroundColor White
}
catch {
    Write-Host "Status: $($_.Exception.Response.StatusCode)" -ForegroundColor Red
    Write-Host "Error: $($_.Exception.Message)" -ForegroundColor Red
}
Write-Host ""

# Test 3: List customers
Write-Host "[3] GET /api/customer (List all customers)" -ForegroundColor Yellow
try {
    $response = Invoke-WebRequest -Uri "$BaseUrl/customer" -Method Get -Headers $headers -ErrorAction SilentlyContinue
    Write-Host "Status: $($response.StatusCode) $($response.StatusDescription)" -ForegroundColor Green
    Write-Host "Response: $($response.Content | ConvertFrom-Json | ConvertTo-Json -Depth 2)" -ForegroundColor White
}
catch {
    Write-Host "Status: $($_.Exception.Response.StatusCode)" -ForegroundColor Red
    Write-Host "Error: $($_.Exception.Message)" -ForegroundColor Red
}
Write-Host ""

# Test 4: Get specific customer
Write-Host "[4] GET /api/customer/1 (Get customer #1)" -ForegroundColor Yellow
try {
    $response = Invoke-WebRequest -Uri "$BaseUrl/customer/1" -Method Get -Headers $headers -ErrorAction SilentlyContinue
    Write-Host "Status: $($response.StatusCode) $($response.StatusDescription)" -ForegroundColor Green
    Write-Host "Response: $($response.Content | ConvertFrom-Json | ConvertTo-Json -Depth 2)" -ForegroundColor White
}
catch {
    Write-Host "Status: $($_.Exception.Response.StatusCode)" -ForegroundColor Red
    Write-Host "Error: $($_.Exception.Message)" -ForegroundColor Red
}
Write-Host ""

# Summary
Write-Host "=== Expected Results ===" -ForegroundColor Cyan
Write-Host "✅ Test 1: 200 OK (JSON array of items)" -ForegroundColor Green
Write-Host "✅ Test 2: 200 OK (JSON object for item #1)" -ForegroundColor Green
Write-Host "✅ Test 3: 200 OK (JSON array of customers)" -ForegroundColor Green
Write-Host "✅ Test 4: 200 OK (JSON object for customer #1)" -ForegroundColor Green
Write-Host ""
Write-Host "❌ If you get 401 Unauthorized: Login first to get a valid token" -ForegroundColor Yellow
Write-Host "❌ If you get 405 Method Not Allowed: The fix didn't apply correctly" -ForegroundColor Yellow
