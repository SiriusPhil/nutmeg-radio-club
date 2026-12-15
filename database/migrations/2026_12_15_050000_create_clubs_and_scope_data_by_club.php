<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nutmeg Radio Club: the app becomes a platform hosting many clubs.
 * - clubs + club_user (a person's role in each club)
 * - nets, members and audit entries belong to a club
 * - existing data moves into GBARC, the first club
 * - existing "admin" users become platform administrators
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clubs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('short_name', 32);
            $table->string('slug', 40)->unique();
            $table->string('callsign', 16)->nullable();
            $table->string('website')->nullable();
            $table->string('city')->nullable();
            $table->text('description')->nullable();
            $table->string('logo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('club_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('club_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('viewer'); // admin, net_control, viewer
            $table->timestamps();
            $table->unique(['club_id', 'user_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_super_admin')->default(false)->after('role');
        });

        Schema::table('nets', function (Blueprint $table) {
            $table->foreignId('club_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        Schema::table('members', function (Blueprint $table) {
            $table->foreignId('club_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });
        Schema::table('members', function (Blueprint $table) {
            $table->dropUnique(['callsign']);
            $table->unique(['club_id', 'callsign']);
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->foreignId('club_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });

        // GBARC is the first club; everything so far belongs to it.
        $now = now();
        $gbarc = DB::table('clubs')->insertGetId([
            'name' => 'Greater Bridgeport Amateur Radio Club',
            'short_name' => 'GBARC',
            'slug' => 'gbarc',
            'city' => 'Bridgeport',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('nets')->update(['club_id' => $gbarc]);
        DB::table('members')->update(['club_id' => $gbarc]);

        foreach (DB::table('users')->get(['id', 'role']) as $user) {
            DB::table('club_user')->insert([
                'club_id' => $gbarc,
                'user_id' => $user->id,
                'role' => $user->role ?: 'viewer',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            if ($user->role === 'admin') {
                DB::table('users')->where('id', $user->id)->update(['is_super_admin' => true]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('audit_logs', fn (Blueprint $t) => $t->dropConstrainedForeignId('club_id'));
        Schema::table('members', function (Blueprint $table) {
            $table->dropUnique(['club_id', 'callsign']);
            $table->dropConstrainedForeignId('club_id');
            $table->unique('callsign');
        });
        Schema::table('nets', fn (Blueprint $t) => $t->dropConstrainedForeignId('club_id'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_super_admin'));
        Schema::dropIfExists('club_user');
        Schema::dropIfExists('clubs');
    }
};
