
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('person_results', function (Blueprint $table) {
            $table->id();

            $table->foreignId('detection_id')
                ->constrained('detections')
                ->cascadeOnDelete();

            $table->unsignedSmallInteger('person_number');

            $table->string('status', 20);

            $table->json('detected_ppe')->nullable();
            $table->json('missing_ppe')->nullable();

            $table->decimal('x1', 10, 2)->nullable();
            $table->decimal('y1', 10, 2)->nullable();
            $table->decimal('x2', 10, 2)->nullable();
            $table->decimal('y2', 10, 2)->nullable();

            $table->unique(['detection_id', 'person_number']);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('person_results');
    }
};
