(function () {
	var root = document.getElementById('pmp-root'), form = document.getElementById('pmp-form');
	if (!root || !form || !window.PMP) { return; }
	var DEF = PMP.def, lang = 'fa';
	function clone(o) { return JSON.parse(JSON.stringify(o)); }
	var data = { fa: clone(PMP.cur.fa || DEF.fa), en: clone(PMP.cur.en || DEF.en) };
	var LOCK = { id: 1, art: 1, cls: 1, a: 1 }; // technical keys (icons, anchors, styles): kept as they are
	var LABELS = { title: 'Title', intro: 'Introduction', lead: 'Lead line', steps: 'Steps (one per line)', t: 'Heading', d: 'Description', note: 'Note', warn: 'Warning', meta: 'Update line', purpose_t: 'Heading: purpose', purpose: 'Purpose text', cap_t: 'Heading: features', focus_t: 'Heading: focus', focus: 'Focus points (one per line)', p: 'Paragraph', ul: 'List (one item per line; "Label: text" makes the label bold)', w: 'Warning box', email: 'Label: email', phone: 'Label: phone', address: 'Label: address', ph_email: 'Placeholder: email', ph_phone: 'Placeholder: phone', ph_address: 'Placeholder: address', caps: 'Features', secs: 'Sections', s: 'Sections', b: 'Content blocks' };
	function h(tag, cls, text) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (text !== undefined) { e.textContent = text; } return e; }
	function btn(label, fn, cls) { var b = h('button', cls || 'button button-small', label); b.type = 'button'; b.onclick = fn; return b; }
	function dirOf() { return lang === 'fa' ? 'rtl' : 'ltr'; }
	function ta(value, onchange, lines) {
		var t = h('textarea'); t.value = value; t.dir = dirOf();
		t.rows = Math.max(lines || 1, Math.min(8, Math.ceil(value.length / 80) + (value.split('\n').length - 1)));
		t.oninput = function () { onchange(t.value); }; return t;
	}
	function field(label, input) { var w = h('div', 'pmp-f'); w.appendChild(h('label', '', label)); w.appendChild(input); return w; }
	function isObjList(v) { return Array.isArray(v) && v.length && typeof v[0] === 'object' && !Array.isArray(v[0]); }
	function isNote(k, v) { return k === 'note' && Array.isArray(v); }
	function titleOf(it, i) {
		var t = it.t || it.title || it.p || it.w || (it.ul && it.ul[0]) || '';
		var kind = it.p !== undefined ? 'Paragraph' : it.ul ? 'List' : it.w !== undefined ? 'Warning box' : '';
		return (i + 1) + '. ' + (kind ? kind + ': ' : '') + String(t).slice(0, 60);
	}
	function move(arr, i, d) { var j = i + d; if (j < 0 || j >= arr.length) { return; } var x = arr[i]; arr[i] = arr[j]; arr[j] = x; render(); }
	function valueEl(obj, k, optional) {
		var v = obj[k], label = LABELS[k] || k, wrap;
		if (isNote(k, v)) {
			wrap = h('div', 'pmp-f'); wrap.appendChild(h('label', '', 'Note'));
			var sel = h('select'); [['i', 'Information'], ['w', 'Warning']].forEach(function (o) { var op = h('option', '', o[1]); op.value = o[0]; if (v[0] === o[0]) { op.selected = true; } sel.appendChild(op); });
			sel.onchange = function () { v[0] = sel.value; };
			wrap.appendChild(sel); wrap.appendChild(ta(v[1], function (x) { v[1] = x; }, 2));
		} else if (typeof v === 'string') {
			wrap = field(label, ta(v, function (x) { obj[k] = x; }, k === 't' || k === 'title' ? 1 : 2));
		} else if (Array.isArray(v) && (!v.length || typeof v[0] === 'string')) {
			wrap = field(label, ta(v.join('\n'), function (x) { obj[k] = x.split('\n').filter(function (l) { return l.trim() !== ''; }); }, 3));
		} else if (isObjList(v)) {
			wrap = listEl(obj, k);
		} else { return null; }
		if (optional) { var rm = btn('Remove this field', function () { delete obj[k]; render(); }, 'button-link button-link-delete'); wrap.appendChild(rm); }
		return wrap;
	}
	function listEl(obj, k) {
		var arr = obj[k], box = h('div', 'pmp-f'); box.appendChild(h('label', '', LABELS[k] || k));
		arr.forEach(function (it, i) {
			var d = h('details', 'pmp-item'); d.appendChild(h('summary', '', titleOf(it, i)));
			Object.keys(it).forEach(function (kk) {
				if (LOCK[kk]) { return; }
				var e = valueEl(it, kk, (k === 'secs') && (kk === 'lead' || kk === 'note')); if (e) { d.appendChild(e); }
			});
			if (k === 'secs') {
				var bar0 = h('div', 'pmp-bar');
				if (it.lead === undefined) { bar0.appendChild(btn('+ Add lead line', function () { it.lead = ''; render(); })); }
				if (it.note === undefined) { bar0.appendChild(btn('+ Add note', function () { it.note = ['i', '']; render(); })); }
				if (bar0.childNodes.length) { d.appendChild(bar0); }
			}
			var bar = h('div', 'pmp-bar');
			bar.appendChild(btn('↑', function () { move(arr, i, -1); })); bar.appendChild(btn('↓', function () { move(arr, i, 1); }));
			bar.appendChild(btn('Delete', function () { if (confirm('Delete this item?')) { arr.splice(i, 1); render(); } }, 'button button-small button-link-delete'));
			d.appendChild(bar); box.appendChild(d);
		});
		var add = h('div', 'pmp-bar');
		if (k === 's') { add.appendChild(btn('+ Add section', function () { arr.push({ t: '', b: [{ p: '' }] }); render(); }, 'button button-secondary')); }
		if (k === 'b') {
			add.appendChild(btn('+ Paragraph', function () { arr.push({ p: '' }); render(); }));
			add.appendChild(btn('+ List', function () { arr.push({ ul: [] }); render(); }));
			add.appendChild(btn('+ Warning box', function () { arr.push({ w: '' }); render(); }));
		}
		box.appendChild(add); return box;
	}
	function render() {
		root.textContent = ''; root.dir = dirOf();
		var d = data[lang];
		Object.keys(d).forEach(function (k) { if (LOCK[k]) { return; } var e = valueEl(d, k, false); if (e) { root.appendChild(e); } });
		document.getElementById('pmp-tab-fa').classList.toggle('button-primary', lang === 'fa');
		document.getElementById('pmp-tab-en').classList.toggle('button-primary', lang === 'en');
	}
	document.getElementById('pmp-tab-fa').onclick = function () { lang = 'fa'; render(); };
	document.getElementById('pmp-tab-en').onclick = function () { lang = 'en'; render(); };
	document.getElementById('pmp-reset').onclick = function () { if (confirm('Reset this language of the page to the default text? (Applied when you save.)')) { data[lang] = clone(DEF[lang]); render(); } };
	form.addEventListener('submit', function () {
		['fa', 'en'].forEach(function (l) {
			var s = JSON.stringify(data[l]);
			document.getElementById('pmp-out-' + l).value = (s === JSON.stringify(DEF[l])) ? '' : s; // unchanged = no override
		});
	});
	render();
})();
