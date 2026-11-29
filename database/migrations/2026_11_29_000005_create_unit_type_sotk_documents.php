<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_type_sotk_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('unit_type_id')->constrained()->restrictOnDelete();
            $t->string('path');
            $t->string('original_name');
            $t->unsignedBigInteger('size_bytes');
            $t->char('sha256', 64);
            $t->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_type_sotk_documents');
    }
};
