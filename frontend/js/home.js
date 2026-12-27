/**
 * Logika Halaman Utama FlipPlay (index.html)
 * - Mengambil katalog publik dari GET /api/media (dengan filter & pagination)
 * - Menampilkan detail media & URL thumbnail dari API
 * - Mendukung aksi protected "Simpan ke Koleksi" (POST /api/users/{id}/collection)
 *   untuk memverifikasi alur JWT & penanganan 401 saat token dihapus/kedaluwarsa.
 */

let currentPage = 1;
let currentFilters = { title: '', type: '', genre: '' };
let userCollectionIds = new Set();
let userCollectionItems = [];
let activeView = 'catalog'; // 'catalog' | 'collection'

function updateCollectionCountUi() {
    const countEl = document.getElementById('collection-count');
    const tabBtn = document.getElementById('btn-tab-collection');
    if (countEl) countEl.textContent = String(userCollectionItems.length);
    if (tabBtn) tabBtn.hidden = !isAuthenticated();
}

function setActiveView(view) {
    activeView = view;
    const isCollection = view === 'collection';

    const catalogTabBtn = document.getElementById('btn-tab-catalog');
    const collectionTabBtn = document.getElementById('btn-tab-collection');
    const navCatalog = document.getElementById('nav-catalog');
    const navCollection = document.getElementById('nav-my-collection');
    const headingEl = document.getElementById('catalog-heading');
    const subtitleEl = document.getElementById('catalog-subtitle');
    const filterForm = document.getElementById('filter-form');
    const paginationEl = document.getElementById('pagination');

    if (catalogTabBtn) catalogTabBtn.className = `btn ${isCollection ? 'btn-secondary' : 'btn-primary'} btn-sm`;
    if (collectionTabBtn) collectionTabBtn.className = `btn ${isCollection ? 'btn-primary' : 'btn-secondary'} btn-sm`;
    if (navCatalog) navCatalog.classList.toggle('active', !isCollection);
    if (navCollection) navCollection.classList.toggle('active', isCollection);
    if (filterForm) filterForm.hidden = isCollection;
    if (paginationEl) paginationEl.hidden = isCollection;

    if (headingEl) headingEl.textContent = isCollection ? 'Koleksi Saya' : 'Katalog Media';
    if (subtitleEl) {
        subtitleEl.textContent = isCollection
            ? 'Daftar anime, manga, dan novel yang telah Anda simpan ke koleksi pribadi.'
            : 'Konten terbaru yang diunggah dari Creator Studio otomatis tampil di urutan pertama.';
    }
}

function buildMediaQuery(page) {
    const params = new URLSearchParams();
    params.set('page', String(page));
    if (currentFilters.title) params.set('title', currentFilters.title);
    if (currentFilters.type) params.set('type', currentFilters.type);
    if (currentFilters.genre) params.set('genre', currentFilters.genre);
    return `/media?${params.toString()}`;
}

async function loadUserCollectionIds(strictAuth = false) {
    const user = getStoredUser();
    if (!isAuthenticated() || !user?.id) {
        userCollectionIds = new Set();
        userCollectionItems = [];
        updateCollectionCountUi();
        return;
    }

    try {
        const result = await apiFetch(`/users/${user.id}/collection`, {
            skipAuthRedirect: !strictAuth,
        });
        const items = Array.isArray(result?.collection)
            ? result.collection
            : Array.isArray(result?.data)
                ? result.data
                : [];
        userCollectionItems = items;
        userCollectionIds = new Set(items.map((item) => Number(item.id)));
        updateCollectionCountUi();
    } catch (error) {
        if (strictAuth) throw error;
        // Biarkan kosong jika gagal agar katalog publik tetap tampil
    }
}

async function loadMyCollectionView() {
    if (!isAuthenticated()) {
        handleExpiredSession('Silakan login terlebih dahulu untuk melihat koleksi Anda.');
        return;
    }

    setActiveView('collection');
    const loadingEl = document.getElementById('catalog-loading');
    const emptyEl = document.getElementById('catalog-empty');
    const gridEl = document.getElementById('media-grid');
    const bannerEl = document.getElementById('catalog-banner');

    showBanner(bannerEl, '');
    if (loadingEl) loadingEl.hidden = false;
    if (emptyEl) emptyEl.hidden = true;
    if (gridEl) gridEl.innerHTML = '';

    try {
        await loadUserCollectionIds(true);
        if (userCollectionItems.length === 0) {
            if (emptyEl) {
                emptyEl.innerHTML = '<p>Koleksi Anda masih kosong. Klik tombol <strong>+ Koleksi</strong> pada halaman Semua Katalog untuk menyimpan media.</p>';
                emptyEl.hidden = false;
            }
            return;
        }
        renderMediaCards(userCollectionItems);
    } catch (error) {
        if (error.status !== 401) {
            showBanner(bannerEl, `Gagal memuat koleksi: ${error.message}`, 'error');
        }
    } finally {
        if (loadingEl) loadingEl.hidden = true;
    }
}

function renderMediaCards(items) {
    const gridEl = document.getElementById('media-grid');
    if (!gridEl) return;

    const loggedIn = isAuthenticated();

    gridEl.innerHTML = items.map((media) => {
        const thumbUrl = safeUrl(media.thumbnail_url);
        const safeTitle = escapeHtml(media.title);
        const safeType = escapeHtml(media.type);
        const safeGenre = escapeHtml(media.genre);
        const safeCreator = escapeHtml(media.creator || 'Tidak diketahui');
        const safeYear = escapeHtml(media.release_year);
        const safeRating = Number.isFinite(Number(media.rating)) ? Number(media.rating).toFixed(1) : '-';
        const inCollection = userCollectionIds.has(Number(media.id));

        const thumbHtml = thumbUrl
            ? `<img src="${escapeHtml(thumbUrl)}" alt="${safeTitle}" loading="lazy">`
            : `<div class="media-thumb-placeholder"><div><strong>${escapeHtml((media.title || 'FP').slice(0, 2).toUpperCase())}</strong><span>Belum ada cover</span></div></div>`;

        const collectionBtnLabel = inCollection ? 'Di Koleksi' : '+ Koleksi';
        const collectionBtnClass = inCollection ? 'btn-secondary' : 'btn-primary';

        return `
            <article class="media-card">
                <div class="media-thumb">
                    ${thumbHtml}
                    <span class="badge-type">${safeType}</span>
                    <span class="badge-rating">&#9733; ${safeRating}</span>
                </div>
                <div class="media-body">
                    <h3 class="media-title" title="${safeTitle}">${safeTitle}</h3>
                    <div class="media-meta">
                        <span class="meta-tag">${safeGenre}</span>
                        <span>${safeYear}</span>
                    </div>
                    <div class="media-creator">Oleh ${safeCreator}</div>
                    <div class="media-actions">
                        <button type="button" class="btn btn-secondary btn-sm" data-action="detail" data-id="${Number(media.id)}">
                            Detail
                        </button>
                        ${loggedIn ? `
                            <button
                                type="button"
                                class="btn ${collectionBtnClass} btn-sm"
                                data-action="${inCollection ? 'remove-collection' : 'add-collection'}"
                                data-id="${Number(media.id)}"
                            >
                                ${collectionBtnLabel}
                            </button>
                        ` : ''}
                    </div>
                </div>
            </article>
        `;
    }).join('');
}

function renderPagination(meta) {
    const paginationEl = document.getElementById('pagination');
    const statTotalEl = document.getElementById('stat-total-media');
    const statPageEl = document.getElementById('stat-page-info');

    if (statTotalEl) statTotalEl.textContent = meta?.total ?? '-';
    if (statPageEl) statPageEl.textContent = meta ? `${meta.current_page}/${meta.last_page}` : '-';

    if (!paginationEl || !meta || meta.last_page <= 1) {
        if (paginationEl) paginationEl.innerHTML = '';
        return;
    }

    paginationEl.innerHTML = '';

    const prevBtn = document.createElement('button');
    prevBtn.type = 'button';
    prevBtn.className = 'btn btn-secondary btn-sm';
    prevBtn.textContent = '← Sebelumnya';
    prevBtn.disabled = meta.current_page <= 1;
    prevBtn.addEventListener('click', () => loadCatalog(meta.current_page - 1));
    paginationEl.appendChild(prevBtn);

    const info = document.createElement('span');
    info.className = 'pagination-info';
    info.textContent = `Halaman ${meta.current_page} dari ${meta.last_page}`;
    paginationEl.appendChild(info);

    const nextBtn = document.createElement('button');
    nextBtn.type = 'button';
    nextBtn.className = 'btn btn-secondary btn-sm';
    nextBtn.textContent = 'Berikutnya →';
    nextBtn.disabled = meta.current_page >= meta.last_page;
    nextBtn.addEventListener('click', () => loadCatalog(meta.current_page + 1));
    paginationEl.appendChild(nextBtn);
}

async function loadCatalog(page = 1) {
    currentPage = page;
    const loadingEl = document.getElementById('catalog-loading');
    const emptyEl = document.getElementById('catalog-empty');
    const gridEl = document.getElementById('media-grid');
    const bannerEl = document.getElementById('catalog-banner');
    const filterBtn = document.getElementById('btn-filter-submit');

    showBanner(bannerEl, '');
    if (loadingEl) loadingEl.hidden = false;
    if (emptyEl) emptyEl.hidden = true;
    if (gridEl) gridEl.innerHTML = '';
    setButtonLoading(filterBtn, true, 'Mencari...');

    try {
        const result = await apiFetch(buildMediaQuery(page), { skipAuthRedirect: true });
        const items = Array.isArray(result?.data) ? result.data : [];

        if (items.length === 0) {
            if (emptyEl) emptyEl.hidden = false;
            renderPagination(result?.meta);
            return;
        }

        renderMediaCards(items);
        renderPagination(result?.meta);
    } catch (error) {
        showBanner(bannerEl, `Gagal memuat katalog: ${error.message}`, 'error');
    } finally {
        if (loadingEl) loadingEl.hidden = true;
        setButtonLoading(filterBtn, false);
    }
}

async function openDetailModal(mediaId) {
    const modal = document.getElementById('detail-modal');
    const titleEl = document.getElementById('detail-title');
    const subtitleEl = document.getElementById('detail-subtitle');
    const contentEl = document.getElementById('detail-content');

    if (!modal || !contentEl) return;

    modal.hidden = false;
    titleEl.textContent = 'Memuat detail...';
    subtitleEl.textContent = '';
    contentEl.innerHTML = `<div class="loading-state"><span class="spinner"></span><span>Mengambil data media dari API...</span></div>`;

    try {
        const result = await apiFetch(`/media/${mediaId}`, { skipAuthRedirect: true });
        const media = result?.data || result;
        const thumbUrl = safeUrl(media.thumbnail_url);

        titleEl.textContent = media.title || 'Detail Media';
        subtitleEl.textContent = `${media.type || '-'} • ${media.genre || '-'} • ${media.release_year || '-'}`;

        const coverHtml = thumbUrl
            ? `<img src="${escapeHtml(thumbUrl)}" alt="${escapeHtml(media.title)}" class="detail-cover">`
            : `<div class="detail-cover media-thumb-placeholder"><div><strong>${escapeHtml((media.title || 'FP').slice(0, 2).toUpperCase())}</strong><span>Tanpa thumbnail</span></div></div>`;

        const collectors = Array.isArray(media.collected_by) ? media.collected_by : [];
        const collectorsHtml = collectors.length > 0
            ? collectors.map((u) => `<span class="meta-tag">${escapeHtml(u.name || u.username)}</span>`).join(' ')
            : '<span class="field-hint">Belum ada pengguna yang mengoleksi.</span>';

        contentEl.innerHTML = `
            <div class="detail-grid">
                <div>${coverHtml}</div>
                <div>
                    <p><strong>Creator / Studio:</strong> ${escapeHtml(media.creator || '-')}</p>
                    <p><strong>Rating:</strong> &#9733; ${escapeHtml(media.rating)}</p>
                    <p><strong>Status:</strong> <span class="status-pill status-${escapeHtml((media.status || '').toLowerCase())}">${escapeHtml(media.status || '-')}</span></p>
                    <p><strong>URL File Upload:</strong> ${thumbUrl
                        ? `<a href="${escapeHtml(thumbUrl)}" target="_blank" rel="noopener noreferrer">${escapeHtml(thumbUrl)}</a>`
                        : '<span class="field-hint">Belum diunggah</span>'
                    }</p>
                    <div>
                        <strong>Dikoleksi oleh (${collectors.length}):</strong>
                        <div class="media-meta" style="margin-top:0.45rem;">${collectorsHtml}</div>
                    </div>
                </div>
            </div>
        `;
    } catch (error) {
        contentEl.innerHTML = `<div class="alert alert-error">${escapeHtml(error.message)}</div>`;
    }
}

async function handleAddToCollection(mediaId, button) {
    const user = getStoredUser();
    if (!isAuthenticated() || !user?.id) {
        handleExpiredSession('Silakan login terlebih dahulu untuk menambahkan media ke koleksi.');
        return;
    }

    setButtonLoading(button, true, '...');
    try {
        await apiFetch(`/users/${user.id}/collection`, {
            method: 'POST',
            body: JSON.stringify({ media_id: Number(mediaId) }),
        });
        await loadUserCollectionIds(false);
        showToast('Media berhasil ditambahkan ke koleksi Anda.', 'success');
        if (activeView === 'collection') {
            await loadMyCollectionView();
        } else {
            await loadCatalog(currentPage);
        }
    } catch (error) {
        if (error.status !== 401) {
            showToast(error.message || 'Gagal menambahkan ke koleksi.', 'error');
            setButtonLoading(button, false);
        }
    }
}

async function handleRemoveFromCollection(mediaId, button) {
    const user = getStoredUser();
    if (!isAuthenticated() || !user?.id) {
        handleExpiredSession('Silakan login terlebih dahulu untuk mengubah koleksi.');
        return;
    }

    setButtonLoading(button, true, '...');
    try {
        await apiFetch(`/users/${user.id}/collection/${mediaId}`, {
            method: 'DELETE',
        });
        await loadUserCollectionIds(false);
        showToast('Media dihapus dari koleksi Anda.', 'info');
        if (activeView === 'collection') {
            await loadMyCollectionView();
        } else {
            await loadCatalog(currentPage);
        }
    } catch (error) {
        if (error.status !== 401) {
            showToast(error.message || 'Gagal menghapus dari koleksi.', 'error');
            setButtonLoading(button, false);
        }
    }
}

document.addEventListener('DOMContentLoaded', async () => {
    const filterForm = document.getElementById('filter-form');
    const resetBtn = document.getElementById('btn-filter-reset');
    const refreshBtn = document.getElementById('btn-refresh-media');
    const catalogTabBtn = document.getElementById('btn-tab-catalog');
    const collectionTabBtn = document.getElementById('btn-tab-collection');
    const navCollection = document.getElementById('nav-my-collection');
    const gridEl = document.getElementById('media-grid');
    const modal = document.getElementById('detail-modal');
    const closeModalBtn = document.getElementById('btn-close-detail');

    catalogTabBtn?.addEventListener('click', () => {
        setActiveView('catalog');
        loadCatalog(currentPage);
    });

    collectionTabBtn?.addEventListener('click', () => {
        loadMyCollectionView();
    });

    navCollection?.addEventListener('click', (event) => {
        event.preventDefault();
        loadMyCollectionView();
    });

    filterForm?.addEventListener('submit', (event) => {
        event.preventDefault();
        currentFilters = {
            title: filterForm.title.value.trim(),
            type: filterForm.type.value,
            genre: filterForm.genre.value.trim(),
        };
        setActiveView('catalog');
        loadCatalog(1);
    });

    resetBtn?.addEventListener('click', () => {
        filterForm?.reset();
        currentFilters = { title: '', type: '', genre: '' };
        setActiveView('catalog');
        loadCatalog(1);
    });

    refreshBtn?.addEventListener('click', () => {
        if (activeView === 'collection') {
            loadMyCollectionView();
        } else {
            loadCatalog(currentPage);
        }
    });

    gridEl?.addEventListener('click', (event) => {
        const btn = event.target.closest('button[data-action]');
        if (!btn) return;
        const action = btn.dataset.action;
        const id = btn.dataset.id;

        if (action === 'detail') openDetailModal(id);
        if (action === 'add-collection') handleAddToCollection(id, btn);
        if (action === 'remove-collection') handleRemoveFromCollection(id, btn);
    });

    closeModalBtn?.addEventListener('click', () => {
        if (modal) modal.hidden = true;
    });

    modal?.addEventListener('click', (event) => {
        if (event.target === modal) modal.hidden = true;
    });

    updateCollectionCountUi();
    await loadUserCollectionIds(false);

    if (window.location.hash === '#koleksi' && isAuthenticated()) {
        await loadMyCollectionView();
    } else {
        setActiveView('catalog');
        await loadCatalog(1);
    }
});
