import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { DecimalPipe } from '@angular/common';
import { ChangeDetectorRef, Component, OnInit, inject } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';

type CycleOption = {
  id: number;
  bassin_id: number;
  espece_id: number;
  statut: string;
  effectif_depart: number;
  effectif_actuel: number | null;
  date_debut: string;
};

type CycleFinance = {
  cycle_id: number;
  revenus_encaisses: number;
  depenses_alimentaires: number;
  autres_depenses: number;
  depenses_enregistrees: number;
  marge_enregistree: number;
  kilos_recoltes: number;
};

@Component({
  selector: 'app-simulateur',
  imports: [DecimalPipe, FormsModule, RouterLink],
  template: `
    <section class="page-heading">
      <div>
        <p class="kicker">Aide à la décision</p>
        <h1>Simulateur What-If de rentabilité</h1>
        <p class="muted">Simulez la récolte et la marge nette prévisionnelle à partir des données réelles d’un cycle.</p>
      </div>
      <div class="heading-actions">
        <a class="button secondary" routerLink="/pilotage-bassins">Jumeau numérique</a>
        @if (selectedCycle) {
          <a class="button primary" [routerLink]="['/gestion/cycles-elevage', selectedCycle.id]">Voir le cycle #{{ selectedCycle.id }}</a>
        }
      </div>
    </section>

    @if (error) {
      <div class="alert" role="alert">{{ error }}</div>
    }

    @if (loading) {
      <section class="panel empty">Chargement des cycles…</section>
    } @else if (!cycles.length) {
      <section class="panel empty">
        <h3>Aucun cycle disponible</h3>
        <p>Créez d’abord un cycle d’élevage pour lancer une simulation financière.</p>
        <a class="button primary" routerLink="/gestion/cycles-elevage/nouveau">Ouvrir un cycle</a>
      </section>
    } @else {
      <section class="sim-layout">
        <article class="panel form-panel">
          <div class="panel-head" style="padding: 0 0 18px">
            <div>
              <h2>Paramètres de simulation</h2>
              <p class="muted">Ajustez les hypothèses de croissance, survie et prix de vente.</p>
            </div>
          </div>

          <div class="sim-controls">
            <label class="field">
              <span>Cycle de référence</span>
              <select [(ngModel)]="selectedCycleId" (ngModelChange)="onCycleChange($event)">
                @for (cycle of cycles; track cycle.id) {
                  <option [value]="cycle.id">
                    Cycle #{{ cycle.id }} · {{ cycle.statut.replaceAll('_', ' ') }} · {{ (cycle.effectif_actuel ?? cycle.effectif_depart) | number }} poissons
                  </option>
                }
              </select>
            </label>

            <label class="sim-slider">
              <div class="sim-slider-head">
                <span>Poids moyen cible à la récolte</span>
                <strong>{{ targetWeightG }} g</strong>
              </div>
              <input type="range" min="50" max="1000" step="10" [(ngModel)]="targetWeightG">
            </label>

            <label class="sim-slider">
              <div class="sim-slider-head">
                <span>Taux de survie projeté (sur effectif actuel)</span>
                <strong>{{ survivalPct }} %</strong>
              </div>
              <input type="range" min="50" max="100" step="1" [(ngModel)]="survivalPct">
            </label>

            <label class="sim-slider">
              <div class="sim-slider-head">
                <span>Prix de vente estimé / kg</span>
                <strong>{{ pricePerKg | number }}</strong>
              </div>
              <input type="range" min="1000" max="25000" step="250" [(ngModel)]="pricePerKg">
            </label>

            <label class="sim-slider">
              <div class="sim-slider-head">
                <span>Coûts additionnels à prévoir (aliment, énergie…)</span>
                <strong>{{ extraCost | number }}</strong>
              </div>
              <input type="range" min="0" max="1000000" step="10000" [(ngModel)]="extraCost">
            </label>
          </div>
        </article>

        <article class="panel detail-panel sim-results">
          <h2>Résultats projetés</h2>
          @if (financeBusy) {
            <div class="empty">Chargement des données financières du cycle…</div>
          } @else {
            <div class="sim-kpi-grid">
              <div class="sim-kpi">
                <span>Biomasse récoltable</span>
                <strong>{{ projectedBiomassKg | number:'1.0-1' }} kg</strong>
                <small>{{ projectedFishCount | number }} poissons estimés</small>
              </div>
              <div class="sim-kpi">
                <span>Chiffre d’affaires total</span>
                <strong>{{ projectedTotalRevenue | number:'1.0-0' }}</strong>
                <small>dont {{ finance?.revenus_encaisses ?? 0 | number:'1.0-0' }} déjà encaissés</small>
              </div>
              <div class="sim-kpi">
                <span>Coûts totaux estimés</span>
                <strong>{{ projectedTotalCost | number:'1.0-0' }}</strong>
                <small>dont {{ finance?.depenses_enregistrees ?? 0 | number:'1.0-0' }} déjà engagés</small>
              </div>
              <div class="sim-kpi" [class.is-positive]="projectedMargin >= 0" [class.is-negative]="projectedMargin < 0">
                <span>Marge nette projetée</span>
                <strong>{{ projectedMargin | number:'1.0-0' }}</strong>
                <small>Point mort : {{ breakEvenPricePerKg | number:'1.0-0' }} / kg</small>
              </div>
            </div>

            <div class="sim-chart">
              <h3>Comparatif Engagé vs Projeté</h3>
              <svg viewBox="0 0 440 150" role="img" aria-label="Comparaison financière engagée et projetée">
                <line x1="20" y1="20" x2="420" y2="20" class="chart-grid" />
                <line x1="20" y1="70" x2="420" y2="70" class="chart-grid" />
                <line x1="20" y1="120" x2="420" y2="120" class="chart-grid" />

                <rect x="65" [attr.y]="120 - barHeight(finance?.depenses_enregistrees ?? 0)" width="46" [attr.height]="barHeight(finance?.depenses_enregistrees ?? 0)" rx="5" class="bar-cost" />
                <text x="88" y="138" text-anchor="middle" class="chart-axis-label">Coûts engagés</text>

                <rect x="155" [attr.y]="120 - barHeight(projectedTotalCost)" width="46" [attr.height]="barHeight(projectedTotalCost)" rx="5" class="bar-cost-proj" />
                <text x="178" y="138" text-anchor="middle" class="chart-axis-label">Coûts totaux</text>

                <rect x="255" [attr.y]="120 - barHeight(finance?.revenus_encaisses ?? 0)" width="46" [attr.height]="barHeight(finance?.revenus_encaisses ?? 0)" rx="5" class="bar-revenue" />
                <text x="278" y="138" text-anchor="middle" class="chart-axis-label">Encaissé</text>

                <rect x="345" [attr.y]="120 - barHeight(projectedTotalRevenue)" width="46" [attr.height]="barHeight(projectedTotalRevenue)" rx="5" class="bar-revenue-proj" />
                <text x="368" y="138" text-anchor="middle" class="chart-axis-label">CA projeté</text>
              </svg>
            </div>
          }
        </article>
      </section>
    }
  `,
})
export class SimulateurComponent implements OnInit {
  private readonly http = inject(HttpClient);
  private readonly router = inject(Router);
  private readonly cdr = inject(ChangeDetectorRef);

  cycles: CycleOption[] = [];
  selectedCycleId: number | null = null;
  finance: CycleFinance | null = null;
  loading = true;
  financeBusy = false;
  error = '';

  targetWeightG = 350;
  survivalPct = 92;
  pricePerKg = 9500;
  extraCost = 100000;

  get selectedCycle(): CycleOption | null {
    return this.cycles.find((c) => c.id === Number(this.selectedCycleId)) ?? null;
  }

  get projectedFishCount(): number {
    if (!this.selectedCycle) return 0;
    const current = Number(this.selectedCycle.effectif_actuel ?? this.selectedCycle.effectif_depart);
    return Math.round((current * this.survivalPct) / 100);
  }

  get projectedBiomassKg(): number {
    return (this.projectedFishCount * this.targetWeightG) / 1000;
  }

  get projectedTotalRevenue(): number {
    const alreadyPaid = this.finance?.revenus_encaisses ?? 0;
    return alreadyPaid + this.projectedBiomassKg * this.pricePerKg;
  }

  get projectedTotalCost(): number {
    return (this.finance?.depenses_enregistrees ?? 0) + this.extraCost;
  }

  get projectedMargin(): number {
    return this.projectedTotalRevenue - this.projectedTotalCost;
  }

  get breakEvenPricePerKg(): number {
    if (this.projectedBiomassKg <= 0) return 0;
    const remainingCost = Math.max(0, this.projectedTotalCost - (this.finance?.revenus_encaisses ?? 0));
    return remainingCost / this.projectedBiomassKg;
  }

  barHeight(value: number): number {
    const maxVal = Math.max(
      1,
      this.projectedTotalRevenue,
      this.projectedTotalCost,
      this.finance?.revenus_encaisses ?? 0,
      this.finance?.depenses_enregistrees ?? 0,
    );
    if (value <= 0) return 3;
    return Math.max(4, Math.round((value / maxVal) * 96));
  }

  ngOnInit(): void {
    this.http.get<{ data: CycleOption[] }>('/api/cycles-elevage?per_page=100').subscribe({
      next: (res) => {
        this.cycles = res.data;
        this.loading = false;
        const firstActive = this.cycles.find((c) => c.statut === 'en_cours') ?? this.cycles[0];
        if (firstActive) {
          this.selectedCycleId = firstActive.id;
          this.loadFinance(firstActive.id);
        }
        this.cdr.markForCheck();
      },
      error: (err: HttpErrorResponse) => {
        this.loading = false;
        if (err.status === 401) void this.router.navigateByUrl('/connexion');
        else this.error = 'Impossible de charger les cycles d’élevage.';
        this.cdr.markForCheck();
      },
    });
  }

  onCycleChange(id: number): void {
    this.selectedCycleId = Number(id);
    this.loadFinance(this.selectedCycleId);
  }

  private loadFinance(cycleId: number): void {
    this.financeBusy = true;
    this.http.get<CycleFinance>(`/api/cycles-elevage/${cycleId}/finance`).subscribe({
      next: (res) => {
        this.finance = res;
        this.financeBusy = false;
        this.cdr.markForCheck();
      },
      error: (err: HttpErrorResponse) => {
        this.financeBusy = false;
        if (err.status === 403) this.error = 'Le simulateur financier est réservé aux responsables et administrateurs.';
        this.cdr.markForCheck();
      },
    });
  }
}
