<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessors', function (Blueprint $table): void {
            if (! Schema::hasColumn('assessors', 'competency_field')) {
                $table->string('competency_field', 200)->nullable()->after('title');
            }
        });
    }

    public function down(): void
    {
        Schema::table('assessors', function (Blueprint $table): void {
            if (Schema::hasColumn('assessors', 'competency_field')) {
                $table->dropColumn('competency_field');
            }
        });
    }
};
