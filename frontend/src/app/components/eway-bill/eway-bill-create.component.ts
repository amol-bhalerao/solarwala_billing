import { Component, OnInit } from '@angular/core';
import { Router } from '@angular/router';
import { FormBuilder, FormGroup, Validators } from '@angular/forms';
import { ApiService } from '../../services/api.service';

@Component({
    selector: 'app-eway-bill-create',
    templateUrl: './eway-bill-create.component.html',
    styleUrls: ['./eway-bill-create.component.css']
})
export class EwayBillCreateComponent implements OnInit {
    createForm: FormGroup;
    invoices: any[] = [];
    transporters: any[] = [];
    loading = false;
    error = '';
    successMessage = '';

    constructor(
        private fb: FormBuilder,
        private apiService: ApiService,
        private router: Router
    ) {
        this.createForm = this.fb.group({
            invoice_id: ['', Validators.required],
            distance_km: [12, [Validators.required, Validators.min(1)]],
            vehicle_number: ['', Validators.required],
            vehicle_type: ['Road', Validators.required],
            transporter_id: [''],
            transporter_name: [''],
            gst_in_transporter: [''],
            supply_type: ['Outward-Supply', Validators.required],
            transaction_type: ['Regular', Validators.required],
            sub_transaction_type: ['Supply', Validators.required]
        });
    }

    ngOnInit(): void {
        this.apiService.getInvoicesPaginated(1, 100).subscribe({
            next: (res: any) => {
                if (res && res.data) {
                    this.invoices = res.data;
                }
            },
            error: () => {
                this.error = 'Failed to load invoices';
            }
        });
        this.apiService.getTransporters().subscribe({
            next: (res: any) => {
                this.transporters = res.data || res;
            },
            error: () => {
                this.error = 'Failed to load transporters';
            }
        });

        // Fill transporter_name automatically from dropdown
        this.createForm.get('transporter_id')?.valueChanges.subscribe((id) => {
            const selected = this.transporters.find((t: any) => t.id == id);
            if (selected) {
                this.createForm.patchValue({ transporter_name: selected.transporter_name });
            } else {
                this.createForm.patchValue({ transporter_name: '' });
            }
        });
    }

    onSubmit(): void {
        if (this.createForm.invalid) {
            this.createForm.markAllAsTouched();
            return;
        }
        this.loading = true;
        this.apiService.createEWayBill(this.createForm.value).subscribe({
            next: (res) => {
                if (res.success && res.data && res.data.id) {
                    this.successMessage = 'E-Way Bill created successfully!';
                    setTimeout(() => {
                        this.router.navigate(['/eway-bills', res.data.id]);
                    }, 1000);
                } else {
                    this.error = res.message || 'Failed to create E-Way Bill';
                }
                this.loading = false;
            },
            error: (err) => {
                this.error = err.error?.message || 'Failed to create E-Way Bill';
                this.loading = false;
            }
        });
    }

    goBack(): void {
        this.router.navigate(['/eway-bills']);
    }
}
