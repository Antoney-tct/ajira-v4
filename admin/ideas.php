<?php
declare(strict_types=1);
require_once __DIR__.'/../config/bootstrap.php';
requireAdmin();

if(empty($_SESSION['ideas_csrf'])) $_SESSION['ideas_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['ideas_csrf'];
$errors=[];
$statuses=['pending','in_review','accepted','declined','implemented'];
$statusLabels=['pending'=>'Awaiting review','in_review'=>'In review','accepted'=>'Accepted','declined'=>'Not moving forward','implemented'=>'Implemented'];

if($_SERVER['REQUEST_METHOD']==='POST'){
  $postedCsrf=$_POST['csrf']??null;
  $ideaId=filter_var($_POST['idea_id']??null,FILTER_VALIDATE_INT);
  $statusInput=$_POST['status']??'';
  $noteInput=$_POST['admin_note']??'';
  $note=is_string($noteInput)?trim($noteInput):'';
  $noteLength=function_exists('mb_strlen')?mb_strlen($note,'UTF-8'):strlen($note);
  if(!is_string($postedCsrf)||!hash_equals($csrf,$postedCsrf)) $errors[]='Your session expired. Refresh the page and try again.';
  if(!$ideaId||!is_string($statusInput)||!in_array($statusInput,$statuses,true)) $errors[]='Choose a valid idea and review status.';
  if($noteLength>5000) $errors[]='Admin feedback must be no more than 5,000 characters.';
  if(!$errors){
    $check=db()->prepare('SELECT id FROM member_ideas WHERE id=?');
    $check->execute([$ideaId]);
    if(!$check->fetch()) $errors[]='That idea could not be found.';
    else{
      db()->prepare('UPDATE member_ideas SET status=?,admin_note=?,reviewed_by=?,reviewed_at=NOW() WHERE id=?')
        ->execute([$statusInput,$note?:null,(int)$_SESSION['admin_id'],$ideaId]);
      redirect('ideas.php#idea-'.$ideaId);
    }
  }
}

$ideas=db()->query('SELECT i.*,m.full_name AS member_name,m.email AS member_email,a.username AS reviewer_name FROM member_ideas i JOIN members m ON m.id=i.member_id LEFT JOIN admin_users a ON a.id=i.reviewed_by ORDER BY (i.status="pending") DESC,i.created_at DESC,i.id DESC')->fetchAll();
$pageTitle='Member Ideas'; $activePage='ideas'; include '_layout.php';
?>
<div class="ac">
  <div class="ach"><div class="act">Member Ideas</div><div style="font-size:.72rem;color:var(--muted)"><?=count($ideas)?> submissions · separate from contact messages</div></div>
  <div style="padding:1rem;display:grid;gap:1rem">
    <?php if($errors): ?><div role="alert" style="padding:.8rem 1rem;border-radius:var(--r);background:rgba(192,57,43,.07);color:var(--red);font-size:.84rem"><?php foreach($errors as $error): ?><div><?=e($error)?></div><?php endforeach; ?></div><?php endif; ?>
    <?php if(!$ideas): ?><p style="text-align:center;padding:2rem;color:var(--muted)">No member ideas have been submitted yet.</p>
    <?php else: foreach($ideas as $idea): ?>
    <article id="idea-<?=(int)$idea['id']?>" style="border:1px solid var(--border);border-radius:var(--r-lg);overflow:hidden">
      <header style="padding:.9rem 1rem;background:var(--warm-grey);display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap">
        <div><strong style="color:var(--ink)"><?=e($idea['title'])?></strong><div style="font-size:.76rem;color:var(--muted);margin-top:.2rem">By <?=e($idea['member_name'])?> · <a href="mailto:<?=e($idea['member_email'])?>" style="color:var(--sage)"><?=e($idea['member_email'])?></a></div></div>
        <div style="font-size:.7rem;color:var(--dim);white-space:nowrap">Submitted <?=e(date('M j, Y g:i A',strtotime($idea['created_at'])))?></div>
      </header>
      <div style="padding:1rem">
        <p style="font-size:.84rem;line-height:1.65;color:var(--body);white-space:pre-wrap;margin:0 0 .9rem"><?=e($idea['description'])?></p>
        <form method="POST" style="display:grid;grid-template-columns:1fr;align-items:end;gap:.65rem">
          <input type="hidden" name="csrf" value="<?=e($csrf)?>">
          <input type="hidden" name="idea_id" value="<?=(int)$idea['id']?>">
          <div><label for="status-<?=(int)$idea['id']?>" style="display:block;font-size:.72rem;font-weight:600;margin-bottom:.28rem">Review status</label><select class="ai" id="status-<?=(int)$idea['id']?>" name="status" style="width:100%"><?php foreach($statuses as $status): ?><option value="<?=e($status)?>" <?=$idea['status']===$status?'selected':''?>><?=e($statusLabels[$status])?></option><?php endforeach; ?></select></div>
          <div><label for="note-<?=(int)$idea['id']?>" style="display:block;font-size:.72rem;font-weight:600;margin-bottom:.28rem">Feedback for member</label><textarea class="ai" id="note-<?=(int)$idea['id']?>" name="admin_note" rows="2" maxlength="5000" placeholder="Optional update or next steps..." style="width:100%;resize:vertical"><?=e($idea['admin_note']??'')?></textarea></div>
          <button class="btn btn-forest btn-sm" type="submit"><i class="bi bi-save"></i> Save</button>
        </form>
        <?php if(!empty($idea['reviewed_at'])): ?><div style="font-size:.68rem;color:var(--dim);margin-top:.6rem">Updated <?=e(date('M j, Y g:i A',strtotime($idea['reviewed_at'])))?><?=!empty($idea['reviewer_name'])?' by '.e($idea['reviewer_name']):''?></div><?php endif; ?>
      </div>
    </article>
    <?php endforeach; endif; ?>
  </div>
</div>
<?php include '_layout_end.php'; ?>
