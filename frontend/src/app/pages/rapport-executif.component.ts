import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { DatePipe, DecimalPipe } from '@angular/common';
import { ChangeDetectorRef, Component, OnInit, inject } from '@angular/core';
import { Router, RouterLink } from '@angular/router';
import { forkJoin, of } from 'rxjs';
import { catchError } from 'rxjs/operators';
import { AuthService } from '../core/auth.service';

type CycleRow = {
  id: number;
  bassin_id: number;
  espece_id: number;
  date_debut: string;
  date_fin: string | null;
  statut: string;
  effectif_depart: number;
  effectif_actuel: number | null;
};

type CycleReportRow = CycleRow & {
  bassin_nom: string;
  espece_nom: string;
  taux_mortalite_pourcent: number | null;
  fcr: number | null;
  revenus_encaisses: number | null;
  depenses_enregistrees: number | null;
  marge_enregistree: number | null;
};

@Component({
  selector: 'app-rapport-executif',
  imports: [DatePipe, DecimalPipe, RouterLink],
  template: `
    <section class="page-heading">
      <div>
        <p class="kicker">Dossier de synthèse</p>
        <h1>Rapport exécutif</h1>
        <p class="muted">Édité le {{ today | date:'dd/MM/yyyy à HH:mm' }} · Périmètre : {{ auth.currentUser()?.name || 'Compte connecté' }}</p>
      </div>
      <div class="heading-actions">
        <a class="button secondary" routerLink="/dashboard">Tableau de bord</a>
        <button class="button primary" type="button" (click)="printPdf()">Imprimer / Exporter PDF</button>
      </div>
    </section>

    @if (error) {
      <div class="alert" role="alert">{{ error }}</div>
    }

    @if (loading) {
      <section class="panel empty">Compilation du rapport exécutif…</section>
    } @else if (dashboard) {
      <article class="panel exec-cover">
        <div class="exec-cover-head">
          <div>
            <span class="kicker">RiziPisciculture · Bilan d’exploitation</span>
            <h2>Synthèse opérationnelle et financière</h2>
          </div>
          <span class="status-pill is-active">{{ dashboard.cycles_en_cours }} cycle(s) actif(s)</span>
        </div>

        <div class="exec-kpi-strip">
          <div><span>Exploitations</span><strong>{{ dashboard.exploitations }}</strong></div>
          <div><span>Bassins</span><strong>{{ dashboard.bassins }}</strong></div>
          <div><span>Poissons en élevage</span><strong>{{ dashboard.poissons_en_elevage | number }}</strong></div>
          <div><span>Stocks sous seuil</span><strong [class.dashboard-warning]="dashboard.aliments_sous_seuil > 0">{{ dashboard.aliments_sous_seuil }}</strong></div>
          @if (dashboard.ventes_payees !== undefined) {
            <div><span>Ventes payées</span><strong>{{ dashboard.ventes_payees | number:'1.0-0' }}</strong></div>
          }
        </div>
      </article>

      <article class="panel detail-panel">
        <h2>État hydrique des bassins</h2>
        <p class="muted">Derniers relevés d’oxygène dissous, température et pH (seuil critique O₂ &lt; 3 mg/L).</p>
        @if (basins.length) {
          <div class="table-wrap" style="margin-top: 14px">
            <table>
              <thead>
                <tr>
                  <th>Bassin</th>
                  <th>Exploitation</th>
                  <th>O₂ dissous</th>
                  <th>Température</th>
                  <th>pH</th>
                  <th>Statut sanitaire</th>
                </tr>
              </thead>
              <tbody>
                @for (b of basins; track b.id) {
                  <tr>
                    <td><strong>{{ b.nom }}</strong></td>
                    <td>{{ b.exploitation?.nom || '—' }}</td>
                    <td>{{ b.dernier_prelevement?.oxygene_mg_l ?? '—' }} mg/L</td>
                    <td>{{ b.dernier_prelevement?.temperature_c ?? '—' }} °C</td>
                    <td>{{ b.dernier_prelevement?.ph ?? '—' }}</td>
                    <td>
                      @if (b.dernier_prelevement?.alerte_critique) {
                        <span class="critical-alert">Alerte O₂ critique</span>
                      } @else if (b.dernier_prelevement) {
                        <span class="status-pill is-active">Nominal</span>
                      } @else {
                        <span class="status-pill is-neutral">Aucun relevé</span>
                      }
                    </td>
                  </tr>
                }
              </tbody>
            </table>
          </div>
        } @else {
          <div class="empty">Aucun bassin enregistré.</div>
        }
      </article>

      <article class="panel detail-panel">
        <h2>Comparatif des cycles d’élevage</h2>
        <p class="muted">Effectifs, mortalité déclarée, FCR apparent et résultats financiers enregistrés.</p>
        @if (cycleReports.length) {
          <div class="table-wrap" style="margin-top: 14px">
            <table>
              <thead>
                <tr>
                  <th>Cycle</th>
                  <th>Bassin / Espèce</th>
                  <th>Statut</th>
                  <th>Effectif</th>
                  <th>Mortalité</th>
                  <th>FCR</th>
                  @if (!auth.isAgent()) {
                    <th>Dépenses</th>
                    <th>Ventes payées</th>
                    <th>Marge</th>
                  }
                </tr>
              </thead>
              <tbody>
                @for (c of cycleReports; track c.id) {
                  <tr>
                    <td><strong>#{{ c.id }}</strong></td>
                    <td>{{ c.bassin_nom }} · {{ c.espece_nom }}</td>
                    <td>
                      <span class="status-pill" [class.is-active]="c.statut === 'en_cours'" [class.is-neutral]="c.statut === 'termine'">
                        {{ c.statut.replaceAll('_', ' ') }}
                      </span>
                    </td>
                    <td>{{ (c.effectif_actuel ?? c.effectif_depart) | number }} / {{ c.effectif_depart | number }}</td>
                    <td>{{ c.taux_mortalite_pourcent === null ? '—' : (c.taux_mortalite_pourcent | number:'1.0-1') + ' %' }}</td>
                    <td>{{ c.fcr === null ? '—' : (c.fcr | number:'1.0-2') }}</td>
                    @if (!auth.isAgent()) {
                      <td>{{ c.depenses_enregistrees === null ? '—' : (c.depenses_enregistrees | number:'1.0-0') }}</td>
                      <td>{{ c.revenus_encaisses === null ? '—' : (c.revenus_encaisses | number:'1.0-0') }}</td>
                      <td><strong>{{ c.marge_enregistree === null ? '—' : (c.marge_enregistree | number:'1.0-0') }}</strong></td>
                    }
                  </tr>
                }
              </tbody>
            </table>
          </div>
        } @else {
          <div class="empty">Aucun cycle enregistré.</div>
        }
        <p class="muted finance-note" style="margin-top: 14px">
          Note méthodologique : le FCR affiché est un FCR apparent opérationnel calculé sur les cycles clôturés disposant des pesées requises.
          Les marges financières reflètent uniquement les distributions d’aliments, dépenses et ventes payées saisies dans l’application.
        </p>
      </article>
    }
  `,
})
export class RapportExecutifComponent implements OnInit {
  private readonly http = inject(HttpClient);
  private readonly router = inject(Router);
  private readonly cdr = inject(ChangeDetectorRef);
  protected readonly auth = inject(AuthService);

  today = new Date();
  loading = true;
  error = '';
  dashboard: any = null;
  basins: any[] = [];
  cycleReports: CycleReportRow[] = [];

  ngOnInit(): void {
    forkJoin({
      dashboard: this.http.get<any>('/api/dashboard'),
      pilotage: this.http.get<{ data: any[] }>('/api/pilotage-bassins'),
      cycles: this.http.get<{ data: CycleRow[] }>('/api/cycles-elevage?per_page=10'),
      especes: this.http.get<{ data: { id: number; nom_commun: string }[] }>('/api/especes?per_page=100'),
    }).subscribe({
      next: ({ dashboard, pilotage, cycles, especes }) => {
        this.dashboard = dashboard;
        this.basins = pilotage.data;
        const basinNames = Object.fromEntries(this.basins.map((b) => [b.id, b.nom]));
        const speciesNames = Object.fromEntries(especes.data.map((e) => [e.id, e.nom_commun]));

        if (!cycles.data.length) {
          this.loading = false;
          this.cdr.markForCheck();
          return;
        }

        const detailRequests = cycles.data.map((cycle) =>
          forkJoin({
            perf: this.http.get<any>(`/api/cycles-elevage/${cycle.id}/performance`).pipe(catchError(() => of(null))),
            fcr: this.http.get<any>(`/api/cycles-elevage/${cycle.id}/fcr`).pipe(catchError(() => of(null))),
            finance: this.auth.isAgent()
              ? of(null)
              : this.http.get<any>(`/api/cycles-elevage/${cycle.id}/finance`).pipe(catchError(() => of(null))),
          }),
        );

        forkJoin(detailRequests).subscribe({
          next: (details) => {
            this.cycleReports = cycles.data.map((cycle, index) => ({
              ...cycle,
              bassin_nom: basinNames[cycle.bassin_id] ?? `Bassin #${cycle.bassin_id}`,
              espece_nom: speciesNames[cycle.espece_id] ?? `Espèce #${cycle.espece_id}`,
              taux_mortalite_pourcent: details[index].perf?.taux_mortalite_pourcent ?? null,
              fcr: details[index].fcr?.disponible ? details[index].fcr.fcr : null,
              revenus_encaisses: details[index].finance?.revenus_encaisses ?? null,
              depenses_enregistrees: details[index].finance?.depenses_enregistrees ?? null,
              marge_enregistree: details[index].finance?.marge_enregistree ?? null,
            }));
            this.loading = false;
            this.cdr.markForCheck();
          },
          error: () => {
            this.loading = false;
            this.cdr.markForCheck();
          },
        });
      },
      error: (err: HttpErrorResponse) => {
        this.loading = false;
        if (err.status === 401) void this.router.navigateByUrl('/connexion');
        else this.error = 'Impossible de compiler le rapport exécutif.';
        this.cdr.markForCheck();
      },
    });
  }

  printPdf(): void {
    window.print();
  }
}
