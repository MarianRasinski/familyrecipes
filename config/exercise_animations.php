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
 *
 * Gelenke (siehe App\Support\Training\ExerciseAnimation::JOINTS):
 *   root (Becken: 'pos' => [x, y, z] in m, 'rot' => [x, y, z] in Grad), spine, neck,
 *   shoulder_l/_r, elbow_l/_r, hip_l/_r, knee_l/_r, ankle_l/_r  → je [x, y, z] in Grad (Euler XYZ, relativ zum
 *   übergeordneten Glied). Fehlende Gelenke stehen auf 0°.
 *
 * Aufbau eines Eintrags:
 *   'camera'   => Blickrichtung (vom Ziel zur Kamera), Zielpunkt und Größe [Breite, Höhe] des Bereichs, der
 *                 immer ganz sichtbar sein soll – der Abstand passt sich dem Seitenverhältnis an.
 *   'scene'    => 'mat' (Matte) oder null.
 *   'poses'    => benannte Haltungen; 'extends' => 'andere' übernimmt deren Gelenke und überschreibt einzelne.
 *   'timeline' => Schleife aus [Haltung, Sekunden hin, Sekunden halten, Beschriftung?]. Vom letzten Eintrag geht es
 *                 mit der Dauer des ersten zurück zum Anfang. Das Standbild (reduzierte Bewegung) ist der zweite
 *                 Eintrag, sonst der erste.
 */

return [

    'bird-dog' => [
        'camera' => ['direction' => [0.4, 0.28, 1], 'target' => [0.06, 0.4, 0], 'size' => [2.2, 0.85]],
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
