(() => {
    'use strict';
    if (document.body.dataset.today !== '1') return;
    const date = document.getElementById('jewish-date');
    const maariv = document.querySelector('#maarivFirst time')?.dateTime;
    const daytime = document.getElementById('daytime');
    const evening = document.getElementById('evening');
    document.addEventListener('calendar:tick', ({detail: {time}}) => {
        const afterMaariv = Boolean(maariv && time >= maariv);
        date.textContent = afterMaariv ? date.dataset.evening : date.dataset.daytime;
        daytime.classList.toggle('past', afterMaariv);
        evening.classList.toggle('past', !afterMaariv);
    });
})();
