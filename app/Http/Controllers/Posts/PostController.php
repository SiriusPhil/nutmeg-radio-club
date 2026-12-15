<?php

namespace App\Http\Controllers\Posts;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Club;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostRevision;
use App\Models\Tag;
use App\Support\Html;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $drafts = $request->query('view') === 'drafts';

        $query = Post::query()->with(['club', 'category', 'author', 'tags'])->withCount('comments');
        if ($drafts) {
            // Drafts, scheduled and expired posts this person can manage.
            $query->where(fn ($q) => $q->where('status', 'draft')->orWhere('published_at', '>', now())->orWhere('expires_at', '<=', now()));
            if (! $user->isSuperAdmin()) {
                $query->where(fn ($q) => $q->whereIn('club_id', $user->publishableClubs()->pluck('id'))->orWhere('author_id', $user->id));
            }
            $query->latest('updated_at');
        } else {
            $query->published()->visibleTo($user)->feedOrder();
        }

        if ($term = trim((string) $request->query('q'))) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$term}%")->orWhere('excerpt', 'like', "%{$term}%")->orWhere('body', 'like', "%{$term}%"));
        }
        if ($cat = $request->query('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $cat));
        }
        if ($tag = $request->query('tag')) {
            $query->whereHas('tags', fn ($q) => $q->where('slug', $tag));
        }
        $scope = $request->query('club');
        if ($scope === 'statewide') {
            $query->whereNull('club_id');
        } elseif ($scope) {
            $query->whereHas('club', fn ($q) => $q->where('slug', $scope));
        }

        $posts = $query->paginate(12)->withQueryString();
        $filtered = $term || $cat || $tag || $scope || $drafts;
        $hero = ! $filtered && $posts->currentPage() === 1 ? $posts->getCollection()->first(fn ($p) => $p->is_featured || $p->is_pinned) : null;

        $visible = Post::published()->visibleTo($user);
        $categories = PostCategory::query()->orderBy('sort_order')->withCount(['posts' => fn ($q) => $q->published()->visibleTo($user)])->get()->where('posts_count', '>', 0);
        $tags = Tag::query()->withCount(['posts' => fn ($q) => $q->published()->visibleTo($user)])->orderByDesc('posts_count')->take(25)->get()->where('posts_count', '>', 0);
        $draftCount = $user->can('publish') ? Post::query()->where(fn ($q) => $q->where('status', 'draft')->orWhere('published_at', '>', now()))
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where(fn ($w) => $w->whereIn('club_id', $user->publishableClubs()->pluck('id'))->orWhere('author_id', $user->id)))->count() : 0;

        return view('posts.index', [
            'posts' => $posts, 'hero' => $hero, 'categories' => $categories, 'tags' => $tags,
            'clubs' => $user->accessibleClubs(), 'drafts' => $drafts, 'draftCount' => $draftCount,
            'filters' => ['q' => $term, 'category' => $cat, 'tag' => $tag, 'club' => $scope],
        ]);
    }

    public function show(Request $request, Post $post)
    {
        $user = $request->user();
        abort_unless($post->canBeSeenBy($user), 404);

        if ($post->isLive() && $post->author_id !== $user->id) {
            Post::whereKey($post->id)->increment('views');
        }

        $post->load(['club', 'category', 'author', 'tags']);
        $comments = $post->comments()->whereNull('parent_id')->with(['user', 'replies.user'])->oldest()->get();
        $related = Post::published()->visibleTo($user)->whereKeyNot($post->id)
            ->when($post->category_id, fn ($q) => $q->where('category_id', $post->category_id))
            ->with(['club', 'category'])->latest('published_at')->take(3)->get();

        return view('posts.show', compact('post', 'comments', 'related'));
    }

    public function create(Request $request)
    {
        $user = $request->user();
        $preset = $request->query('club') ? Club::firstWhere('slug', $request->query('club')) : null;
        $post = new Post([
            'visibility' => 'members', 'allow_comments' => true,
            'club_id' => $preset && $user->canPublishFor($preset) ? $preset->id : ($user->isSuperAdmin() ? null : $user->publishableClubs()->first()?->id),
        ]);

        return view('posts.form', $this->formData($request, $post));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $this->validated($request);

        $post = DB::transaction(function () use ($request, $user, $data) {
            $post = new Post;
            $post->author_id = $user->id;
            $this->fill($request, $post, $data);
            $post->slug = Post::uniqueSlug($post->title);
            $post->save();
            $post->tags()->sync(Tag::idsFor($data['tags'] ?? null));

            return $post;
        });

        AuditLog::record('post_created', "Created post \"{$post->title}\"");

        return redirect()->route($post->status === 'published' ? 'posts.show' : 'posts.edit', $post)
            ->with('status', $this->savedMessage($post));
    }

    public function edit(Request $request, Post $post)
    {
        abort_unless($post->canBeManagedBy($request->user()), 403);

        return view('posts.form', $this->formData($request, $post));
    }

    public function update(Request $request, Post $post)
    {
        $user = $request->user();
        abort_unless($post->canBeManagedBy($user), 403);
        $data = $this->validated($request, $post);

        DB::transaction(function () use ($request, $user, $post, $data) {
            $before = $post->only(['title', 'excerpt', 'body']);
            $this->fill($request, $post, $data);
            if ($post->isDirty(['title', 'excerpt', 'body'])) {
                $post->revisions()->create($before + ['user_id' => $user->id]);
                // Keep the last 50 versions.
                $keep = $post->revisions()->take(50)->pluck('id');
                $post->revisions()->whereNotIn('id', $keep)->delete();
            }
            $post->save();
            $post->tags()->sync(Tag::idsFor($data['tags'] ?? null));
        });

        AuditLog::record('post_updated', "Updated post \"{$post->title}\"");

        return redirect()->route('posts.edit', $post)->with('status', $this->savedMessage($post));
    }

    public function destroy(Request $request, Post $post)
    {
        abort_unless($post->canBeManagedBy($request->user()), 403);
        $post->delete();
        AuditLog::record('post_deleted', "Deleted post \"{$post->title}\"");

        return redirect()->route('posts.index')->with('status', "\"{$post->title}\" was deleted.");
    }

    public function restoreRevision(Request $request, Post $post, PostRevision $revision)
    {
        abort_unless($post->canBeManagedBy($request->user()) && $revision->post_id === $post->id, 403);

        DB::transaction(function () use ($request, $post, $revision) {
            $post->revisions()->create($post->only(['title', 'excerpt', 'body']) + ['user_id' => $request->user()->id]);
            $post->update([
                'title' => $revision->title, 'excerpt' => $revision->excerpt, 'body' => $revision->body,
                'reading_minutes' => Post::readingMinutes($revision->body), 'updated_by' => $request->user()->id,
            ]);
        });

        return redirect()->route('posts.edit', $post)->with('status', 'Restored the version from '.$revision->created_at->format('M j, g:i a').'. The text you replaced is saved as a version too.');
    }

    private function validated(Request $request, ?Post $post = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:500000'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'scope' => ['required', 'string'],
            'visibility' => ['required', Rule::in(array_keys(Post::VISIBILITIES))],
            'category_id' => ['nullable', 'string'],
            'new_category' => ['nullable', 'string', 'max:60'],
            'tags' => ['nullable', 'string', 'max:500'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:8192'],
            'remove_cover' => ['nullable', 'boolean'],
            'publish_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:publish_at'],
            'is_pinned' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'allow_comments' => ['nullable', 'boolean'],
            'action' => ['required', 'in:draft,publish,save'],
        ]);

        $data['club'] = $data['scope'] === 'statewide' ? null : Club::find((int) $data['scope']);
        if ($data['scope'] !== 'statewide' && ! $data['club']) {
            abort(422, 'Choose where to post this.');
        }
        abort_unless($request->user()->canPublishFor($data['club']), 403, 'You can\'t post there.');

        return $data;
    }

    private function fill(Request $request, Post $post, array $data): void
    {
        $user = $request->user();
        $body = Html::clean($data['body'] ?? '');

        $post->fill([
            'club_id' => $data['club']?->id,
            'title' => trim($data['title']),
            'excerpt' => filled($data['excerpt'] ?? null) ? trim($data['excerpt']) : null,
            'body' => $body,
            'visibility' => $data['club'] || $data['visibility'] !== 'club' ? $data['visibility'] : 'members',
            'expires_at' => $data['expires_at'] ?? null,
            'is_pinned' => $request->boolean('is_pinned'),
            'is_featured' => $request->boolean('is_featured'),
            'allow_comments' => $request->boolean('allow_comments'),
            'reading_minutes' => Post::readingMinutes($body),
            'updated_by' => $user->id,
        ]);

        if (filled($data['new_category'] ?? null)) {
            $post->category_id = PostCategory::findOrMake($data['new_category'])->id;
        } else {
            $post->category_id = PostCategory::find((int) ($data['category_id'] ?? 0))?->id;
        }

        $publishAt = filled($data['publish_at'] ?? null) ? Carbon::parse($data['publish_at']) : null;
        $action = $data['action'] === 'save' ? ($post->status === 'published' ? 'publish' : 'draft') : $data['action'];
        if ($action === 'publish') {
            $post->status = 'published';
            $post->published_at = $publishAt ?? ($post->status === 'published' && $post->getOriginal('status') === 'published' ? $post->published_at : now());
        } else {
            $post->status = 'draft';
            $post->published_at = $publishAt;
        }

        if ($request->boolean('remove_cover') && $post->cover_image) {
            Storage::disk('public')->delete($post->cover_image);
            $post->cover_image = null;
        }
        if ($request->hasFile('cover')) {
            if ($post->cover_image) {
                Storage::disk('public')->delete($post->cover_image);
            }
            $post->cover_image = $request->file('cover')->store('posts/'.now()->format('Y/m'), 'public');
        }
    }

    private function savedMessage(Post $post): string
    {
        return match ($post->state()) {
            'scheduled' => 'Saved. It will publish '.$post->published_at->format('l, M j \a\t g:i a').'.',
            'draft' => 'Draft saved.',
            'expired' => 'Saved. It has expired, so it no longer shows in the feed.',
            default => 'Published.',
        };
    }

    private function formData(Request $request, Post $post): array
    {
        $user = $request->user();
        $scopes = [];
        if ($user->isSuperAdmin()) {
            $scopes['statewide'] = config('platform.name').' (statewide)';
        }
        foreach ($user->publishableClubs() as $club) {
            $scopes[$club->id] = $club->name;
        }
        abort_if($scopes === [], 403);

        return [
            'post' => $post,
            'scopes' => $scopes,
            'categories' => PostCategory::orderBy('sort_order')->get(),
            'revisions' => $post->exists ? $post->revisions()->with('user')->take(20)->get() : collect(),
        ];
    }
}
