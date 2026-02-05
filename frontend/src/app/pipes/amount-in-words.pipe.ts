import { Pipe, PipeTransform } from '@angular/core';

@Pipe({ name: 'amountInWords' })
export class AmountInWordsPipe implements PipeTransform {
    transform(value: number, lang: string = 'en'): string {
        if (isNaN(value)) return '';
        return this.convertNumberToWords(value);
    }

    private convertNumberToWords(amount: number): string {
        // Simple Indian number system conversion (for demo)
        const a = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
            'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        const b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        if ((amount = amount || 0) === 0) return 'Zero';
        if (amount > 999999999) return 'Overflow';
        let n = ('000000000' + amount).substr(-9).match(/^(\d{2})(\d{2})(\d{2})(\d{3})$/);
        if (!n) return '';
        let str = '';
        str += (n[1] != '00') ? (a[Number(n[1])] || b[Number(n[1][0])] + ' ' + a[Number(n[1][1])]) + ' Crore ' : '';
        str += (n[2] != '00') ? (a[Number(n[2])] || b[Number(n[2][0])] + ' ' + a[Number(n[2][1])]) + ' Lakh ' : '';
        str += (n[3] != '00') ? (a[Number(n[3])] || b[Number(n[3][0])] + ' ' + a[Number(n[3][1])]) + ' Thousand ' : '';
        str += (n[4] != '000') ? (a[Number(n[4])] || b[Number(n[4][0])] + ' ' + a[Number(n[4][1])]) + ' ' : '';
        return str.replace(/ +/g, ' ').trim() + ' Rupees Only';
    }
}
