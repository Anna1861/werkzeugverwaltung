<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status')->default('angefragt')->index();
            $table->string('purpose')->nullable();
            $table->timestamp('requested_at');
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->text('return_notes')->nullable();
            $table->timestamps();
        });

        // Nur ein aktiver Loan pro Gerät (PostgreSQL + SQLite unterstützen partielle Indizes).
        DB::statement(
            "CREATE UNIQUE INDEX loans_device_active_unique ON loans (device_id) WHERE status IN ('angefragt', 'ausgegeben')"
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS loans_device_active_unique');
        Schema::dropIfExists('loans');
    }
};
