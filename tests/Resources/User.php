<?php

namespace IvInteractive\Rotation\Tests\Resources;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use IvInteractive\Rotation\Tests\Database\Factories\UserFactory;

class User extends Model
{
    use HasFactory;

    protected $fillable = [
        'email',
        'password',
        'dob',
    ];

    protected static function newFactory()
    {
        return UserFactory::new();
    }

    // public function getDobAttribute($value)
    // {
    //     return decrypt($value);
    // }

    // public function setDobAttribute($value)
    // {
    //     $this->attributes['dob'] = encrypt($value);
    // }
}
