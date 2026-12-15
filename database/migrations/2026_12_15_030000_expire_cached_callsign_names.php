<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Name parsing was fixed (suffixes like "Jr" were read as the first name).
 * Mark looked-up names stale so each is fetched again the next time that
 * station is typed in. Names set by net control (preferred_name) are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('callsigns')->whereIn('source', ['qrz', 'callook'])->update(['looked_up_at' => null]);
    }

    public function down(): void
    {
        //
    }
};
