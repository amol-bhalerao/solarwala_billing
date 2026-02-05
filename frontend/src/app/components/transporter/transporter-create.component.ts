import { Component, OnInit } from '@angular/core';
import { FormBuilder, FormGroup, Validators } from '@angular/forms';
import { ApiService } from '../../services/api.service';
import { Router } from '@angular/router';

@Component({
    selector: 'app-transporter-create',
    templateUrl: './transporter-create.component.html',
    styleUrls: ['./transporter-create.component.css']
})
export class TransporterCreateComponent implements OnInit {
    createForm: FormGroup;
    loading = false;
    error = '';
    successMessage = '';

    constructor(
        private fb: FormBuilder,
        private apiService: ApiService,
        private router: Router
    ) {
        this.createForm = this.fb.group({
            transport_name: ['', Validators.required],
            vehicle_number: [''],
            vehicle_type: ['LCV'],
            transporter_name: ['', Validators.required],
            transporter_contact: [''],
            gst_in_transporter: ['']
        });
    }

    ngOnInit(): void { }

    onSubmit(): void {
        if (this.createForm.invalid) {
            this.createForm.markAllAsTouched();
            return;
        }
        this.loading = true;
        this.apiService.createTransporter(this.createForm.value).subscribe({
            next: (res: any) => {
                if (res.success) {
                    this.successMessage = 'Transporter created successfully!';
                    setTimeout(() => this.router.navigate(['/transporters']), 1000);
                } else {
                    this.error = res.message || 'Failed to create transporter';
                }
                this.loading = false;
            },
            error: (err) => {
                this.error = err.error?.message || 'Failed to create transporter';
                this.loading = false;
            }
        });
    }

    goBack(): void {
        this.router.navigate(['/transporters']);
    }
}
