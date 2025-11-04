<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vote extends Model
{
   protected $fillable = ['news_id','user_id','valor'];

    protected $table = 'votes';

    public function news()
    {
        return $this->belongsTo(News::class, 'news_id');
    }
}
