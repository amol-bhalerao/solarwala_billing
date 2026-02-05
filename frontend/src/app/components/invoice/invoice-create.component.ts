
import { Component, OnInit } from '@angular/core';
import { FormBuilder, FormGroup, FormArray, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { ApiService } from '../../services/api.service';

@Component({
    selector: 'app-invoice-create',
    templateUrl: './invoice-create.component.html',
    styleUrls: ['./invoice-create.component.css']
})
export class InvoiceCreateComponent implements OnInit {
    form: FormGroup;
    customerForm: FormGroup;
    itemForm: FormGroup;

    loading = false;
    error = '';
    successMessage = '';

    customers: any[] = [];
    items: any[] = [];
    filteredItems: any[] = [];

    showCustomerModal = false;
    showItemModal = false;
    selectedCustomer: any = null;
    invoiceItems: any[] = [];
    invoiceNotes = '';

    // Quill editor configuration
    editorModules = {
        toolbar: [
            ['bold', 'italic', 'underline', 'strike'],
            ['blockquote', 'code-block'],
            [{ 'list': 'ordered' }, { 'list': 'bullet' }],
            [{ 'header': [1, 2, 3, false] }],
            ['link', 'image'],
            ['clean']
        ]
    };

    states: string[] = [
        'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh',
        'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jharkhand', 'Karnataka',
        'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram',
        'Nagaland', 'Odisha', 'Punjab', 'Rajasthan', 'Sikkim', 'Tamil Nadu',
        'Telangana', 'Tripura', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal',
        'Puducherry', 'Chandigarh', 'Lakshadweep', 'Daman and Diu', 'Dadra and Nagar Haveli'
    ];

    constructor(
        private formBuilder: FormBuilder,
        private apiService: ApiService,
        private router: Router
    ) {
        this.form = this.formBuilder.group({
            customer_id: ['', Validators.required],
            invoice_date: [new Date().toISOString().split('T')[0], Validators.required],
            invoice_type: ['Tax Invoice', Validators.required]
        });

        this.customerForm = this.formBuilder.group({
            customer_name: ['', [Validators.required, Validators.minLength(3)]],
            email: ['', [Validators.required, Validators.email]],
            mobile_primary: ['', [Validators.required, Validators.pattern(/^\d{10}$/)]],
            gstin: [''],
            address_line1: ['', Validators.required],
            city: ['', Validators.required],
            state: ['', Validators.required],
            postal_code: ['', [Validators.required, Validators.pattern(/^\d{6}$/)]]
        });

        this.itemForm = this.formBuilder.group({
            item_id: ['', Validators.required],
            quantity: [1, [Validators.required, Validators.min(1)]],
            unit_price: [0, Validators.required],
            cgst_percentage: [9, Validators.required],
            sgst_percentage: [9, Validators.required],
            igst_percentage: [18, Validators.required]
        });
    }

    ngOnInit(): void {
        this.loadCustomers();
        this.loadItems();
    }

    loadCustomers(): void {
        this.apiService.getCustomers().subscribe({
            next: (response) => {
                if (response.success) {
                    // API returns data as array directly for paginated responses
                    this.customers = Array.isArray(response.data) ? response.data : (response.data.customers || []);
                }
            },
            error: (error) => console.error('Failed to load customers', error)
        });
    }

    loadItems(): void {
        this.apiService.getItems().subscribe({
            next: (response) => {
                if (response.success) {
                    // API returns data as array directly for paginated responses
                    this.items = Array.isArray(response.data) ? response.data : (response.data.items || []);
                    this.filteredItems = this.items;
                }
            },
            error: (error) => console.error('Failed to load items', error)
        });
    }

    selectCustomer(event: Event): void {

        const customerId = (event.target as HTMLSelectElement).value;
        const customer = this.customers.find(c => c.id == customerId || c.id === Number(customerId));
        this.selectedCustomer = customer;
        if (customer) {
            this.form.patchValue({ customer_id: customer.id });
        } else {
            this.form.patchValue({ customer_id: '' });
        }
    }

    openCustomerModal(): void {
        this.showCustomerModal = true;
    }

    closeCustomerModal(): void {
        this.showCustomerModal = false;
        this.customerForm.reset();
    }

    createCustomerInline(): void {
        if (this.customerForm.invalid) {
            this.error = 'Please fill all required customer fields';
            return;
        }

        this.apiService.createCustomer(this.customerForm.value).subscribe({
            next: (response) => {
                if (response.success) {
                    const newCustomer = response.data;
                    this.customers.push(newCustomer);
                    this.form.patchValue({ customer_id: newCustomer.id });
                    this.selectedCustomer = newCustomer;
                    this.closeCustomerModal();
                    this.successMessage = 'Customer created and selected!';
                    setTimeout(() => this.successMessage = '', 3000);
                }
            },
            error: (error) => {
                this.error = error.error?.message || 'Failed to create customer';
            }
        });
    }

    openItemModal(): void {
        this.showItemModal = true;
    }

    closeItemModal(): void {
        this.showItemModal = false;
        this.itemForm.reset({ quantity: 1, cgst_percentage: 9, sgst_percentage: 9, igst_percentage: 18 });
    }

    onItemSelected(event: Event): void {
        const itemId = (event.target as HTMLSelectElement).value;
        const item = this.items.find(i => i.id == itemId || i.id === Number(itemId));
        if (item) {
            this.itemForm.patchValue({
                unit_price: item.unit_price,
                cgst_percentage: item.cgst_percentage || 9,
                sgst_percentage: item.sgst_percentage || 9,
                igst_percentage: item.igst_percentage || 18
            });
        }
        // Do NOT auto-add item here. Only update form fields.
    }

    addItemToInvoice(): void {
        if (this.itemForm.invalid) {
            this.error = 'Please select an item and enter quantity';
            return;
        }

        const itemId = this.itemForm.get('item_id')?.value;
        const item = this.items.find(i => i.id == itemId || i.id === Number(itemId));

        if (!item) {
            this.error = 'Item not found';
            return;
        }

        // Prevent duplicate item add
        if (this.invoiceItems.some(i => i.item_id == itemId)) {
            this.error = 'This item is already added to the invoice.';
            return;
        }

        const formValue = this.itemForm.value;
        // Ensure all numbers are numbers, not strings
        const quantity = Number(formValue.quantity);
        const unit_price = Number(formValue.unit_price);
        const cgst_percentage = Number(formValue.cgst_percentage);
        const sgst_percentage = Number(formValue.sgst_percentage);
        const igst_percentage = Number(formValue.igst_percentage);
        const taxableAmount = quantity * unit_price;
        const cgstAmount = (taxableAmount * cgst_percentage) / 100;
        const sgstAmount = (taxableAmount * sgst_percentage) / 100;
        const igstAmount = (taxableAmount * igst_percentage) / 100;
        const totalAmount = taxableAmount + cgstAmount + sgstAmount + igstAmount;

        const invoiceItem = {
            item_id: itemId,
            item_name: item.item_name,
            item_description: item.item_description || '',
            hsn_sac_code: item.hsn_sac_code || item.hsn_code || item.sac_code || '',
            quantity: quantity,
            unit_price: unit_price,
            unit_of_measurement: item.unit_of_measurement || '',
            taxable_amount: taxableAmount,
            cgst_percentage: cgst_percentage,
            cgst_amount: cgstAmount,
            sgst_percentage: sgst_percentage,
            sgst_amount: sgstAmount,
            igst_percentage: igst_percentage,
            igst_amount: igstAmount,
            total_amount: totalAmount
        };

        this.invoiceItems.push(invoiceItem);
        this.closeItemModal();
        this.successMessage = 'Item added to invoice!';
        setTimeout(() => this.successMessage = '', 3000);
    }

    removeItemFromInvoice(index: number): void {
        this.invoiceItems.splice(index, 1);
    }

    getTotalTaxable(): number {
        return this.invoiceItems.reduce((sum, item) => sum + item.taxable_amount, 0);
    }

    getTotalCGST(): number {
        return this.invoiceItems.reduce((sum, item) => sum + item.cgst_amount, 0);
    }

    getTotalSGST(): number {
        return this.invoiceItems.reduce((sum, item) => sum + item.sgst_amount, 0);
    }

    getTotalIGST(): number {
        return this.invoiceItems.reduce((sum, item) => sum + item.igst_amount, 0);
    }

    getTotalAmount(): number {
        return this.invoiceItems.reduce((sum, item) => sum + item.total_amount, 0);
    }

    onSubmit(): void {

        if (this.form.invalid) {
            this.error = 'Please fill all required fields';
            return;
        }

        if (this.invoiceItems.length === 0) {
            this.error = 'Please add at least one item to the invoice';
            return;
        }

        this.loading = true;
        this.error = '';

        const invoiceData = {
            ...this.form.value,
            notes: this.invoiceNotes,
            items: this.invoiceItems
        };

        this.apiService.createInvoice(invoiceData).subscribe({
            next: (response) => {
                if (response.success) {
                    this.successMessage = 'Invoice created successfully!';
                    const invoiceId = response.data?.id || response.data?.[0]?.id;
                    if (invoiceId) {
                        setTimeout(() => {
                            this.router.navigate(['/invoices', invoiceId]);
                        }, 1000);
                    } else {
                        setTimeout(() => {
                            this.router.navigate(['/invoices']);
                        }, 1000);
                    }
                } else {
                    this.error = response.message || 'Failed to create invoice';
                }
                this.loading = false;
            },
            error: (error) => {
                this.error = error.error?.message || 'Failed to create invoice';
                this.loading = false;
            }
        });
    }

    cancel(): void {
        this.router.navigate(['/invoices']);
    }

}
