<?php
declare(strict_types=1);
header('Content-Type: application/json');
header('Cache-Control: no-store');
$origin=$_SERVER['HTTP_ORIGIN']??'';
if($origin==='https://upzdesign.github.io'){header('Access-Control-Allow-Origin: '.$origin);header('Vary: Origin');}
header('Access-Control-Allow-Methods: GET, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
function reply($status,$data){http_response_code($status);echo json_encode($data);exit;}
if($_SERVER['REQUEST_METHOD']==='OPTIONS')reply(200,[]);
$configPath=dirname(__DIR__,2).'/workout-private/config.php';
if(!is_file($configPath))reply(503,['error'=>'Server not configured']);
$config=require $configPath;
$auth=$_SERVER['HTTP_AUTHORIZATION']??$_SERVER['REDIRECT_HTTP_AUTHORIZATION']??'';
$authorized=false;$account='upz';
if(preg_match('/^Bearer (.+)$/D',$auth,$m))$authorized=isset($config['token_hash'])&&hash_equals($config['token_hash'],hash('sha256',$m[1]));
if(preg_match('/^Basic (.+)$/D',$auth,$m)){
 $pair=explode(':',base64_decode($m[1],true)?:'',2);
 if(count($pair)===2){
 $users=$config['users']??[];
 if(isset($config['username'],$config['password_hash']))$users[$config['username']]=$config['password_hash'];
 $account=$pair[0];
 $authorized=in_array($account,['upz','shara'],true)&&isset($users[$account])&&password_verify($pair[1],$users[$account]);
 }
}
if(!$authorized){usleep(500000);reply(401,['error'=>'Unauthorized']);}
$method=$_SERVER['REQUEST_METHOD'];
if(!in_array($method,['GET','PUT'],true))reply(405,['error'=>'Method not allowed']);
$dir=dirname($configPath);
$lock=fopen($dir.'/storage.lock','c');
if(!$lock||!flock($lock,LOCK_EX))reply(503,['error'=>'Storage unavailable']);
$file=$dir.($account==='shara'?'/training-shara.json':'/training.json');
$current=is_file($file)?json_decode(file_get_contents($file),true):['revision'=>0,'data'=>null];
if(!is_array($current)||!isset($current['revision']))reply(500,['error'=>'Storage invalid']);
if($method==='GET')reply(200,$current+['account'=>$account]);
$raw=file_get_contents('php://input',false,null,0,5000001);
if(strlen($raw)>5000000)reply(413,['error'=>'Backup too large']);
$body=json_decode($raw,true);
if(!is_array($body)||!isset($body['revision'],$body['data'])||!is_array($body['data'])||!isset($body['data']['sessions'],$body['data']['body'],$body['data']['unit']))reply(400,['error'=>'Invalid backup']);
if($body['revision']!==$current['revision'])reply(409,['error'=>'Revision conflict']);
if(is_file($file)){
 $backup=$dir.'/backup-'.$account.'-'.gmdate('Ymd-His').'-'.$current['revision'].'.json';
 if(!copy($file,$backup))reply(500,['error'=>'Backup failed']);
 chmod($backup,0600);
 $files=glob($dir.'/backup-'.$account.'-*.json');sort($files);while(count($files)>30)unlink(array_shift($files));
}
$next=['revision'=>$current['revision']+1,'data'=>$body['data']];
$tmp=tempnam($dir,'save-');
if(!$tmp||file_put_contents($tmp,json_encode($next,JSON_THROW_ON_ERROR))===false||!rename($tmp,$file))reply(500,['error'=>'Write failed']);
chmod($file,0600);
reply(200,['revision'=>$next['revision'],'account'=>$account,'data'=>$next['data']]);
