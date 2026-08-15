<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtpAttempt extends Model
{
    //
    protected $table = 'otp_attempts';

    protected $fillable = [
        'identifier',
    ];
}
