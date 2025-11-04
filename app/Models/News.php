<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class News extends Model
{
    protected $table = 'news';
    protected $fillable = [
        'source_id','user_id','titulo','texto','enlace','content_sha256',
        'status','total_votes','effective_score','etiqueta_ml','confianza_ml','model_version',
        'fecha_subida','published_at','first_seen_at'
    ];

    public function source()
    {
        return $this->belongsTo(NewsSource::class, 'source_id');
    }

    public function votes()
    {
        return $this->hasMany(Vote::class, 'news_id');
    }

    public function aliases()
    {
        return $this->hasMany(NewsAlias::class, 'canonical_id');
    }
}
