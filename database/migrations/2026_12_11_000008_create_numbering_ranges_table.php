<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('numbering_ranges', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 30); // 'order' | 'invoice'
            $table->string('prefix', 20);
            $table->unsignedBigInteger('start_number')->default(1);
            $table->unsignedBigInteger('end_number');
            $table->unsignedBigInteger('current_number')->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['document_type', 'is_active'], 'numbering_doc_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('numbering_ranges');
    }
};