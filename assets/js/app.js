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
    if (btn && links) {
      btn.setAttribute('aria-expanded', 'false');
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = links.classList.toggle('open');
        btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      });
      links.querySelectorAll('a').forEach(a => {
        a.addEventListener('click', () => {
          links.classList.remove('open');
          btn.setAttribute('aria-expanded', 'false');
        });
      });
      document.addEventListener('click', (e) => {
        if (links.classList.contains('open') && !links.contains(e.target) && !btn.contains(e.target)) {
          links.classList.remove('open');
          btn.setAttribute('aria-expanded', 'false');
        }
      });
    }
    const sideBtn = document.getElementById('sideToggle');
    const side = document.getElementById('dashSidebar');
    if (sideBtn && side) {
      sideBtn.setAttribute('aria-expanded', 'false');
      sideBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = side.classList.toggle('open');
        sideBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      });
      document.addEventListener('click', (e) => {
        if (window.innerWidth <= 1024 && side.classList.contains('open') && !side.contains(e.target) && !sideBtn.contains(e.target)) {
          side.classList.remove('open');
          sideBtn.setAttribute('aria-expanded', 'false');
        }
      });
    }
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        if (links) links.classList.remove('open');
        if (side) side.classList.remove('open');
      }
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
    setTimeout(() => item.remove(), 3400);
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
