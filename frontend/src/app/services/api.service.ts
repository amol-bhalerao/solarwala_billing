import { Injectable } from '@angular/core';
import { HttpClient, HttpHeaders } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '@environments/environment';

@Injectable({
  providedIn: 'root'
})
export class ApiService {
  private apiUrl = environment.apiUrl;

  constructor(private http: HttpClient) { }

  private getHeaders(): HttpHeaders {
    const token = localStorage.getItem('token');
    return new HttpHeaders({
      'Content-Type': 'application/json',
      ...(token ? { 'Authorization': `Bearer ${token}` } : {})
    });
  }

  // Auth endpoints
  signup(data: any): Observable<any> {
    return this.http.post(`${this.apiUrl}/auth/signup`, data);
  }

  login(email: string, password: string): Observable<any> {
    return this.http.post(`${this.apiUrl}/auth/login`, { email, password });
  }

  logout(): Observable<any> {
    const token = localStorage.getItem('token');
    return this.http.post(`${this.apiUrl}/auth/logout`, { token }, { headers: this.getHeaders() });
  }

  getProfile(): Observable<any> {
    return this.http.get(`${this.apiUrl}/auth/profile`, { headers: this.getHeaders() });
  }

  updateProfile(data: any): Observable<any> {
    return this.http.put(`${this.apiUrl}/auth/profile`, data, { headers: this.getHeaders() });
  }

  changePassword(data: any): Observable<any> {
    return this.http.post(`${this.apiUrl}/auth/change-password`, data, { headers: this.getHeaders() });
  }

  // Business Setup endpoints
  getBusinessSetup(): Observable<any> {
    return this.http.get(`${this.apiUrl}/businesssetup`, { headers: this.getHeaders() });
  }

  updateBusinessSetup(data: any): Observable<any> {
    return this.http.put(`${this.apiUrl}/businesssetup`, data, { headers: this.getHeaders() });
  }

  // Item endpoints
  getItems(): Observable<any> {
    return this.http.get(`${this.apiUrl}/item`, { headers: this.getHeaders() });
  }

  createItem(data: any): Observable<any> {
    return this.http.post(`${this.apiUrl}/item`, data, { headers: this.getHeaders() });
  }

  updateItem(id: number, data: any): Observable<any> {
    return this.http.put(`${this.apiUrl}/item/${id}`, data, { headers: this.getHeaders() });
  }

  deleteItem(id: number): Observable<any> {
    return this.http.delete(`${this.apiUrl}/item/${id}`, { headers: this.getHeaders() });
  }

  getItem(id: number): Observable<any> {
    return this.http.get(`${this.apiUrl}/item/${id}`, { headers: this.getHeaders() });
  }

  // Customer endpoints
  getCustomers(): Observable<any> {
    return this.http.get(`${this.apiUrl}/customer`, { headers: this.getHeaders() });
  }

  createCustomer(data: any): Observable<any> {
    return this.http.post(`${this.apiUrl}/customer`, data, { headers: this.getHeaders() });
  }

  updateCustomer(id: number, data: any): Observable<any> {
    return this.http.put(`${this.apiUrl}/customer/${id}`, data, { headers: this.getHeaders() });
  }

  deleteCustomer(id: number): Observable<any> {
    return this.http.delete(`${this.apiUrl}/customer/${id}`, { headers: this.getHeaders() });
  }

  getCustomer(id: number): Observable<any> {
    return this.http.get(`${this.apiUrl}/customer/${id}`, { headers: this.getHeaders() });
  }

  // Invoice endpoints

  getInvoicesPaginated(page: number = 1, perPage: number = 10): Observable<any> {
    return this.http.get(`${this.apiUrl}/invoice?page=${page}&per_page=${perPage}`, { headers: this.getHeaders() });
  }

  createInvoice(data: any): Observable<any> {
    return this.http.post(`${this.apiUrl}/invoice`, data, { headers: this.getHeaders() });
  }

  updateInvoice(id: number, data: any): Observable<any> {
    return this.http.put(`${this.apiUrl}/invoice/${id}`, data, { headers: this.getHeaders() });
  }

  deleteInvoice(id: number): Observable<any> {
    return this.http.delete(`${this.apiUrl}/invoice/${id}`, { headers: this.getHeaders() });
  }

  getInvoice(id: number): Observable<any> {
    return this.http.get(`${this.apiUrl}/invoice/${id}`, { headers: this.getHeaders() });
  }

  getInvoiceById(id: string | number): Observable<any> {
    return this.http.get(`${this.apiUrl}/invoice/${id}`, { headers: this.getHeaders() });
  }

  postInvoicePayment(id: number, data: any): Observable<any> {
    return this.http.post(`${this.apiUrl}/invoice/${id}/payment`, data, { headers: this.getHeaders() });
  }

  // Quotation endpoints
  getQuotations(): Observable<any> {
    return this.http.get(`${this.apiUrl}/quotation`, { headers: this.getHeaders() });
  }

  createQuotation(data: any): Observable<any> {
    return this.http.post(`${this.apiUrl}/quotation`, data, { headers: this.getHeaders() });
  }

  updateQuotation(id: number, data: any): Observable<any> {
    return this.http.put(`${this.apiUrl}/quotation/${id}`, data, { headers: this.getHeaders() });
  }

  deleteQuotation(id: number): Observable<any> {
    return this.http.delete(`${this.apiUrl}/quotation/${id}`, { headers: this.getHeaders() });
  }

  getQuotation(id: number): Observable<any> {
    return this.http.get(`${this.apiUrl}/quotation/${id}`, { headers: this.getHeaders() });
  }

  // E-Way Bill endpoints
  getEWayBills(): Observable<any> {
    return this.http.get(`${this.apiUrl}/ewaybill`, { headers: this.getHeaders() });
  }

  getEWayBillById(id: string): Observable<any> {
    return this.http.get(`${this.apiUrl}/ewaybill/${id}`, { headers: this.getHeaders() });
  }

  createEWayBill(data: any): Observable<any> {
    return this.http.post(`${this.apiUrl}/ewaybill/create`, data, { headers: this.getHeaders() });
  }

  deleteEWayBill(id: string): Observable<any> {
    return this.http.delete(`${this.apiUrl}/ewaybill/${id}`, { headers: this.getHeaders() });
  }

  // Dashboard endpoints
  getDashboardStats(): Observable<any> {
    return this.http.get(`${this.apiUrl}/dashboard/overview`, { headers: this.getHeaders() });
  }

  getDashboardCharts(): Observable<any> {
    return this.http.get(`${this.apiUrl}/dashboard`, { headers: this.getHeaders() });
  }

  // Transaction endpoints
  getTransactions(): Observable<any> {
    return this.http.get(`${this.apiUrl}/transaction`, { headers: this.getHeaders() });
  }

  createTransaction(data: any): Observable<any> {
    return this.http.post(`${this.apiUrl}/transaction`, data, { headers: this.getHeaders() });
  }

  // Transporter endpoints
  getTransporters(): Observable<any> {
    return this.http.get(`${this.apiUrl}/transport`, { headers: this.getHeaders() });
  }

  createTransporter(data: any): Observable<any> {
    return this.http.post(`${this.apiUrl}/transport/create`, data, { headers: this.getHeaders() });
  }
}
