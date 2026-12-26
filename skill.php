<?php
declare(strict_types=1);
require_once __DIR__.'/config/bootstrap.php';

$tracks=require __DIR__.'/config/skill-tracks.php';
$requestedTrack=$_GET['track']??'';
$trackSlug=is_string($requestedTrack)?$requestedTrack:'';
if(!isset($tracks[$trackSlug])){
  http_response_code(404);
  $pageTitle='Skill track not found';
  include '_head.php';
  ?>
  <main class="skill-page"><section class="skill-content"><h1>Skill track not found</h1><p>That track may have moved. Browse the available skills to find another one.</p><a class="btn btn-forest" href="index.php#skills">Browse skills</a></section></main>
  <?php
  include '_footer.php';
  exit;
}

$track=$tracks[$trackSlug];
$pageTitle=$track['title'].' Skill Track';
$pageDesc=$track['summary'];
$member=null;
if(isMember()){
  $memberQuery=db()->prepare('SELECT id,full_name,email,phone,course_year FROM members WHERE id=? LIMIT 1');
  $memberQuery->execute([(int)$_SESSION['member_id']]);
  $member=$memberQuery->fetch(PDO::FETCH_ASSOC)?:null;
  if(!$member){
    unset($_SESSION['member_id']);
    redirect('member_login.php');
  }
}

$interestTableReady=true;
try{
  db()->query('SELECT id FROM skill_interests LIMIT 0');
}catch(PDOException $error){
  $interestTableReady=false;
  error_log('Skill interests table is unavailable: '.$error->getMessage());
}

if(empty($_SESSION['skill_interest_csrf'])) $_SESSION['skill_interest_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['skill_interest_csrf'];
$notice=$_SESSION['skill_interest_notice']??'';
unset($_SESSION['skill_interest_notice']);
$errors=[];
$formValues=[
  'full_name'=>$member['full_name']??'',
  'email'=>$member['email']??'',
  'phone'=>$member['phone']??'',
  'course_year'=>$member['course_year']??'',
];
$selectedTracks=[$trackSlug];
$consented=false;

if($_SERVER['REQUEST_METHOD']==='POST'){
  $postedCsrf=$_POST['csrf']??null;
  if(!is_string($postedCsrf)||!hash_equals($csrf,$postedCsrf)) $errors[]='Your session expired. Refresh the page and try again.';

  $companyWebsite=$_POST['company_website']??'';
  if(!is_string($companyWebsite)||trim($companyWebsite)!=='') $errors[]='We could not submit this request. Please try again.';

  $postedTracks=$_POST['tracks']??[];
  if(!is_array($postedTracks)){
    $errors[]='Choose at least one skill track.';
  }else{
    $selectedTracks=[];
    foreach($postedTracks as $postedTrack){
      if(!is_string($postedTrack)||!isset($tracks[$postedTrack])){
        $errors[]='Choose only from the available skill tracks.';
        $selectedTracks=[];
        break;
      }
      if(!in_array($postedTrack,$selectedTracks,true)) $selectedTracks[]=$postedTrack;
    }
    if(!$selectedTracks) $errors[]='Choose at least one skill track.';
  }

  if(!$member){
    foreach(array_keys($formValues) as $field){
      $value=$_POST[$field]??'';
      $formValues[$field]=is_string($value)?trim($value):'';
    }
    $nameLength=function_exists('mb_strlen')?mb_strlen($formValues['full_name'],'UTF-8'):strlen($formValues['full_name']);
    $courseLength=function_exists('mb_strlen')?mb_strlen($formValues['course_year'],'UTF-8'):strlen($formValues['course_year']);
    if($nameLength<2||$nameLength>150) $errors[]='Enter your name (2–150 characters).';
    if(!filter_var($formValues['email'],FILTER_VALIDATE_EMAIL)||strlen($formValues['email'])>150) $errors[]='Enter a valid email address.';
    if(!preg_match('/^(?:\+?254|0)?(?:7|1)\d{8}$/',$formValues['phone'])) $errors[]='Enter a valid Kenyan mobile number, such as 0712345678 or 254712345678.';
    if($courseLength>120) $errors[]='Course and year must be no more than 120 characters.';
  }else{
    $formValues=[
      'full_name'=>$member['full_name'],
      'email'=>$member['email'],
      'phone'=>$member['phone'],
      'course_year'=>$member['course_year'],
    ];
  }

  $consented=($_POST['consent']??'')==='1';
  if(!$consented) $errors[]='Please agree to be contacted about the selected skill track(s).';
  if(!$interestTableReady) $errors[]='Interest registration is temporarily unavailable. Please contact the club directly.';

  if(!$errors){
    $inserted=0;
    $duplicates=0;
    $pdo=db();
    try{
      $pdo->beginTransaction();
      $insert=$pdo->prepare('INSERT INTO skill_interests (skill_slug,member_id,full_name,email,phone,course_year,consented_at) VALUES (?,?,?,?,?,?,NOW())');
      foreach($selectedTracks as $selectedSlug){
        try{
          $insert->execute([
            $selectedSlug,
            $member?(int)$member['id']:null,
            $formValues['full_name'],
            strtolower($formValues['email']),
            $formValues['phone'],
            $formValues['course_year']!==''?$formValues['course_year']:null,
          ]);
          $inserted++;
        }catch(PDOException $error){
          if((string)$error->getCode()==='23000'){
            $duplicates++;
            continue;
          }
          throw $error;
        }
      }
      $pdo->commit();
      if($inserted){
        $message='Your interest has been recorded for '.$inserted.' track'.($inserted===1?'':'s').'.';
        if($duplicates) $message.=' Any selected track already on the list was kept as-is.';
        $_SESSION['skill_interest_notice']=$message;
        redirect('skill.php?track='.rawurlencode($trackSlug).'#interest-form');
      }
      if($duplicates){
        $notice='Your selected interest'.(count($selectedTracks)===1?' is':'s are').' already on the list for these contact details. The club can follow up using the existing request.';
      }
    }catch(Throwable $error){
      if($pdo->inTransaction()) $pdo->rollBack();
      error_log('Skill interest submission failed: '.$error->getMessage());
      $errors[]='We could not save your interest right now. Please try again later.';
    }
  }
}

include '_head.php';
?>
<main class="skill-page">
  <section class="skill-hero">
    <div class="skill-hero-inner">
    <a class="skill-back-link" href="index.php#skills"><i class="bi bi-arrow-left"></i> All skill tracks</a>
    <div class="skill-hero-icon"><i class="bi <?=e($track['icon'])?>"></i></div>
    <p class="skill-eyebrow">AJira Digital Club · Skill track</p>
    <h1><?=e($track['title'])?></h1>
    <p><?=e($track['summary'])?></p>
    <div class="skill-hero-meta"><span><i class="bi bi-tools"></i> <?=e($track['tools'])?></span><span><i class="bi bi-trophy"></i> <?=e($track['outcome'])?></span></div>
    </div>
  </section>

  <section class="skill-content">
    <div class="skill-details-grid">
      <article class="skill-info-card">
        <h2>What you can explore</h2>
        <ul class="skill-topic-list"><?php foreach($track['topics'] as $topic): ?><li><i class="bi bi-check2-circle"></i><span><?=e($topic)?></span></li><?php endforeach; ?></ul>
      </article>
      <article class="skill-info-card skill-fit-card">
        <span class="skill-card-label">A good fit if you are</span>
        <p><?=e($track['best_for'])?></p>
        <div class="skill-schedule-note"><i class="bi bi-calendar3"></i><span>Session dates are shared through club announcements. Register your interest and the team can let you know about upcoming sessions.</span></div>
      </article>
    </div>

    <section class="skill-interest-card" id="interest-form">
      <div class="skill-interest-heading">
        <span class="skill-card-label">Take the next step</span>
        <h2>Tell us what you want to learn</h2>
        <p>Choose one or more tracks. The club team will use your details to follow up about relevant sessions.</p>
      </div>
      <?php if($notice): ?><div class="skill-alert skill-alert-success" role="status"><?=e($notice)?></div><?php endif; ?>
      <?php if($errors): ?><div class="skill-alert skill-alert-error" role="alert"><?php foreach($errors as $error): ?><div><?=e($error)?></div><?php endforeach; ?></div><?php endif; ?>
      <?php if(!$interestTableReady): ?><div class="skill-alert skill-alert-error" role="status">Interest registration has not been set up yet. Please contact the club while the administrator applies the database update.</div><?php endif; ?>
      <form method="post" action="skill.php?track=<?=e(rawurlencode($trackSlug))?>#interest-form" class="skill-interest-form">
        <input type="hidden" name="csrf" value="<?=e($csrf)?>">
        <div class="skill-honeypot" aria-hidden="true"><label for="company-website">Company website</label><input type="text" id="company-website" name="company_website" tabindex="-1" autocomplete="off"></div>
        <?php if($member): ?>
          <div class="skill-member-note"><i class="bi bi-person-check"></i><span>Using your member details. Update your profile if any of this information has changed.</span></div>
          <div class="skill-member-details"><strong><?=e($formValues['full_name'])?></strong><span><?=e($formValues['email'])?> · <?=e($formValues['phone'])?></span><span><?=e($formValues['course_year'])?></span></div>
        <?php else: ?>
          <div class="skill-form-fields">
            <div class="skill-field"><label for="full_name">Full name <span>*</span></label><input id="full_name" name="full_name" type="text" maxlength="150" autocomplete="name" required value="<?=e($formValues['full_name'])?>"></div>
            <div class="skill-field"><label for="email">Email address <span>*</span></label><input id="email" name="email" type="email" maxlength="150" autocomplete="email" required value="<?=e($formValues['email'])?>"></div>
            <div class="skill-field"><label for="phone">Mobile number <span>*</span></label><input id="phone" name="phone" type="tel" maxlength="20" autocomplete="tel" required placeholder="0712345678" value="<?=e($formValues['phone'])?>"></div>
            <div class="skill-field"><label for="course_year">Course and year <span class="skill-optional">(optional)</span></label><input id="course_year" name="course_year" type="text" maxlength="120" autocomplete="organization-title" placeholder="e.g. ICT, Year 2" value="<?=e($formValues['course_year'])?>"></div>
          </div>
        <?php endif; ?>
        <fieldset class="skill-track-options">
          <legend>Which tracks interest you? <span>*</span></legend>
          <div class="skill-track-checkboxes">
            <?php foreach($tracks as $slug=>$option): ?>
              <label class="skill-track-option"><input type="checkbox" name="tracks[]" value="<?=e($slug)?>" <?=in_array($slug,$selectedTracks,true)?'checked':''?>><span class="skill-track-option-icon"><i class="bi <?=e($option['icon'])?>"></i></span><span><?=e($option['title'])?></span></label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <label class="skill-consent"><input type="checkbox" name="consent" value="1" required <?=$consented?'checked':''?>><span>I agree that AJira Digital Club may use these details to contact me about my selected track(s). <span class="skill-required">*</span></span></label>
        <button type="submit" class="btn btn-forest skill-submit" <?=$interestTableReady?'':'disabled'?>>Register my interest <i class="bi bi-arrow-right"></i></button>
        <p class="skill-privacy-note">Your details are shared with club administrators for follow-up on your selected interests.</p>
      </form>
    </section>
  </section>
</main>
<?php include '_footer.php'; ?>
