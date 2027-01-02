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

        if (host.dataset.group === 'spell_ids') {
            const notice = document.getElementById('t20-spell-notice');
            if (notice) {
                notice.classList.add('catalog-picker-notice');
                dialog.insertBefore(notice, results);
            }
        }
        if (host.hasAttribute('data-catalog-items')) {
            const notice = document.createElement('p');
            notice.className = 'muted small';
            notice.textContent = 'Encantos, artefatos e itens sem preço identificado estão disponíveis no catálogo para consulta.';
            dialog.insertBefore(notice, results);
        }

        const rows = [...list.children];
        const spellFilters = {};
        const schoolCounts = document.createElement('p');
        schoolCounts.className = 'catalog-picker-school-counts';
        schoolCounts.setAttribute('aria-live', 'polite');
        const traditionLabels = { arcane: 'Arcana', divine: 'Divina', universal: 'Universal' };
        const spellData = row => {
            try {
                const data = JSON.parse(row.dataset.mechanics || '{}');
                return { school: data.school || '', tradition: data.tradition || '', circle: String(data.circle || '') };
            } catch (_) { return { school: '', tradition: '', circle: '' }; }
        };
        if (host.hasAttribute('data-catalog-spells')) {
            const filters = document.createElement('div');
            filters.className = 'catalog-picker-filters';
            const fields = { school: 'Escola', tradition: 'Tradição', circle: 'Círculo' };
            Object.entries(fields).forEach(([key, name]) => {
                const field = document.createElement('label');
                field.textContent = name;
                const select = document.createElement('select');
                select.add(new Option('Todas as opções', ''));
                const values = [...new Set(rows.map(row => spellData(row)[key]).filter(Boolean))].sort((a, b) => a.localeCompare(b, 'pt-BR', { numeric: true }));
                values.forEach(value => select.add(new Option(key === 'tradition' ? (traditionLabels[value] || value) : key === 'circle' ? value + 'º círculo' : value, value)));
                field.append(select);
                filters.append(field);
                spellFilters[key] = select;
            });
            dialog.insertBefore(filters, status);
            dialog.insertBefore(schoolCounts, results);
        }
        let itemType;
        if (host.hasAttribute('data-catalog-items')) {
            const labels = { weapon: 'Armas', ammunition: 'Munição', armor_light: 'Armadura leve', armor_heavy: 'Armadura pesada',
                shield: 'Escudos', esoteric: 'Esotéricos', tool: 'Ferramentas', clothing: 'Vestuário', consumable: 'Consumíveis',
                accessory: 'Acessórios', magic: 'Itens mágicos', equipment: 'Equipamento', mount: 'Montarias', vehicle: 'Veículos' };
            const field = document.createElement('label');
            field.className = 'catalog-picker-item-filter';
            field.textContent = 'Tipo de item';
            itemType = document.createElement('select');
            itemType.add(new Option('Todos os tipos', ''));
            Object.entries(labels).forEach(([key, value]) => itemType.add(new Option(value, key)));
            field.append(itemType);
            dialog.insertBefore(field, status);
            itemType.addEventListener('change', () => refresh());
        }
        const countName = host.dataset.catalogCountName;
        const selectedCount = () => [...list.querySelectorAll('input[type="checkbox"]:checked')]
            .filter(input => !countName || input.name === countName).length;
        const refresh = () => {
            if (host.hasAttribute('data-catalog-spells')) {
                const available = rows.filter(row => !row.hidden && row.dataset.sourceAllowed !== 'false');
                Object.entries(spellFilters).forEach(([key, select]) => {
                    const current = select.value;
                    const values = [...new Set(available.map(row => spellData(row)[key]).filter(Boolean))]
                        .sort((a, b) => a.localeCompare(b, 'pt-BR', { numeric: true }));
                    select.replaceChildren(new Option('Todas as opções', ''));
                    values.forEach(value => select.add(new Option(key === 'tradition' ? (traditionLabels[value] || value)
                        : key === 'circle' ? value + 'º círculo' : value, value)));
                    select.value = values.includes(current) ? current : '';
                });
            }
            const needle = normalize(search.value.trim());
            let visible = 0;
            rows.forEach(row => {
                const text = normalize(row.dataset.choiceText || row.textContent);
                const spell = spellData(row);
                const matches = text.includes(needle) && (!itemType || !itemType.value || JSON.parse(row.dataset.mechanics || '{}').item_type === itemType.value) && Object.entries(spellFilters).every(([key, select]) => !select.value || (spell[key] === select.value || (key === 'tradition' && spell[key] === 'universal' && ['arcane', 'divine'].includes(select.value))));
                row.dataset.catalogSearchHidden = String(!matches);
                if (matches && !row.hidden && row.dataset.sourceAllowed !== 'false') visible++;
            });
            if (host.hasAttribute('data-catalog-spells')) {
                const totals = new Map();
                rows.filter(row => row.querySelector('input[type="checkbox"]:checked')).forEach(row => {
                    const spell = spellData(row);
                    if (!spell.school) return;
                    const key = (traditionLabels[spell.tradition] || spell.tradition) + ' · ' + spell.school;
                    totals.set(key, (totals.get(key) || 0) + 1);
                });
                schoolCounts.textContent = 'Referência visual de 3 por escola e tradição. '
                    + (totals.size ? [...totals].map(([key, value]) => key + ': ' + value + '/3').join(' · ') : 'Nenhuma magia selecionada.');
            }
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
        Object.values(spellFilters).forEach(select => select.addEventListener('change', refresh));
        form.addEventListener('change', () => queueMicrotask(refresh));
        form.addEventListener('input', () => queueMicrotask(refresh));
        refresh();
    });
})();
