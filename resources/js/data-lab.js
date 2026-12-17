export function setupDataLab(lab) {
    const form = lab.querySelector('form');
    const tables = [...lab.querySelectorAll('table')];
    const categories = lab.querySelectorAll('[data-start]');
    const result = lab.querySelector('#hasil');
    const format = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
    let table = tables.find(item => !item.hidden);
    let row = table.querySelector('[aria-current="true"]').closest('tr');

    function updateResult() {
        const count = Number(row.dataset.count);
        const support = 100 * count / Number(lab.dataset.total);
        const confidence = 100 * count / Number(table.dataset.amount);
        const unmet = [];

        for (const [metric, value] of Object.entries({ support, confidence })) {
            const slider = form.elements.namedItem(metric);
            slider.nextElementSibling.value = slider.value + '%';
            slider.setAttribute('aria-valuetext', slider.value + '%');
            result.querySelector('[data-' + metric + ']').textContent = format.format(value) + '%';
            if (value < Number(slider.value)) unmet.push(metric);
        }

        result.querySelector('.lab-verdict').textContent = unmet.length
            ? 'Di bawah ambang ' + unmet.join(' dan ')
            : 'Memenuhi kedua ambang';
    }

    function select(nextTable, nextRow) {
        if (nextTable !== table) table.hidden = true;
        row.querySelector('a').setAttribute('aria-current', 'false');
        table = nextTable;
        row = nextRow;
        table.hidden = false;
        row.querySelector('a').setAttribute('aria-current', 'true');
        categories.forEach(link => link.setAttribute('aria-current', String(link.dataset.start === table.dataset.base)));
        lab.querySelectorAll('[data-category]').forEach(label => label.textContent = table.dataset.base);
        result.querySelector('[data-other]').textContent = row.dataset.pair;
        result.querySelector('[data-count]').textContent = row.dataset.count;
        result.querySelector('[data-base-count]').textContent = table.dataset.amount;
        updateResult();
        const url = new URL(row.querySelector('a').href);
        history.replaceState(null, '', location.pathname + url.search);
    }

    lab.addEventListener('click', event => {
        const link = event.target.closest('[data-start], [data-pair] a');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (link.dataset.start) {
            const next = tables.find(item => item.dataset.base === link.dataset.start);
            const reverse = link.dataset.start === row.dataset.pair;
            const target = reverse ? next.querySelector('[data-pair="' + table.dataset.base + '"]') : next.tBodies[0].rows[0];
            select(next, target);
        } else {
            select(table, link.closest('tr'));
            if (matchMedia('(max-width: 860px)').matches) result.scrollIntoView({ block: 'nearest' });
        }
    });

    form.hidden = false;
    form.addEventListener('input', updateResult);
    form.addEventListener('reset', () => requestAnimationFrame(updateResult));
    updateResult();
}
