# NaVe Pavtibook - Troubleshooting Guide

## 🔍 Common Issues & Solutions

---

## Database Connection Issues

### Issue: "Error: Could not establish database connection"

**Symptoms:**
- Cannot connect to database
- All API calls return connection error
- PHP error shows "SQLSTATE[HY000]"

**Solutions:**

1. **Check MySQL is Running**
   ```bash
   # Windows - Check Services
   sc query MySQL80  # or your MySQL service name
   
   # If not running, start it
   net start MySQL80
   ```

2. **Verify Credentials in config/Database.php**
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', 'your_password');  // ← Check this
   define('DB_NAME', 'pavtibook');
   ```

3. **Test Direct MySQL Connection**
   ```bash
   mysql -u root -p -h localhost
   # Enter password when prompted
   show databases;
   ```

4. **Check Port (Default: 3306)**
   ```bash
   # If using different port
   define('DB_HOST', 'localhost:3307');
   ```

5. **Create Database if Missing**
   ```bash
   mysql -u root -p < database/schema.sql
   ```

---

## PHP Server Issues

### Issue: "Connection refused: localhost:8000"

**Symptoms:**
- Cannot access API at http://localhost:8000
- PHP server not starting
- Port already in use

**Solutions:**

1. **Verify PHP is Installed**
   ```bash
   php --version
   ```
   If not installed, download from https://www.php.net/

2. **Start PHP Server (from backend directory)**
   ```bash
   cd c:\Users\abamo\Desktop\pavtibook\backend
   php -S localhost:8000
   ```

3. **Port Already in Use**
   ```bash
   # Use different port
   php -S localhost:8001
   
   # Then update frontend environment.ts to use:
   # apiUrl: 'http://localhost:8001/api'
   ```

4. **Check Firewall**
   - Windows Defender Firewall → Allow app → PHP
   - Or disable firewall temporarily for testing

5. **Enable Required PHP Extensions**
   ```bash
   # Edit php.ini
   # Uncomment:
   extension=pdo_mysql
   extension=json
   extension=curl
   ```

---

## Authentication Issues

### Issue: "Invalid or expired token"

**Symptoms:**
- Login works but subsequent requests fail
- Token accepted in Postman but not in frontend
- All authenticated endpoints return 401

**Solutions:**

1. **Check Token Format**
   ```bash
   # Token should be:
   Authorization: Bearer {32_character_string}
   
   # NOT:
   Authorization: {token}  ✗
   Authorization: Bearer {token} ✗ (extra space)
   ```

2. **Verify Token in Database**
   ```sql
   SELECT * FROM admin_sessions WHERE token = 'your_token';
   ```
   If empty, token was invalidated or never created.

3. **Token Expired (24-hour limit)**
   ```bash
   # Login again to get fresh token
   POST /api/auth/login
   ```

4. **Check Authorization Header Case**
   ```bash
   # Correct (capital B)
   Authorization: Bearer token
   
   # Wrong (lowercase)
   authorization: bearer token  ✗
   ```

5. **Token Contains Invalid Characters**
   ```bash
   # Token should be alphanumeric only
   # If contains special chars, login again
   ```

---

### Issue: "Admin user already exists"

**Symptoms:**
- Cannot signup when admin already created
- Getting "Only one admin allowed" error
- Want to create another admin

**Solutions:**

1. **System Design: Only One Admin Allowed**
   ```php
   // This is intentional - NaVe Pavtibook supports single admin
   if (AdminUser::adminExists()) {
       return error("Admin user already exists");
   }
   ```

2. **To Create a New Admin, Reset Database**
   ```bash
   # Option 1: Drop and recreate
   DROP DATABASE pavtibook;
   CREATE DATABASE pavtibook;
   
   # Option 2: Clear admin table
   DELETE FROM admin_users;
   DELETE FROM admin_sessions;
   ```

3. **Reset Admin Password Instead**
   ```php
   // Use change-password endpoint
   POST /api/auth/change-password
   {
       "current_password": "Admin@123",
       "new_password": "NewPassword@1"
   }
   ```

---

## File Upload Issues

### Issue: "Logo upload failed"

**Symptoms:**
- Logo upload endpoint returns error
- Files not saving
- Permission denied error

**Solutions:**

1. **Check uploads/ Directory Exists**
   ```bash
   # Should exist at:
   backend/uploads/
   
   # Create if missing
   mkdir backend/uploads
   ```

2. **Fix Directory Permissions**
   ```bash
   # Windows (Grant full control)
   # Right-click uploads folder → Properties → Security → Edit → Everyone → Full Control
   
   # Or via command:
   icacls "C:\path\to\backend\uploads" /grant Users:F
   ```

3. **Check File Size Limits**
   ```php
   // Edit config.php
   define('MAX_UPLOAD_SIZE', 5242880); // 5MB
   
   // Check php.ini limits
   upload_max_filesize = 10M
   post_max_size = 10M
   ```

4. **Verify File Type**
   ```php
   // Allowed: image/jpeg, image/png, image/gif
   // Upload accepts JPG, PNG, GIF only
   ```

5. **Check PHP Error Log**
   ```bash
   # Windows PHP error log location
   # Usually in: C:\PHP\logs\php_error.log
   # Or check php.ini for error_log path
   ```

---

## Validation Errors

### Issue: "GSTIN validation failed"

**Symptoms:**
- Valid-looking GSTIN rejected
- Getting "Invalid GSTIN format" error
- Cannot create customer/business setup

**Solutions:**

1. **GSTIN Format Validation**
   ```
   Format: XX AAAA AA AAAA AAA A Z
   
   Example: 27AABCT1234H1Z0
   - 27: State Code
   - AABCT: First 5 chars of PAN
   - 1234: Serial number
   - H: Alphanumeric
   - 1: Digit
   - Z: Check digit
   - 0: Entity type
   
   Total: 15 characters (no spaces in actual GSTIN)
   ```

2. **Correct Format Examples**
   ```
   ✓ 27AABCT1234H1Z0
   ✓ 09ABACE0000A1Z5
   ✓ 18AABCA1234H1Z0
   
   ✗ 27-AABCT-1234H1Z0 (with hyphens)
   ✗ 27 AABCT 1234H1Z0 (with spaces)
   ✗ AABCT1234H1Z0 (missing state code)
   ```

3. **Test GSTIN via API**
   ```bash
   curl -X POST http://localhost:8000/api/businesssetup \
     -H "Authorization: Bearer YOUR_TOKEN" \
     -H "Content-Type: application/json" \
     -d '{
       "business_name": "Test",
       "gstin": "27AABCT1234H1Z0"
     }'
   ```

---

### Issue: "Email validation failed"

**Symptoms:**
- Valid email rejected
- Getting "Invalid email format" error
- Cannot create customer/business setup

**Solutions:**

1. **Email Format Rules**
   ```
   ✓ user@example.com
   ✓ user.name@example.com
   ✓ user+tag@example.co.in
   ✓ user_name@example-domain.com
   
   ✗ user@example (missing TLD)
   ✗ user@.com (missing domain)
   ✗ @example.com (missing username)
   ✗ user name@example.com (space in email)
   ```

2. **Check for Typos**
   ```
   ✓ admin@navepavtibook.com
   ✗ admin@navepavtibok.com (missing 'o')
   ✗ admin@navepavibook.com (typo)
   ```

3. **Test Email Regex**
   ```bash
   # Regex pattern used: /^[^\s@]+@[^\s@]+\.[^\s@]+$/
   # Just ensure: user@domain.extension
   ```

---

### Issue: "Phone validation failed"

**Symptoms:**
- Phone number rejected
- Getting "Invalid phone format" error
- Cannot add customer

**Solutions:**

1. **Phone Format Rules**
   ```
   ✓ 9876543210 (10 digits)
   ✓ 919876543210 (12 with country code)
   ✓ +919876543210 (with + sign)
   
   ✗ 9876 (too short)
   ✗ 98765432101 (too long)
   ✗ +91-9876543210 (with hyphens - may not work)
   ```

2. **Correct Indian Phone Format**
   ```
   Mobile: 10 digits (9XXXXXXXXX)
   With Country Code: +91 + 10 digits
   With 0: 0XXXXXXXXXX (11 digits)
   ```

3. **Test Examples**
   ```
   ✓ 9876543210
   ✓ 09876543210
   ✓ 919876543210
   ✓ +919876543210
   ```

---

### Issue: "HSN code validation failed"

**Symptoms:**
- Cannot create items
- HSN/SAC codes rejected
- "Invalid HSN format" error

**Solutions:**

1. **HSN Code Format**
   ```
   ✓ 6 digits: 853710
   ✓ 8 digits: 85371000
   
   ✗ 5 digits: 85371 (too short)
   ✗ 9 digits: 853710000 (too long)
   ✗ Letters: 85371A (must be digits only)
   ```

2. **SAC Code Format (for Services)**
   ```
   ✓ 6 digits: 998311
   ✓ 8 digits: 99831100
   
   Same rules as HSN
   ```

3. **Common HSN Codes**
   ```
   - Electrical: 85371X (ACDB, MCB, etc.)
   - Cables: 85441X
   - Accessories: 39269X
   - Services: Use SAC instead of HSN
   ```

4. **Find Correct HSN**
   - Visit: https://www.gstindia.in/
   - Search for your product category
   - Copy exact 6 or 8 digit code

---

## API Response Issues

### Issue: "No data in response" or "null response"

**Symptoms:**
- API returns 200 OK but data is empty
- Getting `{"success": true, "data": null}`
- List endpoints return empty arrays

**Solutions:**

1. **Check if Data Actually Exists**
   ```bash
   # Database query to verify
   SELECT COUNT(*) FROM items;
   SELECT COUNT(*) FROM customers;
   ```

2. **Verify Authentication**
   ```bash
   # Even with 200, check for proper token
   curl -X GET http://localhost:8000/api/item \
     -H "Authorization: Bearer YOUR_TOKEN"
   ```

3. **Check Pagination Parameters**
   ```bash
   # Default per_page is 20, max is 100
   # If page > total_pages, returns empty
   
   ✓ ?page=1&per_page=20
   ✓ ?page=2&per_page=20
   ✗ ?page=100&per_page=20 (no results if only 50 items)
   ```

4. **Check Soft Deletes (Customers)**
   ```sql
   -- Customers have is_active flag
   SELECT * FROM customers WHERE is_active = 1;
   -- Deleted customers: is_active = 0
   ```

---

### Issue: "Validation errors not showing details"

**Symptoms:**
- 400 Bad Request but error messages are vague
- Cannot see which field failed validation
- Getting "Validation failed" without details

**Solutions:**

1. **Check Error Response Format**
   ```json
   {
     "success": false,
     "message": "Validation failed",
     "errors": {
       "field_name": "Specific error message"
     }
   }
   ```

2. **Enable Debug Mode (if available)**
   ```php
   // In config.php
   define('DEBUG_MODE', true);
   ```

3. **Check PHP Error Log**
   ```bash
   tail -f backend/logs/error.log
   # Or on Windows, check php.ini error_log location
   ```

4. **Test with Postman's Console**
   - Postman → View → Show Postman Console
   - See raw request/response
   - Copy response and prettify JSON

---

## Database Issues

### Issue: "Database table doesn't exist"

**Symptoms:**
- "Table 'pavtibook.items' doesn't exist" error
- SQLSTATE[42S02] error
- Cannot insert/select from tables

**Solutions:**

1. **Import Schema File**
   ```bash
   mysql -u root -p pavtibook < database/schema.sql
   ```

2. **Verify Tables Were Created**
   ```bash
   mysql -u root -p pavtibook
   SHOW TABLES;
   ```

3. **Check Database Name**
   ```php
   // In config/Database.php
   define('DB_NAME', 'pavtibook');  // ← Verify this matches
   ```

4. **Recreate Database if Corrupted**
   ```bash
   # Drop and recreate
   mysqladmin -u root -p drop pavtibook
   mysqladmin -u root -p create pavtibook
   mysql -u root -p pavtibook < database/schema.sql
   ```

---

### Issue: "Duplicate entry" or "Unique constraint violation"

**Symptoms:**
- Cannot create duplicate items/customers (expected)
- Getting "Duplicate entry" when trying valid data
- Unique key constraint error

**Solutions:**

1. **Understand Unique Constraints**
   ```sql
   -- These fields are unique:
   - admin_users.username (only one admin)
   - admin_users.email (only one admin)
   - items.item_name (per admin)
   - customers.customer_name (per admin)
   - invoices.invoice_number (per year)
   - quotations.quotation_number (per year)
   ```

2. **Check if Already Exists**
   ```bash
   # Search for existing item
   GET /api/item/search?q=your_item_name
   
   # If found, update instead of create
   PUT /api/item/{id}
   ```

3. **For Invoice Numbers (Different Year)**
   ```
   2024: INV-2024-00001, INV-2024-00002
   2025: INV-2025-00001 (different sequence)
   ```

4. **Reset Sequence if Needed**
   ```sql
   ALTER TABLE items AUTO_INCREMENT = 1;
   ```

---

## Performance Issues

### Issue: "API response is slow"

**Symptoms:**
- Requests taking 5+ seconds
- Dashboard loading slowly
- List endpoints timing out

**Solutions:**

1. **Check Database Performance**
   ```bash
   # Test database connection speed
   mysql -u root -p -h localhost -e "SELECT 1;"
   
   # Should return instantly
   ```

2. **Verify Indexes Exist**
   ```sql
   SHOW INDEXES FROM items;
   SHOW INDEXES FROM customers;
   SHOW INDEXES FROM invoices;
   ```

3. **Check Pagination Usage**
   ```bash
   # Always use pagination
   ✓ GET /api/item?page=1&per_page=20
   ✗ GET /api/item (no pagination - slow with 1000+ items)
   ```

4. **Database Query Optimization**
   ```php
   // Use LIMIT in queries
   SELECT * FROM items LIMIT 20;
   
   // Use indexes on frequently filtered columns
   // admin_id, created_at, status
   ```

5. **Check Server Resources**
   ```bash
   # Windows - Check resource usage
   Task Manager → Performance
   
   # PHP should use <50MB RAM
   # MySQL should use <100MB RAM
   ```

---

### Issue: "Out of memory" error

**Symptoms:**
- "Allowed memory size exhausted" error
- Cannot handle large lists
- Dashboard crashes

**Solutions:**

1. **Increase PHP Memory Limit**
   ```php
   // In php.ini
   memory_limit = 256M
   
   // Or in code (config.php)
   ini_set('memory_limit', '256M');
   ```

2. **Use Pagination (Critical)**
   ```bash
   # Never fetch all items without limit
   # Always paginate
   
   ✓ GET /api/item?page=1&per_page=20
   ✗ GET /api/item
   ```

3. **Reduce Batch Operations**
   ```php
   // Process in smaller chunks
   // Instead of: SELECT * FROM items; (fetch all)
   // Use: SELECT * FROM items LIMIT 100; (fetch 100 at a time)
   ```

---

## CORS Issues (Frontend)

### Issue: "CORS error: Access to XMLHttpRequest blocked"

**Symptoms:**
- Frontend cannot call API
- Browser shows CORS error in console
- "has been blocked by CORS policy" message

**Solutions:**

1. **Check API URL in Frontend**
   ```typescript
   // frontend/src/environments/environment.ts
   export const environment = {
     apiUrl: 'http://localhost:8000/api'  // ← Verify this
   };
   ```

2. **Verify PHP CORS Headers**
   ```php
   // In backend/api/index.php
   header('Access-Control-Allow-Origin: *');
   header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
   header('Access-Control-Allow-Headers: Content-Type, Authorization');
   ```

3. **Check Ports**
   - Frontend: http://localhost:4200
   - Backend: http://localhost:8000
   - Different ports = may need CORS

4. **Preflight Requests (OPTIONS)**
   ```php
   // Handle preflight OPTIONS requests
   if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
       http_response_code(200);
       exit;
   }
   ```

---

## Frontend Angular Issues

### Issue: "Cannot find module" or "Module not found"

**Symptoms:**
- Frontend build fails
- TypeScript compilation error
- Cannot find Angular modules

**Solutions:**

1. **Install Dependencies**
   ```bash
   cd frontend
   npm install
   ```

2. **Check Node Version**
   ```bash
   node --version  # Should be 16+
   npm --version   # Should be 8+
   ```

3. **Clear Node Modules**
   ```bash
   cd frontend
   rm -rf node_modules
   npm install
   ```

4. **Check imports**
   ```typescript
   // Correct
   import { Component } from '@angular/core';
   
   // Wrong
   import { Component } from 'angular'; ✗
   ```

---

## Postman Issues

### Issue: "Cannot access API from Postman"

**Symptoms:**
- "Error: connect ECONNREFUSED"
- Cannot connect to localhost:8000
- Postman showing timeout

**Solutions:**

1. **Verify PHP Server Running**
   ```bash
   # Terminal should show:
   # Development Server (http://localhost:8000)
   # Listening on http://localhost:8000
   ```

2. **Check Postman URL**
   ```
   ✓ http://localhost:8000/api/item
   ✗ http://localhost:8080/api/item (wrong port)
   ✗ https://localhost:8000/api/item (https instead of http)
   ```

3. **Disable Proxy in Postman**
   - Postman → Settings → Proxy → Uncheck "Use system proxy"

4. **Test with curl**
   ```bash
   curl http://localhost:8000/api/item
   # If this works, issue is in Postman
   # If this fails, PHP server issue
   ```

---

## Security Issues

### Issue: "SQL Injection" or "Security vulnerability"

**Symptoms:**
- Security scanner reporting vulnerabilities
- Malicious input affecting data
- Unexpected database changes

**Solutions:**

All input is properly sanitized:
1. **Prepared Statements Used**
   ```php
   // Safe from injection
   $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
   $stmt->execute([$id]);
   ```

2. **Input Validation**
   ```php
   // All inputs validated before use
   ValidationHelper::validateEmail($email);
   ValidationHelper::sanitizeString($input);
   ```

3. **No Dynamic SQL**
   - We don't use string concatenation for queries
   - All queries use ? placeholders

---

## Still Having Issues?

### Debug Checklist

1. **Check PHP Error Log**
   ```bash
   # Get log file path from php.ini
   php -i | grep error_log
   ```

2. **Enable Debug Mode**
   ```php
   // In config.php
   define('DEBUG_MODE', true);
   error_reporting(E_ALL);
   ini_set('display_errors', 1);
   ```

3. **Check File Permissions**
   ```bash
   # All backend files should be readable
   # logs/ and uploads/ should be writable
   ```

4. **Review Recent Changes**
   - What changed before issue appeared?
   - Revert config changes if made
   - Check if database was modified

5. **Test with Minimal Case**
   ```bash
   # Create simplest possible test
   POST /api/auth/login
   # If auth works, other issues are likely downstream
   ```

6. **Search Documentation**
   - Review API_DOCUMENTATION.md
   - Check SETUP_GUIDE.md
   - See QUICK_REFERENCE.md for common patterns

---

**Still stuck?** Review the error message carefully - it usually points to the exact problem!
