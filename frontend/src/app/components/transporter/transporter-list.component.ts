import { Component, OnInit } from '@angular/core';
import { ApiService } from '../../services/api.service';
import { Router } from '@angular/router';

@Component({
    selector: 'app-transporter-list',
    templateUrl: './transporter-list.component.html',
    styleUrls: ['./transporter-list.component.css']
})
export class TransporterListComponent implements OnInit {
    transporters: any[] = [];
    loading = false;
    error = '';

    constructor(private apiService: ApiService, private router: Router) { }

    ngOnInit(): void {
        this.fetchTransporters();
    }

    fetchTransporters(): void {
        this.loading = true;
        this.apiService.getTransporters().subscribe({
            next: (res: any) => {
                this.transporters = res.data || res;
                this.loading = false;
            },
            error: (err) => {
                this.error = err.error?.message || 'Failed to load transporters';
                this.loading = false;
            }
        });
    }

    addTransporter(): void {
        this.router.navigate(['/transporters/create']);
    }
}
