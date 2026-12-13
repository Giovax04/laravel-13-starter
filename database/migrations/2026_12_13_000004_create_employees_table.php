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
        Schema::create('employees', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('employees')->restrictOnDelete();

            $table->string('code', 20);
            $table->string('type', 20)->default('empleado');
            $table->string('status', 20)->default('activo');

            $table->string('first_name', 100);
            $table->string('paternal_surname', 100);
            $table->string('maternal_surname', 100)->nullable();

            $table->string('rfc', 13)->nullable();
            $table->string('curp', 18)->nullable();
            $table->string('nss', 11)->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('marital_status', 30)->nullable();
            $table->date('birth_date')->nullable();

            $table->string('email', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('position', 120)->nullable();

            $table->string('contract_type', 50)->nullable();
            $table->string('workday_type', 30)->nullable();
            $table->string('period_type', 30)->nullable();
            $table->date('hire_date')->nullable();
            $table->date('seniority_date')->nullable();
            $table->date('termination_date')->nullable();

            $table->decimal('daily_salary', 12, 2)->nullable();
            $table->decimal('sdi', 12, 4)->nullable();

            $table->string('payment_method', 50)->nullable();
            $table->string('bank_name', 80)->nullable();
            $table->string('bank_account', 30)->nullable();
            $table->string('treasury_account_code', 20)->nullable();

            $table->text('notes')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'code']);
            $table->unique(['company_id', 'rfc']);
            $table->unique(['company_id', 'curp']);
        });

        Schema::create('employee_beneficiaries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->string('name', 100);
            $table->string('relationship', 30);
            $table->date('birth_date')->nullable();
            $table->decimal('percentage', 5, 2);
            $table->timestamps();

            $table->unique(['employee_id', 'sequence']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_beneficiaries');
        Schema::dropIfExists('employees');
    }
};
