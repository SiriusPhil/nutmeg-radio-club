<?php

namespace App\Widgets;

use App\Models\DashboardWidget;
use App\Models\User;

/**
 * A home page widget. Subclasses describe themselves, their settings, and the
 * data their view (resources/views/widgets/<key>.blade.php) needs.
 */
abstract class Widget
{
    abstract public function key(): string;

    abstract public function name(): string;

    abstract public function description(): string;

    public function icon(): string
    {
        return 'star';
    }

    public function defaultSize(): string
    {
        return 'third';
    }

    /** Only some people can add this widget. */
    public function availableTo(User $user): bool
    {
        return true;
    }

    /**
     * Settings form: name => [type (number|select|text|textarea|checkbox|clubs), label, default, options?, min?, max?]
     */
    public function settings(User $user): array
    {
        return [];
    }

    public function defaults(): array
    {
        return collect($this->settings(new User))->map(fn ($f) => $f['default'] ?? null)->all();
    }

    /** Clean the settings a person sent. */
    public function validate(User $user, array $input): array
    {
        $out = [];
        foreach ($this->settings($user) as $name => $f) {
            $v = $input[$name] ?? null;
            $out[$name] = match ($f['type']) {
                'number' => max($f['min'] ?? 1, min($f['max'] ?? 50, (int) ($v ?? $f['default']))),
                'checkbox' => filter_var($v, FILTER_VALIDATE_BOOLEAN),
                'select', 'clubs' => array_key_exists((string) $v, $f['options']) ? (string) $v : $f['default'],
                'textarea' => mb_substr((string) $v, 0, 2000),
                default => mb_substr(trim((string) $v), 0, 120),
            };
        }

        return $out;
    }

    abstract public function data(User $user, array $options): array;

    public function view(): string
    {
        return 'widgets.'.$this->key();
    }

    /** Title shown on the widget (settings may rename it). */
    public function title(array $options): string
    {
        return ($options['title'] ?? null) ?: $this->name();
    }

    public function render(DashboardWidget $placed, User $user): string
    {
        $options = $placed->options();

        return view($this->view(), ['options' => $options, 'placed' => $placed, 'title' => $this->title($options)]
            + $this->data($user, $options))->render();
    }

    /** Choice of where posts/events come from. */
    protected function scopeOptions(User $user): array
    {
        $options = ['all' => 'Everything I can see', 'mine' => 'My clubs + statewide', 'statewide' => config('platform.short_name').' (statewide) only'];
        foreach ($user->exists ? $user->accessibleClubs() : [] as $club) {
            $options['club:'.$club->id] = $club->short_name.' only';
        }

        return $options;
    }

    /** Apply a scope choice to a Post or Event query. */
    protected function applyScope($query, User $user, string $scope): void
    {
        if ($scope === 'mine') {
            $query->fromScopes(array_merge($user->clubIds(), ['statewide']));
        } elseif ($scope === 'statewide') {
            $query->whereNull('club_id');
        } elseif (str_starts_with($scope, 'club:')) {
            $query->where('club_id', (int) substr($scope, 5));
        }
    }
}
