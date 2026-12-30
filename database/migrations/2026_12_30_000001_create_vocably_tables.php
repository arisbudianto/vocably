<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_access_codes', function (Blueprint $table) {
            $table->id();
            // Peka huruf besar/kecil: "k7Rq2mXf" tidak sama dengan "K7RQ2MXF".
            $table->string('code', 32)->collation('utf8mb4_bin')->unique();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 10)->default('siswa')->index()->after('password');
            $table->foreignId('teacher_access_code_id')->nullable()->after('role')
                ->constrained()->restrictOnDelete();
            // ID asal di Firebase, supaya impor bisa diulang tanpa data ganda.
            $table->string('firebase_id', 128)->nullable()->unique();
        });

        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('vocab_words', function (Blueprint $table) {
            $table->id();
            // Selalu tersimpan lowercase + trim (VocabWord::normalize).
            $table->string('word', 100)->collation('utf8mb4_bin')->unique();
            $table->char('cefr_level', 2);
            $table->string('source', 20);
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['cefr_level', 'word']);
        });

        Schema::create('word_meanings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vocab_word_id')->constrained()->cascadeOnDelete();
            // Posisi 0 = makna utama, dipakai di daftar kata.
            $table->unsignedSmallInteger('position');
            $table->string('pos', 20)->index();
            $table->string('translation')->nullable();
            $table->timestamps();
            $table->unique(['vocab_word_id', 'position']);
        });

        Schema::create('topic_vocab_word', function (Blueprint $table) {
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vocab_word_id')->constrained()->cascadeOnDelete();
            $table->primary(['topic_id', 'vocab_word_id']);
        });

        Schema::create('target_word_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->char('cefr_level', 2);
            $table->dateTime('start_at');
            // NULL = tanpa batas akhir.
            $table->dateTime('end_at')->nullable();
            $table->string('firebase_id', 128)->nullable()->unique();
            $table->timestamps();
            $table->index(['start_at', 'end_at']);
        });

        Schema::create('target_word_set_vocab_word', function (Blueprint $table) {
            $table->foreignId('target_word_set_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vocab_word_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->primary(['target_word_set_id', 'vocab_word_id'], 'target_set_word_primary');
        });

        Schema::create('learning_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('source_type', 30);
            $table->string('current_phase', 20)->default('membaca');
            $table->string('story_title')->nullable();
            // Disimpan bertanda [[kata|bentuk]] supaya riwayat bisa dirender ulang.
            $table->text('story_content')->nullable();
            $table->text('story_translation')->nullable();
            $table->json('cloze_options')->nullable();
            $table->json('cloze_answers')->nullable();
            $table->json('cloze_result')->nullable();
            $table->json('transcript')->nullable();
            // Cakupan sesi: dipakai siswa (dengan/tanpa saran) atau AI pada giliran paksa.
            $table->json('words_used')->nullable();
            // Hanya pemakaian mandiri siswa. Ini yang menentukan "mastered".
            $table->json('independent_words')->nullable();
            $table->unsignedInteger('missed_turns')->default(0);
            $table->boolean('suggestion_used')->default(false);
            $table->text('pending_suggestion')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->string('firebase_id', 128)->nullable()->unique();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('learning_session_vocab_word', function (Blueprint $table) {
            $table->foreignId('learning_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vocab_word_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->primary(['learning_session_id', 'vocab_word_id'], 'session_word_primary');
        });

        // Ada baris = kata sudah dipelajari. Tidak ada baris = belum.
        Schema::create('learning_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vocab_word_id')->constrained()->cascadeOnDelete();
            $table->string('mastery_status', 10)->default('difficult');
            $table->foreignId('last_session_id')->nullable()->constrained('learning_sessions')->nullOnDelete();
            $table->dateTime('first_learned_at');
            $table->timestamps();
            $table->unique(['user_id', 'vocab_word_id']);
            $table->index(['user_id', 'mastery_status']);
        });
    }

    public function down(): void
    {
        foreach (['learning_progress', 'learning_session_vocab_word', 'learning_sessions', 'target_word_set_vocab_word',
            'target_word_sets', 'topic_vocab_word', 'word_meanings', 'vocab_words', 'topics'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('teacher_access_code_id');
            $table->dropColumn(['role', 'firebase_id']);
        });
        Schema::dropIfExists('teacher_access_codes');
    }
};
