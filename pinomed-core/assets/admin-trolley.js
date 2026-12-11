(function () {
	var ta = document.getElementById('pm_config'), root = document.getElementById('pm-editor');
	if (!ta || !root) { return; }
	var imgs = (window.PMT && PMT.imgs) || {}, cfg = { compartments: [] };
	function parse() {
		try { var j = ta.value.trim() ? JSON.parse(ta.value) : { compartments: [] }; if (!j || !Array.isArray(j.compartments)) { throw 0; } cfg = j; return true; } catch (e) { return false; }
	}
	parse();
	var SECS = [['intro', 'Introduction (معرفی)'], ['usage', 'Usage (کاربرد)'], ['types', 'Types (انواع)'], ['effects', 'Side effects (عوارض)'], ['nursing', 'Nursing care (مراقبت پرستاری)']];
	function uid() { return 'item-' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6); }
	function sync() { ta.value = JSON.stringify(cfg, null, 2); }
	function h(tag, cls, text) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (text !== undefined) { e.textContent = text; } return e; }
	function btn(label, fn, cls) { var b = h('button', cls || 'button', label); b.type = 'button'; b.onclick = fn; return b; }
	function bind(input, obj, key, num) { input.value = obj[key] == null ? '' : obj[key]; input.oninput = function () { obj[key] = num ? Math.max(0, parseInt(input.value, 10) || 0) : input.value; sync(); }; return input; }
	function field(label, input, cls) { var w = h('div', cls || ''); var l = h('label', '', label); l.appendChild(input); w.appendChild(l); return w; }
	function move(arr, i, d) { var j = i + d; if (j < 0 || j >= arr.length) { return; } var t = arr[i]; arr[i] = arr[j]; arr[j] = t; sync(); render(); }
	function pickImage(it, done) {
		var f = wp.media({ title: 'Select item image', button: { text: 'Use this image' }, library: { type: 'image' }, multiple: false });
		f.on('select', function () {
			var a = f.state().get('selection').first().toJSON();
			if (PMT.types.indexOf(a.mime) < 0) { alert('Only JPG, PNG, WebP or GIF images are allowed.'); return; }
			if (a.filesizeInBytes && a.filesizeInBytes > PMT.maxBytes) { alert('The image is larger than 5 MB. Please upload a smaller one.'); return; }
			it.image_id = a.id; imgs[a.id] = (a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url; sync(); done();
		});
		f.open();
	}
	function itemEl(c, it, ii) {
		var w = h('div', 'pmi');
		w.appendChild(field('Name (Persian)', bind(h('input'), it, 'name')));
		w.appendChild(field('Name (English, optional)', bind(h('input'), it, 'name_en')));
		var q = h('input'); q.type = 'number'; q.min = 0; w.appendChild(field('Required quantity', bind(q, it, 'qty', true)));
		var d1 = bind(h('textarea'), it, 'details'); d1.rows = 3; w.appendChild(field('General description (Persian, optional)', d1, 'wide'));
		var d2 = bind(h('textarea'), it, 'details_en'); d2.rows = 3; w.appendChild(field('General description (English, reviewed, optional)', d2, 'wide'));
		var sd = h('details', 'pmsec wide'), any = false;
		sd.appendChild(h('summary', '', 'Detailed sections (shown to visitors only when filled)'));
		SECS.forEach(function (s) {
			var pr = h('div', 'pair'), a = bind(h('textarea'), it, 's_' + s[0]), b = bind(h('textarea'), it, 's_' + s[0] + '_en');
			if (it['s_' + s[0]] || it['s_' + s[0] + '_en']) { any = true; }
			a.rows = 3; b.rows = 3; a.dir = 'rtl';
			pr.appendChild(h('strong', '', s[1]));
			pr.appendChild(field('Persian', a)); pr.appendChild(field('English (reviewed)', b));
			sd.appendChild(pr);
		});
		if (any) { sd.open = true; }
		w.appendChild(sd);
		var box = h('div', 'pmimg wide'), id = parseInt(it.image_id, 10) || 0;
		if (id && imgs[id]) { var im = h('img'); im.src = imgs[id]; im.alt = ''; box.appendChild(im); } else { box.appendChild(h('div', 'pmempty', 'No image')); }
		box.appendChild(btn(id ? 'Replace image' : 'Upload / select image', function () { pickImage(it, render); }));
		if (id) { box.appendChild(btn('Remove image', function () { it.image_id = 0; sync(); render(); })); }
		w.appendChild(box);
		var bar = h('div', 'pmbar wide');
		bar.appendChild(btn('↑', function () { move(c.items, ii, -1); })); bar.appendChild(btn('↓', function () { move(c.items, ii, 1); }));
		bar.appendChild(btn('Delete item', function () { if (confirm('Delete this item?')) { c.items.splice(ii, 1); sync(); render(); } }, 'button button-link-delete'));
		w.appendChild(bar);
		return w;
	}
	function compEl(c, ci) {
		var w = h('div', 'pmc'), hd = h('header');
		hd.appendChild(h('strong', '', (ci + 1) + '.'));
		var n1 = bind(h('input'), c, 'name'); n1.placeholder = 'Shelf name (Persian)'; var n2 = bind(h('input'), c, 'name_en'); n2.placeholder = 'Shelf name (English, optional)';
		hd.appendChild(n1); hd.appendChild(n2);
		hd.appendChild(btn('↑', function () { move(cfg.compartments, ci, -1); })); hd.appendChild(btn('↓', function () { move(cfg.compartments, ci, 1); }));
		hd.appendChild(btn('Delete shelf', function () { if (confirm('Delete this shelf and all its items?')) { cfg.compartments.splice(ci, 1); sync(); render(); } }, 'button button-link-delete'));
		w.appendChild(hd);
		(c.items = c.items || []).forEach(function (it, ii) { if (!it.key) { it.key = uid(); } w.appendChild(itemEl(c, it, ii)); });
		var bar = h('div', 'pmbar');
		bar.appendChild(btn('+ Add item', function () { c.items.push({ key: uid(), name: '', name_en: '', qty: 1, details: '', details_en: '', s_intro: '', s_intro_en: '', s_usage: '', s_usage_en: '', s_types: '', s_types_en: '', s_effects: '', s_effects_en: '', s_nursing: '', s_nursing_en: '', image_id: 0 }); sync(); render(); }, 'button button-secondary'));
		w.appendChild(bar);
		return w;
	}
	function render() {
		root.textContent = '';
		cfg.compartments.forEach(function (c, ci) { root.appendChild(compEl(c, ci)); });
		root.appendChild(btn('+ Add drawer / level', function () { cfg.compartments.push({ name: '', name_en: '', items: [] }); sync(); render(); }, 'button button-primary'));
		sync();
	}
	ta.addEventListener('change', function () { if (parse()) { render(); } else { alert('The JSON is not valid. Fix it or revert your change.'); } });
	var form = ta.closest('form'); if (form) { form.addEventListener('submit', sync); }
	render();
})();
