<?php
declare(strict_types=1);
require_once __DIR__.'/../config/bootstrap.php';
requireAdmin();
if(isset($_GET['logout'])){session_destroy();redirect('login.php');}
$pg=$activePage??'';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<meta name="theme-color" content="#073B2E">
<title><?=e($pageTitle??'Admin')?> — AJira Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="icon" type="image/svg+xml" href="../assets/images/favicon.svg">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
body{background:var(--warm-grey);font-family:'Figtree',sans-serif}
body::before{display:none}

/* Layout */
.aw{min-height:100vh}
.admin-header{position:sticky;top:0;z-index:200;padding:.75rem 1.25rem}
.admin-nav{max-width:1440px;min-height:64px;margin:0 auto;padding:.45rem .65rem;background:white;border:1px solid var(--border);border-radius:999px;box-shadow:0 8px 26px rgba(26,26,24,.07);display:flex;align-items:center;gap:.75rem}
.admin-brand{display:flex;align-items:center;gap:.55rem;padding:0 .5rem;text-decoration:none;flex-shrink:0}
.admin-mark{width:42px;height:42px;padding:4px;border-radius:50%;background:var(--forest);object-fit:contain}
.admin-brand-name{font-family:var(--font-display);font-size:.85rem;font-weight:500;color:var(--ink);white-space:nowrap}
.admin-links{display:flex;align-items:center;justify-content:center;gap:.2rem;flex:1;min-width:0}
.admin-link{display:flex;align-items:center;justify-content:center;gap:.42rem;padding:.68rem .78rem;border-radius:999px;color:var(--muted);text-decoration:none;font-size:.76rem;font-weight:500;white-space:nowrap;transition:background .18s,color .18s}
.admin-link i{font-size:1rem}
.admin-link:hover{background:var(--warm-grey);color:var(--ink)}
.admin-link.on{background:var(--forest);color:white}
.admin-account{display:flex;align-items:center;gap:.6rem;padding-left:.7rem;border-left:1px solid var(--border);flex-shrink:0}
.admin-user{font-size:.69rem;color:var(--dim);max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.admin-signout{width:36px;height:36px;display:grid;place-items:center;border-radius:50%;color:var(--red);text-decoration:none;transition:background .18s}
.admin-signout:hover{background:rgba(192,57,43,.08)}

/* Main */
.main{display:flex;flex-direction:column;min-height:calc(100vh - 88px)}
.topb{background:white;border-bottom:1px solid var(--border);padding:.75rem 1.4rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;position:sticky;top:88px;z-index:100;box-shadow:0 1px 6px rgba(26,26,24,.04)}
.topb-title{font-family:var(--font-display);font-size:1rem;font-weight:300;color:var(--ink)}
.topb-sub{font-size:.66rem;color:var(--dim);margin-top:.05rem}
.ct{padding:1.25rem}

/* Admin cards */
.ac{background:white;border-radius:var(--r-lg);border:1px solid var(--border);box-shadow:0 1px 4px rgba(26,26,24,.04)}
.ach{padding:.82rem 1.15rem;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem}
.act{font-family:var(--font-display);font-size:.9rem;font-weight:300;color:var(--ink)}

/* Table */
.at{width:100%;border-collapse:collapse;font-size:.78rem}
.at th{background:var(--warm-grey);padding:.5rem .85rem;text-align:left;font-size:.6rem;font-weight:600;letter-spacing:.09em;text-transform:uppercase;color:var(--dim);border-bottom:1px solid var(--border)}
.at td{padding:.68rem .85rem;border-bottom:1px solid #F2EFE8;vertical-align:middle}
.at tr:last-child td{border-bottom:none}
.at tr:hover td{background:#FAFAF6}

/* Input */
.ai{background:var(--warm-grey);border:1.5px solid var(--border);color:var(--ink);border-radius:7px;padding:.52rem .82rem;font-family:'Figtree',sans-serif;font-size:.8rem;outline:none;transition:border-color .18s}
.ai:focus{border-color:var(--forest)}

/* Stat chip */
.sc{background:white;border:1px solid var(--border);border-radius:var(--r-lg);padding:1rem;position:relative;overflow:hidden;box-shadow:0 1px 4px rgba(26,26,24,.04)}
.sc-bar{position:absolute;top:0;left:0;bottom:0;width:2px;border-radius:2px 0 0 2px}

.mobile-nav,.mobile-more{display:none}
@media(max-width:1100px){
  .admin-link{width:42px;height:42px;padding:.5rem}
  .admin-link span{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
}
@media(max-width:860px){
  .admin-header{display:none}
  .main{min-height:100vh}
  .topb{top:0;padding:.75rem 1rem}
  .ct{padding:.9rem;padding-bottom:6.25rem}
  .at{font-size:.72rem}
  .at th,.at td{padding:.5rem .6rem}
  .mobile-nav{position:fixed;left:50%;bottom:max(.75rem,env(safe-area-inset-bottom));transform:translateX(-50%);z-index:300;display:flex;align-items:center;justify-content:space-around;gap:.15rem;width:min(520px,calc(100% - 1.5rem));padding:.45rem;background:rgba(255,255,255,.97);border:1px solid var(--border);border-radius:999px;box-shadow:0 10px 32px rgba(26,26,24,.18);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px)}
  .mobile-nav a,.mobile-more-toggle{min-width:0;flex:1;min-height:48px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.16rem;border:0;border-radius:999px;background:transparent;color:var(--muted);text-decoration:none;font:inherit;font-size:.61rem;font-weight:500;cursor:pointer}
  .mobile-nav a i,.mobile-more-toggle i{font-size:1.12rem;line-height:1}
  .mobile-nav a.on,.mobile-more-toggle.on{background:var(--forest);color:white}
  .mobile-more-toggle[aria-expanded="true"]{background:var(--forest);color:white}
  .mobile-more-wrap{position:relative;display:flex;flex:1;min-width:0}
  .mobile-more{position:absolute;right:0;bottom:calc(100% + .65rem);width:210px;padding:.45rem;background:white;border:1px solid var(--border);border-radius:18px;box-shadow:0 10px 32px rgba(26,26,24,.18)}
  .mobile-more[hidden]{display:none}
  .mobile-more a{flex-direction:row;justify-content:flex-start;gap:.65rem;min-height:42px;padding:.55rem .7rem;border-radius:12px;font-size:.78rem}
  .mobile-more a i{width:18px;font-size:1rem;text-align:center}
  .mobile-more a:hover,.mobile-more a.on{background:var(--warm-grey);color:var(--forest)}
  .mobile-more-user{padding:.55rem .7rem .65rem;border-bottom:1px solid var(--border);margin-bottom:.25rem;font-size:.68rem;color:var(--dim)}
}
</style>
</head>
<body>
<div class="aw">
<header class="admin-header">
  <nav class="admin-nav" aria-label="Admin navigation">
    <a class="admin-brand" href="index.php" aria-label="AJira Admin dashboard">
      <img class="admin-mark" src="../assets/images/ajira-icon-only.svg" alt="">
      <span class="admin-brand-name">AJira Admin</span>
    </a>
    <div class="admin-links">
      <a href="index.php" class="admin-link <?=$pg==='dash'?'on':''?>" title="Dashboard" <?=$pg==='dash'?'aria-current="page"':''?>><i class="bi bi-speedometer2"></i><span>Dashboard</span></a>
      <a href="members.php" class="admin-link <?=$pg==='mem'?'on':''?>" title="Members" <?=$pg==='mem'?'aria-current="page"':''?>><i class="bi bi-people"></i><span>Members</span></a>
      <a href="skill-interests.php" class="admin-link <?=$pg==='skills'?'on':''?>" title="Skill Interests" <?=$pg==='skills'?'aria-current="page"':''?>><i class="bi bi-mortarboard"></i><span>Skill Interests</span></a>
      <a href="team.php" class="admin-link <?=$pg==='team'?'on':''?>" title="Team Page" <?=$pg==='team'?'aria-current="page"':''?>><i class="bi bi-person-vcard"></i><span>Team Page</span></a>
      <a href="projects.php" class="admin-link <?=$pg==='projects'?'on':''?>" title="Projects" <?=$pg==='projects'?'aria-current="page"':''?>><i class="bi bi-kanban"></i><span>Projects</span></a>
      <a href="events.php" class="admin-link <?=$pg==='ev'?'on':''?>" title="Events" <?=$pg==='ev'?'aria-current="page"':''?>><i class="bi bi-calendar3"></i><span>Events</span></a>
      <a href="notifications.php" class="admin-link <?=$pg==='notif'?'on':''?>" title="Notifications" <?=$pg==='notif'?'aria-current="page"':''?>><i class="bi bi-bell"></i><span>Notifications</span></a>
      <a href="library.php" class="admin-link <?=$pg==='lib'?'on':''?>" title="File Library" <?=$pg==='lib'?'aria-current="page"':''?>><i class="bi bi-folder2-open"></i><span>File Library</span></a>
      <a href="messages.php" class="admin-link <?=$pg==='msg'?'on':''?>" title="Messages" <?=$pg==='msg'?'aria-current="page"':''?>><i class="bi bi-envelope"></i><span>Messages</span></a>
      <a href="ideas.php" class="admin-link <?=$pg==='ideas'?'on':''?>" title="Member Ideas" <?=$pg==='ideas'?'aria-current="page"':''?>><i class="bi bi-lightbulb"></i><span>Ideas</span></a>
      <a href="export.php" class="admin-link" title="Export CSV"><i class="bi bi-download"></i><span>Export CSV</span></a>
      <a href="settings.php" class="admin-link <?=$pg==='set'?'on':''?>" title="Settings" <?=$pg==='set'?'aria-current="page"':''?>><i class="bi bi-gear"></i><span>Settings</span></a>
      <a href="../index.php" class="admin-link" title="View Site" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i><span>View Site</span></a>
    </div>
    <div class="admin-account">
      <span class="admin-user"><?=e($_SESSION['admin_user']??'admin')?></span>
      <a href="?logout=1" class="admin-signout" aria-label="Sign out" title="Sign out"><i class="bi bi-box-arrow-right"></i></a>
    </div>
  </nav>
</header>

<main class="main">
  <div class="topb">
    <div><div class="topb-title"><?=e($pageTitle??'Dashboard')?></div><div class="topb-sub"><?=date('D, M j Y · g:i A')?></div></div>
    <span style="font-size:.72rem;color:var(--dim)"><?=e($_SESSION['admin_user']??'')?></span>
  </div>
  <div class="ct">
