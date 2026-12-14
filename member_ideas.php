<?php
declare(strict_types=1);
require_once __DIR__.'/config/bootstrap.php';
requireMember();

$memberId=(int)$_SESSION['member_id'];
$memberStatement=db()->prepare('SELECT full_name FROM members WHERE id=? LIMIT 1');
$memberStatement->execute([$memberId]);
$member=$memberStatement->fetch();
if(!$member){unset($_SESSION['member_id']);redirect('member_login.php');}

if(empty($_SESSION['member_ideas_csrf'])) $_SESSION['member_ideas_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['member_ideas_csrf'];
$errors=[];
$titleInput='';
$descriptionInput='';

if($_SERVER['REQUEST_METHOD']==='POST'){
  $postedCsrf=$_POST['csrf']??null;
  $titleInput=$_POST['title']??'';
  $descriptionInput=$_POST['description']??'';
  $title=is_string($titleInput)?trim($titleInput):'';
  $description=is_string($descriptionInput)?trim($descriptionInput):'';
  $titleLength=function_exists('mb_strlen')?mb_strlen($title,'UTF-8'):strlen($title);
  $descriptionLength=function_exists('mb_strlen')?mb_strlen($description,'UTF-8'):strlen($description);
  if(!is_string($postedCsrf)||!hash_equals($csrf,$postedCsrf)) $errors[]='Your session expired. Refresh the page and try again.';
  if($title===''||$titleLength>180) $errors[]='Enter a title of no more than 180 characters.';
  if($description===''||$descriptionLength>5000) $errors[]='Describe your idea in no more than 5,000 characters.';
  if(!$errors){
    db()->prepare('INSERT INTO member_ideas(member_id,title,description) VALUES(?,?,?)')->execute([$memberId,$title,$description]);
    redirect('member_ideas.php?submitted=1');
  }
}

$statement=db()->prepare('SELECT title,description,status,admin_note,created_at,reviewed_at FROM member_ideas WHERE member_id=? ORDER BY created_at DESC,id DESC');
$statement->execute([$memberId]);
$ideas=$statement->fetchAll();
$statusLabels=['pending'=>'Awaiting review','in_review'=>'In review','accepted'=>'Accepted','declined'=>'Not moving forward','implemented'=>'Implemented'];
$pageTitle='Share an Idea'; include '_head.php';
?>
<section class="member-profile-page"><div class="wrap" style="max-width:900px">
  <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap">
    <div><div class="pg-label"><i class="bi bi-lightbulb"></i> Member community</div><h1 style="font-family:var(--font-display);font-weight:300;font-size:2rem;margin:.35rem 0 0">Share an <em>idea</em></h1><p style="color:var(--muted);font-size:.86rem;margin:.45rem 0 0">Submit an idea for the club. Admins review ideas separately from contact messages.</p></div>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap"><a class="btn btn-outline btn-sm" href="member_group_chat.php"><i class="bi bi-chat-square-text"></i> Group chat</a><a class="btn btn-outline btn-sm" href="member_profile.php"><i class="bi bi-person-circle"></i> My profile</a></div>
  </div>
  <?php if(isset($_GET['submitted'])): ?><div role="status" style="background:#edf6ef;border:1px solid #dce9e0;padding:.8rem 1rem;border-radius:var(--r);margin-bottom:1rem;color:var(--forest);font-size:.84rem;font-weight:600">Your idea has been sent to the admin team for review.</div><?php endif; ?>
  <?php if($errors): ?><div role="alert" style="background:rgba(192,57,43,.06);padding:.8rem 1rem;border-radius:var(--r);margin-bottom:1rem;color:var(--red);font-size:.84rem"><?php foreach($errors as $error): ?><div><?=e($error)?></div><?php endforeach; ?></div><?php endif; ?>
  <section class="card" style="padding:1.2rem;margin-bottom:1.25rem">
    <h2 style="font-family:var(--font-display);font-size:1.15rem;font-weight:400;margin:0 0 .8rem;color:var(--ink)">Propose something for AJira</h2>
    <form method="POST" style="display:grid;gap:.7rem">
      <input type="hidden" name="csrf" value="<?=e($csrf)?>">
      <div><label for="idea-title" class="f-label">Idea title</label><input id="idea-title" class="f-input" name="title" maxlength="180" required value="<?=e(is_string($titleInput)?$titleInput:'')?>" placeholder="e.g. Monthly design critique meetup"></div>
      <div><label for="idea-description" class="f-label">Description</label><textarea id="idea-description" class="f-input" name="description" rows="5" maxlength="5000" required placeholder="What should we do, and how would it benefit members?"><?=e(is_string($descriptionInput)?$descriptionInput:'')?></textarea></div>
      <button class="btn btn-forest btn-sm" type="submit" style="justify-self:start"><i class="bi bi-send"></i> Submit idea</button>
    </form>
  </section>
  <section>
    <h2 style="font-family:var(--font-display);font-size:1.2rem;font-weight:400;color:var(--ink);margin:0 0 .75rem">Your ideas</h2>
    <?php if(!$ideas): ?><div class="card" style="padding:1.1rem;color:var(--muted);font-size:.84rem">Your submitted ideas and their review updates will appear here.</div>
    <?php else: foreach($ideas as $idea): ?>
    <article class="card" style="padding:1rem 1.1rem;margin-bottom:.75rem">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.75rem;flex-wrap:wrap">
        <h3 style="font-family:var(--font-display);font-size:1.05rem;font-weight:500;color:var(--ink);margin:0"><?=e($idea['title'])?></h3>
        <span style="display:inline-flex;padding:.28rem .62rem;border-radius:999px;background:<?=$idea['status']==='accepted'||$idea['status']==='implemented'?'#edf6ef':($idea['status']==='declined'?'#fbefee':'#f5f4e8')?>;color:<?=$idea['status']==='declined'?'var(--red)':'var(--forest)'?>;font-size:.68rem;font-weight:700"><?=e($statusLabels[$idea['status']]??'Awaiting review')?></span>
      </div>
      <p style="font-size:.84rem;line-height:1.65;color:var(--body);white-space:pre-wrap;margin:.55rem 0"><?=e($idea['description'])?></p>
      <time style="font-size:.68rem;color:var(--dim)">Submitted <?=e(date('M j, Y',strtotime($idea['created_at'])))?></time>
      <?php if(!empty($idea['admin_note'])): ?><div style="margin-top:.7rem;padding:.7rem .8rem;border-radius:8px;background:var(--warm-grey)"><strong style="font-size:.72rem;color:var(--forest)">Admin update</strong><p style="font-size:.82rem;line-height:1.55;color:var(--body);white-space:pre-wrap;margin:.25rem 0 0"><?=e($idea['admin_note'])?></p></div><?php endif; ?>
    </article>
    <?php endforeach; endif; ?>
  </section>
</div></section>
<?php include '_footer.php'; ?>
