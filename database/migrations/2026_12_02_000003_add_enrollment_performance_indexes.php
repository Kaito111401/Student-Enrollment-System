<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->index('created_at', 'enrollments_created_at_index');
            $table->index(['enrollment_status', 'created_at'], 'enrollments_status_created_at_index');
            $table->index(
                ['student_id', 'enrollment_status', 'created_at'],
                'enrollments_student_status_created_at_index',
            );
        });

        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            Schema::table('students', function (Blueprint $table) {
                $table->index('user_id', 'students_user_id_index');
            });
        }
    }

    public function down(): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            Schema::table('students', function (Blueprint $table) {
                $table->dropIndex('students_user_id_index');
            });
        }

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropIndex('enrollments_created_at_index');
            $table->dropIndex('enrollments_status_created_at_index');
            $table->dropIndex('enrollments_student_status_created_at_index');
        });
    }
};
