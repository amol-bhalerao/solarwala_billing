import { Component, Input, Output, EventEmitter } from '@angular/core';
import { ApiService } from '../../services/api.service';

@Component({
    selector: 'app-collect-payment',
    templateUrl: './collect-payment.component.html',
    styleUrls: ['./collect-payment.component.css']
})
export class CollectPaymentComponent {
    @Input() invoiceId?: number;
    @Input() pendingAmount: number = 0;
    @Output() close: EventEmitter<void> = new EventEmitter();
    @Output() paymentRecorded: EventEmitter<void> = new EventEmitter();

    paymentForm: any = {
        amount: null,
        method: 'cash',
        reference_number: '',
        notes: '',
        cheque_number: '',
        cheque_date: '',
        bank_name: ''
    };

    submitting: boolean = false;
    error: string = '';

    constructor(private api: ApiService) { }

    isChequeMethod(): boolean {
        return this.paymentForm.method === 'cheque';
    }

    isAmountValid(): boolean {
        const amt = +this.paymentForm.amount;
        if (!amt || amt <= 0) return false;
        if (this.pendingAmount !== null && this.pendingAmount !== undefined) {
            return amt <= +this.pendingAmount;
        }
        return true;
    }

    async submit(): Promise<void> {
        this.error = '';
        if (!this.isAmountValid()) {
            this.error = 'Enter a valid payment amount (must be > 0 and no more than pending amount).';
            return;
        }
        if (!this.invoiceId) {
            this.error = 'Invoice not specified.';
            return;
        }
        this.submitting = true;
        try {
            const payload: any = {
                amount: +this.paymentForm.amount,
                method: this.paymentForm.method,
                reference_number: this.paymentForm.reference_number,
                notes: this.paymentForm.notes
            };
            if (this.isChequeMethod()) {
                payload.cheque_number = this.paymentForm.cheque_number;
                payload.cheque_date = this.paymentForm.cheque_date;
                payload.bank_name = this.paymentForm.bank_name;
            }

            this.api.postInvoicePayment(this.invoiceId, payload).subscribe({
                next: (res) => {
                    if (res && res.success) {
                        this.paymentRecorded.emit();
                        this.close.emit();
                    } else {
                        this.error = res?.message || 'Failed to record payment';
                    }
                    this.submitting = false;
                },
                error: (err) => {
                    this.error = err?.error?.message || 'Failed to record payment';
                    this.submitting = false;
                }
            });
        } catch (e: any) {
            this.error = e?.message || 'Unexpected error';
            this.submitting = false;
        }
    }

    dismiss(): void {
        this.close.emit();
    }
}