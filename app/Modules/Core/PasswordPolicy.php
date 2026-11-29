<?php
namespace App\Modules\Core;
class PasswordPolicy {
 public static function rules(): array {return ['string','min:14','max:72',function(string $attribute,mixed $value,\Closure $fail){if(is_string($value)&&strlen($value)>72)$fail('Password maksimal 72 byte. Karakter Unicode dapat memakai lebih dari satu byte.');}];}
}
