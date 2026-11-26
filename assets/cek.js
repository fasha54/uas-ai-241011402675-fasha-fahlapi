const form = document.getElementById('form-cek');

if (form) {
    const count = document.getElementById('pilihan-count');
    const zones = form.querySelectorAll('.zone');

    form.addEventListener('change', () => {
        count.textContent = String(form.querySelectorAll('input:checked').length).padStart(2, '0');
        for (const zone of zones) {
            const checked = zone.querySelectorAll('input:checked').length;
            const total = zone.querySelectorAll('input[type="checkbox"]').length;
            zone.querySelector('[data-zone-count]').textContent = checked + ' / ' + total;
        }
    });

    for (const link of document.querySelectorAll('.diagram-caption a')) {
        link.addEventListener('click', () => {
            const zone = document.getElementById(link.hash.slice(1));
            if (zone instanceof HTMLDetailsElement) {
                zone.open = true;
            }
        });
    }

    const target = document.getElementById(location.hash.slice(1));
    if (target instanceof HTMLDetailsElement && !target.open) {
        target.open = true;
        target.scrollIntoView();
    } else if (target && target.id === 'hasil') {
        target.focus({preventScroll: true});
    }
}

if (location.hash === '#konsultasi') {
    document.getElementById('konsultasi')?.focus({preventScroll: true});
}
