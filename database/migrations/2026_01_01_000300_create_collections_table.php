<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete();
            // A payment reference can only be recorded once, even if the
            // device retries the request. The database enforces it.
            $table->string('reference')->unique();
            $table->unsignedBigInteger('amount');
            $table->dateTime('collected_at');
            $table->timestamps();

            $table->index(['agent_id', 'collected_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collections');
    }
};
