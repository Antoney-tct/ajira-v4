<?php
declare(strict_types=1);
require_once __DIR__.'/config/bootstrap.php';
requireMember();

$messageId=filter_var($_GET['id']??null,FILTER_VALIDATE_INT);
if(!$messageId||$messageId<1){
  http_response_code(404);
  exit;
}

$statement=db()->prepare('SELECT media_type,mime_type,stored_name,is_view_once,viewed_at FROM member_group_message_media WHERE message_id=? LIMIT 1');
$statement->execute([$messageId]);
$media=$statement->fetch();
if(!$media){
  http_response_code(404);
  exit;
}

$viewOnce=(int)$media['is_view_once']===1;
if($viewOnce){
  if($_SERVER['REQUEST_METHOD']!=='POST'){
    http_response_code(405);
    header('Allow: POST');
    exit;
  }
  $postedCsrf=$_POST['csrf']??null;
  $csrf=$_SESSION['member_group_chat_csrf']??'';
  if(!is_string($postedCsrf)||!is_string($csrf)||$csrf===''||!hash_equals($csrf,$postedCsrf)){
    http_response_code(403);
    exit;
  }
  if($media['viewed_at']!==null){
    http_response_code(410);
    exit;
  }
  $claim=db()->prepare('UPDATE member_group_message_media SET viewed_at=NOW() WHERE message_id=? AND is_view_once=1 AND viewed_at IS NULL');
  $claim->execute([$messageId]);
  if($claim->rowCount()!==1){
    http_response_code(410);
    exit;
  }
}elseif($_SERVER['REQUEST_METHOD']!=='GET'){
  http_response_code(405);
  header('Allow: GET');
  exit;
}

$storedName=(string)$media['stored_name'];
if(!preg_match('/\A[a-f0-9]{48}\.(?:jpg|png|webp|gif|mp4|webm|mov|mp3|m4a|ogg|opus|wav)\z/D',$storedName)){
  error_log('Group chat media has an invalid storage name for message '.$messageId);
  http_response_code(500);
  exit;
}
$filePath=__DIR__.'/assets/uploads/group-chat/'.$storedName;
if(!is_file($filePath)||!is_readable($filePath)){
  error_log('Group chat media file is missing for message '.$messageId);
  http_response_code(404);
  exit;
}
$fileSize=filesize($filePath);
if(!is_int($fileSize)||$fileSize<1){
  http_response_code(404);
  exit;
}

$start=0;
$end=$fileSize-1;
$statusCode=200;
$rangeHeader=$_SERVER['HTTP_RANGE']??'';
if(!$viewOnce&&$rangeHeader!==''){
  if(!preg_match('/\Abytes=(\d*)-(\d*)\z/',$rangeHeader,$range)||$range[1]===''&&$range[2]===''){
    http_response_code(416);
    header('Content-Range: bytes */'.$fileSize);
    exit;
  }
  if($range[1]===''){
    $suffixLength=(int)$range[2];
    if($suffixLength<1){
      http_response_code(416);
      header('Content-Range: bytes */'.$fileSize);
      exit;
    }
    $start=max(0,$fileSize-$suffixLength);
  }else{
    $start=(int)$range[1];
    if($range[2]!=='') $end=(int)$range[2];
  }
  if($start>$end||$start>=$fileSize){
    http_response_code(416);
    header('Content-Range: bytes */'.$fileSize);
    exit;
  }
  $end=min($end,$fileSize-1);
  $statusCode=206;
}

http_response_code($statusCode);
header('Content-Type: '.(string)$media['mime_type']);
header('Content-Disposition: inline; filename="group-media.'.pathinfo($storedName,PATHINFO_EXTENSION).'"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
header('Cross-Origin-Resource-Policy: same-origin');
header('Referrer-Policy: same-origin');
$acceptRanges=$viewOnce?'none':'bytes';
header('Accept-Ranges: '.$acceptRanges);
$contentLength=$end-$start+1;
header('Content-Length: '.$contentLength);
if($statusCode===206) header('Content-Range: bytes '.$start.'-'.$end.'/'.$fileSize);

$stream=fopen($filePath,'rb');
if($stream===false){
  error_log('Group chat media could not be opened for message '.$messageId);
  exit;
}
if($start>0) fseek($stream,$start);
$remaining=$end-$start+1;
while($remaining>0&&!feof($stream)){
  $chunk=fread($stream,min(8192,$remaining));
  if($chunk===false||$chunk==='') break;
  echo $chunk;
  $remaining-=strlen($chunk);
}
fclose($stream);
