import { Component, OnInit } from '@angular/core';
import { Router } from '@angular/router';
import { ApiService } from '../../services/api.service';

@Component({
    selector: 'app-eway-bill-list',
    templateUrl: './eway-bill-list.component.html',
    styleUrls: ['./eway-bill-list.component.css']
})
export class EwayBillListComponent implements OnInit {
    ewayBills: any[] = [];
    loading = true;
    error = '';

    constructor(
        private apiService: ApiService,
        private router: Router
    ) { }

    ngOnInit(): void {
        this.loadEWayBills();
    }

    loadEWayBills(): void {
        this.apiService.getEWayBills().subscribe({
            next: (response) => {
                if (response.success) {
                    // Support different shapes returned by the API (array or paginated object)
                    if (Array.isArray(response.data)) {
                        this.ewayBills = response.data;
                    } else if (response.data && Array.isArray(response.data.eway_bills)) {
                        this.ewayBills = response.data.eway_bills;
                    } else if (response.data && Array.isArray(response.data.ewayBills)) {
                        this.ewayBills = response.data.ewayBills;
                    } else {
                        this.ewayBills = [];
                    }
                }
                this.loading = false;
            },
            error: (error) => {
                this.error = error.error?.message || 'Failed to load E-Way bills';
                this.loading = false;
            }
        });
    }

    createEWayBill(): void {
        this.router.navigate(['/eway-bills/create']);
    }

    viewEWayBill(id: string): void {
        this.router.navigate(['/eway-bills', id]);
    }


    printEWayBill(id: string): void {
        this.router.navigateByUrl(`/print/ewaybill/${id}`);
    }

    editEWayBill(id: string): void {
        this.router.navigate(['/eway-bills', id, 'edit']);
    }

    deleteEWayBill(id: string): void {
        if (confirm('Are you sure you want to delete this E-Way bill?')) {
            this.apiService.deleteEWayBill(id).subscribe({
                next: (res) => {
                    if (res.success) {
                        this.ewayBills = this.ewayBills.filter(b => b.id !== id);
                    } else {
                        this.error = res.message || 'Failed to delete E-Way bill';
                    }
                },
                error: (err) => {
                    this.error = err.error?.message || 'Failed to delete E-Way bill';
                }
            });
        }
    }

    goBack(): void {
        this.router.navigate(['/dashboard']);
    }
}
