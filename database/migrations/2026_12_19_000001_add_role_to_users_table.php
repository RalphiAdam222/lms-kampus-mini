<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('mahasiswa')->index();
            $table->string('nim')->nullable()->unique();
            $table->string('nidn')->nullable()->unique();
            $table->boolean('is_active')->default(true);
        });
    }
    public function down(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role','nim','nidn','is_active']);
        });
    }
};
