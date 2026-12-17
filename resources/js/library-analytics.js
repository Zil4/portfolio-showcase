export function setupLibrary(library) {
    const bars = library.querySelectorAll('[data-month]');
    const detail = library.querySelector('.loan-detail');
    const scroll = library.querySelector('.loan-scroll');

    function select(bar) {
        bars.forEach(item => item.setAttribute('aria-pressed', String(item === bar)));
        detail.textContent = bar.getAttribute('aria-label');
    }

    const observer = new ResizeObserver(() => {
        const active = scroll.querySelector('[aria-pressed=true]');
        scroll.scrollLeft = active.offsetLeft - (scroll.clientWidth - active.offsetWidth) / 2;
    });
    observer.observe(scroll);
    bars.forEach(bar => {
        bar.addEventListener('click', () => select(bar));
        bar.addEventListener('focus', () => select(bar));
    });

    const csv = ['bulan,peminjaman,tepat_waktu,terlambat'];
    for (const row of library.querySelectorAll('[data-period]')) {
        const counts = row.cells.length === 4
            ? [...row.cells].slice(1).map(cell => cell.textContent.trim())
            : ['', '', ''];
        csv.push([row.dataset.period, ...counts].join(','));
    }
    const download = library.querySelector('[download]');
    download.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv.join('\r\n'));
    download.hidden = false;
}
