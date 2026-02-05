import { Component, OnInit } from '@angular/core';
import { FormBuilder, FormGroup, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { ApiService } from '../../services/api.service';

@Component({
    selector: 'app-customer-create',
    templateUrl: './customer-create.component.html',
    styleUrls: ['./customer-create.component.css']
})
export class CustomerCreateComponent implements OnInit {
    form: FormGroup;
    loading = false;
    locationLoading = false;
    error = '';
    successMessage = '';
    states: string[] = [
        'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh',
        'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jharkhand', 'Karnataka',
        'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram',
        'Nagaland', 'Odisha', 'Punjab', 'Rajasthan', 'Sikkim', 'Tamil Nadu',
        'Telangana', 'Tripura', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal',
        'Puducherry', 'Chandigarh', 'Lakshadweep', 'Daman and Diu', 'Dadra and Nagar Haveli'
    ];

    // India pincode to location mapping (sample - can be expanded)
    pincodeDatabase: { [key: string]: any } = {
        '400001': { district: 'Mumbai', taluka: 'Mumbai', state: 'Maharashtra', village: 'Fort' },
        '110001': { district: 'Delhi', taluka: 'Delhi', state: 'Delhi', village: 'Kasturba Nagar' },
        '560001': { district: 'Bangalore', taluka: 'Bangalore', state: 'Karnataka', village: 'Gandhinagar' },
        '700001': { district: 'Kolkata', taluka: 'Kolkata', state: 'West Bengal', village: 'Koley Market' },
        '600001': { district: 'Chennai', taluka: 'Chennai', state: 'Tamil Nadu', village: 'George Town' },
        '500001': { district: 'Hyderabad', taluka: 'Hyderabad', state: 'Telangana', village: 'Necklace Road' },
        '380001': { district: 'Ahmedabad', taluka: 'Ahmedabad', state: 'Gujarat', village: 'Khanpur' },
        '411001': { district: 'Pune', taluka: 'Pune', state: 'Maharashtra', village: 'Camp' },
    };

    constructor(
        private formBuilder: FormBuilder,
        private apiService: ApiService,
        private router: Router
    ) {
        this.form = this.formBuilder.group({
            customer_name: ['', [Validators.required, Validators.minLength(3)]],
            email: ['', [Validators.email]], // Optional
            phone_number: ['', [Validators.required, Validators.pattern(/^\d{10}$/)]],
            gst_in: [''], // Optional
            address_line1: ['', Validators.required],
            address_line2: [''],
            city: ['', Validators.required],
            district: [''],
            taluka: [''],
            village: [''],
            state: ['', Validators.required],
            pincode: ['', [Validators.required, Validators.pattern(/^\d{6}$/)]],
            country: ['India', Validators.required],
            customer_type: ['B2B', Validators.required],
            payment_terms: ['30 Days'],
            credit_limit: [0]
        });
    }

    ngOnInit(): void {
        // Listen to pincode changes
        this.form.get('pincode')?.valueChanges.subscribe(pincode => {
            if (pincode && pincode.length === 6) {
                this.fetchLocationDetails(pincode);
            }
        });
    }

    fetchLocationDetails(pincode: string): void {
        // Check if we have this pincode in our database
        if (this.pincodeDatabase[pincode]) {
            const location = this.pincodeDatabase[pincode];
            this.form.patchValue({
                district: location.district,
                taluka: location.taluka,
                village: location.village,
                state: location.state,
                city: location.district
            });
        } else {
            // In a real application, you would call an API
            // For now, we'll show a message
            console.log('Pincode not found in database');
            // You can call an external API here like:
            // this.apiService.getPincodeDetails(pincode).subscribe(...);
        }
    }

    onSubmit(): void {
        if (this.form.invalid) {
            this.error = 'Please fill all required fields correctly';
            return;
        }

        this.loading = true;
        this.error = '';
        this.successMessage = '';

        this.apiService.createCustomer(this.form.value).subscribe({
            next: (response) => {
                if (response.success) {
                    this.successMessage = 'Customer created successfully!';
                    setTimeout(() => {
                        this.router.navigate(['/customers']);
                    }, 1500);
                } else {
                    this.error = response.message || 'Failed to create customer';
                }
                this.loading = false;
            },
            error: (error) => {
                this.error = error.error?.message || 'Failed to create customer';
                this.loading = false;
            }
        });
    }

    reset(): void {
        this.form.reset({
            customer_type: 'B2B',
            country: 'India',
            payment_terms: '30 Days',
            credit_limit: 0
        });
        this.error = '';
        this.successMessage = '';
    }

    cancel(): void {
        this.router.navigate(['/customers']);
    }
}
