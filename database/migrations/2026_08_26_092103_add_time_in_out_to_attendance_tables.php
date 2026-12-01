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
        Schema::table('attendance_logbooks', function (Blueprint $table) {
            $table->string('start_time', 10)->nullable()->after('meeting_at'); // Jam Masuk (cth: 08:00)
            $table->string('end_time', 10)->nullable()->after('start_time');   // Jam Keluar (cth: 10:00)
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->string('time_in', 10)->nullable()->after('status');   // Jam Masuk Siswa
            $table->string('time_out', 10)->nullable()->after('time_in');  // Jam Keluar Siswa
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendance_logbooks', function (Blueprint $table) {
            $table->dropColumn(['start_time', 'end_time']);
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['time_in', 'time_out']);
        });
    }
};
