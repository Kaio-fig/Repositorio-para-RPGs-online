(() => {
    const normalize = value => value.toLocaleLowerCase('pt-BR').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    document.querySelectorAll('[data-catalog-picker]').forEach((host, index) => {
        const list = host.querySelector('.choice-list, .t20-options');
        if (!list || typeof HTMLDialogElement === 'undefined' || !HTMLDialogElement.prototype.showModal) return;
        const form = host.closest('form');
        if (!form) return;
        const title = host.dataset.catalogPicker;
        const fallback = host.matches('details') ? host : host.querySelector(':scope > details');
        const id = 'catalog-picker-' + index;
        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'catalog-picker-trigger';
        trigger.setAttribute('aria-haspopup', 'dialog');
        trigger.setAttribute('aria-controls', id);
        const label = document.createElement('span');
        label.textContent = title;
        const count = document.createElement('span');
        count.className = 'catalog-picker-count';
        trigger.append(label, count);

        const dialog = document.createElement('dialog');
        dialog.id = id;
        dialog.className = 'catalog-picker-dialog';
        dialog.setAttribute('aria-labelledby', id + '-title');
        const header = document.createElement('div');
        header.className = 'catalog-picker-header';
        const heading = document.createElement('h2');
        heading.id = id + '-title';
        heading.textContent = title;
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'catalog-picker-close';
        close.textContent = 'Fechar';
        header.append(heading, close);
        const searchLabel = document.createElement('label');
        searchLabel.className = 'catalog-picker-search';
        searchLabel.textContent = 'Buscar por nome';
        const search = document.createElement('input');
        search.type = 'search';
        search.placeholder = 'Digite para filtrar';
        searchLabel.append(search);
        const hint = host.querySelector('[data-hint]');
        const status = document.createElement('p');
        status.className = 'catalog-picker-status';
        status.setAttribute('aria-live', 'polite');
        const results = document.createElement('div');
        results.className = 'catalog-picker-results';
        if (hint) dialog.append(header, searchLabel, hint, status, results);
        else dialog.append(header, searchLabel, status, results);
        results.append(list);
        host.querySelectorAll('.choice-heading').forEach(node => { node.hidden = true; });
        if (host.matches('details')) {
            host.before(trigger, dialog);
            host.hidden = true;
        } else {
            if (fallback) fallback.hidden = true;
            host.append(trigger, dialog);
        }

        const rows = [...list.children];
        const countName = host.dataset.catalogCountName;
        const selectedCount = () => [...list.querySelectorAll('input[type="checkbox"]:checked')]
            .filter(input => !countName || input.name === countName).length;
        const refresh = () => {
            const needle = normalize(search.value.trim());
            let visible = 0;
            rows.forEach(row => {
                const text = normalize(row.dataset.choiceText || row.textContent);
                const matches = text.includes(needle);
                row.dataset.catalogSearchHidden = String(!matches);
                if (matches && !row.hidden && row.dataset.sourceAllowed !== 'false') visible++;
            });
            const selected = selectedCount();
            count.textContent = selected + (selected === 1 ? ' selecionado' : ' selecionados');
            status.textContent = visible + (visible === 1 ? ' opção' : ' opções') + ' · ' + selected + ' selecionados';
        };
        trigger.addEventListener('click', () => {
            search.value = '';
            refresh();
            dialog.showModal();
            search.focus();
        });
        close.addEventListener('click', () => dialog.close());
        dialog.addEventListener('close', () => trigger.focus());
        search.addEventListener('input', refresh);
        form.addEventListener('change', () => queueMicrotask(refresh));
        form.addEventListener('input', () => queueMicrotask(refresh));
        refresh();
    });
})();
