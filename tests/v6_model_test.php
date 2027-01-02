<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require_once __DIR__.'/../engine/v6/model.php';

$base=sys_get_temp_dir().'/v6-'.bin2hex(random_bytes(8));
$root=$base.'/skat-ai';
$arena=$base.'/skat-bot-arena/.arena';
$source=$arena.'/v3.json';
$target=$root.'/data/v3.json';
mkdir($root.'/data',0700,true);
mkdir($arena,0700,true);
try {
    $m=['schema'=>1,'weights'=>range(1,9),'run'=>'test'];
    file_put_contents($source,json_encode($m));
    if (V6Model::load($root)!==null || file_exists($target)) throw new LogicException('Fehlender Schutz');
    file_put_contents($root.'/data/.htaccess',"Require all denied\n");
    file_put_contents($source,'{}');
    if (V6Model::load($root)!==null || file_exists($target)) throw new LogicException('Ungültiger Import');
    file_put_contents($source,json_encode($m));
    if (V6Model::load($root)!==$m || !is_file($target)) throw new LogicException('Import');
    file_put_contents($source,json_encode(['schema'=>1,'weights'=>range(2,10)]));
    if (V6Model::load($root)!==$m) throw new LogicException('Lokales Modell überschrieben');
    unlink($source);
    if (V6Model::load($root)!==$m) throw new LogicException('Abhängigkeit von der Arena');
    echo "OK: Import, Schutz und eigenständiger Betrieb.\n";
} finally {
    foreach ([$source,$target,$root.'/data/.htaccess',$root.'/data/v6-import.lock'] as $file) {
        if (is_file($file)) unlink($file);
    }
    foreach ([$arena,dirname($arena),$root.'/data',$root,$base] as $dir) rmdir($dir);
}
