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
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();

            // Customer Info
            $table->string('name');
            $table->string('email');
            $table->string('phone');

            // Ticket Info
            $table->integer('quantity')->default(1);
            $table->decimal('amount', 10, 2)->default(0);

            // Payment Info
            $table->string('mpesa_receipt')->nullable();
            $table->enum('payment_status', ['pending', 'paid', 'failed'])
                  ->default('pending');

            // Ticket Identification
            $table->string('ticket_code')->unique();
            $table->string('qr_code_path')->nullable();

            // Validation
            $table->boolean('is_used')->default(false);
            $table->timestamp('used_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};


