<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_pages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('version_id');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('key');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_listed')->default(true);
            $table->timestamps();

            $table->unique(['version_id', 'key']);
            $table->index(['version_id', 'parent_id', 'sort_order']);
            $table->index(['version_id', 'is_listed']);
            $table->index('parent_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_pages');
    }
};
