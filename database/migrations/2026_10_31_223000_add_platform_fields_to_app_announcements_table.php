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
        Schema::table('app_announcements', function (Blueprint $table) {
            $table->string('target_platform', 20)->default('all')->after('type');
            $table->string('action_type', 30)->default('unified')->after('action_url');
            $table->string('action_text_android', 100)->nullable()->after('action_type');
            $table->string('action_url_android', 500)->nullable()->after('action_text_android');
            $table->string('action_text_ios', 100)->nullable()->after('action_url_android');
            $table->string('action_url_ios', 500)->nullable()->after('action_text_ios');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('app_announcements', function (Blueprint $table) {
            $table->dropColumn([
                'target_platform',
                'action_type',
                'action_text_android',
                'action_url_android',
                'action_text_ios',
                'action_url_ios',
            ]);
        });
    }
};
