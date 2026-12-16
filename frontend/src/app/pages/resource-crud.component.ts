import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { ChangeDetectorRef, Component, OnInit, inject } from '@angular/core';
import { FormControl, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { DecimalPipe } from '@angular/common';
import { Resource, Field, resourceBySlug } from '../core/resource-config';

type Row = Record<string, any> & { id: number };
type Page<T> = { data: T[]; total: number };

abstract class ResourcePage {
  protected readonly http = inject(HttpClient);
  protected readonly route = inject(ActivatedRoute);
  protected readonly router = inject(Router);
  protected readonly cdr = inject(ChangeDetectorRef);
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

@Component({ selector: 'app-resource-list', imports: [RouterLink], template: `
  @if (resource) {
    <section class="page-heading"><div><p class="eyebrow">GESTION DE L’EXPLOITATION</p><h1>{{ resource.title }}</h1><p class="muted">Consultez et gérez vos {{ resource.title.toLowerCase() }}.</p></div><a class="button primary" [routerLink]="['/gestion', resource.slug, 'nouveau']">＋ Ajouter</a></section>
    @if (error) { <div class="alert" role="alert">{{ error }}</div> }
    @if (resource.slug === 'aliments' && lowStockRows.length) { <div class="alert stock-alert" role="status" aria-live="polite"><strong>{{ lowStockRows.length }} stock{{ lowStockRows.length === 1 ? '' : 's' }} à réapprovisionner</strong><ul>@for (item of lowStockRows; track item.id) { <li><a [routerLink]="['/gestion', resource.slug, item.id]">{{ item['nom'] }}</a> : {{ item['stock_actuel'] }} {{ item['unite'] }} disponible{{ Number(item['stock_actuel']) === 1 ? '' : 's' }} (seuil : {{ item['stock_minimum'] }} {{ item['unite'] }})</li> }</ul></div> }
    <section class="panel"><div class="panel-head"><div><h2>{{ resource.title }}</h2><p>{{ total }} élément{{ total === 1 ? '' : 's' }} enregistré{{ total === 1 ? '' : 's' }}</p></div></div>
      @if (resource.slug === 'cycles-elevage') { <div class="cycle-filters"><label class="field">Exploitation<select [value]="selectedExploitation" (change)="filterExploitation($any($event.target).value)"><option value="">Toutes les exploitations</option>@for (item of exploitations; track item.id) { <option [value]="item.id">{{ item['nom'] }}</option> }</select></label><label class="field">Bassin<select [value]="selectedBassin" (change)="filterBassin($any($event.target).value)"><option value="">Tous les bassins</option>@for (item of filteredBassins; track item.id) { <option [value]="item.id">{{ item['nom'] }}</option> }</select></label></div> }
      @if (busy) { <div class="empty">Chargement…</div> }
      @else if (!rows.length) { <div class="empty"><h3>Aucun élément enregistré</h3><p>Ajoutez votre premier élément pour commencer.</p><a class="button primary" [routerLink]="['/gestion', resource.slug, 'nouveau']">Ajouter</a></div> }
      @else { <div class="table-wrap"><table><thead><tr>@for (key of resource.columns; track key) { <th>{{ label(key) }}</th> }<th>Actions</th></tr></thead><tbody>@for (row of rows; track row.id) { <tr>@for (key of resource.columns; track key) { <td><a class="name-link" [routerLink]="['/gestion', resource.slug, row.id]">{{ value(key, row[key]) }}</a></td> }<td><a class="action-link" [routerLink]="['/gestion', resource.slug, row.id, 'modifier']">Modifier</a></td></tr> }</tbody></table></div> }
    </section>
  }
` })
export class ResourceListComponent extends ResourcePage implements OnInit {
  rows: Row[] = []; total = 0; busy = true;
  exploitations: Row[] = []; bassins: Row[] = []; lookups: Record<string, Record<string, string>> = {};
  selectedExploitation = ''; selectedBassin = '';
  get filteredBassins(): Row[] { return this.selectedExploitation ? this.bassins.filter(row => String(row['exploitation_id']) === this.selectedExploitation) : this.bassins; }
  get lowStockRows(): Row[] { return this.rows.filter(row => Number(row['stock_actuel']) <= Number(row['stock_minimum'])); }
  Number(value: unknown): number { return Number(value); }
  ngOnInit(): void {
    if (!this.loadResource()) return;
    if (this.resource!.slug === 'cycles-elevage') this.loadCycleLookups();
    this.loadRows();
  }
  loadRows(): void {
    if (!this.resource) return;
    const params = ['per_page=100'];
    if (this.resource.slug === 'cycles-elevage') {
      if (this.selectedExploitation) params.push(`exploitation_id=${this.selectedExploitation}`);
      if (this.selectedBassin) params.push(`bassin_id=${this.selectedBassin}`);
    }
    this.busy = true;
    this.http.get<Page<Row>>(`/api/${this.resource.endpoint}?${params.join('&')}`).subscribe({ next: page => { this.rows = page.data; this.total = page.total; this.busy = false; this.cdr.markForCheck(); }, error: e => { this.busy = false; this.requestError(e, 'Impossible de charger ces éléments.'); } });
  }
  loadCycleLookups(): void {
    this.http.get<Page<Row>>('/api/exploitations?per_page=100').subscribe({ next: page => { this.exploitations = page.data; this.cdr.markForCheck(); }, error: e => this.requestError(e, 'Impossible de charger les exploitations.') });
    this.http.get<Page<Row>>('/api/bassins?per_page=100').subscribe({ next: page => { this.bassins = page.data; this.lookups['bassin_id'] = Object.fromEntries(page.data.map(row => [row.id, String(row['nom'])])); this.cdr.markForCheck(); }, error: e => this.requestError(e, 'Impossible de charger les bassins.') });
    this.http.get<Page<Row>>('/api/especes?per_page=100').subscribe({ next: page => { this.lookups['espece_id'] = Object.fromEntries(page.data.map(row => [row.id, String(row['nom_commun'])])); this.cdr.markForCheck(); }, error: e => this.requestError(e, 'Impossible de charger les espèces.') });
  }
  filterExploitation(value: string): void { this.selectedExploitation = value; this.selectedBassin = ''; this.loadRows(); }
  filterBassin(value: string): void { this.selectedBassin = value; this.loadRows(); }
  label(key: string): string { return this.resource?.fields.find(f => f.key === key)?.label ?? (key === 'statut' ? 'Statut' : key); }
  value(key: string, value: unknown): string { if (value === null || value === undefined || value === '') return '—'; if (key === 'actif' || key === 'avec_arret_recolte') return value ? 'Oui' : 'Non'; return this.lookups[key]?.[String(value)] ?? String(value).replaceAll('_', ' '); }
}

@Component({ selector: 'app-resource-form', imports: [ReactiveFormsModule, RouterLink], template: `
  @if (resource) { <a class="back-link" [routerLink]="['/gestion', resource.slug]">← Retour à {{ resource.title.toLowerCase() }}</a>
    <section class="page-heading compact"><div><p class="eyebrow">GESTION DES DONNÉES</p><h1>{{ resource.slug === 'cycles-elevage' && !editing ? 'Ouvrir un cycle d’élevage' : (editing ? 'Modifier' : 'Nouveau / nouvelle') + ' ' + resource.singular }}</h1><p class="muted">Renseignez les informations ci-dessous.</p></div></section>
    <section class="panel form-panel">@if (error) { <div class="alert" role="alert">{{ error }}</div> } @if (busy) { <div class="empty">Chargement…</div> } @else {
      <form [formGroup]="form" (ngSubmit)="save()"><div class="form-grid">
        @for (field of resource.fields; track field.key) { <label class="field" [class.span-2]="field.wide">{{ field.label }} @if (field.required) { <span class="required">*</span> }
          @switch (field.type) {
            @case ('textarea') { <textarea [formControlName]="field.key" rows="3"></textarea> }
            @case ('select') { <select [formControlName]="field.key"><option value="">— Sélectionner —</option>@for (choice of choices(field); track choice.value) { <option [value]="choice.value">{{ choice.label }}</option> }</select> }
            @case ('checkbox') { <input type="checkbox" [formControlName]="field.key" class="checkbox-input"> }
            @default { <input [type]="field.type || 'text'" [formControlName]="field.key" [required]="field.required || false" [step]="field.type === 'number' ? 'any' : null"> }
          }
          @if (form.controls[field.key].touched && form.controls[field.key].invalid) { <small class="validation-hint">Ce champ est obligatoire ou invalide.</small> }
        </label> }
      </div><div class="form-actions"><a class="button secondary" [routerLink]="['/gestion', resource.slug]">Annuler</a><button class="button primary" type="submit" [disabled]="saving">{{ saving ? 'Enregistrement…' : 'Enregistrer' }}</button></div></form>
    } </section>
  }
` })
export class ResourceFormComponent extends ResourcePage implements OnInit {
  form = new FormGroup<Record<string, FormControl<any>>>({});
  options: Record<string, Row[]> = {}; id: number | null = null; editing = false; busy = false; saving = false;
  ngOnInit(): void {
    if (!this.loadResource()) return;
    const rawId = this.route.snapshot.paramMap.get('id'); this.id = rawId ? Number(rawId) : null; this.editing = this.id !== null; this.busy = this.editing;
    for (const field of this.resource!.fields) {
      const validators = field.required ? [Validators.required] : [];
      this.form.addControl(field.key, new FormControl(field.type === 'checkbox' ? false : '', validators));
      if (field.source && !this.options[field.source]) this.http.get<Page<Row>>(`/api/${field.source}?per_page=100${field.sourceQuery ?? ''}`).subscribe({ next: page => { this.options[field.source!] = page.data; this.cdr.markForCheck(); }, error: e => this.requestError(e, 'Impossible de charger les choix de formulaire.') });
    }
    if (this.id) this.http.get<Row>(`/api/${this.resource!.endpoint}/${this.id}`).subscribe({ next: row => { for (const field of this.resource!.fields) { let value = row[field.key] ?? (field.type === 'checkbox' ? false : ''); if (field.type === 'datetime-local' && value) value = String(value).slice(0, 16); this.form.controls[field.key].setValue(value); } this.busy = false; this.cdr.markForCheck(); }, error: e => { this.busy = false; this.requestError(e, 'Impossible de charger cet élément.'); } });
  }
  choices(field: Field): { value: string; label: string }[] {
    if (field.options) return field.options.map(value => ({ value, label: value.replaceAll('_', ' ') }));
    return (this.options[field.source ?? ''] ?? []).map(row => ({ value: String(row.id), label: field.display === 'id' ? `Cycle #${row.id}` : String(row[field.display ?? 'nom'] ?? `#${row.id}`) }));
  }
  save(): void {
    this.form.markAllAsTouched(); if (this.form.invalid || this.saving) return;
    const payload: Record<string, unknown> = {};
    for (const field of this.resource!.fields) { const value = this.form.controls[field.key].value; payload[field.key] = field.type === 'number' ? (value === '' ? null : Number(value)) : field.type === 'select' ? (value === '' ? null : Number(value)) : value === '' ? null : value; }
    if (this.resource!.slug === 'cycles-elevage' && !this.id) payload['statut'] = 'en_cours';
    this.saving = true; const endpoint = `/api/${this.resource!.endpoint}`; const request = this.id ? this.http.put<Row>(`${endpoint}/${this.id}`, payload) : this.http.post<Row>(endpoint, payload);
    request.subscribe({ next: row => void this.router.navigate(['/gestion', this.resource!.slug, row.id]), error: e => { this.saving = false; this.requestError(e, e.status === 422 ? 'Vérifiez les champs obligatoires et les valeurs saisies.' : 'Enregistrement impossible. Réessayez.'); } });
  }
}

@Component({ selector: 'app-resource-detail', imports: [RouterLink, DecimalPipe], template: `
  @if (resource) { <a class="back-link" [routerLink]="['/gestion', resource.slug]">← Retour à {{ resource.title.toLowerCase() }}</a>
    @if (error) { <div class="alert" role="alert">{{ error }}</div> } @if (busy) { <section class="panel empty">Chargement…</section> } @else if (row) {
      <section class="page-heading compact"><div><p class="eyebrow">FICHE DÉTAILLÉE</p><h1>{{ resource.singular }} #{{ row.id }}</h1></div><div class="heading-actions"><a class="button secondary" [routerLink]="['/gestion', resource.slug, row.id, 'modifier']">Modifier</a><button class="button danger-outline" type="button" [disabled]="deleting" (click)="remove()">{{ deleting ? 'Suppression…' : 'Supprimer' }}</button></div></section>
      @if (resource.slug === 'cycles-elevage') { <section class="panel consumption-panel"><div class="panel-head"><div><h2>Consommation d’aliments</h2><p>Quantités et coûts enregistrés pour ce cycle.</p></div></div>@if (consumptionBusy) { <div class="empty">Calcul de la consommation…</div> } @else if (consumption) { <div class="consumption-summary"><div><span>Quantité totale</span><strong>{{ consumption.quantite_totale_kg | number:'1.0-2' }} kg</strong></div><div><span>Coût total</span><strong>{{ consumption.montant_total | number:'1.0-2' }}</strong></div><div><span>Distributions</span><strong>{{ consumption.nombre_distributions }}</strong></div></div>@if (consumption.aliments.length) { <div class="table-wrap"><table><thead><tr><th>Aliment</th><th>Quantité distribuée</th><th>Coût</th><th>Distributions</th><th>Dernière distribution</th></tr></thead><tbody>@for (feed of consumption.aliments; track feed.aliment_id) { <tr><td>{{ feed.aliment_nom }}</td><td>{{ feed.quantite_totale_kg | number:'1.0-2' }} kg</td><td>{{ feed.montant_total | number:'1.0-2' }}</td><td>{{ feed.nombre_distributions }}</td><td>{{ feed.derniere_distribution }}</td></tr> }</tbody></table></div> } } </section> }
      @if (resource.slug === 'cycles-elevage') { <section class="panel detail-panel"><h2>Cycle {{ row['statut'] === 'en_cours' ? 'en cours' : row['statut'] === 'termine' ? 'terminé' : 'annulé' }}</h2><p class="muted">Début : {{ row['date_debut'] }} · Fin : {{ row['date_fin'] || 'En cours' }} · Effectif actuel : {{ row['effectif_actuel'] ?? 'Non renseigné' }}</p>@if (row['statut'] === 'en_cours') { <form class="form-actions" (submit)="closeCycle($event)"><label class="field">Date de fermeture<input type="date" required [value]="closeDate" (input)="closeDate = $any($event.target).value"></label><label class="field">Effectif restant<input type="number" min="0" step="1" required [value]="closeCount" (input)="closeCount = $any($event.target).value"></label><button class="button primary" type="submit" [disabled]="closing">{{ closing ? 'Fermeture…' : 'Fermer le cycle' }}</button></form> }</section> }
      <section class="panel detail-panel"><h2>Informations</h2><div class="detail-grid">@for (field of resource.fields; track field.key) { <div class="detail-item"><span>{{ field.label }}</span><strong>{{ display(field, row[field.key]) }}</strong></div> }</div></section>
    }
  }
` })
export class ResourceDetailComponent extends ResourcePage implements OnInit {
  row: Row | null = null; busy = true; deleting = false; labels: Record<string, Record<string, string>> = {};
  closeDate = new Date().toISOString().slice(0, 10); closeCount = ''; closing = false;
  consumption: { nombre_distributions: number; quantite_totale_kg: number; montant_total: number; aliments: { aliment_id: number; aliment_nom: string; nombre_distributions: number; quantite_totale_kg: number; montant_total: number; derniere_distribution: string }[] } | null = null;
  consumptionBusy = false;
  ngOnInit(): void {
    if (!this.loadResource()) return;
    const id = Number(this.route.snapshot.paramMap.get('id'));
    if (this.resource!.slug === 'cycles-elevage') {
      this.consumptionBusy = true;
      this.http.get<typeof this.consumption>(`/api/cycles-elevage/${id}/consommation`).subscribe({ next: summary => { this.consumption = summary; this.consumptionBusy = false; this.cdr.markForCheck(); }, error: e => { this.consumptionBusy = false; this.requestError(e, 'Impossible de charger le suivi de consommation.'); } });
    }
    for (const field of this.resource!.fields.filter(f => f.source)) this.http.get<Page<Row>>(`/api/${field.source}?per_page=100`).subscribe({ next: page => this.labels[field.key] = Object.fromEntries(page.data.map(item => [item.id, String(item[field.display ?? 'nom'] ?? `#${item.id}`)])) });
    this.http.get<Row>(`/api/${this.resource!.endpoint}/${id}`).subscribe({ next: row => { this.row = row; this.busy = false; this.cdr.markForCheck(); }, error: e => { this.busy = false; this.requestError(e, 'Impossible de charger cet élément.'); } });
  }
  display(field: Field, value: unknown): string { if (value === null || value === undefined || value === '') return 'Non renseigné'; if (field.type === 'checkbox') return value ? 'Oui' : 'Non'; if (field.source) return this.labels[field.key]?.[String(value)] ?? `#${value}`; return String(value).replaceAll('_', ' '); }
  closeCycle(event: Event): void {
    event.preventDefault();
    if (!this.row || this.closing) return;
    this.closing = true;
    this.http.post<Row>(`/api/cycles-elevage/${this.row.id}/fermer`, { date_fin: this.closeDate, effectif_actuel: Number(this.closeCount) }).subscribe({ next: row => { this.row = row; this.closing = false; this.cdr.markForCheck(); }, error: e => { this.closing = false; this.requestError(e, e.status === 422 ? 'Vérifiez la date de fermeture et l’effectif restant.' : 'Impossible de fermer ce cycle.'); } });
  }
  remove(): void { if (!this.row || !window.confirm(`Supprimer cet élément ?`)) return; this.deleting = true; this.http.delete(`/api/${this.resource!.endpoint}/${this.row.id}`).subscribe({ next: () => void this.router.navigate(['/gestion', this.resource!.slug]), error: e => { this.deleting = false; this.requestError(e, 'Suppression impossible : cet élément est peut-être encore utilisé.'); } }); }
}
