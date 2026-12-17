import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { DecimalPipe } from '@angular/common';
import { ChangeDetectorRef, Component, OnInit, inject } from '@angular/core';
import { Router, RouterLink } from '@angular/router';

type Movement = {
  id: number;
  aliment_nom: string;
  type: 'entree' | 'sortie' | 'restitution' | 'ajustement' | 'suppression';
  quantite_kg: string | number;
  stock_avant: string | number;
  stock_apres: string | number;
  description: string | null;
  created_at: string;
};
type Page<T> = { data: T[]; total: number; current_page: number; last_page: number; from: number | null; to: number | null };

@Component({
  selector: 'app-mouvements-stock',
  imports: [DecimalPipe, RouterLink],
  template: `
    <a class="back-link" routerLink="/dashboard">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
      Retour au tableau de bord
    </a>

    <section class="page-heading compact">
      <div>
        <p class="kicker">Stocks d’aliments</p>
        <h1>Journal des mouvements</h1>
        <p class="muted">Historique inaltérable des entrées, sorties, restitutions et ajustements de stock.</p>
      </div>
    </section>

    @if (error) {
      <div class="alert" role="alert">{{ error }}</div>
    }

    <section class="panel">
      <form class="health-filters" (submit)="applySearch($event)">
        <label class="field">
          <span>Type de mouvement</span>
          <select [value]="type" (change)="selectType($any($event.target).value)">
            <option value="">Tous les mouvements</option>
            <option value="entree">Entrée</option>
            <option value="sortie">Sortie</option>
            <option value="restitution">Restitution</option>
            <option value="ajustement">Ajustement</option>
            <option value="suppression">Suppression</option>
          </select>
        </label>
        <label class="field search-field">
          <span>Recherche</span>
          <input type="search" maxlength="100" [value]="searchDraft" (input)="searchDraft = $any($event.target).value" placeholder="Aliment, motif…">
        </label>
        <button class="button primary" type="submit">Rechercher</button>
      </form>

      @if (loading) {
        <div class="empty">Chargement des mouvements…</div>
      } @else if (!movements.length) {
        <div class="empty">Aucun mouvement de stock enregistré.</div>
      } @else {
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Date</th>
                <th>Aliment</th>
                <th>Mouvement</th>
                <th>Quantité</th>
                <th>Stock avant → après</th>
                <th>Détail</th>
              </tr>
            </thead>
            <tbody>
              @for (movement of movements; track movement.id) {
                <tr>
                  <td>{{ formatDate(movement.created_at) }}</td>
                  <td><strong>{{ movement.aliment_nom }}</strong></td>
                  <td>
                    <span
                      class="status-pill"
                      [class.is-entry]="movement.type === 'entree'"
                      [class.is-warning]="movement.type === 'sortie'"
                      [class.is-lagoon]="movement.type === 'restitution'"
                      [class.is-neutral]="movement.type === 'ajustement'"
                      [class.is-danger]="movement.type === 'suppression'"
                    >
                      {{ typeLabel(movement.type) }}
                    </span>
                  </td>
                  <td>{{ movement.quantite_kg | number:'1.0-2' }} kg</td>
                  <td>{{ movement.stock_avant | number:'1.0-2' }} → {{ movement.stock_apres | number:'1.0-2' }} kg</td>
                  <td>{{ movement.description || '—' }}</td>
                </tr>
              }
            </tbody>
          </table>
        </div>

        @if (lastPage > 1) {
          <nav class="pagination" aria-label="Pagination des mouvements">
            <span>{{ from }}–{{ to }} sur {{ total }} mouvements · page {{ currentPage }} sur {{ lastPage }}</span>
            <div>
              <button class="button secondary" type="button" [disabled]="currentPage <= 1" (click)="goToPage(currentPage - 1)">Précédent</button>
              <button class="button secondary" type="button" [disabled]="currentPage >= lastPage" (click)="goToPage(currentPage + 1)">Suivant</button>
            </div>
          </nav>
        }
      }
    </section>
  `,
})
export class MouvementsStockComponent implements OnInit {
  private readonly http = inject(HttpClient);
  private readonly router = inject(Router);
  private readonly cdr = inject(ChangeDetectorRef);
  movements: Movement[] = [];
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

  ngOnInit(): void { this.load(); }

  load(): void {
    const params = new URLSearchParams({ per_page: '15', page: String(this.currentPage) });
    if (this.type) params.set('type', this.type);
    if (this.search) params.set('search', this.search);
    this.loading = true;
    this.http.get<Page<Movement>>(`/api/mouvements-stock?${params}`).subscribe({
      next: page => {
        this.movements = page.data;
        this.total = page.total;
        this.currentPage = page.current_page;
        this.lastPage = page.last_page;
        this.from = page.from;
        this.to = page.to;
        this.loading = false;
        this.cdr.markForCheck();
      },
      error: (error: HttpErrorResponse) => {
        this.loading = false;
        if (error.status === 401) void this.router.navigateByUrl('/connexion');
        else this.error = 'Impossible de charger le journal des mouvements.';
        this.cdr.markForCheck();
      },
    });
  }

  selectType(value: string): void { this.type = value; this.currentPage = 1; this.load(); }
  applySearch(event: Event): void { event.preventDefault(); this.search = this.searchDraft.trim(); this.currentPage = 1; this.load(); }
  goToPage(page: number): void { if (page < 1 || page > this.lastPage) return; this.currentPage = page; this.load(); }
  typeLabel(type: Movement['type']): string { return ({ entree: 'Entrée', sortie: 'Sortie', restitution: 'Restitution', ajustement: 'Ajustement', suppression: 'Suppression' })[type]; }
  formatDate(value: string): string { return value.replace('T', ' ').slice(0, 16); }
}
