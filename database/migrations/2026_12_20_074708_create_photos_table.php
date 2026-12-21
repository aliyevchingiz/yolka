<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photos', function (Blueprint $table): void {
            $table->id();
            $table->string('path');
            $table->string('status')->default('pending')->index();
            $table->unsignedSmallInteger('size')->default(100);
            $table->unsignedSmallInteger('slot')->nullable()->index();
            $table->timestamp('consented_at');
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photos');
    }
};
