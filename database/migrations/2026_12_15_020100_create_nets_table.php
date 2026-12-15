<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('net_date');
            $table->time('start_time')->nullable();
            $table->string('sponsor');
            $table->string('net_control_callsign', 16)->nullable();
            $table->string('net_control_name')->nullable();
            $table->decimal('frequency', 10, 4); // MHz
            $table->string('mode', 20);
            $table->string('repeater')->nullable(); // e.g. "W1GB, PL 77.0, -0.600"
            $table->text('notes')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('net_date');
        });

        Schema::create('net_check_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('net_id')->constrained()->cascadeOnDelete();
            $table->string('callsign', 16);
            $table->string('name')->nullable();
            $table->string('location')->nullable();
            $table->text('remarks')->nullable();
            $table->boolean('acknowledged')->default(false);
            $table->timestamp('checked_in_at');
            $table->foreignId('logged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['net_id', 'callsign']);
            $table->index('callsign');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('net_check_ins');
        Schema::dropIfExists('nets');
    }
};
