import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { ChangeDetectorRef, Component, OnInit, inject } from '@angular/core';
import { FormControl, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { DecimalPipe } from '@angular/common';
import { AuthService } from '../core/auth.service';
import { Resource, Field, resourceBySlug } from '../core/resource-config';

type Row = Record<string, any> & { id: number };
type Page<T> = { data: T[]; total: number; current_page?: number; last_page?: number; from?: number | null; to?: number | null };
type OxygenSample = { id: number; date_prelevement: string; oxygene_mg_l: string | number | null };
type CycleTraceability = {
  cycle_id: number;
  bassin: string;
  espece: string;
  date_debut: string;
  effectif_depart: number;
  recoltes: { id: number; date_recolte: string; type: string; quantite_kg: number; nombre_poissons: number | null; ventes: { id: number; date_vente: string; client_nom: string; quantite_kg: number; montant_total: number; statut: string; numero_facture: string | null }[] }[];
  certificat?: { sha256: string; key_id: string; algorithm: string; scelle_at: string; legacy: boolean } | null;
};
type CertificateVerification = { valid: boolean; algorithm: string; sha256_actuel: string | null; sha256_scelle: string; scelle_at: string | null };
type CycleFcr = { cycle_id: number; fcr: number | null; aliment_distribue_kg: number; gain_biomasse_kg: number | null; disponible: boolean; raisons_indisponibilite: string[] };
type CyclePerformance = { effectif_depart: number; mortalites_declarees: number; taux_mortalite_pourcent: number | null };

abstract class ResourcePage {
  protected readonly http = inject(HttpClient);
  protected readonly route = inject(ActivatedRoute);
  protected readonly router = inject(Router);
  protected readonly cdr = inject(ChangeDetectorRef);
  protected readonly auth = inject(AuthService);
  resource: Resource | undefined;
  error = '';

  protected loadResource(): boolean {
    this.resource = resourceBySlug(this.route.snapshot.paramMap.get('resource') ?? '');
    if (this.resource) return true;
    void this.router.navigateByUrl('/exploitations');
    return false;
  }

  protected requestError(error: HttpErrorResponse, fallback: string): void {
    if (error.status === 401) void this.router.navigateByUrl('/connexion');
    else if (error.status === 404) void this.router.navigateByUrl('/exploitations');
    else if (error.status === 409) this.error = error.error?.message ?? fallback;
    else if (error.status === 422) this.error = Object.values(error.error?.errors ?? {}).flat().join(' ') || error.error?.message || fallback;
    else this.error = fallback;
    this.cdr.markForCheck();
  }
}

@Component({
  selector: 'app-resource-list',
  imports: [RouterLink],
  template: `
    @if (resource) {
      <section class="page-heading">
        <div>
          <p class="kicker">Gestion de l’exploitation</p>
          <h1>{{ resource.title }}</h1>
          <p class="muted">Consultez et gérez vos {{ resource.title.toLowerCase() }}.</p>
        </div>
        @if (auth.canCreateResource(resource.slug)) {
          <a class="button primary" [routerLink]="['/gestion', resource.slug, 'nouveau']">Ajouter</a>
        }
      </section>

      @if (error) {
        <div class="alert" role="alert">{{ error }}</div>
      }

      @if (resource.slug === 'aliments' && lowStockRows.length) {
        <div class="alert stock-alert" role="status" aria-live="polite">
          <strong>{{ lowStockRows.length }} aliment{{ lowStockRows.length === 1 ? '' : 's' }} sous le seuil sur cette page</strong>
          <ul>
            @for (item of lowStockRows; track item.id) {
              <li>
                <a [routerLink]="['/gestion', resource.slug, item.id]">{{ item['nom'] }}</a> :
                {{ item['stock_actuel'] }} {{ item['unite'] }} disponible{{ Number(item['stock_actuel']) === 1 ? '' : 's' }}
                (seuil : {{ item['stock_minimum'] }} {{ item['unite'] }})
              </li>
            }
          </ul>
        </div>
      }

      <section class="panel">
        <div class="panel-head">
          <div>
            <h2>{{ resource.title }}</h2>
            <p>{{ total }} élément{{ total === 1 ? '' : 's' }} enregistré{{ total === 1 ? '' : 's' }}</p>
          </div>
        </div>

        <form class="list-search" (submit)="applySearch($event)">
          <label class="field" for="resource-search">
            <span>Rechercher dans {{ resource.title.toLowerCase() }}</span>
            <input id="resource-search" type="search" maxlength="100" [value]="searchDraft" (input)="searchDraft = $any($event.target).value" placeholder="Nom, date, notes…">
          </label>
          <button class="button primary" type="submit">Rechercher</button>
          @if (search) {
            <button class="button secondary" type="button" (click)="clearSearch()">Effacer</button>
          }
        </form>

        @if (resource.slug === 'cycles-elevage') {
          <div class="cycle-filters">
            <label class="field">
              <span>Exploitation</span>
              <select [value]="selectedExploitation" (change)="filterExploitation($any($event.target).value)">
                <option value="">Toutes les exploitations</option>
                @for (item of exploitations; track item.id) {
                  <option [value]="item.id">{{ item['nom'] }}</option>
                }
              </select>
            </label>
            <label class="field">
              <span>Bassin</span>
              <select [value]="selectedBassin" (change)="filterBassin($any($event.target).value)">
                <option value="">Tous les bassins</option>
                @for (item of filteredBassins; track item.id) {
                  <option [value]="item.id">{{ item['nom'] }}</option>
                }
              </select>
            </label>
          </div>
        }

        @if (busy) {
          <div class="empty">Chargement…</div>
        } @else if (!rows.length) {
          <div class="empty">
            <span class="empty-icon" aria-hidden="true">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>
            </span>
            <h3>Aucun élément enregistré</h3>
            <p>Ajoutez votre premier élément pour commencer le suivi.</p>
            @if (auth.canCreateResource(resource.slug)) {
              <a class="button primary" [routerLink]="['/gestion', resource.slug, 'nouveau']">Ajouter</a>
            }
          </div>
        } @else {
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  @for (key of resource.columns; track key) {
                    <th>{{ label(key) }}</th>
                  }
                  @if (!auth.isAgent()) {
                    <th>Actions</th>
                  }
                </tr>
              </thead>
              <tbody>
                @for (row of rows; track row.id) {
                  <tr>
                    @for (key of resource.columns; track key) {
                      <td>
                        @if (key === 'alerte_qualite_eau' && row[key]) {
                          <span class="critical-alert">{{ row[key] }}</span>
                        } @else if (key === 'statut' || key === 'actif') {
                          <a [routerLink]="['/gestion', resource.slug, row.id]" style="text-decoration:none">
                            <span [class]="'status-pill ' + statusClass(key, row[key])">{{ value(key, row[key]) }}</span>
                          </a>
                        } @else {
                          <a class="name-link" [routerLink]="['/gestion', resource.slug, row.id]">{{ value(key, row[key]) }}</a>
                        }
                      </td>
                    }
                    @if (!auth.isAgent()) {
                      <td><a class="action-link" [routerLink]="['/gestion', resource.slug, row.id, 'modifier']">Modifier</a></td>
                    }
                  </tr>
                }
              </tbody>
            </table>
          </div>

          @if (total > perPage) {
            <nav class="pagination" aria-label="Pagination des résultats">
              <span>Résultats {{ resultFrom }}–{{ resultTo }} sur {{ total }} · page {{ currentPage }} sur {{ lastPage }}</span>
              <div>
                <button class="button secondary" type="button" [disabled]="currentPage <= 1 || busy" (click)="changePage(currentPage - 1)">Précédent</button>
                <button class="button secondary" type="button" [disabled]="currentPage >= lastPage || busy" (click)="changePage(currentPage + 1)">Suivant</button>
              </div>
            </nav>
          }
        }
      </section>
    }
  `,
})
export class ResourceListComponent extends ResourcePage implements OnInit {
  rows: Row[] = []; total = 0; currentPage = 1; lastPage = 1; perPage = 15; busy = true;
  searchDraft = ''; search = '';
  exploitations: Row[] = []; bassins: Row[] = []; lookups: Record<string, Record<string, string>> = {};
  selectedExploitation = ''; selectedBassin = '';
  get filteredBassins(): Row[] { return this.selectedExploitation ? this.bassins.filter(row => String(row['exploitation_id']) === this.selectedExploitation) : this.bassins; }
  get lowStockRows(): Row[] { return this.rows.filter(row => Number(row['stock_actuel']) <= Number(row['stock_minimum'])); }
  get resultFrom(): number { return this.total === 0 ? 0 : (this.currentPage - 1) * this.perPage + 1; }
  get resultTo(): number { return Math.min(this.currentPage * this.perPage, this.total); }
  Number(value: unknown): number { return Number(value); }

  ngOnInit(): void {
    this.route.paramMap.subscribe(params => {
      this.resource = resourceBySlug(params.get('resource') ?? '');
      if (!this.resource) {
        void this.router.navigateByUrl('/exploitations');
        return;
      }
      this.rows = [];
      this.total = 0;
      this.currentPage = 1;
      this.lastPage = 1;
      this.searchDraft = '';
      this.search = '';
      this.selectedExploitation = '';
      this.selectedBassin = '';
      this.error = '';
      if (this.resource.slug === 'cycles-elevage') this.loadCycleLookups();
      this.loadRows();
    });
  }

  loadRows(): void {
    if (!this.resource) return;
    const params = [`per_page=${this.perPage}`, `page=${this.currentPage}`];
    if (this.search) params.push(`search=${encodeURIComponent(this.search)}`);
    if (this.resource.slug === 'cycles-elevage') {
      if (this.selectedExploitation) params.push(`exploitation_id=${this.selectedExploitation}`);
      if (this.selectedBassin) params.push(`bassin_id=${this.selectedBassin}`);
    }
    this.busy = true;
    this.http.get<Page<Row>>(`/api/${this.resource.endpoint}?${params.join('&')}`).subscribe({
      next: page => {
        this.rows = page.data;
        this.total = page.total;
        this.currentPage = page.current_page ?? this.currentPage;
        this.lastPage = page.last_page ?? 1;
        this.busy = false;
        this.cdr.markForCheck();
      },
      error: e => { this.busy = false; this.requestError(e, 'Impossible de charger ces éléments.'); },
    });
  }

  loadCycleLookups(): void {
    this.http.get<Page<Row>>('/api/exploitations?per_page=100').subscribe({ next: page => { this.exploitations = page.data; this.cdr.markForCheck(); }, error: e => this.requestError(e, 'Impossible de charger les exploitations.') });
    this.http.get<Page<Row>>('/api/bassins?per_page=100').subscribe({ next: page => { this.bassins = page.data; this.lookups['bassin_id'] = Object.fromEntries(page.data.map(row => [row.id, String(row['nom'])])); this.cdr.markForCheck(); }, error: e => this.requestError(e, 'Impossible de charger les bassins.') });
    this.http.get<Page<Row>>('/api/especes?per_page=100').subscribe({ next: page => { this.lookups['espece_id'] = Object.fromEntries(page.data.map(row => [row.id, String(row['nom_commun'])])); this.cdr.markForCheck(); }, error: e => this.requestError(e, 'Impossible de charger les espèces.') });
  }

  changePage(page: number): void { if (page < 1 || page > this.lastPage || page === this.currentPage) return; this.currentPage = page; this.loadRows(); }
  applySearch(event: Event): void { event.preventDefault(); this.search = this.searchDraft.trim(); this.currentPage = 1; this.loadRows(); }
  clearSearch(): void { this.searchDraft = ''; this.search = ''; this.currentPage = 1; this.loadRows(); }
  filterExploitation(value: string): void { this.selectedExploitation = value; this.selectedBassin = ''; this.currentPage = 1; this.loadRows(); }
  filterBassin(value: string): void { this.selectedBassin = value; this.currentPage = 1; this.loadRows(); }
  label(key: string): string { return this.resource?.fields.find(f => f.key === key)?.label ?? (key === 'statut' ? 'Statut' : key === 'alerte_qualite_eau' ? 'Alerte' : key); }
  value(key: string, value: unknown): string { if (value === null || value === undefined || value === '') return '—'; if (key === 'actif' || key === 'avec_arret_recolte') return value ? 'Oui' : 'Non'; return this.lookups[key]?.[String(value)] ?? String(value).replaceAll('_', ' '); }

  statusClass(key: string, value: unknown): string {
    if (key === 'actif') return value ? 'is-active' : 'is-neutral';
    const str = String(value);
    if (str === 'en_cours' || str === 'payee') return 'is-active';
    if (str === 'en_attente') return 'is-pending';
    if (str === 'annulee' || str === 'annule') return 'is-danger';
    return 'is-neutral';
  }
}

@Component({
  selector: 'app-resource-form',
  imports: [ReactiveFormsModule, RouterLink],
  template: `
    @if (resource) {
      <a class="back-link" [routerLink]="['/gestion', resource.slug]">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        Retour à {{ resource.title.toLowerCase() }}
      </a>

      <section class="page-heading compact">
        <div>
          <p class="kicker">Gestion des données</p>
          <h1>{{ resource.slug === 'cycles-elevage' && !editing ? 'Ouvrir un cycle d’élevage' : (editing ? 'Modifier' : 'Nouveau / nouvelle') + ' ' + resource.singular }}</h1>
          <p class="muted">Renseignez les informations ci-dessous.</p>
        </div>
      </section>

      <section class="panel form-panel">
        @if (error) {
          <div class="alert" role="alert">{{ error }}</div>
        }
        @if (busy) {
          <div class="empty">Chargement…</div>
        } @else {
          <form [formGroup]="form" (ngSubmit)="save()">
            <div class="form-grid">
              @for (field of resource.fields; track field.key) {
                <label class="field" [class.span-2]="field.wide">
                  <span>{{ field.label }} @if (field.required) { <span class="required">*</span> }</span>
                  @switch (field.type) {
                    @case ('textarea') {
                      <textarea [formControlName]="field.key" rows="3" [disabled]="editing && !!field.immutableOnUpdate"></textarea>
                    }
                    @case ('select') {
                      <select [formControlName]="field.key" [disabled]="editing && !!field.immutableOnUpdate">
                        <option value="">— Sélectionner —</option>
                        @for (choice of choices(field); track choice.value) {
                          <option [value]="choice.value">{{ choice.label }}</option>
                        }
                      </select>
                    }
                    @case ('checkbox') {
                      <input type="checkbox" [formControlName]="field.key" class="checkbox-input" [disabled]="editing && !!field.immutableOnUpdate">
                    }
                    @default {
                      <input [type]="field.type || 'text'" [formControlName]="field.key" [required]="field.required || false" [step]="field.type === 'number' ? 'any' : null" [disabled]="editing && !!field.immutableOnUpdate">
                    }
                  }
                  @if (form.controls[field.key].touched && form.controls[field.key].invalid) {
                    <small class="validation-hint">Ce champ est obligatoire ou invalide.</small>
                  }
                </label>
              }
            </div>
            <div class="form-actions">
              <a class="button secondary" [routerLink]="['/gestion', resource.slug]">Annuler</a>
              <button class="button primary" type="submit" [disabled]="saving">{{ saving ? 'Enregistrement…' : 'Enregistrer' }}</button>
            </div>
          </form>
        }
      </section>
    }
  `,
})
export class ResourceFormComponent extends ResourcePage implements OnInit {
  form = new FormGroup<Record<string, FormControl<any>>>({});
  options: Record<string, Row[]> = {}; id: number | null = null; editing = false; busy = false; saving = false;

  ngOnInit(): void {
    this.route.paramMap.subscribe(() => this.loadFormForRoute());
  }

  private loadFormForRoute(): void {
    if (!this.loadResource()) return;
    const rawId = this.route.snapshot.paramMap.get('id'); this.id = rawId ? Number(rawId) : null; this.editing = this.id !== null; this.busy = this.editing;
    this.error = '';
    this.saving = false;
    this.options = {};
    this.form = new FormGroup<Record<string, FormControl<any>>>({});
    for (const field of this.resource!.fields) {
      const validators = field.required ? [Validators.required] : [];
      const queryValue = !this.id ? this.route.snapshot.queryParamMap.get(field.key) : null;
      const initialValue = field.type === 'checkbox' ? false : (queryValue ?? field.defaultValue ?? '');
      this.form.addControl(field.key, new FormControl(initialValue, validators));
      if (field.source && !this.options[field.source]) {
        this.http.get<Page<Row>>(`/api/${field.source}?per_page=100${field.sourceQuery ?? ''}`).subscribe({
          next: page => { this.options[field.source!] = page.data; this.cdr.markForCheck(); },
          error: e => this.requestError(e, 'Impossible de charger les choix de formulaire.'),
        });
      }
    }
    if (this.id) {
      this.http.get<Row>(`/api/${this.resource!.endpoint}/${this.id}`).subscribe({
        next: row => {
          for (const field of this.resource!.fields) {
            let value = row[field.key] ?? (field.type === 'checkbox' ? false : '');
            if (field.type === 'datetime-local' && value) value = String(value).slice(0, 16);
            this.form.controls[field.key].setValue(value);
          }
          this.busy = false;
          this.cdr.markForCheck();
        },
        error: e => { this.busy = false; this.requestError(e, 'Impossible de charger cet élément.'); },
      });
    }
  }

  choices(field: Field): { value: string; label: string }[] {
    if (field.options) return field.options.map(value => ({ value, label: value.replaceAll('_', ' ') }));
    return (this.options[field.source ?? ''] ?? []).map(row => ({ value: String(row.id), label: field.display === 'id' ? `Cycle #${row.id}` : String(row[field.display ?? 'nom'] ?? `#${row.id}`) }));
  }

  save(): void {
    this.form.markAllAsTouched(); if (this.form.invalid || this.saving) return;
    const payload: Record<string, unknown> = {};
    for (const field of this.resource!.fields) {
      if (this.editing && field.immutableOnUpdate) continue;
      const value = this.form.controls[field.key].value;
      payload[field.key] = field.type === 'number'
        ? (value === '' ? null : Number(value))
        : field.type === 'select'
          ? (value === '' ? null : field.source ? Number(value) : value)
          : value === '' ? null : value;
    }
    this.saving = true;
    const endpoint = `/api/${this.resource!.endpoint}`;
    const request = this.id ? this.http.put<Row>(`${endpoint}/${this.id}`, payload) : this.http.post<Row>(endpoint, payload);
    request.subscribe({
      next: row => void this.router.navigate(['/gestion', this.resource!.slug, row.id]),
      error: e => { this.saving = false; this.requestError(e, e.status === 422 ? 'Vérifiez les champs obligatoires et les valeurs saisies.' : 'Enregistrement impossible. Réessayez.'); },
    });
  }
}

@Component({
  selector: 'app-resource-detail',
  imports: [RouterLink, DecimalPipe],
  template: `
    @if (resource) {
      <a class="back-link" [routerLink]="['/gestion', resource.slug]">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        Retour à {{ resource.title.toLowerCase() }}
      </a>

      @if (error) {
        <div class="alert" role="alert">{{ error }}</div>
      }

      @if (busy) {
        <section class="panel empty">Chargement…</section>
      } @else if (row) {
        <section class="page-heading compact">
          <div>
            <p class="kicker">Fiche détaillée</p>
            <h1>{{ resource.singular }} #{{ row.id }}</h1>
          </div>
          <div class="heading-actions">
            @if (resource.slug === 'cycles-elevage') {
              <a class="button secondary" [href]="'/api/cycles-elevage/' + row.id + '/rapport.csv'">Exporter CSV</a>
              <button class="button secondary" type="button" (click)="printReport()">Imprimer / PDF</button>
            }
            @if (resource.slug === 'aliments' && auth.canManage()) {
              <button class="button primary" type="button" (click)="openRestockForm()">Restocker</button>
            }
            @if (!auth.isAgent()) {
              <a class="button secondary" [routerLink]="['/gestion', resource.slug, row.id, 'modifier']">Modifier</a>
              <button class="button danger-outline" type="button" [disabled]="deleting" (click)="remove()">{{ deleting ? 'Suppression…' : 'Supprimer' }}</button>
            }
          </div>
        </section>

        @if (resource.slug === 'aliments' && restockOpen) {
          <section class="panel detail-panel" aria-labelledby="restock-heading">
            <div class="panel-head" style="padding: 0 0 16px">
              <div>
                <h2 id="restock-heading">Réapprovisionner {{ row['nom'] }}</h2>
                <p>Stock actuel : {{ row['stock_actuel'] }} {{ row['unite'] }}.</p>
              </div>
            </div>
            @if (restockError) {
              <div class="alert" role="alert">{{ restockError }}</div>
            }
            <form (submit)="submitRestock($event)">
              <div class="form-grid">
                <label class="field">
                  <span>Quantité à ajouter ({{ row['unite'] }})</span>
                  <input type="number" min="0.01" step="0.01" required [value]="restockQuantity" (input)="restockQuantity = $any($event.target).value">
                </label>
                <label class="field">
                  <span>Note (facultative)</span>
                  <input type="text" maxlength="255" [value]="restockDescription" (input)="restockDescription = $any($event.target).value">
                </label>
              </div>
              <p class="muted finance-note">Le coût sera comptabilisé au cycle lors de la distribution, pas à l’achat du stock.</p>
              <div class="form-actions">
                <button class="button secondary" type="button" [disabled]="restocking" (click)="cancelRestock()">Annuler</button>
                <button class="button primary" type="submit" [disabled]="restocking">{{ restocking ? 'Réapprovisionnement…' : 'Ajouter au stock' }}</button>
              </div>
            </form>
          </section>
        }

        @if (resource.slug === 'cycles-elevage') {
          <section class="panel detail-panel cycle-hero-panel">
            <div class="cycle-hero-grid">
              <div>
                <span class="muted">Statut</span>
                <div>
                  <span class="status-pill" [class.is-active]="row['statut'] === 'en_cours'" [class.is-danger]="row['statut'] === 'annule'" [class.is-neutral]="row['statut'] === 'termine'">
                    {{ row['statut'].replaceAll('_', ' ') }}
                  </span>
                </div>
              </div>
              <div>
                <span class="muted">Bassin</span>
                <strong>{{ labels['bassin_id']?.[row['bassin_id']] ?? ('#' + row['bassin_id']) }}</strong>
              </div>
              <div>
                <span class="muted">Espèce</span>
                <strong>{{ labels['espece_id']?.[row['espece_id']] ?? ('#' + row['espece_id']) }}</strong>
              </div>
              <div>
                <span class="muted">Durée</span>
                <strong>{{ cycleDays }} jour{{ cycleDays === 1 ? '' : 's' }}</strong>
              </div>
              <div>
                <span class="muted">Effectif actuel / départ</span>
                <strong>{{ (row['effectif_actuel'] ?? row['effectif_depart']) | number }} / {{ row['effectif_depart'] | number }}</strong>
                <div class="survival-track" aria-hidden="true"><span [style.width.%]="survivalPercent"></span></div>
              </div>
            </div>
            @if (row['statut'] === 'en_cours') {
              <div class="quick-actions-bar" aria-label="Actions rapides du cycle">
                <a class="button primary" [routerLink]="['/gestion/distributions-aliment/nouveau']" [queryParams]="{ cycle_elevage_id: row.id }">Distribuer aliment</a>
                <a class="button secondary" [routerLink]="['/gestion/mortalites/nouveau']" [queryParams]="{ cycle_elevage_id: row.id }">Déclarer mortalité</a>
                @if (!auth.isAgent()) {
                  <a class="button secondary" [routerLink]="['/gestion/depenses-cycle/nouveau']" [queryParams]="{ cycle_elevage_id: row.id }">Ajouter dépense</a>
                }
                <a class="button secondary" [routerLink]="['/gestion/recoltes/nouveau']" [queryParams]="{ cycle_elevage_id: row.id }">Enregistrer récolte</a>
                <a class="button secondary" [routerLink]="['/gestion/prelevements-eau/nouveau']" [queryParams]="{ bassin_id: row['bassin_id'], cycle_elevage_id: row.id }">Relever l’eau</a>
              </div>
            }
          </section>

          <section class="panel consumption-panel">
            <div class="panel-head">
              <div>
                <h2>Consommation d’aliments</h2>
                <p>Quantités et coûts enregistrés pour ce cycle.</p>
              </div>
            </div>
            @if (consumptionBusy) {
              <div class="empty">Calcul de la consommation…</div>
            } @else if (consumption) {
              <div class="consumption-summary">
                <div><span>Quantité totale</span><strong>{{ consumption.quantite_totale_kg | number:'1.0-2' }} kg</strong></div>
                <div><span>Coût total</span><strong>{{ consumption.montant_total | number:'1.0-2' }}</strong></div>
                <div><span>Distributions</span><strong>{{ consumption.nombre_distributions }}</strong></div>
              </div>
              @if (consumption.aliments.length) {
                <div class="table-wrap">
                  <table>
                    <thead><tr><th>Aliment</th><th>Quantité distribuée</th><th>Coût</th><th>Distributions</th><th>Dernière distribution</th></tr></thead>
                    <tbody>
                      @for (feed of consumption.aliments; track feed.aliment_id) {
                        <tr><td>{{ feed.aliment_nom }}</td><td>{{ feed.quantite_totale_kg | number:'1.0-2' }} kg</td><td>{{ feed.montant_total | number:'1.0-2' }}</td><td>{{ feed.nombre_distributions }}</td><td>{{ feed.derniere_distribution }}</td></tr>
                      }
                    </tbody>
                  </table>
                </div>
              }
            }
          </section>

          <section class="panel detail-panel finance-panel">
            <h2>Finances enregistrées du cycle</h2>
            @if (financeBusy) {
              <div class="empty">Calcul des indicateurs financiers…</div>
            } @else if (finance) {
              <div class="consumption-summary">
                <div><span>Ventes encaissées</span><strong>{{ finance.revenus_encaisses | number:'1.0-2' }}</strong></div>
                <div><span>Aliments</span><strong>{{ finance.depenses_alimentaires | number:'1.0-2' }}</strong></div>
                <div><span>Autres dépenses</span><strong>{{ finance.autres_depenses | number:'1.0-2' }}</strong></div>
                <div><span>Marge enregistrée</span><strong>{{ finance.marge_enregistree | number:'1.0-2' }}</strong></div>
                <div><span>Coût enregistré / kg récolté</span><strong>{{ finance.cout_enregistre_par_kg_recolte === null ? '—' : (finance.cout_enregistre_par_kg_recolte | number:'1.0-2') }}</strong></div>
              </div>
              <p class="muted finance-note">Le coût par kg divise les dépenses saisies (aliment et autres dépenses) par les kg récoltés. Les coûts non saisis ne sont pas inclus ; ce n’est pas un coût complet.</p>
            }
          </section>

          <section class="panel detail-panel">
            <h2>Mortalité cumulée</h2>
            @if (performanceBusy) {
              <div class="empty">Calcul du taux de mortalité…</div>
            } @else if (performance) {
              <div class="consumption-summary">
                <div><span>Poissons au départ</span><strong>{{ performance.effectif_depart }}</strong></div>
                <div><span>Mortalités déclarées</span><strong>{{ performance.mortalites_declarees }}</strong></div>
                <div><span>Taux de mortalité</span><strong>{{ performance.taux_mortalite_pourcent === null ? '—' : (performance.taux_mortalite_pourcent | number:'1.0-2') + '%' }}</strong></div>
              </div>
              <p class="muted finance-note">Calcul : mortalités déclarées cumulées ÷ effectif initial. Le taux dépend de l’exhaustivité des déclarations.</p>
            }
          </section>

          <section class="panel detail-panel fcr-panel">
            <h2>Indice de conversion alimentaire (FCR)</h2>
            @if (fcrBusy) {
              <div class="empty">Calcul du FCR…</div>
            } @else if (fcr?.disponible) {
              <div class="fcr-value">{{ fcr!.fcr | number:'1.0-3' }}</div>
              <p class="muted">{{ fcr!.aliment_distribue_kg | number:'1.0-2' }} kg d’aliment ÷ {{ fcr!.gain_biomasse_kg | number:'1.0-3' }} kg de gain de biomasse.</p>
            } @else if (fcr) {
              <p class="muted">FCR indisponible : complétez les poids requis.</p>
              <ul class="fcr-missing">
                @for (reason of fcr.raisons_indisponibilite; track reason) {
                  <li>{{ reason }}</li>
                }
              </ul>
            }
            <p class="muted finance-note">Calcul : (biomasse récoltée + biomasse morte mesurée + biomasse finale restante − biomasse initiale) ; seuls les cycles clôturés avec les poids requis donnent un résultat.</p>
          </section>

          <section class="panel detail-panel traceability-panel">
            <h2>Traçabilité alevins → récoltes → ventes</h2>
            @if (traceabilityBusy) {
              <div class="empty">Chargement de la traçabilité…</div>
            } @else if (traceability) {
              <p class="muted">{{ traceability.effectif_depart }} alevins de {{ traceability.espece }} introduits dans « {{ traceability.bassin }} » le {{ traceability.date_debut }}.</p>
              @if (traceability.recoltes.length) {
                <div class="table-wrap">
                  <table>
                    <thead><tr><th>Récolte</th><th>Quantité</th><th>Poissons</th><th>Ventes liées</th></tr></thead>
                    <tbody>
                      @for (harvest of traceability.recoltes; track harvest.id) {
                        <tr>
                          <td><a class="action-link" [routerLink]="['/gestion', 'recoltes', harvest.id]">#{{ harvest.id }} · {{ harvest.date_recolte }} · {{ harvest.type }}</a></td>
                          <td>{{ harvest.quantite_kg | number:'1.0-2' }} kg</td>
                          <td>{{ harvest.nombre_poissons ?? '—' }}</td>
                          <td>
                            <div class="traceability-sales">
                              @for (sale of harvest.ventes; track sale.id) {
                                <a class="action-link" [routerLink]="['/gestion', 'ventes', sale.id]">Vente #{{ sale.id }} · {{ sale.quantite_kg | number:'1.0-2' }} kg · {{ sale.statut }}</a>
                              }
                              @if (!harvest.ventes.length) {
                                <span class="muted">Aucune vente enregistrée</span>
                              }
                            </div>
                          </td>
                        </tr>
                      }
                    </tbody>
                  </table>
                </div>
              } @else {
                <div class="empty">Aucune récolte enregistrée pour ce cycle.</div>
              }

              <div class="crypto-seal-box">
                <div class="crypto-seal-head">
                  <div>
                    <strong>Certificat d’intégrité cryptographique (Python)</strong>
                    <p class="muted">Snapshot de traçabilité chiffré et authentifié avec AES-256-GCM.</p>
                  </div>
                  <div class="heading-actions">
                    <button class="button secondary" type="button" [disabled]="sealing" (click)="sealCertificate()">
                      {{ sealing ? 'Scellement…' : (traceability.certificat ? 'Re-sceller' : 'Sceller la traçabilité') }}
                    </button>
                    @if (traceability.certificat && !traceability.certificat.legacy) {
                      <button class="button primary" type="button" [disabled]="verifying" (click)="verifyCertificate()">
                        {{ verifying ? 'Vérification…' : 'Vérifier l’intégrité' }}
                      </button>
                    }
                  </div>
                </div>
                @if (traceability.certificat; as cert) {
                  <div class="crypto-meta">
                    <div><span>Algorithme</span><strong>{{ cert.algorithm }}</strong></div>
                    <div><span>Empreinte SHA-256</span><code>{{ cert.sha256 }}</code></div>
                    <div><span>Scellé le</span><strong>{{ cert.scelle_at }}</strong></div>
                  </div>
                  @if (cert.legacy) {
                    <p class="muted finance-note">Ancien certificat HMAC : rescellez la traçabilité pour passer au format AES-256-GCM.</p>
                  }
                }
                @if (certVerification; as check) {
                  <div class="alert" [class.stock-alert]="check.valid" role="status" style="margin-top: 12px">
                    @if (check.valid) {
                      <strong>Intégrité vérifiée :</strong> aucune modification détectée depuis le scellement.
                    } @else {
                      <strong>Alerte d’intégrité :</strong> les données de traçabilité ont été modifiées depuis le scellement (empreinte actuelle : {{ check.sha256_actuel }}).
                    }
                  </div>
                }
                @if (certError) {
                  <div class="alert" role="alert" style="margin-top: 12px">{{ certError }}</div>
                }
              </div>
            }
          </section>

          <section class="panel detail-panel">
            <h2>Cycle {{ row['statut'] === 'en_cours' ? 'en cours' : row['statut'] === 'termine' ? 'terminé' : 'annulé' }}</h2>
            <p class="muted">Début : {{ row['date_debut'] }} · Fin : {{ row['date_fin'] || 'En cours' }} · Effectif actuel : {{ row['effectif_actuel'] ?? 'Non renseigné' }}</p>
            @if (row['statut'] === 'en_cours') {
              <form class="form-actions" (submit)="closeCycle($event)">
                <label class="field">
                  <span>Date de fermeture</span>
                  <input type="date" required [value]="closeDate" (input)="closeDate = $any($event.target).value">
                </label>
                <label class="field">
                  <span>Poids moyen final des poissons restants (g, facultatif)</span>
                  <input type="number" min="0" step="any" [value]="closeWeight" (input)="closeWeight = $any($event.target).value">
                </label>
                <button class="button primary" type="submit" [disabled]="closing">{{ closing ? 'Fermeture…' : 'Fermer le cycle' }}</button>
              </form>
            }
          </section>
        }

        @if (resource.slug === 'bassins') {
          <section class="panel detail-panel">
            <div class="panel-head" style="padding: 0 0 12px">
              <div>
                <h2>Cycle d’élevage actif</h2>
                <p class="muted">Un seul cycle en cours est autorisé par bassin.</p>
              </div>
              <div class="heading-actions">
                <a class="button secondary" [routerLink]="['/gestion/prelevements-eau/nouveau']" [queryParams]="{ bassin_id: row.id }">Relever l’eau</a>
                @if (!activeBasinCycle && !auth.isAgent()) {
                  <a class="button primary" [routerLink]="['/gestion/cycles-elevage/nouveau']" [queryParams]="{ bassin_id: row.id }">Ouvrir un cycle</a>
                }
              </div>
            </div>
            @if (basinCyclesBusy) {
              <div class="empty">Chargement du cycle actif…</div>
            } @else if (activeBasinCycle) {
              <div class="cycle-hero-grid">
                <div>
                  <span class="muted">Cycle actif</span>
                  <strong><a class="name-link" [routerLink]="['/gestion/cycles-elevage', activeBasinCycle.id]">Cycle #{{ activeBasinCycle.id }}</a></strong>
                </div>
                <div>
                  <span class="muted">Début</span>
                  <strong>{{ activeBasinCycle['date_debut'] }}</strong>
                </div>
                <div>
                  <span class="muted">Effectif actuel / départ</span>
                  <strong>{{ (activeBasinCycle['effectif_actuel'] ?? activeBasinCycle['effectif_depart']) | number }} / {{ activeBasinCycle['effectif_depart'] | number }}</strong>
                </div>
                <div>
                  <a class="button primary" [routerLink]="['/gestion/cycles-elevage', activeBasinCycle.id]">Ouvrir la fiche cycle</a>
                </div>
              </div>
            } @else {
              <div class="empty">Aucun cycle actif sur ce bassin actuellement.</div>
            }
          </section>
        }

        @if (resource.slug === 'bassins' || resource.slug === 'cycles-elevage') {
          <section class="panel detail-panel water-history">
            <h2>Historique de l’oxygène dissous</h2>
            <p class="muted">Seuil d’alerte critique : moins de 3 mg/L.</p>
            @if (waterHistoryBusy) {
              <div class="empty">Chargement des relevés…</div>
            } @else if (oxygenPoints.length) {
              <svg viewBox="0 0 600 160" role="img" aria-label="Courbe de l’oxygène dissous dans le temps">
                <line x1="20" y1="30" x2="580" y2="30" class="chart-grid"></line>
                <line x1="20" y1="65" x2="580" y2="65" class="chart-grid"></line>
                <rect x="20" y="100" width="560" height="30" class="threshold-zone"></rect>
                <line x1="20" y1="100" x2="580" y2="100" class="threshold-line"></line>
                <text x="26" y="94" class="threshold-label">Seuil critique 3 mg/L</text>
                @if (oxygenPoints.length > 1) {
                  <path [attr.d]="oxygenAreaPath" class="oxygen-area"></path>
                }
                <polyline [attr.points]="oxygenPolyline" class="oxygen-line"></polyline>
                @for (point of oxygenPoints; track point.id) {
                  <circle [attr.cx]="point.x" [attr.cy]="point.y" r="4.5" [class.oxygen-critical]="point.value < 3" class="oxygen-point">
                    <title>{{ point.date }} · {{ point.value }} mg/L</title>
                  </circle>
                }
              </svg>
              <div class="chart-caption">
                <span>{{ oxygenPoints[0].date }}</span>
                <span>{{ oxygenPoints.length }} relevé{{ oxygenPoints.length === 1 ? '' : 's' }}</span>
                <span>{{ oxygenPoints[oxygenPoints.length - 1].date }}</span>
              </div>
            } @else {
              <div class="empty">Aucun relevé d’oxygène enregistré pour ce bassin.</div>
            }
          </section>
        }

        <section class="panel detail-panel">
          <h2>Informations</h2>
          <div class="detail-grid">
            @for (field of resource.fields; track field.key) {
              <div class="detail-item">
                <span>{{ field.label }}</span>
                <strong>{{ display(field, row[field.key]) }}</strong>
              </div>
            }
          </div>
        </section>
      }
    }
  `,
})
export class ResourceDetailComponent extends ResourcePage implements OnInit {
  row: Row | null = null; busy = true; deleting = false; labels: Record<string, Record<string, string>> = {};
  closeDate = new Date().toISOString().slice(0, 10); closeWeight = ''; closing = false;
  waterHistory: OxygenSample[] = []; waterHistoryBusy = false;
  consumption: { nombre_distributions: number; quantite_totale_kg: number; montant_total: number; aliments: { aliment_id: number; aliment_nom: string; nombre_distributions: number; quantite_totale_kg: number; montant_total: number; derniere_distribution: string }[] } | null = null;
  consumptionBusy = false;
  finance: { cycle_id: number; revenus_encaisses: number; depenses_alimentaires: number; autres_depenses: number; depenses_enregistrees: number; marge_enregistree: number; kilos_recoltes: number; cout_enregistre_par_kg_recolte: number | null } | null = null;
  financeBusy = false;
  performance: CyclePerformance | null = null;
  performanceBusy = false;
  traceability: CycleTraceability | null = null;
  traceabilityBusy = false;
  fcr: CycleFcr | null = null;
  fcrBusy = false;
  basinCycles: Row[] = [];
  basinCyclesBusy = false;
  sealing = false;
  verifying = false;
  certVerification: CertificateVerification | null = null;
  certError = '';
  restockOpen = false;
  restocking = false;
  restockQuantity = '';
  restockDescription = '';
  restockError = '';

  get activeBasinCycle(): Row | null {
    return this.basinCycles.find((cycle) => cycle['statut'] === 'en_cours') ?? null;
  }

  get cycleDays(): number {
    if (!this.row?.['date_debut']) return 0;
    const start = new Date(this.row['date_debut']).getTime();
    const end = this.row['date_fin'] ? new Date(this.row['date_fin']).getTime() : Date.now();
    return Math.max(0, Math.round((end - start) / 86400000));
  }

  get survivalPercent(): number {
    const depart = Number(this.row?.['effectif_depart'] ?? 0);
    const actuel = Number(this.row?.['effectif_actuel'] ?? depart);
    if (depart <= 0) return 0;
    return Math.max(0, Math.min(100, Math.round((actuel / depart) * 100)));
  }

  get oxygenPoints(): { id: number; date: string; value: number; x: number; y: number }[] {
    const valid = this.waterHistory.filter((sample): sample is OxygenSample & { oxygene_mg_l: string | number } => sample.oxygene_mg_l !== null)
      .sort((left, right) => left.date_prelevement.localeCompare(right.date_prelevement));
    return valid.map((sample, index) => ({
      id: sample.id,
      date: sample.date_prelevement.slice(0, 10),
      value: Number(sample.oxygene_mg_l),
      x: valid.length === 1 ? 300 : 20 + (index * 560) / (valid.length - 1),
      y: 130 - (Math.min(Number(sample.oxygene_mg_l), 12) / 12) * 120,
    }));
  }
  get oxygenPolyline(): string { return this.oxygenPoints.map(point => `${point.x},${point.y}`).join(' '); }
  get oxygenAreaPath(): string {
    const pts = this.oxygenPoints;
    if (pts.length < 2) return '';
    const line = pts.map(p => `${p.x},${p.y}`).join(' L ');
    return `M ${pts[0].x},130 L ${line} L ${pts[pts.length - 1].x},130 Z`;
  }

  ngOnInit(): void {
    this.route.paramMap.subscribe(() => this.loadRecordForRoute());
  }

  private loadRecordForRoute(): void {
    if (!this.loadResource()) return;
    const id = Number(this.route.snapshot.paramMap.get('id'));
    this.row = null;
    this.busy = true;
    this.deleting = false;
    this.error = '';
    this.labels = {};
    this.closeDate = new Date().toISOString().slice(0, 10);
    this.closeWeight = '';
    this.closing = false;
    this.waterHistory = [];
    this.waterHistoryBusy = false;
    this.consumption = null;
    this.consumptionBusy = false;
    this.finance = null;
    this.financeBusy = false;
    this.performance = null;
    this.performanceBusy = false;
    this.traceability = null;
    this.traceabilityBusy = false;
    this.fcr = null;
    this.fcrBusy = false;
    this.basinCycles = [];
    this.basinCyclesBusy = false;
    this.sealing = false;
    this.verifying = false;
    this.certVerification = null;
    this.certError = '';
    this.restockOpen = false;
    this.restocking = false;
    this.restockQuantity = '';
    this.restockDescription = '';
    this.restockError = '';

    if (this.resource!.slug === 'cycles-elevage') {
      this.consumptionBusy = true;
      this.http.get<typeof this.consumption>(`/api/cycles-elevage/${id}/consommation`).subscribe({ next: summary => { this.consumption = summary; this.consumptionBusy = false; this.cdr.markForCheck(); }, error: e => { this.consumptionBusy = false; this.requestError(e, 'Impossible de charger le suivi de consommation.'); } });
      if (!this.auth.isAgent()) {
        this.financeBusy = true;
        this.http.get<typeof this.finance>(`/api/cycles-elevage/${id}/finance`).subscribe({ next: summary => { this.finance = summary; this.financeBusy = false; this.cdr.markForCheck(); }, error: e => { this.financeBusy = false; this.requestError(e, 'Impossible de calculer la marge du cycle.'); } });
        this.traceabilityBusy = true;
        this.http.get<CycleTraceability>(`/api/cycles-elevage/${id}/tracabilite`).subscribe({ next: value => { this.traceability = value; this.traceabilityBusy = false; this.cdr.markForCheck(); }, error: e => { this.traceabilityBusy = false; this.requestError(e, 'Impossible de charger la traçabilité du cycle.'); } });
      }
      this.performanceBusy = true;
      this.http.get<CyclePerformance>(`/api/cycles-elevage/${id}/performance`).subscribe({ next: value => { this.performance = value; this.performanceBusy = false; this.cdr.markForCheck(); }, error: e => { this.performanceBusy = false; this.requestError(e, 'Impossible de calculer le taux de mortalité.'); } });
      this.fcrBusy = true;
      this.http.get<CycleFcr>(`/api/cycles-elevage/${id}/fcr`).subscribe({ next: value => { this.fcr = value; this.fcrBusy = false; this.cdr.markForCheck(); }, error: e => { this.fcrBusy = false; this.requestError(e, 'Impossible de calculer le FCR.'); } });
    }
    if (this.resource!.slug === 'bassins') {
      this.waterHistoryBusy = true;
      this.http.get<Page<OxygenSample>>(`/api/prelevements-eau?bassin_id=${id}&per_page=100`).subscribe({
        next: page => { this.waterHistory = page.data; this.waterHistoryBusy = false; this.cdr.markForCheck(); },
        error: e => { this.waterHistoryBusy = false; this.requestError(e, 'Impossible de charger l’historique de l’eau.'); },
      });
      this.basinCyclesBusy = true;
      this.http.get<Page<Row>>(`/api/cycles-elevage?bassin_id=${id}&per_page=10`).subscribe({
        next: page => { this.basinCycles = page.data; this.basinCyclesBusy = false; this.cdr.markForCheck(); },
        error: e => { this.basinCyclesBusy = false; this.requestError(e, 'Impossible de charger les cycles du bassin.'); },
      });
    }
    for (const field of this.resource!.fields.filter(f => f.source)) {
      this.http.get<Page<Row>>(`/api/${field.source}?per_page=100`).subscribe({
        next: page => {
          this.labels[field.key] = Object.fromEntries(page.data.map(item => [item.id, String(item[field.display ?? 'nom'] ?? `#${item.id}`)]));
          this.cdr.markForCheck();
        },
      });
    }
    this.http.get<Row>(`/api/${this.resource!.endpoint}/${id}`).subscribe({
      next: row => {
        this.row = row;
        this.busy = false;
        if (this.resource!.slug === 'cycles-elevage' && row['bassin_id']) {
          this.waterHistoryBusy = true;
          this.http.get<Page<OxygenSample>>(`/api/prelevements-eau?bassin_id=${row['bassin_id']}&per_page=100`).subscribe({
            next: page => { this.waterHistory = page.data; this.waterHistoryBusy = false; this.cdr.markForCheck(); },
            error: () => { this.waterHistoryBusy = false; this.cdr.markForCheck(); },
          });
        }
        this.cdr.markForCheck();
      },
      error: e => { this.busy = false; this.requestError(e, 'Impossible de charger cet élément.'); },
    });
  }

  display(field: Field, value: unknown): string {
    if (value === null || value === undefined || value === '') return 'Non renseigné';
    if (field.type === 'checkbox') return value ? 'Oui' : 'Non';
    if (field.source) return this.labels[field.key]?.[String(value)] ?? `#${value}`;
    return String(value).replaceAll('_', ' ');
  }

  closeCycle(event: Event): void {
    event.preventDefault();
    if (!this.row || this.closing) return;
    this.closing = true;
    const payload: { date_fin: string; poids_moyen_fin_g?: number } = { date_fin: this.closeDate };
    if (this.closeWeight !== '') payload.poids_moyen_fin_g = Number(this.closeWeight);
    this.http.post<Row>(`/api/cycles-elevage/${this.row.id}/fermer`, payload).subscribe({
      next: row => { this.row = row; this.closing = false; this.cdr.markForCheck(); },
      error: e => { this.closing = false; this.requestError(e, e.status === 422 ? 'Vérifiez la date et le poids moyen final.' : 'Impossible de fermer ce cycle.'); },
    });
  }

  printReport(): void { window.print(); }

  openRestockForm(): void {
    this.restockOpen = true;
    this.restockQuantity = '';
    this.restockDescription = '';
    this.restockError = '';
  }

  cancelRestock(): void {
    this.restockOpen = false;
    this.restockError = '';
  }

  submitRestock(event: Event): void {
    event.preventDefault();
    if (!this.row || this.restocking) return;

    const quantity = Number(this.restockQuantity);
    if (!Number.isFinite(quantity) || quantity <= 0) {
      this.restockError = 'Saisissez une quantité supérieure à zéro.';
      return;
    }

    this.restocking = true;
    this.restockError = '';
    this.http.post<Row>(`/api/aliments/${this.row.id}/restock`, {
      quantite_kg: quantity,
      description: this.restockDescription.trim() || null,
    }).subscribe({
      next: row => {
        this.row = row;
        this.restocking = false;
        this.restockOpen = false;
        this.restockQuantity = '';
        this.restockDescription = '';
        this.cdr.markForCheck();
      },
      error: e => {
        this.restocking = false;
        this.requestError(e, 'Impossible de réapprovisionner cet aliment.');
        this.restockError = this.error;
        this.error = '';
        this.cdr.markForCheck();
      },
    });
  }

  sealCertificate(): void {
    if (!this.row || this.sealing || !this.traceability) return;
    this.sealing = true;
    this.certError = '';
    this.certVerification = null;
    this.http.post<NonNullable<CycleTraceability['certificat']>>(`/api/cycles-elevage/${this.row.id}/certificat`, {}).subscribe({
      next: cert => {
        if (this.traceability) this.traceability.certificat = cert;
        this.sealing = false;
        this.cdr.markForCheck();
      },
      error: (e: HttpErrorResponse) => {
        this.sealing = false;
        this.certError = e.error?.message || 'Service cryptographique Python indisponible (démarrez python3 services/crypto/app.py).';
        this.cdr.markForCheck();
      },
    });
  }

  verifyCertificate(): void {
    if (!this.row || this.verifying) return;
    this.verifying = true;
    this.certError = '';
    this.http.post<CertificateVerification>(`/api/cycles-elevage/${this.row.id}/certificat/verifier`, {}).subscribe({
      next: result => {
        this.certVerification = result;
        this.verifying = false;
        this.cdr.markForCheck();
      },
      error: (e: HttpErrorResponse) => {
        this.verifying = false;
        this.certError = e.error?.message || 'Impossible de vérifier le certificat auprès du service Python.';
        this.cdr.markForCheck();
      },
    });
  }

  remove(): void {
    if (!this.row || !window.confirm(`Supprimer cet élément ?`)) return;
    this.deleting = true;
    this.http.delete(`/api/${this.resource!.endpoint}/${this.row.id}`).subscribe({
      next: () => void this.router.navigate(['/gestion', this.resource!.slug]),
      error: e => { this.deleting = false; this.requestError(e, 'Suppression impossible : cet élément est peut-être encore utilisé.'); },
    });
  }
}
