<?php
declare(strict_types=1);
require_once __DIR__.'/../config/bootstrap.php';
requireAdmin();

if(empty($_SESSION['projects_csrf'])) $_SESSION['projects_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['projects_csrf'];
$errors=[];
$databaseError=false;
$storageDir=__DIR__.'/../assets/uploads/projects';
$maxImageSize=8*1024*1024;
$form=['id'=>0,'title'=>'','type'=>'','description'=>'','details'=>'','tools'=>'','image'=>'','video_url'=>'','status'=>'In progress','is_published'=>1,'sort_order'=>0];
$readPost=static function(string $key):string{
  $value=$_POST[$key]??'';
  return is_string($value)?trim($value):'';
};
$managedImage=static function(string $path):bool{
  return preg_match('~\Aassets/uploads/projects/[a-f0-9]{48}\.(jpg|png|webp|gif)\z~D',$path)===1;
};
$validMediaUrl=static function(string $url):bool{
  if(strlen($url)>1000||filter_var($url,FILTER_VALIDATE_URL)===false) return false;
  return strtolower((string)parse_url($url,PHP_URL_SCHEME))==='https';
};
$makeSlug=static function(string $title,int $excludeId):string{
  $ascii=function_exists('iconv')?iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$title):$title;
  $base=strtolower(trim(preg_replace('/[^a-z0-9]+/i','-',is_string($ascii)?$ascii:$title)??'','-'));
  if($base==='') $base='project';
  $base=substr($base,0,180);
  $candidate=$base;
  $suffix=2;
  while(true){
    $query=db()->prepare('SELECT id FROM projects WHERE slug=? AND id<>? LIMIT 1');
    $query->execute([$candidate,$excludeId]);
    if(!$query->fetchColumn()) return $candidate;
    $tail='-'.$suffix++;
    $candidate=substr($base,0,180-strlen($tail)).$tail;
  }
};

if($_SERVER['REQUEST_METHOD']==='POST'){
  $postedCsrf=$_POST['csrf']??null;
  $action=$readPost('action');
  if(!is_string($postedCsrf)||!hash_equals($csrf,$postedCsrf)) $errors[]='Your session expired. Refresh the page and try again.';
  elseif($action==='save'){
    $idInput=$readPost('project_id');
    $projectId=$idInput===''?0:filter_var($idInput,FILTER_VALIDATE_INT);
    $form=[
      'id'=>$projectId===false?0:(int)$projectId,
      'title'=>$readPost('title'),
      'type'=>$readPost('type'),
      'description'=>$readPost('description'),
      'details'=>$readPost('details'),
      'tools'=>$readPost('tools'),
      'image'=>$readPost('image_url'),
      'video_url'=>$readPost('video_url'),
      'status'=>$readPost('status'),
      'is_published'=>isset($_POST['is_published'])?1:0,
      'sort_order'=>$readPost('sort_order'),
    ];
    $titleLength=function_exists('mb_strlen')?mb_strlen($form['title'],'UTF-8'):strlen($form['title']);
    $typeLength=function_exists('mb_strlen')?mb_strlen($form['type'],'UTF-8'):strlen($form['type']);
    $descriptionLength=function_exists('mb_strlen')?mb_strlen($form['description'],'UTF-8'):strlen($form['description']);
    $detailsLength=function_exists('mb_strlen')?mb_strlen($form['details'],'UTF-8'):strlen($form['details']);
    $toolsLength=function_exists('mb_strlen')?mb_strlen($form['tools'],'UTF-8'):strlen($form['tools']);
    $statusLength=function_exists('mb_strlen')?mb_strlen($form['status'],'UTF-8'):strlen($form['status']);
    $sortOrder=filter_var($form['sort_order'],FILTER_VALIDATE_INT);
    if($projectId===false||$projectId<0) $errors[]='Choose a valid project.';
    if($titleLength<2||$titleLength>180) $errors[]='Project title must be between 2 and 180 characters.';
    if($typeLength<2||$typeLength>120) $errors[]='Project type must be between 2 and 120 characters.';
    if($descriptionLength<10||$descriptionLength>5000) $errors[]='Summary must be between 10 and 5,000 characters.';
    if($detailsLength>20000) $errors[]='Project details must be no more than 20,000 characters.';
    if($toolsLength>500) $errors[]='Tools and skills must be no more than 500 characters.';
    if($statusLength<2||$statusLength>80) $errors[]='Status must be between 2 and 80 characters.';
    if($sortOrder===false||$sortOrder<0||$sortOrder>999999) $errors[]='Display order must be a whole number between 0 and 999,999.';
    if($form['image']!==''&&!$validMediaUrl($form['image'])&&!$managedImage($form['image'])) $errors[]='Use an HTTPS image URL or upload a JPG, PNG, GIF, or WebP image.';
    if($form['video_url']!==''&&!$validMediaUrl($form['video_url'])) $errors[]='Video link must be a valid HTTPS URL.';
    $imageUpload=$_FILES['image_file']??null;
    $hasUpload=is_array($imageUpload)&&($imageUpload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
    if($hasUpload){
      $uploadError=$imageUpload['error']??UPLOAD_ERR_NO_FILE;
      if($uploadError!==UPLOAD_ERR_OK) $errors[]=$uploadError===UPLOAD_ERR_INI_SIZE||$uploadError===UPLOAD_ERR_FORM_SIZE?'Image upload exceeds the server upload limit.':'The image could not be uploaded. Please try again.';
      elseif((int)($imageUpload['size']??0)<1||(int)$imageUpload['size']>$maxImageSize) $errors[]='Images must be smaller than 8 MB.';
      elseif(!is_uploaded_file((string)($imageUpload['tmp_name']??''))) $errors[]='The uploaded image could not be verified.';
      else{
        $detector=class_exists('finfo')?new finfo(FILEINFO_MIME_TYPE):null;
        $mime=$detector?$detector->file((string)$imageUpload['tmp_name']):false;
        $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
        if(!is_string($mime)||!isset($allowed[$mime])||@getimagesize((string)$imageUpload['tmp_name'])===false) $errors[]='Upload a valid JPG, PNG, GIF, or WebP image.';
      }
    }
    $newImagePath='';
    if(!$errors&&$hasUpload){
      if(!is_dir($storageDir)&&!mkdir($storageDir,0750,true)&&!is_dir($storageDir)) $errors[]='Could not create the project image folder. Check folder permissions.';
      elseif(!is_writable($storageDir)) $errors[]='The project image folder is not writable by PHP.';
      else{
        $detector=new finfo(FILEINFO_MIME_TYPE);
        $mime=$detector->file((string)$imageUpload['tmp_name']);
        $extension=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'][$mime];
        $storedName=bin2hex(random_bytes(24)).'.'.$extension;
        if(!move_uploaded_file((string)$imageUpload['tmp_name'],$storageDir.'/'.$storedName)) $errors[]='Could not store the image. Check folder permissions.';
        else{
          $newImagePath='assets/uploads/projects/'.$storedName;
          $form['image']=$newImagePath;
        }
      }
    }elseif(!$errors&&$projectId>0&&$form['image']===''){
      try{
        $current=db()->prepare('SELECT image FROM projects WHERE id=?');
        $current->execute([$projectId]);
        $currentImage=$current->fetchColumn();
        if(is_string($currentImage)) $form['image']=$currentImage;
      }catch(Throwable $error){
        error_log('Project image lookup failed: '.$error->getMessage());
        $errors[]='Could not load this project. Check the projects migration and try again.';
      }
    }
    if(!$errors&&$form['image']==='') $errors[]='Add an HTTPS image URL or upload a project image.';

    if(!$errors){
      try{
        $oldImage='';
        if($projectId>0){
          $exists=db()->prepare('SELECT image FROM projects WHERE id=?');
          $exists->execute([$projectId]);
          $oldImage=$exists->fetchColumn();
          if(!is_string($oldImage)) $errors[]='That project could not be found.';
        }
        if(!$errors){
          $slug=$makeSlug($form['title'],$projectId);
          if($projectId>0){
            db()->prepare('UPDATE projects SET title=?,slug=?,type=?,description=?,details=?,tools=?,image=?,video_url=?,status=?,is_published=?,sort_order=? WHERE id=?')
              ->execute([$form['title'],$slug,$form['type'],$form['description'],$form['details']?:null,$form['tools']?:null,$form['image'],$form['video_url']?:null,$form['status'],(int)$form['is_published'],(int)$sortOrder,$projectId]);
          }else{
            db()->prepare('INSERT INTO projects(title,slug,type,description,details,tools,image,video_url,status,is_published,sort_order) VALUES(?,?,?,?,?,?,?,?,?,?,?)')
              ->execute([$form['title'],$slug,$form['type'],$form['description'],$form['details']?:null,$form['tools']?:null,$form['image'],$form['video_url']?:null,$form['status'],(int)$form['is_published'],(int)$sortOrder]);
          }
          if(is_string($oldImage)&&$oldImage!==$form['image']&&$managedImage($oldImage)&&is_file(__DIR__.'/../'.$oldImage)&&!unlink(__DIR__.'/../'.$oldImage)) error_log('Project image: could not remove replaced image '.$oldImage);
          redirect('projects.php');
        }
      }catch(Throwable $error){
        if($newImagePath!==''&&is_file(__DIR__.'/../'.$newImagePath)&&!unlink(__DIR__.'/../'.$newImagePath)) error_log('Project image: could not remove upload after save failure '.$newImagePath);
        error_log('Project save failed: '.$error->getMessage());
        $errors[]='The project could not be saved. Check the projects migration and try again.';
      }
      if($errors&&$newImagePath!==''&&is_file(__DIR__.'/../'.$newImagePath)&&!unlink(__DIR__.'/../'.$newImagePath)) error_log('Project image: could not remove unreferenced upload '.$newImagePath);
    }
  }elseif($action==='delete'){
    $projectId=filter_var($readPost('project_id'),FILTER_VALIDATE_INT);
    if(!$projectId||$projectId<1) $errors[]='Choose a valid project.';
    if(!$errors){
      try{
        $query=db()->prepare('SELECT image FROM projects WHERE id=?');
        $query->execute([$projectId]);
        $image=$query->fetchColumn();
        if(!is_string($image)) $errors[]='That project could not be found.';
        else{
          db()->prepare('DELETE FROM projects WHERE id=?')->execute([$projectId]);
          if($managedImage($image)&&is_file(__DIR__.'/../'.$image)&&!unlink(__DIR__.'/../'.$image)) error_log('Project image: could not remove deleted project image '.$image);
          redirect('projects.php');
        }
      }catch(Throwable $error){
        error_log('Project delete failed: '.$error->getMessage());
        $errors[]='The project could not be deleted. Please try again.';
      }
    }
  }else $errors[]='Choose a valid project action.';
}

try{
  $projects=db()->query('SELECT id,title,slug,type,status,is_published,sort_order,image FROM projects ORDER BY sort_order,id')->fetchAll();
}catch(Throwable $error){
  error_log('Project list could not be loaded: '.$error->getMessage());
  http_response_code(500);
  $databaseError=true;
  $projects=[];
}

if($_SERVER['REQUEST_METHOD']!=='POST'&&isset($_GET['edit'])&&!$databaseError){
  $editId=filter_var($_GET['edit'],FILTER_VALIDATE_INT);
  if(!$editId||$editId<1) $errors[]='Choose a valid project.';
  else{
    $query=db()->prepare('SELECT id,title,type,description,details,tools,image,video_url,status,is_published,sort_order FROM projects WHERE id=?');
    $query->execute([$editId]);
    $project=$query->fetch();
    if($project) $form=$project;
    else $errors[]='That project could not be found.';
  }
}

$pageTitle='Projects'; $activePage='projects'; include '_layout.php';
?>
<?php if($errors): ?>
<div role="alert" style="padding:.8rem 1rem;margin-bottom:1rem;border:1px solid rgba(192,57,43,.16);border-radius:var(--r);background:rgba(192,57,43,.05);color:var(--red);font-size:.84rem">
  <?php foreach($errors as $error): ?><div><?=e($error)?></div><?php endforeach; ?>
</div>
<?php endif; ?>
<?php if($databaseError): ?>
<div class="ac" style="padding:1rem;color:var(--body)">The project editor needs the <code>migration_projects.sql</code> database migration. Apply it, then reload this page.</div>
<?php else: ?>
<div class="ac" id="project-editor" style="margin-bottom:1.1rem">
  <div class="ach">
    <div class="act"><?=$form['id']?'Edit Project':'Add Project'?></div>
    <?php if($form['id']): ?><a href="projects.php" class="btn btn-outline btn-sm">Cancel editing</a><?php endif; ?>
  </div>
  <div style="padding:1rem 1.1rem">
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?=e($csrf)?>">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="project_id" value="<?=(int)$form['id']?>">
      <div class="project-admin-form-grid" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.8rem;margin-bottom:.8rem">
        <div><label class="f-label" for="project-title">Project name *</label><input id="project-title" name="title" class="ai" style="width:100%" maxlength="180" required value="<?=e((string)$form['title'])?>"></div>
        <div><label class="f-label" for="project-type">Type / category *</label><input id="project-type" name="type" class="ai" style="width:100%" maxlength="120" required value="<?=e((string)$form['type'])?>" placeholder="e.g. Digital learning"></div>
        <div><label class="f-label" for="project-status">Status *</label><input id="project-status" name="status" class="ai" style="width:100%" maxlength="80" required value="<?=e((string)$form['status'])?>" placeholder="e.g. In progress"></div>
        <div><label class="f-label" for="project-order">Display order</label><input id="project-order" name="sort_order" type="number" min="0" max="999999" class="ai" style="width:100%" value="<?=e((string)$form['sort_order'])?>"></div>
        <div style="grid-column:1/-1"><label class="f-label" for="project-description">Short summary *</label><textarea id="project-description" name="description" class="ai" style="width:100%;resize:vertical" rows="3" maxlength="5000" required><?=e((string)$form['description'])?></textarea></div>
        <div style="grid-column:1/-1"><label class="f-label" for="project-details">Full project details</label><textarea id="project-details" name="details" class="ai" style="width:100%;resize:vertical" rows="6" maxlength="20000" placeholder="Goals, who it helps, progress, outcomes, and how to get involved"><?=e((string)$form['details'])?></textarea></div>
        <div><label class="f-label" for="project-tools">Tools and skills</label><input id="project-tools" name="tools" class="ai" style="width:100%" maxlength="500" value="<?=e((string)$form['tools'])?>" placeholder="e.g. PHP · UX research"></div>
        <div><label class="f-label" for="project-video">Video link</label><input id="project-video" type="url" name="video_url" class="ai" style="width:100%" maxlength="1000" value="<?=e((string)($form['video_url']??''))?>" placeholder="https://youtu.be/..."><small style="display:block;margin-top:.25rem;color:var(--dim);font-size:.67rem">HTTPS links, including YouTube and Vimeo.</small></div>
        <div><label class="f-label" for="project-image-url">Image URL</label><input id="project-image-url" type="text" name="image_url" class="ai" style="width:100%" maxlength="1000" value="<?=e(str_starts_with((string)$form['image'],'https://')?(string)$form['image']:'')?>" placeholder="https://..."><small style="display:block;margin-top:.25rem;color:var(--dim);font-size:.67rem">Use an HTTPS image URL or choose an upload below.</small></div>
        <div><label class="f-label" for="project-image-file">Upload image</label><input id="project-image-file" type="file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif" class="ai" style="width:100%"><small style="display:block;margin-top:.25rem;color:var(--dim);font-size:.67rem">JPG, PNG, GIF, or WebP · maximum 8 MB. Upload replaces the image URL.</small></div>
      </div>
      <?php if(!empty($form['image'])): ?><p style="font-size:.75rem;color:var(--muted);margin-bottom:.75rem">Current image: <a href="../<?=e((string)$form['image'])?>" target="_blank" rel="noopener noreferrer">Preview image</a></p><?php endif; ?>
      <label style="display:flex;align-items:center;gap:.45rem;font-size:.78rem;color:var(--body);margin-bottom:.9rem"><input type="checkbox" name="is_published" value="1" <?=((int)$form['is_published']===1)?'checked':''?>> Show this project on the public website</label>
      <button type="submit" class="btn btn-forest btn-sm"><i class="bi bi-save"></i> <?=$form['id']?'Save Changes':'Add Project'?></button>
    </form>
  </div>
</div>

<div class="ac">
  <div class="ach"><div class="act">Projects</div><div style="font-size:.72rem;color:var(--muted)"><?=count($projects)?> total · published projects appear on the public Projects page</div></div>
  <div style="overflow-x:auto">
    <table class="at">
      <thead><tr><th>Project</th><th>Type</th><th>Status</th><th>Visibility</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if(!$projects): ?><tr><td colspan="5" style="padding:2rem;text-align:center;color:var(--muted)">No projects yet. Add the first one using the form above.</td></tr>
        <?php else: foreach($projects as $project): ?>
        <tr>
          <td><strong style="color:var(--ink)"><?=e($project['title'])?></strong></td>
          <td><?=e($project['type'])?></td><td><?=e($project['status'])?></td>
          <td><span class="badge <?=$project['is_published']?'b-green':'b-stone'?>"><?=$project['is_published']?'Published':'Draft'?></span></td>
          <td><div style="display:flex;gap:.35rem">
            <a href="projects.php?edit=<?=(int)$project['id']?>#project-editor" class="btn btn-outline btn-sm" aria-label="Edit <?=e($project['title'])?>"><i class="bi bi-pencil"></i> Edit</a>
            <?php if($project['is_published']): ?><a href="../project.php?slug=<?=e($project['slug'])?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm" aria-label="View <?=e($project['title'])?>"><i class="bi bi-box-arrow-up-right"></i></a><?php endif; ?>
            <form method="POST" onsubmit="return confirm('Delete this project from the public site?')">
              <input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="project_id" value="<?=(int)$project['id']?>">
              <button type="submit" class="btn btn-outline btn-sm" style="color:var(--red)" aria-label="Delete <?=e($project['title'])?>"><i class="bi bi-trash"></i></button>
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
