<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('partner_id')->unique()->index();
            $table->string('name');
            $table->string('contact_email')->index();
            $table->decimal('commission_rate', 5, 4)->default(0.2500); // 25% by default
            $table->unsignedInteger('total_redemptions')->default(0);
            $table->unsignedInteger('total_conversions')->default(0);
            $table->decimal('total_commission_earned_eur', 10, 2)->default(0.00);
            $table->decimal('pending_payout_eur', 10, 2)->default(0.00);
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partners');
    }
};
