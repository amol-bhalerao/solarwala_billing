import { Component, OnInit } from '@angular/core';
import { FormBuilder, FormGroup, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { ApiService } from '../../services/api.service';

@Component({
    selector: 'app-item-create',
    templateUrl: './item-create.component.html',
    styleUrls: ['./item-create.component.css']
})
export class ItemCreateComponent implements OnInit {
    form: FormGroup;
    loading = false;
    error = '';
    successMessage = '';
    finalPrice = 0;

    // Quill editor modules for rich text formatting
    editorModules = {
        toolbar: [
            ['bold', 'italic', 'underline', 'strike'],
            ['blockquote', 'code-block'],
            [{ 'header': 1 }, { 'header': 2 }],
            [{ 'list': 'ordered' }, { 'list': 'bullet' }],
            [{ 'script': 'sub' }, { 'script': 'super' }],
            [{ 'indent': '-1' }, { 'indent': '+1' }],
            [{ 'size': ['small', false, 'large', 'huge'] }],
            [{ 'header': [false, 1, 2, 3, 4, 5, 6] }],
            [{ 'color': [] }, { 'background': [] }],
            [{ 'align': [] }],
            ['clean'],
            ['link', 'image']
        ]
    };

    constructor(
        private formBuilder: FormBuilder,
        private apiService: ApiService,
        private router: Router
    ) {
        this.form = this.formBuilder.group({
            item_name: ['', [Validators.required, Validators.minLength(3)]],
            item_type: ['Product', Validators.required], // Product or Service
            item_description: [''],
            hsn_code: [''], // Now optional
            sac_code: [''], // Now optional
            unit_of_measurement: ['Nos', Validators.required],
            purchase_price: [0, [Validators.required, Validators.min(0)]],
            unit_price: [0, [Validators.required, Validators.min(0)]],
            cgst_percentage: [9, [Validators.required, Validators.min(0), Validators.max(100)]],
            sgst_percentage: [9, [Validators.required, Validators.min(0), Validators.max(100)]],
            igst_percentage: [0, [Validators.required, Validators.min(0), Validators.max(100)]], // Default 0
            opening_stock: [0, [Validators.required, Validators.min(0)]],
            reorder_level: [10, [Validators.required, Validators.min(0)]],
            item_category: ['']
        });
    }

    ngOnInit(): void {
        // Listen to form value changes to calculate final price
        this.form.valueChanges.subscribe(() => {
            this.calculateFinalPrice();
        });
        // Initial calculation
        this.calculateFinalPrice();
    }

    calculateFinalPrice(): void {
        const unitPrice = this.form.get('unit_price')?.value || 0;
        const cgst = this.form.get('cgst_percentage')?.value || 0;
        const sgst = this.form.get('sgst_percentage')?.value || 0;
        const igst = this.form.get('igst_percentage')?.value || 0;

        // Calculate total GST percentage
        const totalGstPercentage = cgst + sgst + igst;
        const gstAmount = (unitPrice * totalGstPercentage) / 100;
        this.finalPrice = unitPrice + gstAmount;
    }

    calculateMargin(): number {
        const purchasePrice = this.form.get('purchase_price')?.value || 0;
        const salesPrice = this.form.get('unit_price')?.value || 0;
        const margin = ((salesPrice - purchasePrice) / (purchasePrice || 1)) * 100;
        return margin;
    }

    getItemType(): string {
        return this.form.get('item_type')?.value || 'Product';
    }

    showHSNCode(): boolean {
        return this.getItemType() === 'Product';
    }

    showSACCode(): boolean {
        return this.getItemType() === 'Service';
    }

    onSubmit(): void {
        if (this.form.invalid) {
            this.error = 'Please fill all required fields correctly';
            return;
        }

        this.loading = true;
        this.error = '';
        this.successMessage = '';

        this.apiService.createItem(this.form.value).subscribe({
            next: (response) => {
                if (response.success) {
                    this.successMessage = 'Item created successfully!';
                    setTimeout(() => {
                        this.router.navigate(['/items']);
                    }, 1500);
                } else {
                    this.error = response.message || 'Failed to create item';
                }
                this.loading = false;
            },
            error: (error) => {
                this.error = error.error?.message || 'Failed to create item';
                this.loading = false;
            }
        });
    }

    cancel(): void {
        this.router.navigate(['/items']);
    }

    reset(): void {
        this.form.reset({
            item_type: 'Product',
            unit_of_measurement: 'Nos',
            cgst_percentage: 9,
            sgst_percentage: 9,
            igst_percentage: 0, // Default to 0
            opening_stock: 0,
            reorder_level: 10
        });
        this.calculateFinalPrice();
    }
}
