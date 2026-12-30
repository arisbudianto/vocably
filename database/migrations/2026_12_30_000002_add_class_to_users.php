<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kosong untuk guru dan untuk akun siswa yang dipindahkan dari Firebase.
        Schema::table('users', function (Blueprint $table) {
            $table->string('prodi', 10)->nullable()->after('role');
            $table->string('kelas', 5)->nullable()->after('prodi');
            $table->index(['prodi', 'kelas']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['prodi', 'kelas']);
            $table->dropColumn(['prodi', 'kelas']);
        });
    }
};
