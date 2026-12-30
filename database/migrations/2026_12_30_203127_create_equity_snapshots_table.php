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
        Schema::create('equity_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('etf_id')->constrained();
            $table->date('report_date');
            $table->string('accession_number', 20)->unique();
            $table->unique(['etf_id', 'report_date']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equity_snapshots');
    }
};
