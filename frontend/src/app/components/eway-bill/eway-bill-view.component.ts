import { Component, OnInit, Input } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { ApiService } from '../../services/api.service';
import { toDataURL } from 'qrcode';

@Component({
    selector: 'app-eway-bill-view',
    templateUrl: './eway-bill-view.component.html',
    styleUrls: ['./eway-bill-view.component.css']
})
export class EwayBillViewComponent implements OnInit {
    @Input() printMode: boolean = false;
    @Input('ewayBillId') ewayBillIdInput?: string;

    ewayBill: any;
    invoice: any;
    qrImageSrc: string | null = null;
    loading = true;
    error = '';
    ewayBillId: string = '';
    invoiceId: string = '';

    constructor(
        private route: ActivatedRoute,
        private router: Router,
        private apiService: ApiService
    ) { }

    debugLong = false;

    ngOnInit(): void {
        // Read debug flag (use ?debug_long=1 to enable a long test page)
        this.route.queryParams.subscribe(queryParams => {
            if (queryParams['invoiceId'] && !this.invoiceId) {
                this.invoiceId = queryParams['invoiceId'];
            }
            this.debugLong = queryParams['debug_long'] === '1' || queryParams['debug_long'] === 'true';

            if (this.invoiceId && !this.ewayBillId) {
                this.loadFromInvoice();
            }

            // If we already have ewayBillId param, load e-way bill as well
            if (this.ewayBillId) {
                this.loadEWayBill();
            }
        });

        // Also subscribe to route params for id-based navigation
        this.route.params.subscribe(params => {
            this.ewayBillId = params['id'];
            this.invoiceId = params['invoiceId'];

            if (this.ewayBillId) {
                this.loadEWayBill();
            } else if (this.invoiceId) {
                this.loadFromInvoice();
            } else {
                this.error = 'No e-way bill or invoice ID provided';
                this.loading = false;
            }
        });

        // If embedded for printing, parent may pass the id via Input
        if (this.ewayBillIdInput && !this.ewayBillId) {
            this.ewayBillId = this.ewayBillIdInput;
            this.loadEWayBill();
        }
    }

    loadEWayBill(): void {
        this.apiService.getEWayBillById(this.ewayBillId).subscribe({
            next: (response) => {
                if (response.success && response.data) {
                    const data = response.data;
                    this.ewayBill = {
                        eway_bill_number: data.eway_bill_number,
                        invoice_id: data.invoice_id,
                        invoice_date: data.invoice_date,
                        issue_date: data.eway_bill_date,
                        valid_till: data.eway_bill_validity_to,
                        invoice_value: data.invoice_value || 0,
                        items: (data.items || []).map((item: any) => ({
                            item_name: item.item_name,
                            item_description: item.item_description,
                            hsn_code: item.hsn_sac_code,
                            quantity: item.quantity,
                            unit_of_measurement: item.unit_of_measurement,
                            unit_price: item.unit_price,
                            taxable_amount: item.taxable_amount,
                            cgst_percentage: item.cgst_percentage,
                            cgst_amount: item.cgst_amount,
                            sgst_percentage: item.sgst_percentage,
                            sgst_amount: item.sgst_amount,
                            igst_percentage: item.igst_percentage,
                            igst_amount: item.igst_amount,
                            gst_percentage: ((item.cgst_percentage || 0) + (item.sgst_percentage || 0) + (item.igst_percentage || 0)),
                            gst_amount: ((item.cgst_amount || 0) + (item.sgst_amount || 0) + (item.igst_amount || 0)),
                            total_amount: item.total_amount,
                        })),
                        // Shipper details
                        from_trader_name: data.from_trader_name || '',
                        from_gst_in: data.from_gst_in || '',
                        from_address: data.from_address || '',
                        from_city: data.from_city || '',
                        from_state: data.from_state || '',
                        from_pincode: data.from_pincode || '',
                        from_email: data.from_email || '',
                        from_phone: data.from_phone || '',
                        // Receiver details
                        to_trader_name: data.to_trader_name || '',
                        to_gst_in: data.to_gst_in || '',
                        to_address: data.to_address || '',
                        to_city: data.to_city || '',
                        to_state: data.to_state || '',
                        to_pincode: data.to_pincode || '',
                        to_email: data.to_email || '',
                        to_phone: data.to_phone || '',
                        // Transporter details
                        transporter_name: data.transporter_name || '',
                        transporter_gst: data.gst_in_transporter || '',
                        vehicle_number: data.vehicle_number || '',
                        mode_of_transport: data.vehicle_type || '',
                        transport_doc_no: data.transport_doc_no || '',
                        transport_doc_date: data.transport_doc_date || '',
                        // Summary
                        total_taxable_value: this.calculateTotalTaxable(data.items || []),
                        total_gst_amount: this.calculateTotalGST(data.items || []),
                        // Additional details
                        distance: data.distance_km || '',
                        supply_type: data.supply_type || '',
                        sub_type: data.sub_transaction_type || ''
                    };
                    // Merge company details (logo, etc.) for print watermark
                    this.apiService.getBusinessSetup().subscribe({
                        next: (companyRes) => {
                            if (companyRes.success && companyRes.data) {
                                this.ewayBill = { ...this.ewayBill, ...companyRes.data };
                            }
                            if (this.debugLong) {
                                this.makeLongList(120);
                            }
                            this.generateQRCode();
                        },
                        error: () => {
                            if (this.debugLong) {
                                this.makeLongList(120);
                            }
                            this.generateQRCode();
                        }
                    });
                }
                this.loading = false;
            },
            error: (error) => {
                this.error = 'Failed to load e-way bill details';
                this.loading = false;
            }
        });
    }

    loadFromInvoice(): void {
        // Load e-way bill data from invoice
        this.apiService.getInvoiceById(this.invoiceId).subscribe({
            next: (response) => {
                if (response.success && response.data) {
                    this.invoice = response.data;
                    // Map invoice data to e-way bill structure
                    this.ewayBill = {
                        eway_bill_number: response.data.eway_bill_number || 'AWB-' + Date.now(),
                        invoice_id: response.data.id,
                        invoice_date: response.data.invoice_date,
                        issue_date: new Date().toISOString().split('T')[0],
                        valid_till: new Date(Date.now() + 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
                        invoice_value: response.data.total_amount || 0,
                        items: response.data.items || [],

                        // Shipper details (your company)
                        from_trader_name: response.data.from_trader_name || 'Your Company Name',
                        from_gst_in: response.data.from_gst_in || 'XXXXXXXXX1Z5',
                        from_address: response.data.from_address || 'Company Address',
                        from_city: response.data.from_city || 'City',
                        from_state: response.data.from_state || 'State',
                        from_pincode: response.data.from_pincode || '000000',
                        from_email: response.data.from_email || 'company@example.com',
                        from_phone: response.data.from_phone || '0000000000',

                        // Receiver details (customer)
                        to_trader_name: response.data.customer_name,
                        to_gst_in: response.data.gst_in,
                        to_address: response.data.address_line1,
                        to_city: response.data.city,
                        to_state: response.data.state,
                        to_pincode: response.data.pincode,
                        to_email: response.data.email,
                        to_phone: response.data.phone_number,

                        // Transporter details
                        transporter_name: response.data.transporter_name || 'N/A',
                        transporter_gst: response.data.transporter_gst || 'N/A',
                        vehicle_number: response.data.vehicle_number || 'N/A',
                        mode_of_transport: response.data.mode_of_transport || 'Road',
                        transport_doc_no: response.data.transport_doc_no || 'N/A',
                        transport_doc_date: response.data.transport_doc_date || new Date().toISOString().split('T')[0],

                        // Summary
                        total_taxable_value: this.calculateTotalTaxable(response.data.items),
                        total_gst_amount: this.calculateTotalGST(response.data.items),

                        // Additional details
                        distance: response.data.distance || '0',
                        supply_type: response.data.supply_type || 'Outward',
                        sub_type: response.data.sub_type || 'Supply'
                    };
                    // Merge company details for watermark and other print data
                    this.apiService.getBusinessSetup().subscribe({
                        next: (companyRes) => {
                            if (companyRes.success && companyRes.data) {
                                this.ewayBill = { ...this.ewayBill, ...companyRes.data };
                            }
                            if (this.debugLong) {
                                this.makeLongList(120);
                            }
                            this.generateQRCode();
                            this.loading = false;
                        },
                        error: () => {
                            if (this.debugLong) {
                                this.makeLongList(120);
                            }
                            this.generateQRCode();
                            this.loading = false;
                        }
                    });
                }
            },
            error: (error) => {
                console.error('Failed to load invoice', error);
                this.error = 'Failed to load invoice details';
                this.loading = false;
            }
        });
    }

    calculateTotalTaxable(items: any[]): number {
        return items.reduce((sum, item) => sum + (item.taxable_amount || 0), 0);
    }

    calculateTotalGST(items: any[]): number {
        return items.reduce((sum, item) => {
            const cgst = (item.taxable_amount || 0) * (item.cgst_percentage || 0) / 100;
            const sgst = (item.taxable_amount || 0) * (item.sgst_percentage || 0) / 100;
            const igst = (item.taxable_amount || 0) * (item.igst_percentage || 0) / 100;
            return sum + cgst + sgst + igst;
        }, 0);
    }

    printEWayBill(id?: number | string): void {
        const resolvedId = id || this.ewayBillId || this.ewayBill?.id || this.ewayBill?.eway_bill_number;
        // If we're already on the dedicated print page, trigger the browser print directly
        if (this.printMode) {
            window.print();
            return;
        }
        if (!resolvedId) {
            window.print();
            return;
        }
        this.router.navigateByUrl(`/print/ewaybill/${resolvedId}`);
    }

    generateQRCode(): void {
        const value = this.ewayBill?.qr_code_data || this.ewayBill?.eway_bill_number;
        if (!value) {
            this.qrImageSrc = null;
            return;
        }
        toDataURL(String(value), { errorCorrectionLevel: 'M', width: 120 })
            .then((url: string) => this.qrImageSrc = url)
            .catch((err: any) => {
                console.error('QR generation failed', err);
                this.qrImageSrc = null;
            });
    }

    goBack(): void {
        this.router.navigate(['/eway-bills']);
    }

    getStateCode(gstIN: string): string {
        return gstIN ? gstIN.substring(0, 2) : '';
    }

    // Development helper to create a long list of items for print testing
    makeLongList(count: number = 50): void {
        if (!this.ewayBill) return;
        const baseItem = {
            item_name: 'Test Long Item',
            item_description: null,
            hsn_code: '9999',
            quantity: 1,
            unit_of_measurement: 'Nos',
            unit_price: 100,
            taxable_amount: 100,
            cgst_percentage: 9,
            cgst_amount: 9,
            sgst_percentage: 9,
            sgst_amount: 9,
            igst_percentage: 0,
            igst_amount: 0,
            gst_percentage: 18,
            gst_amount: 18,
            total_amount: 118
        };
        const items = [];
        for (let i = 1; i <= count; i++) {
            items.push({ ...baseItem, item_name: `${baseItem.item_name} ${i}`, item_line_number: i });
        }
        this.ewayBill.items = items;
        this.ewayBill.total_taxable_value = this.calculateTotalTaxable(items);
        this.ewayBill.total_gst_amount = this.calculateTotalGST(items);
        this.ewayBill.invoice_value = items.reduce((s: number, it: any) => s + (it.total_amount || 0), 0);
    }
}
