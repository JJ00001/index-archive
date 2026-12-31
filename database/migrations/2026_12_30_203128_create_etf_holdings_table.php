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
        Schema::create('etf_holdings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('equity_snapshot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('security_id')->index()->constrained();
            $table->rawColumn('reported_weight', 'decimal(15, 14) check (reported_weight between 0 and 1)');
            $table->unique(['equity_snapshot_id', 'security_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('etf_holdings');
    }
};
