<?php
declare(strict_types=1);
require_once __DIR__.'/../config/bootstrap.php';
requireAdmin();

$tracks=require __DIR__.'/../config/skill-tracks.php';
$statuses=['new'=>'New','contacted'=>'Contacted','enrolled'=>'Enrolled','closed'=>'Closed'];
$tableReady=true;
try{
  db()->query('SELECT id FROM skill_interests LIMIT 0');
}catch(PDOException $error){
  $tableReady=false;
  error_log('Skill interests table is unavailable in admin: '.$error->getMessage());
}

if(empty($_SESSION['skill_interests_admin_csrf'])) $_SESSION['skill_interests_admin_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['skill_interests_admin_csrf'];
$filterInput=$_SERVER['REQUEST_METHOD']==='POST'?$_POST:$_GET;
$selectedTrack=$filterInput['track']??'';
$selectedTrack=is_string($selectedTrack)&&isset($tracks[$selectedTrack])?$selectedTrack:'';
$selectedStatus=$filterInput['status_filter']??($filterInput['status']??'');
$selectedStatus=is_string($selectedStatus)&&isset($statuses[$selectedStatus])?$selectedStatus:'';
$search=$filterInput['search']??($filterInput['q']??'');
$search=is_string($search)?trim(substr($search,0,120)):'';
$errors=[];
$notice=$_SESSION['skill_interests_admin_notice']??'';
unset($_SESSION['skill_interests_admin_notice']);
$filterParams=['track'=>$selectedTrack,'status'=>$selectedStatus,'q'=>$search];

if($_SERVER['REQUEST_METHOD']==='POST'){
  $postedCsrf=$_POST['csrf']??null;
  $action=$_POST['action']??'';
  $interestId=filter_var($_POST['interest_id']??null,FILTER_VALIDATE_INT);
  $statusInput=$_POST['status']??'';
  if(!is_string($postedCsrf)||!hash_equals($csrf,$postedCsrf)) $errors[]='Your session expired. Refresh the page and try again.';
  if(!$interestId) $errors[]='Choose a valid skill interest.';
  if(!is_string($action)||!in_array($action,['update','delete'],true)) $errors[]='Choose a valid action.';
  if($action==='update'&&(!is_string($statusInput)||!isset($statuses[$statusInput]))) $errors[]='Choose a valid follow-up status.';
  if(!$tableReady) $errors[]='The skill interest table is not available. Apply the database migration before managing requests.';
  if(!$errors){
    $exists=db()->prepare('SELECT id FROM skill_interests WHERE id=?');
    $exists->execute([$interestId]);
    if(!$exists->fetchColumn()){
      $errors[]='That skill interest could not be found.';
    }elseif($action==='update'){
      db()->prepare('UPDATE skill_interests SET status=? WHERE id=?')->execute([$statusInput,$interestId]);
      $_SESSION['skill_interests_admin_notice']='Follow-up status updated.';
      redirect('skill-interests.php?'.http_build_query($filterParams).'#interest-'.$interestId);
    }else{
      db()->prepare('DELETE FROM skill_interests WHERE id=?')->execute([$interestId]);
      $_SESSION['skill_interests_admin_notice']='Skill interest deleted.';
      redirect('skill-interests.php?'.http_build_query($filterParams));
    }
  }
}

$where=[];
$params=[];
if($selectedTrack!==''){
  $where[]='skill_slug=?';
  $params[]=$selectedTrack;
}
if($selectedStatus!==''){
  $where[]='status=?';
  $params[]=$selectedStatus;
}
if($search!==''){
  $where[]='(full_name LIKE ? OR email LIKE ? OR phone LIKE ? OR course_year LIKE ?)';
  $term='%'.$search.'%';
  array_push($params,$term,$term,$term,$term);
}
$whereSql=$where?' WHERE '.implode(' AND ',$where):'';

if($tableReady&&($_GET['format']??'')==='csv'){
  $export=db()->prepare('SELECT skill_slug,full_name,email,phone,course_year,status,created_at FROM skill_interests'.$whereSql.' ORDER BY created_at DESC,id DESC');
  $export->execute($params);
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="ajira-skill-interests-'.date('Y-m-d').'.csv"');
  $output=fopen('php://output','wb');
  fputcsv($output,['Skill track','Full name','Email','Phone','Course and year','Status','Submitted at'],',','"','');
  while($row=$export->fetch(PDO::FETCH_ASSOC)){
    $values=[
      $tracks[$row['skill_slug']]['title']??$row['skill_slug'],
      $row['full_name'],$row['email'],$row['phone'],$row['course_year']??'',
      $statuses[$row['status']]??$row['status'],$row['created_at'],
    ];
    foreach($values as &$value){
      $value=(string)$value;
      if(preg_match('/^[\t\r\n ]*[=+\-@]/',$value)) $value="'".$value;
    }
    unset($value);
    fputcsv($output,$values,',','"','');
  }
  fclose($output);
  exit;
}

$interestCounts=array_fill_keys(array_keys($tracks),['total'=>0,'new'=>0]);
$totalInterests=0;
$newInterests=0;
$interests=[];
$totalPages=1;
$currentPage=max(1,filter_var($_GET['page']??1,FILTER_VALIDATE_INT)?:1);
if($tableReady){
  $counts=db()->query("SELECT skill_slug,COUNT(*) AS total,SUM(status='new') AS new_count FROM skill_interests GROUP BY skill_slug")->fetchAll(PDO::FETCH_ASSOC);
  foreach($counts as $count){
    if(isset($interestCounts[$count['skill_slug']])){
      $interestCounts[$count['skill_slug']]=['total'=>(int)$count['total'],'new'=>(int)$count['new_count']];
    }
    $totalInterests+=(int)$count['total'];
    $newInterests+=(int)$count['new_count'];
  }
  $countQuery=db()->prepare('SELECT COUNT(*) FROM skill_interests'.$whereSql);
  $countQuery->execute($params);
  $filteredCount=(int)$countQuery->fetchColumn();
  $perPage=25;
  $totalPages=max(1,(int)ceil($filteredCount/$perPage));
  $currentPage=min($currentPage,$totalPages);
  $offset=($currentPage-1)*$perPage;
  $list=db()->prepare('SELECT id,skill_slug,full_name,email,phone,course_year,status,created_at,updated_at FROM skill_interests'.$whereSql.' ORDER BY (status="new") DESC,created_at DESC,id DESC LIMIT '.$perPage.' OFFSET '.$offset);
  $list->execute($params);
  $interests=$list->fetchAll(PDO::FETCH_ASSOC);
}else{
  $filteredCount=0;
}

$exportParams=$filterParams;
$exportParams['format']='csv';
$pageTitle='Skill Interests';
$activePage='skills';
include '_layout.php';
?>
<div class="ac">
  <div class="ach">
    <div class="act">Skill Interests</div>
    <div style="font-size:.72rem;color:var(--muted)"><?=$totalInterests?> registrations · <?=$newInterests?> new</div>
  </div>
  <div style="padding:1rem;display:grid;gap:1rem">
    <?php if($errors): ?><div role="alert" style="padding:.8rem 1rem;border-radius:var(--r);background:rgba(192,57,43,.07);color:var(--red);font-size:.84rem"><?php foreach($errors as $error): ?><div><?=e($error)?></div><?php endforeach; ?></div><?php endif; ?>
    <?php if($notice): ?><div role="status" style="padding:.8rem 1rem;border-radius:var(--r);background:rgba(22,132,81,.08);color:var(--forest);font-size:.84rem"><?=e($notice)?></div><?php endif; ?>
    <?php if(!$tableReady): ?>
      <div style="padding:1rem;border:1px solid rgba(192,57,43,.16);border-radius:var(--r-lg);background:rgba(192,57,43,.05);color:var(--red);font-size:.84rem">Apply <code>migration_skill_interests.sql</code> to enable this page.</div>
    <?php else: ?>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.65rem">
        <?php foreach($tracks as $slug=>$track): ?>
          <a href="skill-interests.php?track=<?=e(rawurlencode($slug))?>" style="display:flex;justify-content:space-between;align-items:center;gap:.6rem;padding:.8rem;border:1px solid var(--border);border-radius:var(--r-lg);background:white;color:var(--ink);text-decoration:none">
            <span style="font-size:.76rem"><i class="bi <?=e($track['icon'])?>" style="color:var(--sage);margin-right:.35rem"></i><?=e($track['title'])?></span>
            <strong style="font-size:.75rem"><?=$interestCounts[$slug]['total']?></strong>
          </a>
        <?php endforeach; ?>
      </div>
      <form method="get" style="display:flex;flex-wrap:wrap;align-items:end;gap:.65rem;padding:.85rem;border:1px solid var(--border);border-radius:var(--r-lg);background:#fff">
        <div><label for="filter-track" style="display:block;margin-bottom:.28rem;font-size:.7rem;font-weight:600">Skill track</label><select class="ai" id="filter-track" name="track"><option value="">All tracks</option><?php foreach($tracks as $slug=>$track): ?><option value="<?=e($slug)?>" <?=$selectedTrack===$slug?'selected':''?>><?=e($track['title'])?></option><?php endforeach; ?></select></div>
        <div><label for="filter-status" style="display:block;margin-bottom:.28rem;font-size:.7rem;font-weight:600">Follow-up status</label><select class="ai" id="filter-status" name="status"><option value="">All statuses</option><?php foreach($statuses as $status=>$label): ?><option value="<?=e($status)?>" <?=$selectedStatus===$status?'selected':''?>><?=e($label)?></option><?php endforeach; ?></select></div>
        <div style="flex:1;min-width:180px"><label for="filter-search" style="display:block;margin-bottom:.28rem;font-size:.7rem;font-weight:600">Search contact details</label><input class="ai" id="filter-search" type="search" name="q" value="<?=e($search)?>" maxlength="120" placeholder="Name, email, phone, or course" style="width:100%"></div>
        <button class="btn btn-forest btn-sm" type="submit"><i class="bi bi-search"></i> Filter</button>
        <a class="btn btn-outline btn-sm" href="skill-interests.php">Clear</a>
        <a class="btn btn-outline btn-sm" href="skill-interests.php?<?=e(http_build_query($exportParams))?>"><i class="bi bi-download"></i> Export CSV</a>
      </form>
      <div style="font-size:.72rem;color:var(--muted)"><?=number_format($filteredCount)?> matching request<?=($filteredCount===1?'':'s')?> · Status updates are for internal follow-up.</div>
      <?php if(!$interests): ?><div style="padding:2rem;text-align:center;color:var(--muted)">No skill interests match these filters.</div>
      <?php else: ?>
        <div style="overflow-x:auto;border:1px solid var(--border);border-radius:var(--r-lg)">
          <table class="at" style="min-width:940px">
            <thead><tr><th>Interested in</th><th>Contact</th><th>Course / year</th><th>Submitted</th><th>Follow-up</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach($interests as $interest): $slug=$interest['skill_slug']; $statusLabel=$statuses[$interest['status']]??$interest['status']; ?>
                <tr id="interest-<?=(int)$interest['id']?>">
                  <td><strong><?=e($tracks[$slug]['title']??$slug)?></strong></td>
                  <td><strong><?=e($interest['full_name'])?></strong><br><a href="mailto:<?=e($interest['email'])?>"><?=e($interest['email'])?></a><br><a href="tel:<?=e($interest['phone'])?>"><?=e($interest['phone'])?></a></td>
                  <td><?=e($interest['course_year']?:'—')?></td>
                  <td><?=e(date('M j, Y',strtotime($interest['created_at'])))?><br><span style="font-size:.67rem;color:var(--dim)"><?=e(date('g:i A',strtotime($interest['created_at'])))?></span></td>
                  <td>
                    <form method="post" style="display:flex;align-items:center;gap:.4rem">
                      <input type="hidden" name="csrf" value="<?=e($csrf)?>">
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="interest_id" value="<?=(int)$interest['id']?>">
                      <input type="hidden" name="track" value="<?=e($selectedTrack)?>">
                      <input type="hidden" name="status_filter" value="<?=e($selectedStatus)?>">
                      <input type="hidden" name="search" value="<?=e($search)?>">
                      <select class="ai" name="status" aria-label="Follow-up status for <?=e($interest['full_name'])?>"><?php foreach($statuses as $status=>$label): ?><option value="<?=e($status)?>" <?=$interest['status']===$status?'selected':''?>><?=e($label)?></option><?php endforeach; ?></select>
                      <button class="btn btn-forest btn-sm" type="submit" aria-label="Save status for <?=e($interest['full_name'])?>"><i class="bi bi-check2"></i></button>
                    </form>
                  </td>
                  <td><form method="post" onsubmit="return confirm('Delete this skill interest? This cannot be undone.')" style="display:inline">
                    <input type="hidden" name="csrf" value="<?=e($csrf)?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="interest_id" value="<?=(int)$interest['id']?>">
                    <input type="hidden" name="track" value="<?=e($selectedTrack)?>">
                    <input type="hidden" name="status_filter" value="<?=e($selectedStatus)?>">
                    <input type="hidden" name="search" value="<?=e($search)?>">
                    <button class="btn btn-outline btn-sm" type="submit" aria-label="Delete interest from <?=e($interest['full_name'])?>"><i class="bi bi-trash"></i></button>
                  </form></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if($totalPages>1): ?>
          <nav aria-label="Interest list pages" style="display:flex;align-items:center;justify-content:center;gap:.65rem">
            <?php if($currentPage>1): ?><a class="btn btn-outline btn-sm" href="skill-interests.php?<?=e(http_build_query(array_merge($filterParams,['page'=>$currentPage-1])))?>">Previous</a><?php endif; ?>
            <span style="font-size:.74rem;color:var(--muted)">Page <?=$currentPage?> of <?=$totalPages?></span>
            <?php if($currentPage<$totalPages): ?><a class="btn btn-outline btn-sm" href="skill-interests.php?<?=e(http_build_query(array_merge($filterParams,['page'=>$currentPage+1])))?>">Next</a><?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
<?php include '_layout_end.php'; ?>
