<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequestUser extends Model
{
    protected $fillable = [
        'request_id',
        'user_id',
        'role_in_request',
        'responded_at'
    ];

    public function request()
    {
        return $this->belongsTo(BloodRequest::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
