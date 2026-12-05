/**
 * SMART HOME – Global Frontend Interactions
 */
const SmartHome = {
  baseUrl: window.APP_BASE_URL || '/rental_project',
  csrfToken: window.CSRF_TOKEN || '',

  init() {
    this.initNavToggle();
    this.initCompareBar();
  },

  initNavToggle() {
    const btn = document.getElementById('navToggle');
    const links = document.getElementById('navLinks');
    if (btn && links) {
      btn.addEventListener('click', () => links.classList.toggle('open'));
    }
    const sideBtn = document.getElementById('sideToggle');
    const side = document.getElementById('dashSidebar');
    if (sideBtn && side) {
      sideBtn.addEventListener('click', () => side.classList.toggle('open'));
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
      }
    } catch (err) {
      console.error('Favorite toggle error:', err);
    }
  },

  getCompareList() {
    try {
      return JSON.parse(localStorage.getItem('sh_compare_ids') || '[]');
    } catch { return []; }
  },

  toggleCompare(propertyId) {
    let list = this.getCompareList();
    const id = Number(propertyId);
    if (list.includes(id)) {
      list = list.filter(x => x !== id);
    } else {
      if (list.length >= 4) {
        alert('You can compare up to 4 properties at a time.');
        return;
      }
      list.push(id);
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

