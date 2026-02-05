import { Component, OnInit } from '@angular/core';
import { Router } from '@angular/router';
import { ApiService } from '../../services/api.service';

@Component({
    selector: 'app-item-list',
    templateUrl: './item-list.component.html',
    styleUrls: ['./item-list.component.css']
})
export class ItemListComponent implements OnInit {
    items: any[] = [];
    loading = true;
    error = '';

    constructor(
        private apiService: ApiService,
        private router: Router
    ) { }

    ngOnInit(): void {
        this.loadItems();
    }

    loadItems(): void {
        this.apiService.getItems().subscribe({
            next: (response) => {
                if (response.success) {
                    this.items = response.data?.items || response.data || [];
                }
                this.loading = false;
            },
            error: (error) => {
                this.error = error.error?.message || 'Failed to load items';
                this.loading = false;
            }
        });
    }

    getMarginPercentage(item: any): number {
        const purchasePrice = item.purchase_price || 0;
        const salesPrice = item.unit_price || 0;
        return ((salesPrice - purchasePrice) / (purchasePrice || 1)) * 100;
    }

    getMarginClass(item: any): string {
        const margin = this.getMarginPercentage(item);
        if (margin > 30) return 'text-success font-weight-bold';
        if (margin > 15) return 'text-info font-weight-bold';
        if (margin > 0) return 'text-warning font-weight-bold';
        return 'text-danger font-weight-bold';
    }

    calculateFinalPrice(item: any): number {
        const basePrice = item.unit_price || 0;
        const cgst = (item.cgst_percentage || 0) / 100;
        const sgst = (item.sgst_percentage || 0) / 100;
        const igst = (item.igst_percentage || 0) / 100;

        // IGST is either instead of CGST+SGST (for inter-state) or combined
        const totalGstRate = igst > 0 ? igst : cgst + sgst;
        return basePrice * (1 + totalGstRate);
    }

    createItem(): void {
        this.router.navigate(['/items/create']);
    }

    editItem(id: string): void {
        this.router.navigate(['/items', id]);
    }

    viewItem(id: string): void {
        this.router.navigate(['/items', id]);
    }

    deleteItem(id: string): void {
        if (confirm('Are you sure you want to delete this item?')) {
            this.apiService.deleteItem(Number(id)).subscribe({
                next: () => {
                    this.loadItems();
                },
                error: (error) => {
                    this.error = error.error?.message || 'Failed to delete item';
                }
            });
        }
    }

    goBack(): void {
        this.router.navigate(['/dashboard']);
    }
}
