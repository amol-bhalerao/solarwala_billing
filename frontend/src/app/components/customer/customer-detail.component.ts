import { Component, OnInit } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { ApiService } from '../../services/api.service';

@Component({
    selector: 'app-customer-detail',
    templateUrl: './customer-detail.component.html',
    styleUrls: ['./customer-detail.component.css']
})
export class CustomerDetailComponent implements OnInit {
    customer: any = null;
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
                this.loadCustomer(params['id']);
            }
        });
    }

    loadCustomer(id: string): void {
        this.loading = true;
        this.apiService.getCustomer(Number(id)).subscribe({
            next: (response) => {
                if (response.success) {
                    this.customer = response.data;
                    this.formData = { ...this.customer };
                }
                this.loading = false;
            },
            error: (error) => {
                this.error = error.error?.message || 'Failed to load customer';
                this.loading = false;
            }
        });
    }

    toggleEditMode(): void {
        if (this.mode === 'view') {
            this.mode = 'edit';
            this.formData = { ...this.customer };
        } else {
            this.mode = 'view';
        }
    }

    cancelEdit(): void {
        this.mode = 'view';
        this.formData = { ...this.customer };
        this.error = '';
    }

    saveCustomer(): void {
        if (!this.customer?.id) return;

        this.isSubmitting = true;
        this.apiService.updateCustomer(Number(this.customer.id), this.formData).subscribe({
            next: (response) => {
                if (response.success) {
                    this.customer = response.data || this.formData;
                    this.formData = { ...this.customer };
                    this.mode = 'view';
                    this.error = '';
                }
                this.isSubmitting = false;
            },
            error: (error) => {
                this.error = error.error?.message || 'Failed to update customer';
                this.isSubmitting = false;
            }
        });
    }

    deleteCustomer(): void {
        if (!this.customer?.id) return;

        if (confirm('Are you sure you want to delete this customer?')) {
            this.apiService.deleteCustomer(Number(this.customer.id)).subscribe({
                next: () => {
                    this.router.navigate(['/customers']);
                },
                error: (error) => {
                    this.error = error.error?.message || 'Failed to delete customer';
                }
            });
        }
    }

    goBack(): void {
        this.router.navigate(['/customers']);
    }
}
