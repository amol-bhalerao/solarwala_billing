import { Component, OnInit } from '@angular/core';
import { Router } from '@angular/router';
import { ApiService } from '../../services/api.service';

@Component({
    selector: 'app-customer-list',
    templateUrl: './customer-list.component.html',
    styleUrls: ['./customer-list.component.css']
})
export class CustomerListComponent implements OnInit {
    customers: any[] = [];
    loading = true;
    error = '';

    constructor(
        private apiService: ApiService,
        private router: Router
    ) { }

    ngOnInit(): void {
        this.loadCustomers();
    }

    loadCustomers(): void {
        this.apiService.getCustomers().subscribe({
            next: (response) => {
                if (response.success) {
                    this.customers = response.data?.customers || response.data || [];
                }
                this.loading = false;
            },
            error: (error) => {
                this.error = error.error?.message || 'Failed to load customers';
                this.loading = false;
            }
        });
    }

    createCustomer(): void {
        this.router.navigate(['/customers/create']);
    }

    editCustomer(id: string): void {
        this.router.navigate(['/customers', id]);
    }

    viewCustomer(id: string): void {
        this.router.navigate(['/customers', id]);
    }

    deleteCustomer(id: string): void {
        if (confirm('Are you sure you want to delete this customer?')) {
            this.apiService.deleteCustomer(Number(id)).subscribe({
                next: () => {
                    this.loadCustomers();
                },
                error: (error) => {
                    this.error = error.error?.message || 'Failed to delete customer';
                }
            });
        }
    }

    goBack(): void {
        this.router.navigate(['/dashboard']);
    }
}
