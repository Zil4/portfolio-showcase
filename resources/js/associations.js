export function setupAssociations(root) {
    const form = root.querySelector('form');
    const { support, confidence } = form.elements;
    const groups = Number(root.dataset.groups);
    const rules = root.querySelectorAll('details[data-count]');

    function filterRules() {
        const needed = Math.ceil(groups * support.valueAsNumber / 100);
        let matches = 0;

        for (const rule of rules) {
            const { count, base } = rule.dataset;
            rule.hidden = count < needed || 100 * count < confidence.valueAsNumber * base;
            if (rule.hidden) {
                rule.open = false;
            } else {
                matches++;
            }
        }

        for (const input of [support, confidence]) {
            form.querySelector('output[for="' + input.id + '"]').value = input.value + '%';
        }
        root.querySelectorAll('[data-needed]').forEach(el => el.textContent = needed);
        root.querySelector('[data-matches]').textContent = matches;
        root.querySelector('[data-empty]').hidden = matches > 0;
        root.querySelector('[data-hint]').hidden = matches === 0;
        root.querySelector('[data-reason]').hidden = needed <= Number(root.dataset.peak);
        root.querySelector('[data-confidence-reason]').hidden = needed > Number(root.dataset.peak);
    }

    function syncAddress() {
        const url = new URL(location.href);
        url.search = new URLSearchParams(new FormData(form));
        history.replaceState(history.state, '', url);
    }

    form.addEventListener('input', filterRules);
    form.addEventListener('change', syncAddress);
    form.querySelectorAll('[data-preset]').forEach(link => {
        link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            const params = new URL(link.href).searchParams;
            support.value = params.get('support') ?? '20';
            confidence.value = params.get('confidence') ?? '50';
            filterRules();
            syncAddress();
        });
    });
    filterRules();
    form.querySelector('[type="submit"]').hidden = true;
}
