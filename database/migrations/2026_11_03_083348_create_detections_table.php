<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detections', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                  ->constrained()
                  ->cascadeOnDelete();

            $table->foreignId('camera_id')
                  ->constrained()
                  ->cascadeOnDelete();

            $table->timestamp('timestamp');

            $table->unsignedInteger('person_count')->default(0);
            $table->unsignedInteger('helmet_count')->default(0);
            $table->unsignedInteger('vest_count')->default(0);
            $table->unsignedInteger('glove_count')->default(0);
            $table->unsignedInteger('eyeglasses_count')->default(0);

            $table->string('status', 20);
            $table->string('image_path')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detections');
    }
};