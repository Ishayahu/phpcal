(() => {
    'use strict';

    const page = document.body;
    // Explicit URL parameters override stored preferences without overwriting them.
    const url = new URL(location.href);
    const allowed = {lang: ['ru', 'he', 'en'], theme: ['classic', 'modern', 'accessible']};
    const storageKey = key => 'phpcal.' + key;
    try {
        let changed = false;
        for (const [key, values] of Object.entries(allowed)) {
            const saved = localStorage.getItem(storageKey(key));
            if (!url.searchParams.has(key) && values.includes(saved)) {
                url.searchParams.set(key, saved);
                changed = true;
            }
        }
        if (changed) {
            location.replace(url.href);
            return;
        }
    } catch (_) { /* Storage may be disabled, including in an iframe. */ }

    document.addEventListener('click', event => {
        const link = event.target.closest('a[data-preference]');
        if (!link || event.defaultPrevented || event.button !== 0 ||
            event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const {preference, value} = link.dataset;
        if (!allowed[preference]?.includes(value)) return;
        try { localStorage.setItem(storageKey(preference), value); } catch (_) {}
    });

    const switcher = document.getElementById('access-switch');
    if (switcher) {
        const button = switcher.querySelector('button');
        let collapsed = false;
        try { collapsed = localStorage.getItem(storageKey('accessCollapsed')) === '1'; } catch (_) {}
        function position() {
            if (collapsed) document.querySelector('footer').append(switcher);
            else document.querySelector('header').before(switcher);
            button.textContent = collapsed ? '↑' : '×';
            button.setAttribute('aria-label', collapsed ? button.dataset.up : button.dataset.down);
        }
        position();
        button.hidden = false;
        button.addEventListener('click', () => {
            collapsed = !collapsed;
            try { localStorage.setItem(storageKey('accessCollapsed'), collapsed ? '1' : '0'); } catch (_) {}
            position();
            button.focus();
        });
    }

    const selectedDate = page.dataset.date;
    if (page.dataset.today !== '1') return;

    const formatter = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Europe/Moscow', year: 'numeric', month: '2-digit',
        day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23'
    });
    const rows = [...document.querySelectorAll('[data-track-time]')]
        .map(row => ({row, time: row.querySelector('time[datetime]')?.getAttribute('datetime')}))
        .filter(({time}) => /^\d{2}:\d{2}$/.test(time || ''));

    function update() {
        const parts = Object.fromEntries(formatter.formatToParts(new Date())
            .map(({type, value}) => [type, value]));
        const date = parts.year + '-' + parts.month + '-' + parts.day;
        const time = parts.hour + ':' + parts.minute;
        if (date !== selectedDate) {
            const url = new URL(location.href);
            url.searchParams.delete('date');
            location.replace(url.href);
            return;
        }
        for (const entry of rows) {
            const past = entry.time <= time;
            entry.row.classList.toggle('past', past);
        }
        document.dispatchEvent(new CustomEvent('calendar:tick', {detail: {date, time}}));
    }

    update();
    setInterval(update, 1000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) update();
    });
    window.addEventListener('pageshow', update);
    window.addEventListener('focus', update);
})();
