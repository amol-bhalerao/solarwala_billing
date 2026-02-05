import { Injectable } from '@angular/core';
import { BehaviorSubject, Observable } from 'rxjs';
import { Router } from '@angular/router';
import { ApiService } from './api.service';
import { map } from 'rxjs/operators';

@Injectable({
  providedIn: 'root'
})
export class AuthService {
  private currentUserSubject: BehaviorSubject<any>;
  public currentUser: Observable<any>;
  private tokenSubject: BehaviorSubject<string | null>;
  public token: Observable<string | null>;

  constructor(private apiService: ApiService, private router: Router) {
    this.currentUserSubject = new BehaviorSubject<any>(this.getUserFromStorage());
    this.currentUser = this.currentUserSubject.asObservable();

    this.tokenSubject = new BehaviorSubject<string | null>(this.getTokenFromStorage());
    this.token = this.tokenSubject.asObservable();
  }

  public get currentUserValue(): any {
    return this.currentUserSubject.value;
  }

  public get tokenValue(): string | null {
    return this.tokenSubject.value;
  }

  signup(userData: any): Observable<any> {
    return this.apiService.signup(userData).pipe(
      map(response => {
        if (response.success && response.data) {
          // After signup, automatically log in
          if (response.data.token) {
            const token = response.data.token;
            const user = response.data.admin || response.data;
            localStorage.setItem('token', token);
            localStorage.setItem('user', JSON.stringify(user));
            this.tokenSubject.next(token);
            this.currentUserSubject.next(user);
          }
        }
        return response;
      })
    );
  }

  login(email: string, password: string): Observable<any> {
    return this.apiService.login(email, password).pipe(
      map(response => {
        if (response.success && response.data && response.data.token) {
          const token = response.data.token;
          const user = response.data.admin;
          localStorage.setItem('token', token);
          localStorage.setItem('user', JSON.stringify(user));
          this.tokenSubject.next(token);
          this.currentUserSubject.next(user);
        }
        return response;
      })
    );
  }

  logout(): Observable<any> {
    return this.apiService.logout().pipe(
      map(response => {
        localStorage.removeItem('token');
        localStorage.removeItem('user');
        this.tokenSubject.next(null);
        this.currentUserSubject.next(null);
        this.router.navigate(['/login']);
        return response;
      })
    );
  }

  isAuthenticated(): boolean {
    return !!this.getTokenFromStorage();
  }

  private getTokenFromStorage(): string | null {
    return localStorage.getItem('token');
  }

  private getUserFromStorage(): any {
    const user = localStorage.getItem('user');
    return user ? JSON.parse(user) : null;
  }

  getProfile(): Observable<any> {
    return this.apiService.getProfile();
  }

  updateProfile(data: any): Observable<any> {
    return this.apiService.updateProfile(data).pipe(
      map(response => {
        if (response.success) {
          localStorage.setItem('user', JSON.stringify(response.data));
          this.currentUserSubject.next(response.data);
        }
        return response;
      })
    );
  }

  changePassword(data: any): Observable<any> {
    return this.apiService.changePassword(data);
  }
}
