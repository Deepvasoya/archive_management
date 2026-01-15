<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id('document_id');
            $table->foreignId('folder_id')
                ->constrained('folders','folder_id')
                ->cascadeOnDelete();
            $table->string('case_number')->unique();
            $table->string('box_number');
            $table->string('subject');
            $table->string('location');
            $table->text('description')->nullable();
            $table->json('keywords')->nullable();
            $table->boolean('active')->default(true);
            $table->boolean('lost')->default(false);
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('versions');
        Schema::dropIfExists('documents');
    }
};
