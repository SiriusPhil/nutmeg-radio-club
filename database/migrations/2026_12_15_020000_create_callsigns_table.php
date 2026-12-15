<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Local cache of callsign lookups (QRZ / callook.info), so repeat
 * check-ins resolve instantly without hitting an outside service.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('callsigns', function (Blueprint $table) {
            $table->id();
            $table->string('callsign', 16)->unique();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('nickname')->nullable();
            // Set by net control ("goes by Bob"); never overwritten by a lookup.
            $table->string('preferred_name')->nullable();
            $table->string('city')->nullable();
            $table->string('state', 64)->nullable();
            $table->string('country')->nullable();
            $table->string('grid', 10)->nullable();
            $table->string('license_class', 32)->nullable();
            $table->string('source', 20)->nullable(); // qrz, callook, manual
            $table->boolean('found')->default(true);
            $table->timestamp('looked_up_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('callsigns');
    }
};
