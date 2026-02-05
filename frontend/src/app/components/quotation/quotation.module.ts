import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { QuillModule } from 'ngx-quill';
import { QuotationViewComponent } from './quotation-view.component';

@NgModule({
    declarations: [QuotationViewComponent],
    imports: [CommonModule, QuillModule.forRoot()],
    exports: [QuotationViewComponent]
})
export class QuotationModule { }
