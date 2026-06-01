<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('status')->default('saved')->index();
            $table->string('source')->nullable();
            $table->string('employment_type')->nullable();
            $table->string('location')->nullable();
            $table->string('salary_range')->nullable();
            $table->string('posting_url')->nullable();
            $table->string('priority')->default('medium');
            $table->date('applied_at')->nullable();
            $table->date('deadline_at')->nullable();
            $table->timestamp('response_received_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'applied_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_applications');
    }
};
