# NaVe Pavtibook - Quick Reference Guide

## ⚡ Quick Commands

### Start Backend Server
```bash
cd backend
php -S localhost:8000
```

### Start Frontend Server
```bash
cd frontend
ng serve
# or
npm start
```

### Access Points
- **Frontend**: http://localhost:4200
- **Backend API**: http://localhost:8000/api/
- **API Documentation**: http://localhost:8000/api/docs (if enabled)

---

## 🔑 Default Credentials

| Field | Value |
|-------|-------|
| Username | admin |
| Email | admin@navepavtibook.com |
| Password | Admin@123 |
| **⚠️ Important** | Change password after first login |

---

## 📱 Key Endpoints

### Authentication
```
POST   /api/auth/signup              Create admin account (one-time)
POST   /api/auth/login               Admin login
POST   /api/auth/logout              Logout
GET    /api/auth/profile             Get current profile
PUT    /api/auth/profile             Update profile
POST   /api/auth/change-password     Change password
```

### Setup
```
GET    /api/businesssetup            Get business config
POST   /api/businesssetup            Create business config
PUT    /api/businesssetup            Update business config
POST   /api/businesssetup/upload-logo            Upload logo
GET    /api/businesssetup/logo       Get business logo
```

### Masters
```
GET    /api/item?page=1&per_page=20         Get items (paginated)
GET    /api/item/search?q=search_term       Search items
POST   /api/item                            Create item
GET    /api/item/{id}                       Get item
PUT    /api/item/{id}                       Update item
DELETE /api/item/{id}                       Delete item

GET    /api/customer?page=1&per_page=20     Get customers
GET    /api/customer/search?q=search_term   Search customers
POST   /api/customer                        Create customer
GET    /api/customer/{id}                   Get customer
PUT    /api/customer/{id}                   Update customer
DELETE /api/customer/{id}                   Delete customer
```

### Invoices
```
GET    /api/invoice?page=1&per_page=20      Get invoices
POST   /api/invoice                         Create invoice
GET    /api/invoice/{id}                    Get invoice
POST   /api/invoice/{id}/item               Add item to invoice
POST   /api/invoice/{id}/finalize           Finalize invoice
```

### E-Way Bills
```
GET    /api/ewaybill?page=1&per_page=20     Get e-Way bills
POST   /api/ewaybill/create                 Create from invoice
GET    /api/ewaybill/{id}                   Get e-Way bill
GET    /api/ewaybill/invoice/{invoice_id}   Get for invoice
PUT    /api/ewaybill/{id}/status            Update status
```

### Quotations
```
GET    /api/quotation?page=1&per_page=20    Get quotations
POST   /api/quotation                       Create quotation
GET    /api/quotation/{id}                  Get quotation
POST   /api/quotation/{id}/item             Add item to quotation
```

### Transactions & Ledger
```
GET    /api/transaction?page=1&per_page=20         Get transactions
POST   /api/transaction                            Record transaction
GET    /api/transaction/customer/{customer_id}     Get customer transactions

GET    /api/dashboard/overview                     Dashboard overview
GET    /api/dashboard/invoices-by-month            Monthly invoices
GET    /api/dashboard/customer-ledger              Customer ledger
GET    /api/dashboard/top-customers                Top customers
GET    /api/dashboard/payment-status               Payment summary
GET    /api/dashboard/outstanding-invoices         Outstanding invoices
```

---

## 🔐 Authentication Flow

### 1. Signup (Admin Only - One Time)
```json
POST /api/auth/signup
Content-Type: application/json

{
  "username": "admin",
  "email": "admin@example.com",
  "password": "Admin@123",
  "confirm_password": "Admin@123",
  "first_name": "Admin",
  "last_name": "User",
  "mobile": "9876543210"
}
```

**Response: 201 Created**
```json
{
  "success": true,
  "message": "Admin user created successfully",
  "data": {
    "admin_id": 1
  }
}
```

### 2. Login
```json
POST /api/auth/login
Content-Type: application/json

{
  "username": "admin",
  "password": "Admin@123"
}
```

**Response: 200 OK**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "token": "abc123def456xyz789...",
    "admin": {
      "id": 1,
      "username": "admin",
      "email": "admin@example.com"
    }
  }
}
```

### 3. Use Token in Subsequent Requests
```
Authorization: Bearer abc123def456xyz789...
```

---

## 📋 Validation Rules

### GSTIN (Goods & Services Tax Number)
- **Format**: 15 characters
- **Pattern**: 2 digits + 5 letters + 4 digits + letter + digit + Z + alphanumeric
- **Example**: `27AABCT1234H1Z0`

### PAN (Permanent Account Number)
- **Format**: 10 characters
- **Pattern**: 5 letters + 4 digits + 1 letter
- **Example**: `AAACR5055K`

### IFSC Code (Bank)
- **Format**: 11 characters
- **Pattern**: 4 letters + 0 + 6 digits/letters
- **Example**: `SBIN0001234`

### HSN Code
- **Format**: 6 or 8 digits
- **Example**: `853710`

### SAC Code (Services)
- **Format**: 6 or 8 digits
- **Example**: `998311`

### Password
- **Minimum**: 8 characters
- **Requirements**: 1 uppercase + 1 lowercase + 1 digit
- **Example**: `Admin@123`

### Phone Number
- **Length**: 10-15 digits
- **Example**: `9876543210`

---

## 🔄 Document Generation Workflow

### Create Invoice
1. Create invoice (GET invoice number auto-generated)
2. Add items with HSN/SAC codes
3. GST calculations automatic
4. Finalize invoice (status: Generated)
5. Can now generate e-Way Bill

### Generate e-Way Bill
1. From finalized invoice, create e-Way bill
2. Provide vehicle number and distance
3. Validity auto-calculated
4. e-Way bill number auto-generated
5. Can print or send

### Create Quotation
1. Create quotation (auto-numbering)
2. Set validity date
3. Add items with prices
4. Calculate totals
5. Send to customer

---

## 🛠️ Common Postman Workflow

### Step 1: Set Environment Variables
```json
{
  "base_url": "http://localhost:8000/api",
  "token": "",
  "admin_id": ""
}
```

### Step 2: Authenticate
```
POST {{base_url}}/auth/login

{
  "username": "admin",
  "password": "Admin@123"
}
```

Save response token: `pm.environment.set("token", pm.response.json().data.token)`

### Step 3: Set Auth Header
- Type: Bearer Token
- Token: `{{token}}`

### Step 4: Test Endpoints
```
GET {{base_url}}/businesssetup
GET {{base_url}}/item?page=1&per_page=10
GET {{base_url}}/customer
GET {{base_url}}/dashboard/overview
```

---

## 📊 Dashboard Data

Access dashboard overview:
```
GET /api/dashboard/overview
Authorization: Bearer {token}
```

**Returns:**
- Total invoices (current month)
- Total invoiced amount
- Outstanding balance
- Total customers
- Total items
- Recent 5 invoices
- Total quotations

---

## 🐛 Error Codes & Messages

### 400 - Bad Request
- Validation error
- Missing required fields
- Invalid format

**Response:**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": "Invalid email format"
  }
}
```

### 401 - Unauthorized
- Missing or invalid token
- Token expired
- Authentication required

**Response:**
```json
{
  "success": false,
  "message": "Invalid or expired token"
}
```

### 403 - Forbidden
- Insufficient permissions
- Admin already exists (signup)
- Resource belongs to different admin

### 404 - Not Found
- Resource not found
- Invalid ID

### 500 - Server Error
- Database error
- File operation error
- Unexpected error

---

## 📝 Sample Data Creation

### Create Item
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
    "unit_of_measurement": "Nos"
  }'
```

### Create Customer
```bash
curl -X POST http://localhost:8000/api/customer \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "customer_name": "Able Technoficient Pvt Ltd",
    "email": "info@abletech.com",
    "mobile_primary": "9876543210",
    "address_line1": "Kiradpura",
    "city": "Aurangabad",
    "state": "Maharashtra",
    "state_code": "27",
    "postal_code": "431001"
  }'
```

---

## 🔧 Configuration Checklist

- [ ] MySQL database created
- [ ] Tables created from schema.sql
- [ ] Backend config.php updated with DB credentials
- [ ] Frontend environment.ts updated with API URL
- [ ] PHP server running on port 8000
- [ ] Angular dev server running on port 4200
- [ ] Admin user created via signup
- [ ] Business setup completed
- [ ] At least one item added
- [ ] At least one customer added

---

## 📚 Documentation Files

| File | Purpose |
|------|---------|
| [README.md](README.md) | Project overview |
| [docs/SETUP_GUIDE.md](docs/SETUP_GUIDE.md) | Installation & setup |
| [docs/API_DOCUMENTATION.md](docs/API_DOCUMENTATION.md) | Detailed API docs |
| [database/schema.sql](database/schema.sql) | Database schema |
| [backend/config/environment.example.php](backend/config/environment.example.php) | Configuration template |

---

## 🚀 Next Steps

1. **Setup**: Follow [SETUP_GUIDE.md](docs/SETUP_GUIDE.md)
2. **Test**: Use Postman to test API
3. **Develop**: Create Angular frontend components
4. **Deploy**: Follow production deployment guide
5. **Extend**: Add custom features as needed

---

## 💡 Pro Tips

- **Use Postman**: Collection available in docs folder
- **Check Logs**: See `backend/logs/` for errors
- **Test API First**: Before building frontend
- **Keep Backups**: Regular database backups essential
- **Monitor Tokens**: Token expires after 24 hours
- **Validate Input**: Use provided validators
- **Follow GST Rules**: Refer to official GST website

---

## 🆘 Quick Troubleshooting

| Problem | Solution |
|---------|----------|
| Database connection error | Check MySQL credentials in config.php |
| Port already in use | Use different port: `php -S localhost:8001` |
| CORS error | Verify FRONTEND_URL in config.php |
| Token expired | Login again to get new token |
| 404 on endpoint | Check routing, ensure controller exists |
| Upload fails | Check uploads/ directory permissions |

---

## 📞 Support

For detailed help, refer to:
- Complete Setup Guide: [SETUP_GUIDE.md](docs/SETUP_GUIDE.md)
- API Documentation: [API_DOCUMENTATION.md](docs/API_DOCUMENTATION.md)
- Error logs: `backend/logs/error.log`

---

**Happy coding!** 🎉
