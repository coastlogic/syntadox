<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_page_translations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('page_id');
            $table->string('locale', 10);
            $table->string('title');
            $table->string('draft_title')->nullable();
            $table->longText('content')->nullable();
            $table->longText('draft_content')->nullable();
            $table->string('status')->default('published');
            $table->timestamps();

            $table->unique(['page_id', 'locale']);
            $table->index(['locale', 'title']);
            $table->index(['page_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_page_translations');
    }
};
