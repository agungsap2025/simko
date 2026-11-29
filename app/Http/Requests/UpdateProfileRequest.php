<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Modules\Core\PasswordPolicy;
class UpdateProfileRequest extends FormRequest {
 public function authorize():bool{return $this->user()!==null;}
 public function rules():array{return ['name'=>['required','string','max:255'],'email'=>['required','email','max:255',Rule::unique('users')->ignore($this->user()->id)],'current_password'=>['required','string','current_password'],'password'=>array_merge(['nullable','required_with:password_confirmation','confirmed','different:current_password'],PasswordPolicy::rules()),'password_confirmation'=>['nullable','required_with:password','string']];}
}
