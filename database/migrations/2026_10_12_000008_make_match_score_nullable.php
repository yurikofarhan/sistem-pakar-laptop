<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Membuat recommendations.match_score boleh NULL agar diagnosis baru
     * tidak menyimpan skor pengganti (NULL = tanpa skor, bukan 0/100).
     * Data lama tidak diubah. Tanpa doctrine/dbal:
     * - MySQL/PostgreSQL: ALTER COLUMN langsung.
     * - SQLite: tabel dibangun ulang dengan isi disalin. Index unique
     *   bernama dibuat sebagai statement terpisah (nama global di skema
     *   SQLite), sehingga index lama harus DROP lebih dulu sebelum tabel
     *   baru memakai nama index yang sama, lalu rename memindahkan index.
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE recommendations MODIFY match_score DECIMAL(5, 2) NULL');

            return;
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE recommendations ALTER COLUMN match_score DROP NOT NULL');

            return;
        }

        // SQLite (termasuk database test): bangun ulang tabel, salin data.
        Schema::disableForeignKeyConstraints();

        DB::statement('DROP INDEX IF EXISTS recommendations_session_rank_unique');
        DB::statement('DROP INDEX IF EXISTS recommendations_session_laptop_unique');

        Schema::create('recommendations_new', function (Blueprint $table) {
            $table->id();
            $table->foreignId('diagnostic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('laptop_spec_id')->constrained()->cascadeOnDelete();
            $table->integer('rank');
            $table->string('match_reason');
            $table->decimal('match_score', 5, 2)->nullable();
            $table->json('match_details')->nullable();
            $table->timestamps();

            $table->unique(['diagnostic_session_id', 'rank'], 'recommendations_session_rank_unique');
            $table->unique(['diagnostic_session_id', 'laptop_spec_id'], 'recommendations_session_laptop_unique');
        });

        DB::table('recommendations_new')->insertUsing(
            ['id', 'diagnostic_session_id', 'laptop_spec_id', 'rank', 'match_reason', 'match_score', 'match_details', 'created_at', 'updated_at'],
            DB::table('recommendations')->select('id', 'diagnostic_session_id', 'laptop_spec_id', 'rank', 'match_reason', 'match_score', 'match_details', 'created_at', 'updated_at')
        );

        Schema::drop('recommendations');
        Schema::rename('recommendations_new', 'recommendations');

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     *
     * Catatan: pada SQLite gagal bila sudah ada baris match_score NULL
     * (SQLite menegakkan NOT NULL saat INSERT SELECT).
     */
    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE recommendations MODIFY match_score DECIMAL(5, 2) NOT NULL');

            return;
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE recommendations ALTER COLUMN match_score SET NOT NULL');

            return;
        }

        Schema::disableForeignKeyConstraints();

        DB::statement('DROP INDEX IF EXISTS recommendations_session_rank_unique');
        DB::statement('DROP INDEX IF EXISTS recommendations_session_laptop_unique');

        Schema::create('recommendations_new', function (Blueprint $table) {
            $table->id();
            $table->foreignId('diagnostic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('laptop_spec_id')->constrained()->cascadeOnDelete();
            $table->integer('rank');
            $table->string('match_reason');
            $table->decimal('match_score', 5, 2);
            $table->json('match_details')->nullable();
            $table->timestamps();

            $table->unique(['diagnostic_session_id', 'rank'], 'recommendations_session_rank_unique');
            $table->unique(['diagnostic_session_id', 'laptop_spec_id'], 'recommendations_session_laptop_unique');
        });

        DB::table('recommendations_new')->insertUsing(
            ['id', 'diagnostic_session_id', 'laptop_spec_id', 'rank', 'match_reason', 'match_score', 'match_details', 'created_at', 'updated_at'],
            DB::table('recommendations')->select('id', 'diagnostic_session_id', 'laptop_spec_id', 'rank', 'match_reason', 'match_score', 'match_details', 'created_at', 'updated_at')
        );

        Schema::drop('recommendations');
        Schema::rename('recommendations_new', 'recommendations');

        Schema::enableForeignKeyConstraints();
    }
};
