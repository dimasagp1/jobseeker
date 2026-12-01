<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reconcile columns added to already-ran 2026_01_19 migrations after initial deployment.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('jobs', 'department')) {
            Schema::table('jobs', function (Blueprint $table) {
                $table->string('department')->nullable()->after('slug');
            });
        }

        if (!Schema::hasColumn('jobs', 'work_setting')) {
            Schema::table('jobs', function (Blueprint $table) {
                $table->enum('work_setting', ['on_site', 'remote', 'hybrid'])
                    ->default('on_site')
                    ->after('department');
            });
        }

        if (!Schema::hasColumn('jobs', 'is_salary_visible')) {
            Schema::table('jobs', function (Blueprint $table) {
                $table->boolean('is_salary_visible')->default(true)->after('work_setting');
            });
        }

        if (!Schema::hasColumn('jobs', 'salary_currency')) {
            Schema::table('jobs', function (Blueprint $table) {
                $table->string('salary_currency', 3)->default('IDR')->after('salary_max');
            });
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $statusColumn = DB::selectOne("SHOW COLUMNS FROM `job_applications` WHERE Field = 'status'");
            $type = $statusColumn->Type ?? '';
            $requiredValues = ["'test_invited'", "'test_in_progress'", "'test_completed'"];
            $missingEnumValue = false;

            foreach ($requiredValues as $value) {
                if (!str_contains($type, $value)) {
                    $missingEnumValue = true;
                    break;
                }
            }

            if ($missingEnumValue) {
                DB::statement("ALTER TABLE job_applications MODIFY COLUMN status ENUM('pending', 'reviewed', 'shortlisted', 'test_invited', 'test_in_progress', 'test_completed', 'interview', 'accepted', 'rejected') NOT NULL DEFAULT 'pending'");
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentionally left as a no-op because these columns belong to the base 2026_01_19 schema.
    }
};
