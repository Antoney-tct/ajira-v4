<?php
declare(strict_types=1);
require_once __DIR__.'/../config/bootstrap.php';
requireAdmin();

$campusOptions=['Ruiru (TRC)','Mangu Campus','All campuses'];
if(empty($_SESSION['team_profiles_csrf'])) $_SESSION['team_profiles_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['team_profiles_csrf'];
$errors=[];
$databaseError=false;
$profileForm=['id'=>0,'campus'=>'Ruiru (TRC)','name'=>'','role'=>'','course_year'=>'','photo'=>'','bio'=>'','is_patron'=>0,'is_placeholder'=>0,'sort_order'=>1];

if($_SERVER['REQUEST_METHOD']==='POST'){
  $postedCsrf=$_POST['csrf']??null;
  $action=$_POST['action']??'';
  if(!is_string($postedCsrf)||!hash_equals($csrf,$postedCsrf)) $errors[]='Your session expired. Refresh the page and try again.';

  if($action==='delete'){
    $profileId=filter_var($_POST['profile_id']??null,FILTER_VALIDATE_INT);
    if(!$profileId||$profileId<1) $errors[]='Choose a valid team profile.';
    if(!$errors){
      try{
        $delete=db()->prepare('DELETE FROM team_profiles WHERE id=?');
        $delete->execute([$profileId]);
        if($delete->rowCount()===0) $errors[]='That team profile could not be found.';
        else redirect('team.php');
      }catch(PDOException $e){
        error_log('Team profile delete failed: '.$e->getMessage());
        $errors[]='The profile could not be deleted. Please try again.';
      }
    }
  }elseif($action==='save'){
    $readPost=static function(string $key):string{
      $value=$_POST[$key]??'';
      return is_string($value)?trim($value):'';
    };
    $idInput=$readPost('profile_id');
    $profileId=$idInput===''?0:filter_var($idInput,FILTER_VALIDATE_INT);
    $profileForm=[
      'id'=>$profileId===false?0:(int)$profileId,
      'campus'=>$readPost('campus'),
      'name'=>$readPost('name'),
      'role'=>$readPost('role'),
      'course_year'=>$readPost('course_year'),
      'photo'=>$readPost('photo'),
      'bio'=>$readPost('bio'),
      'is_patron'=>isset($_POST['is_patron'])?1:0,
      'is_placeholder'=>isset($_POST['is_placeholder'])?1:0,
      'sort_order'=>$readPost('sort_order'),
    ];
    $nameLength=function_exists('mb_strlen')?mb_strlen($profileForm['name'],'UTF-8'):strlen($profileForm['name']);
    $roleLength=function_exists('mb_strlen')?mb_strlen($profileForm['role'],'UTF-8'):strlen($profileForm['role']);
    $courseLength=function_exists('mb_strlen')?mb_strlen($profileForm['course_year'],'UTF-8'):strlen($profileForm['course_year']);
    $bioLength=function_exists('mb_strlen')?mb_strlen($profileForm['bio'],'UTF-8'):strlen($profileForm['bio']);
    $photoLength=strlen($profileForm['photo']);
    $sortOrder=filter_var($profileForm['sort_order'],FILTER_VALIDATE_INT);
    $isPatron=(int)$profileForm['is_patron']===1;

    if($profileId===false||$profileId<0) $errors[]='Choose a valid team profile.';
    if($nameLength<2||$nameLength>150) $errors[]='Name must be between 2 and 150 characters.';
    if($roleLength<2||$roleLength>120) $errors[]='Role must be between 2 and 120 characters.';
    if(!in_array($profileForm['campus'],$campusOptions,true)) $errors[]='Choose a valid campus.';
    if($isPatron&&$profileForm['campus']!=='All campuses') $errors[]='Set the patron campus to All campuses.';
    if(!$isPatron&&$profileForm['campus']==='All campuses') $errors[]='Choose Ruiru (TRC) or Mangu Campus for a team leader.';
    if($courseLength>150) $errors[]='Course and year must be no more than 150 characters.';
    if($bioLength>5000) $errors[]='Biography must be no more than 5,000 characters.';
    if($photoLength>1000) $errors[]='Photo location must be no more than 1,000 characters.';
    if($profileForm['photo']!==''){
      $photoUrlValid=filter_var($profileForm['photo'],FILTER_VALIDATE_URL)!==false;
      $photoScheme=strtolower((string)parse_url($profileForm['photo'],PHP_URL_SCHEME));
      $photoPathValid=preg_match('~^(?:Photos|assets/images)/[A-Za-z0-9._/-]+$~D',$profileForm['photo'])===1&&!str_contains($profileForm['photo'],'..');
      if(($photoUrlValid&&$photoScheme!=='https')||(!$photoUrlValid&&!$photoPathValid)) $errors[]='Use an HTTPS image URL or a path inside Photos/ or assets/images/.';
    }
    if($sortOrder===false||$sortOrder<0||$sortOrder>9999) $errors[]='Display order must be a whole number between 0 and 9999.';

    if(!$errors){
      try{
        if($profileId>0){
          $exists=db()->prepare('SELECT id FROM team_profiles WHERE id=?');
          $exists->execute([$profileId]);
          if(!$exists->fetch()) $errors[]='That team profile could not be found.';
          else{
            db()->prepare('UPDATE team_profiles SET campus=?,name=?,role=?,course_year=?,photo=?,bio=?,is_patron=?,is_placeholder=?,sort_order=? WHERE id=?')
              ->execute([$profileForm['campus'],$profileForm['name'],$profileForm['role'],$profileForm['course_year'],$profileForm['photo'],$profileForm['bio'],(int)$profileForm['is_patron'],(int)$profileForm['is_placeholder'],$sortOrder,$profileId]);
          }
        }else{
          db()->prepare('INSERT INTO team_profiles(campus,name,role,course_year,photo,bio,is_patron,is_placeholder,sort_order) VALUES(?,?,?,?,?,?,?,?,?)')
            ->execute([$profileForm['campus'],$profileForm['name'],$profileForm['role'],$profileForm['course_year'],$profileForm['photo'],$profileForm['bio'],(int)$profileForm['is_patron'],(int)$profileForm['is_placeholder'],$sortOrder]);
        }
        if(!$errors) redirect('team.php');
      }catch(PDOException $e){
        error_log('Team profile save failed: '.$e->getMessage());
        $errors[]='The profile could not be saved. Please try again.';
      }
    }
  }else{
    $errors[]='Choose a valid team profile action.';
  }
}

try{
  $profiles=db()->query("SELECT * FROM team_profiles ORDER BY is_patron DESC, CASE campus WHEN 'All campuses' THEN 0 WHEN 'Ruiru (TRC)' THEN 1 ELSE 2 END, sort_order, id")->fetchAll();
}catch(PDOException $e){
  error_log('Team profiles could not be listed: '.$e->getMessage());
  http_response_code(500);
  $databaseError=true;
  $profiles=[];
}

if($_SERVER['REQUEST_METHOD']!=='POST'&&isset($_GET['edit'])){
  $editId=filter_var($_GET['edit'],FILTER_VALIDATE_INT);
  if(!$editId||$editId<1) $errors[]='Choose a valid team profile.';
  else{
    foreach($profiles as $profile){
      if((int)$profile['id']===$editId){
        $profileForm=$profile;
        break;
      }
    }
    if((int)$profileForm['id']!==$editId) $errors[]='That team profile could not be found.';
  }
}

$pageTitle='Team Page'; $activePage='team'; include '_layout.php';
?>
<?php if($errors): ?>
<div role="alert" style="padding:.8rem 1rem;margin-bottom:1rem;border:1px solid rgba(192,57,43,.16);border-radius:var(--r);background:rgba(192,57,43,.05);color:var(--red);font-size:.84rem">
  <?php foreach($errors as $error): ?><div><?=e($error)?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<?php if($databaseError): ?>
<div class="ac" style="padding:1rem;color:var(--body)">The team editor needs the <code>migration_team_profiles.sql</code> database migration. Apply it, then reload this page.</div>
<?php else: ?>
<div class="ac" id="profile-editor" style="margin-bottom:1.1rem">
  <div class="ach">
    <div class="act"><?=$profileForm['id']?'Edit Team Profile':'Add Team Profile'?></div>
    <?php if($profileForm['id']): ?><a href="team.php" class="btn btn-outline btn-sm">Cancel editing</a><?php endif; ?>
  </div>
  <div style="padding:1rem 1.1rem">
    <form method="POST">
      <input type="hidden" name="csrf" value="<?=e($csrf)?>">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="profile_id" value="<?=(int)$profileForm['id']?>">
      <div class="team-admin-form-grid" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.8rem;margin-bottom:.8rem">
        <div><label class="f-label" for="team-name">Name *</label><input id="team-name" name="name" class="ai" style="width:100%" maxlength="150" required value="<?=e((string)$profileForm['name'])?>"></div>
        <div><label class="f-label" for="team-role">Role *</label><input id="team-role" name="role" class="ai" style="width:100%" maxlength="120" required value="<?=e((string)$profileForm['role'])?>"></div>
        <div><label class="f-label" for="team-campus">Campus *</label><select id="team-campus" name="campus" class="ai" style="width:100%"><?php foreach($campusOptions as $campus): ?><option value="<?=e($campus)?>" <?=$profileForm['campus']===$campus?'selected':''?>><?=e($campus)?></option><?php endforeach; ?></select></div>
        <div><label class="f-label" for="team-course">Course & year</label><input id="team-course" name="course_year" class="ai" style="width:100%" maxlength="150" value="<?=e((string)$profileForm['course_year'])?>" placeholder="e.g. BBIT Year 2"></div>
        <div><label class="f-label" for="team-photo">Photo URL or path</label><input id="team-photo" name="photo" class="ai" style="width:100%" maxlength="1000" value="<?=e((string)$profileForm['photo'])?>" placeholder="https://... or Photos/name.jpg"><small style="display:block;margin-top:.25rem;color:var(--dim);font-size:.67rem">Use an HTTPS image link or a file path under Photos/ or assets/images/.</small></div>
        <div><label class="f-label" for="team-order">Display order</label><input id="team-order" name="sort_order" type="number" min="0" max="9999" class="ai" style="width:100%" value="<?=e((string)$profileForm['sort_order'])?>"></div>
        <div style="grid-column:1/-1"><label class="f-label" for="team-bio">Biography *</label><textarea id="team-bio" name="bio" class="ai" style="width:100%;resize:vertical" rows="3" maxlength="5000" required><?=e((string)$profileForm['bio'])?></textarea></div>
      </div>
      <div style="display:flex;flex-wrap:wrap;gap:1rem;margin-bottom:.9rem">
        <label style="display:flex;align-items:center;gap:.45rem;font-size:.78rem;color:var(--body)"><input type="checkbox" name="is_patron" value="1" <?=((int)$profileForm['is_patron']===1)?'checked':''?>> Club patron (All campuses)</label>
        <label style="display:flex;align-items:center;gap:.45rem;font-size:.78rem;color:var(--body)"><input type="checkbox" name="is_placeholder" value="1" <?=((int)$profileForm['is_placeholder']===1)?'checked':''?>> Show placeholder badge</label>
      </div>
      <button type="submit" class="btn btn-forest btn-sm"><i class="bi bi-save"></i> <?=$profileForm['id']?'Save Changes':'Add Profile'?></button>
    </form>
  </div>
</div>

<div class="ac">
  <div class="ach"><div class="act">Published Team Profiles</div><div style="font-size:.72rem;color:var(--muted)"><?=count($profiles)?> profiles · changes appear on the public Team page</div></div>
  <div style="overflow-x:auto">
    <table class="at">
      <thead><tr><th>Name & Role</th><th>Campus</th><th>Display order</th><th>Type</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if(!$profiles): ?><tr><td colspan="5" style="padding:2rem;text-align:center;color:var(--muted)">No team profiles yet. Add one using the form above.</td></tr>
        <?php else: foreach($profiles as $profile): ?>
        <tr>
          <td><strong style="color:var(--ink)"><?=e($profile['name'])?></strong><div style="font-size:.72rem;color:var(--muted)"><?=e($profile['role'])?></div></td>
          <td><?=e($profile['campus'])?></td>
          <td><?=(int)$profile['sort_order']?></td>
          <td><span class="badge <?=$profile['is_patron']?'b-gold':'b-stone'?>"><?=$profile['is_patron']?'Patron':'Leader'?></span></td>
          <td><div style="display:flex;gap:.35rem">
            <a href="team.php?edit=<?=(int)$profile['id']?>#profile-editor" class="btn btn-outline btn-sm" aria-label="Edit <?=e($profile['name'])?>"><i class="bi bi-pencil"></i> Edit</a>
            <form method="POST" onsubmit="return confirm('Remove this profile from the public Team page?')">
              <input type="hidden" name="csrf" value="<?=e($csrf)?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="profile_id" value="<?=(int)$profile['id']?>">
              <button type="submit" class="btn btn-outline btn-sm" style="color:var(--red)" aria-label="Delete <?=e($profile['name'])?>"><i class="bi bi-trash"></i></button>
            </form>
          </div></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php include '_layout_end.php'; ?>
