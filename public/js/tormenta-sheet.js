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
    const update = () => {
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
        byId('t20-path-label').hidden = !cls.rules.casting;
        byId('t20-path').disabled = !cls.rules.casting;
        if (cls.rules.casting) byId('t20-path').value = cls.rules.casting;
        const attributes = attrs();
        Object.entries(race.rules.bonuses || {}).forEach(([key, value]) => attributes[key] += value);
        checks('human_bonus').forEach(el => attributes[el.value]++);
        const trained = new Set([...form.querySelectorAll('.t20-choice[data-entry-type="skill"] input:checked')].map(el => el.closest('label').dataset.entryName));
        const maxCircle = Math.min(5, 1 + Math.floor((level - 1) / 4));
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
            if (group === 'power_ids') visible = level > 1 && (!req.class || req.class === cls.name)
                && level >= (req.min_level || 1) && (!req.attribute || attributes[req.attribute] >= (req.minimum || 0))
                && (!req.also_attribute || attributes[req.also_attribute] >= (req.also_minimum || 0))
                && (!req.trained || trained.has(req.trained));
            if (group === 'spell_ids' || group === 'memorized_spell_ids') visible = Boolean(cls.rules.casting)
                && rules.circle <= maxCircle && (group !== 'memorized_spell_ids' || known.has(label.querySelector('input').value));
            setVisible(label, visible);
        });
        let hp = null, mana = null;
        if (cls.rules.hp_initial !== undefined && race.name) {
            hp = cls.rules.hp_initial + attributes.constitution + (level - 1) * (cls.rules.hp_per_level + attributes.constitution);
            mana = (cls.rules.mana_per_level + (race.rules.mana_per_level || 0)) * level
                + (cls.rules.casting === 'mago' ? Math.max(0, attributes.intelligence) : 0);
            const powers = form.querySelectorAll('.t20-choice[data-entry-type="general_power"] input:checked, .t20-choice[data-entry-type="class_power"] input:checked');
            powers.forEach(el => {
                const mechanics = JSON.parse(el.closest('label').dataset.mechanics || '{}');
                hp += (mechanics.hp_per_level || 0) * level;
                mana += (mechanics.mana_per_two_levels || 0) * Math.floor(level / 2);
            });
        }
        byId('t20-hp').textContent = hp === null ? '—' : Math.max(1, hp);
        byId('t20-mana').textContent = mana === null ? '—' : Math.max(0, mana);
        const hints = {
            class_skill_ids: 'Escolha uma de cada grupo obrigatório e mais ' + (cls.rules.skill_count || 0) + ' da classe.',
            bonus_skill_ids: 'Escolha ' + Math.max(0, attributes.intelligence) + ' perícias adicionais.',
            race_benefit_ids: 'Escolha ' + (race.rules.benefits || 0) + ' benefícios, com até um poder.',
            origin_benefit_ids: 'Escolha dois benefícios da origem.',
            power_ids: 'Escolha ' + (level - 1) + ' poderes de nível.',
            spell_ids: cls.rules.casting ? 'Escolha ' + (4 + level - 1 + Math.floor((level - 1) / 4)) + ' magias.' : '',
            memorized_spell_ids: 'Escolha metade das conhecidas, arredondando para baixo.',
            item_ids: 'Selecione os itens da ficha.'
        };
        Object.entries(hints).forEach(([key, value]) => {
            const hint = form.querySelector('[data-hint="' + key + '"]');
            if (hint) hint.textContent = value;
        });
        ['race_benefit_ids', 'spell_ids', 'memorized_spell_ids'].forEach(key => {
            const group = form.querySelector('[data-group="' + key + '"]');
            group.hidden = !(key === 'race_benefit_ids' ? human : Boolean(cls.rules.casting));
        });
    };
    form.addEventListener('change', update);
    form.addEventListener('input', update);
    update();
})();
