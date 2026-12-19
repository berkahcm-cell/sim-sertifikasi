<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('payment_number', 60)->nullable()->after('id');
            $table->foreignId('invoice_id')->nullable()->after('registration_id')->constrained('invoices')->nullOnDelete();
            $table->foreignId('applicant_id')->nullable()->after('invoice_id')->constrained('applicants')->nullOnDelete();
            $table->string('payment_method', 30)->nullable()->after('method');
            $table->string('payment_channel', 80)->nullable()->after('payment_method');
            $table->string('transaction_reference', 120)->nullable()->after('payment_channel');
            $table->date('payment_date')->nullable()->after('amount');
            $table->string('payment_status', 30)->default('pending')->after('status');
            $table->foreignId('verified_by')->nullable()->after('paid_at')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->text('rejection_reason')->nullable()->after('verified_at');
            $table->foreignId('created_by')->nullable()->after('notes')->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->jsonb('metadata')->nullable()->after('updated_by');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE payments DROP CONSTRAINT IF EXISTS payments_invoice_number_unique');
            DB::statement('ALTER TABLE payments ALTER COLUMN invoice_number DROP NOT NULL');
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("UPDATE payments SET payment_number = 'PAY-LEGACY-' || LPAD(id::text, 6, '0') WHERE payment_number IS NULL");
            DB::statement('UPDATE payments SET applicant_id = registrations.applicant_id FROM registrations WHERE registrations.id = payments.registration_id AND payments.applicant_id IS NULL');
            DB::statement("UPDATE payments SET payment_method = COALESCE(NULLIF(method, ''), 'bank_transfer') WHERE payment_method IS NULL");
            DB::statement("UPDATE payments SET payment_status = CASE status WHEN 'paid' THEN 'verified' WHEN 'cancelled' THEN 'cancelled' WHEN 'refunded' THEN 'refunded' WHEN 'failed' THEN 'rejected' ELSE 'pending' END WHERE payment_status IS NULL OR payment_status = 'pending'");
            DB::statement('ALTER TABLE payments ALTER COLUMN payment_number SET NOT NULL');
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->unique('payment_number');
            $table->index('invoice_id');
            $table->index('applicant_id');
            $table->index('payment_status');
            $table->index('payment_method');
            $table->index('payment_date');
            $table->index('transaction_reference');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['payment_number']);
            $table->dropIndex(['invoice_id']);
            $table->dropIndex(['applicant_id']);
            $table->dropIndex(['payment_status']);
            $table->dropIndex(['payment_method']);
            $table->dropIndex(['payment_date']);
            $table->dropIndex(['transaction_reference']);
            $table->dropConstrainedForeignId('invoice_id');
            $table->dropConstrainedForeignId('applicant_id');
            $table->dropConstrainedForeignId('verified_by');
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('updated_by');
            $table->dropColumn([
                'payment_number', 'payment_method', 'payment_channel', 'transaction_reference',
                'payment_date', 'payment_status', 'verified_at', 'rejection_reason', 'metadata',
            ]);
        });
    }
};
