<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('numbering_range_id')
                ->nullable()
                ->constrained('numbering_ranges')
                ->nullOnDelete();
            $table->foreignId('order_id')
                ->nullable()
                ->unique()
                ->constrained('orders')
                ->restrictOnDelete();
            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('source_type', 20); // 'order' | 'direct'
            $table->string('status', 20)->default('issued'); // 'issued' | 'annulled'
            $table->dateTime('annulled_at')->nullable();
            $table->string('annulled_reason', 255)->nullable();
            $table->string('customer_name', 150);
            $table->string('customer_document', 50);
            $table->string('customer_address', 255)->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->string('customer_email', 150)->nullable();
            $table->decimal('subtotal', 12, 2)->default(0.00);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->decimal('tax_rate', 5, 2)->default(0.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('total', 12, 2)->default(0.00);
            $table->dateTime('issued_at');
            $table->timestamps();

            $table->index(['customer_id', 'issued_at'], 'invoices_customer_date_idx');
            $table->index(['status', 'issued_at'], 'invoices_status_date_idx');
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')
                ->constrained('invoices')
                ->cascadeOnDelete();
            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();
            $table->string('product_code', 60);
            $table->string('product_name', 180);
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->decimal('line_subtotal', 12, 2);
            $table->timestamps();

            $table->index('invoice_id');
            $table->index('product_id');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')
                ->constrained('invoices')
                ->cascadeOnDelete();
            $table->string('payment_method', 30); // 'cash' | 'transfer' | 'card' | 'other'
            $table->decimal('amount', 12, 2);
            $table->string('reference', 100)->nullable();
            $table->dateTime('paid_at');
            $table->timestamps();

            $table->index('invoice_id');
            $table->index('payment_method');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};