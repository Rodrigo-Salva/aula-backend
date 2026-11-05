<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('number');
            $table->string('name', 40);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('open');
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->string('change_reason', 500)->nullable();
            $table->timestamps();
            $table->unique(['academic_year_id', 'number']);
        });
        Schema::create('document_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('level', 20);
            $table->string('kind', 30);
            $table->timestamps();
            $table->unique(['academic_year_id', 'level', 'kind']);
        });
        Schema::create('cash_closings', function (Blueprint $table) {
            $table->id();
            $table->date('closed_on')->unique();
            $table->foreignId('closed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('closed_at');
            $table->json('totals');
            $table->string('note', 500)->nullable();
            $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reopened_at')->nullable();
            $table->string('reopen_reason', 500)->nullable();
            $table->timestamps();
        });
        Schema::table('enrollments', function (Blueprint $table) {
            $table->date('enrolled_on')->nullable()->after('user_id');
            $table->string('admission_status', 20)->default('complete')->after('status');
            $table->date('provisional_until')->nullable()->after('admission_status');
        });
        Schema::table('enrollment_transfers', function (Blueprint $table) {
            $table->date('occurred_on')->nullable()->after('reason');
        });
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('correction_reason', 500)->nullable();
            $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('corrected_at')->nullable();
        });
        Schema::table('school_settings', function (Blueprint $table) {
            $table->string('document_policy', 20)->default('provisional');
            $table->unsignedSmallInteger('provisional_days')->default(30);
        });

        foreach (DB::table('academic_years')->get() as $year) {
            $start = Carbon::parse($year->starts_on);
            $end = Carbon::parse($year->ends_on);
            $days = max(4, $start->diffInDays($end) + 1);
            for ($number = 1; $number <= 4; $number++) {
                $termStart = $start->copy()->addDays((int) floor(($number - 1) * $days / 4));
                $termEnd = $number === 4 ? $end->copy() : $start->copy()->addDays((int) floor($number * $days / 4) - 1);
                DB::table('academic_terms')->insert([
                    'academic_year_id' => $year->id, 'number' => $number, 'name' => $number.'.º bimestre',
                    'starts_on' => $termStart->toDateString(), 'ends_on' => $termEnd->toDateString(),
                    'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        foreach (DB::table('enrollments')->get() as $enrollment) {
            DB::table('enrollments')->where('id', $enrollment->id)->update([
                'enrolled_on' => Carbon::parse($enrollment->created_at)->toDateString(),
            ]);
        }
        foreach (DB::table('enrollment_transfers')->get() as $transfer) {
            DB::table('enrollment_transfers')->where('id', $transfer->id)->update([
                'occurred_on' => Carbon::parse($transfer->created_at)->toDateString(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('school_settings', fn (Blueprint $table) => $table->dropColumn(['document_policy', 'provisional_days']));
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('corrected_by');
            $table->dropColumn(['correction_reason', 'corrected_at']);
        });
        Schema::table('enrollment_transfers', fn (Blueprint $table) => $table->dropColumn('occurred_on'));
        Schema::table('enrollments', fn (Blueprint $table) => $table->dropColumn(['enrolled_on', 'admission_status', 'provisional_until']));
        Schema::dropIfExists('cash_closings');
        Schema::dropIfExists('document_requirements');
        Schema::dropIfExists('academic_terms');
    }
};
