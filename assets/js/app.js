/**
 * SMART HOME v2.0 – Animations, Theme Switcher, PWA, Toasts & Confetti
 */
const SmartHome = {
  baseUrl: window.APP_BASE_URL ?? '',
  csrfToken: window.CSRF_TOKEN || '',

  init() {
    this.initTheme();
    this.initNavToggle();
    this.initStickyHeader();
    this.initTopNotifs();
    this.initCompareBar();
    this.initScrollReveal();
    this.initCounters();
    this.initCardTilt();
    this.registerSW();
  },

  initStickyHeader() {
    const nav = document.querySelector('.navbar');
    if (!nav) return;
    const onScroll = () => nav.classList.toggle('navbar--scrolled', window.scrollY > 10);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  },

  initTheme() {
    const applyMeta = (t) => {
      const meta = document.querySelector('meta[name="theme-color"]');
      if (meta) meta.setAttribute('content', t === 'dark' ? '#0E1813' : '#214E3D');
    };
    const saved = localStorage.getItem('sh_theme') || 'light';
    document.documentElement.setAttribute('data-theme', saved);
    applyMeta(saved);
    const btn = document.getElementById('themeToggle');
    if (btn) {
      btn.innerHTML = saved === 'dark' ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
      btn.title = saved === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode';
      btn.addEventListener('click', () => {
        const cur = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', cur);
        localStorage.setItem('sh_theme', cur);
        applyMeta(cur);
        btn.innerHTML = cur === 'dark' ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
        btn.title = cur === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode';
        window.dispatchEvent(new CustomEvent('sh:themechange', { detail: { theme: cur } }));
      });
    }
  },

  registerSW() {
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register(`${this.baseUrl}/sw.js`).catch(() => { });
    }
  },

  initNavToggle() {
    const btn = document.getElementById('navToggle');
    const links = document.getElementById('navLinks');
    const side = document.getElementById('dashSidebar');
    const sideClose = document.getElementById('sideCloseBtn');
    const backdrop = document.getElementById('navBackdrop');

    const closeAll = () => {
      if (links) links.classList.remove('open');
      if (side) side.classList.remove('open');
      if (backdrop) backdrop.classList.remove('open');
      document.body.classList.remove('nav-drawer-open');
      if (btn) btn.setAttribute('aria-expanded', 'false');
    };

    if (btn) {
      btn.setAttribute('aria-expanded', 'false');
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const useDrawer = Boolean(side && window.innerWidth <= 1024);
        const target = useDrawer ? side : links;
        if (!target) return;
        const willOpen = !target.classList.contains('open');
        closeAll();
        if (willOpen) {
          target.classList.add('open');
          if (backdrop) backdrop.classList.add('open');
          document.body.classList.add('nav-drawer-open');
          btn.setAttribute('aria-expanded', 'true');
        }
      });
    }

    if (sideClose) {
      sideClose.addEventListener('click', (e) => {
        e.stopPropagation();
        closeAll();
      });
    }
    if (backdrop) {
      backdrop.addEventListener('click', closeAll);
    }
    if (links) {
      links.querySelectorAll('a').forEach(a => a.addEventListener('click', closeAll));
    }
    if (side) {
      side.querySelectorAll('a').forEach(a => {
        a.addEventListener('click', () => {
          if (window.innerWidth <= 1024) closeAll();
        });
      });
    }
    document.addEventListener('click', (e) => {
      const openNav = (links && links.classList.contains('open')) || (side && side.classList.contains('open'));
      if (!openNav) return;
      if ((links && links.contains(e.target)) || (side && side.contains(e.target)) || (btn && btn.contains(e.target))) return;
      closeAll();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeAll();
    });
    window.addEventListener('resize', () => {
      if (window.innerWidth > 1024) closeAll();
    });
  },

  initScrollReveal() {
    const els = document.querySelectorAll('.reveal');
    if (!els.length) return;
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry, idx) => {
        if (entry.isIntersecting) {
          setTimeout(() => entry.target.classList.add('visible'), idx * 55);
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08 });
    els.forEach(el => io.observe(el));
  },

  initCounters() {
    document.querySelectorAll('[data-count]').forEach(el => {
      const target = parseFloat(el.dataset.count || '0');
      if (!target) return;
      const prefix = el.dataset.prefix || '';
      const suffix = el.dataset.suffix || '';
      const duration = 850;
      const start = performance.now();
      const step = (now) => {
        const p = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - p, 3);
        const val = Math.round(target * eased);
        el.textContent = prefix + val.toLocaleString('en-IN') + suffix;
        if (p < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    });
  },

  initCardTilt() {
    if (window.matchMedia('(pointer: coarse)').matches) return;
    document.querySelectorAll('.prop-card').forEach(card => {
      card.addEventListener('mousemove', (e) => {
        const rect = card.getBoundingClientRect();
        const x = ((e.clientX - rect.left) / rect.width - 0.5) * 4;
        const y = ((e.clientY - rect.top) / rect.height - 0.5) * -4;
        card.style.transform = `perspective(700px) rotateX(${y}deg) rotateY(${x}deg) translateY(-4px)`;
      });
      card.addEventListener('mouseleave', () => {
        card.style.transform = '';
      });
    });
  },

  initTopNotifs() {
    const stack = document.getElementById('topNotifStack');
    if (!stack) return;

    const decrementBadge = () => {
      const badge = document.getElementById('navNotifBadge');
      if (!badge) return;
      const cur = parseInt(badge.textContent || '0', 10);
      if (cur <= 1) badge.remove();
      else badge.textContent = String(cur - 1);
    };

    stack.querySelectorAll('.top-notif-card').forEach((card, idx) => {
      const baseDelay = parseInt(card.dataset.autoHide || '4500', 10) + idx * 450;
      let remaining = baseDelay;
      let startedAt = Date.now();
      let timerId = null;

      card.style.setProperty('--notif-duration', `${baseDelay}ms`);

      const hideCard = (markRead) => {
        if (card.dataset.closing === '1') return;
        card.dataset.closing = '1';
        clearTimeout(timerId);
        card.classList.add('is-hiding');

        if (markRead && card.dataset.notifId && card.dataset.dismissUrl) {
          const body = new URLSearchParams({
            csrf_token: this.csrfToken,
            action: 'dismiss_one',
            notif_id: card.dataset.notifId,
            ajax: '1'
          });
          fetch(card.dataset.dismissUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
          }).catch(() => {});
          decrementBadge();
        }

        setTimeout(() => {
          card.remove();
          if (stack.children.length === 0) stack.remove();
        }, 280);
      };

      const startTimer = (ms) => {
        clearTimeout(timerId);
        startedAt = Date.now();
        timerId = setTimeout(() => hideCard(false), Math.max(800, ms));
      };

      const pauseTimer = () => {
        clearTimeout(timerId);
        remaining = Math.max(1200, remaining - (Date.now() - startedAt));
        card.classList.add('is-paused');
      };

      const resumeTimer = () => {
        card.classList.remove('is-paused');
        startTimer(remaining);
      };

      const closeBtn = card.querySelector('[data-notif-close]');
      if (closeBtn) {
        closeBtn.addEventListener('click', () => hideCard(true));
      }

      card.addEventListener('mouseenter', pauseTimer);
      card.addEventListener('mouseleave', resumeTimer);
      startTimer(remaining);
    });
  },

  toast(message) {
    let container = document.getElementById('toastContainer');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toastContainer';
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
    const item = document.createElement('div');
    item.className = 'toast-item';
    item.textContent = message;
    container.appendChild(item);
    setTimeout(() => {
      item.classList.add('is-hiding');
      setTimeout(() => item.remove(), 260);
    }, 3400);
  },

  confetti() {
    const colors = ['#F06A4E', '#214E3D', '#4F7B66', '#FBBF24', '#38BDF8'];
    for (let i = 0; i < 48; i++) {
      const dot = document.createElement('div');
      dot.style.cssText = `
        position:fixed; top:-10px; left:${Math.random() * 100}vw; width:9px; height:9px;
        background:${colors[i % colors.length]}; border-radius:2px; z-index:9999; pointer-events:none;
        transition: transform ${1.2 + Math.random()}s ease-out, opacity 1.6s ease;
      `;
      document.body.appendChild(dot);
      requestAnimationFrame(() => {
        dot.style.transform = `translateY(${90 + Math.random() * 20}vh) rotate(${Math.random() * 540}deg)`;
        dot.style.opacity = '0';
      });
      setTimeout(() => dot.remove(), 2200);
    }
  },

  async toggleFavorite(propertyId, btnEl) {
    try {
      const res = await fetch(`${this.baseUrl}/api/favorites.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': this.csrfToken },
        body: JSON.stringify({ property_id: propertyId })
      });
      const data = await res.json();
      if (data.login_required) {
        window.location.href = `${this.baseUrl}/auth/login.php`;
        return;
      }
      if (data.ok && btnEl) {
        btnEl.classList.toggle('active', data.favorited);
        this.toast(data.favorited ? 'Saved to your Watchlist!' : 'Removed from Watchlist');
      }
    } catch (err) {
      console.error('Favorite toggle error:', err);
    }
  },

  getCompareList() {
    try { return JSON.parse(localStorage.getItem('sh_compare_ids') || '[]'); } catch { return []; }
  },

  toggleCompare(propertyId) {
    let list = this.getCompareList();
    const id = Number(propertyId);
    if (list.includes(id)) {
      list = list.filter(x => x !== id);
      this.toast('Removed from comparison');
    } else {
      if (list.length >= 4) {
        this.toast('Maximum 4 properties can be compared');
        return;
      }
      list.push(id);
      this.toast('Added to comparison (' + list.length + '/4)');
    }
    localStorage.setItem('sh_compare_ids', JSON.stringify(list));
    this.initCompareBar();
  },

  initCompareBar() {
    const bar = document.getElementById('compareBar');
    const countEl = document.getElementById('compareCount');
    const linkEl = document.getElementById('compareLink');
    if (!bar) return;
    const list = this.getCompareList();
    if (list.length > 0) {
      bar.style.display = 'flex';
      countEl.textContent = list.length;
      linkEl.href = `${this.baseUrl}/public/compare.php?ids=${list.join(',')}`;
    } else {
      bar.style.display = 'none';
    }
  },

  clearCompare() {
    localStorage.removeItem('sh_compare_ids');
    this.initCompareBar();
  }
};

document.addEventListener('DOMContentLoaded', () => SmartHome.init());
