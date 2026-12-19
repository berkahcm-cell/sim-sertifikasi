<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->string('event_key', 150)->nullable()->after('type');
            $table->string('category', 60)->nullable()->after('event_key');
            $table->string('url', 500)->nullable()->after('message');
            $table->string('email_status', 30)->nullable()->after('channel');

            $table->index(['user_id', 'read_at'], 'notifications_user_read_idx');
            $table->index('event_key');
            $table->index('category');
        });

        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('email_enabled')->default(true);
            $table->boolean('database_enabled')->default(true);
            $table->boolean('payment_notifications')->default(true);
            $table->boolean('certificate_notifications')->default(true);
            $table->boolean('assessment_notifications')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_user_read_idx');
            $table->dropIndex(['event_key']);
            $table->dropIndex(['category']);
            $table->dropColumn(['event_key', 'category', 'url', 'email_status']);
        });
    }
};
