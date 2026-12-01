<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        // 1. Expand enum on MySQL/MariaDB first so both old & new values are valid during conversion
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('superadmin', 'admin', 'company', 'seeker') NOT NULL DEFAULT 'seeker'");
        }

        // 2. Convert any existing 'company' role users into 'admin' (HR Recruiter)
        DB::table('users')->where('role', 'company')->update(['role' => 'admin']);

        // 3. Ensure at least one superadmin exists by promoting the earliest admin if none exist
        $hasSuperAdmin = DB::table('users')->where('role', 'superadmin')->exists();
        if (!$hasSuperAdmin) {
            $firstAdmin = DB::table('users')->where('role', 'admin')->orderBy('id')->first();
            if ($firstAdmin) {
                DB::table('users')->where('id', $firstAdmin->id)->update(['role' => 'superadmin']);
            }
        }

        // 4. Finalize enum without 'company'
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('superadmin', 'admin', 'seeker') NOT NULL DEFAULT 'seeker'");
        }

        // 5. Add global theme settings columns to companies (siteSettings)
        Schema::table('companies', function (Blueprint $table) {
            if (!Schema::hasColumn('companies', 'theme_palette')) {
                $table->string('theme_palette', 30)->default('emerald');
            }
            if (!Schema::hasColumn('companies', 'default_theme_mode')) {
                $table->string('default_theme_mode', 15)->default('light');
            }
        });
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('superadmin', 'admin', 'company', 'seeker') NOT NULL DEFAULT 'seeker'");
        }

        DB::table('users')->where('role', 'superadmin')->update(['role' => 'admin']);

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'company', 'seeker') NOT NULL DEFAULT 'seeker'");
        }

        Schema::table('companies', function (Blueprint $table) {
            $drop = [];
            if (Schema::hasColumn('companies', 'theme_palette')) {
                $drop[] = 'theme_palette';
            }
            if (Schema::hasColumn('companies', 'default_theme_mode')) {
                $drop[] = 'default_theme_mode';
            }
            if (!empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
