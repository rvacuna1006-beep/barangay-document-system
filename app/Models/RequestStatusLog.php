<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequestStatusLog extends Model
{
    protected $fillable = ['document_request_id','user_id','from_status','to_status','note'];
}
