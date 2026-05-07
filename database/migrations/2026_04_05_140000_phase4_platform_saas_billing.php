<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saas_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_cents');
            $table->string('currency', 3)->default('MYR');
            $table->unsignedInteger('max_branches')->nullable();
            $table->unsignedInteger('max_active_children')->nullable();
            $table->unsignedInteger('max_staff_users')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->foreignId('saas_plan_id')->nullable()->after('billing_email')->constrained('saas_plans')->nullOnDelete();
            $table->string('saas_stripe_customer_id')->nullable()->after('saas_plan_id');
            $table->timestamp('saas_current_period_end')->nullable()->after('saas_stripe_customer_id');
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('saas_plan_id');
            $table->dropColumn(['saas_stripe_customer_id', 'saas_current_period_end']);
        });

        Schema::dropIfExists('saas_plans');
    }
};
