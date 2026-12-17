import { HttpClient } from '@angular/common/http';
import { Injectable, inject, signal } from '@angular/core';
import { Observable, catchError, map, of, switchMap, tap } from 'rxjs';

export type UserRole = 'administrateur' | 'responsable' | 'agent';

export type CurrentUser = {
  id: number;
  name: string;
  email: string;
  role: UserRole;
  exploitation_id: number | null;
  exploitation?: { id: number; nom: string } | null;
};

const AGENT_CREATABLE_RESOURCES = new Set([
  'distributions-aliment',
  'mortalites',
  'prelevements-eau',
  'traitements',
  'recoltes',
]);

@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  readonly currentUser = signal<CurrentUser | null>(null);

  login(email: string, password: string): Observable<void> {
    return this.http.get('/login', { responseType: 'text' }).pipe(
      // The GET /login response sets Laravel's XSRF-TOKEN cookie. HttpClient
      // sends it automatically on the following same-origin POST.
      switchMap(() => this.http.post('/login', { email, password }, { responseType: 'text' })),
      switchMap(() => this.loadMe()),
      map(() => undefined),
    );
  }

  loadMe(): Observable<CurrentUser | null> {
    return this.http.get<CurrentUser>('/api/me').pipe(
      tap((user) => this.currentUser.set(user)),
      catchError(() => {
        this.currentUser.set(null);
        return of(null);
      }),
    );
  }

  clearUser(): void {
    this.currentUser.set(null);
  }

  isAdmin(): boolean {
    return this.currentUser()?.role === 'administrateur';
  }

  isAgent(): boolean {
    return this.currentUser()?.role === 'agent';
  }

  canManage(): boolean {
    const role = this.currentUser()?.role;
    return role === 'administrateur' || role === 'responsable';
  }

  canCreateResource(slug: string): boolean {
    if (!this.isAgent()) return true;
    return AGENT_CREATABLE_RESOURCES.has(slug);
  }

  logout(): Observable<void> {
    return this.http.post('/logout', {}, { responseType: 'text' }).pipe(
      tap(() => this.clearUser()),
      map(() => undefined),
    );
  }
}
