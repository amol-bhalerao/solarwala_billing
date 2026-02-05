import { Component, OnInit, Input } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { ApiService } from '../../services/api.service';

@Component({
    selector: 'app-invoice-view',
    templateUrl: './invoice-view.component.html',
    styleUrls: ['./invoice-view.component.css']
})
export class InvoiceViewComponent implements OnInit {
    // Calculate GST % for an item (CGST % + SGST %)
    getItemGSTPercent(item: any): number {
        const cgst = +(item?.cgst_percentage ?? 0);
        const sgst = +(item?.sgst_percentage ?? 0);
        return cgst + sgst;
    }
    // Calculate GST amount for an item (CGST + SGST)
    getItemGSTAmount(item: any): number {
        const cgst = +(item?.cgst_amount ?? 0);
        const sgst = +(item?.sgst_amount ?? 0);
        return cgst + sgst;
    }

    // Calculate total amount for an item (taxable + CGST + SGST)
    getItemTotalAmount(item: any): number {
        const taxable = +(item?.taxable_amount ?? 0);
        const cgst = +(item?.cgst_amount ?? 0);
        const sgst = +(item?.sgst_amount ?? 0);
        return taxable + cgst + sgst;
    }
    @Input() printMode: boolean = false;
    @Input('invoiceId') invoiceIdInput?: string;

    invoice: any;
    invoiceItems: any[] = [];
    loading = true;
    error = '';
    invoiceId: string = '';
    Math = Math;
    companyDetails: any = null;

    isNumber(value: any): boolean {
        return !isNaN(parseFloat(value)) && isFinite(value);
    }

    constructor(
        private route: ActivatedRoute,
        private router: Router,
        private apiService: ApiService
    ) { }

    ngOnInit(): void {
        this.route.params.subscribe(params => {
            this.invoiceId = params['id'];
            if (this.invoiceId) {
                // Load company details first, then invoice
                this.apiService.getBusinessSetup().subscribe({
                    next: (companyRes) => {
                        if (companyRes.success && companyRes.data) {
                            this.companyDetails = companyRes.data;
                        }
                        this.loadInvoice();
                    },
                    error: () => {
                        this.companyDetails = null;
                        this.loadInvoice();
                    }
                });
            }
        });

        // If this component is embedded for printing, allow parent to pass invoiceId via Input
        if (this.invoiceIdInput && !this.invoiceId) {
            this.invoiceId = this.invoiceIdInput;
            this.apiService.getBusinessSetup().subscribe({
                next: (companyRes) => {
                    if (companyRes.success && companyRes.data) this.companyDetails = companyRes.data;
                    this.loadInvoice();
                },
                error: () => {
                    this.companyDetails = null;
                    this.loadInvoice();
                }
            });
        }
    }

    loadInvoice(): void {
        console.debug('InvoiceView: loadInvoice starting', { invoiceId: this.invoiceId, token: localStorage.getItem('token') });
        this.loading = true;
        this.apiService.getInvoice(Number(this.invoiceId)).subscribe({
            next: (response) => {
                console.debug('InvoiceView: getInvoice response', response);
                if (response.success) {
                    // Merge company details into invoice for print view
                    this.invoice = {
                        ...response.data,
                        ...this.companyDetails
                    };
                    this.invoiceItems = response.data.items || [];
                }
                this.loading = false;
            },
            error: (error) => {
                console.error('InvoiceView: getInvoice error', error);
                this.error = error.error?.message || 'Failed to load invoice';
                this.loading = false;
            }
        });
    }

    printInvoice(id?: number | string): void {
        const resolvedId = id || this.invoiceId || this.invoice?.id;
        if (this.printMode) {
            window.print();
            return;
        }
        if (!resolvedId) {
            window.print();
            return;
        }
        // Navigate in same tab to dedicated print page
        this.router.navigateByUrl(`/print/invoice/${resolvedId}`);
    }

    editInvoice(): void {
        this.router.navigate(['/invoices/edit', this.invoiceId]);
    }

    goBack(): void {
        this.router.navigate(['/invoices']);
    }

    // Collect payment modal controls
    showCollectPayment: boolean = false;

    toggleCollectPayment(): void {
        this.showCollectPayment = !this.showCollectPayment;
    }


    getTotalTaxable(): number {
        return this.invoiceItems.reduce((sum, item) => sum + (+item.taxable_amount || 0), 0);
    }

    getTotalCGST(): number {
        return this.invoiceItems.reduce((sum, item) => sum + (+item.cgst_amount || 0), 0);
    }

    getTotalSGST(): number {
        return this.invoiceItems.reduce((sum, item) => sum + (+item.sgst_amount || 0), 0);
    }

    getTotalIGST(): number {
        return this.invoiceItems.reduce((sum, item) => sum + (+item.igst_amount || 0), 0);
    }

    getTotalAmount(): number {
        // Sum taxable + CGST + SGST for each item (matches print table logic)
        return this.invoiceItems.reduce((sum, item) => {
            const taxable = +item.taxable_amount || 0;
            const cgst = +item.cgst_amount || 0;
            const sgst = +item.sgst_amount || 0;
            return sum + taxable + cgst + sgst;
        }, 0);
    }

    getTotalQuantity(): number {
        return this.invoiceItems.reduce((sum, item) => sum + (+item.quantity || 0), 0);
    }

    getOutputCGSTRate(): number {
        // Assume all items have same CGST rate, else show max
        return Math.max(...this.invoiceItems.map(item => item.cgst_percentage || 0));
    }

    getOutputSGSTRate(): number {
        return Math.max(...this.invoiceItems.map(item => item.sgst_percentage || 0));
    }

    // Group items by HSN/SAC and GST rate
    getHSNGroups(): any[] {
        const groups: { [key: string]: any } = {};
        for (const item of this.invoiceItems) {
            const key = `${item.hsn_sac_code}|${item.cgst_percentage}|${item.sgst_percentage}`;
            if (!groups[key]) {
                groups[key] = {
                    hsn: item.hsn_sac_code,
                    cgst_rate: item.cgst_percentage,
                    sgst_rate: item.sgst_percentage,
                    taxable: 0,
                    cgst: 0,
                    sgst: 0
                };
            }
            groups[key].taxable += item.taxable_amount || 0;
            groups[key].cgst += item.cgst_amount || 0;
            groups[key].sgst += item.sgst_amount || 0;
        }
        return Object.values(groups);
    }

    convertNumberToWords(num: number): string {
        const ones = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine'];
        const teens = ['ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
        const tens = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];

        let words = '';
        const crores = Math.floor(num / 10000000);
        const lakhs = Math.floor((num % 10000000) / 100000);
        const thousands = Math.floor((num % 100000) / 1000);
        const hundreds = Math.floor((num % 1000) / 100);
        const rest = num % 100;

        if (crores > 0) words += this.convertToWords(crores) + ' crore ';
        if (lakhs > 0) words += this.convertToWords(lakhs) + ' lakh ';
        if (thousands > 0) words += this.convertToWords(thousands) + ' thousand ';
        if (hundreds > 0) words += ones[hundreds] + ' hundred ';
        if (rest > 0) {
            if (rest < 10) words += ones[rest];
            else if (rest < 20) words += teens[rest - 10];
            else words += tens[Math.floor(rest / 10)] + (rest % 10 > 0 ? ' ' + ones[rest % 10] : '');
        }

        return words.trim();
    }

    private convertToWords(num: number): string {
        const ones = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine'];
        const tens = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];
        const teens = ['ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];

        if (num === 0) return '';
        else if (num < 10) return ones[num];
        else if (num < 20) return teens[num - 10];
        else return tens[Math.floor(num / 10)] + (num % 10 > 0 ? ' ' + ones[num % 10] : '');
    }
}
