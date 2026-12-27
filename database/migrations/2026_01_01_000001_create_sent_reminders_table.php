<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sent_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            // Days before expiry: 30, 7, 1, or 0 for "already expired".
            $table->unsignedSmallInteger('threshold');
            // Kept as plain Y-m-d text so it compares exactly in SQLite.
            $table->string('expiry_date', 10);
            $table->dateTime('sent_at');

            $table->unique(['asset_id', 'threshold', 'expiry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sent_reminders');
    }
};
