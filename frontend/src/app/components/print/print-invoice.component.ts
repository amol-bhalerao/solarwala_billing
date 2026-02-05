import { AfterViewInit, ChangeDetectorRef, Component, ViewChild } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { InvoiceViewComponent } from '../invoice/invoice-view.component';

@Component({
    selector: 'app-print-invoice',
    templateUrl: './print-invoice.component.html',
    styleUrls: ['./print-invoice.component.css']
})
export class PrintInvoiceComponent implements AfterViewInit {
    invoiceId: string = '';

    @ViewChild(InvoiceViewComponent)
    invoiceView?: InvoiceViewComponent;

    constructor(private route: ActivatedRoute) {
        this.invoiceId = this.route.snapshot.paramMap.get('id') || '';
    }

    ngAfterViewInit(): void {
        console.debug('PrintInvoice: opening print page', { url: window.location.href, token: localStorage.getItem('token') });
        let retries = 0;
        const maxRetries = 80; // ~16s with 200ms interval

        const tryPrint = () => {
            const child = this.invoiceView;
            if (!child) { retries++; if (retries > maxRetries) { console.error('PrintInvoice: child component not available'); return; } setTimeout(tryPrint, 200); return; }

            if (child.loading) { retries++; if (retries > maxRetries) { console.error('PrintInvoice: invoice data load timed out'); return; } setTimeout(tryPrint, 200); return; }

            const invoice = child.invoice;
            if (!invoice || (!invoice.id && !invoice.invoice_number)) { console.warn('PrintInvoice: invoice data missing', invoice); return; }

            // Wait for images/resources
            const imgs = Array.from(document.images);
            const promises = imgs.map(img => new Promise<void>(res => { if (img.complete) return res(); img.addEventListener('load', () => res()); img.addEventListener('error', () => res()); }));

            Promise.all(promises).then(() => {
                console.debug('PrintInvoice: assets ready, printing...');
                setTimeout(() => {
                    window.print();
                }, 800);
            }).catch(err => {
                console.warn('PrintInvoice: asset loading issue', err);
                setTimeout(() => window.print(), 800);
            });
        };

        tryPrint();
    }
}
