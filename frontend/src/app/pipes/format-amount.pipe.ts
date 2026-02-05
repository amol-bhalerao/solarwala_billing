import { Pipe, PipeTransform } from '@angular/core';

@Pipe({
    name: 'formatAmount'
})
export class FormatAmountPipe implements PipeTransform {
    transform(value: number | string | null | undefined, decimals: number = 2): string {
        if (value === null || value === undefined || value === '') return '0';
        const num = typeof value === 'string' ? parseFloat(value) : value;
        if (isNaN(num)) return String(value);
        // If integer (no fractional part), show as integer without decimals
        if (Math.abs(Math.round(num) - num) < 1e-9) return `${Math.round(num)}`;
        // Otherwise show with up to `decimals` decimals, trimming trailing zeros
        return num.toFixed(decimals).replace(/\.0+$|(?<=\.[0-9]*?)0+$/, '');
    }
}