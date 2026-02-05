$ErrorActionPreference = "SilentlyContinue"

# Test API endpoints
$baseUrl = "http://localhost:8000/api"
$token = "test-token"  # You'll need to get an actual token from login

# Test 1: Get customer list (no ID)
Write-Host "Test 1: GET /api/customer (list)" -ForegroundColor Cyan
$response = Invoke-RestMethod -Uri "$baseUrl/customer" -Method Get -Headers @{Authorization = "Bearer $token" } -ErrorAction SilentlyContinue
if ($?) { Write-Host "✅ Success" -ForegroundColor Green } else { Write-Host "❌ Failed" -ForegroundColor Red }

# Test 2: Get specific customer (with ID)
Write-Host "`nTest 2: GET /api/customer/1" -ForegroundColor Cyan
$response = Invoke-WebRequest -Uri "$baseUrl/customer/1" -Method Get -Headers @{Authorization = "Bearer $token" } -ErrorAction SilentlyContinue
Write-Host "Status: $($response.StatusCode)" -ForegroundColor Yellow
if ($response.StatusCode -eq 200) { Write-Host "✅ Success" -ForegroundColor Green } else { Write-Host "❌ Failed: $($response.StatusCode)" -ForegroundColor Red }

# Test 3: Get specific item (with ID)
Write-Host "`nTest 3: GET /api/item/1" -ForegroundColor Cyan
$response = Invoke-WebRequest -Uri "$baseUrl/item/1" -Method Get -Headers @{Authorization = "Bearer $token" } -ErrorAction SilentlyContinue
Write-Host "Status: $($response.StatusCode)" -ForegroundColor Yellow
if ($response.StatusCode -eq 200) { Write-Host "✅ Success" -ForegroundColor Green } else { Write-Host "❌ Failed: $($response.StatusCode)" -ForegroundColor Red }

Write-Host "`nNote: Tests may fail with auth errors if no valid token provided" -ForegroundColor Gray
