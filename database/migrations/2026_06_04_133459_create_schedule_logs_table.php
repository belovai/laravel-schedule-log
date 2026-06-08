<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_logs', function (Blueprint $table) {
            $table->id();
            $table->string('mutex', 255)->index();
            $table->text('command');
            $table->string('expression', 255)->nullable();
            $table->string('status', 32);
            $table->unsignedSmallInteger('exit_code')->nullable();
            $table->text('output')->nullable();
            $table->timestamp('started_at');
            $table->unsignedBigInteger('started_at_ms');
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_logs');
    }
};
