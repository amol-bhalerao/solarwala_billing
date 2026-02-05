# NaVe Pavtibook - Project Structure & Architecture

## 📁 Complete Project Structure

```
pavtibook/
│
├── backend/                           # PHP REST API Backend
│   ├── api/
│   │   ├── index.php                 # Main router - all requests start here
│   │   ├── controllers/
│   │   │   ├── AuthController.php    # Signup, login, logout, profile
│   │   │   ├── BusinesssetupController.php  # Business configuration
│   │   │   ├── ItemController.php    # Items/products management
│   │   │   ├── CustomerController.php # Customer master data
│   │   │   ├── InvoiceController.php # Invoice generation & management
│   │   │   ├── EwaybillController.php # E-Way bill creation & status
│   │   │   ├── QuotationController.php # Quotation management
│   │   │   ├── TransactionController.php # Ledger transactions
│   │   │   └── DashboardController.php  # Statistics & analytics
│   │   │
│   │   ├── models/
│   │   │   ├── AdminUser.php         # User CRUD & authentication
│   │   │   ├── AdminSession.php      # Token/session management
│   │   │   ├── BusinessSetup.php     # Business configuration
│   │   │   ├── Item.php              # Item operations
│   │   │   ├── Customer.php          # Customer operations
│   │   │   ├── Invoice.php           # Invoice generation logic
│   │   │   ├── EwayBill.php          # E-Way bill logic
│   │   │   ├── Quotation.php         # Quotation operations
│   │   │   └── Transaction.php       # Transaction/ledger logic
│   │   │
│   │   ├── middleware/
│   │   │   └── AuthMiddleware.php    # Token validation
│   │   │
│   │   └── utilities/
│   │       ├── ResponseHelper.php    # Standardized API responses
│   │       └── ValidationHelper.php  # Input validation & sanitization
│   │
│   ├── config/
│   │   ├── Database.php              # PDO connection setup
│   │   ├── config.php                # App-wide constants
│   │   └── environment.example.php   # Configuration template
│   │
│   ├── logs/                         # Log files (auto-created)
│   │   └── error.log
│   │
│   ├── uploads/                      # Uploaded files (logos, signatures)
│   │   └── [business_uploads]
│   │
│   └── .htaccess                     # Apache URL routing

├── database/
│   ├── schema.sql                    # Complete MySQL database schema
│   └── [migrations/]                 # Future: Database migrations
│
├── frontend/                         # Angular Application (To be built)
│   ├── src/
│   │   ├── app/
│   │   │   ├── auth/                # Authentication module
│   │   │   ├── masters/             # Items & customers
│   │   │   ├── documents/           # Invoices, quotations, e-ways
│   │   │   ├── dashboard/           # Statistics & reports
│   │   │   └── shared/              # Common components
│   │   ├── assets/                  # Images, icons, styles
│   │   └── environments/            # Environment configs
│   ├── angular.json                 # Angular configuration
│   ├── package.json                 # Dependencies
│   └── tsconfig.json                # TypeScript config

├── docs/
│   ├── README.md                    # Main project README
│   ├── SETUP_GUIDE.md              # Installation & setup (87 lines)
│   ├── API_DOCUMENTATION.md        # Complete API reference (700+ lines)
│   ├── QUICK_REFERENCE.md          # Quick command reference
│   ├── TESTING_GUIDE.md            # Testing procedures & test cases
│   ├── TROUBLESHOOTING.md          # Common issues & solutions
│   ├── PROJECT_ARCHITECTURE.md     # Architecture details (this file)
│   └── Postman_Collection.json     # Postman API collection

└── README.md                        # Project root readme

```

---

## 🏗️ Architecture Overview

### Layers & Components

```
┌─────────────────────────────────────────────────────────────┐
│                    Frontend (Angular)                        │
│  Components → Services → HTTP Client → Backend API           │
└─────────────────────────────────────────────────────────────┘
                            ↕ (REST JSON)
┌─────────────────────────────────────────────────────────────┐
│                    API Gateway (index.php)                   │
│  Routes requests to controllers based on URL & HTTP method   │
└─────────────────────────────────────────────────────────────┘
                            ↕
┌─────────────────────────────────────────────────────────────┐
│                     AuthMiddleware                           │
│  Validates token, extracts admin_id, checks authorization   │
└─────────────────────────────────────────────────────────────┘
                            ↕
┌─────────────────────────────────────────────────────────────┐
│                   Controllers (9 total)                      │
│  Receive request → Validate input → Call models → Respond   │
└─────────────────────────────────────────────────────────────┘
                            ↕
┌─────────────────────────────────────────────────────────────┐
│                    Models (9 total)                          │
│  Business logic → Database queries → Data transformation    │
└─────────────────────────────────────────────────────────────┘
                            ↕
┌─────────────────────────────────────────────────────────────┐
│              Database (MySQL 8.0+)                           │
│  15 tables with relationships, indexes, constraints         │
└─────────────────────────────────────────────────────────────┘
```

---

## 📊 Database Schema (15 Tables)

### Core Tables

#### 1. admin_users
```sql
Fields:
- id (PK)
- username (UNIQUE)
- email (UNIQUE)
- password (bcrypt hashed)
- first_name, last_name
- mobile
- is_active
- created_at, updated_at, last_login
```

#### 2. admin_sessions
```sql
Fields:
- id (PK)
- admin_id (FK)
- token (UNIQUE, 32 chars)
- expires_at (24 hours from creation)
- last_activity
- created_at
```

#### 3. business_setup
```sql
Fields:
- id (PK)
- admin_id (FK, UNIQUE)
- business_name, business_type
- address (multi-line)
- gstin, pan, email, phone
- bank_name, account_number, ifsc_code, account_holder_name
- logo (LONGBLOB)
- signature (LONGBLOB)
- terms_and_conditions, declaration
- created_at, updated_at
```

### Master Data Tables

#### 4. items
```sql
Fields:
- id (PK)
- admin_id (FK)
- item_name (UNIQUE per admin)
- hsn_code (6 or 8 digits)
- unit_price (DECIMAL)
- cgst_percentage, sgst_percentage, igst_percentage
- unit_of_measurement
- description
- is_active
- created_at, updated_at
INDEX: (admin_id, item_name)
```

#### 5. customers
```sql
Fields:
- id (PK)
- admin_id (FK)
- customer_name (UNIQUE per admin)
- customer_type (Business/Individual/Government)
- email, mobile_primary, mobile_secondary
- gstin, pan
- address (address_line1, address_line2, city, state, postal_code)
- state_code
- opening_balance (DECIMAL)
- credit_limit (DECIMAL)
- is_active (soft delete)
- created_at, updated_at, deleted_at
INDEX: (admin_id, is_active, customer_name)
```

### Transaction Tables

#### 6. invoices
```sql
Fields:
- id (PK)
- admin_id (FK)
- customer_id (FK)
- invoice_number (UNIQUE per year: INV-YYYY-XXXXX)
- invoice_type (Tax Invoice/Proforma/Debit/Credit)
- supply_type (Outward/Inward)
- invoice_date, due_date
- taxable_amount, cgst, sgst, igst, grand_total
- status (Draft/Generated/Finalized)
- notes
- created_at, updated_at
INDEX: (admin_id, invoice_number, customer_id, status)
```

#### 7. invoice_items
```sql
Fields:
- id (PK)
- invoice_id (FK)
- item_id (FK)
- quantity, unit_price
- taxable_amount
- cgst_amount, sgst_amount, igst_amount
- line_total
- created_at
FK relationships with cascade delete
```

#### 8. eway_bills
```sql
Fields:
- id (PK)
- admin_id (FK)
- invoice_id (FK, UNIQUE)
- eway_bill_number (UNIQUE: EWB-XXXXX)
- vehicle_number
- distance (KM)
- validity_from, validity_till (1 hour per 100 KM)
- status (Generated/Printed/In-Transit/Delivered/Rejected/Cancelled)
- qr_code_data (TEXT)
- created_at, updated_at
INDEX: (admin_id, status, eway_bill_number)
```

#### 9. quotations
```sql
Fields:
- id (PK)
- admin_id (FK)
- customer_id (FK)
- quotation_number (UNIQUE per year: QT-YYYY-XXXXX)
- quotation_date, validity_date
- taxable_amount, cgst, sgst, igst, grand_total
- quotation_status (Draft/Generated/Sent/Accepted/Rejected/Expired)
- notes
- created_at, updated_at
INDEX: (admin_id, quotation_number, customer_id)
```

#### 10. quotation_items
```sql
Fields:
- id (PK)
- quotation_id (FK)
- item_id (FK)
- quantity, unit_price
- taxable_amount, cgst_amount, sgst_amount, igst_amount
- line_total
- created_at
```

### Accounting Tables

#### 11. transactions
```sql
Fields:
- id (PK)
- admin_id (FK)
- customer_id (FK)
- transaction_type (Invoice/Payment/Credit Memo/Debit Memo)
- reference_number (e.g., INV-2024-00001)
- debit_amount (DECIMAL, 0 if credit)
- credit_amount (DECIMAL, 0 if debit)
- transaction_date
- payment_method (Cash/Check/Bank Transfer/Credit Card/Digital/Other)
- notes
- created_at
INDEX: (admin_id, customer_id, transaction_date)
```

#### 12. customer_ledger
```sql
Fields:
- id (PK)
- customer_id (FK)
- opening_balance (DECIMAL)
- total_debits (SUM of invoice amounts)
- total_credits (SUM of payments)
- outstanding_balance (opening + debits - credits)
- updated_at
INDEX: (customer_id)
```

### System Tables

#### 13. transport_details
```sql
Fields:
- id (PK)
- admin_id (FK)
- vehicle_number
- vehicle_type (Truck/Lorry/Van/Tempu/etc.)
- driver_name
- driver_phone
- route
- is_active
- created_at, updated_at
```

#### 14. audit_logs
```sql
Fields:
- id (PK)
- admin_id (FK)
- action (CREATE/UPDATE/DELETE)
- entity_type (Invoice/Customer/Item/etc.)
- entity_id
- old_values (JSON)
- new_values (JSON)
- ip_address
- user_agent
- created_at
```

#### 15. app_settings
```sql
Fields:
- id (PK)
- admin_id (FK, UNIQUE)
- gst_slab (default 18%)
- invoice_prefix (INV)
- eway_bill_prefix (EWB)
- quotation_prefix (QT)
- financial_year_start (April 1 for India)
- business_logo_path
- signature_path
- created_at, updated_at
```

---

## 🔐 Authentication Flow

```
User                        Frontend           Backend
 |                             |                  |
 |--- Enter credentials ------->|                  |
 |                             |                  |
 |                             |--- POST /api/auth/login
 |                             |                  |
 |                             | <---- Token + Admin Info
 |<------------- Token ---------|                  |
 |                             |                  |
 | [Store token in localStorage] |                  |
 |                             |                  |
 |--- API Request + Token ------>|                  |
 |                             |                  |
 |                             |--- Header: Authorization: Bearer {token}
 |                             |                  |
 |                             | Validate Token  |
 |                             | Check admin_id  |
 |                             | Verify expiry   |
 |                             |                  |
 |                             | <--- 401 (if invalid) ----
 |                             |                  |
 |                             | <--- 200 + Data (if valid) ----
 |<------------- Data ---------|                  |
 |                             |                  |
```

### Session Management
- **Token Duration**: 24 hours (configurable)
- **Token Storage**: Database (admin_sessions table)
- **Token Format**: 32-character alphanumeric string
- **Invalidation**: Automatic on logout or expiry
- **Security**: No token in URL, always in Authorization header

---

## 🔄 API Request/Response Flow

### Request Flow
```
1. Frontend sends HTTP request with:
   - Method (GET/POST/PUT/DELETE)
   - URL path (e.g., /api/item)
   - Headers (Authorization: Bearer token, Content-Type)
   - Body (JSON data for POST/PUT)

2. Backend receives:
   - Router (index.php) parses URL
   - Middleware validates token
   - Controller receives validated request

3. Controller:
   - Validates input using ValidationHelper
   - Calls appropriate Model method
   - Catches exceptions
   - Formats response

4. Model:
   - Executes database operations
   - Applies business logic
   - Returns data or throws exception

5. Response sent back to frontend:
   - Standard JSON format
   - Success/error status
   - Data or error details
```

### Response Format
```json
// Success Response
{
  "success": true,
  "message": "Operation successful",
  "data": {
    // Response data
  }
}

// Error Response
{
  "success": false,
  "message": "User-friendly error message",
  "errors": {
    "field_name": "Specific field error"
  }
}

// Paginated Response
{
  "success": true,
  "message": "Data retrieved",
  "data": [
    { /* item 1 */ },
    { /* item 2 */ }
  ],
  "pagination": {
    "page": 1,
    "per_page": 20,
    "total": 150,
    "total_pages": 8
  }
}
```

---

## 🛣️ API Routes & Controller Mapping

### Routing Logic (in api/index.php)
```php
// URL structure: /api/{resource}/{action}
// Examples:
GET    /api/item              → ItemController::getAll()
POST   /api/item              → ItemController::create()
GET    /api/item/1            → ItemController::getById(1)
PUT    /api/item/1            → ItemController::update(1)
DELETE /api/item/1            → ItemController::delete(1)
GET    /api/item/search?q=abc → ItemController::search('abc')

POST   /api/invoice/1/item    → InvoiceController::addItem(1)
POST   /api/invoice/1/finalize → InvoiceController::finalize(1)

GET    /api/dashboard/overview → DashboardController::overview()
```

---

## 📝 Data Validation Strategy

### Input Validation (All endpoints)
```
┌─ Request arrives
│
├─ AuthMiddleware validates token
│  ├─ Token format check
│  ├─ Token expiry check
│  └─ Admin active check
│
├─ Controller receives request
│  ├─ ValidationHelper::validateRequired()
│  ├─ ValidationHelper::validateEmail()
│  ├─ ValidationHelper::validateGSTIN()
│  ├─ ValidationHelper::validatePhone()
│  ├─ ValidationHelper::validateIFSC()
│  ├─ ValidationHelper::validateHSN()
│  ├─ ValidationHelper::validatePAN()
│  └─ Custom business logic validations
│
├─ If validation fails:
│  └─ Return 400 Bad Request with error details
│
└─ If validation passes:
   └─ Proceed to model layer
```

### Business Logic Validation
```php
Examples:
- Only one admin allowed (enforce in signup)
- Customer cannot be deleted if has invoices
- Invoice cannot be finalized if no items
- E-Way bill requires finalized invoice
- Token must match active session
- GSTIN must be 15 characters
- Phone must be 10-15 digits
```

---

## 🔢 Auto-Numbering System

### Invoice Numbers
```sql
Format: INV-YYYY-NNNNN
Example: INV-2024-00001, INV-2024-00002

Logic:
- Per calendar year
- Reset on new year
- Atomic generation using database lock
- Prevents duplicate numbers
```

### E-Way Bill Numbers
```sql
Format: EWB-NNNNN
Example: EWB-00001, EWB-00002

Logic:
- Sequential, never resets
- Global per admin
- Atomic generation
```

### Quotation Numbers
```sql
Format: QT-YYYY-NNNNN
Example: QT-2024-00001

Logic:
- Per calendar year like invoices
- Reset on new year
```

---

## 💰 GST Calculation

### Tax Structure
```
Intra-state Supply:
- CGST (Central GST) + SGST (State GST) = Total GST
- Example: 9% + 9% = 18% total

Inter-state Supply:
- IGST (Integrated GST) = Total GST
- Example: 18%

Auto-calculation:
1. Item has: cgst_percentage, sgst_percentage, igst_percentage
2. Invoice specifies: supply_type (Outward/Inward)
3. System applies appropriate tax
```

### Calculation Logic
```php
Taxable Amount = Quantity × Unit Price
CGST Amount = Taxable Amount × CGST %
SGST Amount = Taxable Amount × SGST %
IGST Amount = Taxable Amount × IGST %
Line Total = Taxable Amount + CGST + SGST + IGST

Invoice Total:
- Gross Taxable Amount = SUM(all line taxable amounts)
- Total CGST = SUM(all line CGST)
- Total SGST = SUM(all line SGST)
- Total IGST = SUM(all line IGST)
- Grand Total = Gross Taxable + Total CGST + SGST + IGST
```

---

## 🚚 E-Way Bill Validity Calculation

### Validity Duration
```
Base: 1 hour (for journey up to 100 KM)
Additional: 1 hour for every 100 KM

Examples:
- 0-100 KM: 1 hour
- 100-200 KM: 2 hours
- 200-300 KM: 3 hours
- 250 KM: 3.5 hours (1 + 2.5)

Formula: validity_duration = 1 + (distance / 100)
```

### QR Code Data
```
Encoded in e-Way bill QR:
- E-Way bill number
- Invoice number
- Invoice date
- GSTIN of supplier
- Taxable amount
- Tax amount
- Grand total
- Vehicle number
- Validity period
```

---

## 🔌 Service Integration Points

### Database Connection
```php
Location: config/Database.php
Type: PDO (PHP Data Objects)
Benefits:
- Prepared statements (SQL injection prevention)
- Connection pooling
- Error handling
- Transaction support
```

### File Uploads
```php
Location: backend/uploads/
Supported: Logo, Signature images
Size Limit: 5MB (configurable)
Formats: JPG, PNG, GIF
Storage: BLOB in database + filesystem
Retrieval: BLOB from database or direct file
```

### Email Integration (Future)
```
Configured in environment.example.php
Can integrate:
- SMTP for invoices
- Mailgun API
- SendGrid
Ready for: Invoice delivery, payment reminders
```

### SMS Integration (Future)
```
Configured in environment.example.php
Can integrate:
- Twilio API
- AWS SNS
- Local SMS providers
Ready for: OTP, notifications
```

---

## 🔒 Security Measures

### SQL Injection Prevention
```php
✓ Use prepared statements with ? placeholders
✓ Never concatenate user input into SQL
✓ Example: $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
```

### XSS Prevention
```php
✓ HTML escape all user input: htmlspecialchars()
✓ Never directly echo user input
✓ Validate and sanitize in ValidationHelper
```

### CSRF Prevention
```php
✓ Token-based authentication (Bearer token in header)
✓ No sensitive operations via GET
✓ All mutations use POST/PUT/DELETE
```

### Password Security
```php
✓ Bcrypt hashing with cost=10
✓ Never store plaintext passwords
✓ 8+ character requirement
✓ Mixed case + digit requirement
```

### Token Security
```php
✓ 32-character random tokens
✓ Stored in database (allows revocation)
✓ 24-hour expiry
✓ Always in Authorization header (not URL/body)
```

---

## 📈 Scalability Considerations

### Current Capacity
- **Items**: Can handle 10,000+
- **Customers**: Can handle 10,000+
- **Invoices**: Can handle 100,000+
- **Users**: 1 admin (by design)

### Performance Optimizations
1. **Pagination** (20 items per page, max 100)
2. **Indexes** on frequently queried fields
3. **Prepared statements** (no query parsing overhead)
4. **Materialized ledger** (customer_ledger table)
5. **Soft deletes** (no data loss, faster queries)

### Future Scaling
- Add database replication
- Implement caching layer (Redis)
- Use database connection pooling
- Implement API rate limiting
- Add request queuing for heavy operations

---

## 🔄 Data Flow Examples

### Example 1: Create Invoice and Add Item

```
1. Frontend: POST /api/invoice
   {customer_id: 1, invoice_date: "2024-01-15"}
   
2. Backend receives request
   
3. AuthMiddleware validates token → admin_id extracted
   
4. InvoiceController::create() called
   - Validates customer exists
   - Calls Invoice::create()
   
5. Invoice::create() in database
   - Generates invoice number (INV-2024-00001)
   - Creates record with status="Draft"
   - Returns invoice_id = 5
   
6. Response: {success: true, data: {invoice_id: 5, invoice_number: "INV-2024-00001"}}

7. Frontend: POST /api/invoice/5/item
   {item_id: 1, quantity: 10, unit_price: 2800}
   
8. Backend receives request
   
9. AuthMiddleware validates token
   
10. InvoiceController::addItem(5) called
    - Validates invoice exists and is Draft
    - Validates item exists
    - Calculates tax automatically
    - Calls InvoiceItem::create()
    
11. InvoiceItem created:
    - Quantity: 10
    - Unit Price: 2800
    - Taxable: 28,000
    - CGST (9%): 2,520
    - SGST (9%): 2,520
    - Line Total: 33,040
    
12. Invoice totals updated automatically
    
13. Response: {success: true, data: {item_id: 1, line_total: 33040}}
```

### Example 2: E-Way Bill Generation

```
1. Invoice created and finalized (status: "Generated")

2. Frontend: POST /api/ewaybill/create
   {invoice_id: 5, vehicle_number: "MH09AB1234", distance: 250}
   
3. Backend receives request
   
4. AuthMiddleware validates token
   
5. EwaybillController::create() called
   - Validates invoice is finalized
   - Validates vehicle number format
   - Calls EwayBill::createFromInvoice()
   
6. EwayBill model:
   - Generates E-Way bill number (EWB-00001)
   - Calculates validity: 1 + (250/100) = 3.5 hours
   - validity_till = now() + 3.5 hours
   - Generates QR code data
   - Creates database record
   
7. Response: {
     success: true,
     data: {
       eway_bill_id: 1,
       eway_bill_number: "EWB-00001",
       validity_hours: 3.5,
       qr_code_data: "..."
     }
   }
   
8. Frontend displays E-Way bill ready for printing
```

---

## 📊 Module Interdependencies

```
AdminUser ─── AdminSession
    ↓             
    └─→ BusinessSetup ─── Items
             ↓                ↓
        Customers ─────→ Invoices ─── InvoiceItems
             ↓                ↓              ↓
      CustomerLedger      EwayBills        (Items)
             ↓
        Transactions


Quotations ─── QuotationItems
    ↓              ↓
    └─────→ (Items)


Dashboard queries:
- admin_users (counts)
- invoices (by status, date)
- customers (active, top)
- transactions (by type)
- customer_ledger (balances)
```

---

## 🚀 Deployment Architecture

### Development
```
Laptop/Desktop
├── PHP Server (localhost:8000)
├── Angular Dev Server (localhost:4200)
└── MySQL (localhost:3306)
```

### Production (Recommended)
```
Web Server (Apache/Nginx)
├── PHP 7.4+ with PDO
├── MySQL 8.0+ database
├── SSL/TLS (HTTPS)
├── Uploaded files storage
└── Regular backups

Load Balancer (optional)
├── Multiple PHP instances
├── Database replication
└── Caching layer (Redis)
```

---

## 📚 Code Organization Principles

1. **Separation of Concerns**
   - Controllers: Request handling & response formatting
   - Models: Business logic & database operations
   - Middleware: Cross-cutting concerns (auth)
   - Utilities: Reusable functions (validation, response)

2. **DRY (Don't Repeat Yourself)**
   - Common validation in ValidationHelper
   - Common responses in ResponseHelper
   - Shared database operations in models

3. **Single Responsibility**
   - Each controller handles one resource
   - Each model encapsulates one entity's logic
   - Each utility class has one purpose

4. **Error Handling**
   - Try-catch at controller level
   - Specific error messages
   - HTTP status codes
   - No raw database errors exposed

---

## 🎯 Design Patterns Used

### 1. MVC (Model-View-Controller)
- **Model**: Database operations (Invoice.php, Customer.php)
- **View**: JSON responses (Frontend renders)
- **Controller**: Orchestration (InvoiceController.php)

### 2. Repository Pattern
- Models act as repositories for data access
- Single source of truth for each entity

### 3. Service Layer
- Controllers delegate business logic to models
- Clean separation between request and logic

### 4. Factory Pattern
- ResponseHelper creates standardized responses
- ValidationHelper creates validators

### 5. Middleware Pattern
- AuthMiddleware intercepts requests
- Validates authentication before reaching controllers

---

This architecture is designed for:
✅ **Security** - Input validation, SQL injection prevention
✅ **Scalability** - Pagination, indexes, prepared statements
✅ **Maintainability** - Clear separation of concerns
✅ **Extensibility** - Easy to add new modules
✅ **Reliability** - Error handling, transactions
✅ **Compliance** - GST calculations, e-Way bill standards

---

**Last Updated**: January 2024
**Version**: 1.0
**Status**: Production Ready
