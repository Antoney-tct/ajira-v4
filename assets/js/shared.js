/* AJira Digital Club v4 — shared.js */
'use strict';

document.addEventListener('DOMContentLoaded', () => {

  /* SCROLL PROGRESS */
  const sp = document.createElement('div'); sp.id = 'sp';
  document.body.prepend(sp);
  window.addEventListener('scroll', () => {
    sp.style.transform = `scaleX(${Math.min(window.scrollY / (document.body.scrollHeight - innerHeight) || 0, 1)})`;
  }, { passive: true });

  /* NAVBAR */
  const nav = document.getElementById('navbar');
  window.addEventListener('scroll', () => nav?.classList.toggle('scrolled', scrollY > 20), { passive: true });

  /* NOTIFICATION DROPDOWN */
  const notificationToggle = document.getElementById('notificationToggle');
  const notificationDropdown = document.getElementById('notificationDropdown');
  const notificationMenu = notificationToggle?.closest('.notification-menu');
  const closeNotifications = () => {
    if (!notificationToggle || !notificationDropdown) return;
    notificationDropdown.hidden = true;
    notificationToggle.setAttribute('aria-expanded', 'false');
  };
  notificationToggle?.addEventListener('click', () => {
    if (!notificationDropdown) return;
    const opening = notificationDropdown.hidden;
    notificationDropdown.hidden = !opening;
    notificationToggle.setAttribute('aria-expanded', String(opening));
  });
  document.addEventListener('click', e => {
    if (notificationMenu && !notificationMenu.contains(e.target)) closeNotifications();
  });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && notificationDropdown && !notificationDropdown.hidden) {
      closeNotifications();
      notificationToggle?.focus();
    }
  });

  /* ACTIVE LINK */
  const cur = location.pathname.split('/').pop() || 'index.php';
  document.querySelectorAll('.nav-links a, .drawer-nav a').forEach(a => {
    if ((a.getAttribute('href') || '').split('/').pop() === cur) a.classList.add('active');
  });

  /* MOBILE DRAWER */
  const tog = document.getElementById('navTog'), drw = document.getElementById('drawer'), dx = document.getElementById('drwX');
  const openDrw  = () => { drw?.classList.add('open'); tog?.classList.add('open'); tog?.setAttribute('aria-expanded', 'true'); tog?.setAttribute('aria-label', 'Close menu'); document.body.style.overflow = 'hidden'; };
  const closeDrw = () => { drw?.classList.remove('open'); tog?.classList.remove('open'); tog?.setAttribute('aria-expanded', 'false'); tog?.setAttribute('aria-label', 'Open menu'); document.body.style.overflow = ''; };
  tog?.addEventListener('click', () => drw?.classList.contains('open') ? closeDrw() : openDrw());
  dx?.addEventListener('click', closeDrw);
  drw?.querySelector('.drawer-bg')?.addEventListener('click', closeDrw);
  document.querySelectorAll('.drawer-nav a').forEach(a => a.addEventListener('click', closeDrw));

  /* REVEAL */
  const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { threshold: .08, rootMargin: '0px 0px -32px 0px' });
  document.querySelectorAll('.reveal,.reveal-l').forEach(el => io.observe(el));

  /* COUNTERS */
  const co = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { count(e.target); co.unobserve(e.target); } }), { threshold: .3 });
  document.querySelectorAll('.stat-num[data-n]').forEach(el => co.observe(el));
  function count(el) {
    const t = +el.dataset.n, s = el.dataset.s ?? '+', d = 1300, st = performance.now();
    const ease = p => 1 - Math.pow(1 - p, 3);
    const tick = now => {
      const p = Math.min((now - st) / d, 1);
      el.innerHTML = Math.floor(ease(p) * t).toLocaleString() + `<em>${s}</em>`;
      if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  }

  /* LIGHTBOX */
  const lb = document.getElementById('lb'), lbImg = document.getElementById('lb-img');
  if (lb && lbImg) {
    const close = () => { lb.classList.remove('open'); document.body.style.overflow = ''; lbImg.src = ''; };
    document.querySelectorAll('[data-lb]').forEach(el => el.addEventListener('click', () => { lbImg.src = el.dataset.lb; lb.classList.add('open'); document.body.style.overflow = 'hidden'; }));
    document.getElementById('lb-close')?.addEventListener('click', close);
    lb.addEventListener('click', e => e.target === lb && close());
    document.addEventListener('keydown', e => e.key === 'Escape' && close());
  }

  /* TABS */
  document.querySelectorAll('.tab-group').forEach(g => {
    g.querySelectorAll('.tab-btn').forEach(b => b.addEventListener('click', function () {
      g.querySelectorAll('.tab-btn').forEach(x => x.classList.remove('active'));
      this.classList.add('active');
      g.querySelectorAll('.tab-pane').forEach(p => { p.style.display = p.id === this.dataset.tab ? (p.dataset.d || 'block') : 'none'; });
    }));
  });

  /* PROJECTS */
  const projectGrid = document.getElementById('projects-grid');
  if (projectGrid) {
    const cards = [...projectGrid.querySelectorAll('[data-project-card]')];
    const search = document.getElementById('project-search');
    const typeFilter = document.getElementById('project-type-filter');
    const statusFilter = document.getElementById('project-status-filter');
    const reset = document.getElementById('project-reset');
    const resultCount = document.getElementById('project-result-count');
    const emptyState = document.getElementById('project-empty');
    const updateProjects = () => {
      const query = search.value.trim().toLocaleLowerCase();
      const type = typeFilter.value;
      const status = statusFilter.value;
      let visible = 0;

      cards.forEach(card => {
        const matches = (!query || card.textContent.toLocaleLowerCase().includes(query))
          && (!type || card.dataset.projectType === type)
          && (!status || card.dataset.projectStatus === status);
        card.hidden = !matches;
        if (matches) visible++;
      });

      resultCount.textContent = `${visible} ${visible === 1 ? 'project' : 'projects'}`;
      emptyState.hidden = visible !== 0;
    };

    if (search && typeFilter && statusFilter && reset && resultCount && emptyState) {
      search.addEventListener('input', updateProjects);
      typeFilter.addEventListener('change', updateProjects);
      statusFilter.addEventListener('change', updateProjects);
      reset.addEventListener('click', () => {
        search.value = '';
        typeFilter.value = '';
        statusFilter.value = '';
        updateProjects();
        search.focus();
      });
    }
  }

  /* SMOOTH SCROLL */
  document.querySelectorAll('a[href^="#"]').forEach(a => a.addEventListener('click', e => {
    const t = document.querySelector(a.getAttribute('href'));
    if (t) { e.preventDefault(); t.scrollIntoView({ behavior: 'smooth' }); }
  }));

  /* TOAST */
  window.toast = (msg, type = 'ok') => {
    let w = document.getElementById('_toast');
    if (!w) { w = document.createElement('div'); w.id = '_toast'; w.style.cssText = 'position:fixed;bottom:5.5rem;left:1rem;right:1rem;max-width:320px;margin:0 auto;z-index:9998;display:flex;flex-direction:column;gap:.45rem;pointer-events:none'; document.body.appendChild(w); }
    const el = document.createElement('div');
    const bgs = { ok: 'var(--forest)', err: '#991B1B', info: 'var(--green-pop)' };
    el.style.cssText = `background:${bgs[type]||bgs.ok};color:white;padding:.65rem 1rem;border-radius:8px;font-size:.82rem;font-weight:600;box-shadow:var(--sh-lg);animation:fade-up .25s ease;pointer-events:all;border-left:3px solid var(--gold)`;
    el.textContent = msg;
    w.appendChild(el);
    setTimeout(() => { el.style.opacity = '0'; el.style.transition = '.25s'; setTimeout(() => el.remove(), 250); }, 3200);
  };

  /* MESSAGE ALERTS */
  const alertToggle = document.getElementById('message-alert-toggle');
  let messageAlertsEnabled = false;
  let alertAudio = null;
  const updateAlertToggle = () => {
    if (!alertToggle) return;
    alertToggle.textContent = messageAlertsEnabled ? 'Mute message alerts' : 'Enable message alerts';
    alertToggle.setAttribute('aria-pressed', String(messageAlertsEnabled));
  };
  const unlockAlertAudio = async () => {
    const AudioContextType = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextType) throw new Error('Audio is not supported by this browser.');
    if (!alertAudio) alertAudio = new AudioContextType();
    if (alertAudio.state === 'suspended') await alertAudio.resume();
    if (alertAudio.state !== 'running') throw new Error('Audio playback is unavailable.');
  };
  const playMessageSound = () => {
    if (!messageAlertsEnabled || !alertAudio || alertAudio.state !== 'running') return;
    const oscillator = alertAudio.createOscillator();
    const gain = alertAudio.createGain();
    const start = alertAudio.currentTime;
    oscillator.type = 'sine';
    oscillator.frequency.setValueAtTime(880, start);
    oscillator.frequency.exponentialRampToValueAtTime(660, start + .2);
    gain.gain.setValueAtTime(.0001, start);
    gain.gain.exponentialRampToValueAtTime(.12, start + .025);
    gain.gain.exponentialRampToValueAtTime(.0001, start + .32);
    oscillator.connect(gain);
    gain.connect(alertAudio.destination);
    oscillator.start(start);
    oscillator.stop(start + .34);
  };
  alertToggle?.addEventListener('click', async () => {
    if (messageAlertsEnabled) {
      messageAlertsEnabled = false;
      updateAlertToggle();
      window.toast('Message sounds and desktop popups are muted.', 'info');
      return;
    }

    messageAlertsEnabled = true;
    updateAlertToggle();
    let permissionRequest = null;
    if ('Notification' in window && Notification.permission === 'default') {
      try {
        permissionRequest = Notification.requestPermission();
      } catch (error) {
        console.error(error);
        window.toast('Browser notification permission could not be requested.', 'err');
      }
    }
    try {
      await unlockAlertAudio();
      playMessageSound();
    } catch (error) {
      console.error(error);
      window.toast('Sound could not be enabled. Browser popups may still work.', 'err');
    }
    if (permissionRequest) {
      try {
        await permissionRequest;
      } catch (error) {
        console.error(error);
        window.toast('Browser notification permission could not be requested.', 'err');
      }
    }
    window.toast('Message alerts enabled.', 'info');
  });
  document.addEventListener('pointerdown', () => {
    if (messageAlertsEnabled && alertAudio?.state === 'suspended') {
      alertAudio.resume().catch(error => {
        console.error(error);
        window.toast('Message sound playback was blocked by the browser.', 'err');
      });
    }
  }, { passive: true });
  window.AjiraMessageAlerts = {
    notify(title, message, url) {
      const preview = String(message).trim().slice(0, 120);
      window.toast(`${title}: ${preview}${String(message).length > 120 ? '…' : ''}`, 'info');
      if (!messageAlertsEnabled) return;
      playMessageSound();
      if (!document.hidden || !('Notification' in window) || Notification.permission !== 'granted') return;
      try {
        const notification = new Notification(title, { body: preview });
        notification.onclick = () => {
          window.focus();
          if (url) window.location.href = url;
          notification.close();
        };
      } catch (error) {
        console.error(error);
        window.toast('The browser could not display a desktop notification.', 'err');
      }
    },
  };
  updateAlertToggle();

  /* CHATBOT */
  const pageContexts = {
    'index.php': { label: 'home page', topic: 'general', opening: 'I can help you find club information, explore projects, or get started.', questions: ['What is Ajira club?', 'Show project images', 'How do I join?'] },
    'about.php': { label: 'About page', topic: 'club', opening: 'Ask about the club’s story, mission, or what members can learn here.', questions: ['What is Ajira club?', 'Club history', 'How do I join?'] },
    'team.php': { label: 'Team page', topic: 'team', opening: 'I can help you find out about the club leaders or contact the team.', questions: ['Who leads the club?', 'Campus location', 'Contact the team'] },
    'events.php': { label: 'Events page', topic: 'events', opening: 'Ask about upcoming events, regular meetings, or workshop skills.', questions: ['Upcoming events?', 'When are meetings?', 'Show event photos'] },
    'projects.php': { label: 'Projects page', topic: 'projects', opening: 'Ask about the projects shown here, or ask me to show you project images.', questions: ['Show project images', 'What skills are used?', 'How do I get involved?'] },
    'project.php': { label: 'project details page', topic: 'project', opening: 'I can summarize this project, show its image, or help you contact the team.', questions: ['Tell me more about this project', 'Show project images', 'How do I get involved?'] },
    'skill.php': { label: 'skill track page', topic: 'skillTrack', opening: 'I can explain the track topics and help you register interest in one or more skills.', questions: ['What will I learn here?', 'How do I register interest?', 'When are sessions?'] },
    'gallery.php': { label: 'Gallery page', topic: 'gallery', opening: 'Ask about the club photos, or ask me to show you some images here.', questions: ['Show gallery photos', 'What projects does the club do?', 'Upcoming events?'] },
    'join.php': { label: 'membership page', topic: 'join', opening: 'I can guide you through registration, renewals, and checking your application status.', questions: ['What do I need to register?', 'Check my status', 'Is there a fee?'] },
    'contact.php': { label: 'Contact page', topic: 'contact', opening: 'I can help with campus locations, contact options, and club hours.', questions: ['Campus location', 'Club hours', 'Join the WhatsApp group'] },
    'member_login.php': { label: 'member sign-in page', topic: 'memberLogin', opening: 'I can point you to membership help or explain how to contact the club team.', questions: ['How do I join?', 'I need help signing in', 'Contact the team'] },
    'member_profile.php': { label: 'member profile page', topic: 'memberProfile', opening: 'I can help with your membership status, messages, or member community links.', questions: ['Check my membership status', 'How do I message the club?', 'Share an idea'] },
    'member_messages.php': { label: 'member messages page', topic: 'memberMessages', opening: 'I can help you find contact options or explain how to follow up.', questions: ['Contact the team', 'Club hours', 'How do I join?'] },
    'member_ideas.php': { label: 'Share an Idea page', topic: 'memberIdeas', opening: 'I can explain how to submit an idea and where to find club projects.', questions: ['How do I submit an idea?', 'What projects are there?', 'Contact the team'] },
    'member_group_chat.php': { label: 'member group chat page', topic: 'memberChat', opening: 'I can help with the member community, club projects, and how to contact the team.', questions: ['How do I join?', 'What projects are there?', 'Contact the team'] },
    'member_group_media.php': { label: 'shared group media page', topic: 'memberChat', opening: 'I can help you find club information or get in touch with the team.', questions: ['What projects are there?', 'Upcoming events?', 'Contact the team'] },
    'notifications.php': { label: 'Notifications page', topic: 'notifications', opening: 'Ask me about events, membership, or where to get details about an update.', questions: ['Upcoming events?', 'How do I join?', 'Contact the team'] },
    'message_activity.php': { label: 'message activity page', topic: 'memberMessages', opening: 'I can help you find contact options or explain how to follow up.', questions: ['Contact the team', 'Club hours', 'How do I join?'] },
  };
  const pageName = window.location.pathname.split('/').pop().toLowerCase() || 'index.php';
  const pageContext = pageContexts[pageName] || {
    label: 'AJira Digital Club website',
    topic: 'general',
    opening: 'Ask me about membership, events, skills, projects, or contacting the club.',
    questions: ['How do I join?', 'Upcoming events?', 'Show project images'],
  };
  const pageHeading = document.querySelector('main h1, .page-hero h1, h1')?.textContent?.replace(/\s+/g, ' ').trim() || '';
  const pageDescription = document.querySelector('.page-hero p, .join-intro p, .contact-heading p, .projects-intro > p, .skill-hero-inner > p:not(.skill-eyebrow)')?.textContent?.replace(/\s+/g, ' ').trim() || '';
  const escapeChatText = value => String(value).replace(/[&<>"']/g, character => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  }[character]));

  const Q = {
    join: 'Absolutely! You can <a href="join.php#reg-form">fill in the membership form here</a>. It asks for your name, Zetech registration number, phone, email, course and year, and a password of at least 8 characters. An admin reviews each application; you can check your status from your member profile.',
    renewal: 'You can submit a renewal through the <a href="join.php#reg-form">membership form</a> by selecting the renewal option. If you are unsure about your account status, <a href="contact.php">message the club team</a> and they can help.',
    status: 'After you submit the form, your registration is pending admin review. You can <a href="member_profile.php">check your member profile</a> for your status. If it has been a while, <a href="contact.php">contact the team</a> with your registration details.',
    eligibility: 'AJira Digital Club is based at Zetech University. The site does not list detailed eligibility rules, so the team can confirm your situation — <a href="contact.php">send them a message</a> or email <a href="mailto:ajiraclub@zetech.ac.ke">ajiraclub@zetech.ac.ke</a>.',
    meetings: 'Our regular virtual meeting is on Thursdays, from 8:00 to 9:00 PM. For one-off workshops and bootcamps, the <a href="events.php">events page</a> has the latest schedule.',
    projects: 'Members can get involved in club projects and build practical experience. Have a look at the <a href="projects.php">projects page</a> to see what is available.',
    pay: 'I can’t confirm a membership fee from the information here, and I don’t want to guess. Please check with the <a href="contact.php">club team</a> before making a payment. Listed club events are free to attend.',
    club: 'AJira Digital Club is a Zetech University student community focused on practical digital skills, projects, and opportunities in the digital economy. You can read more about the club’s <a href="about.php">mission and history</a>.',
    benefits: 'Members can take part in practical workshops, projects, peer learning, and freelancing support. The <a href="join.php">membership page</a> has more details about what is included.',
    partnerships: 'The club works with partners on projects and events. For partnership or sponsorship enquiries, please use the <a href="contact.php">contact page</a> to reach the team.',
    history: 'The club’s <a href="about.php">About page</a> shares its story, milestones, mission, and vision. It was founded at Zetech University and has grown into a community for students building digital skills.',
    events: 'We run workshops, bootcamps, and meetups. Check the <a href="events.php">events page</a> for upcoming dates and details; events are listed as free. The WhatsApp group also shares updates first.',
    skills: 'Training covers web development, virtual assistance, graphic design, digital marketing, content writing, data annotation and analysis, cloud computing, and freelancing. The focus is practical work and building skills you can use.',
    freelancing: 'The club offers support with finding clients on platforms such as Upwork and Fiverr, as well as local opportunities. You can explore current <a href="projects.php">projects</a> or ask about upcoming training on the <a href="events.php">events page</a>.',
    cert: 'The club says members can earn certificates for completed training. For details about a specific course or certificate, <a href="contact.php">check with the team</a>.',
    team: 'You can meet the club leaders on the <a href="team.php">team page</a>.',
    gallery: 'The <a href="gallery.php">club gallery</a> has photos from club activities. I can also show you a few project images right here.',
    skillInterest: 'Use the interest form on this page to choose one or more skill tracks. Members can submit with their saved details; visitors can enter contact details directly. The club team will follow up about upcoming sessions.',
    memberLogin: 'Use the sign-in form to access your member account. If you are new to the club, start with the <a href="join.php#reg-form">membership form</a>. For sign-in help, <a href="contact.php">contact the club team</a>.',
    memberProfile: 'Your member profile is the place to review your account information and membership status. You can also open your <a href="member_messages.php">messages</a>, visit the <a href="member_group_chat.php">member group chat</a>, or <a href="contact.php">contact the team</a>.',
    memberMessages: 'You can view your conversation history here. To start a new conversation or ask the team to follow up, visit the <a href="contact.php">Contact page</a>.',
    memberIdeas: 'Use the form on this page to share an idea with the club. You can also browse current <a href="projects.php">club projects</a> or <a href="contact.php">message the team</a>.',
    memberChat: 'This is part of the member community. For project opportunities, browse the <a href="projects.php">Projects page</a>; for direct help, <a href="contact.php">contact the club team</a>.',
    notifications: 'This page lists club announcements and updates. For event dates, open the <a href="events.php">Events page</a>; for questions about an update, <a href="contact.php">reach the club team</a>.',
    images: 'Here are a few images from the club and its projects. Select one to view the project or open the full-size photo.',
    page: '',
    contact: 'You can <a href="contact.php">contact the club team</a>, email <a href="mailto:ajiraclub@zetech.ac.ke">ajiraclub@zetech.ac.ke</a>, or <a href="https://chat.whatsapp.com/Lu87qER9F2FKC11jTCktrO?s=cl&amp;p=a&amp;mlu=4&amp;ilr=4" target="_blank" rel="noopener noreferrer">join the WhatsApp group</a>. Club hours are Monday to Friday, 8:00 AM to 6:00 PM.',
    location: 'AJira Digital Club is at Zetech University, with Ruiru and Mangu campuses in Kiambu County. Visit the <a href="contact.php">contact page</a> for campus details.',
    hello: 'Hey, welcome! I’m the AJira club assistant. What are you looking for today — membership, training, events, or something else?',
    thanks: 'You’re very welcome! Is there anything else you’d like to know?',
    more: 'Tell me a little more about what you need and I’ll point you in the right direction. You can ask about membership, training, events, projects, or contacting the team.',
    default: 'I’m not quite sure I understood that. Could you tell me a bit more? I can help with membership and renewals, training, events, projects, or getting in touch with the club team.',
  };

  const suggestions = {
    general: ['How do I join?', 'Skills taught?', 'Upcoming events?'],
    join: ['Renew membership', 'Check my status', 'Is there a fee?'],
    events: ['When are meetings?', 'What skills are taught?', 'Contact the team'],
    skills: pageContext.topic === 'skillTrack'
      ? ['How do I register interest?', 'What will I build?', 'When are sessions?']
      : ['How do I join?', 'Freelancing support', 'Upcoming events?'],
    contact: ['Campus location', 'Club hours', 'How do I join?'],
    projects: ['Show project images', 'How do I get involved?', 'Skills taught?'],
    gallery: ['Show gallery photos', 'What are the projects?', 'Upcoming events?'],
  };

  function currentPageAnswer() {
    if (pageContext.topic === 'project') {
      const title = pageHeading || 'this project';
      const summary = document.querySelector('.project-detail-hero-content > p')?.textContent?.trim();
      return `You’re viewing <strong>${escapeChatText(title)}</strong>. ${summary ? `${escapeChatText(summary)} ` : ''}See the <a href="projects.php">Projects page</a> for more work, or <a href="contact.php">contact the club team</a> about getting involved.`;
    }
    const title = pageHeading ? `<strong>${escapeChatText(pageHeading)}</strong>` : `the ${escapeChatText(pageContext.label)}`;
    const related = {
      general: 'Explore the club’s <a href="about.php">story</a>, <a href="projects.php">projects</a>, or <a href="events.php">upcoming events</a>.',
      club: 'This page covers the club’s story and mission. You can also browse <a href="team.php">the team</a> or see <a href="projects.php">club projects</a>.',
      team: 'This page introduces club leaders. For a question or request, use the <a href="contact.php">Contact page</a>.',
      events: 'This page lists club events. Regular virtual meetings are Thursdays, 8:00–9:00 PM; see the <a href="events.php">event schedule</a> for other dates.',
      projects: 'This page showcases club work. Select a project for its full details, or ask me to show you project images.',
      gallery: 'This page collects club photos. You can also explore current <a href="projects.php">club projects</a>.',
      join: 'This page contains the membership registration form. I can explain registration, renewals, and application status.',
      contact: 'This page has the club’s email, campus locations, and contact options.',
      memberLogin: 'This page is for member sign-in. New here? Start with <a href="join.php">membership registration</a>.',
      memberProfile: 'This is your member account area. It links to messages, group chat, and idea sharing.',
      memberMessages: 'This page shows your conversations with the club. For other questions, use the <a href="contact.php">Contact page</a>.',
      memberIdeas: 'This page is for submitting club ideas. You can also explore <a href="projects.php">current projects</a>.',
      memberChat: 'This page is part of the member community. See <a href="projects.php">club projects</a> or <a href="contact.php">contact the team</a>.',
      notifications: 'This page lists announcements. Check <a href="events.php">Events</a> for the schedule or <a href="contact.php">contact the team</a> for help.',
      skillTrack: 'This page explains the selected skill track and its learning topics. Use the interest form below to register for one or more tracks, or browse all <a href="index.php#skills">skill tracks</a>.',
    };
    const summary = pageDescription ? `${escapeChatText(pageDescription)} ` : '';
    return `You’re on ${title}, the ${escapeChatText(pageContext.label)}. ${summary}${related[pageContext.topic] || related.general}`;
  }

  function safeChatUrl(value) {
    try {
      const url = new URL(value, window.location.href);
      return url.protocol === 'https:' || url.protocol === 'http:' ? url.href : '';
    } catch (error) {
      return '';
    }
  }

  function pageImages() {
    const imageCards = [];
    const seen = new Set();
    const selectors = [
      '.project-card[data-project-card]',
      '.home-project-card',
      '.project-detail-hero',
      '.g-item',
      '.event-feature-card',
      '.team-member-card',
      '.team-patron-card',
    ];
    document.querySelectorAll(selectors.join(',')).forEach(card => {
      const image = card.querySelector('img');
      const source = safeChatUrl(card.dataset.lb || image?.currentSrc || image?.src || '');
      if (!source || seen.has(source)) return;
      seen.add(source);
      const title = card.querySelector('h2, h3, .team-member-name')?.textContent?.replace(/\s+/g, ' ').trim()
        || image?.alt?.trim() || `${pageHeading || 'AJira club'} photo ${imageCards.length + 1}`;
      const projectLink = card.matches('.home-project-card') ? card.href : card.querySelector('.project-detail-trigger')?.href;
      const link = safeChatUrl(projectLink || card.dataset.lb || source);
      imageCards.push({ title, source, link });
    });
    if (imageCards.length) return imageCards.slice(0, 4);
    return [
      { title: 'Campus Connect', source: 'https://images.unsplash.com/photo-1556761175-b413da4baf72?auto=format&fit=crop&w=900&q=80', link: 'project.php?slug=campus-connect' },
      { title: 'Juja green activity', source: 'https://images.unsplash.com/photo-1488459716781-31db52582fe9?auto=format&fit=crop&w=900&q=80', link: 'project.php?slug=juja-green-activity' },
      { title: 'Skill Sprint', source: 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&w=900&q=80', link: 'project.php?slug=skill-sprint' },
    ].map(image => ({ ...image, source: safeChatUrl(image.source), link: safeChatUrl(image.link) }));
  }

  function currentSkillAnswer() {
    const title = pageHeading || 'this skill track';
    const topics = [...document.querySelectorAll('.skill-topic-list li')]
      .map(item => item.textContent.replace(/\s+/g, ' ').trim())
      .filter(Boolean);
    const outcome = document.querySelector('.skill-hero-meta span:last-child')?.textContent?.replace(/\s+/g, ' ').trim();
    const topicSummary = topics.length
      ? ` You can explore ${topics.slice(0, 4).map(escapeChatText).join(', ')}${topics.length > 4 ? ', and more' : ''}.`
      : '';
    const outcomeSummary = outcome ? ` An intended outcome is ${escapeChatText(outcome)}.` : '';
    return `<strong>${escapeChatText(title)}</strong> focuses on practical learning.${topicSummary}${outcomeSummary} Use the interest form on this page to register for this or other tracks. Check <a href="events.php">Events</a> for current session dates.`;
  }

  function currentSkillInterestAnswer() {
    const form = document.getElementById('interest-form');
    const link = form ? '#interest-form' : 'index.php#skills';
    return `Use the <a href="${link}">interest form</a> to select one or more skill tracks. Members can use their saved details; visitors can submit their contact information. The club team will follow up about upcoming sessions.`;
  }

  function match(message) {
    const t = message.toLowerCase().trim();
    let topic = 'default';
    if (/^(hi|hey|hello|hii|habari|sasa|sup|good morning|good afternoon|good evening|how are you)\b/.test(t)) topic = 'hello';
    else if (/thank|asante/.test(t)) topic = 'thanks';
    else if (/what (is|does) this page|tell me about (this page|here)|what am i (viewing|looking at)|where am i|about this page/.test(t)) topic = 'page';
    else if (/^(tell me more|more info|more details|go on|and then)\b/.test(t)) topic = lastTopic || 'page';
    else if (/show.*(image|photo|picture)|\b(image|images|photo|photos|picture|pictures|gallery|what does .* look like)\b/.test(t)) topic = 'images';
    else if (/this project|current project|project details/.test(t) && pageContext.topic === 'project') topic = 'project';
    else if (pageContext.topic === 'skillTrack' && /interest|register|sign.?up|enroll|apply|join/.test(t)) topic = 'skillInterest';
    else if (/renew|renewal/.test(t)) topic = 'renewal';
    else if (/status|approval|approved|pending|my registration|already applied/.test(t)) topic = 'status';
    else if (/eligible|eligibility|who can join|non.?student|requirement|what do i need/.test(t)) topic = 'eligibility';
    else if (/what is ajira|what is the club|about ajira|ajira ni nini/.test(t)) topic = 'club';
    else if (/meet|meeting|thursday/.test(t)) topic = 'meetings';
    else if (/event|workshop|bootcamp|meetup|calendar|upcoming/.test(t)) topic = 'events';
    else if (/fee|fees|pay|mpesa|m-pesa|till|paybill|cost|price|ksh|kes|payment|free.*membership|membership.*free/.test(t)) topic = 'pay';
    else if (/join|register|signup|sign up|membership|become a member|how to apply/.test(t)) topic = 'join';
    else if (/benefit|what do i get|why join/.test(t)) topic = 'benefits';
    else if (/history|founder|who started/.test(t)) topic = 'history';
    else if (/projects?/.test(t)) topic = 'projects';
    else if (/partnership|sponsor/.test(t)) topic = 'partnerships';
    else if (/skill|learn|teach|course|web|design|market|content|code|training|data annotation|data analysis|cloud|build|portfolio|brand identity|outcome/.test(t)) topic = 'skills';
    else if (/get started|start the process|begin/.test(t)) topic = 'join';
    else if (/freelance|client|fiverr|upwork|earn|income/.test(t)) topic = 'freelancing';
    else if (/cert|badge/.test(t)) topic = 'cert';
    else if (/team|chair|exec|leader|antoney/.test(t)) topic = 'team';
    else if (/contact|reach|email|whatsapp|phone|call|human|person/.test(t)) topic = 'contact';
    else if (/where|location|campus|ruiru|mangu|zetech|place/.test(t)) topic = 'location';
    else if (/what can you do|help me/.test(t)) topic = 'more';
    if (topic === 'default') topic = 'page';
    return {
      topic,
      text: topic === 'page' || topic === 'project' ? currentPageAnswer()
        : topic === 'skills' && pageContext.topic === 'skillTrack' ? currentSkillAnswer()
          : topic === 'skillInterest' ? currentSkillInterestAnswer()
            : Q[topic] || Q.default,
      images: topic === 'images' ? pageImages() : null,
    };
  }

  const btn = document.getElementById('cb-btn'), box = document.getElementById('cb-box');
  const msgs = document.getElementById('cb-msgs'), inp = document.getElementById('cb-inp'), snd = document.getElementById('cb-snd'), cx = document.getElementById('cb-x'), quick = document.querySelector('.cb-quick');
  let open = false;
  let chatAudio = null;
  let lastTopic = '';
  let waitingForReply = false;

  const playChatSound = isReply => {
    const AudioContextType = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextType) return;
    try {
      if (!chatAudio) chatAudio = new AudioContextType();
      const play = () => {
        if (chatAudio.state !== 'running') return;
        const oscillator = chatAudio.createOscillator();
        const gain = chatAudio.createGain();
        const start = chatAudio.currentTime;
        oscillator.type = 'sine';
        oscillator.frequency.setValueAtTime(isReply ? 740 : 520, start);
        oscillator.frequency.exponentialRampToValueAtTime(isReply ? 520 : 740, start + .16);
        gain.gain.setValueAtTime(.0001, start);
        gain.gain.exponentialRampToValueAtTime(.08, start + .02);
        gain.gain.exponentialRampToValueAtTime(.0001, start + .24);
        oscillator.connect(gain);
        gain.connect(chatAudio.destination);
        oscillator.start(start);
        oscillator.stop(start + .26);
      };
      if (chatAudio.state === 'suspended') {
        chatAudio.resume().then(play).catch(error => console.error(error));
      } else {
        play();
      }
    } catch (error) {
      console.error(error);
    }
  };

  const addMsg = (text, who) => {
    const el = document.createElement('div'); el.className = `cb-msg ${who}`;
    if (who === 'usr') el.textContent = text;
    else el.innerHTML = text;
    msgs?.appendChild(el); if (msgs) msgs.scrollTop = msgs.scrollHeight;
  };
  const typing = () => { const t = document.createElement('div'); t.className = 'cb-typing'; t.id = 'cb-typ'; t.innerHTML = '<span></span><span></span><span></span>'; msgs?.appendChild(t); if (msgs) msgs.scrollTop = msgs.scrollHeight; };
  const rmTyp  = () => document.getElementById('cb-typ')?.remove();
  const showSuggestions = topic => {
    if (!quick) return;
    const items = suggestions[topic] || pageContext.questions || suggestions.general;
    quick.replaceChildren();
    items.forEach(text => {
      const suggestion = document.createElement('button');
      suggestion.type = 'button';
      suggestion.className = 'cb-q';
      suggestion.textContent = text;
      suggestion.addEventListener('click', () => send(text));
      quick.appendChild(suggestion);
    });
  };
  const reply = message => {
    if (waitingForReply) return;
    waitingForReply = true;
    if (inp) inp.disabled = true;
    if (snd) snd.disabled = true;
    quick?.querySelectorAll('button').forEach(button => { button.disabled = true; });
    typing();
    const answer = match(message);
    setTimeout(() => {
      rmTyp();
      addMsg(answer.text, 'bot');
      if (answer.images?.length) addImageMessage(answer.images);
      lastTopic = answer.topic;
      showSuggestions(answer.topic);
      playChatSound(true);
      waitingForReply = false;
      if (inp) inp.disabled = false;
      if (snd) snd.disabled = false;
    }, 550 + Math.min(message.length * 12, 700));
  };

  const addImageMessage = images => {
    if (!msgs) return;
    const bubble = document.createElement('div');
    bubble.className = 'cb-msg bot cb-msg-gallery';
    const gallery = document.createElement('div');
    gallery.className = 'cb-image-grid';
    images.forEach(item => {
      const source = safeChatUrl(item.source);
      const destination = safeChatUrl(item.link || item.source);
      if (!source || !destination) return;
      const card = document.createElement('a');
      card.className = 'cb-image-card';
      card.href = destination;
      card.setAttribute('aria-label', `View ${item.title}`);
      const image = document.createElement('img');
      image.src = source;
      image.alt = item.title;
      image.loading = 'lazy';
      const caption = document.createElement('span');
      caption.textContent = item.title;
      card.append(image, caption);
      gallery.appendChild(card);
    });
    if (!gallery.children.length) return;
    bubble.appendChild(gallery);
    msgs.appendChild(bubble);
    msgs.scrollTop = msgs.scrollHeight;
  };

  btn?.addEventListener('click', () => {
    open = !open; box?.classList.toggle('open', open); btn.querySelector('.dot')?.remove();
    btn.setAttribute('aria-expanded', String(open));
    box?.setAttribute('aria-hidden', String(!open));
    if (open && msgs && !msgs.children.length) {
      addMsg(`Hi! You’re on the ${escapeChatText(pageContext.label)}. ${pageContext.opening}`, 'bot');
      showSuggestions('page');
      document.getElementById('cb-context-status')?.replaceChildren(document.createTextNode(`Here to help with ${pageContext.label}`));
      inp?.focus();
    }
  });
  const closeChat = () => {
    open = false;
    box?.classList.remove('open');
    box?.setAttribute('aria-hidden', 'true');
    btn?.setAttribute('aria-expanded', 'false');
    btn?.focus();
  };
  cx?.addEventListener('click', closeChat);
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && open) closeChat();
  });
  const send = message => {
    const v = (message || inp?.value || '').trim();
    if (!v || waitingForReply) return;
    addMsg(v, 'usr');
    playChatSound(false);
    if (inp) inp.value = '';
    reply(v);
  };
  snd?.addEventListener('click', send);
  inp?.addEventListener('keydown', e => e.key === 'Enter' && send());
  document.querySelectorAll('.cb-q').forEach(q => q.addEventListener('click', () => send(q.textContent)));

  /* PHONE FORMAT */
  document.querySelectorAll('input[name="phone"]').forEach(i => i.addEventListener('input', function () {
    let v = this.value.replace(/\D/g, '');
    if (v.startsWith('254')) v = '0' + v.slice(3);
    if (v.length > 10) v = v.slice(0, 10);
    this.value = v;
  }));
  document.querySelectorAll('input[name="reg_number"]').forEach(i => i.addEventListener('input', function () { this.value = this.value.toUpperCase(); }));

});
