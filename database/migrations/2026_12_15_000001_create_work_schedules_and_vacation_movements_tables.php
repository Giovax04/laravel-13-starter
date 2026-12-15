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
        Schema::create('work_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->string('code', 20);
            $table->string('name', 120);
            $table->json('rest_days');
            $table->string('entry_time', 5)->nullable();
            $table->string('exit_time', 5)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'code']);
        });

        Schema::table('employees', function (Blueprint $table): void {
            $table->foreignId('work_schedule_id')
                ->nullable()
                ->after('department_id')
                ->constrained('work_schedules')
                ->restrictOnDelete();
        });

        Schema::create('vacation_balance_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('vacation_balance_id')->constrained('vacation_balances')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('leave_request_id')->nullable()->constrained('leave_requests')->nullOnDelete();
            $table->string('movement_type', 40);
            $table->decimal('days_delta', 6, 2);
            $table->decimal('available_after', 6, 2);
            $table->string('description', 255);
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['vacation_balance_id', 'id']);
            $table->index(['employee_id', 'created_at']);
        });

        // Limpieza de permiso transitorio leaves.edit (reemplazado por leaves.manage_all y leaves.adjust_balance)
        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->where('name', 'leaves.edit')->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vacation_balance_movements');

        Schema::table('employees', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('work_schedule_id');
        });

        Schema::dropIfExists('work_schedules');
    }
};
