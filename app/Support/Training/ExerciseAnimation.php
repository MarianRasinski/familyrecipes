<?php

namespace App\Support\Training;

use App\Models\Exercise;

/**
 * Bewegungsdaten einer 3D-Übungsanimation aus `config/exercise_animations.php` (Schlüssel = Slug).
 * Löst `extends` der Haltungen auf und liefert die Daten so, wie `public/js/exercise-animation.js` sie erwartet.
 * Die Darstellung (Figur, Farben, Kamera) steckt nur im JS – neue Übungen brauchen nur Daten.
 */
final class ExerciseAnimation
{
    /** Gelenke der Figur – muss zu `JOINTS` in `public/js/exercise-animation.js` passen. */
    public const JOINTS = [
        'root', 'spine', 'neck',
        'shoulder_l', 'elbow_l', 'shoulder_r', 'elbow_r',
        'hip_l', 'knee_l', 'ankle_l', 'hip_r', 'knee_r', 'ankle_r',
    ];

    public const SCENES = ['mat'];

    /**
     * Fertige Daten für die Übung oder null, wenn es keine Animation gibt.
     *
     * @return array{camera: array<string, mixed>, scene: ?string, poses: array<string, array<string, mixed>>, timeline: list<array{pose: string, move: float, hold: float, label: ?string}>}|null
     */
    public static function forExercise(Exercise $exercise): ?array
    {
        return self::forSlug((string) $exercise->slug);
    }

    public static function forSlug(string $slug): ?array
    {
        $definition = config('exercise_animations.'.$slug);

        if (! is_array($definition) || self::problems($definition) !== []) {
            return null;
        }

        $poses = [];
        foreach (array_keys($definition['poses']) as $name) {
            $poses[$name] = self::resolvePose($definition['poses'], $name);
        }

        return [
            'camera' => $definition['camera'] ?? [],
            'scene' => $definition['scene'] ?? null,
            'poses' => $poses,
            'timeline' => array_map(fn (array $step) => [
                'pose' => $step[0],
                'move' => (float) $step[1],
                'hold' => (float) $step[2],
                'label' => $step[3] ?? null,
            ], $definition['timeline']),
        ];
    }

    /**
     * Fehler in einer Definition (leer = in Ordnung). Fehlerhafte Einträge werden nicht ausgeliefert.
     *
     * @return list<string>
     */
    public static function problems(array $definition): array
    {
        $problems = [];
        $poses = $definition['poses'] ?? [];
        $timeline = $definition['timeline'] ?? [];

        if (! is_array($poses) || $poses === []) {
            return ['keine Haltungen (poses)'];
        }
        if (! is_array($timeline) || $timeline === []) {
            return ['keine Schleife (timeline)'];
        }

        if (($definition['scene'] ?? null) !== null && ! in_array($definition['scene'], self::SCENES, true)) {
            $problems[] = "unbekannte Szene „{$definition['scene']}“";
        }

        foreach ($poses as $name => $pose) {
            foreach ($pose as $joint => $value) {
                if ($joint === 'extends') {
                    if (! isset($poses[$value])) {
                        $problems[] = "Haltung „{$name}“ erweitert unbekannte Haltung „{$value}“";
                    }

                    continue;
                }
                if (! in_array($joint, self::JOINTS, true)) {
                    $problems[] = "Haltung „{$name}“: unbekanntes Gelenk „{$joint}“";

                    continue;
                }
                $angles = $joint === 'root' ? ($value['rot'] ?? [0, 0, 0]) : $value;
                if (! self::isVector($angles) || ($joint === 'root' && ! self::isVector($value['pos'] ?? [0, 0, 0]))) {
                    $problems[] = "Haltung „{$name}“: „{$joint}“ braucht drei Zahlen";
                }
            }
        }

        foreach (array_keys($poses) as $name) {
            $seen = [];
            for ($current = $name; isset($poses[$current]['extends']); $current = $poses[$current]['extends']) {
                if (isset($seen[$current])) {
                    $problems[] = "Haltung „{$name}“: Kreis in „extends“";
                    break;
                }
                $seen[$current] = true;
            }
        }

        foreach ($timeline as $i => $step) {
            if (! is_array($step) || ! isset($step[0], $step[1], $step[2]) || ! isset($poses[$step[0]])
                || ! is_numeric($step[1]) || ! is_numeric($step[2]) || $step[1] < 0 || $step[2] < 0) {
                $problems[] = 'Schritt '.($i + 1).': erwartet [bekannte Haltung, Sekunden hin, Sekunden halten]';
            }
        }

        return $problems;
    }

    /**
     * Haltung mit allen geerbten Gelenken.
     *
     * @param  array<string, array<string, mixed>>  $poses
     * @return array<string, mixed>
     */
    private static function resolvePose(array $poses, string $name): array
    {
        $pose = $poses[$name];
        $base = isset($pose['extends']) ? self::resolvePose($poses, $pose['extends']) : [];
        unset($pose['extends']);

        return array_replace($base, $pose);
    }

    private static function isVector(mixed $value): bool
    {
        return is_array($value) && array_is_list($value) && count($value) === 3
            && count(array_filter($value, is_numeric(...))) === 3;
    }
}
