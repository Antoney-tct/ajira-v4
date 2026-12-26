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
$loadError='';

function groupChatMessageSelect(): string {
  return 'SELECT c.id,c.member_id,m.full_name AS member_name,c.message,c.created_at,media.media_type,media.mime_type,media.file_size,media.is_view_once,media.viewed_at FROM member_group_messages c JOIN members m ON m.id=c.member_id LEFT JOIN member_group_message_media media ON media.message_id=c.id';
}

function groupChatMediaUrl(array $message): string {
  return 'member_group_media.php?id='.(int)$message['id'];
}

function groupChatLinkify(string $text): string {
  $linked='';
  $offset=0;
  $matched=preg_match_all('~https?://[^\s<>"\']+~i',$text,$matches,PREG_OFFSET_CAPTURE);
  if($matched===false||$matched===0) return e($text);
  foreach($matches[0] as $match){
    $rawUrl=$match[0];
    $position=$match[1];
    $linked.=e(substr($text,$offset,$position-$offset));
    $url=$rawUrl;
    $trailing='';
    while($url!==''&&strpos('.,!?:;)',substr($url,-1))!==false){
      $trailing=substr($url,-1).$trailing;
      $url=substr($url,0,-1);
    }
    if($url==='') $linked.=e($rawUrl);
    else{
      $safe=e($url);
      $linked.='<a href="'.$safe.'" target="_blank" rel="noopener noreferrer">'.$safe.'</a>'.e($trailing);
    }
    $offset=$position+strlen($rawUrl);
  }
  return $linked.e(substr($text,$offset));
}

function groupChatMediaHtml(array $message): string {
  if(empty($message['media_type'])) return '';
  $type=(string)$message['media_type'];
  $url=e(groupChatMediaUrl($message));
  $mime=e((string)$message['mime_type']);
  if((int)$message['is_view_once']===1){
    if($message['viewed_at']!==null){
      return '<div class="gc-once-card gc-once-consumed"><i class="bi bi-eye-slash"></i><span>This view-once media has already been opened.</span></div>';
    }
    $label=$type==='image'?'Open photo once':($type==='video'?'Play video once':'Play audio once');
    return '<div class="gc-once-card"><i class="bi bi-eye"></i><div><strong>View once</strong><span>First person to open it uses it for the group.</span></div><button type="button" class="gc-once-button" data-once-id="'.(int)$message['id'].'" data-once-url="'.$url.'" data-once-type="'.e($type).'" data-once-mime="'.$mime.'">'.e($label).'</button></div>';
  }
  if($type==='image'){
    return '<button type="button" class="gc-photo-button" data-media-open data-media-type="image" data-media-url="'.$url.'" aria-label="Open shared photo"><img src="'.$url.'" loading="lazy" alt="Shared photo"></button>';
  }
  if($type==='video'){
    return '<div class="gc-video-frame"><video src="'.$url.'" controls playsinline preload="metadata" controlslist="nodownload" disablepictureinpicture></video></div>';
  }
  $voice=$type==='voice';
  return '<div class="gc-audio-card'.($voice?' is-voice':'').'"><span class="gc-audio-icon"><i class="bi '.($voice?'bi-mic-fill':'bi-music-note-beamed').'"></i></span><div class="gc-audio-content"><strong>'.($voice?'Voice note':'Audio').'</strong><audio src="'.$url.'" controls preload="none" controlslist="nodownload"></audio></div></div>';
}

function groupChatMessageHtml(array $message,int $memberId): string {
  $own=(int)$message['member_id']===$memberId;
  $messageId=(int)$message['id'];
  $name=$own?'You':e((string)$message['member_name']);
  $time=e(date('M j, g:i A',strtotime((string)$message['created_at'])));
  $media=groupChatMediaHtml($message);
  $body=trim((string)$message['message']);
  return '<article class="gc-message'.($own?' is-own':'').'" data-message-id="'.$messageId.'">'
    .'<div class="gc-message-meta"><strong>'.$name.'</strong><time>'.$time.'</time></div>'
    .'<div class="gc-bubble">'.($media!==''?'<div class="gc-media">'.$media.'</div>':'')
    .($body!==''?'<div class="gc-message-text">'.groupChatLinkify($body).'</div>':'')
    .'</div></article>';
}

if(($_GET['format']??'')==='json'){
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store, private');
  $after=filter_var($_GET['after']??'0',FILTER_VALIDATE_INT);
  if($after===false||$after<0){
    http_response_code(400);
    echo json_encode(['error'=>'Invalid message cursor.']);
    exit;
  }
  try{
    if($after===0){
      $statement=db()->query('SELECT * FROM ('.groupChatMessageSelect().' ORDER BY c.id DESC LIMIT 80) AS recent_messages ORDER BY id ASC');
    }else{
      $statement=db()->prepare(groupChatMessageSelect().' WHERE c.id>? ORDER BY c.id ASC LIMIT 100');
      $statement->execute([$after]);
    }
    $messages=$statement->fetchAll();
    $statusStatement=db()->query('SELECT message_id,viewed_at FROM member_group_message_media WHERE is_view_once=1 AND message_id>=GREATEST((SELECT IFNULL(MAX(id),0) FROM member_group_messages)-79,0)');
    $viewOnceStatuses=$statusStatement->fetchAll();
  }catch(PDOException $e){
    http_response_code(503);
    echo json_encode(['error'=>'Group chat media storage is not ready. Apply migration_group_chat_media.sql.']);
    exit;
  }
  foreach($messages as &$chatMessage){
    $chatMessage['media_url']=empty($chatMessage['media_type'])?null:groupChatMediaUrl($chatMessage);
  }
  unset($chatMessage);
  echo json_encode([
    'messages'=>$messages,
    'view_once_statuses'=>$viewOnceStatuses,
    'next_id'=>$messages?(int)$messages[count($messages)-1]['id']:$after,
  ],JSON_INVALID_UTF8_SUBSTITUTE);
  exit;
}

if($_SERVER['REQUEST_METHOD']==='POST'){
  $postedCsrf=$_POST['csrf']??null;
  $messageInput=$_POST['message']??'';
  $message=is_string($messageInput)?trim($messageInput):'';
  $messageLength=function_exists('mb_strlen')?mb_strlen($message,'UTF-8'):strlen($message);
  $upload=$_FILES['attachment']??null;
  $hasUpload=is_array($upload)&&($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
  $viewOnce=isset($_POST['view_once'])&&$_POST['view_once']==='1';
  $mediaKindInput=$_POST['media_kind']??'';
  $mediaKind=is_string($mediaKindInput)?$mediaKindInput:'';
  $storedPath=null;
  $mediaInfo=null;

  if(!is_string($postedCsrf)||!hash_equals($csrf,$postedCsrf)) $errors[]='Your session expired. Refresh the page and try again.';
  if($messageLength>1000) $errors[]='Messages must be 1,000 characters or fewer.';
  if($message===''&&!$hasUpload) $errors[]='Write a message or attach a photo, video, or audio file.';
  if($viewOnce&&!$hasUpload) $errors[]='View once is available only for an attached media file.';

  if($hasUpload&&!$errors){
    $uploadError=(int)($upload['error']??UPLOAD_ERR_NO_FILE);
    if($uploadError!==UPLOAD_ERR_OK){
      $errors[]=in_array($uploadError,[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true)
        ?'This file exceeds the server upload limit. Choose a smaller file.'
        :'The file could not be uploaded. Check your connection and try again.';
    }elseif(!is_string($upload['tmp_name']??null)||!is_uploaded_file($upload['tmp_name'])){
      $errors[]='The uploaded file could not be verified.';
    }else{
      $fileSize=filesize($upload['tmp_name']);
      $fileInfo=new finfo(FILEINFO_MIME_TYPE);
      $mimeType=$fileInfo->file($upload['tmp_name']);
      $acceptedMedia=[
        'image/jpeg'=>['type'=>'image','extension'=>'jpg','limit'=>15*1024*1024],
        'image/png'=>['type'=>'image','extension'=>'png','limit'=>15*1024*1024],
        'image/webp'=>['type'=>'image','extension'=>'webp','limit'=>15*1024*1024],
        'image/gif'=>['type'=>'image','extension'=>'gif','limit'=>15*1024*1024],
        'video/mp4'=>['type'=>'video','extension'=>'mp4','limit'=>35*1024*1024],
        'video/webm'=>['type'=>'video','extension'=>'webm','limit'=>35*1024*1024],
        'video/quicktime'=>['type'=>'video','extension'=>'mov','limit'=>35*1024*1024],
        'audio/mpeg'=>['type'=>'audio','extension'=>'mp3','limit'=>20*1024*1024],
        'audio/mp4'=>['type'=>'audio','extension'=>'m4a','limit'=>20*1024*1024],
        'audio/ogg'=>['type'=>'audio','extension'=>'ogg','limit'=>20*1024*1024],
        'audio/opus'=>['type'=>'audio','extension'=>'opus','limit'=>20*1024*1024],
        'audio/webm'=>['type'=>'audio','extension'=>'webm','limit'=>20*1024*1024],
        'audio/wav'=>['type'=>'audio','extension'=>'wav','limit'=>20*1024*1024],
        'audio/x-wav'=>['type'=>'audio','extension'=>'wav','limit'=>20*1024*1024],
      ];
      $rule=is_string($mimeType)?($acceptedMedia[$mimeType]??null):null;
      if(!is_int($fileSize)||$fileSize<1){
        $errors[]='The uploaded file is empty or could not be read.';
      }elseif(!$rule){
        $errors[]='Use a JPG, PNG, GIF, WebP, MP4, WebM, MOV, MP3, M4A, OGG, OPUS, or WAV file.';
      }elseif($fileSize>$rule['limit']){
        $limitText=$rule['type']==='image'?'15 MB':($rule['type']==='video'?'35 MB':'20 MB');
        $errors[]='This '.$rule['type'].' is too large. The limit is '.$limitText.'.';
      }elseif($rule['type']==='image'&&(!is_array(getimagesize($upload['tmp_name']))||getimagesize($upload['tmp_name'])['mime']!==$mimeType)){
        $errors[]='The uploaded image could not be validated.';
      }elseif($mediaKind==='voice'&&!in_array($mimeType,['audio/mpeg','audio/mp4','audio/ogg','audio/opus','audio/webm','audio/wav','audio/x-wav','video/webm'],true)){
        $errors[]='The recorded voice note is not a supported audio format.';
      }else{
        $mediaType=$mediaKind==='voice'?'voice':$rule['type'];
        $mediaInfo=[
          'type'=>$mediaType,
          'mime'=>$mimeType,
          'size'=>$fileSize,
          'view_once'=>$viewOnce?1:0,
          'stored_name'=>bin2hex(random_bytes(24)).'.'.$rule['extension'],
        ];
      }
    }
  }
  if($mediaKind==='voice'&&!$hasUpload) $errors[]='Record a voice note before sending.';

  if(!$errors){
    if($mediaInfo!==null){
      $storageDirectory=__DIR__.'/assets/uploads/group-chat';
      if(!is_dir($storageDirectory)&&!mkdir($storageDirectory,0750,true)&&!is_dir($storageDirectory)){
        $errors[]='The chat media folder could not be created. Check server permissions.';
      }elseif(!is_writable($storageDirectory)){
        $errors[]='The chat media folder is not writable. Check server permissions.';
      }else{
        $storedPath=$storageDirectory.'/'.$mediaInfo['stored_name'];
        if(!move_uploaded_file($upload['tmp_name'],$storedPath)){
          $storedPath=null;
          $errors[]='The media file could not be saved. Check server permissions and try again.';
        }
      }
    }
    if(!$errors){
      $connection=db();
      try{
        $connection->beginTransaction();
        $connection->prepare('INSERT INTO member_group_messages(member_id,message) VALUES(?,?)')->execute([$memberId,$message]);
        $messageId=(int)$connection->lastInsertId();
        if($mediaInfo!==null){
          $connection->prepare('INSERT INTO member_group_message_media(message_id,stored_name,media_type,mime_type,file_size,is_view_once) VALUES(?,?,?,?,?,?)')
            ->execute([$messageId,$mediaInfo['stored_name'],$mediaInfo['type'],$mediaInfo['mime'],$mediaInfo['size'],$mediaInfo['view_once']]);
        }
        $connection->commit();
        redirect('member_group_chat.php#chat-composer');
      }catch(PDOException $e){
        if($connection->inTransaction()) $connection->rollBack();
        if($storedPath!==null&&is_file($storedPath)&&!unlink($storedPath)) error_log('Group chat: failed to remove media after database error for message '.$memberId);
        error_log('Group chat database error: '.$e->getMessage());
        $errors[]='The message could not be saved. Confirm that migration_group_chat_media.sql has been applied, then try again.';
      }
    }
  }
}

try{
  $statement=db()->query('SELECT * FROM ('.groupChatMessageSelect().' ORDER BY c.id DESC LIMIT 80) AS recent_messages ORDER BY id ASC');
  $messages=$statement->fetchAll();
  $lastMessageId=$messages?(int)$messages[count($messages)-1]['id']:0;
}catch(PDOException $e){
  $messages=[];
  $lastMessageId=0;
  $loadError='Group chat media storage is not ready. Apply migration_group_chat_media.sql, then reload this page.';
}

$pageTitle='Member Group Chat'; include '_head.php';
?>
<section class="group-chat-page">
  <div class="wrap group-chat-wrap">
    <div class="group-chat-intro">
      <div>
        <div class="pg-label"><i class="bi bi-people"></i> Member community</div>
        <h1>AJira <em>group chat</em></h1>
        <p>Share a moment, a voice note, or a link with the community.</p>
      </div>
      <div class="group-chat-shortcuts">
        <a class="btn btn-outline btn-sm" href="member_ideas.php"><i class="bi bi-lightbulb"></i> Share an idea</a>
        <a class="btn btn-outline btn-sm" href="member_profile.php"><i class="bi bi-person-circle"></i> My profile</a>
      </div>
    </div>
    <?php if($errors||$loadError!==''): ?><div class="gc-alert" role="alert"><?php foreach($errors as $error): ?><div><?=e($error)?></div><?php endforeach; ?><?php if($loadError!==''): ?><div><?=e($loadError)?></div><?php endif; ?></div><?php endif; ?>
    <section class="group-chat-shell" aria-label="AJira members group chat">
      <header class="gc-header">
        <div class="gc-group-avatar" aria-hidden="true"><i class="bi bi-people-fill"></i><span></span></div>
        <div class="gc-header-copy"><h2>AJira Members</h2><p>A space for the whole club</p></div>
        <div class="gc-header-actions">
          <span class="gc-room-status"><span></span> Members only</span>
          <button id="message-alert-toggle" type="button" class="btn btn-outline btn-sm" aria-pressed="false">Enable alerts</button>
        </div>
      </header>
      <div id="chat-messages" class="gc-messages" aria-live="polite" aria-label="Group chat messages" data-last-id="<?=$lastMessageId?>">
        <?php if(!$messages): ?>
          <div id="chat-empty" class="gc-empty-state"><span><i class="bi bi-chat-heart"></i></span><strong>It’s a little quiet in here.</strong><p>Say hello and get the conversation started.</p></div>
        <?php else: foreach($messages as $chatMessage): ?>
          <?=groupChatMessageHtml($chatMessage,$memberId)?>
        <?php endforeach; endif; ?>
      </div>
      <div class="gc-composer-area">
        <div id="gc-attachment-preview" class="gc-attachment-preview" hidden>
          <span class="gc-attachment-icon"><i class="bi bi-paperclip"></i></span>
          <span id="gc-attachment-name"></span>
          <button id="gc-clear-attachment" type="button" aria-label="Remove attachment"><i class="bi bi-x-lg"></i></button>
        </div>
        <div id="gc-recording-status" class="gc-recording-status" aria-live="polite" hidden></div>
        <form id="chat-composer" method="POST" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?=e($csrf)?>">
          <input id="gc-media-kind" type="hidden" name="media_kind" value="">
          <input id="gc-attachment" type="file" name="attachment" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime,audio/mpeg,audio/mp4,audio/ogg,audio/opus,audio/webm,audio/wav,audio/x-wav" hidden>
          <div class="gc-composer">
            <button id="gc-attach-button" class="gc-tool-button" type="button" aria-label="Attach a photo, video, or audio file" title="Attach media"><i class="bi bi-plus-lg"></i></button>
            <label class="gc-message-input" for="chat-message">
              <span class="visually-hidden">Message as <?=e($member['full_name'])?></span>
              <textarea id="chat-message" name="message" rows="1" maxlength="1000" placeholder="Write a message..." aria-label="Write a message to the group"></textarea>
              <span class="gc-input-hint">Enter to send · Shift + Enter for a new line</span>
            </label>
            <label class="gc-view-once-toggle" title="The first person to open this media uses it for the whole group">
              <input id="gc-view-once" type="checkbox" name="view_once" value="1" disabled>
              <span><i class="bi bi-eye"></i> View once</span>
            </label>
            <button id="gc-record-button" class="gc-tool-button" type="button" aria-label="Record a voice note" title="Record a voice note"><i class="bi bi-mic"></i></button>
            <button class="gc-send-button" type="submit"><span>Send</span><i class="bi bi-send-fill"></i></button>
          </div>
        </form>
        <div class="gc-compose-footer">
          <span id="chat-status" data-state="connected" aria-live="polite"><i></i> Connected</span>
          <span>Be kind. Keep it relevant. Have fun.</span>
        </div>
      </div>
    </section>
  </div>
</section>
<div id="gc-media-viewer" class="gc-media-viewer" role="dialog" aria-modal="true" aria-label="Shared media" hidden>
  <button id="gc-viewer-close" class="gc-viewer-close" type="button" aria-label="Close media viewer"><i class="bi bi-x-lg"></i></button>
  <div id="gc-viewer-content" class="gc-viewer-content"></div>
</div>
<script>
(()=>{
  const list=document.getElementById('chat-messages');
  const status=document.getElementById('chat-status');
  const form=document.getElementById('chat-composer');
  const textarea=document.getElementById('chat-message');
  const fileInput=document.getElementById('gc-attachment');
  const mediaKind=document.getElementById('gc-media-kind');
  const preview=document.getElementById('gc-attachment-preview');
  const previewName=document.getElementById('gc-attachment-name');
  const viewOnce=document.getElementById('gc-view-once');
  const recordButton=document.getElementById('gc-record-button');
  const recordingStatus=document.getElementById('gc-recording-status');
  const viewer=document.getElementById('gc-media-viewer');
  const viewerContent=document.getElementById('gc-viewer-content');
  const csrfToken=<?=json_encode($csrf,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>;
  const memberId=<?=json_encode($memberId)?>;
  let cursor=Number(list.dataset.lastId)||0;
  let activeObjectUrl=null;
  let recorder=null;
  let recordingStream=null;
  let recordingTimer=null;
  let recordingClock=null;
  let recordingStartedAt=0;

  const setStatus=(text,state='connected')=>{
    status.dataset.state=state;
    status.lastChild.textContent=' '+text;
  };
  const appendRichText=(container,text)=>{
    const expression=/https?:\/\/[^\s<>"']+/gi;
    let lastIndex=0;
    let match;
    while((match=expression.exec(text))!==null){
      let rawUrl=match[0];
      let trailing='';
      while(rawUrl&&'.,!?:;)'.includes(rawUrl.slice(-1))){
        trailing=rawUrl.slice(-1)+trailing;
        rawUrl=rawUrl.slice(0,-1);
      }
      container.append(document.createTextNode(text.slice(lastIndex,match.index)));
      if(rawUrl){
        try{
          const parsed=new URL(rawUrl);
          if(parsed.protocol==='http:'||parsed.protocol==='https:'){
            const link=document.createElement('a');
            link.href=parsed.href;
            link.target='_blank';
            link.rel='noopener noreferrer';
            link.textContent=rawUrl;
            container.append(link);
          }else container.append(document.createTextNode(rawUrl));
        }catch(error){container.append(document.createTextNode(rawUrl));}
      }
      container.append(document.createTextNode(trailing));
      lastIndex=match.index+match[0].length;
    }
    container.append(document.createTextNode(text.slice(lastIndex)));
  };
  const closeViewer=()=>{
    const media=viewerContent.querySelector('video,audio');
    if(media) media.pause();
    viewer.hidden=true;
    viewerContent.replaceChildren();
    if(activeObjectUrl){
      URL.revokeObjectURL(activeObjectUrl);
      activeObjectUrl=null;
    }
  };
  const showViewer=(type,url,oneTime=false)=>{
    closeViewer();
    if(oneTime) activeObjectUrl=url;
    let media;
    if(type==='image'){
      media=document.createElement('img');
      media.alt=oneTime?'View-once photo':'Shared photo';
      media.src=url;
    }else if(type==='video'){
      media=document.createElement('video');
      media.controls=true;
      media.autoplay=true;
      media.playsInline=true;
      media.controlsList='nodownload';
      media.src=url;
      if(oneTime) media.addEventListener('ended',closeViewer,{once:true});
    }else{
      media=document.createElement('audio');
      media.controls=true;
      media.autoplay=true;
      media.controlsList='nodownload';
      media.src=url;
      if(oneTime) media.addEventListener('ended',closeViewer,{once:true});
    }
    viewerContent.append(media);
    viewer.hidden=false;
    document.getElementById('gc-viewer-close').focus();
  };
  const markOnceConsumed=id=>{
    const article=list.querySelector('[data-message-id="'+Number(id)+'"]');
    const onceCard=article?.querySelector('.gc-once-card');
    if(!onceCard)return;
    const notice=document.createElement('div');
    notice.className='gc-once-consumed';
    const icon=document.createElement('i');
    icon.className='bi bi-eye-slash';
    const text=document.createElement('span');
    text.textContent='This view-once media has already been opened.';
    notice.append(icon,text);
    onceCard.replaceWith(notice);
  };
  const openOnceMedia=async button=>{
    button.disabled=true;
    button.textContent='Opening…';
    try{
      const response=await fetch(button.dataset.onceUrl,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({csrf:csrfToken}),cache:'no-store',credentials:'same-origin'});
      if(response.status===410){
        markOnceConsumed(button.dataset.onceId);
        setStatus('That view-once media has already been opened.','error');
        return;
      }
      if(!response.ok) throw new Error('The media could not be opened.');
      const objectUrl=URL.createObjectURL(await response.blob());
      markOnceConsumed(button.dataset.onceId);
      showViewer(button.dataset.onceType,objectUrl,true);
    }catch(error){
      button.disabled=false;
      button.textContent='Try opening once';
      setStatus(error.message||'The media could not be opened.','error');
    }
  };
  const createMedia=(message)=>{
    if(!message.media_type||!message.media_url)return null;
    const type=String(message.media_type);
    const wrapper=document.createElement('div');
    if(Number(message.is_view_once)===1){
      wrapper.className='gc-once-card';
      if(message.viewed_at){
        wrapper.classList.add('gc-once-consumed');
        const icon=document.createElement('i');icon.className='bi bi-eye-slash';
        const text=document.createElement('span');text.textContent='This view-once media has already been opened.';
        wrapper.append(icon,text);
      }else{
        const icon=document.createElement('i');icon.className='bi bi-eye';
        const details=document.createElement('div');details.className='gc-once-details';
        const title=document.createElement('strong');title.textContent='View once';
        const hint=document.createElement('span');hint.textContent='First person to open it uses it for the group.';
        details.append(title,hint);
        const button=document.createElement('button');button.type='button';button.className='gc-once-button';
        button.textContent=type==='image'?'Open photo once':(type==='video'?'Play video once':'Play audio once');
        button.dataset.onceUrl=message.media_url;button.dataset.onceId=String(message.id);button.dataset.onceType=type;
        button.addEventListener('click',()=>openOnceMedia(button));
        wrapper.append(icon,details,button);
      }
      return wrapper;
    }
    if(type==='image'){
      const button=document.createElement('button');button.type='button';button.className='gc-photo-button';
      button.setAttribute('aria-label','Open shared photo');
      const image=document.createElement('img');image.src=message.media_url;image.alt='Shared photo';image.loading='lazy';
      button.append(image);
      button.addEventListener('click',()=>showViewer('image',message.media_url));
      return button;
    }
    if(type==='video'){
      wrapper.className='gc-video-frame';
      const video=document.createElement('video');video.src=message.media_url;video.controls=true;video.playsInline=true;video.preload='metadata';video.controlsList='nodownload';video.disablePictureInPicture=true;
      wrapper.append(video);
      return wrapper;
    }
    wrapper.className='gc-audio-card'+(type==='voice'?' is-voice':'');
    const iconWrap=document.createElement('span');iconWrap.className='gc-audio-icon';
    const icon=document.createElement('i');icon.className='bi '+(type==='voice'?'bi-mic-fill':'bi-music-note-beamed');iconWrap.append(icon);
    const content=document.createElement('div');content.className='gc-audio-content';
    const title=document.createElement('strong');title.textContent=type==='voice'?'Voice note':'Audio';
    const audio=document.createElement('audio');audio.src=message.media_url;audio.controls=true;audio.preload='none';audio.controlsList='nodownload';
    content.append(title,audio);wrapper.append(iconWrap,content);
    return wrapper;
  };
  const addMessage=message=>{
    document.getElementById('chat-empty')?.remove();
    const article=document.createElement('article');
    const own=Number(message.member_id)===memberId;
    article.className='gc-message'+(own?' is-own':'');
    article.dataset.messageId=String(message.id);
    const header=document.createElement('div');header.className='gc-message-meta';
    const name=document.createElement('strong');name.textContent=own?'You':String(message.member_name||'Member');
    const time=document.createElement('time');
    const parsedDate=new Date(String(message.created_at).replace(' ','T'));
    time.textContent=Number.isNaN(parsedDate.getTime())?'':parsedDate.toLocaleString([],{month:'short',day:'numeric',hour:'numeric',minute:'2-digit'});
    header.append(name,time);
    const bubble=document.createElement('div');bubble.className='gc-bubble';
    const media=createMedia(message);
    if(media){const mediaWrap=document.createElement('div');mediaWrap.className='gc-media';mediaWrap.append(media);bubble.append(mediaWrap);}
    const text=String(message.message||'').trim();
    if(text){const body=document.createElement('div');body.className='gc-message-text';appendRichText(body,text);bubble.append(body);}
    article.append(header,bubble);
    list.append(article);
  };
  const updateOnceStatuses=statuses=>{
    for(const entry of statuses||[]){
      if(entry.viewed_at)markOnceConsumed(entry.message_id);
    }
  };
  const loadMessages=async()=>{
    if(document.visibilityState!=='visible')return;
    try{
      const response=await fetch('member_group_chat.php?format=json&after='+cursor,{headers:{Accept:'application/json'},cache:'no-store',credentials:'same-origin'});
      if(!response.ok)throw new Error('Chat refresh failed.');
      const data=await response.json();
      const keepPinned=list.scrollHeight-list.scrollTop-list.clientHeight<140;
      for(const message of data.messages||[]){
        addMessage(message);
        if(Number(message.member_id)!==memberId){
          const description=String(message.message||'').trim()||({image:'Sent a photo',video:'Sent a video',audio:'Sent audio',voice:'Sent a voice note'}[message.media_type]||'Sent a message');
          window.AjiraMessageAlerts?.notify('New group chat message',String(message.member_name||'A member')+': '+description,'member_group_chat.php');
        }
      }
      updateOnceStatuses(data.view_once_statuses);
      cursor=Number(data.next_id)||cursor;
      list.dataset.lastId=String(cursor);
      if(keepPinned)list.scrollTop=list.scrollHeight;
      setStatus('Connected');
    }catch(error){
      setStatus('Connection interrupted — retrying','error');
    }
  };

  document.getElementById('gc-attach-button').addEventListener('click',()=>fileInput.click());
  fileInput.addEventListener('change',()=>{
    const file=fileInput.files?.[0];
    if(!file)return;
    mediaKind.value='file';
    previewName.textContent=file.name+' · '+(file.size/1024/1024).toFixed(1)+' MB';
    preview.hidden=false;
    viewOnce.disabled=false;
    setStatus('Attachment ready');
  });
  document.getElementById('gc-clear-attachment').addEventListener('click',()=>{
    fileInput.value='';
    mediaKind.value='';
    preview.hidden=true;
    viewOnce.checked=false;
    viewOnce.disabled=true;
    setStatus('Connected');
  });
  document.getElementById('gc-viewer-close').addEventListener('click',closeViewer);
  viewer.addEventListener('click',event=>{if(event.target===viewer)closeViewer();});
  document.addEventListener('keydown',event=>{if(event.key==='Escape'&&!viewer.hidden)closeViewer();});
  textarea.addEventListener('input',()=>{
    textarea.style.height='auto';
    textarea.style.height=Math.min(textarea.scrollHeight,140)+'px';
  });
  textarea.addEventListener('keydown',event=>{
    if(event.key==='Enter'&&!event.shiftKey&&!event.isComposing){
      event.preventDefault();
      if(form.requestSubmit)form.requestSubmit();else form.querySelector('button[type="submit"]').click();
    }
  });
  recordButton.addEventListener('click',async()=>{
    if(recorder&&recorder.state==='recording'){
      recorder.stop();
      return;
    }
    if(!navigator.mediaDevices?.getUserMedia||!window.MediaRecorder){
      setStatus('Voice recording is not supported in this browser.','error');
      return;
    }
    try{
      recordingStream=await navigator.mediaDevices.getUserMedia({audio:true});
      recorder=new MediaRecorder(recordingStream);
      const chunks=[];
      recorder.addEventListener('dataavailable',event=>{if(event.data.size)chunks.push(event.data);});
      recorder.addEventListener('stop',()=>{
        window.clearTimeout(recordingTimer);
        window.clearInterval(recordingClock);
        recordingStream?.getTracks().forEach(track=>track.stop());
        recordingStream=null;
        recordingStatus.hidden=true;
        recordButton.classList.remove('is-recording');
        recordButton.innerHTML='<i class="bi bi-mic"></i>';
        recordButton.setAttribute('aria-label','Record a voice note');
        if(!chunks.length){setStatus('No audio was recorded.','error');return;}
        const blob=new Blob(chunks,{type:recorder.mimeType||'audio/webm'});
        const voiceFile=new File([blob],'voice-note.webm',{type:blob.type});
        const transfer=new DataTransfer();transfer.items.add(voiceFile);fileInput.files=transfer.files;
        mediaKind.value='voice';
        previewName.textContent='Voice note · '+(voiceFile.size/1024/1024).toFixed(1)+' MB';
        preview.hidden=false;
        viewOnce.disabled=false;
        setStatus('Voice note ready to send');
      },{once:true});
      recorder.start(250);
      recordingStartedAt=Date.now();
      recordingStatus.hidden=false;
      recordButton.classList.add('is-recording');
      recordButton.innerHTML='<i class="bi bi-stop-fill"></i>';
      recordButton.setAttribute('aria-label','Stop recording');
      const updateTimer=()=>{
        const seconds=Math.floor((Date.now()-recordingStartedAt)/1000);
        recordingStatus.textContent='Recording voice note · '+String(Math.floor(seconds/60)).padStart(2,'0')+':'+String(seconds%60).padStart(2,'0')+' / 03:00';
      };
      updateTimer();
      recordingClock=window.setInterval(updateTimer,1000);
      recordingTimer=window.setTimeout(()=>{if(recorder?.state==='recording')recorder.stop();},180000);
      setStatus('Recording');
    }catch(error){
      recordingStream?.getTracks().forEach(track=>track.stop());
      recordingStream=null;
      setStatus('Microphone access was not available. Check browser permissions.','error');
    }
  });
  form.addEventListener('submit',event=>{
    if(!textarea.value.trim()&&!fileInput.files?.length){
      event.preventDefault();
      textarea.focus();
      setStatus('Write a message or attach media before sending.','error');
    }
  });

  list.querySelectorAll('[data-media-open]').forEach(button=>button.addEventListener('click',()=>showViewer(button.dataset.mediaType,button.dataset.mediaUrl)));
  list.querySelectorAll('[data-once-id]').forEach(button=>button.addEventListener('click',()=>openOnceMedia(button)));
  list.scrollTop=list.scrollHeight;
  window.setInterval(loadMessages,4000);
})();
</script>
<?php include '_footer.php'; ?>
