<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('domain')->nullable()->unique();
            $table->string('logo_path')->nullable();
            $table->enum('status', ['active', 'suspended'])->default('active');
            $table->string('timezone')->default('UTC');
            $table->json('settings')->nullable();
            // Backs an atomic per-organization ticket counter: allocated under a row lock on
            // this same organizations row (always present, unlike the tickets table which is
            // empty for a brand new org), so the very first ticket is just as race-free as the
            // thousandth.
            $table->unsignedInteger('next_ticket_number')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};
