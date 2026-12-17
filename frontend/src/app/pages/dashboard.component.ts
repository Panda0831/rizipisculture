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
    <section class="page-heading"><div><p class="eyebrow">VUE D’ENSEMBLE</p><h1>Tableau de bord</h1><p class="muted">Indicateurs calculés à partir des données de vos exploitations.</p></div></section>
    @if (error) { <div class="alert" role="alert">{{ error }}</div> }
    @if (notifications.length) {
      <section class="panel notification-panel" aria-label="Notifications">
        <div class="panel-head"><div><p class="eyebrow">À SURVEILLER</p><h2>Alertes récentes</h2></div></div>
        @for (notification of notifications; track notification.id) {
          <article class="notification-row">
            <div><strong>{{ notification.data.message }}</strong><p class="muted">Bassin #{{ notification.data.bassin_id }} · O₂ {{ notification.data.oxygene_mg_l }} mg/L</p></div>
            @if (!notification.read_at) { <button class="button secondary" type="button" (click)="markRead(notification)">Marquer comme lue</button> }
          </article>
        }
      </section>
    }
    @if (loading) { <section class="panel empty">Chargement des indicateurs…</section> }
    @else if (summary) {
      <section class="dashboard-grid" aria-label="Indicateurs clés">
        <a class="panel dashboard-card" routerLink="/exploitations"><span>Exploitations</span><strong>{{ summary.exploitations }}</strong><small>Gérer mes exploitations →</small></a>
        <a class="panel dashboard-card" routerLink="/gestion/bassins"><span>Bassins</span><strong>{{ summary.bassins }}</strong><small>Consulter les bassins →</small></a>
        <a class="panel dashboard-card" routerLink="/gestion/cycles-elevage"><span>Cycles en cours</span><strong>{{ summary.cycles_en_cours }}</strong><small>{{ summary.poissons_en_elevage | number }} poissons en élevage</small></a>
        <a class="panel dashboard-card" routerLink="/gestion/aliments"><span>Stocks sous le seuil</span><strong [class.dashboard-warning]="summary.aliments_sous_seuil > 0">{{ summary.aliments_sous_seuil }}</strong><small>Aliments à réapprovisionner →</small></a>
        <a class="panel dashboard-card" routerLink="/gestion/ventes"><span>Ventes payées</span><strong>{{ summary.ventes_payees | number:'1.0-2' }}</strong><small>Total des ventes au statut payé</small></a>
        <a class="panel dashboard-card" routerLink="/carnet-sanitaire"><span>Suivi sanitaire</span><strong>Ouvrir</strong><small>Prélèvements et traitements →</small></a>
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
