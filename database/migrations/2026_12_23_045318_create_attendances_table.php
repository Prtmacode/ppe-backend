
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();

            // Identitas karyawan
            $table->foreignId('employee_id')
                ->constrained('employees')
                ->cascadeOnDelete();

            // Tanggal kehadiran
            $table->date('attendance_date');

            // Waktu masuk dan pulang
            $table->dateTime('check_in_at');
            $table->dateTime('check_out_at')->nullable();

            $table->timestamps();

            // Satu catatan absensi per karyawan per hari
            $table->unique(
                ['employee_id', 'attendance_date'],
                'attendance_employee_date_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
