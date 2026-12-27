/**
 * Konfigurasi terpusat frontend FlipPlay.
 *
 * Seluruh request API mengambil base URL dari satu tempat ini.
 * Jika berpindah environment (misal dari local ke production Railway/VPS),
 * cukup ubah nilai API_BASE_URL di sini (atau melalui window.FLIPPLAY_ENV
 * / import.meta.env.VITE_API_BASE_URL jika dibundle dengan Vite).
 */
window.FLIPPLAY_CONFIG = {
    API_BASE_URL: (window.FLIPPLAY_ENV && window.FLIPPLAY_ENV.API_BASE_URL)
        ? window.FLIPPLAY_ENV.API_BASE_URL.replace(/\/+$/, '')
        : 'http://127.0.0.1:8000/api',
    STORAGE_KEYS: {
        TOKEN: 'token',
        USER_ROLE: 'userRole',
        USER_DATA: 'userData',
    },
};
