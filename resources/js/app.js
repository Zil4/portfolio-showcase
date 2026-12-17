import './cursor-trail';

const associations = document.querySelector('[data-associations]');
if (associations) {
    import('./associations').then(({ setupAssociations }) => setupAssociations(associations));
}

const library = document.querySelector('[data-library]');
if (library) {
    import('./library-analytics').then(({ setupLibrary }) => setupLibrary(library));
}

const simulator = document.querySelector('[data-topsis]');
if (simulator) {
    import('./topsis').then(({ setupSimulator }) => setupSimulator(simulator));
}

const lab = document.querySelector('.lab[data-total]');
if (lab) {
    import('./data-lab').then(({ setupDataLab }) => setupDataLab(lab));
}

const menu = document.querySelector('.menu-toggle');
const nav = document.querySelector('#main-links');
const mobile = matchMedia('(max-width: 760px)');
const siteHeader = document.querySelector('.site-header');

function positionIndicator() {
    const active = nav.querySelector('.active');
    if (!active || nav.hidden) return;
    const padding = Math.min(14, parseFloat(getComputedStyle(nav).columnGap) / 2 + 2);
    nav.style.setProperty('--indicator-x', (active.offsetLeft - padding) + 'px');
    nav.style.setProperty('--indicator-width', (active.offsetWidth + padding * 2) + 'px');
}

function updateGlass() {
    siteHeader.classList.toggle('scrolled', window.scrollY > 24);
}

updateGlass();
window.addEventListener('scroll', updateGlass, { passive: true });
new ResizeObserver(positionIndicator).observe(nav);
document.fonts.ready.then(positionIndicator);

function showMenu(open) {
    menu.hidden = !mobile.matches;
    menu.setAttribute('aria-expanded', String(open));
    nav.hidden = mobile.matches && !open;
    nav.classList.toggle('glass-menu', mobile.matches);
    positionIndicator();
}

showMenu(false);
mobile.addEventListener('change', () => showMenu(false));
menu.addEventListener('click', () => showMenu(nav.hidden));
document.addEventListener('click', event => {
    if (mobile.matches && !menu.contains(event.target)) showMenu(false);
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && mobile.matches && !nav.hidden) {
        showMenu(false);
        menu.focus();
    }
});

const fields = document.querySelectorAll('.disciplines button');
const bio = document.querySelector('.bio');
const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');

fields.forEach(button => {
    button.addEventListener('click', () => {
        fields.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
        for (const paragraph of bio.children) {
            paragraph.hidden = paragraph.id !== button.getAttribute('aria-controls');
        }
        document.querySelector('#field-work').href = button.dataset.link;
        if (!reducedMotion.matches) {
            bio.animate([{ opacity: 0, transform: 'translateY(5px)' }, { opacity: 1, transform: 'none' }], 230);
        }
    });
});

const photo = document.querySelector('.photo');
if (photo) {
    photo.addEventListener('pointermove', event => {
        if (event.pointerType !== 'mouse' || reducedMotion.matches) return;
        const bounds = photo.getBoundingClientRect();
        const x = (event.clientX - bounds.left) / bounds.width - 0.5;
        const y = (event.clientY - bounds.top) / bounds.height - 0.5;
        photo.style.setProperty('--offset', `${x * 26}px ${y * 20}px`);
    });
    photo.addEventListener('pointerleave', () => photo.style.removeProperty('--offset'));

    function parallax() {
        const depth = reducedMotion.matches ? 0 : Math.min(photo.offsetHeight, Math.max(0, window.scrollY)) * .2;
        const value = depth + 'px';
        if (photo.style.getPropertyValue('--depth') !== value) photo.style.setProperty('--depth', value);
    }
    window.addEventListener('scroll', parallax, { passive: true });
    reducedMotion.addEventListener('change', parallax);
    parallax();

    const links = [...nav.querySelectorAll('a')].filter(link => link.hash);
    function highlightSection() {
        const active = links.filter(link => document.querySelector(link.hash).getBoundingClientRect().top <= 120).pop();
        if (active?.getAttribute('aria-current') === 'location') return;
        links.forEach(link => {
            link.classList.toggle('active', link === active);
            if (link === active) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        });
        positionIndicator();
    }
    highlightSection();
    window.addEventListener('scroll', highlightSection, { passive: true });
}

const tools = document.querySelectorAll('.tools button');
const info = document.querySelector('#tool-info');

tools.forEach(button => {
    button.addEventListener('click', () => {
        tools.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
        info.textContent = button.dataset.description;
        if (!reducedMotion.matches) {
            info.animate([{ opacity: 0, transform: 'translateY(4px)' }, { opacity: 1, transform: 'none' }], 200);
        }
    });
});

const preview = document.querySelector('#preview');
if (preview?.showModal) {
    const zoom = preview.querySelector('#zoom');
    const viewport = preview.querySelector('#preview-image');
    function setZoom(enabled) {
        zoom.setAttribute('aria-pressed', String(enabled));
        viewport.classList.toggle('zoomed', enabled);
        viewport.scrollTo(0, 0);
    }
    zoom.addEventListener('click', () => setZoom(!viewport.classList.contains('zoomed')));
    preview.addEventListener('close', () => setZoom(false));
    document.querySelector('#open-preview').addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        preview.showModal();
    });
    preview.addEventListener('click', event => {
        if (event.target === preview) preview.close();
    });
}

const copyEmail = document.querySelector('#copy-email');
if (copyEmail && navigator.clipboard?.writeText) {
    copyEmail.hidden = false;
    const address = copyEmail.previousElementSibling;
    let reset;
    copyEmail.addEventListener('click', async () => {
        clearTimeout(reset);
        try {
            await navigator.clipboard.writeText(address.textContent.trim());
            copyEmail.textContent = 'Tersalin';
        } catch {
            const selection = window.getSelection();
            selection.selectAllChildren(address);
            copyEmail.textContent = 'Salin manual';
        }
        reset = setTimeout(() => { copyEmail.textContent = 'Salin'; }, 2400);
    });
}

// Normal page scrolling drives the track only when the whole panel fits.
const work = document.querySelector('#work');
const controls = work?.querySelector('.work-controls');
if (controls) setupWorkRail();

function setupWorkRail() {
    const panel = work.querySelector('.work-panel');
    const list = work.querySelector('#work-list');
    const cards = [...list.children];
    const buttons = [...controls.querySelectorAll('button')];
    const header = document.querySelector('.site-header');
    const wide = matchMedia('(min-width: 900px) and (min-height: 620px) and (pointer: fine)');
    let distance = 0;
    let pinTop = 0;
    let pinned = false;

    function updateProgress() {
        const fraction = distance ? Math.min(1, Math.max(0, list.scrollLeft / distance)) : 0;
        const active = Math.round(fraction * (cards.length - 1));
        list.classList.toggle('has-previous', fraction > .01);
        list.classList.toggle('has-next', fraction < .99);
        controls.style.setProperty('--progress', (1 + fraction * (cards.length - 1)) / cards.length);
        buttons.forEach((button, index) => button.setAttribute('aria-pressed', String(index === active)));
    }

    function syncScroll() {
        if (!pinned) return;
        const offset = pinTop - work.getBoundingClientRect().top;
        const next = Math.round(Math.min(distance, Math.max(0, offset)));
        if (list.scrollLeft !== next) list.scrollLeft = next;
    }

    function layout() {
        const enabled = !reducedMotion.matches;
        controls.hidden = !enabled;
        work.classList.toggle('is-rail', enabled);
        pinned = enabled && wide.matches;
        work.classList.toggle('is-pinned', pinned);
        pinTop = header.offsetHeight + 8;
        if (pinned && panel.offsetHeight + pinTop > window.innerHeight) {
            pinned = false;
            work.classList.remove('is-pinned');
        }

        distance = list.scrollWidth - list.clientWidth;
        work.style.setProperty('--pin-top', pinTop + 'px');
        work.style.setProperty('--work-height', panel.offsetHeight + distance + 'px');
        syncScroll();
        updateProgress();
    }

    function show(index, behavior) {
        const left = distance * index / (cards.length - 1);
        if (pinned) {
            window.scrollTo({ top: window.scrollY + work.getBoundingClientRect().top - pinTop + left, behavior });
        } else {
            list.scrollTo({ left, behavior });
        }
    }

    buttons.forEach((button, index) => {
        button.addEventListener('click', () => show(index, 'smooth'));
        cards[index].addEventListener('focus', () => {
            if (pinned && cards[index].matches(':focus-visible')) show(index, 'instant');
        });
    });

    list.addEventListener('scroll', updateProgress, { passive: true });
    window.addEventListener('scroll', syncScroll, { passive: true });
    window.addEventListener('resize', layout);
    window.addEventListener('pageshow', layout);
    wide.addEventListener('change', layout);
    reducedMotion.addEventListener('change', layout);
    document.fonts.ready.then(layout);
    layout();
}
