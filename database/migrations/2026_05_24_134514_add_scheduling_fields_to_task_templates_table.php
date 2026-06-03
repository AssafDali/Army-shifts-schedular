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
        Schema::table('task_templates', function (Blueprint $table) {
            $table->string('schedule_type')->default('24_7')->after('duration_minutes');
            $table->time('start_time')->nullable()->after('schedule_type');
            $table->json('days_of_week')->nullable()->after('start_time');
            $table->date('specific_date')->nullable()->after('days_of_week');
            
            $table->dropColumn('is_recurring');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('task_templates', function (Blueprint $table) {
            $table->boolean('is_recurring')->default(false)->after('duration_minutes');
            
            $table->dropColumn(['schedule_type', 'start_time', 'days_of_week', 'specific_date']);
        });
    }
};
