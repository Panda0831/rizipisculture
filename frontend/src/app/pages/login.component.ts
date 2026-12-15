import { HttpErrorResponse } from '@angular/common/http';
import { ChangeDetectorRef, Component, inject } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AuthService } from '../core/auth.service';

@Component({
  selector: 'app-login',
  imports: [FormsModule, RouterLink],
  template: `
    <section class="login-page">
      <form class="login-card" (ngSubmit)="submit()">
        <a class="brand" routerLink="/exploitations"><span class="brand-mark">R</span> RiziPisciculture</a>
        <p class="eyebrow">ESPACE DE GESTION</p>
        <h1>Bienvenue</h1>
        <p class="intro">Connectez-vous pour gérer vos exploitations aquacoles.</p>
        @if (error) { <p class="alert" role="alert">{{ error }}</p> }
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" [(ngModel)]="email" autocomplete="email" required>
        <label for="password">Mot de passe</label>
        <input id="password" name="password" type="password" [(ngModel)]="password" autocomplete="current-password" required>
        <button class="button primary full" type="submit" [disabled]="busy">{{ busy ? 'Connexion…' : 'Se connecter' }}</button>
      </form>
    </section>
  `,
  styles: [`
    .login-page{min-height:100vh;display:grid;place-items:center;padding:24px;background:#f4f7f2}
    .login-card{width:min(100%,430px);background:#fff;padding:40px;border:1px solid #e4e9e1;border-radius:18px;box-shadow:0 18px 55px #16351a12}
    .brand{display:flex;align-items:center;gap:10px;color:#193b2a;text-decoration:none;font-weight:750;font-size:17px;margin-bottom:38px}
    .brand-mark{display:grid;place-items:center;width:34px;height:34px;border-radius:11px;background:#dff2df;color:#247344}
    .eyebrow{font-size:11px;letter-spacing:.12em;font-weight:750;color:#578366;margin:0 0 9px}
    h1{font-size:30px;letter-spacing:-.04em;margin:0;color:#1c3024}
    .intro{color:#728077;line-height:1.55;margin:9px 0 25px}
    label{display:block;font-size:13px;font-weight:650;color:#35463b;margin:17px 0 7px}
    input{width:100%;box-sizing:border-box;padding:12px 13px;border:1px solid #dce4dc;border-radius:9px;font:inherit;outline:none}
    input:focus{border-color:#4a9963;box-shadow:0 0 0 3px #4a996322}
    .button{border:0;border-radius:9px;padding:12px 16px;font:inherit;font-weight:700;cursor:pointer}
    .primary{background:#267347;color:white}.primary:disabled{opacity:.65;cursor:wait}.full{width:100%;margin-top:24px}
    .alert{background:#fff0ed;color:#a73c2a;padding:11px 13px;border-radius:8px;font-size:13px}
    @media(max-width:480px){.login-card{padding:28px 22px}}
  `],
})
export class LoginComponent {
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  private readonly cdr = inject(ChangeDetectorRef);
  email = '';
  password = '';
  error = '';
  busy = false;

  submit(): void {
    this.error = '';
    this.busy = true;
    this.auth.login(this.email, this.password).subscribe({
      next: () => void this.router.navigateByUrl('/exploitations'),
      error: (error: HttpErrorResponse) => {
        this.error = error.status === 422
          ? 'Adresse e-mail ou mot de passe incorrect.'
          : 'Connexion impossible. Vérifiez que le serveur est démarré et réessayez.';
        this.busy = false;
        this.cdr.markForCheck();
      },
      complete: () => { this.busy = false; },
    });
  }
}
