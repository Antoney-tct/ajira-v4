<?php
declare(strict_types=1);
require_once __DIR__.'/config/bootstrap.php';
$success=false; $errors=[]; $fd=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
  $fn=trim($_POST['full_name']??''); $rn=strtoupper(trim($_POST['reg_number']??''));
  $ph=trim($_POST['phone']??''); $em=strtolower(trim($_POST['email']??'')); $pw=$_POST['password']??'';
  $cy=trim($_POST['course_year']??''); $mt=$_POST['member_type']??'new';
  $fd=compact('fn','rn','ph','em','cy','mt');
  if(strlen($fn)<3) $errors[]='Full name is required.';
  if(strlen($rn)<4) $errors[]='Registration number is required.';
  if(!preg_match('/^(07|01)\d{8}$/',$ph)) $errors[]='Enter a valid phone number (07XX or 01XX).';
  if(!filter_var($em,FILTER_VALIDATE_EMAIL)) $errors[]='Enter a valid email address.';
  if(strlen($cy)<3) $errors[]='Course and year is required.';
  if(strlen($pw)<8) $errors[]='Create a password with at least 8 characters.';
  if(empty($errors)){
    try{
      $ex=db()->prepare('SELECT id,is_active FROM members WHERE reg_number=? LIMIT 1'); $ex->execute([$rn]); $ex=$ex->fetch();
      if($ex&&$ex['is_active']&&$mt==='new') $errors[]='This reg number already has an active membership. Select Renewal.';
      else{
        $hash=password_hash($pw,PASSWORD_DEFAULT);
        if($ex) db()->prepare('UPDATE members SET full_name=?,phone=?,email=?,password_hash=?,course_year=?,member_type=?,is_active=0,registered_at=NOW() WHERE reg_number=?')->execute([$fn,$ph,$em,$hash,$cy,$mt,$rn]);
        else    db()->prepare('INSERT INTO members(full_name,reg_number,phone,email,password_hash,course_year,member_type,is_active) VALUES(?,?,?,?,?,?,?,0)')->execute([$fn,$rn,$ph,$em,$hash,$cy,$mt]);
        $memberLookup=db()->prepare('SELECT id FROM members WHERE reg_number=? LIMIT 1'); $memberLookup->execute([$rn]);
        $memberId=(int)$memberLookup->fetchColumn();
        $_SESSION['member_id']=$memberId;
        memberNotification($memberId,'Registration received','Your account has been submitted for admin review. You will be notified when your membership is verified😊.');
        $success=true;
      }
    }catch(Throwable $e){ error_log($e->getMessage()); $errors[]='Oops!😯 Something went wrong. Please try again.'; }
  }
}
$pageTitle='Join the Club'; include '_head.php';
?>

<section class="join-page">
  <div class="wrap">
    <header class="join-intro">
      <nav class="breadcrumb" aria-label="Breadcrumb"><ol><li><a href="index.php"><i class="bi bi-house-door-fill" aria-hidden="true"></i>Home</a></li><li class="breadcrumb-separator" aria-hidden="true"><i class="bi bi-chevron-right"></i></li><li aria-current="page">Join</li></ol></nav>
      <div class="pg-label"><i class="bi bi-lightning-charge-fill"></i> Membership registration</div>
      <h1>Make room for <em>what’s next.</em></h1>
      <p>Join a community turning digital skills into real opportunities. Create your member profile to get started.</p>
    </header>

  <?php if($success): ?>
  <!-- SUCCESS STATE -->
  <div class="join-success">
    <div style="text-align:center;margin-bottom:2rem">
      <div style="width:72px;height:72px;border-radius:50%;background:var(--warm-grey);border:1.5px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:2rem;margin:0 auto 1.25rem">✅</div>
      <div style="font-family:var(--font-display);font-size:1.75rem;font-weight:300;color:var(--ink);margin-bottom:.5rem">Registration submitted.</div>
      <p style="color:var(--muted);font-size:.9rem;line-height:1.75">Thank you, <strong style="color:var(--ink)"><?=e($fd['fn']??'')?></strong>. Your registration is pending admin review.</p>
    </div>
    <div style="background:var(--warm-grey);border-radius:var(--r-xl);padding:1.4rem;margin-bottom:1.75rem">
      <div style="font-weight:600;font-size:.86rem;color:var(--ink);margin-bottom:.85rem">What happens next:</div>
      <?php foreach(['The admin reviews your registration','Your membership is activated when approved','You can sign in to view your profile status','The admin can renew or deactivate your membership at any time'] as $n=>$step): ?>
      <div style="display:flex;align-items:flex-start;gap:.75rem;margin-bottom:.55rem">
        <div style="width:22px;height:22px;border-radius:50%;background:var(--forest);color:var(--gold);display:flex;align-items:center;justify-content:center;font-size:.66rem;font-weight:700;flex-shrink:0"><?=$n+1?></div>
        <div style="font-size:.83rem;color:var(--body);padding-top:.1rem"><?=$step?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <div style="display:flex;flex-direction:column;gap:.65rem">
      <a href="member_profile.php" class="btn btn-forest btn-full btn-lg"><i class="bi bi-person-circle"></i> Open My Member Profile</a>
      <a href="index.php" class="btn btn-outline btn-full">← Back to Home</a>
    </div>
  </div>

  <?php else: ?>
  <!-- FORM -->

  <div class="join-layout">
    <aside class="join-benefits">
      <div class="join-benefits-label"><i class="bi bi-stars"></i> Your next chapter</div>
      <h2>More than a membership.</h2>
      <p>Learn alongside people building practical skills, projects and a future in the digital economy.</p>
      <div class="join-benefit-list">
        <?php foreach(['Free workshops every semester','Freelancing coaching — first client guaranteed','AJira certificates for CV and LinkedIn','Access to 120+ member network','Priority event access'] as $b): ?>
        <div class="join-benefit"><i class="bi bi-check2-circle" aria-hidden="true"></i><span><?=$b?></span></div>
        <?php endforeach; ?>
      </div>
      <div class="join-benefits-foot"><i class="bi bi-shield-check" aria-hidden="true"></i><span>Student-led. Opportunity-focused. Built for your next step.</span></div>
    </aside>

  <!-- Registration form -->
  <div class="card reveal join-form-card">
    <div class="join-form-heading">
      <div>
        <div class="join-form-kicker">Step 1 <span>of 1</span></div>
        <h2>Let’s get you started</h2>
        <p>Fill in your details to submit your membership for review.</p>
      </div>
      <span class="join-form-icon" aria-hidden="true"><i class="bi bi-person-vcard"></i></span>
    </div>

    <?php if(!empty($errors)): ?>
    <div class="join-form-errors" role="alert">
      <?php foreach($errors as $err): ?><div style="color:var(--red);font-size:.84rem;font-weight:600;margin-bottom:.2rem"><?=e($err)?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST" novalidate id="reg-form">
      <input type="hidden" name="member_type" id="mtField" value="<?=e($fd['mt']??'new')?>">
      <div class="join-form-fields">
        <div style="grid-column:1/-1"><label class="f-label">Full Name *</label><input type="text" name="full_name" class="f-input" placeholder="Jane Wanjiku Kamau" value="<?=e($fd['fn']??'')?>" required></div>
        <div><label class="f-label">Reg Number *</label><input type="text" name="reg_number" class="f-input" placeholder="BCT/2021/003" value="<?=e($fd['rn']??'')?>" style="text-transform:uppercase" required></div>
        <div><label class="f-label">Phone *</label><input type="tel" name="phone" class="f-input" placeholder="07XX XXX XXX" value="<?=e($fd['ph']??'')?>" required></div>
        <div><label class="f-label">Email *</label><input type="email" name="email" class="f-input" placeholder="jane@email.com" value="<?=e($fd['em']??'')?>" required></div>
        <div style="grid-column:1/-1"><label class="f-label">Course & Year *</label><input type="text" name="course_year" class="f-input" placeholder="e.g. BSc. IT — Year 2" value="<?=e($fd['cy']??'')?>" required></div>
        <div style="grid-column:1/-1"><label class="f-label">Create Password *</label><input type="password" name="password" class="f-input" minlength="8" autocomplete="new-password" placeholder="At least 8 characters" required></div>
      </div>

      <button type="submit" class="btn btn-forest btn-full join-submit">Submit Registration <i class="bi bi-arrow-right"></i></button>
    </form>
    <p class="join-form-foot"><i class="bi bi-shield-check" aria-hidden="true"></i> Official Zetech University Club · Your data is safe</p>
  </div>
  </div>
  <?php endif; ?>
  </div>
</section>

<?php include '_footer.php'; ?>
