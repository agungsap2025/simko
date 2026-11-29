<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};
return new class extends Migration {
 public function up():void {
  Schema::table('unit_types',fn(Blueprint $t)=>$t->string('category')->default('other'));
  foreach(['Fakultas'=>'faculty','Departemen'=>'department','Program Studi'=>'program'] as $name=>$category)DB::table('unit_types')->where('name',$name)->update(['category'=>$category]);
  Schema::table('sync_runs',function(Blueprint $t){$t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();$t->json('unit_ids')->nullable();$t->json('unit_counts')->nullable();});
 }
 public function down():void {Schema::table('sync_runs',function(Blueprint $t){$t->dropForeign(['requested_by']);$t->dropColumn(['requested_by','unit_ids','unit_counts']);});Schema::table('unit_types',fn(Blueprint $t)=>$t->dropColumn('category'));}
};
