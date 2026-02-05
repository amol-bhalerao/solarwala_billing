# 🧪 Item Form Feature Testing Guide

## Quick Test Instructions

### Prerequisites
1. Backend server running on `http://localhost:8000`
2. Frontend running on `http://localhost:4200`
3. Logged in as admin user

## Step-by-Step Testing

### Test 1: Create a Product with HSN Code

1. **Navigate to Item Creation**
   - Go to Dashboard → Items menu
   - Click "Add New Item" button
   - Should navigate to `/items/create` route

2. **Fill in Product Information**
   - Item Name: `Premium Laptop` ✅
   - Item Type: Select `Product` from dropdown ✅
   - HSN Code: Enter `8471` (should be visible because type is Product) ✅
   - SAC Code: Should NOT be visible ✅
   - Category: `Electronics`
   - Description: `High-performance laptop computer`
   - UOM: `Nos`

3. **Enter Pricing Information**
   - Purchase Price: `50000`
   - Sales Price: `65000`
   - Profit Margin: Should auto-calculate to `30.00%`

4. **Set Tax Rates**
   - CGST: `9%`
   - SGST: `9%`
   - IGST: Should default to `0%` ✅ (verify this changed from 18%)

5. **Verify Final Price Calculation**
   - In Price Summary panel (right side):
   - Purchase Price: ₹50,000
   - Sales Price: ₹65,000
   - Profit per Unit: ₹15,000
   - Margin %: 30.00%
   - CGST + SGST + IGST: 18.00%
   - **Final Price (incl. GST): ₹76,700** ✅
   - Calculation: 65,000 + (65,000 × 18/100) = 76,700

6. **Set Stock Information**
   - Opening Stock: `50`
   - Reorder Level: `10`

7. **Submit the Form**
   - Click "Create Item" button
   - Wait for success message
   - Should redirect to items list

### Test 2: Create a Service with SAC Code

1. **Start New Item Creation**
   - Go to Items → Add New Item
   - Click Reset button to clear previous data

2. **Fill in Service Information**
   - Item Name: `IT Consultation Service` ✅
   - Item Type: Select `Service` from dropdown ✅
   - SAC Code: Enter `9965` (should be visible because type is Service) ✅
   - HSN Code: Should NOT be visible ✅
   - Category: `Professional Services`
   - Description: `IT consultation and technical support`
   - UOM: `Nos`

3. **Enter Pricing Information**
   - Purchase Price: `0` (service, no cost)
   - Sales Price: `5000`

4. **Set Tax Rates**
   - CGST: `9%`
   - SGST: `9%`
   - IGST: Should show `0%` (default) ✅

5. **Verify Final Price**
   - In Price Summary:
   - **Final Price (incl. GST): ₹5,900** ✅
   - Calculation: 5,000 + (5,000 × 18/100) = 5,900

6. **Set Stock**
   - Opening Stock: `0` (services don't have stock)
   - Reorder Level: `0`

7. **Submit**
   - Click "Create Item"
   - Verify success and redirect

### Test 3: Create Item Without Tax Code (Optional)

1. **Start New Item**
   - Clear form or click Reset

2. **Fill in Item Information**
   - Item Name: `Generic Product` ✅
   - Item Type: `Product` ✅
   - HSN Code: Leave EMPTY ✅
   - SAC Code: Should not be visible
   - Category: `Miscellaneous`
   - Description: `Product without HSN classification`
   - UOM: `Nos`

3. **Enter Prices**
   - Purchase Price: `1000`
   - Sales Price: `1500`

4. **Set Tax**
   - CGST: `9%`
   - SGST: `9%`
   - IGST: Should be `0%`

5. **Verify Final Price**
   - **Final Price (incl. GST): ₹1,770** ✅
   - Calculation: 1,500 + (1,500 × 18/100) = 1,770

6. **Submit**
   - Form should accept empty HSN (no validation error) ✅
   - Should successfully create item

### Test 4: Real-Time Price Calculation

1. **Create new item**
   - Fill name: `Test Product`
   - Type: `Product`
   - Sales Price: `1000`
   - CGST: `9%`, SGST: `9%`, IGST: `0%`

2. **Verify Initial Final Price**
   - Should show: ₹1,180 (1000 + 180)

3. **Change GST Rates and Watch Price Update**
   - Change CGST to `10%` → Final Price updates to ₹1,190 ✅
   - Change SGST to `10%` → Final Price updates to ₹1,200 ✅
   - Change IGST to `5%` → Final Price updates to ₹1,250 ✅

4. **Change Unit Price and Watch Price Update**
   - Change Sales Price to `2000`
   - With CGST:10%, SGST:10%, IGST:5% (25% total)
   - Should update to: ₹2,500 (2000 + 500) ✅

5. **Verify Calculations**
   - Price updates instantly (no lag)
   - No need to click calculate button
   - All prices in Price Summary update together

### Test 5: Form Reset Functionality

1. **Fill Form with Data**
   - Item Name: `Test Product`
   - Item Type: `Service` (not default)
   - IGST: `18%` (not default)
   - HSN Code: `1452`
   - Various other fields

2. **Click Reset Button**
   - Verify Item Type resets to `Product` ✅
   - Verify IGST resets to `0%` ✅
   - Verify HSN/SAC codes clear ✅
   - Verify Item Name clears ✅
   - Verify other fields clear ✅

3. **Verify Final Price Recalculates**
   - Should reset to `0` or recalculate with default values ✅

### Test 6: Type Switching

1. **Create Item**
   - Item Name: `Type Test`
   - Item Type: `Product`
   - HSN Code: `8471` (visible)
   - SAC Code: Not visible

2. **Switch Item Type to Service**
   - Select `Service` from dropdown
   - HSN Code field should DISAPPEAR ✅
   - SAC Code field should APPEAR ✅
   - HSN Code value should clear/reset ✅

3. **Switch Back to Product**
   - Select `Product` from dropdown
   - SAC Code field should DISAPPEAR ✅
   - HSN Code field should APPEAR ✅
   - Previous HSN value might be cleared ✅

## Expected Results Summary

| Test | Expected Result | Status |
|------|-----------------|--------|
| Product HSN visible | ✅ HSN field shows | Test Now |
| Service SAC visible | ✅ SAC field shows | Test Now |
| Product SAC hidden | ✅ SAC field hidden | Test Now |
| Service HSN hidden | ✅ HSN field hidden | Test Now |
| IGST default | ✅ Shows 0% not 18% | Test Now |
| Optional codes | ✅ Form accepts empty | Test Now |
| Final price calculation | ✅ Shows with GST | Test Now |
| Real-time updates | ✅ Price updates instantly | Test Now |
| Reset defaults | ✅ IGST→0%, Type→Product | Test Now |
| Form validation | ✅ All required fields validated | Test Now |

## API Validation

### Expected API Behavior

**Create Product with HSN:**
```json
POST /api/item
{
  "item_name": "Laptop",
  "item_type": "Product",
  "hsn_code": "8471",
  "sac_code": "",
  "unit_price": 65000,
  "cgst_percentage": 9,
  "sgst_percentage": 9,
  "igst_percentage": 0
}
```
Expected Response: ✅ Success (no validation error for HSN format)

**Create Service without SAC:**
```json
POST /api/item
{
  "item_name": "Consultation",
  "item_type": "Service",
  "hsn_code": "",
  "sac_code": "",
  "unit_price": 5000
}
```
Expected Response: ✅ Success (empty SAC is valid)

## Troubleshooting

### Issue: HSN/SAC field not showing/hiding

**Solution:**
1. Clear browser cache: `Ctrl+Shift+Delete`
2. Reload the page: `Ctrl+F5`
3. Check browser console for errors: `F12`

### Issue: Final price not updating

**Solution:**
1. Check that form values are changing
2. Open browser console to check for errors
3. Verify valueChanges subscription in component (should run in ngOnInit)

### Issue: IGST still showing 18%

**Solution:**
1. Build frontend: `npm run build`
2. Hard refresh browser: `Ctrl+Shift+R`
3. Check that component file has `igst_percentage: [0, ...]`

### Issue: Form validation rejecting valid codes

**Solution:**
1. Check backend ValidationHelper.php has regex `/^[a-zA-Z0-9]{1,20}$/`
2. Verify ItemController.php uses `!empty()` not `isset()`
3. Check browser console for API errors

## Success Criteria

✅ All 6 main tests pass
✅ Price calculations are correct (show GST included)
✅ IGST defaults to 0%
✅ HSN/SAC fields show/hide correctly
✅ Form accepts optional codes
✅ Real-time updates work
✅ Reset button clears and resets defaults
✅ Type switching changes visible fields
✅ No validation errors on empty codes
✅ API accepts flexible code formats

---

**Test Date:** [Enter date when testing]
**Tested By:** [Enter your name]
**Result:** PASS / FAIL

