<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->restrictOnDelete();
            $table->foreignId('inspected_by')->constrained('users')->restrictOnDelete();
            $table->date('inspected_at');
            $table->string('result');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['device_id', 'inspected_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspections');
    }
};
