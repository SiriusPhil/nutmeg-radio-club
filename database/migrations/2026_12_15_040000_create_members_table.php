<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('callsign', 16)->unique();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('city')->nullable();
            $table->string('state', 64)->nullable();
            $table->string('license_class', 32)->nullable();
            $table->string('membership_type', 32)->default('Full');
            $table->string('status', 16)->default('active'); // active, lapsed
            $table->date('member_since')->nullable();
            $table->date('dues_paid_through')->nullable();
            $table->boolean('arrl_member')->default(false);
            $table->text('notes')->nullable();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'last_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
