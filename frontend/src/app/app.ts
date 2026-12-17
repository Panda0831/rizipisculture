import { Component, DestroyRef, HostListener, inject } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { NavigationEnd, Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { filter } from 'rxjs';
import { AuthService } from './core/auth.service';
import { resourceBySlug } from './core/resource-config';

@Component({
  imports: [RouterOutlet, RouterLink, RouterLinkActive],
  selector: 'app-root',
  styleUrl: './app.css',
  templateUrl: './app.html',
})
export class App {
  protected readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  private readonly destroyRef = inject(DestroyRef);

  isLoginRoute = this.router.url.startsWith('/connexion');
  currentSection = 'Tableau de bord';
  menuOpen = false;

  constructor() {
    this.updateRouteState(this.router.url);
    if (!this.isLoginRoute) {
      this.auth.loadMe().subscribe();
    }
    this.router.events
      .pipe(
        filter((event): event is NavigationEnd => event instanceof NavigationEnd),
        takeUntilDestroyed(this.destroyRef),
      )
      .subscribe((event) => {
        this.updateRouteState(event.urlAfterRedirects);
        if (!this.isLoginRoute && !this.auth.currentUser()) {
          this.auth.loadMe().subscribe();
        }
        this.menuOpen = false;
      });
  }

  @HostListener('document:keydown.escape')
  onEscape(): void {
    this.menuOpen = false;
  }

  toggleMenu(): void {
    this.menuOpen = !this.menuOpen;
  }

  closeMenu(): void {
    this.menuOpen = false;
  }

  logout(): void {
    this.auth.logout().subscribe({
      next: () => void this.router.navigateByUrl('/connexion'),
      error: () => void this.router.navigateByUrl('/connexion'),
    });
  }

  private updateRouteState(url: string): void {
    const path = url.split('?')[0];
    this.isLoginRoute = path.startsWith('/connexion');
    if (path.startsWith('/dashboard') || path === '/') {
      this.currentSection = 'Tableau de bord';
    } else if (path.startsWith('/pilotage-bassins')) {
      this.currentSection = 'Jumeau numérique des bassins';
    } else if (path.startsWith('/simulateur')) {
      this.currentSection = 'Simulateur What-If';
    } else if (path.startsWith('/rapport-executif')) {
      this.currentSection = 'Rapport exécutif';
    } else if (path.startsWith('/exploitations')) {
      this.currentSection = 'Exploitations';
    } else if (path.startsWith('/carnet-sanitaire')) {
      this.currentSection = 'Carnet sanitaire';
    } else if (path.startsWith('/mouvements-stock')) {
      this.currentSection = 'Mouvements de stock';
    } else if (path.startsWith('/admin/utilisateurs')) {
      this.currentSection = 'Gestion des comptes';
    } else if (path.startsWith('/gestion/')) {
      const slug = path.split('/')[2] ?? '';
      this.currentSection = resourceBySlug(slug)?.title ?? 'Gestion';
    } else {
      this.currentSection = 'Gestion';
    }
  }
}
