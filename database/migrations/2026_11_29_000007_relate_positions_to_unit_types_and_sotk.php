<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('positions', function (Blueprint $t) {
            $t->foreignId('unit_type_id')->nullable()->constrained()->restrictOnDelete();
            $t->softDeletes();
            $t->dropUnique(['name']);
            $t->unique(['name', 'unit_type_id']);
        });
        Schema::create('position_sotk_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('position_id')->constrained()->restrictOnDelete();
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
        Schema::dropIfExists('position_sotk_documents');
        Schema::table('positions', function (Blueprint $t) {
            $t->dropUnique(['name', 'unit_type_id']);
            $t->dropForeign(['unit_type_id']);
            $t->dropColumn('unit_type_id');
            $t->dropSoftDeletes();
            $t->unique('name');
        });
    }
};
