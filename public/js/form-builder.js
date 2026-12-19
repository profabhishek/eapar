/* APAR form builder: add, edit, delete and drag-reorder fields and grading sections.
   The result is posted as one JSON document and fully re-validated on the server.
   DOM is built with createElement/textContent only (no innerHTML with user text). */
(function () {
    'use strict';

    var dataEl = document.getElementById('builder-data');
    if (!dataEl) { return; }
    var boot = JSON.parse(dataEl.textContent);
    var types = {}; boot.types.forEach(function (t) { types[t.value] = t; });
    var stages = {}; boot.stages.forEach(function (s) { stages[s.value] = s.label; });

    var def = boot.definition || { fields: [], grading: [] };
    var fields = (def.fields || []).map(function (f) {
        return { uid: uid(), key: f.key, stage: f.stage, type: f.type, label: f.label || '', help_text: f.help_text || '',
            required: !!f.required, options: (f.options || []).slice(), min: f.min, max: f.max, open: false };
    });
    var sections = (def.grading || []).map(function (s) {
        return { uid: uid(), name: s.name || '', weight: s.weight || 0, parameters: (s.parameters || []).map(function (p) { return { uid: uid(), name: p.name || '' }; }) };
    });

    var listEl = document.getElementById('fields-list');
    var emptyEl = document.getElementById('fields-empty');
    var sectionsEl = document.getElementById('sections-list');

    function uid() { return 'u' + Math.random().toString(36).slice(2, 10); }

    function el(tag, attrs, children) {
        var e = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (k) {
            if (k === 'text') { e.textContent = attrs[k]; }
            else if (k === 'class') { e.className = attrs[k]; }
            else if (k.indexOf('on') === 0) { e.addEventListener(k.slice(2), attrs[k]); }
            else if (attrs[k] !== null && attrs[k] !== undefined && attrs[k] !== false) { e.setAttribute(k, attrs[k] === true ? '' : attrs[k]); }
        });
        (children || []).forEach(function (c) { if (c) { e.appendChild(c); } });
        return e;
    }

    function slug(text) {
        return (text || '').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').replace(/^[^a-z]+/, '').slice(0, 40);
    }

    function uniqueKey(label, self) {
        var base = slug(label) || 'field';
        var key = base, n = 2;
        while (fields.some(function (f) { return f !== self && f.key === key; })) { key = base.slice(0, 45) + '_' + n++; }
        return key;
    }

    /* ------------------------------------------------------------ fields */
    function renderFields() {
        listEl.textContent = '';
        emptyEl.classList.toggle('d-none', fields.length > 0);
        fields.forEach(function (f) { listEl.appendChild(fieldItem(f)); });
    }

    function fieldItem(f) {
        var t = types[f.type];
        var item = el('div', { class: 'builder-item p-2', 'data-uid': f.uid });

        var badgeReq = f.required && t.input ? el('span', { class: 'badge text-bg-danger ms-1', text: 'Required' }) : null;
        var summary = el('div', { class: 'd-flex align-items-center gap-2' }, [
            el('span', { class: 'drag-handle px-1', title: 'Drag to reorder', 'aria-hidden': 'true' }, [el('i', { class: 'bi bi-grip-vertical fs-5' })]),
            el('button', { type: 'button', class: 'btn btn-link text-start text-decoration-none text-body flex-grow-1 field-summary p-0',
                'aria-expanded': f.open ? 'true' : 'false',
                onclick: function () { f.open = !f.open; renderFields(); } }, [
                el('div', { class: 'fw-semibold', text: f.label || '(no label yet)' }),
                el('div', { class: 'small text-muted' }, [document.createTextNode(t.label + ' · ' + stages[f.stage]), badgeReq])
            ]),
            el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', title: 'Move up', 'aria-label': 'Move up', onclick: function () { move(fields, f, -1); renderFields(); } }, [el('i', { class: 'bi bi-arrow-up' })]),
            el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', title: 'Move down', 'aria-label': 'Move down', onclick: function () { move(fields, f, 1); renderFields(); } }, [el('i', { class: 'bi bi-arrow-down' })]),
            el('button', { type: 'button', class: 'btn btn-sm btn-outline-danger', title: 'Delete field', 'aria-label': 'Delete field',
                onclick: function () { if (confirm('Delete the field "' + (f.label || 'untitled') + '"?')) { fields.splice(fields.indexOf(f), 1); renderFields(); } } }, [el('i', { class: 'bi bi-trash' })])
        ]);
        item.appendChild(summary);
        if (f.open) { item.appendChild(fieldEditor(f, t)); }
        return item;
    }

    function input(id, label, value, onInput, extra) {
        var attrs = Object.assign({ class: 'form-control form-control-sm', id: id, value: value === null || value === undefined ? '' : value }, extra || {});
        var inp = el('input', attrs);
        inp.addEventListener('input', function () { onInput(inp.value); });
        return el('div', {}, [el('label', { class: 'form-label small fw-semibold', for: id, text: label }), inp]);
    }

    function fieldEditor(f, t) {
        var box = el('div', { class: 'row g-2 mt-2 border-top pt-2' });
        var p = f.uid;

        box.appendChild(el('div', { class: 'col-md-8' }, [input(p + '-label', t.input ? 'Question / label' : 'Heading text', f.label, function (v) {
            f.label = v;
            if (!f.saved) { f.key = uniqueKey(v, f); }
            var s = document.querySelector('[data-uid="' + f.uid + '"] .field-summary .fw-semibold');
            if (s) { s.textContent = v || '(no label yet)'; }
        }, { maxlength: 300 })]));

        var stageSel = el('select', { class: 'form-select form-select-sm', id: p + '-stage' });
        Object.keys(stages).forEach(function (k) { var o = el('option', { value: k, text: stages[k] }); if (k === f.stage) { o.selected = true; } stageSel.appendChild(o); });
        stageSel.addEventListener('change', function () { f.stage = stageSel.value; renderFields(); });
        box.appendChild(el('div', { class: 'col-md-4' }, [el('label', { class: 'form-label small fw-semibold', for: p + '-stage', text: 'Filled by' }), stageSel]));

        box.appendChild(el('div', { class: 'col-12' }, [input(p + '-help', 'Help text (optional)', f.help_text, function (v) { f.help_text = v; }, { maxlength: 500 })]));

        if (t.input) {
            var req = el('input', { class: 'form-check-input', type: 'checkbox', id: p + '-req' });
            req.checked = f.required;
            req.addEventListener('change', function () { f.required = req.checked; renderFieldsKeepOpen(); });
            box.appendChild(el('div', { class: 'col-12' }, [el('div', { class: 'form-check' }, [req, el('label', { class: 'form-check-label', for: p + '-req', text: 'Required (must be filled before submitting)' })])]));
        }

        if (t.options) {
            var ta = el('textarea', { class: 'form-control form-control-sm', id: p + '-opts', rows: 4 });
            ta.value = f.options.join('\n');
            ta.addEventListener('input', function () {
                f.options = ta.value.split('\n').map(function (s) { return s.trim(); }).filter(function (s) { return s !== ''; });
            });
            box.appendChild(el('div', { class: 'col-12' }, [el('label', { class: 'form-label small fw-semibold', for: p + '-opts', text: 'Options (one per line, at least 2)' }), ta]));
        }

        if (t.limit) {
            var words = { length: ['Minimum characters', 'Maximum characters'], value: ['Minimum value', 'Maximum value'], selections: ['Minimum selections', 'Maximum selections'] }[t.limit];
            var num = function (v) { return v === '' ? null : Number(v); };
            box.appendChild(el('div', { class: 'col-md-6' }, [input(p + '-min', words[0] + ' (optional)', f.min, function (v) { f.min = num(v); }, { type: 'number', step: t.limit === 'value' ? '0.01' : '1' })]));
            box.appendChild(el('div', { class: 'col-md-6' }, [input(p + '-max', words[1] + ' (optional)', f.max, function (v) { f.max = num(v); }, { type: 'number', step: t.limit === 'value' ? '0.01' : '1' })]));
        }
        return box;
    }

    function renderFieldsKeepOpen() { renderFields(); }

    function move(arr, item, dir) {
        var i = arr.indexOf(item), j = i + dir;
        if (j < 0 || j >= arr.length) { return; }
        arr.splice(i, 1); arr.splice(j, 0, item);
    }

    document.querySelectorAll('[data-add-type]').forEach(function (b) {
        b.addEventListener('click', function () {
            var type = b.getAttribute('data-add-type');
            var f = { uid: uid(), key: '', stage: document.getElementById('new-stage').value, type: type, label: '', help_text: '',
                required: false, options: types[type].options ? ['Option 1', 'Option 2'] : [], min: null, max: null, open: true };
            f.key = uniqueKey(types[type].label, f);
            fields.forEach(function (x) { x.open = false; });
            fields.push(f);
            renderFields();
            var labelInput = document.getElementById(f.uid + '-label');
            if (labelInput) { labelInput.focus(); labelInput.scrollIntoView({ block: 'center' }); }
        });
    });

    new Sortable(listEl, {
        handle: '.drag-handle', animation: 150,
        onEnd: function (evt) {
            var moved = fields.splice(evt.oldIndex, 1)[0];
            fields.splice(evt.newIndex, 0, moved);
            renderFields();
        }
    });

    /* ------------------------------------------------------------ grading sections */
    function renderSections() {
        sectionsEl.textContent = '';
        sections.forEach(function (s) { sectionsEl.appendChild(sectionItem(s)); });
        updateWeight();
    }

    function updateWeight() {
        var total = sections.reduce(function (a, s) { return a + (parseInt(s.weight, 10) || 0); }, 0);
        var w = document.getElementById('weight-total');
        w.textContent = total;
        w.className = total === 100 ? 'text-success' : 'text-danger';
    }

    function sectionItem(s) {
        var p = s.uid;
        var box = el('div', { class: 'builder-item p-3', 'data-uid': s.uid });
        box.appendChild(el('div', { class: 'row g-2 align-items-end' }, [
            el('div', { class: 'col-auto' }, [el('span', { class: 'drag-handle section-handle', 'aria-hidden': 'true' }, [el('i', { class: 'bi bi-grip-vertical fs-5' })])]),
            el('div', { class: 'col' }, [input(p + '-name', 'Section name', s.name, function (v) { s.name = v; }, { maxlength: 150 })]),
            el('div', { class: 'col-3' }, [input(p + '-w', 'Weight %', s.weight, function (v) { s.weight = parseInt(v, 10) || 0; updateWeight(); }, { type: 'number', min: 1, max: 100, step: 1 })]),
            el('div', { class: 'col-auto' }, [el('button', { type: 'button', class: 'btn btn-sm btn-outline-danger', 'aria-label': 'Delete section',
                onclick: function () { if (confirm('Delete this grading section?')) { sections.splice(sections.indexOf(s), 1); renderSections(); } } }, [el('i', { class: 'bi bi-trash' })])])
        ]));

        var plist = el('div', { class: 'd-flex flex-column gap-1 mt-2 ms-4' });
        s.parameters.forEach(function (prm) {
            var inp = el('input', { class: 'form-control form-control-sm', value: prm.name, maxlength: 200, 'aria-label': 'Parameter name', placeholder: 'Parameter name' });
            inp.addEventListener('input', function () { prm.name = inp.value; });
            plist.appendChild(el('div', { class: 'd-flex gap-2 align-items-center', 'data-uid': prm.uid }, [
                el('span', { class: 'drag-handle param-handle', 'aria-hidden': 'true' }, [el('i', { class: 'bi bi-grip-vertical' })]),
                inp,
                el('button', { type: 'button', class: 'btn btn-sm btn-outline-danger', 'aria-label': 'Delete parameter',
                    onclick: function () { s.parameters.splice(s.parameters.indexOf(prm), 1); renderSections(); } }, [el('i', { class: 'bi bi-x' })])
            ]));
        });
        box.appendChild(plist);
        new Sortable(plist, { handle: '.param-handle', animation: 150, onEnd: function (e) {
            var m = s.parameters.splice(e.oldIndex, 1)[0]; s.parameters.splice(e.newIndex, 0, m); renderSections();
        } });
        box.appendChild(el('button', { type: 'button', class: 'btn btn-sm btn-link ms-4', text: '+ Add parameter',
            onclick: function () { s.parameters.push({ uid: uid(), name: '' }); renderSections(); } }));
        return box;
    }

    document.getElementById('add-section').addEventListener('click', function () {
        sections.push({ uid: uid(), name: '', weight: 0, parameters: [{ uid: uid(), name: '' }] });
        renderSections();
    });
    new Sortable(sectionsEl, { handle: '.section-handle', animation: 150, onEnd: function (e) {
        if (e.from !== sectionsEl) { return; }
        var m = sections.splice(e.oldIndex, 1)[0]; sections.splice(e.newIndex, 0, m); renderSections();
    } });

    /* ------------------------------------------------------------ submit */
    document.getElementById('builder-form').addEventListener('submit', function () {
        fields.forEach(function (f) { if (!f.key) { f.key = uniqueKey(f.label, f); } });
        var payload = {
            fields: fields.map(function (f) {
                var t = types[f.type];
                return { key: f.key, stage: f.stage, type: f.type, label: f.label.trim(), help_text: f.help_text.trim() || null,
                    required: t.input ? !!f.required : false, options: t.options ? f.options : [],
                    min: t.limit ? (f.min === undefined ? null : f.min) : null, max: t.limit ? (f.max === undefined ? null : f.max) : null };
            }),
            grading: sections.map(function (s) {
                return { name: s.name.trim(), weight: parseInt(s.weight, 10) || 0, parameters: s.parameters.map(function (p) { return { name: p.name.trim() }; }) };
            })
        };
        document.getElementById('definition').value = JSON.stringify(payload);
    });

    fields.forEach(function (f) { f.saved = true; }); // keys of saved fields never change
    renderFields();
    renderSections();
})();
