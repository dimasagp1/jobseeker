<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('seeker_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('seeker_profiles', 'summary')) {
                $table->text('summary')->nullable()->after('bio');
            }
            if (!Schema::hasColumn('seeker_profiles', 'languages')) {
                $table->json('languages')->nullable();
            }
            if (!Schema::hasColumn('seeker_profiles', 'resume_filename')) {
                $table->string('resume_filename')->nullable();
            }

            // Tambahan untuk Identitas Pelamar
            if (!Schema::hasColumn('seeker_profiles', 'linkedin_url')) {
                $table->string('linkedin_url')->nullable();
            }
            if (!Schema::hasColumn('seeker_profiles', 'expected_salary')) {
                $table->decimal('expected_salary', 15, 2)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seeker_profiles', function (Blueprint $table) {
            $columns = array_values(array_filter([
                'summary',
                'languages',
                'resume_filename',
                'linkedin_url',
                'expected_salary',
            ], fn (string $column) => Schema::hasColumn('seeker_profiles', $column)));

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};