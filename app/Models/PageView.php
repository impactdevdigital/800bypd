<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['visitor_hash', 'session_hash', 'path', 'route_name', 'product_id', 'source', 'device'];
}
