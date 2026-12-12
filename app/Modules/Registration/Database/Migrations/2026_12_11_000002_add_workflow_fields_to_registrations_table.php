<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('registration_number', 50)->nullable()->change();
            $table->foreignId('scheme_version_id')
                ->nullable()
                ->after('scheme_id')
                ->constrained('scheme_versions')
                ->nullOnDelete();
            $table->string('source', 30)->default('self')->after('status');
            $table->foreignId('created_by')->nullable()->after('source')->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->text('revision_notes')->nullable()->after('rejection_reason');
            $table->timestamp('withdrawn_at')->nullable()->after('verified_by');
            $table->text('withdrawal_reason')->nullable()->after('withdrawn_at');

            $table->index('scheme_version_id');
            $table->index('source');
            $table->index('created_by');
            $table->index('updated_by');
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropForeign(['scheme_version_id']);
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropIndex(['scheme_version_id']);
            $table->dropIndex(['source']);
            $table->dropIndex(['created_by']);
            $table->dropIndex(['updated_by']);
            $table->dropColumn([
                'scheme_version_id',
                'source',
                'created_by',
                'updated_by',
                'revision_notes',
                'withdrawn_at',
                'withdrawal_reason',
            ]);
        });
    }
};
