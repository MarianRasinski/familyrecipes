# TODO – Ausbau zum Fitness- & Ernährungs-Wochenplaner

Stand: 08.11.2026 (Ende der Session). Jeder Schritt ist für sich nutzbar und bekommt Tests.
Grundsatz: **Jedes Familienmitglied hat einen eigenen Plan und eigene Ziele** (neue Tabellen mit `user_id`, nur selbst
sichtbar – auch der Admin sieht fremde Pläne/Profile/Trainings nicht). Alle Berechnungen sind Orientierungswerte und
zeigen ihren Rechenweg.

## Übergabe (für die nächste Session)

**Stand:** Grundversion fertig (Nährwerte, Profil & Tagesbudget, „Mein Plan“, Dashboard „Mein Tag“, Rezeptfilter,
Portionen umrechnen) plus Training (Trainingsplan, Protokoll mit Verlauf, Übungsbilder, Muskelkarte).
Am 27.11.2026 das Original (tianvay/familyrecipes) übernommen: wählbares Design (Papier hell / Catppuccin Mocha
dunkel / automatisch), gleichzeitige Zubereitungsschritte im Kochmodus, alle Familienrezepte im `RecipeSeeder`.
Fork-Seiten dabei auf Theme-Farben umgestellt (`bg-surface`, `text-on-accent`). Die 18 fehlenden Seeder-Rezepte sind
in der lokalen DB (jetzt 28 Rezepte); Sicherung davor: `storage/app/backups/vor-seeder-2026-11-27.sql` (nicht im Git).
Danach (ebenfalls 27.11.) „Rezepte teilen“ aus dem Original übernommen und erweitert: Der Rezepttext trägt die
Lebensmittel-Zuordnungen im Abschnitt „Nährwerte (BLS 4.0)“ mit, der Import übernimmt sie; das Original kann solche
Texte weiterhin einlesen (siehe README „Rezepte teilen“).
Alles committet und nach `origin/master` gepusht, 333 Tests grün, Pint sauber, Klassen-Check ohne Funde.
Alle Migrationen bis `2026_11_27_000001` sind auf der lokalen DB ausgeführt. Testdaten von Claude sind gelöscht.
Ebenfalls 27.11.: **3D-Animationen für alle 20 Übungen** (three.js fest unter `public/vendor/three/`, Daten in
`config/exercise_animations.php`, Geräte + Rudergerät, SVG bleibt Fallback) – im eingebauten Browser (WebGL) jede
Übung Haltung für Haltung, hell/dunkel und in Handygröße geprüft, 339 Tests grün.
Danach (27.11.) **Kettlebell Halo** als 21. Übung ergänzt (Katalog, Bild, 3D), 340 Tests grün, Katalog lokal importiert.
Zuletzt (27.11.) **Kettlebell Trizeps Curls liegend** und **Overhead Trizeps Curls** (beidhändig) als 22./23. Übung,
im eingebauten Browser in Handygröße geprüft. Knopf „Anhalten“ steht jetzt unter dem Bild neben der Phase (verdeckte
vorher bei Über-Kopf-Übungen den Kopf).
Danach (27.11.) aus dem Original **Einkaufsliste: Einkaufstage frei wählbar** übernommen (Merge ohne Konflikte,
„Von“/„Bis einschließlich“ bis Sonntag der nächsten Woche, `?von=…&bis=…`), 344 Tests grün. Quelle bleibt der
Familien-Essensplan; persönliche Pläne → „Einkaufsliste 2.0“.
**Offen beim Nutzer:** auf echtem iPhone/iPad ansehen (Flüssigkeit, Akku, ob die Bewegungen stimmen).

**Original später erneut übernehmen:** `git fetch upstream` → `git merge upstream/master` (Remote `upstream` ist
eingerichtet), danach Klassen-Check, Tests, `php artisan migrate --force`; neue Seeder-Rezepte mit
`php artisan db:seed --class=RecipeSeeder --force` einspielen (überspringt vorhandene Titel; vorher DB sichern).
Der Build `public/build` kommt aus dem Original – der Fork ändert `resources/css|js` bisher nicht, daher keine Konflikte.

**Offen beim Nutzer:**
- Dunkles Design auf den Fork-Seiten (Mein Plan, Training, Protokoll, Profil, Nährwerte) ansehen – bisher nur
  die hellen Seiten per Screenshot geprüft.
- Die 18 neuen Rezepte haben noch keine Lebensmittel-Zuordnung (→ „Nährwerte prüfen“). „Essen bestellen“ ist im
  Original ein Platzhalter für den Essensplan, kein echtes Rezept – behalten oder löschen.
- Rezepte unter „Nährwerte prüfen“ (`/naehrwerte`) Lebensmitteln zuordnen – bisher haben nur wenige Rezepte
  Nährwerte, daher findet „High Protein“/„Low Carb“ kaum etwas und „Mein Plan“ zeigt oft „ohne Nährwerte“.
- Auf echten iPhones/iPads testen (bisher nur Headless-Edge-Screenshots bei 520 px): Mein Plan, Training,
  Protokoll (viel Tippen im Training), Profil, Startseite.
- In der DB liegt ein **nicht abgeschlossenes Training des Accounts „marian“** (08.11., 21:48) – echte Daten des
  Nutzers, nicht anfassen.

**Empfohlene nächste Schritte** (ohne Build machbar, nach Nutzen sortiert):
1. Trainingstage-Anzahl im Profil aus dem Wochenplan übernehmen (heute nur Hinweis bei Abweichung) – klein.
2. „Mein Plan“: Tag/Mahlzeit kopieren („wie gestern“) – spart am meisten Tipparbeit.
3. Gewicht mit Datum speichern → Fortschritt (Gewichtsverlauf als `<x-progress-chart>`, Ziel vs. geplant).
4. Belastungsübersicht der Woche (Muskelkarte über alle geplanten Einheiten bzw. das Protokoll).
5. Einkaufsliste 2.0 aus den persönlichen Plänen.
Größere Brocken mit Build (neues JS): Pausen-Timer im Protokoll, Drag & Drop im Planer.

**Werkzeuge:** `python scripts/dev/check-tailwind-classes.py` (Klassen im Build?), `scripts/dev/screenshot.sh`
(Seite als Handy-Screenshot) – Details in CLAUDE.md („Prüfen im Browser“, „Stolpersteine“).

## Erledigt

- [x] **Fork-Grundlagen:** lokale Datenbank (127.0.0.1, getrennt von der Familien-DB des Originals),
      `.env.example`, README/CLAUDE.md an den Fork angepasst, dieses TODO angelegt.
- [x] **Server-Autostart (Skript):** `scripts/windows/Install-Server.ps1` – Apache/MariaDB als Dienste, PHP im PATH,
      Firewall (einmal als Administrator ausführen).
- [x] **Übungskatalog:** Tabellen `exercises`, `equipment`, `muscle_groups` (+ Pivots), Import
      `php artisan exercises:import` aus `database/data/exercises/*.json` (Quelle: `TrainJ/Unbenannt.txt`),
      Seiten „Übungen“ mit Filtern (Muskelgruppe, Gerät, Stufe, nur vorhandene Geräte).
- [x] **Nährwertbasis Teil 1 – Lebensmittel:** BLS 4.0 (MRI, frei nutzbar) → `database/data/foods/bls_4_0.csv`
      (7.140 Lebensmittel, je 100 g) per `scripts/bls/convert.py`; Tabelle `foods`, `php artisan foods:import`,
      `Nutrients` (fehlende Werte → „geschätzt“), Seite „Lebensmittel & Nährwerte“. Suche berücksichtigt Synonyme.
- [x] **Nährwertbasis Teil 2 – Rezepte berechnen:** Zutat ↔ Lebensmittel, Gewichtsschätzung (`IngredientWeight`),
      Vorschläge (`FoodMatcher`), `RecipeNutrition`, Nährwerte pro Portion auf der Rezeptseite, Zuordnungsassistent
      `/rezepte/{rezept}/naehrwerte`, Übersicht „Nährwerte prüfen“ (`/naehrwerte`).
- [x] **Rezepte filtern & umrechnen:** Nährwerte auf den Rezeptkarten, Filter High Protein/Low Carb/Schnell
      (`RecipeFilter`), Portionen umrechnen auf der Rezeptseite (− / +, `?portionen=`).
- [x] **Profil & Ziele mit Tagesbudget:** `/profil`, `body_profiles`; `EnergyBudget` (Mifflin-St Jeor × PAL ± Ziel =
      Ruhetag, + Trainingsverbrauch = Trainingstag, Wochenschnitt, Makros), eigenes Budget optional, Rechenweg, Warnung.
- [x] **Persönlicher Wochenplaner „Mein Plan“:** `/mein-plan`, Frühstück/Mittag/Abend/Snacks mit Rezepten oder
      Lebensmitteln, Nährwerte je Eintrag/Mahlzeit/Tag, Abgleich mit dem Tagesbudget, Trainingstage pro Tag.
- [x] **Dashboard „Mein Tag“** auf der Startseite: Fortschrittsringe, verbleibende kcal, Trainings-/Ruhetag,
      heutige Mahlzeiten, Wochenbalken, „Heute trainieren“ mit Start-Knopf.
- [x] **Trainingsplan:** Einheiten aus dem Katalog (Sätze, Ziel, Pause, Notiz, Reihenfolge), Vorlage „Ganzkörper“
      nach Stufe, Wochenplan je Wochentag; geplante Tage sind in „Mein Plan“ automatisch Trainingstage
      (Abweichung pro Tag möglich).
- [x] **Trainingsprotokoll:** Training starten (Gewicht vom letzten Mal vorausgefüllt), Sätze eintragen/abhaken,
      Sätze hinzufügen/entfernen, abschließen (→ Trainingstag), Protokoll-Übersicht, „Mein Verlauf“ mit Diagramm.
- [x] **Übungsbilder & Muskelkarte:** Strichfiguren Start → Ende für alle Übungen
      (`config/exercise_illustrations.php`), Körper vorne/hinten mit Haupt-/Nebenmuskulatur
      (`config/muscle_map.php`), auf der Übungsseite und als Belastungsübersicht je Einheit.
- [x] **3D-Animationen (27.11.2026):** alle Übungen als three.js-Schleife auf der Übungsseite (Prototyp Bird Dog,
      danach Rest), Bewegungsdaten in `config/exercise_animations.php`, Renderer `public/js/exercise-animation.js` mit
      Kettlebell/Kurzhantel/Griffen/Rudergerät, automatischem Bodenkontakt und Kameraausschnitt, SVG als Fallback.
- [x] **Kettlebell Halo (27.11.2026):** 21. Übung im Katalog (Glocke kopfüber um den Kopf, erst links-, dann
      rechtsherum), Strichfigur von vorne (`kb-up`), 3D-Animation mit per IK berechneten Haltungen (Hände bleiben an
      der Glocke); Haltezeit 0 in der Timeline = fließender Lauf ohne Stopp. „je Richtung“ zählt als pro Seite.
- [x] **Trizeps Curls (27.11.2026):** „Kettlebell Trizeps Curls liegend“ (Skull Crusher auf der Matte) und
      „Kettlebell Overhead Trizeps Curls“ (stehend), beide beidhändig an den Griffhörnern; Strichfiguren und
      3D-Haltungen per IK (Hände treffen sich mittig, `wrist_r` hält die Glocke hängend).
- [x] **Prüfwerkzeuge:** `scripts/dev/check-tailwind-classes.py`, `scripts/dev/screenshot.sh`.
- [x] **Original übernommen (27.11.2026):** Design wählbar (Catppuccin Mocha), gleichzeitige Schritte,
      Familienrezepte im Seeder; Fork-Seiten auf Theme-Farben, 18 Rezepte in die lokale DB eingespielt.
- [x] **Rezepte teilen mit Nährwerten (27.11.2026):** Teilen/Import aus dem Original + Abschnitt „Nährwerte (BLS 4.0)“
      mit Lebensmittel-Zuordnungen; Import übernimmt sie, bleibt mit dem Original kompatibel.

## Offen – Ernährung & Planung

- [ ] **Rezeptdatenbank**
  - [ ] Synonymliste nach echten Zuordnungen erweitern (häufige Korrekturen im Assistenten übernehmen)
  - [ ] vegetarisch/vegan je Lebensmittel (aus Gruppe ableiten, Gerichte prüfen) → Filter; Meal Prep geeignet (Feld)
  - [ ] Portionen: Stückzahlen runden („1,25 Knoblauchzehe“), Mengen im Text der Schritte und im Kochmodus umrechnen
  - [ ] Handangaben `calories`/`protein` entfernen oder nur noch als Fallback nutzen
- [ ] **Profil & Ziele**
  - [ ] Trainingstage-Anzahl aus dem Wochenplan übernehmen (statt eigener Zahl im Profil)
  - [ ] Makro-Ziele selbst festlegen (heute nur das kcal-Budget; Eiweiß/Fett werden immer berechnet)
  - [ ] Gewicht mit Datum speichern statt überschreiben → Grundlage für „Fortschritt“
- [ ] **Mein Plan**
  - [ ] Tag/Mahlzeit kopieren („wie gestern“), Einträge zwischen Mahlzeiten verschieben
  - [ ] Eigene Lebensmittel/Fertigprodukte anlegen (z. B. Proteinriegel mit Herstellerangaben)
  - [ ] Verhältnis zum Familien-Essensplan klären (Gericht des Tages als Vorschlag fürs Abendessen übernehmen?)
  - [ ] Drag & Drop am Desktop (braucht neues JS → Build auf einem Rechner mit Node)
- [ ] **Dashboard:** Hinweis auf Rezepte ohne Nährwerte im eigenen Plan, Gewichtsverlauf
- [ ] **Einkaufsliste 2.0:** Mengen nach Portionen, Kategorien (aus `foods`), Abhaken speichern,
      manuelle Einträge, Druckansicht/Export; Quelle = persönliche Pläne (eine Person oder ganze Familie)
- [ ] **Meal-Prep-Planer:** vorbereitbare Gerichte, gemeinsame Zutaten, Vorbereitungsplan,
      Lagerung/Haltbarkeit (neue Felder am Rezept)
- [ ] **Fortschritt:** Gewichtsverlauf, Ziel vs. geplant/gegessen, Diagramme

## Offen – Training

- [ ] 3D-Animationen: auf echtem iPhone/iPad prüfen und Bewegungen nach Rückmeldung verfeinern (z. B. Clean and Press:
      Glocke über Kopf, Rudern: Griffhöhe). Neue Übungen brauchen eine Animation (Test). Optional: Apache
      `mod_deflate` für `.js` einschalten (three.js 2,1 MB → ~0,4 MB beim ersten Laden); kleines Vorschaubild im Katalog.
- [ ] Belastungsübersicht für die ganze Woche (alle geplanten Einheiten bzw. das Protokoll)
- [ ] Weitere Vorlagen (Ober-/Unterkörper, Push/Pull), Einheit kopieren
- [ ] Übungen im Browser anlegen/bearbeiten (heute nur per Import; dann auch Übungsbild und Muskelzuordnung pflegen)
- [ ] Optional: eigene Fotos/GIFs je Übung (in der DB wie Rezeptfotos) oder Video-Link; Übungsbild klein im Katalog
- [ ] Empfehlungen vor/nach dem Training
- [ ] Pausen-Timer zwischen Sätzen (braucht JS → Build)

## Bekannte Grenzen / Notizen

- Auf dem PC ist absichtlich kein Node installiert → `public/build` wird bei jeder Design-Änderung mit ins Git
  eingetragen – **das bleibt so** (Entscheidung 08.11.2026, kein automatischer Build über GitHub Actions o. Ä.).
  Alle Fork-Seiten nutzen nur Klassen aus dem bestehenden Build (`scripts/dev/check-tailwind-classes.py`);
  neue Klassen oder JS-Module erst nach einem Build auf einem Rechner mit Node, der `public/build` mitcommittet.
- Übungsbilder sind einfache Strichfiguren (Gedächtnisstütze, keine genaue Technikanleitung).
- Gerätevariante „Verstellbare Kurzhanteln“ erscheint als Ausführung „Verstellbare“.
