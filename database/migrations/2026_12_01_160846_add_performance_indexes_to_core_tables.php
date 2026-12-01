<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->index('role', 'users_role_index');
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->index('status', 'schedules_status_index');
            $table->index('scheduled_date', 'schedules_scheduled_date_index');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->index('type', 'transactions_type_index');
            $table->index('transaction_date', 'transactions_transaction_date_index');
        });

        Schema::table('crops', function (Blueprint $table) {
            $table->index('category', 'crops_category_index');
        });

        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('CREATE INDEX lands_qr_code_text_index ON lands (qr_code_text(191))');
        } else {
            Schema::table('lands', function (Blueprint $table) {
                $table->index('qr_code_text', 'lands_qr_code_text_index');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_role_index');
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropIndex('schedules_status_index');
            $table->dropIndex('schedules_scheduled_date_index');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('transactions_type_index');
            $table->dropIndex('transactions_transaction_date_index');
        });

        Schema::table('crops', function (Blueprint $table) {
            $table->dropIndex('crops_category_index');
        });

        Schema::table('lands', function (Blueprint $table) {
            $table->dropIndex('lands_qr_code_text_index');
        });
    }
};
