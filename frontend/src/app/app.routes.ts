import { Routes } from '@angular/router';
import { LoginComponent } from './pages/login.component';
import { ExploitationDetailComponent } from './pages/exploitation-detail.component';
import { ExploitationFormComponent } from './pages/exploitation-form.component';
import { ExploitationListComponent } from './pages/exploitation-list.component';
import { ResourceDetailComponent, ResourceFormComponent, ResourceListComponent } from './pages/resource-crud.component';

export const routes: Routes = [
  { path: '', pathMatch: 'full', redirectTo: 'exploitations' },
  { path: 'connexion', component: LoginComponent },
  { path: 'exploitations', component: ExploitationListComponent },
  { path: 'exploitations/nouvelle', component: ExploitationFormComponent },
  { path: 'exploitations/:id/modifier', component: ExploitationFormComponent },
  { path: 'exploitations/:id', component: ExploitationDetailComponent },
  { path: 'gestion/:resource', component: ResourceListComponent },
  { path: 'gestion/:resource/nouveau', component: ResourceFormComponent },
  { path: 'gestion/:resource/:id/modifier', component: ResourceFormComponent },
  { path: 'gestion/:resource/:id', component: ResourceDetailComponent },
  { path: '**', redirectTo: 'exploitations' },
];
