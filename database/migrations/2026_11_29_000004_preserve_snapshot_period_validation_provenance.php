<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('snapshots',function(Blueprint $t){$t->foreignId('derived_from_id')->nullable()->constrained('snapshots')->restrictOnDelete();$t->text('validation_note')->nullable();});}
 public function down():void {Schema::table('snapshots',function(Blueprint $t){$t->dropForeign(['derived_from_id']);$t->dropColumn(['derived_from_id','validation_note']);});}
};
