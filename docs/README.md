# NaVe Pavtibook - GST-Compliant Billing & Accounting System

A full-stack web application for generating GST Tax Invoices, e-Way Bills, and Quotations with professional accounting features.

## Project Structure

```
pavtibook/
├── backend/                    # PHP Backend API
│   ├── api/
│   │   └── index.php          # Main router
│   ├── config/
│   │   ├── config.php         # Application configuration
│   │   └── Database.php       # Database connection
│   ├── controllers/           # API controllers
│   │   ├── AuthController.php
│   │   ├── BusinesssetupController.php
│   │   ├── ItemController.php
│   │   ├── CustomerController.php
│   │   └── ... (more controllers)
│   ├── models/                # Data models
│   │   ├── AdminUser.php
│   │   ├── AdminSession.php
│   │   ├── BusinessSetup.php
│   │   ├── Item.php
│   │   ├── Customer.php
│   │   └── ... (more models)
│   ├── middleware/            # Middleware classes
│   │   └── AuthMiddleware.php
│   ├── utils/                 # Utility classes
│   │   ├── ResponseHelper.php
│   │   └── ValidationHelper.php
│   └── validators/            # Custom validators
│
├── frontend/                  # Angular Frontend (to be created)
│   ├── src/
│   ├── angular.json
│   └── ... (Angular project files)
│
├── database/
│   └── schema.sql            # MySQL database schema
│
└── docs/
    └── API_DOCUMENTATION.md  # API endpoints documentation
```

## Tech Stack

- **Frontend**: Angular 18+ with TypeScript, Bootstrap/Tailwind CSS
- **Backend**: PHP 7.4+ (REST API)
- **Database**: MySQL 8.0+
- **Authentication**: Token-based (Session/JWT)

## Installation

### Prerequisites
- PHP 7.4+
- MySQL 8.0+
- Node.js 18+ and npm
- Angular CLI

### Backend Setup

1. **Configure Database**
   ```bash
   # Create database and run schema
   mysql -u root -p < database/schema.sql
   ```

2. **Update Database Credentials** (if needed)
   ```php
   # Edit backend/config/config.php
   define('DB_HOST', 'your_host');
   define('DB_NAME', 'nave_pavtibook');
   define('DB_USER', 'your_user');
   define('DB_PASS', 'your_password');
   ```

3. **Start PHP Server**
   ```bash
   cd backend
   php -S localhost:8000
   ```

### Frontend Setup

1. **Install Dependencies**
   ```bash
   cd frontend
   npm install
   ```

2. **Configure API URL**
   ```typescript
   # Edit src/environments/environment.ts
   export const environment = {
     apiUrl: 'http://localhost:8000/api/'
   };
   ```

3. **Start Development Server**
   ```bash
   ng serve
   ```

Access the application at `http://localhost:4200`

## API Documentation

### Authentication Endpoints

#### 1. Admin Signup (One-time only)
```
POST /api/auth/signup
Content-Type: application/json

{
  "username": "admin",
  "email": "admin@navepavtibook.com",
  "password": "Admin@123",
  "confirm_password": "Admin@123",
  "first_name": "Admin",
  "last_name": "User",
  "mobile": "9876543210"
}

Response: 201 Created
{
  "success": true,
  "message": "Admin user created successfully. Please login.",
  "data": {
    "admin_id": 1
  }
}
```

#### 2. Admin Login
```
POST /api/auth/login
Content-Type: application/json

{
  "username": "admin",
  "password": "Admin@123"
}

Response: 200 OK
{
  "success": true,
  "message": "Login successful",
  "data": {
    "token": "abc123def456...",
    "admin": {
      "id": 1,
      "username": "admin",
      "email": "admin@navepavtibook.com",
      "first_name": "Admin",
      "last_name": "User",
      "mobile": "9876543210"
    }
  }
}
```

#### 3. Check Admin Exists
```
GET /api/auth/check-admin

Response: 200 OK
{
  "success": true,
  "data": {
    "admin_exists": true
  }
}
```

#### 4. Get Profile
```
GET /api/auth/profile
Authorization: Bearer {token}

Response: 200 OK
{
  "success": true,
  "data": {
    "id": 1,
    "username": "admin",
    "email": "admin@navepavtibook.com",
    ...
  }
}
```

#### 5. Update Profile
```
PUT /api/auth/profile
Authorization: Bearer {token}
Content-Type: application/json

{
  "first_name": "Updated",
  "last_name": "Name",
  "email": "newemail@example.com",
  "mobile": "9876543210"
}

Response: 200 OK
```

#### 6. Change Password
```
POST /api/auth/change-password
Authorization: Bearer {token}
Content-Type: application/json

{
  "current_password": "Admin@123",
  "new_password": "NewAdmin@456",
  "confirm_password": "NewAdmin@456"
}

Response: 200 OK
```

#### 7. Logout
```
POST /api/auth/logout
Authorization: Bearer {token}
Content-Type: application/json

{
  "token": "abc123def456..."
}

Response: 200 OK
```

### Business Setup Endpoints

#### 1. Get Business Setup
```
GET /api/businesssetup
Authorization: Bearer {token}

Response: 200 OK
{
  "success": true,
  "data": {
    "id": 1,
    "business_name": "Company Name",
    "gstin": "27AABCT1234H1Z0",
    ...
  }
}
```

#### 2. Create Business Setup
```
POST /api/businesssetup
Authorization: Bearer {token}
Content-Type: application/json

{
  "business_name": "Your Business Name",
  "address_line1": "Address Line 1",
  "city": "City",
  "state": "Maharashtra",
  "state_code": "27",
  "postal_code": "123456",
  "gstin": "27AABCT1234H1Z0",
  "email": "business@example.com",
  "contact_number": "9876543210",
  "bank_account_number": "12345678901234",
  "bank_ifsc_code": "SBIN0001234",
  "bank_name": "State Bank of India"
}

Response: 201 Created
```

#### 3. Update Business Setup
```
PUT /api/businesssetup
Authorization: Bearer {token}
Content-Type: application/json

{
  "business_name": "Updated Business Name",
  ...
}

Response: 200 OK
```

#### 4. Upload Business Logo
```
POST /api/businesssetup/upload-logo
Authorization: Bearer {token}
Content-Type: multipart/form-data

Form Data:
- logo: [image file]

Response: 200 OK
```

#### 5. Get Business Logo
```
GET /api/businesssetup/logo
Authorization: Bearer {token}

Response: 200 OK (Image binary data)
Content-Type: image/png (or jpeg/gif)
```

#### 6. Upload Signature
```
POST /api/businesssetup/upload-signature
Authorization: Bearer {token}
Content-Type: multipart/form-data

Form Data:
- signature: [image file]

Response: 200 OK
```

### Item/Product Endpoints

#### 1. Get All Items
```
GET /api/item?page=1&per_page=20
Authorization: Bearer {token}

Response: 200 OK
{
  "success": true,
  "data": [
    {
      "id": 1,
      "item_name": "Product Name",
      "hsn_code": "123456",
      "unit_price": 1000.00,
      "cgst_percentage": 9,
      ...
    }
  ],
  "pagination": {
    "total": 50,
    "page": 1,
    "per_page": 20,
    "total_pages": 3
  }
}
```

#### 2. Search Items
```
GET /api/item/search?q=product
Authorization: Bearer {token}

Response: 200 OK
{
  "success": true,
  "data": [...]
}
```

#### 3. Create Item
```
POST /api/item
Authorization: Bearer {token}
Content-Type: application/json

{
  "item_name": "Product Name",
  "item_description": "Description",
  "hsn_code": "123456",
  "unit_of_measurement": "Nos",
  "unit_price": 1000.00,
  "cgst_percentage": 9,
  "sgst_percentage": 9,
  "igst_percentage": 18,
  "opening_stock": 100,
  "item_category": "Category Name"
}

Response: 201 Created
```

#### 4. Get Item by ID
```
GET /api/item/{id}
Authorization: Bearer {token}

Response: 200 OK
```

#### 5. Update Item
```
PUT /api/item/{id}
Authorization: Bearer {token}
Content-Type: application/json

{
  "item_name": "Updated Name",
  "unit_price": 1500.00,
  ...
}

Response: 200 OK
```

#### 6. Delete Item
```
DELETE /api/item/{id}
Authorization: Bearer {token}

Response: 200 OK
```

### Customer Endpoints

#### 1. Get All Customers
```
GET /api/customer?page=1&per_page=20
Authorization: Bearer {token}

Response: 200 OK
{
  "success": true,
  "data": [
    {
      "id": 1,
      "customer_name": "Customer Name",
      "gstin": "27AABCT1234H1Z0",
      ...
    }
  ],
  "pagination": {...}
}
```

#### 2. Search Customers
```
GET /api/customer/search?q=customer
Authorization: Bearer {token}

Response: 200 OK
```

#### 3. Create Customer
```
POST /api/customer
Authorization: Bearer {token}
Content-Type: application/json

{
  "customer_name": "Customer Name",
  "customer_type": "Business",
  "gstin": "27AABCT1234H1Z0",
  "email": "customer@example.com",
  "mobile_primary": "9876543210",
  "address_line1": "Address",
  "city": "City",
  "state": "Maharashtra",
  "state_code": "27",
  "postal_code": "123456",
  "credit_limit": 100000.00,
  "credit_period_days": 30
}

Response: 201 Created
```

#### 4. Get Customer by ID
```
GET /api/customer/{id}
Authorization: Bearer {token}

Response: 200 OK
```

#### 5. Update Customer
```
PUT /api/customer/{id}
Authorization: Bearer {token}
Content-Type: application/json

{...}

Response: 200 OK
```

#### 6. Delete Customer
```
DELETE /api/customer/{id}
Authorization: Bearer {token}

Response: 200 OK
```

## Database Schema

### Key Tables

- **admin_users**: Admin user accounts
- **admin_sessions**: Authentication sessions/tokens
- **business_setup**: Business configuration
- **items**: Products/services inventory
- **customers**: Customer master
- **invoices**: GST tax invoices
- **invoice_items**: Invoice line items
- **eway_bills**: e-Way bill records
- **quotations**: Quotation records
- **transactions**: Ledger transactions
- **customer_ledger**: Customer account balances

## Workflow

### 1. Initial Setup
1. Admin signs up (one-time only)
2. Admin logs in
3. Admin configures business details (mandatory)
4. Admin adds items/products to inventory
5. Admin adds customers

### 2. Invoice Generation
1. Create new invoice
2. Select customer
3. Add line items with quantities
4. System calculates GST automatically
5. Generate and print invoice
6. Generate e-Way bill (optional)

### 3. Accounting
- All invoices create transactions
- Customer ledger tracks outstanding balances
- Payments recorded automatically
- Reports and analytics available

## Validation Rules

### GSTIN (Goods and Services Tax Identification Number)
- 15 characters
- Format: 2 digits (state code) + 5 letters + 4 digits + letter + digit + 'Z' + alphanumeric
- Example: 27AABCT1234H1Z0

### HSN/SAC Code
- 6 or 8 digits for HSN (Harmonized System Nomenclature)
- 6 or 8 digits for SAC (Services Accounting Code)

### IFSC Code (Bank)
- 11 characters
- Format: 4 letters + 0 + 6 digits/letters

### Password Requirements
- Minimum 8 characters
- At least 1 uppercase letter
- At least 1 lowercase letter
- At least 1 digit

## Security Features

- Token-based authentication
- Password hashing with bcrypt
- SQL injection prevention (prepared statements)
- CORS protection
- Session timeout management
- Input validation and sanitization

## Default Credentials

After initial setup, use:
- **Username**: admin
- **Email**: admin@navepavtibook.com
- **Password**: Admin@123 (Change on first login)

## Features Checklist

### Authentication ✅
- [x] One-time admin signup
- [x] Login with token-based session
- [x] Change password
- [x] Update profile
- [x] Logout

### Business Setup ✅
- [x] Configure business details
- [x] Upload logo and signature
- [x] Add terms and conditions
- [x] Bank account details
- [x] GST settings

### Masters ✅
- [x] Item/Product management
- [x] Customer management
- [x] Search and pagination
- [x] Stock management (database ready)

### To Be Implemented
- [ ] Invoice generation and printing
- [ ] e-Way bill generation
- [ ] Quotation module
- [ ] Dashboard and analytics
- [ ] Transaction ledger
- [ ] Customer reports
- [ ] Angular frontend UI
- [ ] Print-friendly templates
- [ ] PDF generation

## Development Notes

### Adding New API Endpoints

1. Create controller in `controllers/ControllerName.php`
2. Create corresponding model in `models/ModelName.php`
3. Add public methods following REST conventions (getIndex, postIndex, putById, deleteById)
4. Use ResponseHelper for consistent response format
5. Use ValidationHelper for input validation

### Response Format

All API responses follow this format:

```json
{
  "success": true/false,
  "message": "Response message",
  "data": {...},
  "errors": {...}
}
```

### Error Handling

- 400: Bad Request (validation errors)
- 401: Unauthorized (authentication required)
- 403: Forbidden (insufficient permissions)
- 404: Not Found
- 500: Internal Server Error

## Future Enhancements

1. Multi-user roles (Accountant, Manager, Viewer)
2. Advanced reports and analytics
3. Bank reconciliation
4. Expense tracking
5. Purchase orders
6. Payment reminders
7. Email integration
8. SMS notifications
9. Mobile app support
10. Backup and restore functionality

## Support

For issues and support, please create an issue in the project repository.

## License

This project is proprietary and intended for NaVe Pavtibook use only.
