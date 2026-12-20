<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function getConnection(): ?string
    {
        return config('ai-plus.usage.connection');
    }

    public function up(): void
    {
        Schema::create(config('ai-plus.usage.table', 'ai_usage'), function (Blueprint $table) {
            $table->id();
            $table->string('invocation_id')->nullable()->index();
            $table->string('kind', 32);
            $table->string('status', 16)->default('settled');
            $table->string('provider');
            $table->string('model');
            $table->nullableMorphs('billable');
            $table->unsignedBigInteger('input_tokens')->default(0);
            $table->unsignedBigInteger('output_tokens')->default(0);
            $table->unsignedBigInteger('cache_read_tokens')->default(0);
            $table->unsignedBigInteger('cache_write_tokens')->default(0);
            $table->decimal('quantity', 14, 3)->nullable();
            $table->string('unit', 16)->nullable();
            $table->bigInteger('cost_micros')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['billable_type', 'billable_id', 'created_at']);
            $table->index(['provider', 'model', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('ai-plus.usage.table', 'ai_usage'));
    }
};
