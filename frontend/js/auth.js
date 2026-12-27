/**
 * Modul autentikasi, navigasi berbasis role, dan route guard FlipPlay.
 */

function renderNavigation() {
    const token = getToken();
    const role = getUserRole();
    const user = getStoredUser();

    const creatorMenuEl = document.getElementById('nav-creator-studio');
    const collectionMenuEl = document.getElementById('nav-my-collection');
    const guestActionsEl = document.getElementById('nav-guest-actions');
    const userActionsEl = document.getElementById('nav-user-actions');
    const userNameEl = document.getElementById('nav-user-name');
    const userRoleEl = document.getElementById('nav-user-role');
    const logoutBtn = document.getElementById('btn-logout');

    // Menu Creator Studio HANYA ditampilkan untuk pengguna dengan role 'creator'
    if (creatorMenuEl) {
        const isCreator = Boolean(token) && role === 'creator';
        creatorMenuEl.hidden = !isCreator;
    }

    // Menu Koleksi Saya hanya ditampilkan jika sudah login
    if (collectionMenuEl) {
        collectionMenuEl.hidden = !token;
    }

    if (token) {
        if (guestActionsEl) guestActionsEl.hidden = true;
        if (userActionsEl) userActionsEl.hidden = false;

        if (userNameEl) {
            userNameEl.textContent = user?.name || user?.username || 'Pengguna';
        }
        if (userRoleEl) {
            const displayRole = role || user?.role || 'user';
            userRoleEl.textContent = displayRole;
            userRoleEl.className = `role-badge role-${displayRole === 'creator' ? 'creator' : 'user'}`;
        }
    } else {
        if (guestActionsEl) guestActionsEl.hidden = false;
        if (userActionsEl) userActionsEl.hidden = true;
    }

    if (logoutBtn && !logoutBtn.dataset.bound) {
        logoutBtn.dataset.bound = 'true';
        logoutBtn.addEventListener('click', handleLogout);
    }
}

/**
 * Route guard untuk halaman Creator Studio.
 * Mengalihkan pengguna ke halaman login jika belum login atau bukan role 'creator'.
 */
function requireCreatorGuard() {
    const token = getToken();
    const role = getUserRole();

    if (!token) {
        sessionStorage.setItem(
            'auth_flash_message',
            'Silakan login terlebih dahulu sebagai Creator untuk mengakses Creator Studio.'
        );
        sessionStorage.setItem('auth_flash_type', 'warning');
        window.location.href = 'login.html?reason=auth_required';
        return false;
    }

    if (role !== 'creator') {
        sessionStorage.setItem(
            'auth_flash_message',
            'Akses ditolak (403). Halaman Creator Studio hanya dapat diakses oleh akun dengan role creator.'
        );
        sessionStorage.setItem('auth_flash_type', 'error');
        window.location.href = 'login.html?reason=forbidden';
        return false;
    }

    return true;
}

/**
 * Menyinkronkan profil pengguna aktif dari GET /api/auth/me.
 * Jika token sudah kedaluwarsa atau dihapus di server, apiFetch otomatis menangani 401.
 */
async function syncCurrentUser() {
    if (!isAuthenticated()) return null;
    try {
        const result = await apiFetch('/auth/me');
        if (result?.user) {
            saveAuthSession(getToken(), result.user);
            renderNavigation();
            return result.user;
        }
    } catch (error) {
        if (error.status === 401) {
            return null;
        }
    }
    return null;
}

/**
 * Proses logout: memanggil endpoint POST /api/auth/logout agar token di-blacklist server,
 * lalu selalu menghapus token & data sesi di localStorage lewat try...finally.
 */
async function handleLogout(event) {
    const btn = event?.currentTarget || document.getElementById('btn-logout');
    setButtonLoading(btn, true, 'Keluar...');

    try {
        if (getToken()) {
            await apiFetch('/auth/logout', {
                method: 'POST',
                skipAuthRedirect: true,
            });
        }
    } catch {
        // Tetap lanjut hapus sesi client meskipun token sudah kedaluwarsa di server
    } finally {
        clearAuthSession();
        sessionStorage.setItem('auth_flash_message', 'Anda telah berhasil logout. Token sesi telah dihapus.');
        sessionStorage.setItem('auth_flash_type', 'info');
        window.location.href = 'login.html?reason=logged_out';
    }
}

/**
 * Menampilkan flash message di halaman login (sesi berakhir, forbidden, logout, dll.).
 */
function consumeAuthFlash(bannerEl) {
    if (!bannerEl) return;

    const storedMessage = sessionStorage.getItem('auth_flash_message');
    const storedType = sessionStorage.getItem('auth_flash_type') || 'info';

    if (storedMessage) {
        showBanner(bannerEl, storedMessage, storedType);
        sessionStorage.removeItem('auth_flash_message');
        sessionStorage.removeItem('auth_flash_type');
        return;
    }

    const reason = new URLSearchParams(window.location.search).get('reason');
    if (reason === 'session_expired') {
        showBanner(bannerEl, 'Sesi Anda telah berakhir atau token tidak valid. Silakan login kembali.', 'warning');
    } else if (reason === 'forbidden') {
        showBanner(bannerEl, 'Akses ditolak (403). Halaman Creator Studio hanya dapat diakses oleh role creator.', 'error');
    } else if (reason === 'auth_required') {
        showBanner(bannerEl, 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.', 'warning');
    } else if (reason === 'logged_out') {
        showBanner(bannerEl, 'Anda telah berhasil logout.', 'info');
    }
}

/**
 * Inisialisasi halaman login.html
 */
function initLoginPage() {
    const form = document.getElementById('login-form');
    const bannerEl = document.getElementById('auth-banner');
    const submitBtn = document.getElementById('btn-login-submit');

    consumeAuthFlash(bannerEl);

    // Quick-fill akun demo untuk memudahkan pengujian
    document.querySelectorAll('[data-fill-email]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const emailInput = form.querySelector('[name="email"]');
            const passInput = form.querySelector('[name="password"]');
            if (emailInput) emailInput.value = btn.dataset.fillEmail;
            if (passInput) passInput.value = btn.dataset.fillPassword;
            clearFieldErrors(form);
            showBanner(bannerEl, '');
        });
    });

    if (!form) return;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearFieldErrors(form);
        showBanner(bannerEl, '');

        const email = form.email.value.trim();
        const password = form.password.value;

        setButtonLoading(submitBtn, true, 'Masuk...');

        try {
            const result = await apiFetch('/auth/login', {
                method: 'POST',
                body: JSON.stringify({ email, password }),
                skipAuthRedirect: true,
                skipAuthHeader: true,
            });

            if (!result?.access_token) {
                throw new Error('Respons server tidak menyertakan access_token.');
            }

            saveAuthSession(result.access_token, result.user);
            showBanner(bannerEl, `Login berhasil sebagai ${result.user?.name || email} (${result.user?.role}). Mengalihkan...`, 'success');

            const target = result.user?.role === 'creator' ? 'creator-studio.html' : 'index.html';
            setTimeout(() => {
                window.location.href = target;
            }, 350);
        } catch (error) {
            if (error.status === 422 && error.errors) {
                showFieldErrors(form, error.errors);
                showBanner(bannerEl, error.message || 'Periksa kembali input login Anda.', 'error');
            } else {
                showBanner(bannerEl, error.message || 'Email atau password salah.', 'error');
            }
        } finally {
            setButtonLoading(submitBtn, false);
        }
    });
}

/**
 * Inisialisasi halaman register.html
 */
function initRegisterPage() {
    const form = document.getElementById('register-form');
    const bannerEl = document.getElementById('auth-banner');
    const submitBtn = document.getElementById('btn-register-submit');

    if (!form) return;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearFieldErrors(form);
        showBanner(bannerEl, '');

        const payload = {
            username: form.username.value.trim(),
            name: form.name.value.trim(),
            email: form.email.value.trim(),
            plan: form.plan.value,
            password: form.password.value,
        };

        setButtonLoading(submitBtn, true, 'Mendaftarkan...');

        try {
            const result = await apiFetch('/auth/register', {
                method: 'POST',
                body: JSON.stringify(payload),
                skipAuthRedirect: true,
                skipAuthHeader: true,
            });

            if (!result?.access_token) {
                throw new Error('Respons server tidak menyertakan access_token.');
            }

            saveAuthSession(result.access_token, result.user);
            showBanner(
                bannerEl,
                `Registrasi berhasil! Selamat datang, ${result.user?.name || payload.username} (role: ${result.user?.role}). Mengalihkan...`,
                'success'
            );

            setTimeout(() => {
                window.location.href = 'index.html';
            }, 450);
        } catch (error) {
            if (error.status === 422 && error.errors) {
                showFieldErrors(form, error.errors);
                showBanner(bannerEl, 'Terdapat kesalahan validasi. Periksa field yang ditandai.', 'error');
            } else {
                showBanner(bannerEl, error.message || 'Registrasi gagal.', 'error');
            }
        } finally {
            setButtonLoading(submitBtn, false);
        }
    });
}

// Jalankan render navigasi otomatis setiap halaman dimuat
document.addEventListener('DOMContentLoaded', () => {
    renderNavigation();

    const page = document.body.dataset.page;
    if (page === 'login') initLoginPage();
    if (page === 'register') initRegisterPage();
});
