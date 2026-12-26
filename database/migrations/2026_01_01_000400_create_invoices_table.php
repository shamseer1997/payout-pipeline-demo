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
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedInteger('sales_count');
            $table->unsignedBigInteger('sales_total');
            $table->unsignedBigInteger('commission_total');
            $table->unsignedBigInteger('collections_total');
            // What the agent still owes after commission and collections.
            // Negative means the company owes the agent.
            $table->bigInteger('balance_due');
            $table->timestamp('generated_at');
            $table->timestamps();

            // One invoice per agent per week: re-runs update, never duplicate.
            $table->unique(['agent_id', 'period_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
