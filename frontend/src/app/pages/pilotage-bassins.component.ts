import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { DecimalPipe } from '@angular/common';
import { ChangeDetectorRef, Component, OnInit, inject } from '@angular/core';
import { Router, RouterLink } from '@angular/router';
import { AuthService } from '../core/auth.service';

type BasinTwin = {
  id: number;
  nom: string;
  type: string;
  superficie_m2: number | null;
  profondeur_m: number | null;
  capacite_m3: number | null;
  actif: boolean;
  exploitation: { id: number; nom: string } | null;
  cycle_actif: {
    id: number;
    date_debut: string | null;
    effectif_depart: number;
    effectif_actuel: number;
    poids_moyen_depart_g: number | null;
    espece_nom: string;
    jours_ecoules: number;
    couts_engages?: number;
    ventes_payees?: number;
  } | null;
  dernier_prelevement: {
    id: number;
    date_prelevement: string | null;
    temperature_c: number | null;
    ph: number | null;
    oxygene_mg_l: number | null;
    ammoniac_mg_l: number | null;
    alerte_critique: boolean;
  } | null;
  tendance_oxygene: { date: string; oxygene_mg_l: number }[];
};

@Component({
  selector: 'app-pilotage-bassins',
  imports: [DecimalPipe, RouterLink],
  template: `
    <section class="page-heading">
      <div>
        <p class="kicker">Salle de contrôle</p>
        <h1>Jumeau numérique des bassins</h1>
        <p class="muted">État hydrique, oxygène dissous et biomasse active en temps réel par bassin.</p>
      </div>
      <div class="heading-actions">
        @if (!auth.isAgent()) {
          <a class="button secondary" routerLink="/simulateur">Simulateur What-If</a>
        }
        <a class="button primary" routerLink="/gestion/prelevements-eau/nouveau">Nouveau prélèvement</a>
      </div>
    </section>

    @if (error) {
      <div class="alert" role="alert">{{ error }}</div>
    }

    @if (loading) {
      <section class="panel empty">Synchronisation des bassins…</section>
    } @else if (!basins.length) {
      <section class="panel empty">
        <h3>Aucun bassin configuré</h3>
        <p>Ajoutez votre premier bassin pour activer la salle de contrôle.</p>
        <a class="button primary" routerLink="/gestion/bassins/nouveau">Ajouter un bassin</a>
      </section>
    } @else {
      <section class="twin-toolbar panel">
        <div class="twin-kpis">
          <div><span>Bassins suivis</span><strong>{{ basins.length }}</strong></div>
          <div><span>Cycles actifs</span><strong>{{ activeCount }}</strong></div>
          <div><span>Alertes O₂ (&lt; 3 mg/L)</span><strong [class.dashboard-warning]="alertCount > 0">{{ alertCount }}</strong></div>
        </div>
        <div class="twin-filters">
          <button class="button" [class.primary]="filterMode === 'all'" [class.secondary]="filterMode !== 'all'" type="button" (click)="filterMode = 'all'">Tous</button>
          <button class="button" [class.primary]="filterMode === 'active'" [class.secondary]="filterMode !== 'active'" type="button" (click)="filterMode = 'active'">Avec cycle actif</button>
          <button class="button" [class.primary]="filterMode === 'alert'" [class.secondary]="filterMode !== 'alert'" type="button" (click)="filterMode = 'alert'">Alertes O₂</button>
        </div>
      </section>

      <section class="twin-grid" aria-label="Cartes des bassins">
        @for (basin of filteredBasins; track basin.id) {
          <article class="panel twin-card" [class.is-critical]="basin.dernier_prelevement?.alerte_critique">
            <div class="twin-water-banner" [class.is-critical]="basin.dernier_prelevement?.alerte_critique">
              <svg class="twin-waves" viewBox="0 0 360 90" preserveAspectRatio="none" aria-hidden="true">
                <path class="wave wave-back" d="M0 44 Q 45 28 90 44 T 180 44 T 270 44 T 360 44 L 360 90 L 0 90 Z" />
                <path class="wave wave-front" d="M0 54 Q 45 68 90 54 T 180 54 T 270 54 T 360 54 L 360 90 L 0 90 Z" />
              </svg>
              <div class="twin-banner-overlay">
                <div>
                  <span class="twin-farm">{{ basin.exploitation?.nom || 'Exploitation' }} · {{ basin.type }}</span>
                  <h2>{{ basin.nom }}</h2>
                </div>
                @if (basin.dernier_prelevement?.alerte_critique) {
                  <span class="critical-alert twin-pulse">O₂ critique</span>
                } @else if (basin.cycle_actif) {
                  <span class="status-pill is-active">Cycle actif</span>
                } @else {
                  <span class="status-pill is-neutral">Disponible</span>
                }
              </div>
            </div>

            <div class="twin-body">
              <div class="twin-telemetry">
                <div class="oxygen-gauge">
                  <svg viewBox="0 0 84 84" aria-hidden="true">
                    <circle cx="42" cy="42" r="34" class="gauge-bg" />
                    <circle
                      cx="42" cy="42" r="34"
                      class="gauge-fill"
                      [class.is-critical]="basin.dernier_prelevement?.alerte_critique"
                      [style.stroke-dasharray]="213.6"
                      [style.stroke-dashoffset]="oxygenDashOffset(basin)"
                    />
                  </svg>
                  <div class="gauge-center">
                    <strong>{{ basin.dernier_prelevement?.oxygene_mg_l ?? '—' }}</strong>
                    <small>mg/L O₂</small>
                  </div>
                </div>

                <div class="telemetry-metrics">
                  <div><span>Température</span><strong>{{ basin.dernier_prelevement?.temperature_c ?? '—' }} °C</strong></div>
                  <div><span>pH</span><strong>{{ basin.dernier_prelevement?.ph ?? '—' }}</strong></div>
                  <div><span>Capacité</span><strong>{{ basin.capacite_m3 ? (basin.capacite_m3 | number:'1.0-0') + ' m³' : '—' }}</strong></div>
                  <div><span>Superficie</span><strong>{{ basin.superficie_m2 ? (basin.superficie_m2 | number:'1.0-0') + ' m²' : '—' }}</strong></div>
                </div>
              </div>

              @if (basin.tendance_oxygene.length > 1) {
                <div class="twin-sparkline">
                  <div class="sparkline-head">
                    <span>Tendance oxygène ({{ basin.tendance_oxygene.length }} relevés)</span>
                    <small>Seuil 3 mg/L</small>
                  </div>
                  <svg viewBox="0 0 260 48" role="img" aria-label="Tendance oxygène du bassin">
                    <line x1="0" y1="32" x2="260" y2="32" class="threshold-line" />
                    <polyline [attr.points]="sparklinePoints(basin)" class="oxygen-line" />
                  </svg>
                </div>
              }

              @if (basin.cycle_actif; as cycle) {
                <div class="twin-cycle-box">
                  <div class="twin-cycle-head">
                    <strong>{{ cycle.espece_nom }}</strong>
                    <span>Jour {{ cycle.jours_ecoules }}</span>
                  </div>
                  <div class="twin-cycle-meta">
                    <span>Effectif : <strong>{{ cycle.effectif_actuel | number }}</strong> / {{ cycle.effectif_depart | number }}</span>
                    <span>Survie : <strong>{{ survivalRate(cycle) }} %</strong></span>
                  </div>
                  <div class="survival-track" aria-hidden="true">
                    <span [style.width.%]="survivalRate(cycle)"></span>
                  </div>
                </div>
              } @else {
                <div class="twin-cycle-box is-idle">
                  <span>Aucun cycle actif dans ce bassin.</span>
                </div>
              }

              <div class="twin-actions">
                <a class="button secondary" [routerLink]="['/gestion/bassins', basin.id]">Détails bassin</a>
                <a class="button secondary" [routerLink]="['/gestion/prelevements-eau/nouveau']" [queryParams]="{ bassin_id: basin.id, cycle_elevage_id: basin.cycle_actif?.id }">Relever O₂</a>
                @if (basin.cycle_actif; as cycle) {
                  <a class="button primary" [routerLink]="['/gestion/cycles-elevage', cycle.id]">Cycle #{{ cycle.id }}</a>
                } @else if (!auth.isAgent()) {
                  <a class="button primary" [routerLink]="['/gestion/cycles-elevage/nouveau']" [queryParams]="{ bassin_id: basin.id }">Ouvrir cycle</a>
                }
              </div>
            </div>
          </article>
        }
      </section>
    }
  `,
})
export class PilotageBassinsComponent implements OnInit {
  private readonly http = inject(HttpClient);
  private readonly router = inject(Router);
  private readonly cdr = inject(ChangeDetectorRef);
  protected readonly auth = inject(AuthService);

  basins: BasinTwin[] = [];
  loading = true;
  error = '';
  filterMode: 'all' | 'active' | 'alert' = 'all';

  get activeCount(): number {
    return this.basins.filter((b) => b.cycle_actif !== null).length;
  }

  get alertCount(): number {
    return this.basins.filter((b) => b.dernier_prelevement?.alerte_critique).length;
  }

  get filteredBasins(): BasinTwin[] {
    if (this.filterMode === 'active') return this.basins.filter((b) => b.cycle_actif !== null);
    if (this.filterMode === 'alert') return this.basins.filter((b) => b.dernier_prelevement?.alerte_critique);
    return this.basins;
  }

  ngOnInit(): void {
    this.http.get<{ data: BasinTwin[] }>('/api/pilotage-bassins').subscribe({
      next: (res) => {
        this.basins = res.data;
        this.loading = false;
        this.cdr.markForCheck();
      },
      error: (err: HttpErrorResponse) => {
        this.loading = false;
        if (err.status === 401) void this.router.navigateByUrl('/connexion');
        else this.error = 'Impossible de charger la salle de contrôle des bassins.';
        this.cdr.markForCheck();
      },
    });
  }

  oxygenDashOffset(basin: BasinTwin): number {
    const circumference = 213.6;
    const val = basin.dernier_prelevement?.oxygene_mg_l;
    if (val === null || val === undefined) return circumference;
    const ratio = Math.max(0, Math.min(1, val / 10));
    return circumference * (1 - ratio);
  }

  sparklinePoints(basin: BasinTwin): string {
    const pts = basin.tendance_oxygene;
    if (pts.length < 2) return '';
    return pts
      .map((pt, index) => {
        const x = Math.round((index * 260) / (pts.length - 1));
        const y = Math.round(44 - (Math.min(10, Math.max(0, pt.oxygene_mg_l)) / 10) * 40);
        return `${x},${y}`;
      })
      .join(' ');
  }

  survivalRate(cycle: NonNullable<BasinTwin['cycle_actif']>): number {
    if (cycle.effectif_depart <= 0) return 0;
    return Math.max(0, Math.min(100, Math.round((cycle.effectif_actuel / cycle.effectif_depart) * 100)));
  }
}
