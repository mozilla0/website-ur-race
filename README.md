# Kehrenkönig – Website

Website zum Spiel [Kehrenkönig](https://mozilla0.github.io/game-ur-race/) (Spiel-Repo: [`mozilla0/game-ur-race`](https://github.com/mozilla0/game-ur-race)).
Statische Seite mit [Astro](https://astro.build). Kein CMS, keine Datenbank, keine Cookies. Das Spiel selbst bleibt auf GitHub Pages, die Website verlinkt nur darauf.

| Seite | Datei |
|---|---|
| Startseite | `src/pages/index.astro` |
| Anleitung | `src/pages/anleitung.astro` |
| Hilfe | `src/pages/hilfe.astro` |
| Ideen-Formular | `src/pages/ideen/index.astro` und `public/idee.php` |
| Impressum, Datenschutz | `src/pages/impressum.astro`, `src/pages/datenschutz.astro` |

## Entwickeln

Braucht Node.js 22.23.4 oder neuer.

```bash
npm install
npm run dev        # http://localhost:4321
npm run build      # fertige Seite in dist/
```

Das Formular braucht PHP. Zum Ausprobieren: `npm run build && php -S localhost:8000 -t dist`.

## Ändern

- **Texte:** direkt in den Seiten oben, Listen wie Tasten oder Fragen stehen jeweils am Anfang der Datei
- **Impressum, Adresse des Spiels:** `src/config.ts`
- **Bilder:** `src/assets/bilder/`, gleicher Dateiname ersetzt das Bild, Astro macht kleine WebP-Dateien daraus
- **Farben und Schrift:** `src/styles/global.css`
- **Film auf der Startseite:** `public/titel.mp4`, Standbild dazu `src/assets/bilder/titel.jpg`

## Veröffentlichen bei METANET

Bei jedem Push auf `main` baut die GitHub Action `.github/workflows/build.yml` die Seite und legt das Ergebnis in den Branch `dist`. Der Webspace holt nur diesen Branch, Node.js braucht es dort nicht.

1. **Domain:** voreingestellt ist `https://xn--kehrenknig-kcb.ch`, das ist kehrenkönig.ch in der technischen Schreibweise.
2. **GitHub:** Settings → Secrets and variables → Actions → Variables:
   - `SITE_URL`: nur nötig, wenn die Website unter einer anderen Adresse läuft
   - `SITE_PUBLIC`: `true`, sobald Suchmaschinen die Seite aufnehmen dürfen. Ohne diese Variable bleibt sie für Google gesperrt.
3. **Plesk:** bei der Domain **Git** öffnen, `https://github.com/mozilla0/website-ur-race.git` als entferntes Repository eintragen, Branch `dist` wählen, Zielordner ist der Webordner (meist `httpdocs`), automatisch bereitstellen.
4. **Webhook:** die Webhook-Adresse aus Plesk auf GitHub unter Settings → Webhooks eintragen. Dann ist jede Änderung nach dem Bau von selbst online.
5. **PHP** 8.1 oder neuer und **HTTPS** für die Domain einschalten.

### Ideen-Briefkasten

`public/idee.php` schickt jede Einsendung per E-Mail weiter und speichert nichts. Die Empfängeradresse gehört nicht ins öffentliche Repo, sondern in eine Datei `ideen-config.php` auf dem Webspace, **neben** dem Webordner (nicht darin):

```php
<?php return [
  'an'  => 'empfaenger@beispiel.ch',
  'von' => 'website@xn--kehrenknig-kcb.ch', // Postfach oder Alias der eigenen Domain
];
```

Umlaute in der Domain am besten so schreiben wie hier (`xn--…`). Solange die Datei fehlt, sagt das Formular, dass der Briefkasten noch nicht eingerichtet ist. Gegen Spam gibt es ein unsichtbares Feld und höchstens 40 Einsendungen pro Stunde (`PRO_STUNDE`).

## Rechte

Code unter der MIT-Lizenz. Schriften: Lilita One und Nunito (SIL Open Font License). Alle Bilder stammen aus dem Spiel.
