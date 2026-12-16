# Frontend Angular

Pour installer les dépendances et préparer aussi Laravel, suivre le guide principal :
[`../README.md`](../README.md). La commande `npm start` lance Angular avec le proxy local
vers l'API Laravel (`http://127.0.0.1:8000`) ; démarrer d'abord Laravel avec `php artisan serve`.

Depuis ce dossier :

```bash
npm ci
npm start
```

Ouvrir `http://localhost:4200`. Le fichier `proxy.conf.json` transmet `/api`, `/login` et
`/logout` au backend pour conserver le flux de session et le cookie XSRF.

Compilation de production :

```bash
npm run build
```
