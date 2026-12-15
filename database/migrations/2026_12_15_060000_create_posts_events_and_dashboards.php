<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Posts (club or statewide news), the events calendar, and each person's
 * home page of widgets.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---- Posts --------------------------------------------------------
        Schema::create('post_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('slug', 80)->unique();
            $table->string('color', 20)->default('slate');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        foreach ([['News', 'red'], ['Club business', 'slate'], ['Technical', 'sky'], ['Nets', 'orange'], ['Public service', 'amber'], ['Contests & awards', 'violet'], ['Education', 'emerald'], ['Swap & shop', 'pink']] as $i => [$name, $color]) {
            \Illuminate\Support\Facades\DB::table('post_categories')->insert([
                'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name), 'color' => $color,
                'sort_order' => ($i + 1) * 10, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('club_id')->nullable()->constrained()->cascadeOnDelete(); // null = statewide
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('post_categories')->nullOnDelete();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->string('excerpt', 500)->nullable();
            $table->longText('body')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('status', 20)->default('draft'); // draft | published
            $table->string('visibility', 20)->default('members'); // public | members | club
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->boolean('allow_comments')->default(true);
            $table->unsignedInteger('views')->default(0);
            $table->unsignedSmallInteger('reading_minutes')->default(1);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'published_at']);
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('slug', 60)->unique();
            $table->timestamps();
        });

        Schema::create('post_tag', function (Blueprint $table) {
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['post_id', 'tag_id']);
        });

        Schema::create('post_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 200);
            $table->string('excerpt', 500)->nullable();
            $table->longText('body')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->softDeletes();
        });

        // ---- Events -------------------------------------------------------
        Schema::create('event_series', function (Blueprint $table) {
            $table->id();
            $table->string('freq', 10);
            $table->unsignedTinyInteger('interval')->default(1);
            $table->json('weekdays')->nullable();
            $table->string('monthly_mode', 5)->nullable();
            $table->date('until')->nullable();
            $table->unsignedSmallInteger('count')->nullable();
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('club_id')->nullable()->constrained()->cascadeOnDelete(); // null = statewide
            $table->foreignId('series_id')->nullable()->constrained('event_series')->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->string('category', 30)->default('meeting');
            $table->string('summary', 300)->nullable();
            $table->longText('description')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->boolean('all_day')->default(false);
            $table->string('location_name', 150)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('online_url', 255)->nullable();
            $table->string('on_air', 120)->nullable(); // e.g. "146.520 MHz FM, PL 100.0"
            $table->string('contact', 150)->nullable();
            $table->string('cover_image')->nullable();
            $table->string('visibility', 20)->default('members');
            $table->boolean('is_published')->default(true);
            $table->boolean('is_cancelled')->default(false);
            $table->boolean('rsvp_enabled')->default(false);
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('starts_at');
        });

        Schema::create('event_rsvps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('response', 10); // going | maybe | no
            $table->unsignedTinyInteger('guests')->default(0);
            $table->string('note', 200)->nullable();
            $table->timestamps();
            $table->unique(['event_id', 'user_id']);
        });

        // ---- Home page widgets -------------------------------------------
        Schema::create('dashboard_widgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete(); // null = default layout
            $table->string('widget', 40);
            $table->string('size', 10)->default('third'); // third | half | two-thirds | full
            $table->unsignedSmallInteger('position')->default(0);
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'position']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('calendar_token', 64)->nullable()->unique()->after('remember_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('calendar_token'));
        foreach (['dashboard_widgets', 'event_rsvps', 'events', 'event_series', 'comments', 'post_revisions', 'post_tag', 'tags', 'posts', 'post_categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
