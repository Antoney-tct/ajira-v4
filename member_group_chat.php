<?php
declare(strict_types=1);
require_once __DIR__.'/config/bootstrap.php';
requireMember();

$memberId=(int)$_SESSION['member_id'];
$memberStatement=db()->prepare('SELECT full_name FROM members WHERE id=? LIMIT 1');
$memberStatement->execute([$memberId]);
$member=$memberStatement->fetch();
if(!$member){unset($_SESSION['member_id']);redirect('member_login.php');}

if(empty($_SESSION['member_group_chat_csrf'])) $_SESSION['member_group_chat_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['member_group_chat_csrf'];
$errors=[];

if(($_GET['format']??'')==='json'){
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store, private');
  $after=filter_var($_GET['after']??'0',FILTER_VALIDATE_INT);
  if($after===false||$after<0){
    http_response_code(400);
    echo json_encode(['error'=>'Invalid message cursor.']);
    exit;
  }
  if($after===0){
    $statement=db()->query('SELECT c.id,c.member_id,m.full_name AS member_name,c.message,c.created_at FROM (SELECT id,member_id,message,created_at FROM member_group_messages ORDER BY id DESC LIMIT 80) c JOIN members m ON m.id=c.member_id ORDER BY c.id ASC');
  }else{
    $statement=db()->prepare('SELECT c.id,c.member_id,m.full_name AS member_name,c.message,c.created_at FROM member_group_messages c JOIN members m ON m.id=c.member_id WHERE c.id>? ORDER BY c.id ASC LIMIT 100');
    $statement->execute([$after]);
  }
  $messages=$statement->fetchAll();
  echo json_encode([
    'messages'=>$messages,
    'next_id'=>$messages?(int)$messages[count($messages)-1]['id']:$after,
  ],JSON_INVALID_UTF8_SUBSTITUTE);
  exit;
}

if($_SERVER['REQUEST_METHOD']==='POST'){
  $postedCsrf=$_POST['csrf']??null;
  $messageInput=$_POST['message']??'';
  $message=is_string($messageInput)?trim($messageInput):'';
  $messageLength=function_exists('mb_strlen')?mb_strlen($message,'UTF-8'):strlen($message);
  if(!is_string($postedCsrf)||!hash_equals($csrf,$postedCsrf)) $errors[]='Your session expired. Refresh the page and try again.';
  if($message===''||$messageLength>1000) $errors[]='Enter a chat message of no more than 1,000 characters.';
  if(!$errors){
    db()->prepare('INSERT INTO member_group_messages(member_id,message) VALUES(?,?)')->execute([$memberId,$message]);
    redirect('member_group_chat.php#chat-composer');
  }
}

$statement=db()->query('SELECT c.id,c.member_id,m.full_name AS member_name,c.message,c.created_at FROM (SELECT id,member_id,message,created_at FROM member_group_messages ORDER BY id DESC LIMIT 80) c JOIN members m ON m.id=c.member_id ORDER BY c.id ASC');
$messages=$statement->fetchAll();
$lastMessageId=$messages?(int)$messages[count($messages)-1]['id']:0;

$pageTitle='Member Group Chat'; include '_head.php';
?>
<section class="member-profile-page"><div class="wrap" style="max-width:900px">
  <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap">
    <div><div class="pg-label"><i class="bi bi-people"></i> Member community</div><h1 style="font-family:var(--font-display);font-weight:300;font-size:2rem;margin:.35rem 0 0">Group <em>chat</em></h1><p style="color:var(--muted);font-size:.86rem;margin:.45rem 0 0">Chat with other signed-in AJira members.</p></div>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap"><a class="btn btn-outline btn-sm" href="member_ideas.php"><i class="bi bi-lightbulb"></i> Share an idea</a><a class="btn btn-outline btn-sm" href="member_profile.php"><i class="bi bi-person-circle"></i> My profile</a></div>
  </div>
  <?php if($errors): ?><div role="alert" style="background:rgba(192,57,43,.06);padding:.8rem 1rem;border-radius:var(--r);margin-bottom:1rem;color:var(--red);font-size:.84rem"><?php foreach($errors as $error): ?><div><?=e($error)?></div><?php endforeach; ?></div><?php endif; ?>
  <section class="card" style="padding:1rem">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;padding:.2rem .25rem .8rem;border-bottom:1px solid var(--border)">
      <strong style="font-size:.9rem;color:var(--ink)"><i class="bi bi-chat-square-text" style="color:var(--sage)"></i> AJira members</strong>
      <div style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap">
        <span id="chat-status" aria-live="polite" style="font-size:.72rem;color:var(--sage)">Connected</span>
        <button id="message-alert-toggle" type="button" class="btn btn-outline btn-sm" aria-pressed="false">Enable message alerts</button>
      </div>
    </div>
    <div id="chat-messages" aria-live="polite" aria-label="Group chat messages" data-last-id="<?=$lastMessageId?>" style="height:min(55vh,520px);min-height:280px;overflow-y:auto;display:flex;flex-direction:column;gap:.65rem;padding:1rem .2rem">
      <?php if(!$messages): ?><p id="chat-empty" style="margin:auto;color:var(--muted);font-size:.85rem;text-align:center">No messages yet. Start the conversation.</p><?php else: foreach($messages as $chatMessage): $isOwn=(int)$chatMessage['member_id']===$memberId; ?>
      <article data-message-id="<?=(int)$chatMessage['id']?>" style="align-self:<?=$isOwn?'flex-end':'flex-start'?>;width:min(82%,620px);padding:.65rem .8rem;border:1px solid <?=$isOwn?'#dce9e0':'var(--border)'?>;border-radius:14px;background:<?=$isOwn?'#edf6ef':'#fff'?>">
        <div style="display:flex;justify-content:space-between;align-items:baseline;gap:.8rem"><strong style="font-size:.73rem;color:var(--forest)"><?=$isOwn?'You':e($chatMessage['member_name'])?></strong><time style="font-size:.64rem;color:var(--dim)"><?=e(date('M j, g:i A',strtotime($chatMessage['created_at'])))?></time></div>
        <div style="font-size:.86rem;line-height:1.55;color:var(--ink);margin-top:.25rem;white-space:pre-wrap;overflow-wrap:anywhere"><?=e($chatMessage['message'])?></div>
      </article>
      <?php endforeach; endif; ?>
    </div>
    <form id="chat-composer" method="POST" style="display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:end;gap:.6rem;padding-top:.8rem;border-top:1px solid var(--border)">
      <input type="hidden" name="csrf" value="<?=e($csrf)?>">
      <div><label for="chat-message" style="display:block;font-size:.73rem;font-weight:600;color:var(--ink);margin-bottom:.3rem">Message as <?=e($member['full_name'])?></label><textarea id="chat-message" name="message" rows="2" maxlength="1000" required class="f-input" placeholder="Write a message to the group..." style="resize:vertical;min-height:48px;max-height:140px"></textarea></div>
      <button type="submit" class="btn btn-forest btn-sm" style="min-height:44px"><i class="bi bi-send"></i> Send</button>
    </form>
    <p style="font-size:.68rem;color:var(--dim);margin:.55rem 0 0">Please keep the conversation respectful and relevant to the club.</p>
  </section>
</div></section>
<script>
(()=>{
  const list=document.getElementById('chat-messages');
  const status=document.getElementById('chat-status');
  let cursor=Number(list.dataset.lastId)||0;
  const addMessage=message=>{
    document.getElementById('chat-empty')?.remove();
    const article=document.createElement('article');
    const own=Number(message.member_id)===<?=json_encode($memberId)?>;
    article.dataset.messageId=message.id;
    Object.assign(article.style,{alignSelf:own?'flex-end':'flex-start',width:'min(82%, 620px)',padding:'.65rem .8rem',border:'1px solid '+(own?'#dce9e0':'var(--border)'),borderRadius:'14px',background:own?'#edf6ef':'#fff'});
    const header=document.createElement('div');
    Object.assign(header.style,{display:'flex',justifyContent:'space-between',alignItems:'baseline',gap:'.8rem'});
    const name=document.createElement('strong');
    Object.assign(name.style,{fontSize:'.73rem',color:'var(--forest)'});
    name.textContent=own?'You':message.member_name;
    const time=document.createElement('time');
    Object.assign(time.style,{fontSize:'.64rem',color:'var(--dim)'});
    time.textContent=new Date(String(message.created_at).replace(' ','T')).toLocaleString([], {month:'short',day:'numeric',hour:'numeric',minute:'2-digit'});
    header.append(name,time);
    const body=document.createElement('div');
    Object.assign(body.style,{fontSize:'.86rem',lineHeight:'1.55',color:'var(--ink)',marginTop:'.25rem',whiteSpace:'pre-wrap',overflowWrap:'anywhere'});
    body.textContent=message.message;
    article.append(header,body);
    list.append(article);
  };
  const loadMessages=async()=>{
    if(document.visibilityState!=='visible')return;
    try{
      const response=await fetch('member_group_chat.php?format=json&after='+cursor,{headers:{Accept:'application/json'},cache:'no-store'});
      if(!response.ok)throw new Error('Chat refresh failed.');
      const data=await response.json();
      for(const message of data.messages){
        addMessage(message);
        if(Number(message.member_id)!==<?=json_encode($memberId)?>){
          window.AjiraMessageAlerts?.notify('New group chat message',message.member_name+': '+message.message,'member_group_chat.php');
        }
      }
      cursor=Number(data.next_id)||cursor;
      list.dataset.lastId=String(cursor);
      list.scrollTop=list.scrollHeight;
      status.textContent='Connected';
      status.style.color='var(--sage)';
    }catch(error){
      status.textContent='Connection interrupted — retrying';
      status.style.color='var(--red)';
    }
  };
  list.scrollTop=list.scrollHeight;
  window.setInterval(loadMessages,4000);
})();
</script>
<?php include '_footer.php'; ?>
