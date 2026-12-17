import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { DecimalPipe } from '@angular/common';
import { ChangeDetectorRef, Component, OnInit, inject } from '@angular/core';
import { Router, RouterLink } from '@angular/router';

type ActiveCycleSummary = {
  id: number;
  bassin_nom: string;
  espece_nom: string;
  effectif_depart: number;
  effectif_actuel: number;
  taux_mortalite_pourcent: number;
  jours_ecoules: number;
};

type LowStockSummary = {
  id: number;
  nom: string;
  stock_actuel: number;
  stock_minimum: number;
  unite: string;
};

type MonthlyPoint = {
  mois: string;
  label: string;
  ventes_payees: number;
  couts_enregistres: number;
};

type CostBreakdownItem = {
  categorie: string;
  label: string;
  montant: number;
};

type DashboardSummary = {
  exploitations: number;
  bassins: number;
  cycles_en_cours: number;
  poissons_en_elevage: number;
  aliments_sous_seuil: number;
  ventes_payees?: number;
  cycles_actifs_detail?: ActiveCycleSummary[];
  aliments_critiques?: LowStockSummary[];
  evolution_mensuelle?: MonthlyPoint[];
  repartition_couts?: CostBreakdownItem[];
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

        @if (summary.ventes_payees !== undefined) {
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
        }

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

      @if (summary.evolution_mensuelle?.length || summary.repartition_couts !== undefined) {
        <section class="dashboard-analytics-grid" aria-label="Analyse financière">
          @if (summary.evolution_mensuelle?.length) {
            <article class="panel chart-panel">
              <div class="panel-head">
                <div>
                  <h2>Revenus vs coûts enregistrés</h2>
                  <p class="muted">Évolution mensuelle sur les 6 derniers mois</p>
                </div>
                <div class="chart-legend">
                  <span class="legend-item"><i class="legend-dot is-revenue"></i>Ventes payées</span>
                  <span class="legend-item"><i class="legend-dot is-cost"></i>Coûts saisis</span>
                </div>
              </div>
              <div class="svg-chart-wrap">
                <svg viewBox="0 0 560 190" role="img" aria-label="Graphique mensuel des ventes payées et des coûts enregistrés">
                  <line x1="28" y1="24" x2="536" y2="24" class="chart-grid"></line>
                  <line x1="28" y1="78" x2="536" y2="78" class="chart-grid"></line>
                  <line x1="28" y1="132" x2="536" y2="132" class="chart-grid"></line>
                  @for (bar of monthlyBars; track bar.label) {
                    <g>
                      <rect [attr.x]="bar.revX" [attr.y]="bar.revY" width="22" [attr.height]="bar.revH" rx="4" class="bar-revenue">
                        <title>{{ bar.label }} · Ventes payées : {{ bar.ventes | number:'1.0-2' }}</title>
                      </rect>
                      <rect [attr.x]="bar.costX" [attr.y]="bar.costY" width="22" [attr.height]="bar.costH" rx="4" class="bar-cost">
                        <title>{{ bar.label }} · Coûts saisis : {{ bar.couts | number:'1.0-2' }}</title>
                      </rect>
                      <text [attr.x]="bar.labelX" y="168" text-anchor="middle" class="chart-axis-label">{{ bar.label }}</text>
                    </g>
                  }
                </svg>
              </div>
            </article>
          }

          @if (summary.repartition_couts !== undefined) {
            <article class="panel chart-panel">
              <div class="panel-head">
                <div>
                  <h2>Répartition des coûts</h2>
                  <p class="muted">Part des aliments et autres dépenses enregistrées</p>
                </div>
              </div>
              @if (costItems.length) {
                <div class="cost-breakdown-list">
                  @for (item of costItems; track item.categorie) {
                    <div class="cost-row">
                      <div class="cost-row-head">
                        <span>{{ item.label }}</span>
                        <strong>{{ item.montant | number:'1.0-2' }} ({{ item.percent }} %)</strong>
                      </div>
                      <div class="cost-track">
                        <span [style.width.%]="item.percent"></span>
                      </div>
                    </div>
                  }
                </div>
              } @else {
                <div class="empty">Aucune dépense ou distribution enregistrée pour le moment.</div>
              }
            </article>
          }
        </section>
      }

      <section class="dashboard-analytics-grid" aria-label="Suivi opérationnel">
        <article class="panel">
          <div class="panel-head">
            <div>
              <h2>Cycles actifs en un coup d’œil</h2>
              <p class="muted">Suivi d’effectif et mortalité déclarée</p>
            </div>
            <a class="action-link" routerLink="/gestion/cycles-elevage">Tous les cycles</a>
          </div>
          @if (summary.cycles_actifs_detail?.length) {
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Bassin</th>
                    <th>Espèce</th>
                    <th>Jours</th>
                    <th>Effectif</th>
                    <th>Mortalité</th>
                  </tr>
                </thead>
                <tbody>
                  @for (cycle of summary.cycles_actifs_detail; track cycle.id) {
                    <tr>
                      <td><a class="name-link" [routerLink]="['/gestion/cycles-elevage', cycle.id]">{{ cycle.bassin_nom }}</a></td>
                      <td>{{ cycle.espece_nom }}</td>
                      <td>{{ cycle.jours_ecoules }} j</td>
                      <td>{{ cycle.effectif_actuel | number }} / {{ cycle.effectif_depart | number }}</td>
                      <td>
                        <span class="status-pill" [class.is-danger]="cycle.taux_mortalite_pourcent >= 10" [class.is-pending]="cycle.taux_mortalite_pourcent > 0 && cycle.taux_mortalite_pourcent < 10" [class.is-active]="cycle.taux_mortalite_pourcent === 0">
                          {{ cycle.taux_mortalite_pourcent | number:'1.0-1' }} %
                        </span>
                      </td>
                    </tr>
                  }
                </tbody>
              </table>
            </div>
          } @else {
            <div class="empty">Aucun cycle actif pour le moment.</div>
          }
        </article>

        <article class="panel">
          <div class="panel-head">
            <div>
              <h2>Aliments à réapprovisionner</h2>
              <p class="muted">Stocks inférieurs ou égaux au seuil minimum</p>
            </div>
            <a class="action-link" routerLink="/gestion/aliments">Voir les stocks</a>
          </div>
          @if (summary.aliments_critiques?.length) {
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Aliment</th>
                    <th>Stock actuel</th>
                    <th>Seuil min.</th>
                  </tr>
                </thead>
                <tbody>
                  @for (feed of summary.aliments_critiques; track feed.id) {
                    <tr>
                      <td><a class="name-link" [routerLink]="['/gestion/aliments', feed.id]">{{ feed.nom }}</a></td>
                      <td><span class="critical-alert">{{ feed.stock_actuel | number:'1.0-2' }} {{ feed.unite }}</span></td>
                      <td>{{ feed.stock_minimum | number:'1.0-2' }} {{ feed.unite }}</td>
                    </tr>
                  }
                </tbody>
              </table>
            </div>
          } @else {
            <div class="empty">Tous les stocks d’aliments sont au-dessus du seuil minimum.</div>
          }
        </article>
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

  get monthlyBars(): { label: string; ventes: number; couts: number; revX: number; revY: number; revH: number; costX: number; costY: number; costH: number; labelX: number }[] {
    const series = this.summary?.evolution_mensuelle ?? [];
    if (!series.length) return [];
    const maxVal = Math.max(1, ...series.flatMap((m) => [m.ventes_payees, m.couts_enregistres]));
    const baseY = 132;
    const maxHeight = 104;
    const slotWidth = 84;
    return series.map((point, index) => {
      const startX = 44 + index * slotWidth;
      const revH = point.ventes_payees > 0 ? Math.max(4, Math.round((point.ventes_payees / maxVal) * maxHeight)) : 2;
      const costH = point.couts_enregistres > 0 ? Math.max(4, Math.round((point.couts_enregistres / maxVal) * maxHeight)) : 2;
      return {
        label: point.label,
        ventes: point.ventes_payees,
        couts: point.couts_enregistres,
        revX: startX,
        revY: baseY - revH,
        revH,
        costX: startX + 26,
        costY: baseY - costH,
        costH,
        labelX: startX + 24,
      };
    });
  }

  get costItems(): { categorie: string; label: string; montant: number; percent: number }[] {
    const items = this.summary?.repartition_couts ?? [];
    const total = items.reduce((sum, item) => sum + item.montant, 0);
    if (total <= 0) return [];
    return items.map((item) => ({
      ...item,
      percent: Math.round((item.montant / total) * 100),
    }));
  }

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
