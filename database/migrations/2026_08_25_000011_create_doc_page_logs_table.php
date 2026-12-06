<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_page_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('page_id');
            $table->unsignedBigInteger('translation_id')->nullable();
            $table->string('locale', 10)->nullable();
            $table->string('action', 40);
            $table->string('user_type')->nullable();
            $table->string('user_id')->nullable();
            $table->string('user_name')->nullable();
            $table->json('meta')->nullable();
            $table->longText('title_snapshot')->nullable();
            $table->longText('content_snapshot')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['page_id', 'created_at']);
            $table->index(['translation_id', 'created_at']);
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_page_logs');
    }
};
