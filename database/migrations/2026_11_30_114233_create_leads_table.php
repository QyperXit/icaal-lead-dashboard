<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('installer_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('product');
            $table->text('notes')->nullable();
            $table->string('source');
            $table->timestamp('received_at');
            $table->string('status')->index();
            $table->timestamps();

            $table->index(['installer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
