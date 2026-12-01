<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('student_feedbacks', 'deleted_by')) {
            Schema::table('student_feedbacks', function (Blueprint $table) {
                $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('student_feedbacks', 'deleted_by_name')) {
            Schema::table('student_feedbacks', function (Blueprint $table) {
                $table->string('deleted_by_name')->nullable();
            });
        }

        if (! Schema::hasColumn('student_feedbacks', 'deleted_at')) {
            Schema::table('student_feedbacks', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('student_feedbacks', 'deleted_by')) {
            Schema::table('student_feedbacks', function (Blueprint $table) {
                $table->dropConstrainedForeignId('deleted_by');
            });
        }

        if (Schema::hasColumn('student_feedbacks', 'deleted_by_name')) {
            Schema::table('student_feedbacks', function (Blueprint $table) {
                $table->dropColumn('deleted_by_name');
            });
        }

        if (Schema::hasColumn('student_feedbacks', 'deleted_at')) {
            Schema::table('student_feedbacks', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
