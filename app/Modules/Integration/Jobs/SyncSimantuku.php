<?php
namespace App\Modules\Integration\Jobs;
use App\Modules\Integration\Connectors\SimantukuConnector;
use App\Modules\Core\Access;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
class SyncSimantuku implements ShouldQueue {
 use Queueable;
 public $tries=1;public $timeout=600;
 public function __construct(public ?array $allowedUnits=null,public ?int $actorId=null){}
 public function handle(SimantukuConnector $connector):void {
  $scope=$this->allowedUnits;
  if($this->actorId){$actor=User::find($this->actorId);$scope=$actor?array_values(array_intersect($scope??[],app(Access::class)->allowedUnits($actor,'integration.sync'))):[];if(!$scope)throw new \RuntimeException('Hak sinkronisasi pemohon sudah tidak berlaku.');}
  $connector->sync(allowedUnits:$scope,actorId:$this->actorId);
 }
}
