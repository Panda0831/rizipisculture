import { Routes } from '@angular/router';
import { LoginComponent } from './pages/login.component';
import { ExploitationDetailComponent } from './pages/exploitation-detail.component';
import { ExploitationFormComponent } from './pages/exploitation-form.component';
import { ExploitationListComponent } from './pages/exploitation-list.component';
import { ResourceDetailComponent, ResourceFormComponent, ResourceListComponent } from './pages/resource-crud.component';
import { DashboardComponent } from './pages/dashboard.component';
import { CarnetSanitaireComponent } from './pages/carnet-sanitaire.component';
import { MouvementsStockComponent } from './pages/mouvements-stock.component';
import { PilotageBassinsComponent } from './pages/pilotage-bassins.component';
import { RapportExecutifComponent } from './pages/rapport-executif.component';
import { SimulateurComponent } from './pages/simulateur.component';
import { UserManagementComponent } from './pages/user-management.component';

export const routes: Routes = [
  { path: '', pathMatch: 'full', redirectTo: 'dashboard' },
  { path: 'connexion', component: LoginComponent },
  { path: 'dashboard', component: DashboardComponent },
  { path: 'pilotage-bassins', component: PilotageBassinsComponent },
  { path: 'simulateur', component: SimulateurComponent },
  { path: 'rapport-executif', component: RapportExecutifComponent },
  { path: 'admin/utilisateurs', component: UserManagementComponent },
  { path: 'carnet-sanitaire', component: CarnetSanitaireComponent },
  { path: 'mouvements-stock', component: MouvementsStockComponent },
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
