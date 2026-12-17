import { HttpErrorResponse } from '@angular/common/http';
import { ChangeDetectorRef, Component, inject } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AuthService } from '../core/auth.service';

@Component({
  selector: 'app-login',
  imports: [FormsModule, RouterLink],
  template: `
    <section class="login-shell">
      <aside class="login-visual" aria-label="Présentation de RiziPisciculture">
        <svg class="water-contours" viewBox="0 0 600 600" fill="none" aria-hidden="true">
          <path d="M-40 440C80 390 190 470 310 420C430 370 520 430 640 380" stroke="rgba(255,255,255,0.09)" stroke-width="1.5"/>
          <path d="M-40 485C95 435 205 515 325 465C445 415 535 475 640 425" stroke="rgba(255,255,255,0.07)" stroke-width="1.5"/>
          <path d="M-40 530C110 480 220 560 340 510C460 460 550 520 640 470" stroke="rgba(255,255,255,0.05)" stroke-width="1.5"/>
          <circle cx="460" cy="140" r="110" stroke="rgba(111,209,196,0.14)" stroke-width="1"/>
          <circle cx="460" cy="140" r="165" stroke="rgba(111,209,196,0.08)" stroke-width="1"/>
        </svg>

        <div class="visual-inner">
          <a class="brand" routerLink="/exploitations">
            <span class="brand-mark" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M2 15c2.5-2 5-2 7.5 0s5 2 7.5 0 3.5-1.5 5 0" />
                <path d="M2 20c2.5-2 5-2 7.5 0s5 2 7.5 0 3.5-1.5 5 0" />
                <path d="M12 11c0-4 3-7 7-7-1 4-3 7-7 7z" />
                <path d="M12 11c0-3-2-5.5-5-6 0 3.5 2 6 5 6z" />
              </svg>
            </span>
            <span>RiziPisciculture</span>
          </a>

          <div class="visual-copy">
            <h1>Pilotez vos bassins, cycles et récoltes en un seul espace.</h1>
            <p>Suivi quotidien de la qualité de l’eau, maîtrise des stocks d’aliments et traçabilité complète de l’alevin jusqu’à la vente.</p>
          </div>

          <ul class="visual-points">
            <li>Surveillance de l’oxygène dissous et carnet sanitaire</li>
            <li>Calcul de marge, FCR et mouvements de stock</li>
            <li>Accès dédié par exploitation</li>
          </ul>
        </div>
      </aside>

      <div class="login-panel">
        <form class="login-card" (ngSubmit)="submit()">
          <p class="kicker">Espace de gestion</p>
          <h2>Connexion</h2>
          <p class="intro">Identifiez-vous pour accéder à vos exploitations aquacoles.</p>

          @if (error) {
            <div class="alert" role="alert">{{ error }}</div>
          }

          <div class="login-fields">
            <label class="field" for="email">
              Adresse e-mail
              <input id="email" name="email" type="email" [(ngModel)]="email" autocomplete="email" placeholder="nom@exploitation.mg" required>
            </label>

            <label class="field" for="password">
              Mot de passe
              <input id="password" name="password" type="password" [(ngModel)]="password" autocomplete="current-password" placeholder="••••••••" required>
            </label>
          </div>

          <button class="button primary full" type="submit" [disabled]="busy">
            {{ busy ? 'Connexion en cours…' : 'Se connecter' }}
          </button>
        </form>
      </div>
    </section>
  `,
  styles: [`
    .login-shell {
      min-height: 100vh;
      display: grid;
      grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
      background: var(--ivory-50);
    }
    .login-visual {
      position: relative;
      overflow: hidden;
      background: linear-gradient(155deg, var(--forest-950) 0%, var(--forest-900) 48%, var(--lagoon-700) 100%);
      color: #eef5f2;
      padding: 48px 52px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    .water-contours {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      object-fit: cover;
      pointer-events: none;
    }
    .visual-inner {
      position: relative;
      z-index: 1;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      height: 100%;
      max-width: 480px;
    }
    .brand {
      display: inline-flex;
      align-items: center;
      gap: 11px;
      color: #fff;
      text-decoration: none;
      font-family: var(--font-display);
      font-weight: 600;
      font-size: 1.15rem;
    }
    .brand-mark {
      display: grid;
      place-items: center;
      width: 38px;
      height: 38px;
      border-radius: 10px;
      background: rgba(255, 255, 255, 0.14);
      color: #8ee0d4;
    }
    .visual-copy h1 {
      margin: 0 0 16px;
      font-family: var(--font-display);
      font-size: clamp(1.85rem, 3vw, 2.5rem);
      font-weight: 600;
      line-height: 1.14;
      letter-spacing: -0.02em;
      color: #fff;
    }
    .visual-copy p {
      margin: 0;
      color: #c2d6ce;
      font-size: 0.98rem;
      line-height: 1.65;
    }
    .visual-points {
      margin: 0;
      padding: 0;
      list-style: none;
      display: grid;
      gap: 10px;
      border-top: 1px solid rgba(255, 255, 255, 0.14);
      padding-top: 22px;
      font-size: 0.86rem;
      color: #d6e6df;
    }
    .visual-points li {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .visual-points li::before {
      content: '';
      width: 7px;
      height: 7px;
      border-radius: 50%;
      background: #6fd1c4;
      flex-shrink: 0;
    }
    .login-panel {
      display: grid;
      place-items: center;
      padding: 36px 24px;
    }
    .login-card {
      width: min(100%, 420px);
      background: var(--surface);
      padding: 40px 36px;
      border: 1px solid var(--border-stone);
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-md);
    }
    .login-card h2 {
      margin: 0;
      font-family: var(--font-display);
      font-size: 1.85rem;
      font-weight: 600;
      color: var(--forest-900);
      letter-spacing: -0.02em;
    }
    .intro {
      color: var(--ink-400);
      line-height: 1.55;
      margin: 8px 0 26px;
      font-size: 0.9rem;
    }
    .login-fields {
      display: grid;
      gap: 18px;
    }
    .full {
      width: 100%;
      margin-top: 24px;
      min-height: 44px;
    }
    @media (max-width: 860px) {
      .login-shell {
        grid-template-columns: 1fr;
      }
      .login-visual {
        padding: 28px 24px;
      }
      .visual-copy, .visual-points {
        display: none;
      }
      .login-panel {
        padding: 28px 16px 40px;
      }
      .login-card {
        padding: 28px 22px;
      }
    }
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
