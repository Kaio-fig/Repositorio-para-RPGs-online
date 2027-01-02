(() => {
    const form = document.getElementById('t20-sheet');
    if (!form) return;
    const byId = id => document.getElementById(id);
    const selected = id => {
        const option = byId(id)?.selectedOptions[0];
        return { name: option?.dataset.name || '', rules: JSON.parse(option?.dataset.mechanics || '{}') };
    };
    const labels = [...form.querySelectorAll('.t20-choice[data-entry-name]')];
    const checks = name => [...form.querySelectorAll('input[name="' + name + '[]"]:checked')];
    const attrs = () => Object.fromEntries([...form.querySelectorAll('[data-attribute]')].map(el => [el.dataset.attribute, Number(el.value)]));
    const setVisible = (label, visible) => {
        label.hidden = !visible;
        const input = label.querySelector('input');
        input.disabled = !visible;
        if (!visible) input.checked = false;
    };
    const modData = JSON.parse(byId('t20-mod-data')?.textContent || '{}');
    const modPanel = byId('t20-item-options');
    const modHost = byId('t20-item-mods');
    const modBlocks = new Map();
    const updateItemMods = () => {
        const items = labels.filter(label => label.dataset.entryType === 'item' && label.querySelector('input').checked);
        const active = new Set(items.map(label => label.querySelector('input').value));
        modBlocks.forEach((block, id) => {
            block.hidden = !active.has(id);
            block.querySelectorAll('input, select').forEach(input => {
                const modId = input.dataset.modChoiceFor;
                const checked = !modId || [...block.querySelectorAll('[data-mod-id]')].some(el => el.dataset.modId === modId && el.checked);
                input.disabled = !active.has(id) || !checked;
            });
        });
        items.forEach(label => {
            const id = label.querySelector('input').value;
            const options = modData.options?.[id] || [];
            if (!options.length || modBlocks.has(id)) return;
            const block = document.createElement('details');
            const title = document.createElement('summary');
            title.textContent = label.dataset.entryName;
            block.append(title);
            options.forEach(mod => {
                const row = document.createElement('label');
                row.className = 't20-choice';
                const input = document.createElement('input');
                input.type = 'checkbox';
                input.name = 'item_modifications[' + id + '][]';
                input.value = mod.id;
                input.checked = (modData.selected?.[id] || []).map(String).includes(String(mod.id));
                const text = document.createElement('span');
                text.textContent = mod.name + ' · ' + (mod.kind === 'superior' ? 'Melhoria' : 'Encanto');
                const small = document.createElement('small');
                small.textContent = mod.summary;
                text.append(small);
                row.append(input, text);
                block.append(row);
                if (mod.choice) {
                    const field = document.createElement('label');
                    field.textContent = mod.choice + ' — ' + mod.name;
                    const value = document.createElement(mod.choiceType ? 'select' : 'input');
                    if (mod.choiceType) {
                        value.add(new Option('Selecione', ''));
                        (modData.references || []).filter(r => r.type === mod.choiceType)
                            .forEach(r => value.add(new Option(r.name, r.id)));
                    } else value.type = 'text';
                    value.name = 'item_modification_choices[' + id + '][' + mod.id + ']';
                    value.maxLength = 80;
                    value.value = modData.choices?.[id]?.[mod.id] || '';
                    const sync = () => { field.hidden = !input.checked; value.disabled = !input.checked; value.required = input.checked; };
                    input.addEventListener('change', sync);
                    value.dataset.modChoiceFor = String(mod.id);
                    input.dataset.modId = String(mod.id);
                    field.append(value);
                    block.append(field);
                    sync();
                }
            });
            modHost.append(block);
            modBlocks.set(id, block);
        });
        modPanel.hidden = ![...modBlocks.values()].some(block => !block.hidden);
    };
    const update = () => {
        updateItemMods();
        const race = selected('t20-race');
        const cls = selected('t20-class');
        const origin = selected('t20-origin');
        const level = Math.max(1, Math.min(20, Number(byId('t20-level').value) || 1));
        const human = Boolean(race.rules.flexible_bonuses);
        byId('t20-human').hidden = !human;
        form.querySelectorAll('#t20-human input').forEach(el => {
            el.disabled = !human;
            if (!human) el.checked = false;
        });
        byId('t20-path-label').hidden = !cls.rules.casting || cls.rules.casting === 'divina';
        byId('t20-path').disabled = !cls.rules.casting;
        if (cls.rules.casting) byId('t20-path').value = cls.rules.casting;
        const deity = byId('t20-deity');
        [...deity.options].forEach(option => {
            const allowed = !option.value || JSON.parse(option.dataset.pairs || '[]').includes(race.name + '|' + cls.name);
            option.hidden = !allowed;
            option.disabled = !allowed;
            if (!allowed && option.selected) deity.value = '';
        });
        const attributes = attrs();
        Object.entries(race.rules.bonuses || {}).forEach(([key, value]) => attributes[key] += value);
        checks('human_bonus').forEach(el => attributes[el.value]++);
        const increase = labels.some(label => label.querySelector('input').checked
            && JSON.parse(label.dataset.requirements || '{}').choice === 'attribute');
        byId('t20-increase-label').hidden = !increase;
        byId('t20-increase').disabled = !increase;
        byId('t20-increase').required = increase;
        if (!increase) byId('t20-increase').value = '';
        if (increase && byId('t20-increase').value) attributes[byId('t20-increase').value]++;
        const trained = new Set([...form.querySelectorAll('.t20-choice[data-entry-type="skill"] input:checked')].map(el => el.closest('label').dataset.entryName));
        const maxCircle = cls.rules.casting ? Math.min(5, 1 + Math.floor((level - 1) / 4)) : 0;
        const chosenPowers = labels.filter(label => label.querySelector('input').checked
            && ['general_power', 'class_power', 'tormenta_power', 'granted_power'].includes(label.dataset.entryType));
        const powerName = label => JSON.parse(label.dataset.mechanics || '{}').base_name || label.dataset.entryName;
        const powerNames = chosenPowers.map(powerName);
        const tormentaCount = chosenPowers.filter(label => label.dataset.entryType === 'tormenta_power').length;
        const proficient = ['Guerreiro', 'Clérigo'].includes(cls.name) ? ['armaduras pesadas', 'escudos', ...(cls.name === 'Guerreiro' ? ['armas marciais'] : [])] : [];
        const eligible = (req, label) => {
            const others = powerNames.filter(name => name !== powerName(label));
            return !req.configuration && !req.specialization
                && (!req.class || req.class === cls.name) && (!req.races || req.races.includes(race.name)) && level >= (req.min_level || 1)
                && (!req.attribute || attributes[req.attribute] >= (req.minimum || 0))
                && (!req.also_attribute || attributes[req.also_attribute] >= (req.also_minimum || 0))
                && (!req.trained || trained.has(req.trained))
                && (!req.trained_all || req.trained_all.every(name => trained.has(name)))
                && (!req.skill_any || req.skill_any.some(name => trained.has(name)))
                && (!req.path || req.path === byId('t20-path').value)
                && (!req.casting || Boolean(cls.rules.casting))
                && (!req.min_circle || maxCircle >= req.min_circle)
                && (!req.deities || req.deities.includes(deity.value))
                && (!req.proficiency || proficient.includes(req.proficiency))
                && (!req.spell_required || labels.some(l => l.dataset.entryName === req.spell_required && l.querySelector('input').checked))
                && (!req.powers || req.powers.every(name => others.includes(name)))
                && (!req.any_powers || req.any_powers.some(name => others.includes(name)))
                && (!req.tormenta_count || tormentaCount - (label.dataset.entryType === 'tormenta_power' ? 1 : 0) >= req.tormenta_count);
        };
        const known = new Set(checks('spell_ids').map(el => el.value));
        labels.forEach(label => {
            const group = label.closest('[data-group]').dataset.group;
            const name = label.dataset.entryName;
            const type = label.dataset.entryType;
            const rules = JSON.parse(label.dataset.mechanics || '{}');
            const req = JSON.parse(label.dataset.requirements || '{}');
            let visible = true;
            if (group === 'class_skill_ids') visible = [...(cls.rules.skill_groups || []).flat(), ...(cls.rules.skill_pool || [])].includes(name);
            if (group === 'race_benefit_ids') visible = Boolean(race.rules.benefits) && (type === 'skill' || type === 'general_power');
            if (group === 'origin_benefit_ids') visible = (origin.rules.benefits || []).includes(name);
            const needsConfiguration = Boolean(req.configuration || req.specialization);
            const displayReq = { ...req };
            delete displayReq.configuration;
            delete displayReq.specialization;
            if (group === 'power_ids') visible = level > 1 && !rules.origin_only && eligible(displayReq, label);
            if (group === 'race_benefit_ids' && rules.origin_only) visible = false;
            if (group === 'granted_power_ids') visible = Boolean(deity.value) && eligible(displayReq, label);
            if (group === 'spell_ids' || group === 'memorized_spell_ids') visible = Boolean(cls.rules.casting)
                && [cls.rules.casting === 'divina' ? 'divine' : 'arcane', 'universal'].includes(rules.tradition) && (group !== 'memorized_spell_ids' || cls.rules.casting === 'mago') && rules.circle <= maxCircle && (group !== 'memorized_spell_ids' || known.has(label.querySelector('input').value));
            setVisible(label, visible);
            if (needsConfiguration) {
                const input = label.querySelector('input');
                input.disabled = true;
                input.checked = false;
            }
        });
        let hp = null, mana = null;
        if (cls.rules.hp_initial !== undefined && race.name) {
            hp = cls.rules.hp_initial + attributes.constitution + (level - 1) * (cls.rules.hp_per_level + attributes.constitution);
            mana = (cls.rules.mana_per_level + (race.rules.mana_per_level || 0)) * level
                + (cls.rules.casting === 'mago' ? Math.max(0, attributes.intelligence) : cls.rules.casting_attribute ? Math.max(0, attributes[cls.rules.casting_attribute]) : 0);
            const powers = labels.filter(label => ['general_power', 'class_power', 'tormenta_power', 'granted_power'].includes(label.dataset.entryType) && label.querySelector('input').checked).map(label => label.querySelector('input'));
            powers.forEach(el => {
                const mechanics = JSON.parse(el.closest('label').dataset.mechanics || '{}');
                hp += (mechanics.hp_per_level || 0) * level;
                mana += (mechanics.mana_per_two_levels || 0) * Math.floor(level / 2)
                    + (mechanics.mana_per_level || 0) * level
                    + (mechanics.mana_odd_levels || 0) * Math.ceil(level / 2);
            });
        }
        byId('t20-hp').textContent = hp === null ? '—' : Math.max(1, hp);
        byId('t20-mana').textContent = mana === null ? '—' : Math.max(0, mana);
        const hints = {
            class_skill_ids: 'Escolha uma de cada grupo obrigatório e mais ' + (cls.rules.skill_count || 0) + ' da classe.',
            bonus_skill_ids: 'Escolha ' + Math.max(0, attributes.intelligence) + ' perícias adicionais.',
            race_benefit_ids: 'Escolha ' + (race.rules.benefits || 0) + ' benefícios, com até um poder.',
            origin_benefit_ids: 'Escolha dois benefícios da origem.',
            granted_power_ids: cls.name === 'Clérigo' ? 'Escolha dois poderes da divindade.' : 'Escolha um poder da divindade.',
            power_ids: 'Escolha ' + (level - 1) + ' poderes de nível.',
            spell_ids: cls.rules.casting ? 'Escolha ' + (cls.rules.casting === 'divina' ? 3 + level - 1 : 4 + level - 1 + Math.floor((level - 1) / 4)) + ' magias.' : '',
            memorized_spell_ids: 'Escolha metade das conhecidas, arredondando para baixo.',
            item_ids: 'Selecione os itens. As modificações ficam abaixo da lista de equipamentos, após fechar o seletor.'
        };
        Object.entries(hints).forEach(([key, value]) => {
            const hint = form.querySelector('[data-hint="' + key + '"]');
            if (hint) hint.textContent = value;
        });
        form.querySelector('[data-group="granted_power_ids"]').hidden = !deity.value;
        ['race_benefit_ids', 'spell_ids', 'memorized_spell_ids'].forEach(key => {
            const group = form.querySelector('[data-group="' + key + '"]');
            group.hidden = !(key === 'race_benefit_ids' ? human : key === 'memorized_spell_ids' ? cls.rules.casting === 'mago' : Boolean(cls.rules.casting));
        });
    };
    form.addEventListener('change', event => {
        if (event.target.name === 'spell_ids[]' && !event.target.checked) {
            const memo = [...form.querySelectorAll('input[name="memorized_spell_ids[]"]')]
                .find(input => input.value === event.target.value && input.checked);
            if (memo) {
                memo.checked = false;
                byId('t20-spell-notice').textContent = 'A magia também foi removida das memorizadas. Escolha outra para completar a quantidade.';
            }
        }
        update();
    });
    form.addEventListener('input', update);
    update();
})();
