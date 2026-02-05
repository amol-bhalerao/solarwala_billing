# NaVe Pavtibook - Complete Setup Guide

## Prerequisites

### System Requirements
- **Operating System**: Windows, Mac, or Linux
- **PHP**: 7.4+ with extensions: PDO, PDO_MySQL, JSON, mbstring
- **MySQL**: 8.0+
- **Node.js**: 18.0+
- **npm**: 9.0+
- **Git**: (optional, for version control)

### Development Tools (Recommended)
- VS Code
- Postman (for API testing)
- MySQL Workbench or DBeaver
- XAMPP/WAMP/LAMP stack

---

## Step 1: Installation

### 1.1 Clone/Extract Project
```bash
# Extract the pavtibook folder to your preferred location
cd c:\Users\[YourUsername]\Desktop\pavtibook
```

### 1.2 Backend Setup

#### Install PHP Dependencies (if using Composer)
```bash
cd backend
# No external dependencies required for this version
# All classes use native PHP
```

#### Configure Database

**Option A: Using MySQL Command Line**
```bash
# Open MySQL client
mysql -u root -p

# Run the schema file
source c:\Users\abamo\Desktop\pavtibook\database\schema.sql

# Verify database created
SHOW DATABASES;
USE nave_pavtibook;
SHOW TABLES;
```

**Option B: Using MySQL Workbench/DBeaver**
1. Open your MySQL client
2. Create new connection
3. Open `database/schema.sql`
4. Execute the entire script

#### Update Configuration (if needed)
```php
# Edit backend/config/config.php

define('DB_HOST', 'localhost');      // Your MySQL host
define('DB_NAME', 'nave_pavtibook');
define('DB_USER', 'root');           // Your MySQL username
define('DB_PASS', '');               // Your MySQL password
```

#### Create Upload Directory
```bash
# Windows
mkdir backend\uploads

# Mac/Linux
mkdir backend/uploads
chmod 755 backend/uploads
```

#### Start PHP Development Server
```bash
cd backend
php -S localhost:8000

# Output should show:
# Development Server (http://localhost:8000)
# Listening on http://localhost:8000
# Press Ctrl-C to quit
```

### 1.3 Frontend Setup

#### Install Angular CLI (Global)
```bash
npm install -g @angular/cli
```

#### Install Frontend Dependencies
```bash
cd frontend
npm install
```

#### Configure API URL
```typescript
# Edit frontend/src/environments/environment.ts

export const environment = {
  production: false,
  apiUrl: 'http://localhost:8000/api/'
};

# Edit frontend/src/environments/environment.prod.ts
export const environment = {
  production: true,
  apiUrl: 'https://yourdomain.com/api/'
};
```

#### Start Angular Development Server
```bash
ng serve
# OR
npm start

# Output should show:
# Compiling @angular/cdk ...
# ✔ Compiled successfully
# Application bundle generated successfully
# Watch mode enabled
# Local:   http://localhost:4200/
```

---

## Step 2: Application Access

### Access Points

1. **Frontend**: http://localhost:4200
2. **API Base**: http://localhost:8000/api/
3. **API Test (Postman)**: Import collection from `docs/postman_collection.json`

---

## Step 3: First Time Setup

### 3.1 Admin Signup

1. Open http://localhost:4200 in your browser
2. You'll see the signup page (if no admin exists)
3. Fill in signup form:
   - **Username**: admin
   - **Email**: admin@navepavtibook.com
   - **Password**: Admin@123 (Change after first login)
   - **First Name**: Admin
   - **Last Name**: User
   - **Mobile**: 9876543210

4. Click "Sign Up"
5. Redirected to login page

### 3.2 Admin Login

1. Login with credentials:
   - **Username**: admin
   - **Password**: Admin@123

2. First login: You'll be redirected to Business Setup (mandatory)

### 3.3 Business Setup (MANDATORY)

Configure your business details:

**Basic Information**
- Business Name: Your Company Name
- Address: Full address
- City/State: Your location
- Postal Code: Zip code

**Tax Information**
- GSTIN: 27AABCT1234H1Z0 (example)
- PAN: AAACR5055K (optional)

**Contact Information**
- Email: business@company.com
- Contact Number: 9876543210
- Alternate Contact: (optional)
- Website: (optional)

**Bank Details** (Required for invoices)
- Bank Name: State Bank of India
- Account Number: 12345678901234
- IFSC Code: SBIN0001234
- Branch: (optional)
- UPI ID: (optional)

**Additional Settings**
- Upload Logo (optional)
- Upload Signature (optional)
- Default Terms & Conditions
- Invoice Declaration Text

**Save** → Business setup complete

---

## Step 4: Create Test Data

### 4.1 Add Items/Products

1. Navigate to: Masters → Items
2. Click "Add New Item"
3. Fill in:
   - Item Name: ACDB Single Phase 32A
   - Description: (optional)
   - HSN Code: 853710
   - Unit Price: 2800.00
   - GST: 9% CGST + 9% SGST
   - Category: Electronics

4. Click "Save"

### 4.2 Add Customers

1. Navigate to: Masters → Customers
2. Click "Add New Customer"
3. Fill in:
   - Customer Name: Able Techno (Opc) Pvt Ltd
   - Type: Business
   - GSTIN: 27AARCA6197Q1ZI (optional)
   - Email: customer@example.com
   - Mobile: 9876543210
   - Address: Kiradpura, Aurangabad
   - City: Aurangabad
   - State: Maharashtra
   - Postal Code: 431001

4. Click "Save"

---

## Step 5: Generate Test Invoice

### 5.1 Create Invoice

1. Navigate to: Documents → Invoices
2. Click "Create Invoice"
3. Fill in:
   - Invoice Date: Today's date
   - Customer: Select "Able Techno (Opc) Pvt Ltd"
   - Supply Type: Intra-State

4. Click "Create"

### 5.2 Add Line Items

1. Click "Add Item"
2. Select item: "ACDB Single Phase 32A"
3. Quantity: 2
4. Unit Price: 2800.00
5. GST will auto-calculate
6. Click "Add"

### 5.3 Generate Invoice

1. Review invoice details
2. Click "Finalize & Generate"
3. Invoice is now generated

### 5.4 Generate e-Way Bill

1. From generated invoice, click "Generate e-Way Bill"
2. Fill in:
   - Vehicle Number: MH20CT8201
   - Distance: 100 KM
   - Supply Type: Outward-Supply

3. Click "Generate"

---

## Step 6: API Testing with Postman

### 6.1 Import Collection
1. Open Postman
2. File → Import
3. Select `docs/postman_collection.json`
4. Collection imported with all endpoints

### 6.2 Test Authentication

**POST /api/auth/login**
```json
{
  "username": "admin",
  "password": "Admin@123"
}
```

Response will contain `token`. Copy this token.

### 6.3 Set Authorization Header

1. In Postman, click "Authorization" tab
2. Type: Bearer Token
3. Token: Paste the token from login response
4. All subsequent requests will use this token

### 6.4 Test Endpoints

```
GET /api/auth/profile              - Get current profile
GET /api/businesssetup             - Get business setup
GET /api/item                      - Get all items
GET /api/customer                  - Get all customers
GET /api/invoice                   - Get all invoices
GET /api/dashboard/overview        - Get dashboard stats
```

---

## Step 7: Project Structure

```
pavtibook/
├── backend/
│   ├── api/
│   │   └── index.php              ← Main router
│   ├── config/
│   │   ├── config.php             ← Configuration
│   │   └── Database.php           ← DB connection
│   ├── controllers/               ← API endpoints
│   │   ├── AuthController.php
│   │   ├── BusinesssetupController.php
│   │   ├── ItemController.php
│   │   ├── CustomerController.php
│   │   ├── InvoiceController.php
│   │   ├── EwaybillController.php
│   │   ├── QuotationController.php
│   │   ├── TransactionController.php
│   │   └── DashboardController.php
│   ├── models/                    ← Data models
│   ├── middleware/                ← Auth & utilities
│   ├── utils/
│   ├── uploads/                   ← User uploaded files
│   └── logs/
│
├── frontend/                      ← Angular app
│   ├── src/
│   ├── angular.json
│   └── package.json
│
├── database/
│   └── schema.sql                 ← DB schema
│
└── docs/
    ├── README.md
    ├── API_DOCUMENTATION.md
    └── SETUP_GUIDE.md             ← This file
```

---

## Common Issues & Solutions

### Issue 1: Database Connection Error

**Error**: "Database Connection Error: SQLSTATE[HY000]"

**Solution**:
1. Verify MySQL is running
2. Check credentials in `backend/config/config.php`
3. Verify database exists: `SHOW DATABASES;`

### Issue 2: Port 8000 Already in Use

**Error**: "Address already in use"

**Solution**:
```bash
# Use different port
php -S localhost:8001

# Update frontend API URL to http://localhost:8001/api/
```

### Issue 3: Angular Port 4200 Already in Use

**Error**: "Port 4200 is already in use"

**Solution**:
```bash
ng serve --port 4300
# Application accessible at http://localhost:4300
```

### Issue 4: CORS Error

**Error**: "Cross-Origin Request Blocked"

**Solution**:
1. Verify `FRONTEND_URL` in `backend/config/config.php`
2. Should match your Angular development URL
3. Example: `http://localhost:4200`

### Issue 5: Token Expired

**Error**: "Invalid or expired token"

**Solution**:
1. Login again
2. Copy new token
3. Update Postman/Frontend with new token

### Issue 6: File Upload Issues

**Error**: "Failed to upload logo"

**Solution**:
1. Verify `backend/uploads/` directory exists
2. Check file size < 5MB
3. Use JPEG, PNG, or GIF format only

---

## Development Workflow

### Adding New Feature: Example - Transport Module

1. **Create Model**
   ```php
   # backend/models/Transport.php
   class Transport { ... }
   ```

2. **Create Controller**
   ```php
   # backend/controllers/TransportController.php
   class TransportController {
       public function getIndex() { ... }
       public function postIndex() { ... }
   }
   ```

3. **Test in Postman**
   ```
   GET /api/transport
   POST /api/transport
   ```

4. **Create Angular Service**
   ```typescript
   # frontend/src/app/services/transport.service.ts
   ```

5. **Create Angular Component**
   ```typescript
   # frontend/src/app/modules/masters/transport
   ```

---

## Database Maintenance

### Backup Database
```bash
# Windows
mysqldump -u root -p nave_pavtibook > backup.sql

# Mac/Linux
mysqldump -u root -p nave_pavtibook > backup.sql
```

### Restore Database
```bash
# Windows
mysql -u root -p nave_pavtibook < backup.sql
```

### Clean Expired Sessions
```sql
DELETE FROM admin_sessions WHERE expires_at < NOW();
```

---

## Production Deployment

### Pre-Deployment Checklist

- [ ] Update `APP_ENV` to 'production' in `config.php`
- [ ] Disable error display: `display_errors = 0`
- [ ] Update API URL to production domain
- [ ] Enable HTTPS/SSL certificate
- [ ] Create `.htaccess` for API routing
- [ ] Set proper file permissions (755 for directories, 644 for files)
- [ ] Database backups automated
- [ ] Logs directory writable

### Deployment Files

**.htaccess for Apache**
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /api/
    RewriteRule ^index\.php$ - [L]
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule . /api/index.php [L]
</IfModule>
```

---

## Additional Resources

- [Angular Documentation](https://angular.io/docs)
- [PHP PDO Documentation](https://www.php.net/manual/en/book.pdo.php)
- [MySQL Documentation](https://dev.mysql.com/doc/)
- [GST Compliance Guide](https://www.gst.gov.in/)
- [E-Way Bill Documentation](https://ewaybill.nic.in/)

---

## Support & Troubleshooting

For detailed API documentation, see: [API_DOCUMENTATION.md](API_DOCUMENTATION.md)

For issues:
1. Check application logs in `backend/logs/`
2. Review database connections
3. Test API endpoints with Postman
4. Check browser console for frontend errors

---

## Next Steps

1. **Frontend UI Development**: Create Angular components for all modules
2. **PDF Generation**: Implement invoice PDF export
3. **Email Integration**: Send invoices via email
4. **Mobile App**: Develop React Native or Flutter app
5. **Advanced Reports**: Implement more analytics
6. **Multi-user Support**: Add role-based access

---

**Setup Complete!** 🎉

Your NaVe Pavtibook application is now ready to use.

Access at: http://localhost:4200

Default Login:
- Username: admin
- Password: Admin@123
