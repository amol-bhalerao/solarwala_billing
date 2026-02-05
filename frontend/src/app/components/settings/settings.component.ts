import { Component, OnInit } from '@angular/core';
import { FormBuilder, FormGroup, Validators } from '@angular/forms';
import { ApiService } from '../../services/api.service';

@Component({
    selector: 'app-settings',
    templateUrl: './settings.component.html',
    styleUrls: ['./settings.component.css']
})
export class SettingsComponent implements OnInit {
    settingsForm: FormGroup;
    loading = false;
    successMessage = '';
    error = '';
    activeTab = 'print';

    constructor(
        private formBuilder: FormBuilder,
        private apiService: ApiService
    ) {
        this.settingsForm = this.formBuilder.group({
            company_name: ['', [Validators.required, Validators.minLength(3)]],
            company_address: ['', Validators.required],
            company_city: ['', Validators.required],
            company_state: ['', Validators.required],
            company_pincode: ['', Validators.required],
            company_phone: ['', Validators.required],
            company_email: ['', [Validators.required, Validators.email]],
            company_gst: ['', Validators.required],
            company_logo_url: [''],
            invoice_header_text: ['', Validators.required],
            invoice_footer_text: ['', Validators.required],
            invoice_terms_conditions: [''],
            eway_bill_header_text: ['', Validators.required],
            eway_bill_footer_text: ['', Validators.required],
            quotation_header_text: [''],
            quotation_footer_text: [''],
            default_payment_terms: [''],
            default_currency: ['INR', Validators.required],
            show_company_logo: [true],
            show_terms_in_print: [true]
        });
    }

    ngOnInit(): void {
        this.loadSettings();
    }

    loadSettings(): void {
        this.loading = true;
        this.apiService.getBusinessSetup().subscribe({
            next: (response) => {
                if (response.success && response.data) {
                    const data = response.data;
                    this.settingsForm.patchValue({
                        company_name: data.business_name || '',
                        company_address: (data.address_line1 || '') + (data.address_line2 ? ', ' + data.address_line2 : ''),
                        company_city: data.city || '',
                        company_state: data.state || '',
                        company_pincode: data.postal_code || '',
                        company_phone: data.contact_number || '',
                        company_email: data.email || '',
                        company_gst: data.gstin || '',
                        company_logo_url: data.company_logo_url || '',
                        invoice_header_text: data.invoice_header_text || 'TAX INVOICE',
                        invoice_footer_text: data.invoice_footer_text || 'Thank you for your business!',
                        invoice_terms_conditions: data.invoice_terms_conditions || '',
                        eway_bill_header_text: data.eway_bill_header_text || 'E-WAY BILL',
                        eway_bill_footer_text: data.eway_bill_footer_text || 'Keep this bill for your records',
                        quotation_header_text: data.quotation_header_text || 'QUOTATION',
                        quotation_footer_text: data.quotation_footer_text || 'Valid for 30 days',
                        default_payment_terms: data.default_payment_terms || 'Net 30',
                        default_currency: data.default_currency || 'INR',
                        show_company_logo: data.show_company_logo !== 0 && data.show_company_logo !== false,
                        show_terms_in_print: data.show_terms_in_print !== 0 && data.show_terms_in_print !== false
                    });
                }
                this.loading = false;
            },
            error: (error) => {
                console.error('Failed to load settings', error);
                this.loading = false;
            }
        });
    }

    onSubmit(): void {
        // Only validate fields for the active tab
        let controlsToValidate: string[] = [];
        if (this.activeTab === 'print') {
            controlsToValidate = [
                'show_company_logo',
                'show_terms_in_print',
                'company_logo_url',
                'default_currency'
            ];
        } else if (this.activeTab === 'company') {
            controlsToValidate = [
                'company_name',
                'company_address',
                'company_city',
                'company_state',
                'company_pincode',
                'company_phone',
                'company_email',
                'company_gst'
            ];
        } else if (this.activeTab === 'templates') {
            controlsToValidate = [
                'invoice_header_text',
                'invoice_footer_text',
                'invoice_terms_conditions',
                'eway_bill_header_text',
                'eway_bill_footer_text',
                'quotation_header_text',
                'quotation_footer_text',
                'default_payment_terms'
            ];
        }

        let invalid = false;
        controlsToValidate.forEach(ctrl => {
            const control = this.settingsForm.get(ctrl);
            if (control) {
                control.markAsTouched();
                if (control.invalid) {
                    invalid = true;
                }
            }
        });
        if (invalid) {
            this.error = 'Please fill all required fields correctly';
            return;
        }

        this.loading = true;
        this.error = '';
        this.successMessage = '';

        // Only send the fields for the active tab
        const payload: any = {};
        controlsToValidate.forEach(ctrl => {
            payload[ctrl] = this.settingsForm.get(ctrl)?.value;
        });

        // Map frontend fields to backend fields
        const mappedPayload: any = {};
        if (payload.company_name) mappedPayload.business_name = payload.company_name;
        if (payload.company_address) mappedPayload.address_line1 = payload.company_address;
        if (payload.company_city) mappedPayload.city = payload.company_city;
        if (payload.company_state) mappedPayload.state = payload.company_state;
        if (payload.company_pincode) mappedPayload.postal_code = payload.company_pincode;
        if (payload.company_phone) mappedPayload.contact_number = payload.company_phone;
        if (payload.company_email) mappedPayload.email = payload.company_email;
        if (payload.company_gst) mappedPayload.gstin = payload.company_gst;
        // Print/other fields
        if (payload.show_company_logo !== undefined) mappedPayload.show_company_logo = payload.show_company_logo;
        if (payload.show_terms_in_print !== undefined) mappedPayload.show_terms_in_print = payload.show_terms_in_print;
        if (payload.company_logo_url) mappedPayload.company_logo_url = payload.company_logo_url;
        if (payload.default_currency) mappedPayload.default_currency = payload.default_currency;
        // Add any other direct fields as needed

        this.apiService.updateBusinessSetup(mappedPayload).subscribe({
            next: (response) => {
                if (response.success) {
                    this.successMessage = 'Settings saved successfully!';
                    setTimeout(() => {
                        this.successMessage = '';
                    }, 3000);
                }
                this.loading = false;
            },
            error: (error) => {
                console.error('Failed to save settings', error);
                this.error = 'Failed to save settings. Please try again.';
                this.loading = false;
            }
        });
    }

    resetForm(): void {
        this.loadSettings();
        this.error = '';
        this.successMessage = '';
    }

    exportSettings(): void {
        const settingsData = this.settingsForm.value;
        const dataStr = JSON.stringify(settingsData, null, 2);
        const dataBlob = new Blob([dataStr], { type: 'application/json' });
        const url = URL.createObjectURL(dataBlob);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'pavtibook-settings.json';
        link.click();
    }

    importSettings(event: any): void {
        const file = event.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = (e: any) => {
                try {
                    const importedData = JSON.parse(e.target.result);
                    this.settingsForm.patchValue(importedData);
                    this.successMessage = 'Settings imported successfully!';
                    setTimeout(() => {
                        this.successMessage = '';
                    }, 3000);
                } catch (error) {
                    this.error = 'Invalid settings file format';
                }
            };
            reader.readAsText(file);
        }
    }

    setTab(tab: string): void {
        this.activeTab = tab;
    }
}
