import { Component, OnInit } from '@angular/core';
import { Router } from '@angular/router';
import { ApiService } from '../../services/api.service';

@Component({
    selector: 'app-invoice-list',
    templateUrl: './invoice-list.component.html',
    styleUrls: ['./invoice-list.component.css']
})
export class InvoiceListComponent implements OnInit {
    invoices: any[] = [];
    loading = true;
    error = '';
    page = 1;
    perPage = 10;
    total = 0;

    constructor(
        private apiService: ApiService,
        private router: Router
    ) { }

    ngOnInit(): void {
        this.loadInvoices();
    }

    loadInvoices(page: number = this.page): void {
        this.loading = true;
        this.apiService.getInvoicesPaginated(page, this.perPage).subscribe({
            next: (response) => {
                if (response.success) {
                    this.invoices = response.data || [];
                    this.total = response.total || 0;
                    this.page = response.page || page;
                    this.perPage = response.per_page || this.perPage;
                }
                this.loading = false;
            },
            error: (error) => {
                this.error = error.error?.message || 'Failed to load invoices';
                this.loading = false;
            }
        });
    }

    onPageChange(newPage: number): void {
        if (newPage < 1 || newPage > this.totalPages) return;
        this.page = newPage;
        this.loadInvoices(newPage);
    }

    get totalPages(): number {
        return Math.ceil(this.total / this.perPage);
    }

    createInvoice(): void {
        this.router.navigate(['/invoices/create']);
    }

    viewInvoice(id: string): void {
        this.router.navigate(['/invoices', id]);
    }

    deleteInvoice(id: string): void {
        if (confirm('Are you sure you want to delete this invoice?')) {
            // TODO: Implement delete
        }
    }

    goBack(): void {
        this.router.navigate(['/dashboard']);
    }
}
