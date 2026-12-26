<?php
declare(strict_types=1);
require_once __DIR__.'/config/bootstrap.php';

$pageTitle='Our Team';
$teamLoadError=false;
try{
  $profiles=db()->query("SELECT * FROM team_profiles ORDER BY is_patron DESC, CASE campus WHEN 'All campuses' THEN 0 WHEN 'Ruiru (TRC)' THEN 1 ELSE 2 END, sort_order, id")->fetchAll();
}catch(PDOException $e){
  error_log('Team profiles could not be loaded: '.$e->getMessage());
  http_response_code(500);
  $teamLoadError=true;
  $profiles=[];
}

$campuses=['Ruiru (TRC)'=>[],'Mangu Campus'=>[]];
$patron=null;
foreach($profiles as $profile){
  if((int)$profile['is_patron']===1) $patron=$profile;
  elseif(isset($campuses[$profile['campus']])) $campuses[$profile['campus']][]=$profile;
}

function teamInitials(string $name):string{
  $parts=preg_split('/\s+/',trim($name));
  return strtoupper(substr($parts[0]??'',0,1).substr($parts[count($parts)-1]??'',0,1));
}

function teamProfilePhoto(string $photo):string{
  if(filter_var($photo,FILTER_VALIDATE_URL)!==false&&strtolower((string)parse_url($photo,PHP_URL_SCHEME))==='https') return $photo;
  if(preg_match('~^(?:Photos|assets/images)/[A-Za-z0-9._/-]+$~D',$photo)&&!str_contains($photo,'..')&&is_file(__DIR__.'/'.$photo)) return $photo;
  return '';
}

include '_head.php';
?>
<div class="page-hero">
  <div class="wrap page-hero-inner">
    <div class="pg-label"><i class="bi bi-people-fill"></i> One club · two campuses</div>
    <h1>Meet the <em>people behind it</em></h1>
    <p>Student leaders at Ruiru (TRC) and Mangu working together to grow the AJira Digital Club community.</p>
    <div class="team-campus-tags"><span><i class="bi bi-geo-alt-fill"></i> Ruiru (TRC)</span><span><i class="bi bi-geo-alt-fill"></i> Mangu Campus</span></div>
  </div>
</div>

<section class="team-page">
  <div class="wrap">
    <?php if($teamLoadError): ?>
    <p role="alert" style="padding:1rem;border:1px solid var(--border);border-radius:var(--r-lg);background:white;color:var(--muted)">Team profiles are temporarily unavailable. Please try again later.</p>
    <?php else: ?>
    <?php if($patron): ?>
    <div class="team-intro reveal">
      <div><div class="label">Shared guidance</div><h2 class="t-lg">Meet our <em>patron</em></h2></div>
      <p>Supporting the club’s student leaders and community across both campuses.</p>
    </div>
    <article class="team-patron-card reveal">
      <div class="team-patron-photo">
        <?php $patronPhoto=teamProfilePhoto((string)$patron['photo']); ?>
        <?php if($patronPhoto): ?><img src="<?=e($patronPhoto)?>" alt="<?=e($patron['name'])?>" loading="lazy"><?php else: ?><span class="team-patron-initials"><?=e(teamInitials($patron['name']))?></span><?php endif; ?>
        <?php if((int)$patron['is_placeholder']===1): ?><span>Placeholder profile</span><?php endif; ?>
      </div>
      <div class="team-patron-copy">
        <div class="label">Club patron · All campuses</div>
        <h3><?=e($patron['name'])?></h3>
        <div class="team-patron-role"><?=e($patron['role'])?><?php if($patron['course_year']!==''): ?> <span>·</span> <?=e($patron['course_year'])?><?php endif; ?></div>
        <p><?=e($patron['bio'])?></p>
      </div>
      <i class="bi bi-stars team-patron-spark" aria-hidden="true"></i>
    </article>
    <?php endif; ?>

    <?php foreach($campuses as $campus=>$members): if(!$members) continue; ?>
    <?php $campusId=strtolower(str_replace([' ','(',')'],'-',$campus)); ?>
    <section class="team-campus-section" aria-labelledby="campus-<?=e($campusId)?>">
      <div class="team-campus-heading reveal">
        <div><div class="label">Executive team</div><h2 id="campus-<?=e($campusId)?>"><?=e($campus)?></h2></div>
        <span><?=count($members)?> leaders</span>
      </div>
      <div class="team-member-grid">
        <?php foreach($members as $i=>$member): $photo=teamProfilePhoto((string)$member['photo']); ?>
        <article class="team-member-card reveal" style="transition-delay:<?=$i*.05?>s">
          <div class="team-member-top">
            <div class="team-member-avatar">
              <?php if($photo): ?><img src="<?=e($photo)?>" alt="<?=e($member['name'])?>" loading="lazy">
              <?php else: ?><span><?=e(teamInitials($member['name']))?></span><?php endif; ?>
            </div>
            <?php if((int)$member['is_placeholder']===1): ?><span class="team-placeholder-tag">Placeholder</span><?php endif; ?>
            <span class="team-member-campus"><?=e($campus)?></span>
          </div>
          <div class="label team-member-role"><?=e($member['role'])?></div>
          <h3><?=e($member['name'])?></h3>
          <div class="team-member-course"><?=e($member['course_year'])?></div>
          <p><?=e($member['bio'])?></p>
        </article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endforeach; ?>
    <?php endif; ?>
    <div class="team-join-banner reveal">
      <div><span class="label">Your turn</span><h2>Want to help shape the club?</h2><p>Get involved, bring your ideas, and grow with students from both campuses.</p></div>
      <a href="contact.php" class="btn btn-gold">Get in touch <i class="bi bi-arrow-up-right"></i></a>
    </div>
  </div>
</section>
<?php include '_footer.php'; ?>
