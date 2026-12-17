// Allocate the remaining percentage points using the largest remainders.
function balance(inputs, changed, previous) {
    const others = inputs.filter(input => input !== changed);
    const remaining = 100 - Number(changed.value);
    let shares = others.map(input => previous.get(input));
    if (!shares.some(Boolean)) shares = others.map(input => Number(input.dataset.default));
    const sum = shares.reduce((a, b) => a + b);
    const parts = others.map((input, index) => {
        const scaled = shares[index] * remaining;
        return { input, points: Math.floor(scaled / sum), remainder: scaled % sum };
    });
    const extra = remaining - parts.reduce((n, part) => n + part.points, 0);
    parts.sort((a, b) => b.remainder - a.remainder);
    parts.forEach((part, index) => part.input.value = part.points + Number(index < extra));
}

function setupComparison(root) {
    const controls = root.querySelector('.comparison-selects');
    const selects = [...controls.querySelectorAll('select')];
    const table = root.querySelector('.comparison-table table');

    function compare() {
        for (const row of table.rows) {
            const cells = [...row.querySelectorAll('[data-book]')];
            cells.forEach(cell => cell.hidden = true);
            for (const select of selects) {
                const selected = cells.find(cell => cell.dataset.book === select.value);
                selected.hidden = false;
                row.append(selected);
            }
        }
        selects.forEach((select, index) => {
            for (const option of select.options) {
                option.disabled = option.value === selects[1 - index].value;
            }
        });
    }

    controls.hidden = false;
    controls.addEventListener('change', compare);
    compare();
}

export function setupSimulator(root) {
    setupComparison(root);
    const form = root.querySelector('form');
    const inputs = [...form.querySelectorAll('input[type=range]')];
    const status = root.querySelector('.simulation-status');
    const output = root.querySelector('#ranking');
    const submit = form.querySelector('[type=submit]');
    const winner = form.querySelector('.compact-winner');
    let previous;
    let timer;
    let pending;

    function snapshot() {
        previous = new Map(inputs.map(input => [input, Number(input.value)]));
    }

    function showWeights() {
        inputs.forEach(input => {
            input.previousElementSibling.value = input.value + '%';
            input.setAttribute('aria-valuetext', input.value + '%');
        });
    }

    async function calculate() {
        const params = new URLSearchParams(new FormData(form));
        const controller = new AbortController();
        pending = controller;
        try {
            const response = await fetch(form.dataset.results + '?' + params, { signal: controller.signal });
            if (!response.ok) throw new Error('Perhitungan gagal');
            const html = await response.text();
            if (controller.signal.aborted) return;
            const template = document.createElement('template');
            template.innerHTML = html;
            if (!template.content.querySelector('.ranked-books')) throw new Error('Hasil tidak tersedia');
            template.content.querySelector('details').open = output.querySelector('details').open;
            output.replaceChildren(template.content);
            winner.querySelector('strong').textContent = output.querySelector('li strong').textContent;
            winner.hidden = false;
            status.textContent = '';
            submit.hidden = true;
            const isDefault = inputs.every(input => input.value === input.dataset.default);
            history.replaceState(null, '', isDefault ? form.action : form.action + '?' + params);
        } catch {
            if (controller.signal.aborted) return;
            status.textContent = 'Hasil belum diperbarui. Tekan Hitung peringkat untuk mencoba lagi.';
            submit.hidden = false;
            winner.hidden = true;
        } finally {
            if (!controller.signal.aborted) output.removeAttribute('aria-busy');
        }
    }

    function schedule() {
        showWeights();
        clearTimeout(timer);
        pending?.abort();
        output.setAttribute('aria-busy', 'true');
        timer = setTimeout(calculate, 140);
    }

    snapshot();
    showWeights();
    submit.hidden = true;
    winner.hidden = false;
    form.querySelector('[data-instructions]').textContent = 'Geser satu bobot. Bobot lainnya menyesuaikan agar total tetap 100%.';
    form.addEventListener('input', event => {
        balance(inputs, event.target, previous);
        schedule();
    });
    form.addEventListener('change', snapshot);
    form.querySelector('[data-reset]').addEventListener('click', event => {
        event.preventDefault();
        inputs.forEach(input => input.value = input.dataset.default);
        snapshot();
        schedule();
    });
}
