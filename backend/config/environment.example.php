<?php
/**
 * NaVe Pavtibook - Environment Configuration Template
 * 
 * SETUP INSTRUCTIONS:
 * 1. Copy this file to backend/config/
 * 2. Rename to .env or environment.php
 * 3. Update values according to your environment
 * 4. Load this configuration in your main config.php
 */

// =============================================
// ENVIRONMENT SETTINGS
// =============================================

// Application environment
const APP_ENV = 'development'; // development | production | staging

// Debug mode
const DEBUG_MODE = true; // false in production
const LOG_ERRORS = true;
const LOG_PATH = dirname(__DIR__) . '/logs/';

// =============================================
// DATABASE CONFIGURATION
// =============================================

const DB_HOST = 'localhost';
const DB_PORT = 3306;
const DB_NAME = 'nave_pavtibook';
const DB_USER = 'root';
const DB_PASSWORD = '';
const DB_CHARSET = 'utf8mb4';
const DB_COLLATION = 'utf8mb4_unicode_ci';

// Connection options
const DB_OPTIONS = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

// =============================================
// APPLICATION SETTINGS
// =============================================

const APP_NAME = 'NaVe Pavtibook';
const APP_VERSION = '1.0.0';
const APP_TIMEZONE = 'Asia/Kolkata';

// Base URLs
const API_BASE_URL = 'http://localhost:8000/api/';
const FRONTEND_BASE_URL = 'http://localhost:4200';
const ADMIN_BASE_URL = 'http://localhost:8000/admin/';

// =============================================
// AUTHENTICATION & SECURITY
// =============================================

// Session settings
const SESSION_TIMEOUT = 1800; // 30 minutes in seconds
const SESSION_COOKIE_NAME = 'NAVEPAVT_SESSION';
const SESSION_COOKIE_SECURE = false; // true for HTTPS only
const SESSION_COOKIE_HTTP_ONLY = true;

// Token settings
const TOKEN_EXPIRY = 86400; // 24 hours in seconds
const TOKEN_LENGTH = 32; // Token string length
const TOKEN_ALGORITHM = 'sha256'; // Token hashing algorithm

// Password settings
const PASSWORD_ALGORITHM = PASSWORD_BCRYPT;
const PASSWORD_OPTIONS = ['cost' => 10];
const PASSWORD_MIN_LENGTH = 8;

// CORS settings
const CORS_ALLOWED_ORIGINS = [
    'http://localhost:4200',
    'http://localhost:3000',
];
const CORS_ALLOWED_METHODS = ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'];
const CORS_ALLOWED_HEADERS = ['Content-Type', 'Authorization'];
const CORS_ALLOW_CREDENTIALS = true;

// =============================================
// FILE UPLOAD SETTINGS
// =============================================

const MAX_FILE_SIZE = 5242880; // 5MB in bytes
const UPLOAD_BASE_PATH = dirname(__DIR__) . '/uploads/';
const UPLOAD_LOGO_PATH = UPLOAD_BASE_PATH . 'logos/';
const UPLOAD_SIGNATURE_PATH = UPLOAD_BASE_PATH . 'signatures/';
const UPLOAD_DOCUMENTS_PATH = UPLOAD_BASE_PATH . 'documents/';

const ALLOWED_IMAGE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/gif' => 'gif',
];
const ALLOWED_DOCUMENT_TYPES = [
    'application/pdf' => 'pdf',
];

// =============================================
// INVOICE & DOCUMENT SETTINGS
// =============================================

// Invoice numbering
const INVOICE_PREFIX = 'INV';
const INVOICE_START_NUMBER = 1000;
const INVOICE_NUMBER_FORMAT = 'INV-YYYY-NNNNN'; // YYYY = year, NNNNN = number

// Quotation numbering
const QUOTATION_PREFIX = 'QT';
const QUOTATION_START_NUMBER = 100;
const QUOTATION_NUMBER_FORMAT = 'QT-YYYY-NNNNN';

// E-Way Bill
const EWAY_BILL_PREFIX = 'EWB';
const EWAY_BILL_NUMBER_FORMAT = 'EWB-YYYY-NNNNNNNN';

// Default terms & conditions
const DEFAULT_INVOICE_TERMS = 'Payment terms as agreed. Please notify within 30 days of any discrepancies.';
const DEFAULT_QUOTATION_TERMS = 'This quotation is valid for 30 days from the date of issue.';
const DEFAULT_INVOICE_DECLARATION = 'We declare that this invoice shows the actual price of the goods/services supplied and all particulars are true and correct.';

// =============================================
// GST SETTINGS
// =============================================

const DEFAULT_CGST_RATE = 9;
const DEFAULT_SGST_RATE = 9;
const DEFAULT_IGST_RATE = 18;

// GST Slab rates available
const GST_SLABS = [0, 5, 12, 18, 28];

// State codes (Sample)
const STATE_CODES = [
    'AN' => 'Andaman and Nicobar Islands',
    'AP' => 'Andhra Pradesh',
    'AR' => 'Arunachal Pradesh',
    'AS' => 'Assam',
    'BR' => 'Bihar',
    'CG' => 'Chhattisgarh',
    'CH' => 'Chandigarh',
    'CT' => 'Chhattisgarh',
    'DD' => 'Daman and Diu',
    'DL' => 'Delhi',
    'DN' => 'Dadra and Nagar Haveli',
    'GA' => 'Goa',
    'GJ' => 'Gujarat',
    'HR' => 'Haryana',
    'HP' => 'Himachal Pradesh',
    'JK' => 'Jammu and Kashmir',
    'JH' => 'Jharkhand',
    'KA' => 'Karnataka',
    'KL' => 'Kerala',
    'LD' => 'Lakshadweep',
    'LA' => 'Ladakh',
    'MP' => 'Madhya Pradesh',
    'MH' => 'Maharashtra',
    'MN' => 'Manipur',
    'ML' => 'Meghalaya',
    'MZ' => 'Mizoram',
    'NL' => 'Nagaland',
    'OD' => 'Odisha',
    'OL' => 'Odisha',
    'PB' => 'Punjab',
    'PY' => 'Puducherry',
    'RJ' => 'Rajasthan',
    'SK' => 'Sikkim',
    'TG' => 'Telangana',
    'TN' => 'Tamil Nadu',
    'TR' => 'Tripura',
    'UP' => 'Uttar Pradesh',
    'UK' => 'Uttarakhand',
    'WB' => 'West Bengal',
];

// =============================================
// E-WAY BILL SETTINGS
// =============================================

// E-Way bill validity (in hours)
const EWAY_BILL_VALIDITY_BASE_HOURS = 1; // 1 hour base
const EWAY_BILL_VALIDITY_PER_KM = 100; // 1 hour per 100 km

// E-Way bill statuses
const EWAY_BILL_STATUSES = [
    'Generated' => 'Generated',
    'Printed' => 'Printed',
    'In-Transit' => 'In-Transit',
    'Delivered' => 'Delivered',
    'Rejected' => 'Rejected',
    'Cancelled' => 'Cancelled',
];

// =============================================
// INVOICE STATUSES
// =============================================

const INVOICE_STATUSES = [
    'Draft' => 'Draft',
    'Generated' => 'Generated',
    'Sent' => 'Sent',
    'Viewed' => 'Viewed',
    'Paid' => 'Paid',
    'Cancelled' => 'Cancelled',
];

const PAYMENT_STATUSES = [
    'Unpaid' => 'Unpaid',
    'Partial' => 'Partial',
    'Paid' => 'Paid',
];

// =============================================
// TRANSACTION TYPES
// =============================================

const TRANSACTION_TYPES = [
    'Invoice' => 'Invoice',
    'Payment Received' => 'Payment Received',
    'Expense' => 'Expense',
    'Purchase' => 'Purchase',
    'Credit Note' => 'Credit Note',
    'Debit Note' => 'Debit Note',
    'Other' => 'Other',
];

const PAYMENT_METHODS = [
    'Cash' => 'Cash',
    'Cheque' => 'Cheque',
    'Bank Transfer' => 'Bank Transfer',
    'Card' => 'Card',
    'Online' => 'Online',
    'Other' => 'Other',
];

// =============================================
// EMAIL SETTINGS (Optional - For Future Use)
// =============================================

const MAIL_ENABLED = false;
const MAIL_FROM = 'noreply@navepavtibook.com';
const MAIL_FROM_NAME = 'NaVe Pavtibook';
const MAIL_DRIVER = 'smtp'; // smtp | sendmail | mailgun
const MAIL_HOST = 'smtp.mailtrap.io';
const MAIL_PORT = 587;
const MAIL_USERNAME = '';
const MAIL_PASSWORD = '';
const MAIL_ENCRYPTION = 'tls'; // tls | ssl

// =============================================
// SMS SETTINGS (Optional - For Future Use)
// =============================================

const SMS_ENABLED = false;
const SMS_PROVIDER = 'twilio'; // twilio | msg91 | nexmo
const SMS_API_KEY = '';
const SMS_API_SECRET = '';

// =============================================
// PAGINATION
// =============================================

const DEFAULT_PAGE_SIZE = 20;
const MAX_PAGE_SIZE = 100;

// =============================================
// EXPORT/REPORT SETTINGS
// =============================================

const ENABLE_PDF_EXPORT = true;
const ENABLE_EXCEL_EXPORT = true;
const ENABLE_CSV_EXPORT = true;

const REPORT_DATE_FORMAT = 'd-m-Y';
const REPORT_TIME_FORMAT = 'H:i:s';
const REPORT_CURRENCY = '₹';

// =============================================
// BACKUP SETTINGS
// =============================================

const BACKUP_ENABLED = true;
const BACKUP_PATH = dirname(__DIR__) . '/backups/';
const BACKUP_FREQUENCY = 'weekly'; // daily | weekly | monthly
const BACKUP_RETENTION_DAYS = 90; // Keep backups for 90 days

// =============================================
// LOGGING
// =============================================

const LOG_LEVEL = 'info'; // debug | info | warning | error
const LOG_MAX_SIZE = '10M'; // Maximum log file size before rotation
const LOG_RETENTION_DAYS = 30;

// =============================================
// FEATURE FLAGS
// =============================================

const FEATURE_STOCK_MANAGEMENT = true;
const FEATURE_MULTI_CURRENCY = false;
const FEATURE_ADVANCED_REPORTS = true;
const FEATURE_RECURRING_INVOICES = false;
const FEATURE_PAYMENT_REMINDERS = false;
const FEATURE_EMAIL_INVOICES = false;
const FEATURE_SMS_ALERTS = false;

// =============================================
// VALIDATION RULES
// =============================================

// GSTIN validation pattern (15 chars)
const GSTIN_PATTERN = '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/';

// PAN validation pattern (10 chars)
const PAN_PATTERN = '/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/';

// IFSC validation pattern (11 chars)
const IFSC_PATTERN = '/^[A-Z]{4}0[A-Z0-9]{6}$/';

// HSN/SAC validation (6 or 8 digits)
const HSN_SAC_PATTERN = '/^[0-9]{6,8}$/';

// =============================================
// CACHE SETTINGS
// =============================================

const CACHE_ENABLED = false;
const CACHE_DRIVER = 'file'; // file | redis | memcached
const CACHE_TTL = 3600; // Cache time to live in seconds

// =============================================
// API RATE LIMITING
// =============================================

const RATE_LIMIT_ENABLED = true;
const RATE_LIMIT_REQUESTS = 100; // Requests per window
const RATE_LIMIT_WINDOW = 3600; // Time window in seconds (1 hour)

// =============================================
// END OF CONFIGURATION
// =============================================

// Sample usage in main config.php:
/*
require_once __DIR__ . '/environment.php';

if (!defined('APP_ENV')) {
    define('APP_ENV', 'development');
}
*/
?>
