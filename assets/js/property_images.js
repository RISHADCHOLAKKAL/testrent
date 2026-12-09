/**
 * Reusable Multi-Image Drag-and-Drop, Preview, Primary Cover & Upload Progress Manager
 */
class PropertyImageManager {
  constructor(opts) {
    this.dropzone = document.getElementById(opts.dropzoneId);
    this.fileInput = document.getElementById(opts.inputId);
    this.newGrid = document.getElementById(opts.newGridId);
    this.primaryInput = document.getElementById(opts.primaryInputId);
    this.form = document.getElementById(opts.formId);
    this.progressWrap = document.getElementById(opts.progressWrapId);
    this.progressBar = document.getElementById(opts.progressBarId);
    this.dt = new DataTransfer();
    this.allowed = ['image/jpeg', 'image/png', 'image/webp'];
    this.maxBytes = 5 * 1024 * 1024;
    this.init();
  }

  init() {
    if (!this.dropzone || !this.fileInput) return;

    this.dropzone.addEventListener('click', () => this.fileInput.click());
    this.dropzone.addEventListener('dragover', (e) => {
      e.preventDefault();
      this.dropzone.classList.add('dragover');
    });
    this.dropzone.addEventListener('dragleave', () => this.dropzone.classList.remove('dragover'));
    this.dropzone.addEventListener('drop', (e) => {
      e.preventDefault();
      this.dropzone.classList.remove('dragover');
      this.addFiles(e.dataTransfer.files);
    });

    this.fileInput.addEventListener('change', () => {
      this.addFiles(this.fileInput.files);
    });

    if (this.form && this.progressWrap && this.progressBar) {
      this.form.addEventListener('submit', (e) => {
        if (this.dt.files.length === 0) return; // normal submit if no new files
        e.preventDefault();
        const xhr = new XMLHttpRequest();
        xhr.open('POST', this.form.action || window.location.href);
        this.progressWrap.style.display = 'block';
        xhr.upload.addEventListener('progress', (ev) => {
          if (ev.lengthComputable) {
            const pct = Math.round((ev.loaded / ev.total) * 100);
            this.progressBar.style.width = pct + '%';
          }
        });
        xhr.onload = () => {
          if (xhr.responseURL) {
            window.location.href = xhr.responseURL;
          } else {
            window.location.reload();
          }
        };
        xhr.onerror = () => {
          SmartHome.toast('Upload failed. Please try again.');
          this.progressWrap.style.display = 'none';
        };
        xhr.send(new FormData(this.form));
      });
    }
  }

  addFiles(fileList) {
    for (const f of fileList) {
      if (!this.allowed.includes(f.type)) {
        SmartHome.toast(`Unsupported file: ${f.name} (Only JPG, PNG, WEBP)`);
        continue;
      }
      if (f.size > this.maxBytes) {
        SmartHome.toast(`File too large: ${f.name} (Max 5 MB)`);
        continue;
      }
      this.dt.items.add(f);
    }
    this.fileInput.files = this.dt.files;
    if (!this.primaryInput.value && this.dt.files.length > 0) {
      this.primaryInput.value = 'new_0';
    }
    this.renderNewPreviews();
  }

  removeNewFile(index) {
    const next = new DataTransfer();
    Array.from(this.dt.files).forEach((f, idx) => {
      if (idx !== index) next.items.add(f);
    });
    this.dt = next;
    this.fileInput.files = this.dt.files;
    if (this.primaryInput.value === 'new_' + index) {
      this.primaryInput.value = this.dt.files.length > 0 ? 'new_0' : '';
    }
    this.renderNewPreviews();
  }

  setPrimary(choice) {
    this.primaryInput.value = choice;
    document.querySelectorAll('.img-preview-card').forEach(c => {
      c.classList.toggle('is-primary', c.dataset.choice === choice);
    });
    this.renderNewPreviews();
  }

  renderNewPreviews() {
    if (!this.newGrid) return;
    this.newGrid.innerHTML = '';
    Array.from(this.dt.files).forEach((f, idx) => {
      const choice = 'new_' + idx;
      const isPrim = this.primaryInput.value === choice;
      const card = document.createElement('div');
      card.className = 'img-preview-card' + (isPrim ? ' is-primary' : '');
      card.dataset.choice = choice;

      const url = URL.createObjectURL(f);
      card.innerHTML = `
        <img src="${url}" alt="">
        <button type="button" class="img-del-btn" title="Remove"><i class="fas fa-times"></i></button>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:4px;">
          <span class="badge badge-success" style="font-size:0.68rem;">New</span>
          <button type="button" class="btn btn-outline btn-sm set-prim-btn" style="padding:2px 7px;font-size:0.7rem;">
            ${isPrim ? '★ Primary' : 'Set Primary'}
          </button>
        </div>
      `;
      card.querySelector('.img-del-btn').addEventListener('click', () => this.removeNewFile(idx));
      card.querySelector('.set-prim-btn').addEventListener('click', () => this.setPrimary(choice));
      this.newGrid.appendChild(card);
    });
  }
}

