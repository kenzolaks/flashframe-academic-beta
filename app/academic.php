<?php
declare(strict_types=1);
ini_set('display_errors','0');
const ROOT=__DIR__.'/..';
const DATA='/tmp/flashframe-academic';
const MEDIA=['double-strip'=>['image/png','png'],'strip-1'=>['image/png','png'],'strip-2'=>['image/png','png'],'motion'=>['image/gif','gif'],'animated'=>['image/gif','gif'],'video'=>['video/mp4','mp4']];
header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; media-src 'self' blob:; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
function out(int $s,array $v): never {http_response_code($s);header('Content-Type: application/json');echo json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);exit;}
function fail(int $s,string $v): never {out($s,['error'=>$v]);}
function body(int $limit=22000000): array {if((int)($_SERVER['CONTENT_LENGTH']??0)>$limit)fail(413,'Berkas terlalu besar. PNG lokal tetap dapat diunduh.');$raw=file_get_contents('php://input',false,null,0,$limit+1);if(strlen($raw)>$limit)fail(413,'Berkas terlalu besar.');$p=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_array($p))fail(400,'Permintaan tidak valid.');return $p;}
function db(): PDO {static $d;if($d)return $d;if(!is_dir(DATA))mkdir(DATA,0700,true);$d=new PDO('sqlite:'.DATA.'/academic.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);$d->exec('PRAGMA busy_timeout=3000; PRAGMA journal_mode=WAL; CREATE TABLE IF NOT EXISTS sessions(ref TEXT PRIMARY KEY,token_hash TEXT UNIQUE NOT NULL,gallery_hash TEXT UNIQUE NOT NULL,record TEXT NOT NULL,created INTEGER NOT NULL,expiry INTEGER NOT NULL); CREATE TABLE IF NOT EXISTS limits(key TEXT PRIMARY KEY,n INTEGER NOT NULL,expiry INTEGER NOT NULL)');return $d;}
function sql(string $s,array $p=[]): PDOStatement {$q=db()->prepare($s);$q->execute($p);return $q;}
function limit(string $scope,int $max): void {$ip=$_SERVER['REMOTE_ADDR']??'local';$k=hash('sha256',$scope.$ip.gmdate('YmdH'));sql('INSERT INTO limits VALUES(?,1,?) ON CONFLICT(key) DO UPDATE SET n=n+1',[$k,time()+3600]);if((int)sql('SELECT n FROM limits WHERE key=?',[$k])->fetchColumn()>$max)fail(429,'Batas penggunaan demo tercapai. Coba lagi nanti.');}
function cleanup(): void {foreach(sql('SELECT ref FROM sessions WHERE expiry<?',[time()])->fetchAll()as $r){$dir=DATA.'/'.$r['ref'];foreach(glob($dir.'/*')?:[]as $f)if(is_file($f))@unlink($f);@rmdir($dir);sql('DELETE FROM sessions WHERE ref=?',[$r['ref']]);}sql('DELETE FROM limits WHERE expiry<?',[time()]);}
function ttl(): int {return max(300,min(1800,(int)(getenv('ACADEMIC_TTL_SECONDS')?:1800)));}
function origin(): string {$url=getenv('RENDER_EXTERNAL_URL')?:getenv('ACADEMIC_EXTERNAL_URL');if($url){$parts=parse_url($url);if(($parts['scheme']??'')!=='https'||!preg_match('/^[a-z0-9.-]+$/iD',$parts['host']??''))throw new RuntimeException('Invalid external URL');return 'https://'.$parts['host'];}return 'http://localhost:8100';}
function catalog(): array {return json_decode(file_get_contents(ROOT.'/public/commercial/assets/frame-templates-v2.json'),true,64,JSON_THROW_ON_ERROR);}
function packages(): array {$a=[];foreach(['basic'=>[0,false,false,false],'motion'=>[0,true,true,false],'premium'=>[0,true,true,true]]as $id=>$v)$a[]=['id'=>$id,'name'=>ucfirst($id),'price'=>$v[0],'poses'=>3,'min_poses'=>2,'max_poses'=>6,'active'=>true,'strips'=>2,'countdown'=>3,'retakes'=>2,'themes'=>[],'motion'=>$v[1],'animated'=>$v[2],'video'=>$v[3],'promotion'=>'DEMO GRATIS · tanpa pembayaran'];return $a;}
function save(array $o): void {sql('UPDATE sessions SET record=?,expiry=? WHERE ref=?',[json_encode($o,JSON_THROW_ON_ERROR),strtotime($o['expires_at']),$o['ref']]);}
function order(): array {$token=$_SERVER['HTTP_X_ORDER_TOKEN']??'';if(!preg_match('/^[a-f0-9]{64}$/D',$token))fail(403,'Token sesi diperlukan.');$r=sql('SELECT * FROM sessions WHERE token_hash=?',[hash('sha256',$token)])->fetch();if(!$r)fail(410,'Sesi telah berakhir atau server dimulai ulang. Unduhan lokal tetap tersedia.');if($r['expiry']<=time())fail(410,'Masa akses sesi berakhir.');return json_decode($r['record'],true,64,JSON_THROW_ON_ERROR);}
function public_order(array $o): array {unset($o['gallery_token'],$o['cp']);return $o;}
function dir_for(array $o): string {if(!preg_match('/^FFK-[A-F0-9]{24}$/D',$o['ref']))throw new RuntimeException('Invalid ref');$dir=DATA.'/'.$o['ref'];if(!is_dir($dir))mkdir($dir,0700);return $dir;}
function image_bytes(string $url,string $type,int $max,int $maxw,int $maxh,?int $w=null,?int $h=null): string {if(!preg_match('~^data:image/'.($type==='png'?'png':'jpeg').';base64,([A-Za-z0-9+/=]+)$~D',$url,$m))fail(422,'Format gambar tidak valid.');$b=base64_decode($m[1],true);$i=$b===false?false:@getimagesizefromstring($b);if(!$i||$i['mime']!=='image/'.$type||strlen($b)>$max||$i[0]>$maxw||$i[1]>$maxh||($w!==null&&$i[0]!==$w)||($h!==null&&$i[1]!==$h))fail(422,'Ukuran gambar melewati batas demo.');return $b;}
function assets(array $o): array {$a=[];foreach(MEDIA as $kind=>[$mime,$ext]){$f=dir_for($o).'/'.$kind.'.'.$ext;if(is_file($f))$a[]=['kind'=>$kind,'mime'=>$mime,'size'=>filesize($f)];}return $a;}
function gallery_record(array $o): array {return ['ref'=>$o['ref'],'mode'=>'demo','package'=>$o['snapshot']['package']['name'],'expires_at'=>$o['expires_at'],'assets'=>assets($o),'motion_state'=>$o['motion_state'],'brand'=>ac_config()['brand'],'language'=>'id','contact'=>'Academic Demo · Gallery maksimal 30 menit dan dapat hilang lebih awal saat server tidur/restart. Unduh sekarang.'];}
function gallery(): array {$t=$_COOKIE['ff_academic_gallery']??'';if(!preg_match('/^[a-f0-9]{64}$/D',$t))fail(403,'Tautan rahasia Gallery diperlukan.');$r=sql('SELECT * FROM sessions WHERE gallery_hash=?',[hash('sha256',$t)])->fetch();if(!$r||$r['expiry']<=time())fail(410,'Gallery telah berakhir atau server dimulai ulang. Gunakan file yang telah diunduh.');return json_decode($r['record'],true,64,JSON_THROW_ON_ERROR);}
function stream_file(array $o,string $kind): never {if(!isset(MEDIA[$kind]))fail(404,'File tidak tersedia.');[$mime,$ext]=MEDIA[$kind];$f=dir_for($o).'/'.$kind.'.'.$ext;if(!is_file($f))fail(404,'File belum tersedia. PNG tetap dapat diunduh.');header('Content-Type: '.$mime);header('Content-Length: '.filesize($f));header('Content-Disposition: '.(isset($_GET['download'])?'attachment':'inline').'; filename="flashframe-'.$kind.'.'.$ext.'"');readfile($f);exit;}
function page(string $p): never {header('Content-Type: text/html; charset=utf-8');readfile(ROOT.'/public/commercial/'.$p);exit;}
function process_media(array $o): array {
 $lock=fopen(DATA.'/encode.lock','c');if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);return ['state'=>'busy'];}
 try {$o=order();if($o['motion_state']!=='queued')return ['state'=>$o['motion_state']];$dir=dir_for($o);$pkg=$o['snapshot']['package'];
  foreach(['motion','animated','video']as $kind){if(!$pkg[$kind])continue;$gif=$kind!=='video';$ext=$gif?'gif':'mp4';$target=$dir.'/'.$kind.'.'.$ext;if(is_file($target))continue;$temp=$target.'.tmp.'.$ext;
   $args=['/usr/bin/ffmpeg','-hide_banner','-loglevel','error','-y','-threads','1','-filter_threads','1','-filter_complex_threads','1','-framerate','2','-i',$dir.'/'.($kind==='animated'?'framed':'motion').'-%04d.jpg'];
   if($gif)array_push($args,'-vf','scale=360:-2:flags=bilinear','-loop','0',$temp);else array_push($args,'-vf','scale=360:-2:flags=bilinear,format=yuv420p','-c:v','libx264','-preset','ultrafast','-crf','27','-threads','1','-movflags','+faststart','-an',$temp);
   $pipes=[];$proc=proc_open($args,[0=>['pipe','r'],1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes);if(!is_resource($proc))throw new RuntimeException('Encoder unavailable');fclose($pipes[0]);$started=microtime(true);$exit=-1;do{$state=proc_get_status($proc);if(!$state['running']){$exit=$state['exitcode'];break;}if(microtime(true)-$started>9){proc_terminate($proc,9);break;}usleep(50000);}while(true);proc_close($proc);if($exit!==0||!is_file($temp)||filesize($temp)>12000000){@unlink($temp);throw new RuntimeException('Encoder limit');}rename($temp,$target);
  }
  $o['motion_state']='ready';save($o);return ['state'=>'ready'];
 }catch(Throwable){$o['motion_state']='retry_needed';save($o);return ['state'=>'retry_needed','message'=>'Resource animasi terbatas. PNG tetap tersedia.'];}
 finally{flock($lock,LOCK_UN);fclose($lock);}
}
require __DIR__.'/color.php';
try {
 $path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);$method=$_SERVER['REQUEST_METHOD']??'GET';
 if($path==='/healthz'&&$method==='GET')out(200,['status'=>'ok','edition'=>'academic-beta']);
 if($path==='/'||$path==='/kiosk'){if($method!=='GET')fail(405,'Metode tidak tersedia.');page('kiosk.html');}
 if($path==='/gallery'&&$method==='GET')page('gallery.html');
 // Explicit allowlist. Business/admin/internal endpoints have no handlers or credentials.
 if(!str_starts_with($path,'/api/kiosk/')&&!str_starts_with($path,'/api/gallery/'))fail(404,'Tidak ditemukan.');
 if($method==='POST'){$site=$_SERVER['HTTP_SEC_FETCH_SITE']??'';if($site==='cross-site')fail(403,'Permintaan lintas situs ditolak.');$requestOrigin=$_SERVER['HTTP_ORIGIN']??'';if($requestOrigin!==''&&parse_url($requestOrigin,PHP_URL_HOST)!==explode(':',$_SERVER['HTTP_HOST']??'')[0])fail(403,'Origin tidak cocok.');}
 cleanup();limit('requests',1600);academic_color_route($path,$method);
 if($path==='/api/kiosk/config'&&$method==='GET')out(200,['mode'=>'demo','academic'=>true,'booth_id'=>'academic','location_id'=>'online','settings'=>['volume'=>0.35,'idle_seconds'=>300,'result_seconds'=>300,'camera_provider'=>'browser','camera_mirror'=>true,'motion_fps'=>2,'motion_max_frames'=>18,'idle_promotions'=>['Tiga pose. Dua strip. Satu cerita.','Academic Beta · demo gratis di perangkatmu.']],'packages'=>packages(),'themes'=>catalog(),'public_gallery'=>true]);
 if($path==='/api/kiosk/status'&&$method==='GET')out(200,['blocked'=>false,'health'=>['maintenance'=>false,'storage'=>'ready','camera'=>'ready']]);
 if($path==='/api/kiosk/heartbeat'&&$method==='POST')out(200,['ok'=>true]);
 if($path==='/api/kiosk/help'&&$method==='POST')out(200,['ticket_ref'=>'ACADEMIC','message'=>'Izinkan kamera, gunakan browser terbaru, lalu unduh hasil langsung. Gallery hanya sementara.']);
 if($path==='/api/kiosk/orders'&&$method==='POST') {
  limit('sessions',25);if((int)sql('SELECT COUNT(*) FROM sessions')->fetchColumn()>=40)fail(503,'Demo sedang penuh. Coba kembali beberapa menit lagi.');$p=body(8000);$name=trim((string)($p['name']??''));if(strlen($name)<2||strlen($name)>100||($p['consent']??false)!==true)fail(422,'Isi nama dan persetujuan pemrosesan sementara.');$pkg=null;foreach(packages()as $x)if($x['id']===($p['package_id']??''))$pkg=$x;if(!$pkg)fail(422,'Paket tidak tersedia.');if(!empty($p['voucher']))fail(422,'Voucher bisnis tidak tersedia pada demo gratis.');
  $token=bin2hex(random_bytes(32));$g=bin2hex(random_bytes(32));$ref='FFK-'.strtoupper(bin2hex(random_bytes(12)));$expires=gmdate('c',time()+ttl());
  $o=['ref'=>$ref,'name'=>$name,'email'=>null,'email_confirmed'=>false,'mode'=>'demo','state'=>'paid','paid'=>true,'payment_status'=>'demo','snapshot'=>['package'=>$pkg,'list_price'=>$pkg['price'],'discount'=>$pkg['price'],'total'=>0,'charged_total'=>0,'mode'=>'demo'],'retakes_used'=>0,'retake_nonce'=>bin2hex(random_bytes(12)),'checkout'=>null,'motion_state'=>'not_included','public_ready'=>false,'expires_at'=>$expires,'gallery_token'=>$g,'gallery_url'=>origin().'/gallery#t='.$g];sql('INSERT INTO sessions VALUES(?,?,?,?,?,?)',[$ref,hash('sha256',$token),hash('sha256',$g),json_encode($o),time(),time()+ttl()]);out(201,['token'=>$token,'order'=>public_order($o)]);
 }
 if(str_starts_with($path,'/api/kiosk/order')) {
  $o=order();
  if($path==='/api/kiosk/order'&&$method==='GET'){$r=public_order($o);$r['assets']=assets($o);out(200,$r);}
  if($path==='/api/kiosk/order/source'&&$method==='POST'){/* Full-resolution originals stay in browser; no unnecessary upload/storage. */out(200,['ok'=>true]);}
  if($path==='/api/kiosk/order/retake'&&$method==='POST'){if($o['public_ready']||$o['retakes_used']>=2)fail(409,'Retake tidak tersedia.');$o['retakes_used']++;$o['retake_nonce']=bin2hex(random_bytes(12));save($o);out(200,public_order($o));}
  if($path==='/api/kiosk/order/hold'&&$method==='POST')out(200,['ok'=>true]);
  if($path==='/api/kiosk/order/cancel'&&$method==='POST'){$o['expires_at']=gmdate('c',time()-1);save($o);out(200,['ok'=>true]);}
  if($path==='/api/kiosk/order/media'&&$method==='POST') {
   $lock=fopen(dir_for($o).'/write.lock','c');if(!flock($lock,LOCK_EX|LOCK_NB))fail(409,'Penyimpanan sedang berlangsung.');
   $o=order();if($o['public_ready'])out(200,public_order($o));$p=body();if(!hash_equals($o['retake_nonce'],(string)($p['retake_nonce']??'')))fail(409,'Versi foto sudah berubah.');$themeFound=false;foreach(catalog()as $t)if($t['id']===($p['theme']??''))$themeFound=true;if(!$themeFound)fail(422,'Frame tidak tersedia.');
   $usage=(int)sql('SELECT COALESCE(SUM(LENGTH(record)),0) FROM sessions')->fetchColumn();foreach(glob(DATA.'/FFK-*/*')?:[]as $f)if(is_file($f))$usage+=filesize($f);if($usage>150000000)fail(503,'Penyimpanan demo penuh; gunakan PNG lokal.');
   $height=(int)($o['cp']['frame']['canvas']['height']??1430);$files=[];foreach(['double-strip','strip-1','strip-2']as $k)$files[$k.'.png']=image_bytes((string)($p['assets'][$k]??''),'png',8000000,1220,2570,$k==='double-strip'?1220:600,$height);
   $frames=$p['frames']??[];if(!is_array($frames)||count($frames)>18)fail(422,'Maksimal 18 frame animasi.');if(!$o['snapshot']['package']['motion']&&!$o['snapshot']['package']['animated']&&!$o['snapshot']['package']['video']&&$frames)fail(422,'Paket ini tidak memakai animasi.');foreach($frames as $i=>$pair)foreach(['motion','framed']as $kind)$files[sprintf('%s-%04d.jpg',$kind,$i)]=image_bytes((string)($pair[$kind]??''),'jpeg',180000,640,1700);
   ac_capacity(array_sum(array_map('strlen',$files)));foreach($files as $name=>$bytes)if(file_put_contents(dir_for($o).'/'.$name,$bytes,LOCK_EX)===false)throw new RuntimeException('Write failed');
   $o['public_ready']=true;$o['state']='ready';$o['motion_state']=$frames?'queued':'not_included';$o['expires_at']=gmdate('c',time()+ttl());save($o);flock($lock,LOCK_UN);fclose($lock);out(201,public_order($o));
  }
  if($path==='/api/kiosk/order/encode'&&$method==='POST')out(200,process_media($o));
  if(preg_match('~^/api/kiosk/order/file/([a-z0-9-]+)$~D',$path,$m)&&$method==='GET')stream_file($o,$m[1]);
  if($path==='/api/kiosk/order/result-qr'&&$method==='GET'){if(!$o['public_ready'])fail(409,'Gallery belum tersedia.');require __DIR__.'/qr.php';header('Content-Type: image/png');echo academic_qr($o['gallery_url']);exit;}
 }
 if($path==='/api/gallery/lookup'&&$method==='POST'){$p=body(1000);$t=(string)($p['token']??'');if(!preg_match('/^[a-f0-9]{64}$/D',$t))fail(404,'Tautan tidak valid.');$r=sql('SELECT * FROM sessions WHERE gallery_hash=?',[hash('sha256',$t)])->fetch();if(!$r||$r['expiry']<=time())fail(410,'Gallery berakhir atau server dimulai ulang. Gunakan hasil unduhan.');$o=json_decode($r['record'],true);if(!$o['public_ready'])fail(404,'Hasil belum tersedia.');setcookie('ff_academic_gallery',$t,['expires'=>$r['expiry'],'path'=>'/api/gallery','secure'=>str_starts_with(origin(),'https://'),'httponly'=>true,'samesite'=>'Strict']);out(200,gallery_record($o));}
 if($path==='/api/gallery/manifest'&&$method==='GET')out(200,gallery_record(gallery()));
 if(preg_match('~^/api/gallery/file/(FFK-[A-F0-9]{24})/([a-z0-9-]+)$~D',$path,$m)&&$method==='GET'){$o=gallery();if(!hash_equals($o['ref'],$m[1]))fail(404,'File tidak ditemukan.');if($m[2]==='all'){$f=tempnam(DATA,'zip-');try{$z=new ZipArchive();if($z->open($f,ZipArchive::OVERWRITE)!==true)throw new RuntimeException('Zip failed');foreach(assets($o)as $a){$ext=MEDIA[$a['kind']][1];$z->addFile(dir_for($o).'/'.$a['kind'].'.'.$ext,$a['kind'].'.'.$ext);$z->setCompressionName($a['kind'].'.'.$ext,ZipArchive::CM_STORE);}$z->close();header('Content-Type: application/zip');header('Content-Disposition: attachment; filename="flashframe.zip"');readfile($f);}finally{@unlink($f);}exit;}stream_file($o,$m[2]);}
 fail(404,'Tidak ditemukan.');
}catch(JsonException){fail(400,'Data permintaan tidak valid.');}catch(Throwable $e){error_log('Academic failure '.get_class($e).' at '.basename($e->getFile()).':'.$e->getLine());fail(503,'Resource demo sedang terbatas. PNG lokal tetap tersedia; coba kembali.');}
