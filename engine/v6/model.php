<?php
// Web Skat AI 0.9.9.142 · 02.01.2027
declare(strict_types=1);

final class V6Model
{
    private static function read(string $path): ?array
    {
        $raw=@file_get_contents($path,false,null,0,65537);
        if ($raw===false || strlen($raw)>65536) return null;
        $m=json_decode($raw,true);
        $w=$m['weights']??null;
        if (($m['schema']??null)!==1 || !is_array($w) || !array_is_list($w) || count($w)!==9) return null;
        foreach ($w as $v) if ((!is_float($v) && !is_int($v)) || !is_finite($v)) return null;
        return $m;
    }

    // Nur ein fehlendes Modell importieren. Auch bei parallelen Aufrufen
    // niemals eine vorhandene oder manuell installierte Datei ersetzen.
    public static function load(string $root): ?array
    {
        $data=$root.'/data';
        $target=$data.'/v3.json';
        if (is_file($target)) return self::read($target);
        if (trim((string)@file_get_contents($data.'/.htaccess'))!=='Require all denied') return null;
        $model=self::read(dirname($root).'/skat-bot-arena/.arena/v3.json');
        if (!$model) return null;
        $raw=json_encode($model,JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION)."\n";
        $lock=@fopen($data.'/v6-import.lock','c');
        if (!$lock) return null;
        try {
            if (!flock($lock,LOCK_EX)) return null;
            clearstatcache(true,$target);
            if (is_file($target)) return self::read($target);
            $temp=$data.'/.v6-'.bin2hex(random_bytes(8)).'.tmp';
            try {
                if (@file_put_contents($temp,$raw)!==strlen($raw)) return null;
                if (!@rename($temp,$target)) return null;
            } finally {
                if (is_file($temp)) @unlink($temp);
            }
            return self::read($target);
        } finally {
            fclose($lock);
        }
    }
}
