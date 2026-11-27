<?php

/*
 * 3D-Animationen der Übungen (three.js, `public/js/exercise-animation.js`). Schlüssel = Slug der Übung.
 * Übungen ohne Eintrag zeigen weiter nur die SVG-Strichfiguren aus `config/exercise_illustrations.php`;
 * die bleiben auch der Fallback (kein WebGL, JS-Fehler).
 *
 * Die Figur ist ein fester Gliederbau (Maße in Metern, ~1,75 m groß), alle Gelenke stehen in der Grundhaltung
 * auf 0°: aufrecht stehen, Arme hängen, Blick in +X. Koordinaten: Y nach oben, X = Blickrichtung der Figur,
 * +Z = rechte Körperseite (die Kamera schaut von rechts vorne). Eine Drehung um Z mit positivem Winkel
 * kippt ein Glied von „nach unten“ in Richtung „nach vorne“ (+X), negative Winkel nach hinten.
 * Becken: −Z = vorbeugen (−90 = Bauchlage, Kopf vorne), +90 = Rückenlage mit dem Kopf nach −X.
 * Um X: Arm/Bein seitlich (rechts: negativ = nach außen), um Y: Drehung um die eigene Achse (Rumpf: + = nach links).
 *
 * Gelenke (siehe App\Support\Training\ExerciseAnimation::JOINTS):
 *   root (Becken: 'rot' => [x, y, z] in Grad, optional 'pos' => [x, y, z] in m), spine, neck,
 *   shoulder_l/_r, elbow_l/_r, wrist_l/_r (dreht Hand + Gerät), hip_l/_r, knee_l/_r, ankle_l/_r
 *   → je [x, y, z] in Grad (Euler XYZ, relativ zum übergeordneten Glied). Fehlende Gelenke stehen auf 0°.
 *
 * Aufbau eines Eintrags (alles außer poses/timeline optional):
 *   'camera'   => 'direction' (vom Ziel zur Kamera, Standard [0.4, 0.3, 1]); 'target'/'size' werden sonst aus allen
 *                 Haltungen berechnet (Bereich, der immer ganz sichtbar ist; Abstand passt sich dem Seitenverhältnis an).
 *   'scene'    => 'mat' (Matte), 'rower' (Rudergerät, Sitz folgt dem Becken, Kette zum Griff) oder null.
 *   'anchor'   => Gelenke, die bei x = 0 stehen bleiben (Standard: beide Knöchel; liegend z. B. ['root']).
 *                 Je Haltung überschreibbar ('anchor' => ['ankle_r'] beim Ausfallschritt links).
 *                 Ohne 'pos' liegt der tiefste Körperpunkt automatisch auf dem Boden bzw. der Matte.
 *   'props'    => Geräte: ['type' => kettlebell|dumbbell|handles|bar, 'on' => Gelenk (ohne = fest im Raum),
 *                 'offset' => [x, y, z] im Gelenk, 'axis' => x|z (Richtung des Griffs, Standard z)].
 *   'poses'    => benannte Haltungen; 'extends' => 'andere' übernimmt deren Gelenke und überschreibt einzelne.
 *   'timeline' => Schleife aus [Haltung, Sekunden hin, Sekunden halten, Beschriftung?]. Vom letzten Eintrag geht es
 *                 mit der Dauer des ersten zurück zum Anfang. Das Standbild (reduzierte Bewegung) ist der zweite
 *                 Eintrag, sonst der erste. Haltezeit 0 = kein Halt: Bewegungen direkt hintereinander bilden einen Lauf,
 *                 der nur an Anfang und Ende abbremst (Kreise, z. B. kettlebell-halo).
 *
 * Neue Haltungen nachrechnen (Bodenkontakt, Lage der Hände/Füße): `python scripts/dev/animation-poses.py <slug>`.
 */

return [

    'goblet-squat' => [
        'props' => [
            ['type' => 'kettlebell', 'on' => 'spine', 'offset' => [0.26, 0.37, 0]],
        ],
        'poses' => [
            'stand' => [
                'shoulder_r' => [15, 0, 15],
                'elbow_r' => [-15, 0, 130],
                'shoulder_l' => [-15, 0, 15],
                'elbow_l' => [15, 0, 130],
            ],
            'squat' => [
                'root' => ['rot' => [0, 0, -30]],
                'neck' => [0, 0, 25],
                'shoulder_r' => [15, 0, 15],
                'elbow_r' => [-15, 0, 130],
                'shoulder_l' => [-15, 0, 15],
                'elbow_l' => [15, 0, 130],
                'hip_r' => [0, 0, 110],
                'knee_r' => [0, 0, -108],
                'ankle_r' => [0, 0, 28],
                'hip_l' => [0, 0, 110],
                'knee_l' => [0, 0, -108],
                'ankle_l' => [0, 0, 28],
            ],
        ],
        'timeline' => [
            ['stand', 1.0, 0.6, 'Aufrecht, Glocke vor der Brust'],
            ['squat', 1.6, 0.6, 'Hüfte nach hinten unten, Rücken gerade'],
        ],
    ],

    'kettlebell-swing' => [
        'props' => [
            ['type' => 'kettlebell', 'on' => 'wrist_r', 'offset' => [0, -0.02, -0.07]],
        ],
        'poses' => [
            'hike' => [
                'root' => ['rot' => [0, 0, -55]],
                'neck' => [0, 0, 25],
                'shoulder_r' => [13, 13, 30],
                'shoulder_l' => [-13, -13, 30],
                'hip_r' => [0, 0, 77],
                'knee_r' => [0, 0, -34],
                'ankle_r' => [0, 0, 12],
                'hip_l' => [0, 0, 77],
                'knee_l' => [0, 0, -34],
                'ankle_l' => [0, 0, 12],
            ],
            'top' => [
                'root' => ['rot' => [0, 0, 5]],
                'neck' => [0, 0, -2],
                'shoulder_r' => [13, 13, 83],
                'shoulder_l' => [-13, -13, 83],
                'hip_r' => [0, 0, -5],
                'hip_l' => [0, 0, -5],
            ],
        ],
        'timeline' => [
            ['hike', 0.75, 0.05, 'Hüfte nach hinten, Glocke zwischen die Beine'],
            ['top', 0.75, 0.15, 'Hüfte explosiv strecken – Glocke schwingt bis Brusthöhe'],
        ],
    ],

    'kettlebell-deadlift' => [
        'props' => [
            ['type' => 'kettlebell', 'on' => 'wrist_r', 'offset' => [0, -0.02, -0.07]],
        ],
        'poses' => [
            'bottom' => [
                'root' => ['rot' => [0, 0, -55]],
                'neck' => [0, 0, 35],
                'shoulder_r' => [13, 13, 55],
                'shoulder_l' => [-13, -13, 55],
                'hip_r' => [0, 0, 135.8],
                'knee_r' => [0, 0, -102],
                'ankle_r' => [0, 0, 21.2],
                'hip_l' => [0, 0, 135.8],
                'knee_l' => [0, 0, -102],
                'ankle_l' => [0, 0, 21.2],
            ],
            'top' => ['shoulder_r' => [13, 13, 0], 'shoulder_l' => [-13, -13, 0]],
        ],
        'timeline' => [
            ['bottom', 1.3, 0.6, 'Glocke zwischen den Füßen greifen, Rücken gerade'],
            ['top', 1.3, 0.6, 'Hüfte strecken, aufrecht stehen'],
        ],
    ],

    'kettlebell-reverse-lunge' => [
        'props' => [
            ['type' => 'kettlebell', 'on' => 'spine', 'offset' => [0.26, 0.37, 0]],
        ],
        'poses' => [
            'stand' => [
                'shoulder_r' => [15, 0, 15],
                'elbow_r' => [-15, 0, 130],
                'shoulder_l' => [-15, 0, 15],
                'elbow_l' => [15, 0, 130],
            ],
            'lunge-left' => [
                'root' => ['rot' => [0, 0, -5]],
                'shoulder_r' => [15, 0, 15],
                'elbow_r' => [-15, 0, 130],
                'shoulder_l' => [-15, 0, 15],
                'elbow_l' => [15, 0, 130],
                'hip_r' => [0, 0, 93],
                'knee_r' => [0, 0, -90],
                'ankle_r' => [0, 0, 2],
                'hip_l' => [0, 0, -17],
                'knee_l' => [0, 0, -78],
                'ankle_l' => [0, 0, 50],
                'anchor' => ['ankle_r'],
            ],
            'lunge-right' => [
                'root' => ['rot' => [0, 0, -5]],
                'shoulder_r' => [15, 0, 15],
                'elbow_r' => [-15, 0, 130],
                'shoulder_l' => [-15, 0, 15],
                'elbow_l' => [15, 0, 130],
                'hip_l' => [0, 0, 93],
                'knee_l' => [0, 0, -90],
                'ankle_l' => [0, 0, 2],
                'hip_r' => [0, 0, -17],
                'knee_r' => [0, 0, -78],
                'ankle_r' => [0, 0, 50],
                'anchor' => ['ankle_l'],
            ],
        ],
        'timeline' => [
            ['stand', 1.0, 0.5, 'Aufrecht, Glocke vor der Brust'],
            ['lunge-left', 1.4, 0.5, 'Links nach hinten, Knie Richtung Boden'],
            ['stand', 1.2, 0.5, 'Zurück in den Stand'],
            ['lunge-right', 1.4, 0.5, 'Rechts nach hinten, Knie Richtung Boden'],
        ],
    ],

    'kettlebell-clean-and-press' => [
        'props' => [
            ['type' => 'kettlebell', 'on' => 'wrist_r', 'offset' => [0, 0, 0.05], 'axis' => 'x'],
        ],
        'poses' => [
            'hang' => ['shoulder_r' => [-6, 0, 0], 'shoulder_l' => [6, 0, 0]],
            'dip' => [
                'root' => ['rot' => [0, 0, -25]],
                'neck' => [0, 0, 20],
                'shoulder_r' => [-6, 0, 15],
                'shoulder_l' => [6, 0, 20],
                'hip_r' => [0, 0, 60],
                'knee_r' => [0, 0, -50],
                'ankle_r' => [0, 0, 15],
                'hip_l' => [0, 0, 60],
                'knee_l' => [0, 0, -50],
                'ankle_l' => [0, 0, 15],
            ],
            'rack' => [
                'shoulder_r' => [-6, 0, 12],
                'elbow_r' => [0, 0, 160],
                'wrist_r' => [0, 0, -165],
                'shoulder_l' => [6, 0, 0],
            ],
            'overhead' => [
                'shoulder_r' => [-6, 0, 176],
                'elbow_r' => [0, 0, 2],
                'wrist_r' => [0, 0, -170],
                'shoulder_l' => [6, 0, 0],
            ],
        ],
        'timeline' => [
            ['hang', 1.0, 0.4, 'Glocke hängt am gestreckten Arm'],
            ['dip', 0.6, 0.1, 'Leicht in die Hüfte gehen'],
            ['rack', 0.7, 0.6, 'Umsetzen in die Rack-Position'],
            ['overhead', 0.9, 0.7, 'Über Kopf drücken'],
            ['rack', 0.9, 0.4, 'Zurück in die Rack-Position'],
        ],
    ],

    'kettlebell-floor-press' => [
        'camera' => ['direction' => [0.3, 0.4, 1]],
        'scene' => 'mat',
        'anchor' => ['root'],
        'props' => [
            ['type' => 'kettlebell', 'on' => 'wrist_r', 'offset' => [0, 0, 0.05], 'axis' => 'x'],
        ],
        'poses' => [
            'down' => [
                'root' => ['rot' => [0, 0, 90]],
                'shoulder_r' => [-40, 0, 0],
                'elbow_r' => [0, 0, 90],
                'wrist_r' => [0, 0, -170],
                'shoulder_l' => [35, 0, 0],
                'hip_r' => [0, 0, 45],
                'knee_r' => [0, 0, -90],
                'ankle_r' => [0, 0, -45],
                'hip_l' => [0, 0, 45],
                'knee_l' => [0, 0, -90],
                'ankle_l' => [0, 0, -45],
            ],
            'up' => [
                'root' => ['rot' => [0, 0, 90]],
                'shoulder_r' => [0, 0, 90],
                'wrist_r' => [0, 0, -170],
                'shoulder_l' => [35, 0, 0],
                'hip_r' => [0, 0, 45],
                'knee_r' => [0, 0, -90],
                'ankle_r' => [0, 0, -45],
                'hip_l' => [0, 0, 45],
                'knee_l' => [0, 0, -90],
                'ankle_l' => [0, 0, -45],
            ],
        ],
        'timeline' => [
            ['down', 1.4, 0.4, 'Ellbogen am Boden, Unterarm senkrecht'],
            ['up', 1.0, 0.5, 'Glocke senkrecht nach oben drücken'],
        ],
    ],

    'kettlebell-halo' => [
        // Haltungen per IK berechnet: Handmitte kreist um den Kopf (vorne vor dem Kinn, hinten eng am Nacken),
        // Glocke kopfüber zwischen den Händen; Haltezeit 0 = fließender Kreis ohne Stopp.
        'camera' => ['direction' => [0.5, 0.45, 1]],
        'props' => [
            ['type' => 'kettlebell', 'on' => 'wrist_r', 'offset' => [0, 0, -0.045]],
        ],
        'poses' => [
            'front' => ['shoulder_r' => [-50, 0, 75], 'elbow_r' => [0, 0, 113], 'wrist_r' => [-50, 6, -5], 'shoulder_l' => [50, 0, 75], 'elbow_l' => [0, 0, 113]],
            'left-22' => ['shoulder_r' => [-55, 6, 87], 'elbow_r' => [0, 0, 106], 'wrist_r' => [-54, 14, -3], 'shoulder_l' => [51, 12, 63], 'elbow_l' => [0, 0, 122]],
            'left-45' => ['shoulder_r' => [-59, 11, 101], 'elbow_r' => [0, 0, 102], 'wrist_r' => [-56, 25, -4], 'shoulder_l' => [48, 25, 54], 'elbow_l' => [0, 0, 134]],
            'left-67' => ['shoulder_r' => [-72, -14, 115], 'elbow_r' => [0, 0, 101], 'wrist_r' => [-70, 30, -26], 'shoulder_l' => [42, 46, 54], 'elbow_l' => [0, 0, 145]],
            'left-90' => ['shoulder_r' => [-68, -14, 131], 'elbow_r' => [0, 0, 101], 'wrist_r' => [-61, 42, -36], 'shoulder_l' => [2, 73, 96], 'elbow_l' => [0, 0, 151]],
            'left-112' => ['shoulder_r' => [112, -23, -55], 'elbow_r' => [0, 0, 103], 'wrist_r' => [-115, 36, -140], 'shoulder_l' => [-52, 66, 159], 'elbow_l' => [0, 0, 149]],
            'left-135' => ['shoulder_r' => [112, -23, -68], 'elbow_r' => [0, 0, 109], 'wrist_r' => [-113, 30, -143], 'shoulder_l' => [-65, 58, -171], 'elbow_l' => [0, 0, 144]],
            'left-157' => ['shoulder_r' => [96, -47, -92], 'elbow_r' => [0, 0, 118], 'wrist_r' => [-94, 21, -131], 'shoulder_l' => [-45, 53, -167], 'elbow_l' => [0, 0, 136]],
            'back' => ['shoulder_r' => [59, -58, -138], 'elbow_r' => [0, 0, 127], 'wrist_r' => [-73, 15, -123], 'shoulder_l' => [-59, 58, -138], 'elbow_l' => [0, 0, 127]],
            'right-157' => ['shoulder_r' => [45, -53, -167], 'elbow_r' => [0, 0, 136], 'wrist_r' => [-65, 7, -121], 'shoulder_l' => [-96, 47, -92], 'elbow_l' => [0, 0, 118]],
            'right-135' => ['shoulder_r' => [65, -58, -171], 'elbow_r' => [0, 0, 144], 'wrist_r' => [-77, -5, -119], 'shoulder_l' => [-112, 23, -68], 'elbow_l' => [0, 0, 109]],
            'right-112' => ['shoulder_r' => [52, -66, 159], 'elbow_r' => [0, 0, 149], 'wrist_r' => [-75, -16, -105], 'shoulder_l' => [-112, 23, -55], 'elbow_l' => [0, 0, 103]],
            'right-90' => ['shoulder_r' => [-2, -73, 96], 'elbow_r' => [0, 0, 151], 'wrist_r' => [-72, -21, -83], 'shoulder_l' => [68, 14, 131], 'elbow_l' => [0, 0, 101]],
            'right-67' => ['shoulder_r' => [-42, -46, 54], 'elbow_r' => [0, 0, 145], 'wrist_r' => [-58, -17, -47], 'shoulder_l' => [72, 14, 115], 'elbow_l' => [0, 0, 101]],
            'right-45' => ['shoulder_r' => [-48, -25, 54], 'elbow_r' => [0, 0, 134], 'wrist_r' => [-52, -10, -25], 'shoulder_l' => [59, -11, 101], 'elbow_l' => [0, 0, 102]],
            'right-22' => ['shoulder_r' => [-51, -12, 63], 'elbow_r' => [0, 0, 122], 'wrist_r' => [-52, -3, -12], 'shoulder_l' => [55, -6, 87], 'elbow_l' => [0, 0, 106]],
        ],
        'timeline' => [
            ['front', 0.3, 0.6, 'Glocke kopfüber vor dem Kinn'],
            ['left-22', 0.3, 0, 'Links am Kopf vorbei'],
            ['left-45', 0.3, 0, 'Links am Kopf vorbei'],
            ['left-67', 0.3, 0, 'Links am Kopf vorbei'],
            ['left-90', 0.3, 0, 'Links am Kopf vorbei'],
            ['left-112', 0.3, 0, 'Hinter dem Kopf nach rechts'],
            ['left-135', 0.3, 0, 'Hinter dem Kopf nach rechts'],
            ['left-157', 0.3, 0, 'Hinter dem Kopf nach rechts'],
            ['back', 0.3, 0, 'Hinter dem Kopf nach rechts'],
            ['right-157', 0.3, 0, 'Hinter dem Kopf nach rechts'],
            ['right-135', 0.3, 0, 'Hinter dem Kopf nach rechts'],
            ['right-112', 0.3, 0, 'Rechts zurück nach vorne'],
            ['right-90', 0.3, 0, 'Rechts zurück nach vorne'],
            ['right-67', 0.3, 0, 'Rechts zurück nach vorne'],
            ['right-45', 0.3, 0, 'Rechts zurück nach vorne'],
            ['right-22', 0.3, 0, 'Rechts zurück nach vorne'],
            ['front', 0.3, 0.6, 'Richtungswechsel'],
            ['right-22', 0.3, 0, 'Andersherum: rechts am Kopf vorbei'],
            ['right-45', 0.3, 0, 'Andersherum: rechts am Kopf vorbei'],
            ['right-67', 0.3, 0, 'Andersherum: rechts am Kopf vorbei'],
            ['right-90', 0.3, 0, 'Andersherum: rechts am Kopf vorbei'],
            ['right-112', 0.3, 0, 'Hinter dem Kopf nach links'],
            ['right-135', 0.3, 0, 'Hinter dem Kopf nach links'],
            ['right-157', 0.3, 0, 'Hinter dem Kopf nach links'],
            ['back', 0.3, 0, 'Hinter dem Kopf nach links'],
            ['left-157', 0.3, 0, 'Hinter dem Kopf nach links'],
            ['left-135', 0.3, 0, 'Hinter dem Kopf nach links'],
            ['left-112', 0.3, 0, 'Links zurück nach vorne'],
            ['left-90', 0.3, 0, 'Links zurück nach vorne'],
            ['left-67', 0.3, 0, 'Links zurück nach vorne'],
            ['left-45', 0.3, 0, 'Links zurück nach vorne'],
            ['left-22', 0.3, 0, 'Links zurück nach vorne'],
            ['front', 0.3, 0, 'Links zurück nach vorne'],
        ],
    ],

    'kettlebell-trizeps-curls-liegend' => [
        // Haltungen per IK: Hände treffen sich mittig an den Griffhörnern, Oberarme bleiben fast senkrecht;
        // wrist_r hält die Glocke immer hängend (Griff quer).
        'camera' => ['direction' => [0.2, 0.45, 1]],
        'scene' => 'mat',
        'anchor' => ['root'],
        'props' => [
            ['type' => 'kettlebell', 'on' => 'wrist_r', 'offset' => [0, 0, -0.05]],
        ],
        'poses' => [
            'up' => [
                'root' => ['rot' => [0, 0, 90]],
                'shoulder_r' => [-14, 13, 96], 'elbow_r' => [0, 0, 0], 'wrist_r' => [-15, -12, 174],
                'shoulder_l' => [14, -13, 96], 'elbow_l' => [0, 0, 0],
                'hip_r' => [0, 0, 45], 'knee_r' => [0, 0, -90], 'ankle_r' => [0, 0, -45],
                'hip_l' => [0, 0, 45], 'knee_l' => [0, 0, -90], 'ankle_l' => [0, 0, -45],
            ],
            'mid' => [
                'extends' => 'up',
                'shoulder_r' => [-23, 4, 100], 'elbow_r' => [0, 0, 52], 'wrist_r' => [-22, -7, 118],
                'shoulder_l' => [23, -4, 100], 'elbow_l' => [0, 0, 52],
            ],
            'down' => [
                'extends' => 'up',
                'shoulder_r' => [-19, 3, 116], 'elbow_r' => [0, 0, 77], 'wrist_r' => [-18, 7, 79],
                'shoulder_l' => [19, -3, 116], 'elbow_l' => [0, 0, 77],
            ],
        ],
        'timeline' => [
            ['up', 1.0, 0.5, 'Glocke beidhändig über der Brust, Arme gestreckt'],
            ['mid', 0.8, 0, 'Nur die Ellbogen beugen'],
            ['down', 0.7, 0.3, 'Glocke hinter den Kopf absenken'],
            ['mid', 0.6, 0, 'Arme wieder strecken'],
        ],
    ],

    'kettlebell-overhead-trizeps-curls' => [
        // Haltungen per IK wie oben, stehend: Ellbogen zeigen nach oben, Glocke sinkt hinter den Nacken.
        'camera' => ['direction' => [0.5, 0.25, 1]],
        'props' => [
            ['type' => 'kettlebell', 'on' => 'wrist_r', 'offset' => [0, 0, -0.05]],
        ],
        'poses' => [
            'top' => [
                'shoulder_r' => [-14, 0, 176], 'elbow_r' => [0, 0, 1], 'wrist_r' => [-14, -1, -178],
                'shoulder_l' => [14, 0, 176], 'elbow_l' => [0, 0, 1],
            ],
            'mid' => [
                'shoulder_r' => [-13, -17, 164], 'elbow_r' => [0, 0, 68], 'wrist_r' => [-22, 0, 126],
                'shoulder_l' => [13, 17, 164], 'elbow_l' => [0, 0, 68],
            ],
            'bottom' => [
                'shoulder_r' => [-16, -24, 173], 'elbow_r' => [0, 0, 118], 'wrist_r' => [-17, 23, 69],
                'shoulder_l' => [16, 24, 173], 'elbow_l' => [0, 0, 118],
            ],
        ],
        'timeline' => [
            ['top', 1.0, 0.5, 'Glocke beidhändig über dem Kopf, Arme gestreckt'],
            ['mid', 0.8, 0, 'Ellbogen bleiben oben und eng am Kopf'],
            ['bottom', 0.7, 0.3, 'Glocke hinter den Nacken absenken'],
            ['mid', 0.6, 0, 'Arme wieder nach oben strecken'],
        ],
    ],

    'kurzhantel-bizepscurls' => [
        'props' => [
            ['type' => 'dumbbell', 'on' => 'wrist_r'],
            ['type' => 'dumbbell', 'on' => 'wrist_l'],
        ],
        'poses' => [
            'down' => [
                'shoulder_r' => [-7, 0, 0],
                'elbow_r' => [0, 0, 4],
                'shoulder_l' => [7, 0, 0],
                'elbow_l' => [0, 0, 4],
            ],
            'up' => [
                'shoulder_r' => [-7, 0, 8],
                'elbow_r' => [0, 0, 142],
                'shoulder_l' => [7, 0, 8],
                'elbow_l' => [0, 0, 142],
            ],
        ],
        'timeline' => [
            ['down', 1.6, 0.4, 'Arme fast gestreckt'],
            ['up', 1.1, 0.4, 'Hanteln zur Schulter, Ellbogen bleiben am Körper'],
        ],
    ],

    'kurzhantel-schulterdruecken' => [
        'camera' => ['direction' => [1, 0.25, 0.55]],
        'props' => [
            ['type' => 'dumbbell', 'on' => 'wrist_r'],
            ['type' => 'dumbbell', 'on' => 'wrist_l'],
        ],
        'poses' => [
            'start' => [
                'shoulder_r' => [-90, 0, 8],
                'elbow_r' => [-90, 0, 0],
                'shoulder_l' => [90, 0, 8],
                'elbow_l' => [90, 0, 0],
            ],
            'top' => ['shoulder_r' => [-166, 0, 0], 'shoulder_l' => [166, 0, 0]],
        ],
        'timeline' => [
            ['start', 1.5, 0.4, 'Hanteln auf Schulterhöhe'],
            ['top', 1.1, 0.5, 'Über den Kopf drücken'],
        ],
    ],

    'kurzhantel-rudern' => [
        'props' => [
            ['type' => 'dumbbell', 'on' => 'wrist_r', 'axis' => 'x'],
        ],
        'poses' => [
            'down' => [
                'root' => ['rot' => [0, 0, -58]],
                'neck' => [0, 0, 18],
                'shoulder_r' => [0, 0, 58],
                'shoulder_l' => [0, 0, 36],
                'hip_r' => [0, 0, 80],
                'knee_r' => [0, 0, -34],
                'ankle_r' => [0, 0, 12],
                'hip_l' => [0, 0, 80],
                'knee_l' => [0, 0, -34],
                'ankle_l' => [0, 0, 12],
            ],
            'up' => [
                'root' => ['rot' => [0, 0, -58]],
                'neck' => [0, 0, 18],
                'shoulder_r' => [0, 0, -14],
                'elbow_r' => [0, 0, 70],
                'shoulder_l' => [0, 0, 36],
                'hip_r' => [0, 0, 80],
                'knee_r' => [0, 0, -34],
                'ankle_r' => [0, 0, 12],
                'hip_l' => [0, 0, 80],
                'knee_l' => [0, 0, -34],
                'ankle_l' => [0, 0, 12],
            ],
        ],
        'timeline' => [
            ['down', 1.5, 0.4, 'Arm hängt, Rücken gerade'],
            ['up', 1.0, 0.5, 'Hantel Richtung Hüfte ziehen'],
        ],
    ],

    'kurzhantel-romanian-deadlift' => [
        'props' => [
            ['type' => 'dumbbell', 'on' => 'wrist_r'],
            ['type' => 'dumbbell', 'on' => 'wrist_l'],
        ],
        'poses' => [
            'top' => ['shoulder_r' => [8, 0, 4], 'shoulder_l' => [-8, 0, 4]],
            'bottom' => [
                'root' => ['rot' => [0, 0, -72]],
                'neck' => [0, 0, 17],
                'shoulder_r' => [8, 0, 74],
                'shoulder_l' => [-8, 0, 74],
                'hip_r' => [0, 0, 90],
                'knee_r' => [0, 0, -24],
                'ankle_r' => [0, 0, 6],
                'hip_l' => [0, 0, 90],
                'knee_l' => [0, 0, -24],
                'ankle_l' => [0, 0, 6],
            ],
        ],
        'timeline' => [
            ['top', 1.4, 0.5, 'Aufrecht, Hanteln vor den Oberschenkeln'],
            ['bottom', 1.8, 0.5, 'Hüfte nach hinten, Hanteln an den Beinen entlang'],
        ],
    ],

    'kurzhantel-floor-press' => [
        'camera' => ['direction' => [0.3, 0.4, 1]],
        'scene' => 'mat',
        'anchor' => ['root'],
        'props' => [
            ['type' => 'dumbbell', 'on' => 'wrist_r'],
            ['type' => 'dumbbell', 'on' => 'wrist_l'],
        ],
        'poses' => [
            'down' => [
                'root' => ['rot' => [0, 0, 90]],
                'shoulder_r' => [-40, 0, 0],
                'elbow_r' => [0, 0, 90],
                'shoulder_l' => [40, 0, 0],
                'elbow_l' => [0, 0, 90],
                'hip_r' => [0, 0, 45],
                'knee_r' => [0, 0, -90],
                'ankle_r' => [0, 0, -45],
                'hip_l' => [0, 0, 45],
                'knee_l' => [0, 0, -90],
                'ankle_l' => [0, 0, -45],
            ],
            'up' => [
                'root' => ['rot' => [0, 0, 90]],
                'shoulder_r' => [-4, 0, 90],
                'shoulder_l' => [4, 0, 90],
                'hip_r' => [0, 0, 45],
                'knee_r' => [0, 0, -90],
                'ankle_r' => [0, 0, -45],
                'hip_l' => [0, 0, 45],
                'knee_l' => [0, 0, -90],
                'ankle_l' => [0, 0, -45],
            ],
        ],
        'timeline' => [
            ['down', 1.4, 0.4, 'Ellbogen am Boden, Unterarme senkrecht'],
            ['up', 1.0, 0.5, 'Hanteln senkrecht nach oben drücken'],
        ],
    ],

    'kurzhantel-seitheben' => [
        'camera' => ['direction' => [1, 0.2, 0.4]],
        'props' => [
            ['type' => 'dumbbell', 'on' => 'wrist_r', 'axis' => 'x'],
            ['type' => 'dumbbell', 'on' => 'wrist_l', 'axis' => 'x'],
        ],
        'poses' => [
            'down' => [
                'shoulder_r' => [-10, 0, 0],
                'elbow_r' => [0, 0, 6],
                'shoulder_l' => [10, 0, 0],
                'elbow_l' => [0, 0, 6],
            ],
            'up' => [
                'shoulder_r' => [-86, 0, 0],
                'elbow_r' => [0, 0, 6],
                'shoulder_l' => [86, 0, 0],
                'elbow_l' => [0, 0, 6],
            ],
        ],
        'timeline' => [
            ['down', 1.5, 0.4, 'Arme hängen leicht gebeugt'],
            ['up', 1.1, 0.4, 'Seitlich bis Schulterhöhe anheben'],
        ],
    ],

    'liegestuetze' => [
        'props' => [
            ['type' => 'handles', 'offset' => [1.254, 0, 0]],
        ],
        'poses' => [
            'up' => [
                'root' => ['rot' => [0, 0, -70.6]],
                'neck' => [0, 0, 12],
                'shoulder_r' => [0, 0, 70.6],
                'shoulder_l' => [0, 0, 70.6],
            ],
            'down' => [
                'root' => ['rot' => [0, 0, -89.6]],
                'neck' => [0, 0, 15],
                'shoulder_r' => [-25, 0, -1.3],
                'elbow_r' => [0, 0, 147.2],
                'shoulder_l' => [25, 0, -1.3],
                'elbow_l' => [0, 0, 147.2],
            ],
        ],
        'timeline' => [
            ['up', 1.2, 0.4, 'Oben: Körper in einer Linie'],
            ['down', 1.6, 0.3, 'Brust kontrolliert Richtung Boden'],
        ],
    ],

    'plank' => [
        'scene' => 'mat',
        'poses' => [
            'hold' => [
                'root' => ['rot' => [0, 0, -83.3]],
                'neck' => [0, 0, 10],
                'shoulder_r' => [0, 0, 83.3],
                'elbow_r' => [0, 0, 90],
                'shoulder_l' => [0, 0, 83.3],
                'elbow_l' => [0, 0, 90],
            ],
        ],
        'timeline' => [
            ['hold', 0, 4, 'Unterarme aufstützen, Körper gerade halten'],
        ],
    ],

    'russian-twist' => [
        'scene' => 'mat',
        'anchor' => ['root'],
        'props' => [
            ['type' => 'kettlebell', 'on' => 'wrist_r', 'offset' => [0, 0.02, -0.12]],
        ],
        'poses' => [
            'center' => [
                'root' => ['rot' => [0, 0, 40]],
                'neck' => [0, 0, -15],
                'shoulder_r' => [0, 22, 55],
                'elbow_r' => [0, 0, 15],
                'shoulder_l' => [0, -22, 55],
                'elbow_l' => [0, 0, 15],
                'hip_r' => [0, 0, 85],
                'knee_r' => [0, 0, -77],
                'ankle_r' => [0, 0, -28],
                'hip_l' => [0, 0, 85],
                'knee_l' => [0, 0, -77],
                'ankle_l' => [0, 0, -28],
            ],
            'left' => [
                'root' => ['rot' => [0, 0, 40]],
                'spine' => [0, 38, 0],
                'neck' => [0, 0, -15],
                'shoulder_r' => [0, 22, 55],
                'elbow_r' => [0, 0, 15],
                'shoulder_l' => [0, -22, 55],
                'elbow_l' => [0, 0, 15],
                'hip_r' => [0, 0, 85],
                'knee_r' => [0, 0, -77],
                'ankle_r' => [0, 0, -28],
                'hip_l' => [0, 0, 85],
                'knee_l' => [0, 0, -77],
                'ankle_l' => [0, 0, -28],
            ],
            'right' => [
                'root' => ['rot' => [0, 0, 40]],
                'spine' => [0, -38, 0],
                'neck' => [0, 0, -15],
                'shoulder_r' => [0, 22, 55],
                'elbow_r' => [0, 0, 15],
                'shoulder_l' => [0, -22, 55],
                'elbow_l' => [0, 0, 15],
                'hip_r' => [0, 0, 85],
                'knee_r' => [0, 0, -77],
                'ankle_r' => [0, 0, -28],
                'hip_l' => [0, 0, 85],
                'knee_l' => [0, 0, -77],
                'ankle_l' => [0, 0, -28],
            ],
        ],
        'timeline' => [
            ['left', 0.9, 0.25, 'Oberkörper nach links drehen'],
            ['right', 1.4, 0.25, 'Oberkörper nach rechts drehen'],
        ],
    ],

    'glute-bridge' => [
        'scene' => 'mat',
        'poses' => [
            'down' => [
                'root' => ['rot' => [0, 0, 90]],
                'shoulder_r' => [-12, 0, 0],
                'shoulder_l' => [12, 0, 0],
                'hip_r' => [0, 0, 45],
                'knee_r' => [0, 0, -105],
                'ankle_r' => [0, 0, -30],
                'hip_l' => [0, 0, 45],
                'knee_l' => [0, 0, -105],
                'ankle_l' => [0, 0, -30],
            ],
            'up' => [
                'root' => ['rot' => [0, 0, 122]],
                'neck' => [0, 0, -32],
                'shoulder_r' => [-12, 0, -32],
                'shoulder_l' => [12, 0, -32],
                'hip_r' => [0, 0, -18.5],
                'knee_r' => [0, 0, -81.1],
                'ankle_r' => [0, 0, -22.4],
                'hip_l' => [0, 0, -18.5],
                'knee_l' => [0, 0, -81.1],
                'ankle_l' => [0, 0, -22.4],
            ],
        ],
        'timeline' => [
            ['down', 1.4, 0.4, 'Rückenlage, Füße aufgestellt'],
            ['up', 1.0, 0.8, 'Becken anheben, Gesäß anspannen'],
        ],
    ],

    'rudermaschine-intervalltraining' => [
        'camera' => ['direction' => [0.3, 0.35, 1]],
        'scene' => 'rower',
        'props' => [
            ['type' => 'bar', 'on' => 'wrist_r', 'offset' => [0, -0.01, -0.19]],
        ],
        'poses' => [
            'catch' => [
                'root' => ['rot' => [0, 0, -22], 'pos' => [0.3, 0.454, 0]],
                'neck' => [0, 0, 12],
                'shoulder_r' => [0, 0, 100],
                'shoulder_l' => [0, 0, 100],
                'hip_r' => [0, 0, 144.8],
                'knee_r' => [0, 0, -117.2],
                'ankle_r' => [0, 0, 49.4],
                'hip_l' => [0, 0, 144.8],
                'knee_l' => [0, 0, -117.2],
                'ankle_l' => [0, 0, 49.4],
            ],
            'legs' => [
                'root' => ['rot' => [0, 0, -22], 'pos' => [-0.125, 0.454, 0]],
                'neck' => [0, 0, 12],
                'shoulder_r' => [0, 0, 100],
                'shoulder_l' => [0, 0, 100],
                'hip_r' => [0, 0, 110.1],
                'knee_r' => [0, 0, -21.2],
                'ankle_r' => [0, 0, -11.9],
                'hip_l' => [0, 0, 110.1],
                'knee_l' => [0, 0, -21.2],
                'ankle_l' => [0, 0, -11.9],
            ],
            'finish' => [
                'root' => ['rot' => [0, 0, 25], 'pos' => [-0.125, 0.454, 0]],
                'neck' => [0, 0, -10],
                'shoulder_r' => [0, 0, -11.2],
                'elbow_r' => [0, 0, 133.5],
                'shoulder_l' => [0, 0, -11.2],
                'elbow_l' => [0, 0, 133.5],
                'hip_r' => [0, 0, 63.1],
                'knee_r' => [0, 0, -21.2],
                'ankle_r' => [0, 0, -11.9],
                'hip_l' => [0, 0, 63.1],
                'knee_l' => [0, 0, -21.2],
                'ankle_l' => [0, 0, -11.9],
            ],
        ],
        'timeline' => [
            ['catch', 0.55, 0.05, 'Auslage: Knie gebeugt, Arme lang'],
            ['legs', 0.35, 0, 'Kräftig mit den Beinen abdrücken'],
            ['finish', 0.3, 0.1, 'Oberkörper zurück, Griff zum Bauch'],
            ['legs', 0.35, 0, 'Arme strecken, Oberkörper vor'],
        ],
    ],

    'rudermaschine-grundlagenausdauer' => [
        'camera' => ['direction' => [0.3, 0.35, 1]],
        'scene' => 'rower',
        'props' => [
            ['type' => 'bar', 'on' => 'wrist_r', 'offset' => [0, -0.01, -0.19]],
        ],
        'poses' => [
            'catch' => [
                'root' => ['rot' => [0, 0, -22], 'pos' => [0.3, 0.454, 0]],
                'neck' => [0, 0, 12],
                'shoulder_r' => [0, 0, 100],
                'shoulder_l' => [0, 0, 100],
                'hip_r' => [0, 0, 144.8],
                'knee_r' => [0, 0, -117.2],
                'ankle_r' => [0, 0, 49.4],
                'hip_l' => [0, 0, 144.8],
                'knee_l' => [0, 0, -117.2],
                'ankle_l' => [0, 0, 49.4],
            ],
            'legs' => [
                'root' => ['rot' => [0, 0, -22], 'pos' => [-0.125, 0.454, 0]],
                'neck' => [0, 0, 12],
                'shoulder_r' => [0, 0, 100],
                'shoulder_l' => [0, 0, 100],
                'hip_r' => [0, 0, 110.1],
                'knee_r' => [0, 0, -21.2],
                'ankle_r' => [0, 0, -11.9],
                'hip_l' => [0, 0, 110.1],
                'knee_l' => [0, 0, -21.2],
                'ankle_l' => [0, 0, -11.9],
            ],
            'finish' => [
                'root' => ['rot' => [0, 0, 25], 'pos' => [-0.125, 0.454, 0]],
                'neck' => [0, 0, -10],
                'shoulder_r' => [0, 0, -11.2],
                'elbow_r' => [0, 0, 133.5],
                'shoulder_l' => [0, 0, -11.2],
                'elbow_l' => [0, 0, 133.5],
                'hip_r' => [0, 0, 63.1],
                'knee_r' => [0, 0, -21.2],
                'ankle_r' => [0, 0, -11.9],
                'hip_l' => [0, 0, 63.1],
                'knee_l' => [0, 0, -21.2],
                'ankle_l' => [0, 0, -11.9],
            ],
        ],
        'timeline' => [
            ['catch', 0.9, 0.1, 'Auslage: Knie gebeugt, Arme lang'],
            ['legs', 0.5, 0, 'Mit den Beinen abdrücken'],
            ['finish', 0.45, 0.15, 'Oberkörper zurück, Griff zum Bauch'],
            ['legs', 0.55, 0, 'Ruhig vorrollen: Arme, Oberkörper, Beine'],
        ],
    ],

    'dead-bug' => [
        'camera' => ['direction' => [0.35, 0.55, 1]],
        'scene' => 'mat',
        'anchor' => ['root'],
        'poses' => [
            'start' => [
                'root' => ['rot' => [0, 0, 90]],
                'shoulder_r' => [0, 0, 90],
                'shoulder_l' => [0, 0, 90],
                'hip_r' => [0, 0, 90],
                'knee_r' => [0, 0, -90],
                'hip_l' => [0, 0, 90],
                'knee_l' => [0, 0, -90],
            ],
            'right-arm-left-leg' => [
                'root' => ['rot' => [0, 0, 90]],
                'shoulder_r' => [0, 0, 172],
                'shoulder_l' => [0, 0, 90],
                'hip_r' => [0, 0, 90],
                'knee_r' => [0, 0, -90],
                'hip_l' => [0, 0, 7],
            ],
            'left-arm-right-leg' => [
                'root' => ['rot' => [0, 0, 90]],
                'shoulder_l' => [0, 0, 172],
                'shoulder_r' => [0, 0, 90],
                'hip_l' => [0, 0, 90],
                'knee_l' => [0, 0, -90],
                'hip_r' => [0, 0, 7],
            ],
        ],
        'timeline' => [
            ['start', 1.2, 0.5, 'Arme senkrecht, Knie über der Hüfte'],
            ['right-arm-left-leg', 1.6, 0.6, 'Rechten Arm und linkes Bein absenken'],
            ['start', 1.2, 0.5, 'Zurück zur Mitte'],
            ['left-arm-right-leg', 1.6, 0.6, 'Linken Arm und rechtes Bein absenken'],
        ],
    ],

    'bird-dog' => [
        'camera' => ['direction' => [0.4, 0.28, 1]],
        'scene' => 'mat',
        'poses' => [
            // Vierfüßlerstand: Hände unter den Schultern, Knie unter der Hüfte, Rücken leicht ansteigend
            'quadruped' => [
                'root' => ['pos' => [0, 0.52, 0], 'rot' => [0, 0, -75]],
                'neck' => [0, 0, -15],
                'shoulder_l' => [0, 0, 75], 'shoulder_r' => [0, 0, 75],
                'hip_l' => [0, 0, 75], 'hip_r' => [0, 0, 75],
                'knee_l' => [0, 0, -90], 'knee_r' => [0, 0, -90],
                'ankle_l' => [0, 0, -90], 'ankle_r' => [0, 0, -90],
            ],
            // Rechter Arm nach vorne, linkes Bein nach hinten – beide waagerecht
            'reach-right' => [
                'extends' => 'quadruped',
                'neck' => [0, 0, -12],
                'shoulder_r' => [0, 0, 165],
                'hip_l' => [0, 0, -15], 'knee_l' => [0, 0, 0], 'ankle_l' => [0, 0, 0],
            ],
            'reach-left' => [
                'extends' => 'quadruped',
                'neck' => [0, 0, -12],
                'shoulder_l' => [0, 0, 165],
                'hip_r' => [0, 0, -15], 'knee_r' => [0, 0, 0], 'ankle_r' => [0, 0, 0],
            ],
        ],
        'timeline' => [
            ['quadruped', 1.0, 0.6, 'Vierfüßlerstand'],
            ['reach-right', 1.2, 1.5, 'Rechter Arm + linkes Bein strecken'],
            ['quadruped', 1.0, 0.6, 'Zurück in den Vierfüßlerstand'],
            ['reach-left', 1.2, 1.5, 'Linker Arm + rechtes Bein strecken'],
        ],
    ],

];
