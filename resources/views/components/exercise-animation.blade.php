{{--
    3D-Animation einer Übung (three.js, public/js/exercise-animation.js) mit den Daten aus
    config/exercise_animations.php. Die SVG-Strichfiguren stehen darunter als Fallback und werden erst versteckt,
    wenn das erste Bild gerendert ist (kein WebGL, alter Browser oder JS-Fehler → SVG bleibt).
    Ohne Animationsdaten wird nur die SVG-Grafik ausgegeben.
--}}
@props(['exercise'])

@php($animation = App\Support\Training\ExerciseAnimation::forExercise($exercise))

@if ($animation)
    <div {{ $attributes }} data-exercise-animation="{{ json_encode($animation) }}">
        <figure data-animation-stage hidden aria-label="3D-Animation: {{ $exercise->name }}">
            <div class="relative w-full overflow-hidden rounded-xl" style="aspect-ratio: 16 / 10" data-animation-canvas>
                <button type="button" class="btn btn-ghost absolute top-3 right-3" data-animation-toggle
                        aria-label="Animation anhalten">
                    <span data-animation-icon aria-hidden="true">❚❚</span>
                    <span data-animation-toggle-text>Anhalten</span>
                </button>
            </div>
            <figcaption class="mt-2 text-center text-sm font-semibold text-ink-soft" data-animation-label>&nbsp;</figcaption>
        </figure>
        <div data-animation-fallback>
            <x-exercise-illustration :exercise="$exercise" />
        </div>
    </div>
    <script type="module" src="{{ asset('js/exercise-animation.js') }}?v={{ filemtime(public_path('js/exercise-animation.js')) }}"></script>
@else
    <x-exercise-illustration :exercise="$exercise" {{ $attributes }} />
@endif
