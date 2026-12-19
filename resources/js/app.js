const navigationLinks = [...document.querySelectorAll('[data-villa-navigation] a[href]')];
const initialCurrentLinks = navigationLinks.filter((link) => link.hasAttribute('aria-current'));
const menu = document.querySelector('[data-villa-menu]');

function updateNavigation() {
    const sectionLinks = navigationLinks.filter((link) => {
        const url = new URL(link.href);
        return url.pathname === window.location.pathname && url.hash && url.hash === window.location.hash;
    });

    navigationLinks.forEach((link) => {
        link.removeAttribute('aria-current');
    });

    const currentLinks = sectionLinks.length ? sectionLinks : initialCurrentLinks;
    currentLinks.forEach((link) => {
        link.setAttribute('aria-current', sectionLinks.length ? 'location' : 'page');
    });
}

menu?.addEventListener('click', (event) => {
    if (event.target.closest('a')) {
        menu.open = false;
    }
});

window.addEventListener('hashchange', updateNavigation);
updateNavigation();

const dashboardSidebar = document.querySelector('[data-dashboard-sidebar]');
const dashboardBackdrop = document.querySelector('[data-dashboard-backdrop]');
const dashboardOpenButton = document.querySelector('[data-dashboard-open]');
const dashboardCloseButton = document.querySelector('[data-dashboard-close]');

function setDashboardSidebar(open) {
    if (!dashboardSidebar || !dashboardBackdrop) {
        return;
    }

    dashboardSidebar.classList.toggle('-translate-x-full', !open);
    dashboardBackdrop.classList.toggle('hidden', !open);
    dashboardOpenButton?.setAttribute('aria-expanded', open ? 'true' : 'false');
    document.body.classList.toggle('overflow-hidden', open);
}

dashboardOpenButton?.addEventListener('click', () => setDashboardSidebar(true));
dashboardCloseButton?.addEventListener('click', () => setDashboardSidebar(false));
dashboardBackdrop?.addEventListener('click', () => setDashboardSidebar(false));

dashboardSidebar?.addEventListener('click', (event) => {
    if (event.target.closest('a') && window.innerWidth < 1024) {
        setDashboardSidebar(false);
    }
});

window.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && dashboardSidebar && !dashboardSidebar.classList.contains('-translate-x-full')) {
        setDashboardSidebar(false);
        dashboardOpenButton?.focus();
    }
});
