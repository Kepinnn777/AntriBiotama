<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique();
            $table->char('nik', 16)->nullable()->unique();
            $table->string('phone', 20)->nullable();
            $table->string('role', 20)->default('pasien')->index();
        });

        Schema::create('polis', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('dokters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poli_id')->constrained('polis')->cascadeOnDelete();
            $table->string('name');
            $table->string('specialty')->nullable();
            $table->string('phone', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['poli_id', 'is_active']);
        });

        Schema::create('poli_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poli_id')->constrained('polis')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['poli_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('jadwal_poli', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poli_id')->constrained('polis')->cascadeOnDelete();
            $table->foreignId('dokter_id')->nullable()->constrained('dokters')->nullOnDelete();
            $table->unsignedTinyInteger('hari');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['poli_id', 'hari', 'is_active']);
        });

        Schema::create('antrians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poli_id')->constrained('polis')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_pasien');
            $table->date('tanggal');
            $table->unsignedInteger('nomor');
            $table->string('status', 20)->default('menunggu');
            $table->timestamp('waktu_dipanggil')->nullable();
            $table->timestamp('waktu_selesai')->nullable();
            $table->timestamps();

            $table->unique(['poli_id', 'tanggal', 'nomor']);
            $table->index(['poli_id', 'tanggal', 'status']);
            $table->index(['user_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('antrians');
        Schema::dropIfExists('jadwal_poli');
        Schema::dropIfExists('poli_user');
        Schema::dropIfExists('dokters');
        Schema::dropIfExists('polis');

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropUnique(['nik']);
            $table->dropIndex(['role']);
            $table->dropColumn(['username', 'nik', 'phone', 'role']);
        });
    }
};
