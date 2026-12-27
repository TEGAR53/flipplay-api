/**
 * Modul API terpusat FlipPlay (apiFetch & utilitas umum).
 *
 * Seluruh komunikasi ke Laravel REST API melewati fungsi apiFetch() sehingga:
 * - Base URL terpusat dari config.js
 * - Header Authorization Bearer JWT otomatis dilampirkan jika token tersedia
 * - Header Accept: application/json selalu dikirim agar Laravel mengembalikan JSON (422/401/403)
 * - FormData TIDAK di-set header Content-Type manual agar browser mengatur boundary otomatis
 * - Status 401 (token kedaluwarsa / tidak valid / dihapus) ditangani terpusat oleh handleExpiredSession()
 */

const API_BASE_URL = window.FLIPPLAY_CONFIG.API_BASE_URL;
const STORAGE_KEYS = window.FLIPPLAY_CONFIG.STORAGE_KEYS;

function getToken() {
    return localStorage.getItem(STORAGE_KEYS.TOKEN);
}

function getUserRole() {
    return localStorage.getItem(STORAGE_KEYS.USER_ROLE);
}

function getStoredUser() {
    try {
        const raw = localStorage.getItem(STORAGE_KEYS.USER_DATA);
        return raw ? JSON.parse(raw) : null;
    } catch {
        return null;
    }
}

function saveAuthSession(token, user) {
    if (token) {
        localStorage.setItem(STORAGE_KEYS.TOKEN, token);
    }
    if (user) {
        localStorage.setItem(STORAGE_KEYS.USER_ROLE, user.role || 'user');
        localStorage.setItem(STORAGE_KEYS.USER_DATA, JSON.stringify(user));
    }
}

function clearAuthSession() {
    localStorage.removeItem(STORAGE_KEYS.TOKEN);
    localStorage.removeItem(STORAGE_KEYS.USER_ROLE);
    localStorage.removeItem(STORAGE_KEYS.USER_DATA);
}

function isAuthenticated() {
    return Boolean(getToken());
}

/**
 * Penanganan global saat server mengembalikan 401 Unauthorized pada protected route.
 * Menghapus sesi di client dan mengarahkan pengguna ke halaman login dengan pesan jelas.
 */
function handleExpiredSession(customMessage) {
    clearAuthSession();
    const message = customMessage || 'Sesi Anda telah berakhir atau token tidak valid. Silakan login kembali.';
    sessionStorage.setItem('auth_flash_message', message);
    sessionStorage.setItem('auth_flash_type', 'warning');

    const currentPage = window.location.pathname.split('/').pop() || 'index.html';
    if (currentPage !== 'login.html' && currentPage !== 'register.html') {
        window.location.href = 'login.html?reason=session_expired';
    }
}

/**
 * Fungsi fetch terpusat untuk seluruh request ke API FlipPlay.
 *
 * @param {string} endpoint - Path relatif dari API_BASE_URL, misal '/media' atau '/creator-studio/media'
 * @param {object} options  - Opsi fetch + opsi tambahan { skipAuthRedirect: boolean, skipAuthHeader: boolean }
 */
async function apiFetch(endpoint, options = {}) {
    const {
        skipAuthRedirect = false,
        skipAuthHeader = false,
        headers: customHeaders = {},
        ...fetchOptions
    } = options;

    const token = getToken();
    const isFormData = fetchOptions.body instanceof FormData;

    const headers = {
        Accept: 'application/json',
        ...customHeaders,
    };

    // Jangan mengatur Content-Type secara manual jika body adalah FormData
    // karena browser harus menyertakan multipart boundary secara otomatis.
    if (!isFormData && fetchOptions.body && !headers['Content-Type']) {
        headers['Content-Type'] = 'application/json';
    }

    if (token && !skipAuthHeader) {
        headers['Authorization'] = `Bearer ${token}`;
    }

    let response;
    try {
        response = await fetch(`${API_BASE_URL}${endpoint}`, {
            ...fetchOptions,
            headers,
        });
    } catch {
        const networkError = new Error(
            'Tidak dapat terhubung ke server API. Pastikan backend Laravel (php artisan serve) berjalan dan konfigurasi CORS sudah benar.'
        );
        networkError.status = 0;
        throw networkError;
    }

    if (response.status === 401 && !skipAuthRedirect) {
        handleExpiredSession();
        const authError = new Error('Sesi Anda telah berakhir. Silakan login kembali.');
        authError.status = 401;
        throw authError;
    }

    if (response.status === 204) {
        return null;
    }

    const contentType = response.headers.get('content-type') || '';
    const data = contentType.includes('application/json')
        ? await response.json().catch(() => null)
        : null;

    if (!response.ok) {
        const defaultMessage =
            response.status === 403
                ? 'Akses ditolak (403). Role Anda tidak memiliki izin untuk melakukan aksi ini.'
                : response.status === 404
                    ? 'Data tidak ditemukan (404).'
                    : response.status === 422
                        ? 'Data yang dikirim tidak valid. Periksa kembali field yang ditandai.'
                        : `Terjadi kesalahan pada server (${response.status}).`;

        const error = new Error(data?.message || defaultMessage);
        error.status = response.status;
        error.body = data;
        error.errors = data?.errors || null;
        throw error;
    }

    return data;
}

/**
 * Mencegah celah XSS dengan meng-escape karakter HTML berbahaya
 * sebelum merender data dinamis ke innerHTML.
 */
function escapeHtml(value) {
    if (value === null || value === undefined) return '';
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

/**
 * Memastikan URL gambar/thumbnail aman untuk atribut src.
 */
function safeUrl(url) {
    if (!url) return '';
    try {
        const parsed = new URL(url, window.location.origin);
        return (parsed.protocol === 'http:' || parsed.protocol === 'https:') ? parsed.href : '';
    } catch {
        return '';
    }
}

/**
 * Menampilkan pesan error validasi Laravel (422) tepat di bawah masing-masing field form.
 */
function showFieldErrors(form, errors) {
    if (!form || !errors) return;
    Object.entries(errors).forEach(([field, messages]) => {
        const errorEl = form.querySelector(`[data-error-for="${field}"], #error-${field}`);
        if (errorEl) {
            errorEl.textContent = Array.isArray(messages) ? messages[0] : String(messages);
            errorEl.classList.add('visible');
        }
        const inputEl = form.querySelector(`[name="${field}"]`);
        if (inputEl) {
            inputEl.classList.add('is-invalid');
        }
    });
}

function clearFieldErrors(form) {
    if (!form) return;
    form.querySelectorAll('.field-error').forEach((el) => {
        el.textContent = '';
        el.classList.remove('visible');
    });
    form.querySelectorAll('.is-invalid').forEach((el) => {
        el.classList.remove('is-invalid');
    });
}

/**
 * Mengatur tombol submit ke state loading / idle (pencegahan double-submit).
 */
function setButtonLoading(button, isLoading, loadingText = 'Memproses...') {
    if (!button) return;
    if (isLoading) {
        if (!button.dataset.originalHtml) {
            button.dataset.originalHtml = button.innerHTML;
        }
        button.disabled = true;
        button.classList.add('is-loading');
        button.innerHTML = `<span class="spinner spinner-sm" aria-hidden="true"></span><span>${escapeHtml(loadingText)}</span>`;
    } else {
        button.disabled = false;
        button.classList.remove('is-loading');
        if (button.dataset.originalHtml) {
            button.innerHTML = button.dataset.originalHtml;
        }
    }
}

/**
 * Menampilkan notifikasi toast yang tidak mengganggu alur pengguna.
 */
function showToast(message, type = 'info', duration = 3800) {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.setAttribute('role', 'status');
    toast.innerHTML = `
        <span class="toast-message">${escapeHtml(message)}</span>
        <button type="button" class="toast-close" aria-label="Tutup">&times;</button>
    `;

    toast.querySelector('.toast-close').addEventListener('click', () => toast.remove());
    container.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('toast-hiding');
        setTimeout(() => toast.remove(), 220);
    }, duration);
}

/**
 * Menampilkan alert banner di dalam elemen container tertentu.
 */
function showBanner(el, message, type = 'error') {
    if (!el) return;
    if (!message) {
        el.hidden = true;
        el.textContent = '';
        el.className = 'alert';
        return;
    }
    el.hidden = false;
    el.className = `alert alert-${type}`;
    el.textContent = message;
}
