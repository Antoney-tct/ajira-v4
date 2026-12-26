  </div>
</main>
</div>

<?php $mobileMoreActive=in_array($pg,['notif','lib','set','ideas','team','projects','skills'],true)||basename($_SERVER['PHP_SELF'])==='export.php'; ?>
<nav class="mobile-nav" aria-label="Admin navigation">
  <a href="index.php" class="<?=$pg==='dash'?'on':''?>" <?=$pg==='dash'?'aria-current="page"':''?>><i class="bi bi-speedometer2"></i><span>Home</span></a>
  <a href="members.php" class="<?=$pg==='mem'?'on':''?>" <?=$pg==='mem'?'aria-current="page"':''?>><i class="bi bi-people"></i><span>Members</span></a>
  <a href="events.php" class="<?=$pg==='ev'?'on':''?>" <?=$pg==='ev'?'aria-current="page"':''?>><i class="bi bi-calendar3"></i><span>Events</span></a>
  <a href="messages.php" class="<?=$pg==='msg'?'on':''?>" <?=$pg==='msg'?'aria-current="page"':''?>><i class="bi bi-envelope"></i><span>Messages</span></a>
  <div class="mobile-more-wrap">
    <button class="mobile-more-toggle <?=$mobileMoreActive?'on':''?>" id="mobileMoreToggle" type="button" aria-expanded="false" aria-controls="mobileMore">
      <i class="bi bi-three-dots"></i><span>More</span>
    </button>
    <div class="mobile-more" id="mobileMore" hidden>
      <div class="mobile-more-user">Signed in as <?=e($_SESSION['admin_user']??'admin')?></div>
      <a href="skill-interests.php" class="<?=$pg==='skills'?'on':''?>" <?=$pg==='skills'?'aria-current="page"':''?>><i class="bi bi-mortarboard"></i>Skill Interests</a>
      <a href="team.php" class="<?=$pg==='team'?'on':''?>" <?=$pg==='team'?'aria-current="page"':''?>><i class="bi bi-person-vcard"></i>Team Page</a>
      <a href="projects.php" class="<?=$pg==='projects'?'on':''?>" <?=$pg==='projects'?'aria-current="page"':''?>><i class="bi bi-kanban"></i>Projects</a>
      <a href="notifications.php" class="<?=$pg==='notif'?'on':''?>" <?=$pg==='notif'?'aria-current="page"':''?>><i class="bi bi-bell"></i>Notifications</a>
      <a href="library.php" class="<?=$pg==='lib'?'on':''?>" <?=$pg==='lib'?'aria-current="page"':''?>><i class="bi bi-folder2-open"></i>File Library</a>
      <a href="ideas.php" class="<?=$pg==='ideas'?'on':''?>" <?=$pg==='ideas'?'aria-current="page"':''?>><i class="bi bi-lightbulb"></i>Member Ideas</a>
      <a href="export.php" class="<?=basename($_SERVER['PHP_SELF'])==='export.php'?'on':''?>" <?=basename($_SERVER['PHP_SELF'])==='export.php'?'aria-current="page"':''?>><i class="bi bi-download"></i>Export CSV</a>
      <a href="settings.php" class="<?=$pg==='set'?'on':''?>" <?=$pg==='set'?'aria-current="page"':''?>><i class="bi bi-gear"></i>Settings</a>
      <a href="../index.php" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i>View Site</a>
      <a href="?logout=1"><i class="bi bi-box-arrow-right"></i>Sign Out</a>
    </div>
  </div>
</nav>

<script>
const moreToggle=document.getElementById('mobileMoreToggle'),moreMenu=document.getElementById('mobileMore');
const closeMore=()=>{moreMenu.hidden=true;moreToggle.setAttribute('aria-expanded','false');};
moreToggle.addEventListener('click',()=>{
  const isOpen=moreToggle.getAttribute('aria-expanded')==='true';
  moreMenu.hidden=isOpen;
  moreToggle.setAttribute('aria-expanded',String(!isOpen));
});
document.addEventListener('click',event=>{
  if(!moreMenu.contains(event.target)&&!moreToggle.contains(event.target))closeMore();
});
document.addEventListener('keydown',event=>{if(event.key==='Escape')closeMore();});
</script>
<script src="../assets/js/shared.js"></script>
</body>
</html>
