import { NgModule } from '@angular/core';
import { BrowserModule } from '@angular/platform-browser';
import { BrowserAnimationsModule } from '@angular/platform-browser/animations';
import { CommonModule } from '@angular/common';
import { HttpClientModule, HTTP_INTERCEPTORS } from '@angular/common/http';
import { ReactiveFormsModule, FormsModule } from '@angular/forms';
import { QuillModule } from 'ngx-quill';

import { AppRoutingModule } from './app-routing.module';
import { AppComponent } from './app.component';
import { LoginComponent } from './components/auth/login.component';
import { DashboardComponent } from './components/dashboard/dashboard.component';
import { HttpConfigInterceptor } from './interceptors/http-config.interceptor';
import { InvoiceCreateComponent } from './components/invoice/invoice-create.component';
import { InvoiceListComponent } from './components/invoice/invoice-list.component';
import { InvoiceViewComponent } from './components/invoice/invoice-view.component';
import { CustomerListComponent } from './components/customer/customer-list.component';
import { CustomerCreateComponent } from './components/customer/customer-create.component';
import { CustomerDetailComponent } from './components/customer/customer-detail.component';
import { ItemListComponent } from './components/item/item-list.component';
import { ItemCreateComponent } from './components/item/item-create.component';
import { ItemDetailComponent } from './components/item/item-detail.component';
import { QuotationListComponent } from './components/quotation/quotation-list.component';
import { QuotationCreateComponent } from './components/quotation/quotation-create.component';
import { QuotationViewComponent } from './components/quotation/quotation-view.component';
import { AmountInWordsPipe } from './pipes/amount-in-words.pipe';
import { PrintInvoiceComponent } from './components/print/print-invoice.component';
import { PrintQuotationComponent } from './components/print/print-quotation.component';
import { CollectPaymentComponent } from './components/payments/collect-payment.component';
import { FormatAmountPipe } from './pipes/format-amount.pipe';
import { PrintEwayBillComponent } from './components/print/print-eway-bill.component';
import { SidebarComponent } from './components/sidebar/sidebar.component';
import { EwayBillListComponent } from './components/eway-bill/eway-bill-list.component';
import { EwayBillViewComponent } from './components/eway-bill/eway-bill-view.component';
import { EwayBillCreateComponent } from './components/eway-bill/eway-bill-create.component';
import { SettingsComponent } from './components/settings/settings.component';
import { TransporterCreateComponent } from './components/transporter/transporter-create.component';
import { TransporterListComponent } from './components/transporter/transporter-list.component';
import { NavbarComponent } from './components/navbar/navbar.component';

@NgModule({
  declarations: [
    AppComponent,
    LoginComponent,
    DashboardComponent,
    InvoiceCreateComponent,
    InvoiceListComponent,
    InvoiceViewComponent,
    CustomerListComponent,
    CustomerCreateComponent,
    CustomerDetailComponent,
    ItemListComponent,
    ItemCreateComponent,
    ItemDetailComponent,
    QuotationListComponent,
    QuotationCreateComponent,
    QuotationViewComponent,
    PrintInvoiceComponent,
    PrintQuotationComponent,
    CollectPaymentComponent,
    FormatAmountPipe,
    PrintEwayBillComponent,
    EwayBillListComponent,
    EwayBillViewComponent,
    EwayBillCreateComponent,
    SidebarComponent,
    SettingsComponent,
    AmountInWordsPipe,
    TransporterCreateComponent,
    TransporterListComponent,
    NavbarComponent
  ],
  imports: [
    BrowserModule,
    BrowserAnimationsModule,
    CommonModule,
    HttpClientModule,
    ReactiveFormsModule,
    FormsModule,
    QuillModule.forRoot(),
    AppRoutingModule
  ],
  providers: [
    { provide: HTTP_INTERCEPTORS, useClass: HttpConfigInterceptor, multi: true }
  ],
  bootstrap: [AppComponent]
})
export class AppModule { }
