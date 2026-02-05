import { AfterViewInit, ChangeDetectorRef, Component, ViewChild } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { EwayBillViewComponent } from '../eway-bill/eway-bill-view.component';

@Component({
    selector: 'app-print-eway-bill',
    templateUrl: './print-eway-bill.component.html',
    styleUrls: ['./print-eway-bill.component.css']
})
export class PrintEwayBillComponent implements AfterViewInit {
    ewayBillId: string = '';

    @ViewChild(EwayBillViewComponent)
    ewayBillView?: EwayBillViewComponent;

    constructor(private route: ActivatedRoute) {
        this.ewayBillId = this.route.snapshot.paramMap.get('id') || '';
    }

    ngAfterViewInit(): void {
        let retries = 0;
        const maxRetries = 80;
        const tryPrint = () => {
            const child = this.ewayBillView;
            if (!child) { retries++; if (retries > maxRetries) { console.error('PrintEway: child missing'); return; } setTimeout(tryPrint, 200); return; }
            if (child.loading) { retries++; if (retries > maxRetries) { console.error('PrintEway: load timeout'); return; } setTimeout(tryPrint, 200); return; }
            const e = child.ewayBill;
            if (!e || (!e.eway_bill_number && !e.invoice_id)) { console.warn('PrintEway: missing data', e); return; }
            // Wait for images/resources
            const imgs = Array.from(document.images);
            const promises = imgs.map(img => new Promise<void>(res => { if (img.complete) return res(); img.addEventListener('load', () => res()); img.addEventListener('error', () => res()); }));
            Promise.all(promises).then(() => { console.debug('PrintEway: assets ready, printing...'); setTimeout(() => window.print(), 800); }).catch(err => { console.warn('PrintEway: asset issue', err); setTimeout(() => window.print(), 800); });
        };
        tryPrint();
    }
}
