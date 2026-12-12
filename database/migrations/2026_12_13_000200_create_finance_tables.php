<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->decimal('paid_total', 14, 2)->default(0);
            $table->char('currency', 3);
            $table->date('issued_on');
            $table->date('due_on')->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $this->moneyColumns($table);
        });

        Schema::create('partner_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('partner_id')->constrained()->restrictOnDelete();
            $this->moneyColumns($table);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_payouts');
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('invoices');
    }

    private function moneyColumns(Blueprint $table): void
    {
        $table->decimal('amount', 14, 2);
        $table->date('paid_on');
        $table->string('method', 20);
        $table->string('note', 500)->nullable();
        $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
        $table->timestamp('voided_at')->nullable();
        $table->string('void_reason', 500)->nullable();
        $table->timestamps();
    }
};
