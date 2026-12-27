/**
 * Logika Halaman Creator Studio (creator-studio.html)
 * - Dilindungi oleh Route Guard (requireCreatorGuard)
 * - CRUD lengkap: GET, POST (FormData + file upload), PATCH (method spoofing + FormData), DELETE
 * - Validasi per field (HTTP 422) & penanganan 401/403 tanpa crash
 * - Pencegahan double-submit & loading state pada setiap proses
 */

let studioPage = 1;
let studioItemsCache = new Map();
let previewObjectUrl = null;

function revokePreviewUrl() {
    if (previewObjectUrl) {
        URL.revokeObjectURL(previewObjectUrl);
        previewObjectUrl = null;
    }
}

function setThumbnailPreview(src, metaText) {
    const box = document.getElementById('thumbnail-preview');
    const img = document.getElementById('thumbnail-preview-img');
    const meta = document.getElementById('thumbnail-preview-meta');

    if (!box || !img || !meta) return;

    if (!src) {
        box.hidden = true;
        img.src = '';
        meta.textContent = '';
        return;
    }

    img.src = src;
    meta.textContent = metaText || '';
    box.hidden = false;
}

function resetFormMode() {
    const form = document.getElementById('media-form');
    const editingIdEl = document.getElementById('editing-id');
    const headingEl = document.getElementById('form-heading');
    const subtitleEl = document.getElementById('form-subtitle');
    const submitBtn = document.getElementById('btn-submit-media');
    const cancelBtn = document.getElementById('btn-cancel-edit');
    const formBanner = document.getElementById('form-banner');

    if (form) {
        form.reset();
        clearFieldErrors(form);
    }
    if (editingIdEl) editingIdEl.value = '';
    if (headingEl) headingEl.textContent = 'Tambah Konten Baru';
    if (subtitleEl) subtitleEl.textContent = 'Mendukung upload thumbnail JPG, PNG, atau WebP (maks. 2MB).';
    if (submitBtn) {
        delete submitBtn.dataset.originalHtml;
        submitBtn.innerHTML = 'Simpan Konten';
    }
    if (cancelBtn) cancelBtn.hidden = true;
    showBanner(formBanner, '');
    revokePreviewUrl();
    setThumbnailPreview('', '');
}

function enterEditMode(media) {
    const form = document.getElementById('media-form');
    const editingIdEl = document.getElementById('editing-id');
    const headingEl = document.getElementById('form-heading');
    const subtitleEl = document.getElementById('form-subtitle');
    const submitBtn = document.getElementById('btn-submit-media');
    const cancelBtn = document.getElementById('btn-cancel-edit');
    const formBanner = document.getElementById('form-banner');

    if (!form || !media) return;

    clearFieldErrors(form);
    showBanner(formBanner, '');

    editingIdEl.value = String(media.id);
    form.title.value = media.title || '';
    form.type.value = media.type || '';
    form.genre.value = media.genre || '';
    form.release_year.value = media.release_year ?? '';
    form.rating.value = media.rating ?? '';
    form.creator.value = media.creator || '';
    form.status.value = media.status || 'Completed';
    form.thumbnail.value = '';

    headingEl.textContent = `Edit Konten #${media.id}`;
    subtitleEl.textContent = 'Kosongkan input thumbnail jika tidak ingin mengganti gambar lama.';
    delete submitBtn.dataset.originalHtml;
    submitBtn.innerHTML = 'Perbarui Konten';
    cancelBtn.hidden = false;

    revokePreviewUrl();
    const existingUrl = safeUrl(media.thumbnail_url);
    if (existingUrl) {
        setThumbnailPreview(existingUrl, `Cover saat ini: ${media.thumbnail || existingUrl}`);
    } else {
        setThumbnailPreview('', '');
    }

    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderStudioRows(items) {
    const tbody = document.getElementById('studio-tbody');
    if (!tbody) return;

    studioItemsCache = new Map();

    tbody.innerHTML = items.map((media) => {
        studioItemsCache.set(Number(media.id), media);
        const thumbUrl = safeUrl(media.thumbnail_url);
        const safeTitle = escapeHtml(media.title);
        const safeType = escapeHtml(media.type);
        const safeGenre = escapeHtml(media.genre);
        const safeCreator = escapeHtml(media.creator || '-');
        const safeYear = escapeHtml(media.release_year);
        const safeStatus = escapeHtml(media.status || 'Completed');
        const rating = Number.isFinite(Number(media.rating)) ? Number(media.rating).toFixed(1) : '-';

        const thumbCell = thumbUrl
            ? `<a href="${escapeHtml(thumbUrl)}" target="_blank" rel="noopener noreferrer" title="Buka file gambar dari API">
                    <img src="${escapeHtml(thumbUrl)}" alt="${safeTitle}" class="table-thumb">
               </a>`
            : `<div class="table-thumb">N/A</div>`;

        const fileLinkHtml = thumbUrl
            ? `<a href="${escapeHtml(thumbUrl)}" target="_blank" rel="noopener noreferrer" style="font-size:0.78rem;">Buka URL file &#8599;</a>`
            : `<span class="field-hint">Belum ada file</span>`;

        return `
            <tr>
                <td>${thumbCell}</td>
                <td>
                    <strong>${safeTitle}</strong>
                    <div class="field-hint">${safeType} • ${safeGenre} • ${safeYear} • ${safeCreator}</div>
                    <div>${fileLinkHtml}</div>
                </td>
                <td><strong>&#9733; ${rating}</strong></td>
                <td><span class="status-pill status-${safeStatus.toLowerCase()}">${safeStatus}</span></td>
                <td>
                    <div class="table-actions">
                        <button type="button" class="btn btn-secondary btn-sm" data-action="edit" data-id="${Number(media.id)}">Edit</button>
                        <button type="button" class="btn btn-danger btn-sm" data-action="delete" data-id="${Number(media.id)}">Hapus</button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

function renderStudioPagination(meta) {
    const paginationEl = document.getElementById('studio-pagination');
    const totalEl = document.getElementById('studio-total-media');

    if (totalEl) totalEl.textContent = meta?.total ?? '-';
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
    prevBtn.addEventListener('click', () => loadStudioMedia(meta.current_page - 1));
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
    nextBtn.addEventListener('click', () => loadStudioMedia(meta.current_page + 1));
    paginationEl.appendChild(nextBtn);
}

async function loadStudioMedia(page = 1) {
    studioPage = page;
    const loadingEl = document.getElementById('studio-loading');
    const emptyEl = document.getElementById('studio-empty');
    const tableEl = document.getElementById('studio-table');
    const bannerEl = document.getElementById('studio-banner');

    showBanner(bannerEl, '');
    if (loadingEl) loadingEl.hidden = false;
    if (emptyEl) emptyEl.hidden = true;
    if (tableEl) tableEl.hidden = true;

    try {
        const result = await apiFetch(`/creator-studio/media?page=${page}`);
        const items = Array.isArray(result?.data) ? result.data : [];

        renderStudioPagination(result?.meta);

        if (items.length === 0) {
            if (emptyEl) emptyEl.hidden = false;
            return;
        }

        renderStudioRows(items);
        if (tableEl) tableEl.hidden = false;
    } catch (error) {
        if (error.status === 401) {
            return; // Sudah diarahkan ke login oleh apiFetch
        }
        if (error.status === 403) {
            showBanner(bannerEl, error.message || 'Akses ditolak (403). Role Anda tidak memiliki izin mengakses Creator Studio.', 'error');
        } else {
            showBanner(bannerEl, `Gagal memuat daftar konten: ${error.message}`, 'error');
        }
    } finally {
        if (loadingEl) loadingEl.hidden = true;
    }
}

async function handleSubmitMedia(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const editingId = document.getElementById('editing-id').value.trim();
    const isEdit = Boolean(editingId);
    const submitBtn = document.getElementById('btn-submit-media');
    const formBanner = document.getElementById('form-banner');

    clearFieldErrors(form);
    showBanner(formBanner, '');

    // Menggunakan FormData agar file thumbnail dikirim sebagai multipart/form-data.
    // Jangan menetapkan header Content-Type secara manual (ditangani apiFetch).
    const formData = new FormData(form);

    // Jika input file kosong, hapus agar tidak memicu validasi file kosong di Laravel
    const thumbFile = form.thumbnail?.files?.[0];
    if (!thumbFile) {
        formData.delete('thumbnail');
    }

    // Method spoofing untuk PATCH multipart/form-data (PHP tidak mem-parsing $_POST pada PATCH)
    if (isEdit) {
        formData.append('_method', 'PATCH');
    }

    setButtonLoading(submitBtn, true, isEdit ? 'Memperbarui...' : 'Menyimpan...');

    try {
        const endpoint = isEdit ? `/creator-studio/media/${editingId}` : '/creator-studio/media';
        const result = await apiFetch(endpoint, {
            method: 'POST',
            body: formData,
        });

        const message = result?.message || (isEdit ? 'Konten berhasil diperbarui.' : 'Konten berhasil ditambahkan.');
        showToast(message, 'success');
        resetFormMode();
        await loadStudioMedia(isEdit ? studioPage : 1);
    } catch (error) {
        if (error.status === 401) {
            return; // Sudah diarahkan ke login oleh apiFetch
        }
        if (error.status === 422 && error.errors) {
            showFieldErrors(form, error.errors);
            showBanner(formBanner, 'Validasi gagal (422). Periksa kembali pesan error pada setiap field.', 'error');
        } else if (error.status === 403) {
            showBanner(formBanner, 'Akses ditolak (403). Hanya role creator yang dapat mengelola konten.', 'error');
        } else {
            showBanner(formBanner, `Gagal menyimpan konten: ${error.message}`, 'error');
        }
    } finally {
        setButtonLoading(submitBtn, false);
    }
}

async function handleDeleteMedia(mediaId, button) {
    const media = studioItemsCache.get(Number(mediaId));
    const title = media?.title || `#${mediaId}`;

    const confirmed = confirm(`Yakin ingin menghapus konten "${title}"?\nTindakan ini tidak dapat dibatalkan.`);
    if (!confirmed) return;

    const bannerEl = document.getElementById('studio-banner');
    showBanner(bannerEl, '');
    setButtonLoading(button, true, 'Menghapus...');

    try {
        const result = await apiFetch(`/creator-studio/media/${mediaId}`, {
            method: 'DELETE',
        });

        showToast(result?.message || 'Konten berhasil dihapus.', 'success');

        if (document.getElementById('editing-id').value === String(mediaId)) {
            resetFormMode();
        }

        await loadStudioMedia(studioPage);
    } catch (error) {
        if (error.status === 401) {
            return; // Sudah diarahkan ke login oleh apiFetch
        }
        if (error.status === 403) {
            showBanner(bannerEl, 'Akses ditolak (403). Anda tidak memiliki izin untuk menghapus konten ini.', 'error');
        } else if (error.status === 404) {
            showToast('Konten tidak ditemukan (mungkin sudah dihapus sebelumnya).', 'warning');
            await loadStudioMedia(studioPage);
        } else {
            showBanner(bannerEl, `Gagal menghapus konten: ${error.message}`, 'error');
        }
    } finally {
        setButtonLoading(button, false);
    }
}

document.addEventListener('DOMContentLoaded', async () => {
    // Route guard: redirect jika belum login atau bukan role 'creator'
    if (!requireCreatorGuard()) return;

    const form = document.getElementById('media-form');
    const cancelBtn = document.getElementById('btn-cancel-edit');
    const refreshBtn = document.getElementById('btn-refresh-studio');
    const tbody = document.getElementById('studio-tbody');
    const thumbInput = document.getElementById('thumbnail');

    form?.addEventListener('submit', handleSubmitMedia);
    cancelBtn?.addEventListener('click', resetFormMode);
    refreshBtn?.addEventListener('click', () => loadStudioMedia(studioPage));

    thumbInput?.addEventListener('change', () => {
        revokePreviewUrl();
        const file = thumbInput.files?.[0];
        if (!file) {
            setThumbnailPreview('', '');
            return;
        }
        previewObjectUrl = URL.createObjectURL(file);
        const sizeKb = (file.size / 1024).toFixed(1);
        setThumbnailPreview(previewObjectUrl, `File dipilih: ${file.name} (${sizeKb} KB)`);
    });

    tbody?.addEventListener('click', (event) => {
        const btn = event.target.closest('button[data-action]');
        if (!btn) return;
        const id = Number(btn.dataset.id);
        const action = btn.dataset.action;

        if (action === 'edit') {
            const media = studioItemsCache.get(id);
            if (media) enterEditMode(media);
        }
        if (action === 'delete') {
            handleDeleteMedia(id, btn);
        }
    });

    await loadStudioMedia(1);
});
