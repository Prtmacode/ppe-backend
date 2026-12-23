<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detection_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('detection_id')
                  ->constrained()
                  ->cascadeOnDelete();

            $table->string('class_name');
            $table->decimal('confidence', 5, 4);

            $table->decimal('x1', 10, 2)->nullable();
            $table->decimal('y1', 10, 2)->nullable();
            $table->decimal('x2', 10, 2)->nullable();
            $table->decimal('y2', 10, 2)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detection_details');
    }
};