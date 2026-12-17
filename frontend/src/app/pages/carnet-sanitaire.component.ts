import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { ChangeDetectorRef, Component, OnInit, inject } from '@angular/core';
import { Router, RouterLink } from '@angular/router';

type Basin = { id: number; nom: string };
type HealthEvent = {
  id: number;
  type: 'prelevement' | 'traitement';
  date: string;
  bassin_id: number;
  bassin_nom: string;
  observations: string | null;
  oxygene_mg_l: string | number | null;
  produit: string | null;
  motif: string | null;
  avec_arret_recolte: number | boolean | null;
  duree_jours: number | null;
};
type Page<T> = { data: T[]; total: number; current_page: number; last_page: number; from: number | null; to: number | null };

@Component({
  selector: 'app-carnet-sanitaire',
  imports: [RouterLink],
  template: `
    <a class="back-link" routerLink="/exploitations">← Retour aux exploitations</a>
    <section class="page-heading compact"><div><p class="eyebrow">SUIVI SANITAIRE</p><h1>Carnet sanitaire</h1><p class="muted">Prélèvements d’eau et traitements, classés du plus récent au plus ancien.</p></div></section>
    @if (error) { <div class="alert" role="alert">{{ error }}</div> }
    <section class="panel">
      <form class="health-filters" (submit)="applySearch($event)">
        <label class="field">Bassin<select [value]="bassinId" (change)="selectBasin($any($event.target).value)"><option value="">Tous les bassins</option>@for (basin of basins; track basin.id) { <option [value]="basin.id">{{ basin.nom }}</option> }</select></label>
        <label class="field">Type<select [value]="type" (change)="selectType($any($event.target).value)"><option value="">Tous les événements</option><option value="prelevement">Prélèvements</option><option value="traitement">Traitements</option></select></label>
        <label class="field search-field">Recherche<input type="search" maxlength="100" [value]="searchDraft" (input)="searchDraft = $any($event.target).value" placeholder="Bassin, motif, produit…"></label>
        <button class="button primary" type="submit">Rechercher</button>
      </form>
      @if (loading) { <div class="empty">Chargement du carnet…</div> }
      @else if (!events.length) { <div class="empty">Aucun événement sanitaire ne correspond à ces filtres.</div> }
      @else {
        <div class="table-wrap"><table><thead><tr><th>Date</th><th>Type</th><th>Bassin</th><th>Événement / observations</th><th>Suivi</th></tr></thead><tbody>
          @for (event of events; track event.type + '-' + event.id) {
            <tr><td>{{ formatDate(event.date) }}</td><td>{{ event.type === 'prelevement' ? 'Prélèvement d’eau' : 'Traitement' }}</td><td>{{ event.bassin_nom }}</td><td>{{ event.type === 'traitement' ? event.produit + ' · ' + event.motif : (event.observations || 'Mesure de qualité de l’eau') }}</td><td>
              @if (event.type === 'prelevement' && event.oxygene_mg_l !== null && Number(event.oxygene_mg_l) < 3) { <span class="critical-alert">O₂ critique · {{ event.oxygene_mg_l }} mg/L</span> }
              @else if (event.type === 'traitement' && event.avec_arret_recolte) { <span class="health-badge">Arrêt de récolte{{ event.duree_jours ? ' · ' + event.duree_jours + ' j' : '' }}</span> }
              @else { <a class="action-link" [routerLink]="eventLink(event)">Consulter</a> }
            </td></tr>
          }
        </tbody></table></div>
        @if (lastPage > 1) { <nav class="pagination" aria-label="Pagination du carnet sanitaire"><span>{{ from }}–{{ to }} sur {{ total }} événements · page {{ currentPage }} sur {{ lastPage }}</span><div><button class="button secondary" type="button" [disabled]="currentPage <= 1" (click)="goToPage(currentPage - 1)">Précédent</button><button class="button secondary" type="button" [disabled]="currentPage >= lastPage" (click)="goToPage(currentPage + 1)">Suivant</button></div></nav> }
      }
    </section>
  `,
})
export class CarnetSanitaireComponent implements OnInit {
  private readonly http = inject(HttpClient);
  private readonly router = inject(Router);
  private readonly cdr = inject(ChangeDetectorRef);
  basins: Basin[] = [];
  events: HealthEvent[] = [];
  bassinId = '';
  type = '';
  searchDraft = '';
  search = '';
  currentPage = 1;
  lastPage = 1;
  from: number | null = null;
  to: number | null = null;
  total = 0;
  loading = true;
  error = '';

  ngOnInit(): void {
    this.http.get<Page<Basin>>('/api/bassins?per_page=100').subscribe({
      next: page => { this.basins = page.data; this.cdr.markForCheck(); },
      error: error => this.handleError(error),
    });
    this.loadEvents();
  }

  loadEvents(): void {
    const params = new URLSearchParams({ per_page: '15', page: String(this.currentPage) });
    if (this.bassinId) params.set('bassin_id', this.bassinId);
    if (this.type) params.set('type', this.type);
    if (this.search) params.set('search', this.search);
    this.loading = true;
    this.http.get<Page<HealthEvent>>(`/api/carnet-sanitaire?${params}`).subscribe({
      next: page => {
        this.events = page.data;
        this.currentPage = page.current_page;
        this.lastPage = page.last_page;
        this.from = page.from;
        this.to = page.to;
        this.total = page.total;
        this.loading = false;
        this.cdr.markForCheck();
      },
      error: error => { this.loading = false; this.handleError(error); },
    });
  }

  selectBasin(value: string): void { this.bassinId = value; this.currentPage = 1; this.loadEvents(); }
  selectType(value: string): void { this.type = value; this.currentPage = 1; this.loadEvents(); }
  applySearch(event: Event): void { event.preventDefault(); this.search = this.searchDraft.trim(); this.currentPage = 1; this.loadEvents(); }
  goToPage(page: number): void { if (page < 1 || page > this.lastPage) return; this.currentPage = page; this.loadEvents(); }
  formatDate(value: string): string { return value.replace('T', ' ').slice(0, 16); }
  eventLink(event: HealthEvent): string[] { return ['/gestion', event.type === 'prelevement' ? 'prelevements-eau' : 'traitements', event.id.toString()]; }
  Number(value: unknown): number { return Number(value); }

  private handleError(error: HttpErrorResponse): void {
    if (error.status === 401) void this.router.navigateByUrl('/connexion');
    else this.error = 'Impossible de charger le carnet sanitaire.';
    this.cdr.markForCheck();
  }
}
