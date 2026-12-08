<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('page_tours')) {
            Schema::create('page_tours', function (Blueprint $table) {
                $table->id();
                $table->string('tour_key', 120)->unique();
                $table->string('route_pattern', 255)->index();
                $table->string('title', 255);
                $table->json('steps');
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('page_tours');
    }
};
