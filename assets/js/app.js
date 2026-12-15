document.addEventListener('DOMContentLoaded', function () {
    // Toggle Sidebar Mobile (Tailwind drawer)
    var menuToggle = document.getElementById('menuToggle');
    var sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
    var sidebar = document.getElementById('sidebar');
    var backdrop = document.getElementById('sidebarBackdrop');

    function openSidebar() {
        if (sidebar) sidebar.classList.remove('-translate-x-full');
        if (backdrop) backdrop.classList.remove('hidden');
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.add('-translate-x-full');
        if (backdrop) backdrop.classList.add('hidden');
    }

    if (menuToggle && sidebar && backdrop) {
        menuToggle.addEventListener('click', function () {
            if (sidebar.classList.contains('-translate-x-full')) {
                openSidebar();
            } else {
                closeSidebar();
            }
        });
        backdrop.addEventListener('click', closeSidebar);
    }
    if (sidebarCloseBtn) {
        sidebarCloseBtn.addEventListener('click', closeSidebar);
    }

    // Lightbox Preview Foto
    var lightbox = document.getElementById('photoLightbox');
    var lightboxImg = document.getElementById('lightboxImg');
    var lightboxCaption = document.getElementById('lightboxCaption');
    var lightboxClose = document.getElementById('lightboxClose');

    function closeLightbox() {
        if (!lightbox) return;
        lightbox.classList.add('hidden');
        lightbox.classList.remove('flex');
        lightbox.setAttribute('aria-hidden', 'true');
    }

    document.querySelectorAll('[data-lightbox]').forEach(function (img) {
        img.addEventListener('click', function () {
            if (!lightbox || !lightboxImg) return;
            lightboxImg.src = img.getAttribute('src');
            if (lightboxCaption) {
                lightboxCaption.textContent = img.getAttribute('data-caption') || img.getAttribute('alt') || '';
            }
            lightbox.classList.remove('hidden');
            lightbox.classList.add('flex');
            lightbox.setAttribute('aria-hidden', 'false');
        });
    });

    if (lightboxClose && lightbox) {
        lightboxClose.addEventListener('click', closeLightbox);
        lightbox.addEventListener('click', function (e) {
            if (e.target === lightbox) {
                closeLightbox();
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !lightbox.classList.contains('hidden')) {
                closeLightbox();
            }
        });
    }

    // Preview multi-foto sebelum upload
    var photoInput = document.getElementById('fotoInput');
    var previewContainer = document.getElementById('photoPreviewGrid');

    if (photoInput && previewContainer) {
        photoInput.addEventListener('change', function () {
            previewContainer.innerHTML = '';
            var files = Array.from(photoInput.files || []);
            if (files.length > 5) {
                alert('Maksimal 5 foto yang dapat diunggah sekaligus.');
            }
            files.slice(0, 5).forEach(function (file) {
                if (!file.type.startsWith('image/')) return;
                var reader = new FileReader();
                reader.onload = function (ev) {
                    var card = document.createElement('div');
                    card.className = 'overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-2xs';
                    var img = document.createElement('img');
                    img.src = ev.target.result;
                    img.alt = file.name;
                    img.className = 'h-28 w-full object-cover';
                    var cap = document.createElement('div');
                    cap.className = 'truncate border-t border-zinc-100 px-2.5 py-1.5 text-[11px] font-medium text-zinc-600';
                    cap.textContent = file.name;
                    card.appendChild(img);
                    card.appendChild(cap);
                    previewContainer.appendChild(card);
                };
                reader.readAsDataURL(file);
            });
        });
    }

    // Konfirmasi aksi form/tombol
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            var msg = el.getAttribute('data-confirm') || 'Yakin melanjutkan aksi ini?';
            if (!confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // Quick-fill akun demo pada halaman login
    document.querySelectorAll('[data-demo-email]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var emailField = document.getElementById('email');
            var passField = document.getElementById('password');
            if (emailField && passField) {
                emailField.value = btn.getAttribute('data-demo-email');
                passField.value = btn.getAttribute('data-demo-pass');
            }
        });
    });
});
