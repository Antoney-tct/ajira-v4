<?php
declare(strict_types=1);
require_once __DIR__.'/config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
if(!isMember()&&!isAdmin()){
  http_response_code(401);
  echo json_encode(['error'=>'Sign in to receive message alerts.']);
  exit;
}

$readCursor=static function(string $key):?int{
  $value=$_GET[$key]??'0';
  if(!is_string($value)&&!is_int($value)) return null;
  $cursor=filter_var((string)$value,FILTER_VALIDATE_INT);
  return $cursor===false||$cursor<0?null:$cursor;
};
$messageAfter=$readCursor('message_after');
$replyAfter=$readCursor('reply_after');
if($messageAfter===null||$replyAfter===null){
  http_response_code(400);
  echo json_encode(['error'=>'Invalid message cursor.']);
  exit;
}

if(isAdmin()){
  $statement=db()->prepare('SELECT id,name,subject,message,created_at FROM contact_messages WHERE id>? ORDER BY id ASC LIMIT 50');
  $statement->execute([$messageAfter]);
  $messages=$statement->fetchAll();

  $statement=db()->prepare("SELECT r.id,r.message,r.created_at,cm.id AS conversation_id,cm.subject,m.full_name AS member_name FROM contact_message_replies r JOIN contact_messages cm ON cm.id=r.contact_message_id LEFT JOIN members m ON m.id=r.sender_member_id WHERE r.id>? AND r.sender_type='member' ORDER BY r.id ASC LIMIT 50");
  $statement->execute([$replyAfter]);
  $replies=$statement->fetchAll();

  echo json_encode([
    'messages'=>$messages,
    'replies'=>$replies,
    'next_message_id'=>$messages?(int)$messages[count($messages)-1]['id']:$messageAfter,
    'next_reply_id'=>$replies?(int)$replies[count($replies)-1]['id']:$replyAfter,
  ],JSON_INVALID_UTF8_SUBSTITUTE);
  exit;
}

$memberId=(int)$_SESSION['member_id'];
$statement=db()->prepare("SELECT r.id,r.message,r.created_at,cm.id AS conversation_id,cm.subject FROM contact_message_replies r JOIN contact_messages cm ON cm.id=r.contact_message_id WHERE cm.member_id=? AND r.id>? AND r.sender_type='admin' ORDER BY r.id ASC LIMIT 50");
$statement->execute([$memberId,$replyAfter]);
$replies=$statement->fetchAll();
echo json_encode([
  'replies'=>$replies,
  'next_reply_id'=>$replies?(int)$replies[count($replies)-1]['id']:$replyAfter,
],JSON_INVALID_UTF8_SUBSTITUTE);
