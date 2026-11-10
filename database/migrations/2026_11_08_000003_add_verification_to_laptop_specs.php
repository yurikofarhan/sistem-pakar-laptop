<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Status verifikasi spesifikasi laptop + riwayat pengajuan.
     *
     * Default 'verified' agar seluruh data lama dan data yang dibuat admin
     * tetap dipakai untuk rekomendasi (perilaku lama tidak berubah).
     */
    public function up(): void
    {
        Schema::table('laptop_specs', function (Blueprint $table) {
            $table->string('verification_status', 20)->default('verified')->index();
            $table->foreignId('submitted_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_note')->nullable();
        });

        Schema::create('laptop_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laptop_spec_id')->constrained('laptop_specs')->cascadeOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laptop_verifications');

        Schema::table('laptop_specs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['verification_status', 'verified_at', 'verification_note']);
        });
    }
};
