/**
 * Global Theme & Language Manager for Alumni Tracer Study Portal
 */

function setCookie(name, value, days) {
    let expires = "";
    if (days) {
        const date = new Date();
        date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
        expires = "; expires=" + date.toUTCString();
    }
    document.cookie = name + "=" + (value || "") + expires + "; path=/; SameSite=Lax";
}

function getCookie(name) {
    const nameEQ = name + "=";
    const ca = document.cookie.split(';');
    for (let i = 0; i < ca.length; i++) {
        let c = ca[i];
        while (c.charAt(0) === ' ') c = c.substring(1, c.length);
        if (c.indexOf(nameEQ) === 0) return c.substring(nameEQ.length, c.length);
    }
    return null;
}

function getPreferredTheme() {
    let saved = null;
    try {
        saved = localStorage.getItem('app_theme') || getCookie('app_theme');
    } catch (e) {
        saved = getCookie('app_theme');
    }
    if (saved) return saved;
    if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
        return 'dark';
    }
    return 'light';
}

// Function to switch Light / Dark theme
function setTheme(theme, saveState = true) {
    if (document.documentElement) {
        document.documentElement.setAttribute('data-bs-theme', theme);
    }
    if (document.body) {
        document.body.setAttribute('data-theme', theme);
        if (theme === 'dark') {
            document.body.classList.add('dark-mode');
        } else {
            document.body.classList.remove('dark-mode');
        }
    }

    updateToggleIcons(theme);

    if (saveState) {
        try {
            localStorage.setItem('app_theme', theme);
        } catch (e) {}
        setCookie('app_theme', theme, 30);
        
        // Reload page with theme parameter to update PHP-rendered components
        const url = new URL(window.location.href);
        url.searchParams.set('theme', theme);
        url.hash = ''; // Remove fragment so mobile browser forces page reload
        window.location.href = url.toString();
    }
}

function updateToggleIcons(theme) {
    const iconElems = document.querySelectorAll('#theme-icon, .theme-icon');
    const textElems = document.querySelectorAll('#theme-text, .theme-text');
    
    iconElems.forEach(function (iconElem) {
        if (theme === 'dark') {
            iconElem.className = 'bi bi-moon-stars-fill text-warning me-1';
        } else {
            iconElem.className = 'bi bi-sun-fill text-warning me-1';
        }
    });

    textElems.forEach(function (textElem) {
        if (theme === 'dark') {
            textElem.textContent = textElem.getAttribute('data-dark-label') || 'Mode Gelap';
        } else {
            textElem.textContent = textElem.getAttribute('data-light-label') || 'Mode Terang';
        }
    });
}

// Function to change language (ID / EN)
function setAppLanguage(langCode) {
    setCookie('app_lang', langCode, 30);
    try {
        localStorage.setItem('app_lang', langCode);
    } catch (e) {}
    
    const url = new URL(window.location.href);
    url.searchParams.set('lang', langCode);
    url.hash = ''; // Remove fragment so mobile browser forces page reload
    window.location.href = url.toString();
}

// Global Event Delegation for theme and language triggers (works on all desktop & mobile elements)
document.addEventListener('click', function (e) {
    const themeBtn = e.target.closest('#theme-toggle-btn, .theme-toggle-btn');
    if (themeBtn) {
        e.preventDefault();
        e.stopPropagation();
        const current = document.documentElement.getAttribute('data-bs-theme') || 'light';
        const nextTheme = current === 'dark' ? 'light' : 'dark';
        setTheme(nextTheme, true);
        return;
    }

    const langBtn = e.target.closest('[data-set-lang]');
    if (langBtn) {
        e.preventDefault();
        e.stopPropagation();
        const langCode = langBtn.getAttribute('data-set-lang');
        if (langCode) {
            setAppLanguage(langCode);
        }
    }
}, true);

// Initialize on DOM load
document.addEventListener('DOMContentLoaded', function () {
    const savedTheme = getPreferredTheme();
    
    if (document.documentElement) {
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    }
    if (document.body) {
        document.body.setAttribute('data-theme', savedTheme);
        if (savedTheme === 'dark') {
            document.body.classList.add('dark-mode');
        }
    }
    updateToggleIcons(savedTheme);
});


