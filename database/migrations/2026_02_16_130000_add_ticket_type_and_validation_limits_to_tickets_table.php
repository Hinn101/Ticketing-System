<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->enum('ticket_type', ['single', 'corporate'])
                ->default('single')
                ->after('amount');
            $table->unsignedInteger('validation_count')
                ->default(0)
                ->after('is_used');
            $table->unsignedInteger('max_validations')
                ->default(1)
                ->after('validation_count');
        });

        DB::table('tickets')
            ->where('is_used', true)
            ->update([
                'validation_count' => 1,
                'max_validations' => 1,
                'ticket_type' => 'single',
            ]);
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn([
                'ticket_type',
                'validation_count',
                'max_validations',
            ]);
        });
    }
};
