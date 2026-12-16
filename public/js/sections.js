(() => {
    const main = document.querySelector('main[data-first]');
    const sections = [...main.querySelectorAll(':scope > section')];
    const tabs = document.querySelectorAll('.tabs a');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let animations = [];

    function showFirst(id, animate) {
        if (main.dataset.first === id) return;

        // Снимаем текущие позиции до отмены анимации, в том числе при быстром обратном клике.
        const tops = sections.map(section => section.getBoundingClientRect().top);
        animations.forEach(animation => animation.cancel());
        main.dataset.first = id;
        tabs.forEach(tab => {
            if (tab.hash === '#' + id) tab.setAttribute('aria-current', 'true');
            else tab.removeAttribute('aria-current');
        });

        if (!animate || reducedMotion.matches || !Element.prototype.animate) return;

        // CSS меняет порядок без пересоздания компонентов Livewire. Анимируем путь из старой позиции.
        animations = sections.map((section, index) => {
            const distance = tops[index] - section.getBoundingClientRect().top;
            const rising = section.id === id;
            return section.animate([
                { transform: 'translateY(' + distance + 'px) scale(1)', opacity: 1 },
                {
                    transform: 'translateY(' + distance / 2 + 'px) scale(' + (rising ? 0.985 : 0.95) + ')',
                    opacity: rising ? 1 : 0.38,
                },
                { transform: 'translateY(0) scale(1)', opacity: 1 },
            ], { duration: 540, easing: 'cubic-bezier(.45, 0, .2, 1)' });
        });
    }

    showFirst(location.hash === '#deadlines' ? 'deadlines' : 'calculator', false);
    document.querySelectorAll('.tabs a, .brand').forEach(link => {
        link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            showFirst(link.hash.slice(1), true);
            history.replaceState(history.state, '', link.hash);
            if (window.scrollY > 0) {
                window.scrollTo({ top: 0, behavior: reducedMotion.matches ? 'instant' : 'smooth' });
            }
        });
    });
})();
