import { Component, OnInit, Input } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { ApiService } from '../../services/api.service';

@Component({
    selector: 'app-quotation-view',
    templateUrl: './quotation-view.component.html',
    styleUrls: ['./quotation-view.component.css']
})
export class QuotationViewComponent implements OnInit {
    @Input() printMode: boolean = false;
    @Input('quotationId') quotationIdInput?: string;

    quotation: any;
    loading = true;
    error = '';
    companyDetails: any = null;

    getTotalQuantity(): number {
        if (!this.quotation || !this.quotation.items) return 0;
        return this.quotation.items.reduce((sum: number, it: any) => sum + (+it.quantity || 0), 0);
    }

    getGstRate(item: any): string {
        if (!item) return '';
        if (item.cgst_percentage && item.cgst_percentage !== '0.00') return item.cgst_percentage;
        if (item.sgst_percentage && item.sgst_percentage !== '0.00') return item.sgst_percentage;
        if (item.igst_percentage && item.igst_percentage !== '0.00') return item.igst_percentage;
        return '0.00';
    }

    constructor(private route: ActivatedRoute, private apiService: ApiService, private router: Router) { }

    ngOnInit(): void {
        const id = this.route.snapshot.paramMap.get('id');
        if (id) {
            // Load company details first, then quotation
            this.apiService.getBusinessSetup().subscribe({
                next: (companyRes) => {
                    if (companyRes.success && companyRes.data) {
                        this.companyDetails = companyRes.data;
                    }
                    this.loadQuotation(+id);
                },
                error: () => {
                    this.companyDetails = null;
                    this.loadQuotation(+id);
                }
            });
        }

        // If printed via dedicated print page, parent may pass an id via Input
        if (this.quotationIdInput && !id) {
            const qid = +this.quotationIdInput;
            this.apiService.getBusinessSetup().subscribe({
                next: (companyRes) => {
                    if (companyRes.success && companyRes.data) this.companyDetails = companyRes.data;
                    this.loadQuotation(qid);
                },
                error: () => {
                    this.companyDetails = null;
                    this.loadQuotation(qid);
                }
            });
        }
    }

    loadQuotation(id: number): void {
        console.debug('QuotationView: loadQuotation starting', { quotationId: id, token: localStorage.getItem('token') });
        this.apiService.getQuotation(id).subscribe({
            next: (res) => {
                console.debug('QuotationView: getQuotation response', res);
                // Merge company details into quotation for print view
                this.quotation = {
                    ...res.data,
                    ...this.companyDetails
                };
                this.loading = false;
            },
            error: (err) => {
                console.error('QuotationView: getQuotation error', err);
                this.error = 'Failed to load quotation.';
                this.loading = false;
            }
        });
    }

    print(id?: number | string): void {
        const resolvedId = id || this.quotation?.id || this.quotationIdInput;
        // If we're already on a dedicated print page, trigger browser print directly
        if (this.printMode) {
            window.print();
            return;
        }
        if (!resolvedId) {
            window.print();
            return;
        }
        // Navigate to dedicated print page in the same tab so user can inspect content before printing
        this.router.navigateByUrl(`/print/quotation/${resolvedId}`);
    }
}
