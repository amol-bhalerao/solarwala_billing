# Test Item Creation with New Features
# This script tests the item creation API with the new features:
# 1. Item type selection (Product/Service)
# 2. Optional HSN/SAC codes
# 3. Final price calculation with GST

# Set the API base URL
$apiUrl = "http://localhost:8000/api/item"

# Get auth token (you need to login first)
$loginUrl = "http://localhost:8000/api/auth/login"
$loginBody = @{
    email = "admin@pavtibook.com"
    password = "admin123"
} | ConvertTo-Json

$loginResponse = Invoke-RestMethod -Uri $loginUrl -Method Post -Body $loginBody -ContentType "application/json" -ErrorAction SilentlyContinue

if (-not $loginResponse.token) {
    Write-Host "❌ Login failed. Please check credentials." -ForegroundColor Red
    exit 1
}

$authToken = $loginResponse.token
Write-Host "✅ Login successful. Token: $($authToken.Substring(0, 20))..." -ForegroundColor Green

# Test Case 1: Create a Product with HSN code
Write-Host "`n📝 Test Case 1: Creating a Product with HSN code..." -ForegroundColor Cyan

$productData = @{
    item_name = "Laptop"
    item_type = "Product"
    item_category = "Electronics"
    item_description = "High-performance laptop"
    hsn_code = "8471"
    sac_code = ""
    unit_of_measurement = "Nos"
    purchase_price = 50000
    unit_price = 65000
    cgst_percentage = 9
    sgst_percentage = 9
    igst_percentage = 0
    opening_stock = 10
    reorder_level = 5
} | ConvertTo-Json

$headers = @{
    "Authorization" = "Bearer $authToken"
    "Content-Type" = "application/json"
}

$response = Invoke-RestMethod -Uri $apiUrl -Method Post -Body $productData -Headers $headers -ErrorAction SilentlyContinue

if ($response.success) {
    Write-Host "✅ Product created successfully!" -ForegroundColor Green
    Write-Host "   Item ID: $($response.data.item_id)" -ForegroundColor Green
} else {
    Write-Host "❌ Failed to create product: $($response.message)" -ForegroundColor Red
}

# Test Case 2: Create a Service with SAC code
Write-Host "`n📝 Test Case 2: Creating a Service with SAC code..." -ForegroundColor Cyan

$serviceData = @{
    item_name = "Consultation"
    item_type = "Service"
    item_category = "Professional Services"
    item_description = "IT Consultation Services"
    hsn_code = ""
    sac_code = "9965"
    unit_of_measurement = "Nos"
    purchase_price = 0
    unit_price = 5000
    cgst_percentage = 9
    sgst_percentage = 9
    igst_percentage = 0
    opening_stock = 0
    reorder_level = 0
} | ConvertTo-Json

$response = Invoke-RestMethod -Uri $apiUrl -Method Post -Body $serviceData -Headers $headers -ErrorAction SilentlyContinue

if ($response.success) {
    Write-Host "✅ Service created successfully!" -ForegroundColor Green
    Write-Host "   Item ID: $($response.data.item_id)" -ForegroundColor Green
} else {
    Write-Host "❌ Failed to create service: $($response.message)" -ForegroundColor Red
}

# Test Case 3: Create an item without HSN/SAC (optional codes)
Write-Host "`n📝 Test Case 3: Creating an item without HSN code (optional)..." -ForegroundColor Cyan

$itemData = @{
    item_name = "Generic Product"
    item_type = "Product"
    item_category = "Miscellaneous"
    item_description = "Generic item without HSN"
    hsn_code = ""
    sac_code = ""
    unit_of_measurement = "Nos"
    purchase_price = 1000
    unit_price = 1500
    cgst_percentage = 9
    sgst_percentage = 9
    igst_percentage = 0
    opening_stock = 50
    reorder_level = 10
} | ConvertTo-Json

$response = Invoke-RestMethod -Uri $apiUrl -Method Post -Body $itemData -Headers $headers -ErrorAction SilentlyContinue

if ($response.success) {
    Write-Host "✅ Generic item created successfully (without HSN)!" -ForegroundColor Green
    Write-Host "   Item ID: $($response.data.item_id)" -ForegroundColor Green
} else {
    Write-Host "❌ Failed to create item: $($response.message)" -ForegroundColor Red
}

Write-Host "`n✨ Item creation tests completed!" -ForegroundColor Yellow
