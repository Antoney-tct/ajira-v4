<?php
declare(strict_types=1);
require_once __DIR__.'/config/bootstrap.php';

$slugInput=$_GET['slug']??'';
$slug=is_string($slugInput)?trim($slugInput):'';
$project=null;
$databaseAvailable=true;
try{
  if($slug!==''){
    $statement=db()->prepare('SELECT title,slug,type,description,details,tools,image,video_url,status FROM projects WHERE slug=? AND is_published=1 LIMIT 1');
    $statement->execute([$slug]);
    $project=$statement->fetch()?:null;
  }
}catch(Throwable $error){
  error_log('Public project detail: unable to load project: '.$error->getMessage());
  $databaseAvailable=false;
}
if(!$databaseAvailable&&$slug!==''){
  $slugForTitle=static function(string $title):string{
    $ascii=function_exists('iconv')?iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$title):$title;
    $value=strtolower(trim(preg_replace('/[^a-z0-9]+/i','-',is_string($ascii)?$ascii:$title)??'','-'));
    return $value!==''?$value:'project';
  };
  foreach(require __DIR__.'/config/project-showcase.php' as $fallbackProject){
    if($slugForTitle((string)$fallbackProject['title'])===$slug){
      $project=$fallbackProject;
      $project['details']='';
      $project['video_url']='';
      break;
    }
  }
}
if(!$project){
  http_response_code(404);
  $pageTitle='Project not found';
  include '_head.php';
  ?>
  <main class="project-detail-page">
    <div class="wrap project-not-found">
      <span class="project-detail-icon"><i class="bi bi-search" aria-hidden="true"></i></span>
      <h1>We couldn’t find that project.</h1>
      <p>It may have moved, or it may no longer be published.</p>
      <a href="projects.php" class="btn btn-forest">Browse all projects <i class="bi bi-arrow-right"></i></a>
    </div>
  </main>
  <?php include '_footer.php'; ?>
  <?php exit; ?>
<?php
}

$videoUrl=(string)($project['video_url']??'');
if($videoUrl!==''&&(filter_var($videoUrl,FILTER_VALIDATE_URL)===false||strtolower((string)parse_url($videoUrl,PHP_URL_SCHEME))!=='https')) $videoUrl='';
$videoEmbed='';
if($videoUrl!==''){
  $videoParts=parse_url($videoUrl);
  $videoHost=strtolower((string)($videoParts['host']??''));
  $videoPath=(string)($videoParts['path']??'');
  $videoId='';
  if(in_array($videoHost,['youtube.com','www.youtube.com','m.youtube.com'],true)){
    parse_str((string)($videoParts['query']??''),$videoQuery);
    if(preg_match('~\A/(?:embed|shorts|live)/([A-Za-z0-9_-]{11})/?\z~D',$videoPath,$matches)) $videoId=$matches[1];
    elseif(isset($videoQuery['v'])&&is_string($videoQuery['v'])&&preg_match('/\A[A-Za-z0-9_-]{11}\z/D',$videoQuery['v'])) $videoId=$videoQuery['v'];
    if($videoId!=='') $videoEmbed='https://www.youtube-nocookie.com/embed/'.$videoId;
  }elseif(in_array($videoHost,['youtu.be','www.youtu.be'],true)&&preg_match('~\A/([A-Za-z0-9_-]{11})/?\z~D',$videoPath,$matches)){
    $videoEmbed='https://www.youtube-nocookie.com/embed/'.$matches[1];
  }elseif(in_array($videoHost,['vimeo.com','www.vimeo.com','player.vimeo.com'],true)&&preg_match('~(?:\A/|/)([0-9]{6,12})/?\z~D',$videoPath,$matches)){
    $videoEmbed='https://player.vimeo.com/video/'.$matches[1];
  }
}
$pageTitle=(string)$project['title'];
include '_head.php';
?>
<main class="project-detail-page">
  <div class="wrap">
    <nav class="breadcrumb" aria-label="Breadcrumb"><ol><li><a href="index.php"><i class="bi bi-house-door-fill" aria-hidden="true"></i>Home</a></li><li class="breadcrumb-separator" aria-hidden="true"><i class="bi bi-chevron-right"></i></li><li><a href="projects.php">Projects</a></li><li class="breadcrumb-separator" aria-hidden="true"><i class="bi bi-chevron-right"></i></li><li aria-current="page"><?=e((string)$project['title'])?></li></ol></nav>

    <article class="project-detail">
      <div class="project-detail-hero">
        <img src="<?=e((string)$project['image'])?>" alt="<?=e((string)$project['title'])?>" fetchpriority="high">
        <div class="project-detail-hero-overlay"></div>
        <div class="project-detail-hero-content">
          <a href="projects.php" class="project-back-link"><i class="bi bi-arrow-left"></i> All projects</a>
          <div class="project-detail-meta"><span><?=e((string)$project['type'])?></span><span><?=e((string)$project['status'])?></span></div>
          <h1><?=e((string)$project['title'])?></h1>
          <p><?=e((string)$project['description'])?></p>
        </div>
      </div>

      <div class="project-detail-content">
        <section class="project-detail-copy" aria-labelledby="project-overview">
          <div class="label">Project overview</div>
          <h2 id="project-overview">The idea and the work behind it</h2>
          <div class="project-detail-description"><?=nl2br(e((string)(($project['details']??'')?:$project['description'])))?></div>
          <?php if(!empty($project['tools'])): ?>
          <div class="project-detail-tools"><i class="bi bi-tools" aria-hidden="true"></i><div><strong>Tools and skills</strong><p><?=e((string)$project['tools'])?></p></div></div>
          <?php endif; ?>
          <?php if($videoUrl!==''): ?>
          <section class="project-video" aria-labelledby="project-video-heading">
            <div class="label">Project media</div>
            <h2 id="project-video-heading">Watch the project</h2>
            <?php if($videoEmbed!==''): ?>
            <div class="project-video-frame">
              <iframe src="<?=e($videoEmbed)?>" title="<?=e((string)$project['title'])?> project video" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
            </div>
            <?php else: ?>
            <a class="project-video-link" href="<?=e($videoUrl)?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-play-circle" aria-hidden="true"></i> Open project video <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
            <?php endif; ?>
          </section>
          <?php endif; ?>
        </section>

        <aside class="project-detail-aside">
          <div class="project-fact"><span>Status</span><strong><?=e((string)$project['status'])?></strong></div>
          <div class="project-fact"><span>Project type</span><strong><?=e((string)$project['type'])?></strong></div>
          <div class="project-contact-card">
            <span class="project-detail-icon"><i class="bi bi-people" aria-hidden="true"></i></span>
            <h2>Want to get involved?</h2>
            <p>Contact the club team to learn more about this project or ask how you can contribute.</p>
            <a href="contact.php" class="btn btn-forest">Talk to the team <i class="bi bi-arrow-right"></i></a>
          </div>
        </aside>
      </div>
    </article>
  </div>
</main>
<?php include '_footer.php'; ?>
