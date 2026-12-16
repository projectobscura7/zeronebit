<?php

namespace App\Services\Pages;

class ComparisonEngine
{
    public static function profileWeights(string $profile): array
    {
        return match($profile){
            'value' => ['price'=>0.45,'image'=>0.15,'portability'=>0.2,'video'=>0.1,'stabilization'=>0.1],
            'video' => ['price'=>0.1,'image'=>0.15,'portability'=>0.05,'video'=>0.55,'stabilization'=>0.15],
            'travel' => ['price'=>0.2,'image'=>0.1,'portability'=>0.45,'video'=>0.1,'stabilization'=>0.15],
            'image' => ['price'=>0.15,'image'=>0.5,'portability'=>0.1,'video'=>0.15,'stabilization'=>0.1],
            default => ['price'=>0.25,'image'=>0.2,'portability'=>0.2,'video'=>0.25,'stabilization'=>0.1],
        };
    }

    public static function parseNumber(mixed $raw, string $key=''): ?float
    {
        if ($raw===null) return null;
        $str = is_array($raw)?implode(' ',$raw):(string)$raw;
        $str = str_replace([',','$','€','£','¥'],'',$str);
        if (preg_match('/([0-9]+(?:\.[0-9]+)?)/',$str,$m)) return (float)$m[1];
        return null;
    }

    public static function normalizeScore(float $value, array $allValues, string $direction='more'): float
    {
        $min = min($allValues); $max = max($allValues);
        if ($max===$min) return 0.5;
        $score = ($value-$min)/($max-$min);
        return $direction==='less'?1-$score:$score;
    }

    public static function videoScore(mixed $raw): float
    {
        $str = is_array($raw)?implode(' ',$raw):(string)$raw;
        $str = strtolower($str);
        if (str_contains($str,'8k')) return 1.0;
        if (str_contains($str,'6k')) return 0.9;
        if (str_contains($str,'5.7k')||str_contains($str,'5k')) return 0.84;
        if (str_contains($str,'4k')) return 0.75 + (str_contains($str,'120')?0.15:(str_contains($str,'60')?0.1:0));
        if (str_contains($str,'2.7k')) return 0.62;
        if (str_contains($str,'1080')) return 0.5;
        return 0.4;
    }

    public static function stabilizationScore(mixed $raw): float
    {
        $str = is_array($raw)?implode(' ',$raw):(string)$raw;
        $str = strtolower($str);
        if (preg_match('/5.?axis|ibis|yes|stabilized|in.body/i',$str)) return 0.95;
        if (preg_match('/no|none/i',$str)) return 0.2;
        return 0.55;
    }

    public static function scoreItem($product, array $allProducts, array $weights): float
    {
        $specs = $product->specs??[];
        $price = self::parseNumber($specs['price']??null);
        $weight = self::parseNumber($specs['weight']??null);
        $video = self::videoScore($specs['video']??'');
        $stab = self::stabilizationScore($specs['stabilization']??'');
        $rating = (float)($product->rating??0)/5;

        $allPrices = array_filter(array_map(fn($p)=>self::parseNumber($p->specs['price']??null),$allProducts));
        $allWeights = array_filter(array_map(fn($p)=>self::parseNumber($p->specs['weight']??null),$allProducts));
        $allVideos = array_map(fn($p)=>self::videoScore($p->specs['video']??''),$allProducts);
        $allStabs = array_map(fn($p)=>self::stabilizationScore($p->specs['stabilization']??''),$allProducts);

        $priceScore = $price!==null&&count($allPrices)>1?self::normalizeScore($price,$allPrices,'less'):0.5;
        $weightScore = $weight!==null&&count($allWeights)>1?self::normalizeScore($weight,$allWeights,'less'):0.5;
        $videoScore = count($allVideos)>1?self::normalizeScore($video,$allVideos):0.5;
        $stabScore = count($allStabs)>1?self::normalizeScore($stab,$allStabs):0.5;

        $score = 0;
        foreach($weights as $k=>$w){
            $score += $w*match($k){'price'=>$priceScore,'portability'=>$weightScore,'video'=>$videoScore,'stabilization'=>$stabScore,'image'=>$rating,default=>0};
        }
        return round($score*100,1);
    }

    public static function getBest(array $products, array $allProducts, string $profile='balanced'): ?object
    {
        if (empty($products)) return null;
        $weights = self::profileWeights($profile);
        $scored = array_map(function($p)use($allProducts,$weights){
            return ['product'=>$p,'score'=>self::scoreItem($p,$allProducts,$weights)];
        },$products);
        usort($scored,fn($a,$b)=>$b['score']<=>$a['score']);
        $best = $scored[0]['product'];
        $best->cmp_score = $scored[0]['score'];
        return $best;
    }
}
