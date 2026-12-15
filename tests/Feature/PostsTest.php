<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostsTest extends TestCase
{
    use RefreshDatabase;

    private Club $club;

    private Club $other;

    private User $editor;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->club = Club::firstWhere('slug', 'gbarc');
        $this->other = Club::factory()->create(['slug' => 'other', 'short_name' => 'OTH', 'name' => 'Other Club']);
        $this->editor = User::factory()->inClub($this->club, 'editor')->create(['callsign' => 'W1ED']);
        $this->member = User::factory()->inClub($this->club, 'viewer')->create();
    }

    private function postData(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Field Day 2027 plans',
            'body' => '<p>We will operate <strong>3A</strong> from the park.</p>',
            'scope' => (string) $this->club->id,
            'visibility' => 'members',
            'tags' => 'field day, HF , field day',
            'allow_comments' => 1,
            'action' => 'publish',
        ];
    }

    public function test_editor_can_publish_a_post(): void
    {
        $this->actingAs($this->editor)->post('/posts', $this->postData() + ['cover' => UploadedFile::fake()->image('cover.jpg', 1200, 600)])
            ->assertRedirect('/posts/field-day-2027-plans');

        $post = Post::firstWhere('slug', 'field-day-2027-plans');
        $this->assertSame('published', $post->state());
        $this->assertSame($this->club->id, $post->club_id);
        $this->assertSame(['field day', 'HF'], $post->tags->pluck('name')->sortBy(fn ($n) => $n === 'HF')->values()->all());
        Storage::disk('public')->assertExists($post->cover_image);

        $this->actingAs($this->member)->get('/posts')->assertOk()->assertSee('Field Day 2027 plans');
        $this->actingAs($this->member)->get('/posts/field-day-2027-plans')->assertOk()->assertSee('3A', false);
    }

    public function test_viewers_cannot_write_posts(): void
    {
        $this->actingAs($this->member)->get('/posts/create')->assertForbidden();
        $this->actingAs($this->member)->post('/posts', $this->postData())->assertForbidden();
    }

    public function test_editor_cannot_post_for_another_club_or_statewide(): void
    {
        $this->actingAs($this->editor)->post('/posts', $this->postData(['scope' => (string) $this->other->id]))->assertForbidden();
        $this->actingAs($this->editor)->post('/posts', $this->postData(['scope' => 'statewide']))->assertForbidden();
    }

    public function test_body_is_sanitized(): void
    {
        $this->actingAs($this->editor)->post('/posts', $this->postData([
            'body' => '<p onclick="steal()">Hi<script>alert(1)</script></p><iframe src="https://evil.example/x"></iframe>'
                .'<iframe src="https://www.youtube-nocookie.com/embed/abc"></iframe><a href="javascript:alert(1)">x</a>',
        ]));
        $body = Post::first()->body;
        $this->assertStringNotContainsString('script', $body);
        $this->assertStringNotContainsString('onclick', $body);
        $this->assertStringNotContainsString('evil.example', $body);
        $this->assertStringNotContainsString('javascript:', $body);
        $this->assertStringContainsString('youtube-nocookie.com/embed/abc', $body);
    }

    public function test_drafts_and_scheduled_posts_are_hidden_from_readers(): void
    {
        $this->actingAs($this->editor)->post('/posts', $this->postData(['title' => 'Secret draft', 'action' => 'draft']));
        $this->actingAs($this->editor)->post('/posts', $this->postData(['title' => 'Coming soon', 'publish_at' => now()->addDay()->format('Y-m-d\TH:i')]));

        $this->assertSame('scheduled', Post::firstWhere('title', 'Coming soon')->state());
        $this->actingAs($this->member)->get('/posts')->assertDontSee('Secret draft')->assertDontSee('Coming soon');
        $this->actingAs($this->member)->get('/posts/secret-draft')->assertNotFound();
        $this->actingAs($this->editor)->get('/posts?view=drafts')->assertSee('Secret draft')->assertSee('Coming soon');

        $this->travel(2)->days();
        $this->actingAs($this->member)->get('/posts')->assertSee('Coming soon');
    }

    public function test_club_only_posts_stay_in_the_club(): void
    {
        $this->actingAs($this->editor)->post('/posts', $this->postData(['title' => 'Members only news', 'visibility' => 'club']));
        $outsider = User::factory()->inClub($this->other, 'viewer')->create();

        $this->actingAs($outsider)->get('/posts')->assertDontSee('Members only news');
        $this->actingAs($outsider)->get('/posts/members-only-news')->assertNotFound();
        $this->actingAs($this->member)->get('/posts/members-only-news')->assertOk();
    }

    public function test_editing_keeps_revisions_that_can_be_restored(): void
    {
        $this->actingAs($this->editor)->post('/posts', $this->postData());
        $post = Post::first();
        $this->actingAs($this->editor)->put("/posts/{$post->slug}", $this->postData(['title' => 'Field Day 2027: final plans', 'body' => '<p>New text</p>', 'action' => 'save']))
            ->assertRedirect();

        $post->refresh();
        $this->assertSame('Field Day 2027: final plans', $post->title);
        $this->assertSame('field-day-2027-plans', $post->slug, 'the address stays the same');
        $this->assertCount(1, $post->revisions);

        $this->actingAs($this->editor)->post("/posts/{$post->slug}/revisions/{$post->revisions->first()->id}/restore")->assertRedirect();
        $this->assertSame('Field Day 2027 plans', $post->fresh()->title);
        $this->assertCount(2, $post->fresh()->revisions);
    }

    public function test_comments_and_replies(): void
    {
        $this->actingAs($this->editor)->post('/posts', $this->postData());
        $post = Post::first();

        $this->actingAs($this->member)->post("/posts/{$post->slug}/comments", ['body' => 'Count me in!'])->assertRedirect();
        $first = Comment::first();
        $this->actingAs($this->editor)->post("/posts/{$post->slug}/comments", ['body' => 'Great', 'parent_id' => $first->id]);
        $reply = Comment::latest('id')->first();
        $this->assertSame($first->id, $reply->parent_id);

        $this->actingAs($this->member)->get("/posts/{$post->slug}")->assertSee('Count me in!')->assertSee('Great');

        // Readers can't delete others' comments; the editor can.
        $this->actingAs($this->member)->delete("/comments/{$reply->id}")->assertForbidden();
        $this->actingAs($this->editor)->delete("/comments/{$first->id}")->assertRedirect();
        $this->assertSoftDeleted($first);
    }

    public function test_platform_admin_posts_statewide(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create();
        $this->actingAs($admin)->post('/posts', $this->postData(['title' => 'Welcome to Nutmeg', 'scope' => 'statewide', 'is_featured' => 1]))->assertRedirect();

        $outsider = User::factory()->inClub($this->other, 'viewer')->create();
        $this->actingAs($outsider)->get('/posts')->assertSee('Welcome to Nutmeg');
        $this->actingAs($outsider)->get('/dashboard')->assertSee('Welcome to Nutmeg');
    }

    public function test_image_upload_for_the_editor(): void
    {
        $this->actingAs($this->editor)->postJson('/uploads/images', ['image' => UploadedFile::fake()->image('antenna.png')])
            ->assertCreated()->assertJsonPath('url', fn ($url) => str_starts_with($url, '/storage/uploads/'));
        $this->actingAs($this->editor)->postJson('/uploads/images', ['image' => UploadedFile::fake()->create('evil.svg', 1, 'image/svg+xml')])
            ->assertUnprocessable();
        $this->actingAs($this->member)->postJson('/uploads/images', ['image' => UploadedFile::fake()->image('a.png')])->assertForbidden();
    }
}
