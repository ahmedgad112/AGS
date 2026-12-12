<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name_en')->unique();
            $table->string('name_ar');
            $table->timestamps();
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('type', 20)->index();
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('email')->unique();
            $table->string('phone', 40)->nullable();
            $table->string('whatsapp', 40)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('address')->nullable();
            $table->string('tax_number', 100)->nullable();
            $table->string('commercial_number', 100)->nullable();
            $table->string('source', 30)->nullable()->index();
            $table->date('registered_on')->index();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->string('avatar_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('client_communications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->text('summary');
            $table->dateTime('occurred_at');
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 40)->nullable();
            $table->string('job_title')->nullable();
            $table->string('specialization')->nullable();
            $table->string('employment_type', 20)->index();
            $table->date('joined_on')->nullable();
            $table->decimal('salary', 12, 2)->nullable();
            $table->string('avatar_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['employees', 'client_communications', 'clients', 'departments'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
