<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_settings', function (Blueprint $table) {
            $table->id();
            $table->string('trade_name', 150);
            $table->string('legal_name', 180)->nullable();
            $table->string('tax_id', 50)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->string('currency_code', 10)->default('COP');
            $table->string('currency_symbol', 10)->default('$');
            $table->string('tax_name', 50)->default('IVA');
            $table->decimal('tax_rate', 5, 2)->default(19.00);
            $table->boolean('tax_included')->default(false);
            $table->text('invoice_footer')->nullable();
            $table->boolean('electronic_invoicing_ready')->default(false);
            $table->string('electronic_invoicing_provider', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_settings');
    }
};