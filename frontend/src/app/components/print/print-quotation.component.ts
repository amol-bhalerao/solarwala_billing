import { AfterViewInit, ChangeDetectorRef, Component, ViewChild } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { QuotationViewComponent } from '../quotation/quotation-view.component';

@Component({
    selector: 'app-print-quotation',
    templateUrl: './print-quotation.component.html',
    styleUrls: ['./print-quotation.component.css']
})
export class PrintQuotationComponent implements AfterViewInit {
    quotationId: string = '';

    @ViewChild(QuotationViewComponent)
    quotationView?: QuotationViewComponent;

    constructor(private route: ActivatedRoute) {
        this.quotationId = this.route.snapshot.paramMap.get('id') || '';
    }

    ngAfterViewInit(): void {
        let retries = 0;
        const maxRetries = 80;
        const tryPrint = () => {
            const child = this.quotationView;
            if (!child) { retries++; if (retries > maxRetries) { console.error('PrintQuotation: child missing'); return; } setTimeout(tryPrint, 200); return; }
            if (child.loading) { retries++; if (retries > maxRetries) { console.error('PrintQuotation: load timeout'); return; } setTimeout(tryPrint, 200); return; }
            const q = child.quotation;
            if (!q || (!q.id && !q.quotation_number)) { console.warn('PrintQuotation: missing data', q); return; }
            const imgs = Array.from(document.images);
            const promises = imgs.map(img => new Promise<void>(res => { if (img.complete) return res(); img.addEventListener('load', () => res()); img.addEventListener('error', () => res()); }));
            Promise.all(promises).then(() => { console.debug('PrintQuotation: assets ready, printing...'); setTimeout(() => window.print(), 800); }).catch(err => { console.warn('PrintQuotation: assets issue', err); setTimeout(() => window.print(), 800); });
        };
        tryPrint();
    }
}
