# Quick Test Guide - Items & Customers List

## How to Test

### 1. Access the Application

```
http://localhost:4200
```

### 2. Login

- Email: `admin@navepavtibook.com`
- Password: `Admin@123`

### 3. Test Items List

**Navigate to:** Dashboard → Items OR directly to `/items`

**Expected Behavior:**

- ✅ Should show a table with all items
- ✅ Display columns: Item Name, HSN Code, Purchase Price, Sales Price, Margin %, Taxes, Stock, Actions
- ✅ Show 1 item: "Item 1" with Product type, ₹100 purchase price, ₹150 sales price

**Test Actions:**

1. **Add Item:**
   - Click "Add Item" button
   - Fill in form with Quill editor
   - Submit and verify item appears in list

2. **Edit Item:**
   - Click pencil/edit icon on any item row
   - Modify details and save
   - Verify changes appear in list

3. **View Item:**
   - Click eye/view icon on any item row
   - Should navigate to details page

4. **Delete Item:**
   - Click trash/delete icon on any item row
   - Confirm deletion dialog
   - Item should disappear from list after deletion

### 4. Test Customers List

**Navigate to:** Dashboard → Customers OR directly to `/customers`

**Expected Behavior:**

- ✅ Should show a table with all customers
- ✅ Display columns: Customer Name, Email, Phone, GST IN, State, Actions
- ✅ Show 13 customers starting with "Amol Bhalerao"

**Test Actions:**

1. **Add Customer:**
   - Click "Add Customer" button
   - Fill in form
   - Submit and verify customer appears in list

2. **Edit Customer:**
   - Click pencil/edit icon on any customer row
   - Modify details and save
   - Verify changes appear in list

3. **View Customer:**
   - Click eye/view icon on any customer row
   - Should navigate to details page

4. **Delete Customer:**
   - Click trash/delete icon on any customer row
   - Confirm deletion dialog
   - Customer should disappear from list after deletion

## Visual Reference

### Items Table Structure

```
┌─────────┬──────────┬──────────┬────────────┬──────────┬──────┬──────┬──────┬───────┬─────────┐
│ Name    │ HSN Code │ Purchase │ Sales      │ Margin   │ CGST │ SGST │ IGST │ Stock │ Actions │
│         │          │ Price    │ Price      │ %        │ %    │ %    │ %    │       │         │
├─────────┼──────────┼──────────┼────────────┼──────────┼──────┼──────┼──────┼───────┼─────────┤
│ Item 1  │ 1452     │ ₹100.00  │ ₹150.00    │ 50.00%   │ 9%   │ 9%   │ 0%   │ 20/10 │ 📝 👁️ 🗑️ │
└─────────┴──────────┴──────────┴────────────┴──────────┴──────┴──────┴──────┴───────┴─────────┘
```

### Customers Table Structure

```
┌──────────────────┬───────────────────┬──────────────┬──────────┬─────────────────┬─────────┐
│ Customer Name    │ Email             │ Phone        │ GST IN   │ State           │ Actions │
├──────────────────┼───────────────────┼──────────────┼──────────┼─────────────────┼─────────┤
│ Amol Bhalerao    │ amol@gmail.com    │ 7020566733   │ (empty)  │ Maharashtra     │ 📝 👁️ 🗑️ │
│ Direct Test      │ (none)            │ 1234567890   │ (empty)  │ Maharashtra     │ 📝 👁️ 🗑️ │
│ Test             │ (none)            │ 9999999999   │ (empty)  │ TestState       │ 📝 👁️ 🗑️ │
└──────────────────┴───────────────────┴──────────────┴──────────┴─────────────────┴─────────┘
```

## API Endpoints

### Get Items

```
GET /api/item
Authorization: Bearer {token}

Response:
{
  "success": true,
  "data": [
    {
      "id": 1,
      "item_name": "Item 1",
      "item_type": "Product",
      "purchase_price": "100.00",
      "unit_price": "150.00",
      ...
    }
  ],
  "pagination": {
    "total": 1,
    "page": 1,
    "per_page": 20,
    "total_pages": 1
  }
}
```

### Delete Item

```
DELETE /api/item/{id}
Authorization: Bearer {token}

Response:
{
  "success": true,
  "message": "Item deleted successfully"
}
```

### Get Customers

```
GET /api/customer
Authorization: Bearer {token}

Response:
{
  "success": true,
  "data": [
    {
      "id": 3,
      "customer_name": "Amol Bhalerao",
      "email": "amol@gmail.com",
      "mobile_primary": "7020566733",
      "state": "Maharashtra",
      ...
    }
  ],
  "pagination": {
    "total": 13,
    "page": 1,
    "per_page": 20,
    "total_pages": 1
  }
}
```

### Delete Customer

```
DELETE /api/customer/{id}
Authorization: Bearer {token}

Response:
{
  "success": true,
  "message": "Customer deleted successfully"
}
```

## Troubleshooting

### Items/Customers not showing?

1. Check browser console for errors (F12 → Console)
2. Verify token is valid (check localStorage)
3. Ensure backend server is running on port 8000
4. Check network tab for API response status

### Delete not working?

1. Verify delete button was clicked
2. Check if confirmation dialog appeared
3. Look for error message in UI
4. Check browser console for API errors

### Edit button not navigating?

1. Verify routing is configured for `/items/edit/:id` and `/customers/edit/:id`
2. Check if edit components exist
3. Look for console errors about missing routes

## Current Data

**Database State:**

- 1 Item in database
- 13 Customers in database
- All marked as active (is_active = 1)

**Test Data:**

- Item: "Item 1" - Product type with rich text description, ₹100 cost, ₹150 selling price
- Customers: Multiple test and real customer entries

---

**Last Updated:** January 26, 2026
**Status:** ✅ Ready for Testing
