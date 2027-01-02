const instrument = document.getElementById('supel');

if (instrument) {
    const total = Number(instrument.dataset.count);
    const bar = instrument.querySelector('.if-savebar');
    const summary = bar.querySelector('output');
    const progress = bar.querySelector('progress');
    const updateScore = () => {
        const answers = [...instrument.querySelectorAll('input[type=radio]:checked')];
        const score = answers.reduce((sum, input) => sum + Number(input.value), 0);
        const grade = answers.length === total ? ' · Nilai ' + (score * 100 / (4 * total)).toFixed(2) : '';
        progress.value = answers.length;
        summary.textContent = `${answers.length}/${total} terisi · Skor ${score}/${4 * total}${grade}`;
    };

    instrument.addEventListener('change', ({ target }) => {
        if (target.type !== 'radio') return;
        target.closest('fieldset').querySelector('[data-score-text]').textContent = target.dataset.scoreLabel;
        updateScore();
    });
    updateScore();

    const warn = (event) => {
        event.preventDefault();
        event.returnValue = true;
    };
    instrument.addEventListener('input', () => window.addEventListener('beforeunload', warn));
    instrument.addEventListener('submit', (event) => {
        if (event.submitter?.value === 'selesai' && progress.value < total) {
            event.preventDefault();
            const missing = instrument.querySelector('.if-question:not(:has(:checked))');
            missing.querySelector('[data-score-text]').textContent = 'Pilih skor untuk menyelesaikan tahap atau simpan sebagai draf.';
            missing.querySelector('input').focus();
            missing.scrollIntoView({ block: 'center' });
            return;
        }
        window.removeEventListener('beforeunload', warn);
    });

    const keepVisible = () => {
        const bottom = getComputedStyle(bar).position === 'sticky' ? bar.getBoundingClientRect().top : window.innerHeight;
        const field = document.activeElement;
        if (instrument.contains(field) && !bar.contains(field) && field.getBoundingClientRect().bottom > bottom - 12) {
            field.scrollIntoView({ block: 'center' });
        }
    };
    new ResizeObserver(() => {
        instrument.style.setProperty('--bar-height', bar.offsetHeight + 16 + 'px');
        keepVisible();
    }).observe(bar);
    instrument.addEventListener('focusin', () => requestAnimationFrame(keepVisible));
}
