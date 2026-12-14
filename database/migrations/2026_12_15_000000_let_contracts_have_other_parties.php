<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Contracts are also signed with staff (or new hires) and referral companies, and hold rich text. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->change();
            $table->mediumText('body')->change();
            $table->string('party_type', 20)->default('client')->index();
            $table->foreignId('employee_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained()->restrictOnDelete();
            // Someone who is not recorded yet, such as a new hire or a company not yet added.
            $table->string('party_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employee_id');
            $table->dropConstrainedForeignId('partner_id');
            $table->dropIndex(['party_type']);
            $table->dropColumn(['party_type', 'party_name']);
        });
    }
};
