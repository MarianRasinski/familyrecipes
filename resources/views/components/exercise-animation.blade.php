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
            <div class="relative w-full overflow-hidden rounded-xl" style="aspect-ratio: 16 / 10" data-animation-canvas></div>
            {{-- Knopf unter dem Bild statt darüber: verdeckt sonst bei Über-Kopf-Übungen den Kopf der Figur --}}
            <div class="mt-2 flex items-center justify-between gap-3">
                <p class="flex-1 text-sm font-semibold text-ink-soft" data-animation-label>&nbsp;</p>
                <button type="button" class="btn btn-ghost shrink-0" data-animation-toggle
                        aria-label="Animation anhalten">
                    <span data-animation-icon aria-hidden="true">❚❚</span>
                    <span data-animation-toggle-text>Anhalten</span>
                </button>
            </div>
        </figure>
        <div data-animation-fallback>
            <x-exercise-illustration :exercise="$exercise" />
        </div>
    </div>
    <script type="module" src="{{ asset('js/exercise-animation.js') }}?v={{ filemtime(public_path('js/exercise-animation.js')) }}"></script>
@else
    <x-exercise-illustration :exercise="$exercise" {{ $attributes }} />
@endif
