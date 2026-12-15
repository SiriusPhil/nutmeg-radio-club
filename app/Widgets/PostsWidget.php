<?php

namespace App\Widgets;

use App\Models\Post;
use App\Models\User;

class PostsWidget extends Widget
{
    public function key(): string { return 'posts'; }
    public function name(): string { return 'Latest posts'; }
    public function description(): string { return 'The newest posts from your clubs and statewide.'; }
    public function icon(): string { return 'list'; }
    public function defaultSize(): string { return 'two-thirds'; }

    public function settings(User $user): array
    {
        return [
            'title' => ['type' => 'text', 'label' => 'Title', 'default' => ''],
            'count' => ['type' => 'number', 'label' => 'How many', 'default' => 5, 'min' => 1, 'max' => 20],
            'scope' => ['type' => 'select', 'label' => 'From', 'default' => 'all', 'options' => $this->scopeOptions($user)],
            'images' => ['type' => 'checkbox', 'label' => 'Show pictures', 'default' => true],
        ];
    }

    public function data(User $user, array $options): array
    {
        $query = Post::published()->visibleTo($user)->with(['club', 'category', 'author'])->withCount('comments')->feedOrder();
        $this->applyScope($query, $user, $options['scope']);

        return ['posts' => $query->take($options['count'])->get()];
    }
}
