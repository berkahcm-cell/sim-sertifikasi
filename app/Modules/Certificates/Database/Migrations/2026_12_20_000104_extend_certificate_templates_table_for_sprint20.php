<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificate_templates', function (Blueprint $table): void {
            $table->boolean('is_default')->default(false)->after('is_active');
            $table->string('paper_size', 20)->default('A4')->after('is_default');
            $table->string('orientation', 20)->default('portrait')->after('paper_size');
            $table->string('label', 100)->default('DRAFT TEMPLATE')->after('orientation');
            $table->foreignId('updated_by')->nullable()->after('label')
                ->constrained('users')->nullOnDelete();

            $table->index('is_default');
            $table->index('updated_by');
        });

        $config = config('sim_serti');
        $defaultLabel = (string) ($config['certificate_pdf_label'] ?? 'DRAFT TEMPLATE');
        $paperSize = (string) ($config['certificate_pdf_paper_size'] ?? 'A4');
        $orientation = (string) ($config['certificate_pdf_orientation'] ?? 'portrait');

        $existing = DB::table('certificate_templates')->where('code', 'DEFAULT')->first();

        if (! $existing) {
            DB::table('certificate_templates')->insert([
                'code' => 'DEFAULT',
                'name' => 'Template Sertifikat Default',
                'description' => 'Template internal default. Label DRAFT TEMPLATE dapat diubah setelah template resmi LSP tersedia.',
                'background_path' => null,
                'layout' => json_encode(['version' => '1.0', 'source' => 'sprint20-default']),
                'version' => '1.0',
                'is_active' => true,
                'is_default' => true,
                'paper_size' => $paperSize,
                'orientation' => $orientation,
                'label' => $defaultLabel,
                'updated_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            DB::table('certificate_templates')->where('id', $existing->id)->update([
                'is_default' => true,
                'paper_size' => $existing->paper_size ?? $paperSize,
                'orientation' => $existing->orientation ?? $orientation,
                'label' => $existing->label ?? $defaultLabel,
                'updated_at' => now(),
            ]);
        }

        DB::statement(
            'CREATE UNIQUE INDEX certificate_templates_default_unique '
            .'ON certificate_templates (is_default) WHERE is_default = true'
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS certificate_templates_default_unique');

        Schema::table('certificate_templates', function (Blueprint $table): void {
            $table->dropIndex(['is_default']);
            $table->dropIndex(['updated_by']);
            $table->dropConstrainedForeignId('updated_by');
            $table->dropColumn(['is_default', 'paper_size', 'orientation', 'label']);
        });
    }
};
