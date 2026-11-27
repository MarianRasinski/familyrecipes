<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\Theme;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Die Rolle ist bewusst nicht mass-assignable und wird nur explizit gesetzt.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'password',
        'theme',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'adult',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'theme' => Theme::class,
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function favoriteRecipes(): BelongsToMany
    {
        return $this->belongsToMany(Recipe::class, 'favorites')->withTimestamps();
    }

    public function hasFavorited(Recipe $recipe): bool
    {
        return $this->favoriteRecipes()->whereKey($recipe->getKey())->exists();
    }

    public function mealSuggestions(): HasMany
    {
        return $this->hasMany(MealSuggestion::class);
    }

    /**
     * Körperdaten und Ziel (Profil & Ziele) – nur für die Person selbst sichtbar.
     */
    public function bodyProfile(): HasOne
    {
        return $this->hasOne(BodyProfile::class);
    }

    /**
     * Persönlicher Wochenplaner – nur für die Person selbst sichtbar.
     */
    public function plannedMeals(): HasMany
    {
        return $this->hasMany(PlannedMeal::class);
    }

    public function trainingDays(): HasMany
    {
        return $this->hasMany(TrainingDay::class);
    }

    /**
     * Trainingsplan: eigene Einheiten und welche Einheit an welchem Wochentag ansteht.
     */
    public function workouts(): HasMany
    {
        return $this->hasMany(Workout::class);
    }

    public function scheduledWorkouts(): HasMany
    {
        return $this->hasMany(ScheduledWorkout::class);
    }

    /**
     * Trainingsprotokoll – nur für die Person selbst sichtbar.
     */
    public function workoutSessions(): HasMany
    {
        return $this->hasMany(WorkoutSession::class);
    }

    /**
     * Initialen für Avatare, z. B. „Anna Müller“ → „AM“.
     */
    public function initials(): string
    {
        return static::initialsFor($this->name);
    }

    public static function initialsFor(string $name): string
    {
        return Str::of($name)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $part) => Str::upper(Str::substr($part, 0, 1)))
            ->implode('');
    }
}
