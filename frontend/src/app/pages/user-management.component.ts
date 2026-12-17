import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { ChangeDetectorRef, Component, OnInit, inject } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { AuthService, UserRole } from '../core/auth.service';

type ManagedUser = {
  id: number;
  name: string;
  email: string;
  role: UserRole;
  exploitation_id: number | null;
  exploitation?: { id: number; nom: string } | null;
};

type UserPage = {
  data: ManagedUser[];
  total: number;
  current_page: number;
  last_page: number;
};

type ExploitationOption = { id: number; nom: string };

@Component({
  selector: 'app-user-management',
  imports: [FormsModule],
  template: `
    <section class="page-heading">
      <div>
        <p class="kicker">Administration</p>
        <h1>Gestion des comptes</h1>
        <p class="muted">Créez des comptes Responsable ou Agent et affectez les agents à une exploitation.</p>
      </div>
      <button class="button primary" type="button" (click)="toggleCreateForm()">
        {{ showCreate ? 'Fermer le formulaire' : 'Nouveau compte' }}
      </button>
    </section>

    @if (error) {
      <div class="alert" role="alert">{{ error }}</div>
    }
    @if (feedback) {
      <div class="alert stock-alert" role="status">{{ feedback }}</div>
    }

    @if (showCreate) {
      <section class="panel form-panel" style="margin-bottom: 24px">
        <div class="panel-head" style="padding: 0 0 18px">
          <div>
            <h2>Créer un compte</h2>
            <p class="muted">Le rôle Administrateur est attribué uniquement par ligne de commande.</p>
          </div>
        </div>
        <form (ngSubmit)="createUser()">
          <div class="form-grid">
            <label class="field">
              <span>Nom complet <span class="required">*</span></span>
              <input name="name" [(ngModel)]="createForm.name" required placeholder="Ex. Rakoto Jean">
            </label>
            <label class="field">
              <span>Adresse e-mail <span class="required">*</span></span>
              <input name="email" type="email" [(ngModel)]="createForm.email" required placeholder="nom@exploitation.mg">
            </label>
            <label class="field">
              <span>Mot de passe (min. 8 caractères) <span class="required">*</span></span>
              <input name="password" type="password" [(ngModel)]="createForm.password" minlength="8" required>
            </label>
            <label class="field">
              <span>Rôle <span class="required">*</span></span>
              <select name="role" [(ngModel)]="createForm.role" required>
                <option value="responsable">Responsable</option>
                <option value="agent">Agent</option>
              </select>
            </label>
            <label class="field span-2">
              <span>Exploitation affectée (recommandé pour un Agent)</span>
              <select name="exploitation_id" [(ngModel)]="createForm.exploitation_id">
                <option value="">Aucune affectation</option>
                @for (farm of exploitations; track farm.id) {
                  <option [value]="farm.id">{{ farm.nom }}</option>
                }
              </select>
            </label>
          </div>
          <div class="form-actions">
            <button class="button secondary" type="button" (click)="toggleCreateForm()">Annuler</button>
            <button class="button primary" type="submit" [disabled]="saving">
              {{ saving ? 'Création…' : 'Créer le compte' }}
            </button>
          </div>
        </form>
      </section>
    }

    <section class="panel">
      <div class="panel-head">
        <div>
          <h2>Comptes enregistrés</h2>
          <p>{{ total }} compte{{ total === 1 ? '' : 's' }} dans l’application</p>
        </div>
      </div>

      @if (loading) {
        <div class="empty">Chargement des comptes…</div>
      } @else if (!users.length) {
        <div class="empty">
          <h3>Aucun compte trouvé</h3>
          <p>Créez un premier compte Responsable ou Agent.</p>
        </div>
      } @else {
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Nom</th>
                <th>E-mail</th>
                <th>Rôle</th>
                <th>Exploitation affectée</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              @for (user of users; track user.id) {
                <tr>
                  <td><strong>{{ user.name }}</strong></td>
                  <td>{{ user.email }}</td>
                  <td>
                    @if (editingId === user.id) {
                      <select [(ngModel)]="editRole" [name]="'role-' + user.id" aria-label="Rôle">
                        <option value="responsable">Responsable</option>
                        <option value="agent">Agent</option>
                      </select>
                    } @else {
                      <span class="status-pill" [class.is-active]="user.role === 'administrateur'" [class.is-pending]="user.role === 'agent'" [class.is-neutral]="user.role === 'responsable'">
                        {{ roleLabel(user.role) }}
                      </span>
                    }
                  </td>
                  <td>
                    @if (editingId === user.id) {
                      <select [(ngModel)]="editExploitationId" [name]="'farm-' + user.id" aria-label="Exploitation">
                        <option value="">Aucune</option>
                        @for (farm of exploitations; track farm.id) {
                          <option [value]="farm.id">{{ farm.nom }}</option>
                        }
                      </select>
                    } @else {
                      {{ user.exploitation?.nom || '—' }}
                    }
                  </td>
                  <td>
                    @if (user.role === 'administrateur') {
                      <span class="muted">Protégé</span>
                    } @else if (editingId === user.id) {
                      <div style="display:flex; gap:8px;">
                        <button class="button primary" type="button" [disabled]="saving" (click)="saveEdit(user)">Enregistrer</button>
                        <button class="button secondary" type="button" (click)="cancelEdit()">Annuler</button>
                      </div>
                    } @else {
                      <button class="action-link" type="button" style="background:none;border:0;cursor:pointer;padding:0;" (click)="startEdit(user)">
                        Modifier rôle / affectation
                      </button>
                    }
                  </td>
                </tr>
              }
            </tbody>
          </table>
        </div>

        @if (lastPage > 1) {
          <nav class="pagination" aria-label="Pagination des comptes">
            <span>Page {{ currentPage }} sur {{ lastPage }} · {{ total }} comptes</span>
            <div>
              <button class="button secondary" type="button" [disabled]="currentPage <= 1 || loading" (click)="loadUsers(currentPage - 1)">Précédent</button>
              <button class="button secondary" type="button" [disabled]="currentPage >= lastPage || loading" (click)="loadUsers(currentPage + 1)">Suivant</button>
            </div>
          </nav>
        }
      }
    </section>
  `,
})
export class UserManagementComponent implements OnInit {
  private readonly http = inject(HttpClient);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  private readonly cdr = inject(ChangeDetectorRef);

  users: ManagedUser[] = [];
  exploitations: ExploitationOption[] = [];
  total = 0;
  currentPage = 1;
  lastPage = 1;
  loading = true;
  saving = false;
  showCreate = false;
  error = '';
  feedback = '';

  editingId: number | null = null;
  editRole: 'responsable' | 'agent' = 'agent';
  editExploitationId = '';

  createForm = {
    name: '',
    email: '',
    password: '',
    role: 'agent' as 'responsable' | 'agent',
    exploitation_id: '',
  };

  ngOnInit(): void {
    this.auth.loadMe().subscribe((me) => {
      if (!me) {
        void this.router.navigateByUrl('/connexion');
        return;
      }
      if (me.role !== 'administrateur') {
        void this.router.navigateByUrl('/dashboard');
        return;
      }
      this.loadExploitations();
      this.loadUsers(1);
    });
  }

  toggleCreateForm(): void {
    this.showCreate = !this.showCreate;
    this.error = '';
  }

  loadExploitations(): void {
    this.http.get<{ data: ExploitationOption[] }>('/api/exploitations?per_page=100').subscribe({
      next: (page) => {
        this.exploitations = page.data;
        this.cdr.markForCheck();
      },
    });
  }

  loadUsers(page: number): void {
    this.loading = true;
    this.error = '';
    this.http.get<UserPage>(`/api/users?page=${page}`).subscribe({
      next: (res) => {
        this.users = res.data;
        this.total = res.total;
        this.currentPage = res.current_page;
        this.lastPage = res.last_page;
        this.loading = false;
        this.cdr.markForCheck();
      },
      error: (err: HttpErrorResponse) => {
        this.loading = false;
        this.handleError(err, 'Impossible de charger la liste des comptes.');
      },
    });
  }

  createUser(): void {
    if (this.saving) return;
    this.saving = true;
    this.error = '';
    this.feedback = '';
    const payload = {
      name: this.createForm.name.trim(),
      email: this.createForm.email.trim(),
      password: this.createForm.password,
      role: this.createForm.role,
      exploitation_id: this.createForm.exploitation_id ? Number(this.createForm.exploitation_id) : null,
    };
    this.http.post<ManagedUser>('/api/users', payload).subscribe({
      next: () => {
        this.saving = false;
        this.showCreate = false;
        this.createForm = { name: '', email: '', password: '', role: 'agent', exploitation_id: '' };
        this.feedback = 'Compte créé avec succès.';
        this.loadUsers(1);
      },
      error: (err: HttpErrorResponse) => {
        this.saving = false;
        this.handleError(err, 'Impossible de créer ce compte.');
      },
    });
  }

  startEdit(user: ManagedUser): void {
    this.editingId = user.id;
    this.editRole = user.role === 'agent' ? 'agent' : 'responsable';
    this.editExploitationId = user.exploitation_id ? String(user.exploitation_id) : '';
    this.error = '';
    this.feedback = '';
  }

  cancelEdit(): void {
    this.editingId = null;
  }

  saveEdit(user: ManagedUser): void {
    if (this.saving) return;
    this.saving = true;
    this.error = '';
    const payload = {
      role: this.editRole,
      exploitation_id: this.editExploitationId ? Number(this.editExploitationId) : null,
    };
    this.http.patch<ManagedUser>(`/api/users/${user.id}`, payload).subscribe({
      next: (updated) => {
        this.saving = false;
        this.editingId = null;
        this.users = this.users.map((item) => (item.id === updated.id ? updated : item));
        this.feedback = `Compte ${updated.name} mis à jour.`;
        this.cdr.markForCheck();
      },
      error: (err: HttpErrorResponse) => {
        this.saving = false;
        this.handleError(err, 'Impossible de mettre à jour ce compte.');
      },
    });
  }

  roleLabel(role: UserRole): string {
    if (role === 'administrateur') return 'Administrateur';
    if (role === 'agent') return 'Agent';
    return 'Responsable';
  }

  private handleError(err: HttpErrorResponse, fallback: string): void {
    if (err.status === 401) {
      void this.router.navigateByUrl('/connexion');
      return;
    }
    if (err.status === 403) {
      this.error = 'Accès réservé à l’administrateur.';
    } else if (err.status === 422) {
      this.error = Object.values(err.error?.errors ?? {}).flat().join(' ') || err.error?.message || fallback;
    } else {
      this.error = fallback;
    }
    this.cdr.markForCheck();
  }
}
