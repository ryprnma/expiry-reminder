<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 20)->index();
            $table->string('hostname')->nullable();
            $table->unsignedInteger('port')->nullable();
            $table->string('vendor')->nullable();
            $table->dateTime('expires_at')->nullable()->index();
            $table->decimal('renewal_cost', 12, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->string('renewal_cycle', 20)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->dateTime('last_checked_at')->nullable();
            $table->string('last_check_error', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
