<?php
// database/migrations/2025_xx_xx_xxxxxx_update_borrowings_table_add_new_status_columns.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Step 1: Tambah kolom baru
        Schema::table('borrowings', function (Blueprint $table) {
            $table->timestamp('requested_at')->nullable()->after('status');
            $table->timestamp('confirmed_at')->nullable()->after('requested_at');
            $table->timestamp('cancelled_at')->nullable()->after('confirmed_at');
        });

        // Step 2: Update data yang sudah ada
        // Set requested_at = created_at untuk semua data yang sudah ada
        DB::table('borrowings')->update([
            'requested_at' => DB::raw('created_at')
        ]);

        // Set confirmed_at = borrowed_at untuk yang sudah dikonfirmasi
        DB::table('borrowings')
            ->where('status', 'konfirmasi')
            ->update([
                'confirmed_at' => DB::raw('borrowed_at')
            ]);

        // Step 3: Ubah enum status untuk menambahkan opsi baru
        // IMPORTANT: Backup data dulu sebelum alter enum!
        DB::statement("ALTER TABLE borrowings MODIFY COLUMN status ENUM('requested', 'confirmed', 'cancelled', 'returned', 'konfirmasi') DEFAULT 'requested'");

        // Step 4: Update status lama 'konfirmasi' jadi 'confirmed' (optional)
        // Uncomment jika ingin migrasi data lama ke status baru
        // DB::table('borrowings')
        //     ->where('status', 'konfirmasi')
        //     ->update(['status' => 'confirmed']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Kembalikan status ke enum lama
        DB::statement("ALTER TABLE borrowings MODIFY COLUMN status ENUM('requested', 'konfirmasi') DEFAULT 'requested'");

        // Hapus kolom baru
        Schema::table('borrowings', function (Blueprint $table) {
            $table->dropColumn(['requested_at', 'confirmed_at', 'cancelled_at']);
        });
    }
};