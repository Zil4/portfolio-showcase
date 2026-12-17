const studioToggle = document.querySelector('#studio-toggle');
if (studioToggle) {
    const links = document.querySelector('#studio-links');
    const railToggle = document.querySelector('#rail-toggle');
    const shell = document.querySelector('.shell');
    let collapsed = sessionStorage.getItem('admin.rail') !== 'expanded';
    const compact = matchMedia('(max-width: 1000px)');

    function updateRail() {
        railToggle.hidden = compact.matches;
        shell.classList.toggle('collapsed', !compact.matches && collapsed);
        railToggle.setAttribute('aria-expanded', String(!collapsed));
        railToggle.setAttribute('aria-label', collapsed ? 'Perluas sidebar' : 'Ringkas sidebar');
    }

    railToggle.addEventListener('click', () => {
        collapsed = !collapsed;
        sessionStorage.setItem('admin.rail', collapsed ? 'collapsed' : 'expanded');
        updateRail();
    });

    function setMenu(open) {
        updateRail();
        studioToggle.hidden = !compact.matches;
        studioToggle.textContent = open ? 'Tutup' : 'Menu';
        studioToggle.setAttribute('aria-expanded', String(open));
        links.hidden = compact.matches && !open;
    }

    setMenu(false);
    compact.addEventListener('change', () => setMenu(false));
    studioToggle.addEventListener('click', () => setMenu(links.hidden));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && compact.matches && !links.hidden) {
            setMenu(false);
            studioToggle.focus();
        }
    });
}

const theme = document.querySelector('#theme');
function setTheme(dark) {
    document.documentElement.classList.toggle('dark', dark);
    if (theme) theme.querySelector('span').textContent = dark ? 'Mode terang' : 'Mode gelap';
}
setTheme(sessionStorage.getItem('admin.dark') === 'true');
theme?.addEventListener('click', () => {
    const dark = !document.documentElement.classList.contains('dark');
    setTheme(dark);
    sessionStorage.setItem('admin.dark', String(dark));
});

const logoUpload = document.querySelector('input[name="upload"]');
if (logoUpload) {
    const options = logoUpload.form.elements.icon;
    logoUpload.addEventListener('change', () => {
        if (logoUpload.files.length) options.value = 'upload';
    });
    for (const option of options) {
        option.addEventListener('change', () => {
            if (option.value !== 'upload') logoUpload.value = '';
        });
    }
}

const search = document.querySelector('#search');
search?.addEventListener('input', () => {
    const query = search.value.trim().toLowerCase();
    const rows = document.querySelectorAll('#projects li');
    for (const row of rows) {
        row.hidden = !row.textContent.toLowerCase().includes(query);
    }
    document.querySelector('#empty').hidden = [...rows].some(row => !row.hidden);
});

const sections = document.querySelector('#sections');
if (sections) {
    const add = document.querySelector('#add-section');
    function refreshSections() {
        add.hidden = sections.children.length >= 20;
        [...sections.children].forEach((section, index) => {
            section.querySelector('input').name = `sections[${index}][heading]`;
            section.querySelector('textarea').name = `sections[${index}][text]`;
            section.querySelector('button').hidden = sections.children.length === 1;
        });
    }
    refreshSections();
    add.addEventListener('click', () => {
        const section = sections.firstElementChild.cloneNode(true);
        section.querySelector('input').value = '';
        section.querySelector('textarea').value = '';
        sections.append(section);
        refreshSections();
        section.querySelector('input').focus();
    });
    sections.addEventListener('click', event => {
        if (!event.target.matches('[data-remove]')) return;
        event.target.closest('fieldset').remove();
        refreshSections();
        add.focus();
    });
}

const settings = document.querySelector('.site-settings');
if (settings) {
    const title = settings.elements.site_title;
    const summary = settings.elements.meta_description;
    function previewText() {
        document.querySelector('#seo-title').textContent = title.value.trim() || title.placeholder;
        document.querySelector('#seo-summary').textContent = summary.value.trim() || summary.placeholder;
    }
    settings.addEventListener('input', previewText);
    previewText();

    settings.querySelectorAll('[data-preview]').forEach(image => {
        const input = settings.elements[image.dataset.preview];
        const remove = settings.elements['remove_' + image.dataset.preview];
        const saved = image.src;
        let temporary;
        function previewImage() {
            if (temporary) URL.revokeObjectURL(temporary);
            const file = input.files[0];
            temporary = file ? URL.createObjectURL(file) : null;
            image.src = temporary ?? (remove?.checked ? image.dataset.default : saved);
        }
        input.addEventListener('change', () => {
            if (input.files.length && remove) remove.checked = false;
            previewImage();
        });
        remove?.addEventListener('change', () => {
            if (remove.checked) input.value = '';
            previewImage();
        });
    });
}

window.addEventListener('pageshow', event => {
    if (event.persisted) window.location.reload();
});

const historyKind = document.querySelector('#history-kind');
if (historyKind) {
    const gpa = document.querySelector('#history-gpa');
    function showEducationFields() {
        gpa.hidden = historyKind.value !== 'education';
        gpa.querySelector('input').disabled = gpa.hidden;
    }
    historyKind.addEventListener('change', showEducationFields);
    showEducationFields();
}

const plot = document.querySelector('.plot');
if (plot) {
    const detail = document.querySelector('#traffic-detail');
    const periods = plot.querySelectorAll('button');
    plot.parentElement.scrollLeft = plot.scrollWidth;

    function selectPeriod(button) {
        periods.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
        detail.textContent = button.getAttribute('aria-label');
    }

    periods.forEach(button => {
        button.addEventListener('focus', () => selectPeriod(button));
        button.addEventListener('click', () => selectPeriod(button));
        button.addEventListener('pointerenter', event => {
            if (event.pointerType === 'mouse') selectPeriod(button);
        });
    });
}
