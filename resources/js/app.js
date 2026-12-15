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
