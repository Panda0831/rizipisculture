import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { DecimalPipe } from '@angular/common';
import { ChangeDetectorRef, Component, OnInit, inject } from '@angular/core';
import { Router, RouterLink } from '@angular/router';

type DashboardSummary = {
  exploitations: number;
  bassins: number;
  cycles_en_cours: number;
  poissons_en_elevage: number;
  aliments_sous_seuil: number;
  ventes_payees: number;
};
type AppNotification = { id: string; read_at: string | null; data: { message: string; oxygene_mg_l?: number; bassin_id?: number } };
type NotificationPage = { data: AppNotification[] };

@Component({
  selector: 'app-dashboard',
  imports: [DecimalPipe, RouterLink],
  template: `
    <section class="page-heading">
      <div>
        <p class="kicker">Vue d’ensemble</p>
        <h1>Tableau de bord</h1>
        <p class="muted">Indicateurs calculés en temps réel à partir des données de vos exploitations.</p>
      </div>
      <div class="heading-actions">
        <a class="button secondary" routerLink="/carnet-sanitaire">Carnet sanitaire</a>
        <a class="button primary" routerLink="/gestion/prelevements-eau/nouveau">Nouveau prélèvement</a>
      </div>
    </section>

    @if (error) {
      <div class="alert" role="alert">{{ error }}</div>
    }

    @if (notifications.length) {
      <section class="panel notification-panel" aria-label="Notifications">
        <div class="panel-head">
          <div>
            <h2>Alertes récentes</h2>
            <p>Relevés d’oxygène dissous nécessitant une attention immédiate</p>
          </div>
        </div>
        @for (notification of notifications; track notification.id) {
          <article class="notification-row" [class.is-unread]="!notification.read_at">
            <div>
              <strong>{{ notification.data.message }}</strong>
              <p class="muted">Bassin #{{ notification.data.bassin_id }} · O₂ {{ notification.data.oxygene_mg_l }} mg/L</p>
            </div>
            @if (!notification.read_at) {
              <button class="button secondary" type="button" (click)="markRead(notification)">Marquer comme lue</button>
            }
          </article>
        }
      </section>
    }

    @if (loading) {
      <section class="panel empty">Chargement des indicateurs…</section>
    } @else if (summary) {
      <section class="dashboard-grid" aria-label="Indicateurs clés">
        <a class="panel dashboard-card is-highlight" routerLink="/gestion/cycles-elevage">
          <div class="dashboard-card-top">
            <span class="dashboard-card-label">Cycles en cours</span>
            <span class="dashboard-card-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 0-15.5-6.3L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 15.5 6.3L21 16"/><path d="M16 16h5v5"/></svg>
            </span>
          </div>
          <strong class="dashboard-card-value">{{ summary.cycles_en_cours }}</strong>
          <small class="dashboard-card-meta">{{ summary.poissons_en_elevage | number }} poissons en élevage</small>
        </a>

        <a class="panel dashboard-card" routerLink="/exploitations">
          <div class="dashboard-card-top">
            <span class="dashboard-card-label">Exploitations</span>
            <span class="dashboard-card-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/><path d="M9 20v-6h6v6"/></svg>
            </span>
          </div>
          <strong class="dashboard-card-value">{{ summary.exploitations }}</strong>
          <small class="dashboard-card-meta">Gérer vos sites</small>
        </a>

        <a class="panel dashboard-card" routerLink="/gestion/bassins">
          <div class="dashboard-card-top">
            <span class="dashboard-card-label">Bassins</span>
            <span class="dashboard-card-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="8" rx="8" ry="3.5"/><path d="M4 8v8c0 1.9 3.6 3.5 8 3.5s8-1.6 8-3.5V8"/></svg>
            </span>
          </div>
          <strong class="dashboard-card-value">{{ summary.bassins }}</strong>
          <small class="dashboard-card-meta">Consulter les bassins</small>
        </a>

        <a class="panel dashboard-card" routerLink="/gestion/aliments">
          <div class="dashboard-card-top">
            <span class="dashboard-card-label">Stocks sous le seuil</span>
            <span class="dashboard-card-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7l8-4 8 4-8 4-8-4Z"/><path d="M4 12l8 4 8-4"/><path d="M4 17l8 4 8-4"/></svg>
            </span>
          </div>
          <strong class="dashboard-card-value" [class.dashboard-warning]="summary.aliments_sous_seuil > 0">{{ summary.aliments_sous_seuil }}</strong>
          <small class="dashboard-card-meta">Aliments à réapprovisionner</small>
        </a>

        <a class="panel dashboard-card" routerLink="/gestion/ventes">
          <div class="dashboard-card-top">
            <span class="dashboard-card-label">Ventes payées</span>
            <span class="dashboard-card-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
            </span>
          </div>
          <strong class="dashboard-card-value">{{ summary.ventes_payees | number:'1.0-2' }}</strong>
          <small class="dashboard-card-meta">Total des ventes réglées</small>
        </a>

        <a class="panel dashboard-card" routerLink="/carnet-sanitaire">
          <div class="dashboard-card-top">
            <span class="dashboard-card-label">Suivi sanitaire</span>
            <span class="dashboard-card-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.7s6 7 6 11.3a6 6 0 0 1-12 0C6 9.7 12 2.7 12 2.7Z"/></svg>
            </span>
          </div>
          <strong class="dashboard-card-value">Consulter</strong>
          <small class="dashboard-card-meta">Prélèvements d’eau et traitements</small>
        </a>
      </section>
    }
  `,
})
export class DashboardComponent implements OnInit {
  private readonly http = inject(HttpClient);
  private readonly router = inject(Router);
  private readonly cdr = inject(ChangeDetectorRef);
  summary: DashboardSummary | null = null;
  loading = true;
  error = '';
  notifications: AppNotification[] = [];

  ngOnInit(): void {
    this.http.get<NotificationPage>('/api/notifications').subscribe({
      next: page => { this.notifications = page.data; this.cdr.markForCheck(); },
    });
    this.http.get<DashboardSummary>('/api/dashboard').subscribe({
      next: summary => { this.summary = summary; this.loading = false; this.cdr.markForCheck(); },
      error: (error: HttpErrorResponse) => {
        this.loading = false;
        if (error.status === 401) void this.router.navigateByUrl('/connexion');
        else this.error = 'Impossible de charger le tableau de bord.';
        this.cdr.markForCheck();
      },
    });
  }

  markRead(notification: AppNotification): void {
    this.http.post<{ read_at: string }>(`/api/notifications/${notification.id}/read`, {}).subscribe({
      next: result => { notification.read_at = result.read_at; this.cdr.markForCheck(); },
    });
  }
}
