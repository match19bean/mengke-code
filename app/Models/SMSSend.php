<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SMSSend extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'sms_send';
    protected $guarded = [];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($sms_send) {
            $sms_send->{$sms_send->getKeyName()} = (string) Str::uuid();
        });
    }

    public function getIncrementing()
    {
        return false;
    }

    public function getKeyType()
    {
        return 'string';
    }
}
