#!/bin/bash

# API Test Script
# Make sure you have a valid token from login

BASE_URL="http://localhost:8000/api"
TOKEN="your-token-here"  # Replace with actual token

echo "=== Testing Item & Customer API Routes ==="
echo ""

# Test 1: List items
echo "[1] GET /api/item (List)"
curl -X GET "$BASE_URL/item" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -w "\nStatus: %{http_code}\n\n"

# Test 2: Get specific item
echo "[2] GET /api/item/1 (View)"
curl -X GET "$BASE_URL/item/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -w "\nStatus: %{http_code}\n\n"

# Test 3: List customers
echo "[3] GET /api/customer (List)"
curl -X GET "$BASE_URL/customer" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -w "\nStatus: %{http_code}\n\n"

# Test 4: Get specific customer
echo "[4] GET /api/customer/1 (View)"
curl -X GET "$BASE_URL/customer/1" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -w "\nStatus: %{http_code}\n\n"

echo "=== Expected Results ==="
echo "Test 1: 200 OK (JSON array of items)"
echo "Test 2: 200 OK (JSON object for item #1)"
echo "Test 3: 200 OK (JSON array of customers)"
echo "Test 4: 200 OK (JSON object for customer #1)"
