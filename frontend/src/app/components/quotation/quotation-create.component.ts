import { Component, OnInit } from '@angular/core';
import { FormBuilder, FormGroup, FormArray, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { ApiService } from '../../services/api.service';
import * as moment from 'moment';

@Component({
  selector: 'app-quotation-create',
  templateUrl: './quotation-create.component.html',
  styleUrls: ['./quotation-create.component.css']
})
export class QuotationCreateComponent implements OnInit {

  form: FormGroup;
  get items(): FormArray {
    return this.form.get('items') as FormArray;
  }
  customers: any[] = [];
  availableItems: any[] = [];
  loading = false;
  error = '';
  successMessage = '';
  withGST = true;
  // minValidDate will be derived from the quotation date in ngOnInit so it's always a future date
  minValidDate!: string;

  constructor(
    private fb: FormBuilder,
    private apiService: ApiService,
    private router: Router
  ) {
    const today = moment();
    const defaultQuotationDate = today.format('YYYY-MM-DD');
    const defaultValidDate = today.clone().add(15, 'days').format('YYYY-MM-DD');

    this.form = this.fb.group({
      customer_id: ['', Validators.required],
      quotation_date: [defaultQuotationDate, Validators.required],
      // default valid date is 15 days after quotation date
      valid_date: [defaultValidDate, [Validators.required]],
      items: this.fb.array([this.createItemGroup()]),
      // Provide sensible default Terms & Conditions and Notes which user can edit
      terms: ["Goods supplied are subject to final inspection and acceptance. Prices are valid for 15 days. Delivery timelines are estimates and subject to change. Payment terms: 30 days from invoice date. Buyer is responsible for applicable taxes and duties."],
      notes: ["This quotation is valid for 15 days. Please contact sales for confirmation. Shipment and delivery charges may apply."]
    });

    // initialize minValidDate based on default quotation date
    this.minValidDate = today.clone().add(1, 'days').format('YYYY-MM-DD');
  }

  createItemGroup(): FormGroup {
    return this.fb.group({
      item_id: ['', Validators.required],
      description: [''],
      quantity: [1, [Validators.required, Validators.min(1)]],
      price: [0, [Validators.required, Validators.min(0)]]
    });
  }

  addItem(): void {
    this.items.push(this.createItemGroup());
  }

  removeItem(index: number): void {
    if (this.items.length > 1) {
      this.items.removeAt(index);
    }
  }

  ngOnInit(): void {
    // Ensure min & default valid date follow quotation_date changes
    const qDateControl = this.form.get('quotation_date');
    if (qDateControl) {
      qDateControl.valueChanges.subscribe((val) => {
        const qd = moment(val, 'YYYY-MM-DD');
        if (qd.isValid()) {
          // min is next day
          this.minValidDate = qd.clone().add(1, 'days').format('YYYY-MM-DD');
          // if current valid_date is not set or earlier than new min, set to qd + 15 days
          const currentValid = moment(this.form.get('valid_date')?.value, 'YYYY-MM-DD');
          const suggested = qd.clone().add(15, 'days');
          if (!currentValid.isValid() || currentValid.isBefore(this.minValidDate)) {
            this.form.get('valid_date')?.setValue(suggested.format('YYYY-MM-DD'));
          }
        }
      });
    }

    this.apiService.getCustomers().subscribe({
      next: (res) => {
        this.customers = res.data || [];
      },
      error: () => {
        this.customers = [];
      }
    });
    this.apiService.getItems().subscribe({
      next: (res) => {
        this.availableItems = res.data || [];
      },
      error: () => {
        this.availableItems = [];
      }
    });
  }

  onItemSelect(index: number): void {
    const itemGroup = this.items.at(index);
    const itemId = itemGroup.get('item_id')?.value;
    const found = this.availableItems.find((it) => it.id == itemId);
    if (found) {
      itemGroup.patchValue({
        description: found.item_description || '',
        price: found.unit_price || 0
      });
    } else {
      itemGroup.patchValue({
        description: '',
        price: 0
      });
    }
  }

  toggleGST(): void {
    this.withGST = !this.withGST;
  }

  getGrandTotal(): number {
    return this.items.controls.reduce((sum, group) => {
      const qty = +group.get('quantity')?.value || 0;
      const price = +group.get('price')?.value || 0;
      return sum + qty * price;
    }, 0);
  }

  onSubmit(): void {
    if (this.form.invalid) {
      this.error = 'Please fill all required fields';
      return;
    }
    this.loading = true;
    const payload = {
      ...this.form.value,
      grand_total: this.getGrandTotal(),
      with_gst: this.withGST
    };
    this.apiService.createQuotation(payload).subscribe({
      next: (response) => {
        if (response.success) {
          this.successMessage = 'Quotation created successfully!';
          setTimeout(() => this.router.navigate(['/quotations']), 1000);
        } else {
          this.error = response.message || 'Failed to create quotation';
        }
        this.loading = false;
      },
      error: (error) => {
        this.error = error.error?.message || 'Failed to create quotation';
        this.loading = false;
      }
    });
  }

  cancel(): void {
    this.router.navigate(['/quotations']);
  }
}
