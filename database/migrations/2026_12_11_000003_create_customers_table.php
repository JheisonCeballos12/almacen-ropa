<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 150);
            $table->string('document_type', 20);
            $table->string('document_number', 30);
            $table->string('username', 60)->nullable()->unique();
            $table->string('email', 150)->unique();
            $table->string('password');
            $table->string('phone', 30);
            $table->string('address', 255);
            $table->string('city', 100);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->unique(['document_type', 'document_number'], 'customers_document_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};