<?php

namespace App\Widgets;

use App\Models\Post;
use App\Models\User;

class FeaturedPostWidget extends Widget
{
    public function key(): string { return 'featured-post'; }
    public function name(): string { return 'Featured post'; }
    public function description(): string { return 'The latest post marked Featured, shown large.'; }
    public function icon(): string { return 'star'; }
    public function defaultSize(): string { return 'two-thirds'; }

    public function settings(User $user): array
    {
        return ['scope' => ['type' => 'select', 'label' => 'From', 'default' => 'all', 'options' => $this->scopeOptions($user)]];
    }

    public function data(User $user, array $options): array
    {
        $query = Post::published()->visibleTo($user)->where('is_featured', true)->with(['club', 'category', 'author'])->latest('published_at');
        $this->applyScope($query, $user, $options['scope']);

        return ['post' => $query->first()];
    }
}
