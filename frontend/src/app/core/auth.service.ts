import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, map, switchMap } from 'rxjs';

@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);

  login(email: string, password: string): Observable<void> {
    return this.http.get('/login', { responseType: 'text' }).pipe(
      // The GET /login response sets Laravel's XSRF-TOKEN cookie. HttpClient
      // sends it automatically on the following same-origin POST.
      switchMap(() => this.http.post('/login', { email, password }, { responseType: 'text' })),
      map(() => undefined),
    );
  }

  logout(): Observable<void> {
    return this.http.post('/logout', {}, { responseType: 'text' }).pipe(map(() => undefined));
  }
}
