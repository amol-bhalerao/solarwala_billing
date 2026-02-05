# NaVe Pavtibook - Testing Guide

## 📋 Testing Overview

This guide covers manual testing of the NaVe Pavtibook API using Postman and command-line tools.

---

## 🚀 Prerequisites

1. **MySQL** running with database created
2. **PHP** server running: `php -S localhost:8000`
3. **Postman** or similar API testing tool
4. **Backend files** in place with proper configuration

---

## ✅ Testing Checklist

### Phase 1: Setup & Configuration

- [ ] Database connected successfully
- [ ] PHP server running without errors
- [ ] Database tables created from schema.sql
- [ ] config.php values match your setup
- [ ] UPLOADS_DIR exists with proper permissions

### Phase 2: Authentication

- [ ] Admin signup works (one-time only)
- [ ] Admin login returns valid token
- [ ] Token validates in subsequent requests
- [ ] Expired tokens are rejected (24-hour expiry)
- [ ] Password change works
- [ ] Logout invalidates token

### Phase 3: Business Setup

- [ ] Get business setup returns empty initially
- [ ] Create business setup succeeds
- [ ] All validations work (GSTIN, email, phone)
- [ ] Update business setup works
- [ ] Logo upload works
- [ ] Logo retrieval works

### Phase 4: Masters

- [ ] Create items with HSN validation
- [ ] List items with pagination
- [ ] Search items by name
- [ ] Update item details
- [ ] Create customers with GSTIN
- [ ] List customers with pagination
- [ ] Search customers
- [ ] Customer ledger created on customer creation

### Phase 5: Documents

- [ ] Create invoice (auto-numbering)
- [ ] Add items to invoice (GST calculated)
- [ ] Finalize invoice
- [ ] Create e-Way bill from invoice
- [ ] Update e-Way bill status
- [ ] Create quotation
- [ ] Add items to quotation

### Phase 6: Transactions & Reporting

- [ ] Record customer transaction
- [ ] Get customer ledger
- [ ] Dashboard overview shows correct counts
- [ ] Monthly trends calculate correctly
- [ ] Top customers list works

---

## 🧪 Test Cases

### Test 1: Admin Signup & Login

#### Setup Signup
```bash
curl -X POST http://localhost:8000/api/auth/signup \
  -H "Content-Type: application/json" \
  -d '{
    "username": "admin",
    "email": "admin@test.com",
    "password": "Admin@123",
    "confirm_password": "Admin@123",
    "first_name": "Admin",
    "last_name": "User",
    "mobile": "9876543210"
  }'
```

**Expected Response: 201 Created**
```json
{
  "success": true,
  "message": "Admin user created successfully",
  "data": {
    "admin_id": 1
  }
}
```

#### Test Login
```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "username": "admin",
    "password": "Admin@123"
  }'
```

**Expected Response: 200 OK**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "token": "ab12cd34ef56gh78ij90kl12mn34op56",
    "admin": {
      "id": 1,
      "username": "admin",
      "email": "admin@test.com"
    }
  }
}
```

**Save token for next tests**: `YOUR_TOKEN=ab12cd34ef56gh78ij90kl12mn34op56`

---

### Test 2: Validation Rules

#### Valid GSTIN (15 chars)
```bash
# Valid
27AABCT1234H1Z0   ✓
```

#### Invalid GSTIN
```bash
# Invalid - too short
27AABCT1234H1    ✗

# Invalid - wrong format
27AABCT1234H1Z00 ✗
```

#### Valid Email
```bash
# Valid
admin@navepavtibook.com      ✓
test.user@example.co.in      ✓

# Invalid
admin@                        ✗
admin@.com                    ✗
```

#### Valid Phone
```bash
# Valid
9876543210       ✓
+919876543210    ✓

# Invalid
12345            ✗
```

#### Valid Password
```bash
# Valid - 8+ chars, 1 uppercase, 1 lowercase, 1 digit
Admin@123        ✓
MyPassword1      ✓

# Invalid
admin123         ✗ (no uppercase)
ADMIN123         ✗ (no lowercase)
AdminPassword    ✗ (no digit)
```

---

### Test 3: Business Setup

#### Create Business Setup
```bash
curl -X POST http://localhost:8000/api/businesssetup \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "business_name": "NaVe Solutions Pvt Ltd",
    "business_type": "Private",
    "address_line1": "Aurangabad",
    "city": "Aurangabad",
    "state": "Maharashtra",
    "state_code": "27",
    "postal_code": "431001",
    "gstin": "27AABCT1234H1Z0",
    "pan": "AAACR5055K",
    "email": "info@navesolutions.com",
    "phone": "9876543210",
    "bank_name": "State Bank of India",
    "account_number": "12345678901234",
    "ifsc_code": "SBIN0001234",
    "account_holder_name": "NaVe Solutions",
    "terms_and_conditions": "Payment due within 30 days",
    "declaration": "Declared as per GST rules"
  }'
```

**Test Validations:**
- [ ] GSTIN validation (15 chars)
- [ ] PAN validation (10 chars)
- [ ] Email validation
- [ ] Phone validation
- [ ] IFSC validation (11 chars, format: 4 letters + 0 + 6 alphanumeric)

---

### Test 4: Items Management

#### Create Item with HSN
```bash
curl -X POST http://localhost:8000/api/item \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "item_name": "ACDB Single Phase 32A",
    "hsn_code": "853710",
    "unit_price": 2800.00,
    "cgst_percentage": 9,
    "sgst_percentage": 9,
    "igst_percentage": 18,
    "unit_of_measurement": "Nos",
    "description": "Single phase ACDB"
  }'
```

**Verify:**
- [ ] HSN code is 6 digits
- [ ] Unit price is positive
- [ ] GST percentages are valid (0-28)
- [ ] Response includes item_id

#### List Items with Pagination
```bash
curl -X GET "http://localhost:8000/api/item?page=1&per_page=10" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Verify:**
- [ ] Returns array of items
- [ ] Includes pagination info (page, per_page, total)
- [ ] Each item has all fields

#### Search Items
```bash
curl -X GET "http://localhost:8000/api/item/search?q=ACDB" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Verify:**
- [ ] Returns matching items
- [ ] Empty results for non-matching search

---

### Test 5: Customers Management

#### Create Customer
```bash
curl -X POST http://localhost:8000/api/customer \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "customer_name": "Able Technoficient Pvt Ltd",
    "customer_type": "Business",
    "email": "info@abletech.com",
    "mobile_primary": "9876543210",
    "gstin": "27AABCT1234H1Z0",
    "address_line1": "Kiradpura",
    "city": "Aurangabad",
    "state": "Maharashtra",
    "state_code": "27",
    "postal_code": "431001",
    "opening_balance": 5000,
    "credit_limit": 100000
  }'
```

**Verify:**
- [ ] Customer created successfully
- [ ] Customer ledger entry created
- [ ] Opening balance recorded
- [ ] Customer_id returned

#### Get Customer Ledger
```bash
curl -X GET "http://localhost:8000/api/customer/1" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Verify:**
- [ ] Response includes customer details
- [ ] Ledger info shows opening_balance
- [ ] outstanding_balance = opening_balance

---

### Test 6: Invoice Generation

#### Create Invoice
```bash
curl -X POST http://localhost:8000/api/invoice \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "customer_id": 1,
    "invoice_type": "Tax Invoice",
    "supply_type": "Outward Supply",
    "invoice_date": "2024-01-15",
    "due_date": "2024-02-15"
  }'
```

**Verify:**
- [ ] Invoice number auto-generated
- [ ] Invoice_id returned
- [ ] Status is "Draft"

#### Add Item to Invoice
```bash
curl -X POST http://localhost:8000/api/invoice/1/item \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "item_id": 1,
    "quantity": 10,
    "unit_price": 2800
  }'
```

**Verify:**
- [ ] Item added successfully
- [ ] Taxable amount calculated (qty × price)
- [ ] CGST calculated (9%)
- [ ] SGST calculated (9%)
- [ ] Line total = taxable + cgst + sgst

#### Get Invoice with Items
```bash
curl -X GET http://localhost:8000/api/invoice/1 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Verify:**
- [ ] Invoice includes all items
- [ ] Grand total = sum of line totals
- [ ] Tax totals correct

#### Finalize Invoice
```bash
curl -X POST http://localhost:8000/api/invoice/1/finalize \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Verify:**
- [ ] Invoice status changed to "Generated"
- [ ] Cannot add items after finalization (should fail)
- [ ] Can now create e-Way bill

---

### Test 7: E-Way Bill Generation

#### Create E-Way Bill from Invoice
```bash
curl -X POST http://localhost:8000/api/ewaybill/create \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "invoice_id": 1,
    "vehicle_number": "MH09AB1234",
    "distance": 250
  }'
```

**Verify:**
- [ ] E-Way bill number auto-generated
- [ ] Status is "Generated"
- [ ] Validity calculated (1 hour + distance/100 hours)
  - Distance 250 km = 1 + 2.5 = 3.5 hours validity
- [ ] QR code data includes essential info

#### Get E-Way Bill
```bash
curl -X GET http://localhost:8000/api/ewaybill/1 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Verify:**
- [ ] Returns complete e-Way bill details
- [ ] Includes QR code data
- [ ] Shows invoice data

#### Update E-Way Bill Status
```bash
curl -X PUT http://localhost:8000/api/ewaybill/1/status \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "status": "In-Transit"
  }'
```

**Verify Valid Statuses:**
- [ ] "Generated" → "Printed" → "In-Transit" → "Delivered"
- [ ] "Rejected" (from any state)
- [ ] "Cancelled" (from any state)

---

### Test 8: Transactions & Ledger

#### Record Customer Transaction
```bash
curl -X POST http://localhost:8000/api/transaction \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "customer_id": 1,
    "transaction_type": "Invoice",
    "reference_number": "INV-2024-00001",
    "debit_amount": 34000,
    "credit_amount": 0,
    "transaction_date": "2024-01-15",
    "payment_method": "Credit",
    "notes": "Invoice payment"
  }'
```

**Verify:**
- [ ] Transaction recorded
- [ ] Customer ledger updated
- [ ] Outstanding balance recalculated

#### Get Customer Ledger
```bash
curl -X GET "http://localhost:8000/api/dashboard/customer-ledger?page=1&per_page=10" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Verify:**
- [ ] Shows all customers with balances
- [ ] Outstanding balance = opening + debits - credits

---

### Test 9: Dashboard & Reports

#### Dashboard Overview
```bash
curl -X GET http://localhost:8000/api/dashboard/overview \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Verify Response Includes:**
- [ ] Total invoices count
- [ ] Total invoiced amount
- [ ] Outstanding balance
- [ ] Total customers
- [ ] Total items
- [ ] Recent 5 invoices
- [ ] Total quotations

#### Monthly Trend
```bash
curl -X GET http://localhost:8000/api/dashboard/invoices-by-month \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Verify:**
- [ ] Returns array of 12 months
- [ ] Each month has invoice_count and total_amount
- [ ] Current year only

#### Outstanding Invoices
```bash
curl -X GET "http://localhost:8000/api/dashboard/outstanding-invoices?page=1&per_page=10" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Verify:**
- [ ] Shows unpaid/partially paid invoices
- [ ] Includes payment status
- [ ] Shows days overdue
- [ ] Paginated results

---

## 🔍 Error Testing

### Test 1: Authentication Errors

#### Missing Authorization Header
```bash
curl -X GET http://localhost:8000/api/item
```

**Expected: 401 Unauthorized**
```json
{
  "success": false,
  "message": "Invalid or expired token"
}
```

#### Invalid Token
```bash
curl -X GET http://localhost:8000/api/item \
  -H "Authorization: Bearer INVALID_TOKEN"
```

**Expected: 401 Unauthorized**

#### Expired Token (24+ hours old)
```bash
curl -X GET http://localhost:8000/api/item \
  -H "Authorization: Bearer EXPIRED_TOKEN"
```

**Expected: 401 Unauthorized**

---

### Test 2: Validation Errors

#### Invalid Email Format
```bash
curl -X POST http://localhost:8000/api/businesssetup \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "business_name": "Test",
    "email": "invalid-email",
    "phone": "9876543210"
  }'
```

**Expected: 400 Bad Request**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": "Invalid email format"
  }
}
```

#### Invalid GSTIN
```bash
curl -X POST http://localhost:8000/api/customer \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "customer_name": "Test",
    "gstin": "INVALID"
  }'
```

**Expected: 400 Bad Request**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "gstin": "Invalid GSTIN format"
  }
}
```

#### Invalid HSN Code
```bash
curl -X POST http://localhost:8000/api/item \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "item_name": "Test",
    "hsn_code": "12345"
  }'
```

**Expected: 400 Bad Request**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "hsn_code": "HSN code must be 6 or 8 digits"
  }
}
```

---

### Test 3: Business Logic Errors

#### Duplicate Admin Signup
```bash
# First signup succeeds
# Second signup should fail
curl -X POST http://localhost:8000/api/auth/signup \
  -H "Content-Type: application/json" \
  -d '{
    "username": "admin2",
    "email": "admin2@test.com",
    "password": "Admin@123",
    "confirm_password": "Admin@123"
  }'
```

**Expected: 400 Bad Request**
```json
{
  "success": false,
  "message": "Admin user already exists. Only one admin allowed."
}
```

#### Finalize Already Finalized Invoice
```bash
# Finalize once - succeeds
# Finalize again - fails
curl -X POST http://localhost:8000/api/invoice/1/finalize \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Expected: 400 Bad Request**
```json
{
  "success": false,
  "message": "Invoice already finalized"
}
```

#### Create e-Way Bill from Draft Invoice
```bash
# Invoice status must be "Generated"
curl -X POST http://localhost:8000/api/ewaybill/create \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "invoice_id": 1,
    "vehicle_number": "MH09AB1234",
    "distance": 250
  }'
```

**Expected: 400 Bad Request**
```json
{
  "success": false,
  "message": "Invoice must be finalized before creating e-Way bill"
}
```

---

### Test 4: Resource Not Found

#### Get Non-Existent Item
```bash
curl -X GET http://localhost:8000/api/item/9999 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Expected: 404 Not Found**
```json
{
  "success": false,
  "message": "Item not found"
}
```

#### Get Non-Existent Customer
```bash
curl -X GET http://localhost:8000/api/customer/9999 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Expected: 404 Not Found**
```json
{
  "success": false,
  "message": "Customer not found"
}
```

---

## 📊 Performance Testing

### Pagination
```bash
# Test per_page parameter (max 100)
curl -X GET "http://localhost:8000/api/item?page=1&per_page=100" \
  -H "Authorization: Bearer YOUR_TOKEN"

# Test page parameter
curl -X GET "http://localhost:8000/api/item?page=2&per_page=20" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Verify:**
- [ ] Returns correct number of items
- [ ] Total count accurate
- [ ] Can navigate pages

### Large Data Sets
- [ ] Create 100+ items
- [ ] Create 50+ customers
- [ ] Create 30+ invoices
- [ ] Verify search still fast
- [ ] Verify dashboard loads quickly

---

## 🔐 Security Testing

### SQL Injection Test
```bash
curl -X GET "http://localhost:8000/api/item/search?q='; DROP TABLE items; --" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Verify:**
- [ ] Query safely escaped
- [ ] No SQL error exposed
- [ ] Table not dropped

### XSS Test (HTML in Input)
```bash
curl -X POST http://localhost:8000/api/customer \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "customer_name": "<script>alert(1)</script>",
    "email": "test@test.com"
  }'
```

**Verify:**
- [ ] HTML tags escaped
- [ ] No script execution
- [ ] Data stored safely

### Password Security
```bash
# Get admin and verify password hashed
curl -X GET http://localhost:8000/api/auth/profile \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Verify:**
- [ ] Password field NOT in response
- [ ] Cannot view raw password
- [ ] Password hashing works

---

## ✨ Test Summary Report

Use this table to track your testing:

| Test Category | Test Case | Status | Notes |
|---------------|-----------|--------|-------|
| Auth | Signup | ✓/✗ | |
| Auth | Login | ✓/✗ | |
| Auth | Token Validation | ✓/✗ | |
| Business | Create Setup | ✓/✗ | |
| Business | Update Setup | ✓/✗ | |
| Items | Create Item | ✓/✗ | |
| Items | List Items | ✓/✗ | |
| Items | Search Items | ✓/✗ | |
| Customers | Create Customer | ✓/✗ | |
| Customers | Get Customer | ✓/✗ | |
| Invoices | Create Invoice | ✓/✗ | |
| Invoices | Add Item | ✓/✗ | |
| Invoices | Finalize | ✓/✗ | |
| E-Ways | Create Bill | ✓/✗ | |
| E-Ways | Update Status | ✓/✗ | |
| Dashboard | Overview | ✓/✗ | |
| Dashboard | Customer Ledger | ✓/✗ | |
| Errors | 401 Unauthorized | ✓/✗ | |
| Errors | 400 Bad Request | ✓/✗ | |
| Errors | 404 Not Found | ✓/✗ | |
| Security | SQL Injection | ✓/✗ | |
| Security | XSS Protection | ✓/✗ | |

---

## 📝 Notes

- **Default Token Expiry**: 24 hours
- **Max Per Page**: 100 items
- **Default Per Page**: 20 items
- **GSTIN Format**: 15 characters
- **Invoice Numbers**: Auto-incremented per year (e.g., INV-2024-00001)
- **E-Way Bill Numbers**: Auto-incremented (e.g., EWB-00001)

---

**Happy Testing!** 🎉
