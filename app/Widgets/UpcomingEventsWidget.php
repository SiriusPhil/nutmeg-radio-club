<?php

namespace App\Widgets;

use App\Models\Event;
use App\Models\User;

class UpcomingEventsWidget extends Widget
{
    public function key(): string { return 'upcoming-events'; }
    public function name(): string { return 'Upcoming events'; }
    public function description(): string { return 'What\'s coming up on the calendar.'; }
    public function icon(): string { return 'calendar'; }

    public function settings(User $user): array
    {
        $categories = ['all' => 'All kinds'] + collect(config('events.categories'))->map(fn ($c) => $c['label'])->all();

        return [
            'title' => ['type' => 'text', 'label' => 'Title', 'default' => ''],
            'count' => ['type' => 'number', 'label' => 'How many', 'default' => 6, 'min' => 1, 'max' => 25],
            'days' => ['type' => 'number', 'label' => 'Days ahead', 'default' => 60, 'min' => 1, 'max' => 365],
            'scope' => ['type' => 'select', 'label' => 'From', 'default' => 'all', 'options' => $this->scopeOptions($user)],
            'category' => ['type' => 'select', 'label' => 'Kind', 'default' => 'all', 'options' => $categories],
        ];
    }

    public function data(User $user, array $options): array
    {
        $query = Event::published()->visibleTo($user)->upcoming()
            ->where('starts_at', '<=', now()->addDays($options['days']))->with('club');
        $this->applyScope($query, $user, $options['scope']);
        if ($options['category'] !== 'all') {
            $query->where('category', $options['category']);
        }

        return ['events' => $query->take($options['count'])->get()];
    }
}
