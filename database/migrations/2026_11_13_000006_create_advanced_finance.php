<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_aids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('approved_by')->constrained('users')->restrictOnDelete();
            $table->string('type', 20);
            $table->decimal('percentage', 5, 2)->nullable();
            $table->unsignedInteger('amount_cents')->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('reason', 500);
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('revoke_reason', 500)->nullable();
            $table->timestamps();
            $table->index(['school_id', 'student_id', 'academic_year_id'], 'financial_aids_student_year_index');
        });
        Schema::create('payment_agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 120);
            $table->date('signed_on');
            $table->string('status', 20)->default('active');
            $table->string('notes', 500)->nullable();
            $table->timestamps();
        });
        Schema::table('charges', function (Blueprint $table) {
            $table->unsignedInteger('base_amount_cents')->nullable()->after('amount_cents');
            $table->unsignedInteger('late_fee_cents')->default(0)->after('base_amount_cents');
            $table->foreignId('financial_aid_id')->nullable()->after('late_fee_cents')->constrained()->nullOnDelete();
            $table->foreignId('payment_agreement_id')->nullable()->after('financial_aid_id')->constrained()->nullOnDelete();
        });
        DB::table('charges')->update(['base_amount_cents' => DB::raw('amount_cents')]);
        Schema::create('charge_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('charge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->integer('amount_cents');
            $table->string('reason', 500);
            $table->timestamps();
            $table->index(['school_id', 'charge_id', 'type'], 'charge_adjustments_lookup_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('charge_adjustments');
        Schema::table('charges', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_agreement_id');
            $table->dropConstrainedForeignId('financial_aid_id');
            $table->dropColumn(['base_amount_cents', 'late_fee_cents']);
        });
        Schema::dropIfExists('payment_agreements');
        Schema::dropIfExists('financial_aids');
    }
};
