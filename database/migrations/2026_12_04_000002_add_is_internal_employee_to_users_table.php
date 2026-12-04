<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'is_internal_employee')) {
                $table->boolean('is_internal_employee')->default(false)->after('role');
            }
        });

        // Backfill akun lama yang hanya memiliki sesi psikotes karyawan internal dan belum pernah melamar lowongan
        if (Schema::hasTable('job_applications') && Schema::hasColumn('job_applications', 'application_type')) {
            $internalUserIds = DB::table('job_applications')
                ->where('application_type', 'internal_assessment')
                ->distinct()
                ->pluck('user_id');

            if ($internalUserIds->isNotEmpty()) {
                $recruitmentUserIds = DB::table('job_applications')
                    ->where(function ($q) {
                        $q->where('application_type', 'recruitment')
                            ->orWhereNull('application_type');
                    })
                    ->distinct()
                    ->pluck('user_id');

                $pureInternalIds = $internalUserIds->diff($recruitmentUserIds)->values()->all();

                if (!empty($pureInternalIds)) {
                    DB::table('users')
                        ->whereIn('id', $pureInternalIds)
                        ->where('role', 'seeker')
                        ->update(['is_internal_employee' => true]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'is_internal_employee')) {
                $table->dropColumn('is_internal_employee');
            }
        });
    }
};

