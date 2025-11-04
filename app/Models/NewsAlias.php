<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsAlias extends Model
{
     protected $fillable = ['canonical_id','alias_url'];

    public function canonical()
    {
        return $this->belongsTo(News::class, 'canonical_id');
    }
}
