<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if (!Schema::hasColumn('companies', 'mail_enabled')) {
                $table->boolean('mail_enabled')->default(false)->after('default_theme_mode');
            }
            if (!Schema::hasColumn('companies', 'mail_mailer')) {
                $table->string('mail_mailer', 30)->default('smtp')->after('mail_enabled');
            }
            if (!Schema::hasColumn('companies', 'mail_host')) {
                $table->string('mail_host')->nullable()->after('mail_mailer');
            }
            if (!Schema::hasColumn('companies', 'mail_port')) {
                $table->unsignedSmallInteger('mail_port')->nullable()->after('mail_host');
            }
            if (!Schema::hasColumn('companies', 'mail_encryption')) {
                $table->string('mail_encryption', 20)->nullable()->after('mail_port');
            }
            if (!Schema::hasColumn('companies', 'mail_username')) {
                $table->string('mail_username')->nullable()->after('mail_encryption');
            }
            if (!Schema::hasColumn('companies', 'mail_password')) {
                $table->text('mail_password')->nullable()->after('mail_username');
            }
            if (!Schema::hasColumn('companies', 'mail_from_address')) {
                $table->string('mail_from_address')->nullable()->after('mail_password');
            }
            if (!Schema::hasColumn('companies', 'mail_from_name')) {
                $table->string('mail_from_name')->nullable()->after('mail_from_address');
            }
            if (!Schema::hasColumn('companies', 'mail_reply_to_address')) {
                $table->string('mail_reply_to_address')->nullable()->after('mail_from_name');
            }
            if (!Schema::hasColumn('companies', 'mail_templates')) {
                $table->json('mail_templates')->nullable()->after('mail_reply_to_address');
            }
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $columns = [
                'mail_enabled',
                'mail_mailer',
                'mail_host',
                'mail_port',
                'mail_encryption',
                'mail_username',
                'mail_password',
                'mail_from_address',
                'mail_from_name',
                'mail_reply_to_address',
                'mail_templates',
            ];

            $existing = array_values(array_filter($columns, fn (string $col) => Schema::hasColumn('companies', $col)));
            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
