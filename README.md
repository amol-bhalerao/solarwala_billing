# 🧾 NaVe Pavtibook - GST Billing & Accounting System

A professional, full-stack web application for generating GST Tax Invoices, e-Way Bills, and Quotations with comprehensive accounting features.

## 📋 Features

✅ **Authentication & Authorization**
- One-time admin signup (single user system)
- Secure token-based authentication
- Session management with timeout

✅ **Business Setup**
- Configure business details, logo, and signature
- Bank account information
- Terms & conditions management
- Auto-populate on all documents

✅ **Master Data Management**
- Items/Products/Services with HSN/SAC codes
- Customer management with ledger tracking
- Transport and vehicle details
- Stock management (database ready)

✅ **Document Generation**
- GST-compliant Tax Invoices
- e-Way Bills with auto-calculation
- Professional Quotations
- Print-friendly layouts

✅ **Accounting & Ledger**
- Transaction recording
- Customer ledger management
- Outstanding balance tracking
- Payment status monitoring

✅ **Analytics & Dashboard**
- Total sales and revenue
- Customer insights
- Payment status summary
- Monthly trends
- Outstanding invoices report

## 🚀 Quick Start

### Prerequisites
- PHP 7.4+ with PDO
- MySQL 8.0+
- Node.js 18+
- npm 9+

### Installation

**Backend Setup**
```bash
# 1. Create database
mysql -u root -p < database/schema.sql

# 2. Configure if needed
# Edit backend/config/config.php

# 3. Create uploads directory
mkdir backend/uploads

# 4. Start PHP server
cd backend
php -S localhost:8000
```

**Frontend Setup**
```bash
# 1. Install dependencies
cd frontend
npm install

# 2. Start Angular
ng serve
# Or: npm start
```

**Access Application**
- Frontend: http://localhost:4200
- API: http://localhost:8000/api/

**Default Credentials**
- Username: admin
- Password: Admin@123

⚠️ Change password on first login!

---

## 📁 Project Structure

```
pavtibook/
├── backend/                 # PHP REST API
│   ├── api/                # Router
│   ├── config/             # Configuration
│   ├── controllers/        # API controllers
│   ├── models/             # Data models
│   ├── middleware/         # Auth & utilities
│   ├── utils/              # Helper classes
│   └── uploads/            # User files
│
├── frontend/               # Angular App
│   ├── src/               # Source code
│   └── angular.json       # Config
│
├── database/              # Database
│   └── schema.sql         # MySQL schema
│
└── docs/                  # Documentation
    ├── README.md          # Full documentation
    ├── SETUP_GUIDE.md     # Installation guide
    └── API_DOCUMENTATION.md
```

---

## 📚 Documentation

### Complete Setup Guide
See [docs/SETUP_GUIDE.md](docs/SETUP_GUIDE.md) for:
- Detailed installation instructions
- Database configuration
- First-time setup workflow
- Troubleshooting common issues
- Production deployment guide

### API Documentation
See [docs/API_DOCUMENTATION.md](docs/API_DOCUMENTATION.md) or [docs/README.md](docs/README.md) for:
- All API endpoints
- Request/response examples
- Authentication flow
- Error handling
- Data validation rules

---

## 🔐 Security Features

- Token-based authentication with expiry
- Password hashing with bcrypt
- SQL injection prevention (prepared statements)
- Input validation and sanitization
- CORS protection
- Session timeout management
- Audit logging (database ready)

---

## 📊 Database Schema

Key Tables:
- `admin_users` - Admin accounts
- `admin_sessions` - Authentication tokens
- `business_setup` - Business configuration
- `items` - Products/services inventory
- `customers` - Customer master data
- `invoices` - GST tax invoices
- `invoice_items` - Invoice line items
- `eway_bills` - E-Way bill records
- `quotations` - Quotation records
- `transactions` - Ledger transactions
- `customer_ledger` - Customer balances
- `app_settings` - Application settings

See [database/schema.sql](database/schema.sql) for complete schema.

---

## 🛠️ Technology Stack

| Component | Technology |
|-----------|-----------|
| Frontend | Angular 18+, TypeScript, Bootstrap/Tailwind |
| Backend | PHP 7.4+, REST API |
| Database | MySQL 8.0+ |
| Auth | Token-based Sessions |
| Formats | JSON, PDF (ready) |

---

## 🔄 Workflow

1. **Admin Signup** → One-time only
2. **Admin Login** → Enter credentials
3. **Business Setup** → Configure business (mandatory)
4. **Master Setup** → Add items and customers
5. **Invoice Creation** → Create and finalize invoices
6. **Generate e-Way Bill** → Optional, from invoice
7. **Track Payments** → Monitor customer ledger
8. **View Reports** → Dashboard analytics

---

## 🎯 Use Cases

✅ Small & Medium Businesses (SMB)
✅ Trading companies
✅ Manufacturing units
✅ Service providers
✅ Distributors
✅ Retailers with GST compliance needs

---

## 📋 Sample Data

**Default Admin User**
```
Username: admin
Email: admin@navepavtibook.com
Password: Admin@123
```

**Test Items** (Pre-loaded in database)
- ACDB Single Phase 32A
- DCDB 1 In 1 Out
- Mc4 Connector
- SECURE SINGLE PHASE
- GEN METER

**Test Customer** (Pre-loaded)
- Able Technoficient (Opc) Pvt Limited
- Location: Aurangabad, Maharashtra

---

## 🐛 Troubleshooting

### Database Connection Error
- Verify MySQL is running
- Check credentials in config.php
- Ensure database exists

### Port Already in Use
```bash
# Use different port
php -S localhost:8001
ng serve --port 4300
```

### CORS Error
- Verify FRONTEND_URL in config.php
- Should match Angular dev server URL

### Token Expired
- Login again to get new token
- Update authorization header

See [docs/SETUP_GUIDE.md](docs/SETUP_GUIDE.md) for more troubleshooting.

---

## 🚀 Deployment

For production deployment guide, see [docs/SETUP_GUIDE.md](docs/SETUP_GUIDE.md#production-deployment) including:
- Pre-deployment checklist
- HTTPS/SSL setup
- Database backups
- Performance optimization

---

## 📝 API Endpoints Summary

### Authentication
- `POST /api/auth/signup` - Admin registration
- `POST /api/auth/login` - Admin login
- `POST /api/auth/logout` - Logout
- `GET /api/auth/profile` - Get profile
- `PUT /api/auth/profile` - Update profile
- `POST /api/auth/change-password` - Change password

### Masters
- `GET/POST /api/item` - Items management
- `GET/POST /api/customer` - Customers management

### Documents
- `GET/POST /api/invoice` - Invoices
- `POST /api/invoice/{id}/item` - Add invoice item
- `GET/POST /api/quotation` - Quotations
- `GET/POST /api/ewaybill` - E-Way bills

### Accounting
- `GET/POST /api/transaction` - Record transactions
- `GET /api/dashboard/*` - Dashboard & reports

See [docs/API_DOCUMENTATION.md](docs/API_DOCUMENTATION.md) for complete API reference.

---

## 🎓 Learning Resources

- [Angular Documentation](https://angular.io)
- [PHP PDO](https://www.php.net/manual/en/book.pdo.php)
- [MySQL Documentation](https://dev.mysql.com/doc/)
- [GST India Official](https://www.gst.gov.in/)
- [E-Way Bill System](https://ewaybill.nic.in/)

---

## 📄 License

This project is proprietary and confidential.
Intended for authorized use only.

---

## 👨‍💻 Support

For issues and support:
1. Check documentation in `/docs` folder
2. Review error logs in `backend/logs/`
3. Test API with Postman
4. Check browser console for frontend errors

---

## 🎉 Ready to Use!

Your NaVe Pavtibook application is complete and ready for deployment.

### Next Steps:
1. ✅ Follow [SETUP_GUIDE.md](docs/SETUP_GUIDE.md) for installation
2. ✅ Review [API_DOCUMENTATION.md](docs/API_DOCUMENTATION.md) for API details
3. ✅ Create your business setup
4. ✅ Start generating invoices!

**Happy Invoicing!** 🚀

---

**Version**: 1.0.0  
**Last Updated**: January 2026
