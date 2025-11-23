<?php
// database/migrations/2025_11_22_234151_update_borrowings_table_add_timestamps_and_status.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // Cek apakah kolom sudah ada, kalau belum baru ditambah
        if (!Schema::hasColumn('borrowings', 'requested_at')) {
            Schema::table('borrowings', function (Blueprint $table) {
                $table->timestamp('requested_at')->nullable()->after('status');
            });
        }

        if (!Schema::hasColumn('borrowings', 'confirmed_at')) {
            Schema::table('borrowings', function (Blueprint $table) {
                $table->timestamp('confirmed_at')->nullable()->after('status');
            });
        }

        if (!Schema::hasColumn('borrowings', 'cancelled_at')) {
            Schema::table('borrowings', function (Blueprint $table) {
                $table->timestamp('cancelled_at')->nullable()->after('status');
            });
        }

        // Update enum status (ini yang penting!)
        DB::statement("ALTER TABLE borrowings MODIFY status ENUM('requested', 'confirmed', 'cancelled') DEFAULT 'requested'");

        // Set requested_at dari created_at untuk data yang sudah ada
        DB::table('borrowings')
            ->whereNull('requested_at')
            ->update(['requested_at' => DB::raw('created_at')]);
    }

    public function down()
    {
        // Kembalikan enum status
        DB::statement("ALTER TABLE borrowings MODIFY status ENUM('requested', 'konfirmasi') DEFAULT 'requested'");
    }
};