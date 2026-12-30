<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengaturan tes per prodi dan kelas, diisi guru.
        Schema::create('class_tests', function (Blueprint $table) {
            $table->id();
            $table->string('prodi', 10);
            $table->string('kelas', 5);
            $table->string('band', 2)->nullable();
            $table->boolean('post_open')->default(false);
            $table->timestamps();
            $table->unique(['prodi', 'kelas']);
        });

        Schema::create('test_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('stage', ['pre', 'post']);
            $table->string('instrument_version', 10);
            $table->string('band', 2);
            // Urutan butir dan pilihan yang benar-benar dilihat siswa.
            $table->json('items');
            $table->json('answers');
            $table->dateTime('started_at');
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_attempts');
        Schema::dropIfExists('class_tests');
    }
};
