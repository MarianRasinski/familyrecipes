# three.js (fest eingebunden, ohne npm)

- Version: **0.187.0** (MIT-Lizenz, siehe `LICENSE`)
- Quelle: offizielles npm-Paket https://registry.npmjs.org/three/-/three-0.187.0.tgz
  (SHA-1 `face29ee2de9bcc31a1b573a76f224e35e0b2894`), daraus unverändert `build/three.module.js` und
  `build/three.core.js` (das npm-Paket enthält keine minifizierten Builds).
- Genutzt von `public/js/exercise-animation.js` (3D-Übungsanimationen), geladen als ES-Modul – kein CDN.

Aktualisieren: neues Archiv von registry.npmjs.org laden, Prüfsumme mit `dist.shasum` aus
`https://registry.npmjs.org/three/<version>` vergleichen, beide Dateien + LICENSE ersetzen, Version hier und den
Cache-Parameter in `resources/views/components/exercise-animation.blade.php` anpassen.
