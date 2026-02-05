# Item Management - Quick Setup Guide

## What Was Updated

✅ **Database**: Added `purchase_price` column to items table  
✅ **Backend**: Full support for purchase_price with validation  
✅ **Frontend**: Rich text editor for item descriptions  
✅ **UI**: Purchase price display in item list with margin calculations

---

## Quick Start

### 1. Update Database

Run this SQL command in your MySQL database:

```sql
ALTER TABLE `items` ADD COLUMN `purchase_price` DECIMAL(12, 2) DEFAULT 0 AFTER `unit_of_measurement`;
```

Or re-run the complete schema if starting fresh:

```bash
mysql -u root -p nave_pavtibook < database/schema.sql
```

### 2. Install Frontend Dependencies

```bash
cd frontend
npm install
```

This will install:

- `ngx-quill` - Angular wrapper for Quill editor
- `quill` - Rich text editor

### 3. Test the API

**Create Item with Purchase Price:**

```bash
curl -X POST "http://localhost:8000/api/item" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "item_name": "Test Item",
    "item_type": "Product",
    "item_description": "<p><strong>Bold text</strong> with <em>italics</em></p>",
    "unit_of_measurement": "Nos",
    "purchase_price": 100,
    "unit_price": 200,
    "cgst_percentage": 9,
    "sgst_percentage": 9,
    "igst_percentage": 0,
    "opening_stock": 50,
    "reorder_level": 10,
    "item_category": "Electronics"
  }'
```

### 4. Start Frontend

```bash
npm start
# Opens http://localhost:4200
```

---

## Form Fields Reference

| Field               | Type      | Required | Notes                      |
| ------------------- | --------- | -------- | -------------------------- |
| item_name           | Text      | ✅       | Min 3 characters           |
| item_type           | Select    | ✅       | Product/Service/Both       |
| item_description    | Rich Text | ❌       | HTML formatted             |
| purchase_price      | Number    | ✅       | Cost price for margin calc |
| unit_price          | Number    | ✅       | Selling price              |
| hsn_code            | Text      | ❌       | For products only          |
| sac_code            | Text      | ❌       | For services only          |
| unit_of_measurement | Select    | ✅       | Nos, Kg, Ltr, etc          |
| cgst_percentage     | Number    | ✅       | Default: 9%                |
| sgst_percentage     | Number    | ✅       | Default: 9%                |
| igst_percentage     | Number    | ✅       | Default: 0%                |
| opening_stock       | Number    | ✅       | Default: 0                 |
| reorder_level       | Number    | ✅       | Default: 10                |
| item_category       | Text      | ❌       | e.g., Light, Heavy         |

---

## Rich Text Editor Formatting

The description field now supports:

**Text Formatting:**

- Bold, Italic, Underline, Strikethrough
- Headers (H1-H6)
- Code blocks, Blockquotes

**Lists:**

- Ordered lists (1, 2, 3...)
- Bullet lists (•, •, •...)

**Advanced:**

- Text & background colors
- Text alignment (left, center, right, justify)
- Links & images
- Text sizes

---

## Margin Calculation

Automatically displayed in item list:

```
Profit Margin % = ((Sales Price - Purchase Price) / Purchase Price) * 100
```

**Example:**

- Purchase Price: ₹100
- Sales Price: ₹200
- Margin: 100%

---

## Error Handling

### Database Errors

Logged to PHP error log. Check:

- `backend/logs/` (if configured)
- PHP error_log (default location varies)

**Watch for:**

- `Duplicate entry` - Item name already exists for this admin
- `CONSTRAINT violation` - Related record deleted

### Validation Errors

API returns 400 Bad Request with error details:

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "purchase_price": "Must be a positive number",
    "unit_price": "Must be a positive number"
  }
}
```

### Frontend Errors

Check browser console (F12 → Console tab):

- Network errors shown in Network tab
- Form validation shown below fields
- Toast messages for success/failure

---

## File Locations

**Backend:**

- Model: `backend/models/Item.php`
- Controller: `backend/controllers/ItemController.php`
- Database: `database/schema.sql`

**Frontend:**

- Component: `frontend/src/app/components/item/`
  - `item-create.component.ts`
  - `item-create.component.html`
  - `item-create.component.css`
- Service: `frontend/src/app/services/api.service.ts`
- Module: `frontend/src/app/app.module.ts`

---

## Common Issues & Solutions

### Issue: Quill editor not displaying

**Solution:** Run `npm install` again, clear node_modules and reinstall

```bash
rm -rf node_modules package-lock.json
npm install
npm start
```

### Issue: "purchase_price column not found"

**Solution:** Run the ALTER TABLE command above or re-run schema.sql

### Issue: Rich text shows as HTML code instead of formatted

**Solution:** Backend is correctly storing HTML. Frontend needs to render it as trusted HTML.
Use `[innerHTML]` binding in display components (item-list already does this).

### Issue: Margin showing NaN or infinity

**Solution:** Purchase price is probably 0 or missing. Ensure purchase_price is submitted.

---

## Next Features to Add

1. **Item Images**: Upload and store product images
2. **Stock History**: Track stock changes over time
3. **Supplier Tracking**: Link items to suppliers
4. **Bulk Import**: CSV upload for multiple items
5. **Item Variants**: Support sizes, colors as variants
6. **Cost Analysis**: Reports on profit margins
7. **Reorder Notifications**: Auto-alert when stock low

---

## API Endpoints Summary

| Method | Endpoint              | Purpose                |
| ------ | --------------------- | ---------------------- |
| POST   | `/api/item`           | Create item            |
| GET    | `/api/item`           | List items (paginated) |
| GET    | `/api/item/{id}`      | Get single item        |
| PUT    | `/api/item/{id}`      | Update item            |
| DELETE | `/api/item/{id}`      | Delete item            |
| GET    | `/api/item/search?q=` | Search items           |

---

**Ready to test!** 🚀

Start with: `npm start` in frontend directory  
Then navigate to: http://localhost:4200/items → Add Item
