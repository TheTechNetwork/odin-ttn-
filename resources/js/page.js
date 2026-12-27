// The behaviour of the server-rendered parts: tabs, switches, selections and confirmations.

document.querySelectorAll('[role=tablist]').forEach((list) => {
    const tabs = [...list.querySelectorAll('[role=tab]')];

    const select = (selected) =>
        tabs.forEach((tab) => {
            tab.setAttribute('aria-selected', tab === selected);
            document.getElementById(tab.getAttribute('aria-controls')).hidden = tab !== selected;
        });

    tabs.forEach((tab) =>
        tab.addEventListener('click', () => {
            select(tab);
            history.replaceState(null, '', `#${tab.getAttribute('aria-controls')}`);
        }),
    );

    const linked = tabs.find((tab) => `#${tab.getAttribute('aria-controls')}` === location.hash);

    if (linked) {
        select(linked);
    }
});

document.querySelectorAll('[data-shows]').forEach((control) => {
    const fields = control.dataset.shows
        .split(' ')
        .filter(Boolean)
        .map((name) => document.getElementById(`${name}_field`));

    const update = () => fields.forEach((field) => (field.hidden = !control.checked));

    control.addEventListener('change', update);
    update();
});

document.querySelectorAll('[data-randomise]').forEach((button) =>
    button.addEventListener('click', () => {
        const bytes = crypto.getRandomValues(new Uint8Array(16));

        document.getElementById(button.dataset.randomise).value = Array.from(bytes, (byte) =>
            byte.toString(16).padStart(2, '0'),
        ).join('');
    }),
);

document.querySelectorAll('form[data-confirm]').forEach((form) =>
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    }),
);

document.querySelectorAll('[data-select-all]').forEach((all) => {
    const boxes = [...all.form.querySelectorAll('input[name="selected[]"]')];
    const buttons = document.querySelectorAll('[data-needs-selection]');

    const update = () => {
        const selected = boxes.filter((box) => box.checked).length;

        all.checked = selected > 0 && selected === boxes.length;
        all.indeterminate = selected > 0 && selected < boxes.length;
        buttons.forEach((button) => (button.disabled = selected === 0));
    };

    all.addEventListener('change', () => {
        boxes.forEach((box) => (box.checked = all.checked));
        update();
    });

    boxes.forEach((box) => box.addEventListener('change', update));
    update();
});
