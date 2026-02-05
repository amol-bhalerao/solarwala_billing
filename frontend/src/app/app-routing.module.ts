import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';
import { LoginComponent } from './components/auth/login.component';
import { DashboardComponent } from './components/dashboard/dashboard.component';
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
import { EwayBillListComponent } from './components/eway-bill/eway-bill-list.component';
import { EwayBillViewComponent } from './components/eway-bill/eway-bill-view.component';
import { EwayBillCreateComponent } from './components/eway-bill/eway-bill-create.component';
import { SettingsComponent } from './components/settings/settings.component';
import { AuthGuard } from './guards/auth.guard';
import { QuotationViewComponent } from './components/quotation/quotation-view.component';
import { TransporterCreateComponent } from './components/transporter/transporter-create.component';
import { PrintInvoiceComponent } from './components/print/print-invoice.component';
import { PrintQuotationComponent } from './components/print/print-quotation.component';
import { PrintEwayBillComponent } from './components/print/print-eway-bill.component';
import { TransporterListComponent } from './components/transporter/transporter-list.component';

const routes: Routes = [
  { path: '', redirectTo: '/dashboard', pathMatch: 'full' },
  { path: 'login', component: LoginComponent },
  { path: 'dashboard', component: DashboardComponent, canActivate: [AuthGuard] },
  { path: 'invoices', component: InvoiceListComponent, canActivate: [AuthGuard] },
  { path: 'invoices/create', component: InvoiceCreateComponent, canActivate: [AuthGuard] },
  { path: 'invoices/:id', component: InvoiceViewComponent, canActivate: [AuthGuard] },
  { path: 'customers', component: CustomerListComponent, canActivate: [AuthGuard] },
  { path: 'customers/create', component: CustomerCreateComponent, canActivate: [AuthGuard] },
  { path: 'customers/:id', component: CustomerDetailComponent, canActivate: [AuthGuard] },
  { path: 'items', component: ItemListComponent, canActivate: [AuthGuard] },
  { path: 'items/create', component: ItemCreateComponent, canActivate: [AuthGuard] },
  { path: 'items/:id', component: ItemDetailComponent, canActivate: [AuthGuard] },
  { path: 'quotations', component: QuotationListComponent, canActivate: [AuthGuard] },
  { path: 'quotations/create', component: QuotationCreateComponent, canActivate: [AuthGuard] },
  { path: 'quotations/:id', component: QuotationViewComponent, canActivate: [AuthGuard] },
  { path: 'eway-bills', component: EwayBillListComponent, canActivate: [AuthGuard] },
  { path: 'eway-bills/create', component: EwayBillCreateComponent, canActivate: [AuthGuard] },
  { path: 'eway-bills/:id', component: EwayBillViewComponent, canActivate: [AuthGuard] },
  { path: 'print/invoice/:id', component: PrintInvoiceComponent, canActivate: [AuthGuard] },
  { path: 'print/quotation/:id', component: PrintQuotationComponent, canActivate: [AuthGuard] },
  { path: 'print/ewaybill/:id', component: PrintEwayBillComponent, canActivate: [AuthGuard] },
  { path: 'settings', component: SettingsComponent, canActivate: [AuthGuard] },
  { path: 'transporters/create', component: TransporterCreateComponent, canActivate: [AuthGuard] },
  { path: 'transporters', component: TransporterListComponent, canActivate: [AuthGuard] },
  { path: '**', redirectTo: '/dashboard' }
];

@NgModule({
  imports: [RouterModule.forRoot(routes)],
  exports: [RouterModule]
})
export class AppRoutingModule { }
