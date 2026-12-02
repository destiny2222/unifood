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
        Schema::create('job_listings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('department', 80)->nullable();
            $table->string('location', 120);
            $table->string('employment_type', 20);
            $table->string('salary', 120)->nullable();
            $table->string('summary', 300);
            $table->text('description');
            $table->text('requirements')->nullable();
            $table->date('closes_on')->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_listings');
    }
};
