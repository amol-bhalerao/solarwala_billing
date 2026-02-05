import { Component, OnInit } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { ApiService } from '../../services/api.service';

@Component({
    selector: 'app-item-detail',
    templateUrl: './item-detail.component.html',
    styleUrls: ['./item-detail.component.css']
})
export class ItemDetailComponent implements OnInit {
    item: any = null;
    loading = true;
    error = '';
    mode: 'view' | 'edit' = 'view';
    formData: any = {};
    isSubmitting = false;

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

    constructor(
        private apiService: ApiService,
        private route: ActivatedRoute,
        private router: Router
    ) { }

    ngOnInit(): void {
        this.route.params.subscribe(params => {
            if (params['id']) {
                this.loadItem(params['id']);
            }
        });
    }

    loadItem(id: string): void {
        this.loading = true;
        this.apiService.getItem(Number(id)).subscribe({
            next: (response) => {
                if (response.success) {
                    this.item = response.data;
                    this.formData = { ...this.item };
                }
                this.loading = false;
            },
            error: (error) => {
                this.error = error.error?.message || 'Failed to load item';
                this.loading = false;
            }
        });
    }

    toggleEditMode(): void {
        if (this.mode === 'view') {
            this.mode = 'edit';
            this.formData = { ...this.item };
        } else {
            this.mode = 'view';
        }
    }

    cancelEdit(): void {
        this.mode = 'view';
        this.formData = { ...this.item };
        this.error = '';
    }

    saveItem(): void {
        if (!this.item?.id) return;

        this.isSubmitting = true;
        this.apiService.updateItem(Number(this.item.id), this.formData).subscribe({
            next: (response) => {
                if (response.success) {
                    this.item = response.data || this.formData;
                    this.formData = { ...this.item };
                    this.mode = 'view';
                    this.error = '';
                }
                this.isSubmitting = false;
            },
            error: (error) => {
                this.error = error.error?.message || 'Failed to update item';
                this.isSubmitting = false;
            }
        });
    }

    deleteItem(): void {
        if (!this.item?.id) return;

        if (confirm('Are you sure you want to delete this item?')) {
            this.apiService.deleteItem(Number(this.item.id)).subscribe({
                next: () => {
                    this.router.navigate(['/items']);
                },
                error: (error) => {
                    this.error = error.error?.message || 'Failed to delete item';
                }
            });
        }
    }

    goBack(): void {
        this.router.navigate(['/items']);
    }

    calculateFinalPrice(): number {
        const basePrice = this.formData.unit_price || 0;
        const cgst = (this.formData.cgst_percentage || 0) / 100;
        const sgst = (this.formData.sgst_percentage || 0) / 100;
        const igst = (this.formData.igst_percentage || 0) / 100;

        const totalGstRate = igst > 0 ? igst : cgst + sgst;
        return basePrice * (1 + totalGstRate);
    }

    getMarginPercentage(): number {
        const purchasePrice = this.formData.purchase_price || 0;
        const salesPrice = this.formData.unit_price || 0;
        return ((salesPrice - purchasePrice) / (purchasePrice || 1)) * 100;
    }
}
