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
        Schema::table('enterprise_payroll_policies', function (Blueprint $table) {
            $table->string('payslip_signatory_name', 120)->nullable()->after('future_salary_credit_end_day');
            $table->string('payslip_signatory_designation', 120)->nullable()->after('payslip_signatory_name');
            $table->string('payslip_signature_path', 255)->nullable()->after('payslip_signatory_designation');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('enterprise_payroll_policies', function (Blueprint $table) {
            $table->dropColumn([
                'payslip_signatory_name',
                'payslip_signatory_designation',
                'payslip_signature_path',
            ]);
        });
    }
};
