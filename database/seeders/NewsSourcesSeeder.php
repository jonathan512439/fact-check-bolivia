<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NewsSourcesSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['nombre'=>'Opinion','tipo'=>'rss','url'=>'https://www.opinion.com.bo/rss','allow_fetch'=>true,'crawl_delay'=>2],
            ['nombre'=>'La Razón','tipo'=>'rss','url'=>'https://www.larazon.bo/feed/','allow_fetch'=>true,'crawl_delay'=>2],
            ['nombre'=>'Red Uno','tipo'=>'rss','url'=>'https://www.reduno.com.bo/feed/','allow_fetch'=>true,'crawl_delay'=>2],
            ['nombre'=>'HoyBolivia','tipo'=>'rss','url'=>'https://hoybolivia.com/rss.xml','allow_fetch'=>true,'crawl_delay'=>2],
            ['nombre'=>'Jornada','tipo'=>'rss','url'=>'https://jornada.com.bo/feed/','allow_fetch'=>true,'crawl_delay'=>2],
            ['nombre'=>'Kawsachun Coca','tipo'=>'rss','url'=>'https://kawsachuncoca.com.bo/feed','allow_fetch'=>true,'crawl_delay'=>2],
        ];
        foreach ($rows as $r) {
            DB::table('news_sources')->updateOrInsert(
                ['url'=>$r['url']],
                $r + ['created_at'=>now(),'updated_at'=>now()]
            );
        }
    }
}

