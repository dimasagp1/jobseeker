<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_application_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->onDelete('cascade');
            $table->foreignId('reference_type_id')->nullable()->constrained('reference_types')->nullOnDelete();
            $table->string('reference_type_name');
            $table->string('full_name');
            $table->string('relationship');
            $table->string('whatsapp_number', 30);
            $table->string('email');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_application_references');
    }
};

