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

const bookingDates = document.querySelector('[data-booking-dates]');
const bookingRequest = document.querySelector('[data-booking-request]');
const bookingSubmit = document.querySelector('[data-booking-submit]');
const bookingRefreshNotice = document.querySelector('[data-booking-refresh-notice]');

if (bookingDates && bookingRequest && bookingSubmit && bookingRefreshNotice) {
    const initiallyDisabled = bookingSubmit.disabled;
    const fields = ['check_in', 'check_out', 'guests'];
    const checkedValues = new FormData(bookingRequest);

    function checkBookingDates() {
        const enteredValues = new FormData(bookingDates);
        const changed = fields.some((field) => (enteredValues.get(field) ?? '') !== (checkedValues.get(field) ?? ''));

        bookingSubmit.disabled = initiallyDisabled || changed;
        bookingRefreshNotice.classList.toggle('hidden', !changed);
        return changed;
    }

    bookingDates.addEventListener('input', checkBookingDates);
    bookingDates.addEventListener('change', checkBookingDates);
    bookingRequest.addEventListener('submit', (event) => {
        if (checkBookingDates()) {
            event.preventDefault();
            bookingDates.elements.namedItem('check_in')?.focus();
        }
    });
    window.addEventListener('pageshow', checkBookingDates);
    checkBookingDates();
}

const bookingTotal = document.querySelector('[data-booking-total]');

if (bookingRequest && bookingTotal) {
    const roomChoices = [...bookingRequest.querySelectorAll('[data-booking-room-amount]')];
    const rupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

    function updateBookingTotal() {
        const total = roomChoices.reduce((sum, room) => (
            room.checked && !room.disabled ? sum + Number(room.dataset.bookingRoomAmount) : sum
        ), 0);

        bookingTotal.textContent = `Rp ${rupiah.format(total)}`;
    }

    bookingRequest.addEventListener('change', updateBookingTotal);
    window.addEventListener('pageshow', updateBookingTotal);
    updateBookingTotal();
}
