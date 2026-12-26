<?php
declare(strict_types=1);
require_once __DIR__.'/config/bootstrap.php';

$slugForTitle=static function(string $title):string{
  $ascii=function_exists('iconv')?iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$title):$title;
  $slug=strtolower(trim(preg_replace('/[^a-z0-9]+/i','-',is_string($ascii)?$ascii:$title)??'','-'));
  return $slug!==''?$slug:'project';
};
try{
  $projects=db()->query('SELECT title,slug,type,description,tools,image,status FROM projects WHERE is_published=1 ORDER BY sort_order,id')->fetchAll();
}catch(Throwable $error){
  error_log('Public projects: unable to load project records: '.$error->getMessage());
  $projects=require __DIR__.'/config/project-showcase.php';
}
foreach($projects as &$project){
  $project['slug']=(string)($project['slug']??$slugForTitle((string)$project['title']));
  $project['type']=(string)($project['type']??'Project');
  $project['status']=(string)($project['status']??'In progress');
  $project['description']=(string)($project['description']??'');
  $project['tools']=(string)($project['tools']??'');
  $project['image']=(string)($project['image']??'');
}
unset($project);
$projectTypes=array_values(array_unique(array_column($projects,'type')));
$projectStatuses=array_values(array_unique(array_column($projects,'status')));
sort($projectTypes,SORT_NATURAL|SORT_FLAG_CASE);
sort($projectStatuses,SORT_NATURAL|SORT_FLAG_CASE);
$pageTitle='Projects'; include '_head.php';
?>
<div class="page-hero">
  <div class="wrap page-hero-inner">
    <div class="pg-label"><i class="bi bi-kanban"></i> Work by the club</div>
    <h1>Ideas into <em>projects</em></h1>
    <p>Explore the ideas, collaborations, and community work our members are bringing to life.</p>
  </div>
</div>
<main>
  <section class="projects-page" aria-labelledby="projects-heading">
    <div class="wrap">
      <header class="projects-intro">
        <div>
          <div class="label">Selected work</div>
          <h2 class="t-lg" id="projects-heading">Made with curiosity.<br><em>Built to make a difference.</em></h2>
        </div>
        <p>From digital products to campus initiatives, each project is an opportunity to learn by doing and create something useful together.</p>
      </header>

      <div class="project-filters" aria-label="Filter projects">
        <label class="project-search">
          <i class="bi bi-search" aria-hidden="true"></i>
          <span class="sr-only">Search projects</span>
          <input type="search" id="project-search" placeholder="Search projects" autocomplete="off">
        </label>
        <label class="project-select">
          <span>Project type</span>
          <select id="project-type-filter">
            <option value="">All types</option>
            <?php foreach($projectTypes as $type): ?>
            <option value="<?=e(strtolower($type))?>"><?=e($type)?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="project-select">
          <span>Status</span>
          <select id="project-status-filter">
            <option value="">All statuses</option>
            <?php foreach($projectStatuses as $status): ?>
            <option value="<?=e(strtolower($status))?>"><?=e($status)?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <button class="project-reset" id="project-reset" type="button"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Clear</button>
      </div>

      <div class="project-results" aria-live="polite" aria-atomic="true">
        <span id="project-result-count"><?=count($projects)?> <?=count($projects)===1?'project':'projects'?></span>
        <span>Choose a project to see what the team is working on.</span>
      </div>

      <div class="projects-grid" id="projects-grid">
        <?php foreach($projects as $i=>$project): ?>
        <article class="project-card reveal"
          data-project-card
          data-project-type="<?=e(strtolower($project['type']))?>"
          data-project-status="<?=e(strtolower($project['status']))?>">
          <div class="project-card-image">
            <img src="<?=e($project['image'])?>" alt="" loading="lazy">
            <span class="project-status"><i class="bi bi-circle-fill" aria-hidden="true"></i><?=e($project['status'])?></span>
            <span class="project-image-type"><?=e($project['type'])?></span>
          </div>
          <div class="project-card-body">
            <h3><?=e($project['title'])?></h3>
            <p><?=e($project['description'])?></p>
            <?php if($project['tools']!==''): ?>
            <div class="project-tools"><i class="bi bi-tools" aria-hidden="true"></i><span><?=e($project['tools'])?></span></div>
            <?php endif; ?>
            <a class="project-detail-trigger" href="project.php?slug=<?=rawurlencode($project['slug'])?>">
              Explore project <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
            </a>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <div class="project-empty" id="project-empty" <?=$projects?'hidden':''?>>
        <i class="bi bi-search" aria-hidden="true"></i>
        <h3><?=$projects?'No matching projects':'No projects published yet'?></h3>
        <p><?=$projects?'Try another search or clear the selected filters.':'The club will share project updates here soon.'?></p>
      </div>
    </div>
  </section>

  <section class="projects-cta" aria-labelledby="projects-cta-heading">
    <div class="wrap projects-cta-inner">
      <div>
        <div class="label">Bring an idea</div>
        <h2 class="t-lg" id="projects-cta-heading">Have a problem worth <em>solving?</em></h2>
        <p>Share an idea, join a working group, or partner with the club to build something useful.</p>
      </div>
      <a href="contact.php" class="btn btn-gold btn-lg"><i class="bi bi-arrow-up-right" aria-hidden="true"></i> Start a conversation</a>
    </div>
  </section>
</main>
<?php include '_footer.php'; ?>
