<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Normalisasi operator kondisi rule lama yang TIDAK didukung
 * `ForwardChainingService::matchCondition()`.
 *
 * matchCondition() hanya mengenali:
 *   equals, not_equals, greater_than, greater_than_or_equal,
 *   less_than, less_than_or_equal, in, not_in, contains, null, not_null
 *
 * Operator `eq` dan `gte` jatuh ke `default => false` sehingga seluruh
 * rule yang memakainya tidak pernah terpicu. Migration ini hanya
 * mengubah baris dengan operator tersebut; operator yang sudah valid
 * TIDAK disentuh.
 *
 * Tidak ada perubahan schema. Idempotent: dijalankan ulang tidak
 * mengubah apa pun (tidak ada lagi baris ber-operator eq/gte).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('rule_conditions')
            ->where('operator', 'eq')
            ->update(['operator' => 'equals', 'updated_at' => now()]);

        DB::table('rule_conditions')
            ->where('operator', 'gte')
            ->update(['operator' => 'greater_than_or_equal', 'updated_at' => now()]);
    }

    /**
     * Rollback aman: TIDAK mengubah balik operator.
     *
     * Perbaikan ini bersifat normalisasi data satu arah. Mengubah
     * `equals` -> `eq` secara global akan merusak rule yang sejak awal
     * memang memakai operator valid. Karena tidak ada tabel pemetaan
     * (dilarang mengubah schema), rollback dikosongkan agar tidak
     * menimbulkan kerusakan data. Migration tetap aman di-rollback
     * (no-op) tanpa error.
     */
    public function down(): void
    {
        // No-op (lihat keterangan di atas).
    }
};
