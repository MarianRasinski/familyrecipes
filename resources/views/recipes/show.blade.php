<x-layouts.app :title="$recipe->title">
    <article style="--recipe: {{ $recipe->accent_color }}">
        <a href="{{ route('recipes.index') }}" class="mb-6 inline-flex items-center gap-1 text-sm font-medium text-ink-soft hover:text-ink">
            ← Alle Rezepte
        </a>

        {{-- Kopfbereich --}}
        <header class="recipe-tint mb-10 grid overflow-hidden rounded-[2rem] md:grid-cols-[1.1fr_1fr]">
            {{-- recipeShare: Teilen-Knopf und Teilen-Bereich (einheitlicher Rezepttext, siehe RecipeShareText) --}}
            <div class="flex min-w-0 flex-col justify-center gap-5 p-8 sm:p-12"
                 x-data="recipeShare({ title: @js($recipe->title), text: @js($shareText) })">
                @if ($recipe->tags->isNotEmpty())
                    <div class="flex flex-wrap gap-2">
                        @foreach ($recipe->tags as $tag)
                            <a href="{{ route('recipes.index', ['tag' => $tag->slug]) }}" class="chip">{{ $tag->name }}</a>
                        @endforeach
                    </div>
                @endif

                <h1 class="font-display text-4xl leading-tight font-semibold tracking-tight sm:text-5xl">{{ $recipe->title }}</h1>

                @if ($recipe->description || $recipe->summary)
                    <p class="text-lg leading-relaxed text-ink/80">{{ $recipe->description ?: $recipe->summary }}</p>
                @endif

                <div class="flex flex-wrap items-center gap-2 pt-2">
                    @if ($recipe->steps->isNotEmpty())
                        <a href="{{ route('recipes.cook', $recipe) }}" class="btn btn-primary">👩‍🍳 Kochmodus</a>
                    @endif
                    <form method="POST" action="{{ route('recipes.favorite', $recipe) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-ghost" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}">
                            <span @class(['text-accent' => $isFavorite])>{{ $isFavorite ? '♥' : '♡' }}</span>
                            {{ $isFavorite ? 'Mein Favorit' : 'Merken' }}
                        </button>
                    </form>

                    {{-- Schnell auf die Wunschliste setzen --}}
                    @can('make-wishes')
                        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                            <button type="button" class="btn btn-ghost" @click="open = ! open" :aria-expanded="open">⭐ Wünschen</button>
                            <div x-cloak x-show="open" x-transition.origin.top.left
                                 class="absolute left-0 z-10 mt-2 w-60 overflow-hidden rounded-2xl border border-line bg-surface py-2 text-sm shadow-[0_12px_32px_-12px_rgb(43_36_32/0.25)]">
                                <p class="px-4 pb-1 text-xs text-ink-soft">Auf die Wunschliste setzen:</p>
                                @foreach ([App\Support\Week::current(), App\Support\Week::current()->next()] as $wishWeek)
                                    <form method="POST" action="{{ route('wishes.store') }}">
                                        @csrf
                                        <input type="hidden" name="recipe_id" value="{{ $recipe->id }}">
                                        <input type="hidden" name="week" value="{{ $wishWeek->iso() }}">
                                        <button type="submit" class="block w-full px-4 py-2 text-left hover:bg-paper">
                                            ab {{ $wishWeek->relativeName() === 'Diese Woche' ? 'dieser Woche' : 'nächster Woche' }}
                                            <span class="text-xs text-ink-soft">(KW {{ $wishWeek->number() }})</span>
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        </div>
                    @endcan

                    <button type="button" class="btn btn-ghost" @click="open = ! open" :aria-expanded="open" aria-controls="share-panel">
                        <span aria-hidden="true">↗</span> Teilen
                    </button>

                    @can('update', $recipe)
                        <a href="{{ route('recipes.edit', $recipe) }}" class="btn btn-ghost">Bearbeiten</a>
                    @endcan
                    @can('delete', $recipe)
                        <form method="POST" action="{{ route('recipes.destroy', $recipe) }}"
                              onsubmit="return confirm('Dieses Rezept wirklich löschen?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Löschen</button>
                        </form>
                    @endcan
                </div>

                @error('recipe_id')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror

                <div id="share-panel" x-cloak x-show="open" x-transition @keydown.escape.window="open = false"
                     class="space-y-3 rounded-2xl border border-line bg-surface p-4 text-sm">
                    <div class="flex items-start justify-between gap-4">
                        <p class="text-ink-soft">
                            Das Rezept als Text – lesbar für alle. Wer ein Familien-Rezeptbuch hat, fügt ihn
                            unter „Rezept importieren“ ein. Foto und Notizen sind nicht dabei.
                        </p>
                        <button type="button" @click="open = false" class="text-ink-soft hover:text-ink" aria-label="Schließen">✕</button>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <template x-if="canUseShareSheet">
                            <button type="button" class="btn btn-primary" @click="shareSheet()">↗ Teilen …</button>
                        </template>
                        <button type="button" class="btn btn-ghost" @click="copy()">
                            📋 <span x-text="copied ? 'Kopiert!' : 'Kopieren'">Kopieren</span>
                        </button>
                        <a :href="whatsAppUrl" target="_blank" rel="noopener" class="btn btn-ghost">💬 WhatsApp</a>
                        <a :href="mailUrl" class="btn btn-ghost">✉️ E-Mail</a>
                    </div>

                    <p x-cloak x-show="copyFailed" class="text-xs">
                        Automatisches Kopieren geht auf diesem Gerät nicht – der Text ist markiert, bitte selbst kopieren.
                    </p>
                    <textarea x-ref="shareText" readonly rows="5" class="field font-mono text-xs" @focus="selectAll()">{{ $shareText }}</textarea>
                </div>

                <p class="text-sm text-ink/80">
                    🍽 Zuletzt gegessen:
                    @if ($lastEaten)
                        {{ App\Support\Week::dayName($lastEaten->dayOfWeekIso) }}, {{ $lastEaten->format('d.m.Y') }}
                        ({{ App\Support\LastEaten::label($lastEaten) }})
                    @else
                        noch nie
                    @endif
                </p>

                <p class="text-xs text-ink-soft">
                    @if ($revision = $recipe->latestRevision)
                        Zuletzt {{ $revision->action->verb() }} von {{ $revision->authorName() }}
                        {{ $revision->created_at->diffForHumans() }} ·
                    @endif
                    <a href="{{ route('recipes.history', $recipe) }}" class="underline decoration-line underline-offset-2 hover:text-ink">Verlauf ansehen</a>
                </p>
            </div>

            <div class="relative min-h-64">
                @if ($recipe->image_url)
                    <img src="{{ $recipe->image_url }}" alt="{{ $recipe->title }}" class="absolute inset-0 size-full object-cover">
                @else
                    <span class="absolute inset-0 grid place-items-center text-[9rem]" aria-hidden="true">{{ $recipe->emoji ?: '🍽️' }}</span>
                @endif
            </div>
        </header>

        {{-- Eckdaten --}}
        @php
            $facts = array_filter([
                'Portionen' => $recipe->servings,
                'Vorbereitung' => $recipe->prep_minutes ? "{$recipe->prep_minutes} Min." : null,
                'Kochen/Backen' => $recipe->cook_minutes ? "{$recipe->cook_minutes} Min." : null,
                'Schwierigkeit' => $recipe->difficulty?->label(),
                // Handangaben nur zeigen, solange nichts aus den Zutaten berechnet ist
                'Kalorien' => $recipe->calories && ! $nutrition->hasData() ? "{$recipe->calories} kcal" : null,
                'Protein' => $recipe->protein && ! $nutrition->hasData() ? "{$recipe->protein} g" : null,
            ]);
        @endphp

        @if ($facts)
            <dl class="mb-10 grid grid-cols-2 divide-line overflow-hidden rounded-3xl border border-line bg-surface sm:grid-cols-3 lg:grid-cols-6 lg:divide-x">
                @foreach ($facts as $label => $value)
                    <div class="p-5">
                        <dt class="text-xs font-semibold tracking-wider text-ink-soft uppercase">{{ $label }}</dt>
                        <dd class="mt-1 font-display text-xl font-semibold">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif

        @include('recipes.partials.nutrition-summary')

        <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)]">
            {{-- Zutaten --}}
            <section id="zutaten" class="card-section scroll-mt-24 self-start lg:sticky lg:top-24" x-data="{ checked: [] }">
                <h2 class="mb-1 font-display text-2xl font-semibold">Zutaten</h2>
                @if ($servings)
                    {{-- Portionen umrechnen per Link (?portionen=…), ohne neues JavaScript --}}
                    <div class="mb-5 flex flex-wrap items-center gap-3 text-sm text-ink-soft">
                        <span>für</span>
                        <span class="flex items-center gap-1">
                            @if ($servings > 1)
                                <a href="{{ route('recipes.show', [$recipe, 'portionen' => $servings - 1]) }}#zutaten" class="btn btn-ghost px-3! py-1.5!" aria-label="Eine Portion weniger">−</a>
                            @endif
                            <strong class="w-8 text-center text-base text-ink tabular-nums">{{ $servings }}</strong>
                            @if ($servings < 50)
                                <a href="{{ route('recipes.show', [$recipe, 'portionen' => $servings + 1]) }}#zutaten" class="btn btn-ghost px-3! py-1.5!" aria-label="Eine Portion mehr">+</a>
                            @endif
                        </span>
                        <span>{{ $servings === 1 ? 'Portion' : 'Portionen' }}</span>
                        @if ($servings !== $recipe->servings)
                            <a href="{{ route('recipes.show', $recipe) }}#zutaten" class="text-xs font-semibold text-accent hover:text-ink">Original: {{ $recipe->servings }}</a>
                        @endif
                    </div>
                @endif

                <ul class="divide-y divide-line">
                    @foreach ($recipe->ingredients as $ingredient)
                        <li>
                            <label class="flex cursor-pointer items-baseline gap-3 py-2.5"
                                   :class="checked.includes({{ $ingredient->id }}) && 'opacity-40 line-through'">
                                <input type="checkbox" value="{{ $ingredient->id }}" x-model.number="checked"
                                       class="size-4 translate-y-0.5 rounded accent-accent">
                                <span class="w-20 shrink-0 font-semibold tabular-nums">
                                    {{ trim("{$amounts[$ingredient->id]} {$ingredient->unit}") }}
                                </span>
                                <span>
                                    {{ $ingredient->name }}
                                    @if ($ingredient->is_optional)
                                        <span class="text-xs text-ink-soft">(optional)</span>
                                    @endif
                                </span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            </section>

            <div class="flex flex-col gap-8">
                {{-- Zubereitung --}}
                <section class="card-section" x-data="{ done: [] }">
                    <h2 class="mb-6 font-display text-2xl font-semibold">Zubereitung</h2>
                    <ol class="space-y-5">
                        @foreach (\App\Support\CookingSteps::groups($recipe->steps) as $group)
                            <li @class(['space-y-4', 'rounded-2xl border border-accent/30 bg-accent/5 p-4' => count($group) > 1])>
                                @if (count($group) > 1)
                                    <p class="text-xs font-semibold tracking-widest text-accent uppercase">⇉ Gleichzeitig</p>
                                @endif
                                @foreach ($group as $index => $step)
                                    <div class="flex gap-4">
                                        <button type="button"
                                                @click="done.includes({{ $index + 1 }}) ? done.splice(done.indexOf({{ $index + 1 }}), 1) : done.push({{ $index + 1 }})"
                                                :class="done.includes({{ $index + 1 }}) ? 'bg-herb text-on-accent border-herb' : 'border-line text-accent'"
                                                class="grid size-9 shrink-0 place-items-center rounded-full border-2 font-display font-semibold transition"
                                                aria-label="Schritt {{ $index + 1 }} als erledigt markieren">
                                            <span x-text="done.includes({{ $index + 1 }}) ? '✓' : '{{ $index + 1 }}'">{{ $index + 1 }}</span>
                                        </button>
                                        <p class="pt-1.5 leading-relaxed" :class="done.includes({{ $index + 1 }}) && 'text-ink-soft'">
                                            {{ $step->body }}
                                        </p>
                                    </div>
                                @endforeach
                            </li>
                        @endforeach
                    </ol>
                </section>

                @if ($recipe->tips)
                    <section class="rounded-3xl border border-herb/25 bg-herb/5 p-6 sm:p-8">
                        <h2 class="mb-4 font-display text-xl font-semibold text-herb">Tipps & Varianten</h2>
                        <ul class="space-y-2">
                            @foreach ($recipe->tips as $tip)
                                <li class="flex gap-3"><span class="text-herb" aria-hidden="true">✦</span> {{ $tip }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($recipe->notes || $recipe->source)
                    <section class="card-section text-sm text-ink-soft">
                        @if ($recipe->notes)
                            <h2 class="mb-2 font-display text-lg font-semibold text-ink">Notizen</h2>
                            <p class="whitespace-pre-line">{{ $recipe->notes }}</p>
                        @endif
                        @if ($recipe->source)
                            <p @class(['mt-4' => $recipe->notes])>
                                Quelle:
                                @if (Str::startsWith($recipe->source, ['https://', 'http://']))
                                    <a href="{{ $recipe->source }}" class="underline hover:text-ink" target="_blank" rel="noopener">{{ $recipe->source }}</a>
                                @else
                                    {{ $recipe->source }}
                                @endif
                            </p>
                        @endif
                    </section>
                @endif
            </div>
        </div>
    </article>
</x-layouts.app>
