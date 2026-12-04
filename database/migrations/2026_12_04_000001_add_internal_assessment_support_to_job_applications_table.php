<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->unsignedBigInteger('job_id')->nullable()->change();
            $table->string('cv_path')->nullable()->change();

            if (!Schema::hasColumn('job_applications', 'application_type')) {
                $table->string('application_type', 32)->default('recruitment')->index()->after('user_id');
            }
            if (!Schema::hasColumn('job_applications', 'assessment_title')) {
                $table->string('assessment_title')->nullable()->after('application_type');
            }
            if (!Schema::hasColumn('job_applications', 'required_tests')) {
                $table->json('required_tests')->nullable()->after('assessment_title');
            }
            if (!Schema::hasColumn('job_applications', 'test_access_enabled')) {
                $table->boolean('test_access_enabled')->default(true)->after('status');
            }
            if (!Schema::hasColumn('job_applications', 'test_expires_at')) {
                $table->timestamp('test_expires_at')->nullable()->after('test_access_enabled');
            }
        });
    }

    public function down(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $columns = array_values(array_filter([
                'application_type',
                'assessment_title',
                'required_tests',
                'test_access_enabled',
                'test_expires_at',
            ], fn (string $col) => Schema::hasColumn('job_applications', $col)));

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
