<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('area_product_id');
            $table->string('name');
            $table->string('slug');
            $table->boolean('is_current')->default(false);
            $table->boolean('is_public')->default(false);
            $table->timestamps();

            $table->unique(['area_product_id', 'slug']);
            $table->index(['area_product_id', 'is_current']);
            $table->index(['area_product_id', 'is_public']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_versions');
    }
};
