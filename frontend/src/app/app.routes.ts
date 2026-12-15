import { Routes } from '@angular/router';
import { LoginComponent } from './pages/login.component';
import { ExploitationDetailComponent } from './pages/exploitation-detail.component';
import { ExploitationFormComponent } from './pages/exploitation-form.component';
import { ExploitationListComponent } from './pages/exploitation-list.component';

export const routes: Routes = [
  { path: '', pathMatch: 'full', redirectTo: 'exploitations' },
  { path: 'connexion', component: LoginComponent },
  { path: 'exploitations', component: ExploitationListComponent },
  { path: 'exploitations/nouvelle', component: ExploitationFormComponent },
  { path: 'exploitations/:id/modifier', component: ExploitationFormComponent },
  { path: 'exploitations/:id', component: ExploitationDetailComponent },
  { path: '**', redirectTo: 'exploitations' },
];
