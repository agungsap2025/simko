<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Modules\Core\Models\{Role,Membership};
use App\Modules\Core\ResourceCatalog;
use App\Modules\Organization\Models\{Unit,UnitType};
use App\Modules\QualityDocument\Models\DocumentCategory;
class ModalFormsTest extends TestCase {
 use RefreshDatabase;
 protected function setUp():void{parent::setUp();$this->seed();$user=User::factory()->create(['active'=>true]);Membership::create(['user_id'=>$user->id,'role_id'=>Role::where('global_access',true)->firstOrFail()->id,'unit_id'=>Unit::where('code','FTUP')->firstOrFail()->id]);$this->actingAs($user);}
 public function test_all_masters_and_memberships_use_full_width_tables_with_modal_forms():void {
  foreach(array_keys(ResourceCatalog::all()) as $resource)$this->get('/master/'.$resource)->assertOk()->assertSee('<dialog id="create-'.$resource.'"',false)->assertDontSee('class="split"',false);
  $this->get('/penugasan')->assertOk()->assertSee('<dialog id="create-membership"',false)->assertDontSee('class="split"',false);
 }
 public function test_edit_form_and_create_form_do_not_share_values():void {
  $type=UnitType::where('category','faculty')->firstOrFail();
  $response=$this->get('/master/jenis-unit?edit='.$type->id)->assertOk()->assertSee('<dialog id="edit-jenis-unit-'.$type->id.'"',false);
  $html=$response->getContent();preg_match('~<dialog id="create-jenis-unit".*?</dialog>~s',$html,$create);preg_match('~<dialog id="edit-jenis-unit-'.$type->id.'".*?</dialog>~s',$html,$edit);
  $this->assertStringContainsString('name="name" type="text" value=""',$create[0]);$this->assertStringContainsString('value="'.$type->name.'"',$edit[0]);
 }
 public function test_failed_create_preserves_modal_context_and_input():void {
  $this->from('/master/jenis-unit')->post('/master/jenis-unit',['_modal'=>'create-jenis-unit','name'=>'Jenis Uji Modal','category'=>'invalid'])->assertSessionHasErrors('category')->assertSessionHasInput('_modal','create-jenis-unit')->assertSessionHasInput('name','Jenis Uji Modal');
  $this->assertDatabaseMissing('unit_types',['name'=>'Jenis Uji Modal']);
 }
 public function test_document_business_validation_keeps_upload_modal_open():void {
  $this->from('/dokumen')->post('/dokumen',['_modal'=>'create-document','unit_id'=>Unit::where('code','FTUP')->firstOrFail()->id,'document_category_id'=>DocumentCategory::firstOrFail()->id,'number'=>'MODAL-TEST','name'=>'Dokumen Uji Modal','version'=>'1.0','revision'=>0,'status'=>'draft'])->assertSessionHasErrors('file')->assertSessionHasInput('_modal','create-document')->assertSessionHasInput('number','MODAL-TEST');
 }
}
