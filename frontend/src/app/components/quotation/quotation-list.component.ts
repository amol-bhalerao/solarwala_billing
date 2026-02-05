import { Component, OnInit } from '@angular/core';
import { Router } from '@angular/router';
import { ApiService } from '../../services/api.service';

@Component({
    selector: 'app-quotation-list',
    templateUrl: './quotation-list.component.html',
    styleUrls: ['./quotation-list.component.css']
})
export class QuotationListComponent implements OnInit {
    quotations: any[] = [];
    loading = true;
    error = '';

    constructor(
        private apiService: ApiService,
        private router: Router
    ) { }

    ngOnInit(): void {
        this.loadQuotations();
    }

    loadQuotations(): void {
        this.apiService.getQuotations().subscribe({
            next: (response) => {
                // Support both array and paginated object
                if (response.success) {
                    if (Array.isArray(response.data)) {
                        this.quotations = response.data;
                    } else if (response.data && Array.isArray(response.data.quotations)) {
                        this.quotations = response.data.quotations;
                    } else {
                        this.quotations = [];
                    }
                }
                this.loading = false;
            },
            error: (error) => {
                this.error = error.error?.message || 'Failed to load quotations';
                this.loading = false;
            }
        });
    }

    createQuotation(): void {
        this.router.navigate(['/quotations/create']);
    }


    viewQuotation(id: string): void {
        this.router.navigate(['/quotations', id]);
    }

    printQuotation(id: string): void {
        this.router.navigateByUrl(`/print/quotation/${id}`);
    }

    editQuotation(id: string): void {
        this.router.navigate(['/quotations/edit', id]);
    }

    deleteQuotation(id: string): void {
        if (confirm('Are you sure you want to delete this quotation?')) {
            // TODO: Implement delete
        }
    }

    goBack(): void {
        this.router.navigate(['/dashboard']);
    }
}
