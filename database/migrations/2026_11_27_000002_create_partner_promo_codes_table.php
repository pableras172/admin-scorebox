<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->index();
            $table->string('partner_id')->index();
            $table->string('partner_name');
            $table->unsignedInteger('trial_days')->default(90);
            $table->unsignedInteger('max_uses')->default(500);
            $table->unsignedInteger('current_uses')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();

            $table->foreign('partner_id')->references('partner_id')->on('partners')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_promo_codes');
    }
};
