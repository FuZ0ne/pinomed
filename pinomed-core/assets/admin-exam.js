(function () {
	var ta = document.getElementById('pm_exam'), root = document.getElementById('pm-exam-editor');
	if (!ta || !root) { return; }
	var form = ta.form, Q = [], manual = false, MAXOPT = 6;

	function nid() { return 'q' + Date.now().toString(36) + Math.random().toString(36).slice(2, 5); }
	function newQ() { return { id: nid(), text: '', text_en: '', options: [{ text: '', text_en: '' }, { text: '', text_en: '' }, { text: '', text_en: '' }, { text: '', text_en: '' }], correct: 0, explanation: '', explanation_en: '' }; }
	function str(v) { return typeof v === 'string' ? v : ''; }
	function normalize(list) {
		var seen = {};
		return (list || []).map(function (q) {
			var o = { id: str(q.id) || nid(), text: str(q.text), text_en: str(q.text_en), options: [], correct: 0, explanation: str(q.explanation), explanation_en: str(q.explanation_en) };
			if (seen[o.id]) { o.id = nid(); } seen[o.id] = 1;
			(q.options || []).forEach(function (x) { o.options.push({ text: str(x && x.text), text_en: str(x && x.text_en) }); });
			while (o.options.length < 2) { o.options.push({ text: '', text_en: '' }); }
			o.correct = (typeof q.correct === 'number' && q.correct >= 0 && q.correct < o.options.length) ? q.correct : 0;
			return o;
		});
	}
	try { var j0 = JSON.parse(ta.value || '{}'); Q = normalize(j0.questions); } catch (e) { Q = []; }

	function h(tag, cls, text) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (text !== undefined) { e.textContent = text; } return e; }
	function btn(label, fn, cls) { var b = h('button', cls || 'button button-small', label); b.type = 'button'; b.onclick = fn; return b; }
	function blank(q) { return !q.text.trim() && q.options.every(function (o) { return !o.text.trim(); }); }
	function serialize() {
		var out = [];
		Q.forEach(function (q) {
			if (blank(q)) { return; }
			var opts = [], correct = 0, k = 0;
			q.options.forEach(function (o, i) {
				if (!o.text.trim()) { return; }
				if (i === q.correct) { correct = k; }
				opts.push({ text: o.text.trim(), text_en: o.text_en.trim() }); k++;
			});
			out.push({ id: q.id, text: q.text.trim(), text_en: q.text_en.trim(), options: opts, correct: correct, explanation: q.explanation.trim(), explanation_en: q.explanation_en.trim() });
		});
		return out;
	}
	function sync() { var o = serialize(); ta.value = o.length ? JSON.stringify({ questions: o }, null, 2) : ''; manual = false; }
	function problems() {
		var bad = [];
		Q.forEach(function (q, i) {
			if (blank(q)) { return; }
			var filled = q.options.filter(function (o) { return o.text.trim(); }).length;
			if (!q.text.trim() || filled < 2 || !q.options[q.correct] || !q.options[q.correct].text.trim()) { bad.push(i); }
		});
		return bad;
	}

	/* ---------- UI ---------- */
	var bar = h('div', 'pmbar'), count = h('strong'), msg = h('div', 'pmmsg'), list = h('div'), bulk = h('div'), search = h('input'), cur = null;
	msg.hidden = true; bulk.hidden = true;
	search.type = 'search'; search.placeholder = 'Search questions…'; search.setAttribute('aria-label', 'Search questions');
	search.oninput = function () { var s = search.value.trim().toLowerCase(); [].forEach.call(list.children, function (d, i) { d.style.display = (!s || (Q[i].text + ' ' + Q[i].text_en).toLowerCase().indexOf(s) > -1) ? '' : 'none'; }); };
	function say(t, err) { msg.hidden = !t; msg.textContent = t || ''; msg.className = 'pmmsg' + (err ? ' err' : ''); }
	function title(q, i) { return (i + 1) + '. ' + (q.text.trim().slice(0, 80) || '(empty question)'); }

	function field(label, input) { var w = h('div', 'pmf'); w.appendChild(h('label', '', label)); w.appendChild(input); return w; }
	function area(q, key, rows, dir) { var t = h('textarea'); t.rows = rows; t.value = q[key]; if (dir) { t.dir = dir; } t.oninput = function () { q[key] = t.value; }; return t; }

	function body(q, d, summary) {
		var b = h('div');
		var qa = area(q, 'text', 3, 'rtl'); qa.addEventListener('input', function () { summary.textContent = title(q, Q.indexOf(q)); d.classList.remove('bad'); });
		b.appendChild(field('Question (Persian)', qa));
		b.appendChild(field('Question (English, optional)', area(q, 'text_en', 2)));
		var ob = h('div', 'pmf'); ob.appendChild(h('label', '', 'Answer options: Persian | English (optional). Select the radio button next to the correct answer.'));
		function drawOpts() {
			ob.textContent = ''; ob.appendChild(h('label', '', 'Answer options: Persian | English (optional). Select the radio button next to the correct answer.'));
			q.options.forEach(function (o, i) {
				var r = h('div', 'pmo'), rd = h('input'), a = h('input'), e = h('input');
				rd.type = 'radio'; rd.name = 'c_' + q.id; rd.checked = q.correct === i; rd.title = 'Correct answer'; rd.setAttribute('aria-label', 'Correct answer: option ' + (i + 1));
				rd.onchange = function () { q.correct = i; d.classList.remove('bad'); };
				a.type = 'text'; a.dir = 'rtl'; a.value = o.text; a.oninput = function () { o.text = a.value; };
				e.type = 'text'; e.value = o.text_en; e.oninput = function () { o.text_en = e.value; };
				var x = btn('×', function () { if (q.options.length <= 2) { return; } q.options.splice(i, 1); if (q.correct === i) { q.correct = 0; } else if (q.correct > i) { q.correct--; } drawOpts(); }, 'button button-small');
				x.title = 'Remove this option'; x.setAttribute('aria-label', 'Remove option ' + (i + 1));
				r.appendChild(rd); r.appendChild(a); r.appendChild(e); r.appendChild(x); ob.appendChild(r);
			});
			if (q.options.length < MAXOPT) { ob.appendChild(btn('+ Add option', function () { q.options.push({ text: '', text_en: '' }); drawOpts(); })); }
		}
		drawOpts(); b.appendChild(ob);
		b.appendChild(field('Explanation (Persian), shown after the exam', area(q, 'explanation', 3, 'rtl')));
		b.appendChild(field('Explanation (English, optional)', area(q, 'explanation_en', 2)));
		var ab = h('div', 'pmbar'), i = Q.indexOf(q);
		ab.appendChild(btn('Duplicate', function () { var c = JSON.parse(JSON.stringify(q)); c.id = nid(); Q.splice(Q.indexOf(q) + 1, 0, c); render(); }));
		ab.appendChild(btn('Move up', function () { var k = Q.indexOf(q); if (k > 0) { Q.splice(k, 1); Q.splice(k - 1, 0, q); render(); } }));
		ab.appendChild(btn('Move down', function () { var k = Q.indexOf(q); if (k < Q.length - 1) { Q.splice(k, 1); Q.splice(k + 1, 0, q); render(); } }));
		ab.appendChild(btn('Delete question', function () { if (confirm('Delete this question?')) { Q.splice(Q.indexOf(q), 1); render(); } }, 'button button-small button-link-delete'));
		b.appendChild(ab); return b;
	}
	function item(q, i) {
		var d = h('details', 'pmq'), s = h('summary', '', title(q, i)), built = false;
		d.appendChild(s);
		d.addEventListener('toggle', function () { if (d.open && !built) { built = true; d.appendChild(body(q, d, s)); } });
		if (q._open) { d.open = true; }
		return d;
	}
	function render() {
		list.textContent = '';
		Q.forEach(function (q, i) { list.appendChild(item(q, i)); });
		count.textContent = Q.filter(function (q) { return !blank(q); }).length + ' question(s) in the bank';
		search.oninput();
	}
	function add(openIt) { var q = newQ(); q._open = true; Q.push(q); render(); var last = list.lastChild; if (last) { last.scrollIntoView({ block: 'center' }); } }

	/* ---------- bulk add ---------- */
	var bt = h('textarea'); bt.rows = 10; bt.dir = 'auto'; bt.placeholder = 'Question text?\n*Correct option\nWrong option\nWrong option\nExplanation: why it is correct\n\nNext question…';
	bulk.appendChild(h('p', 'description', 'One question per block, blocks separated by a blank line. First line = the question. Put * before the correct option. A line starting with "Explanation:" or "توضیح:" is the explanation. English texts can be added afterwards.'));
	bulk.appendChild(bt);
	bulk.appendChild(btn('Add these questions', function () {
		var blocks = bt.value.replace(/\r/g, '').split(/\n\s*\n/), added = 0, skipped = 0;
		blocks.forEach(function (bl) {
			var lines = bl.split('\n').map(function (l) { return l.trim(); }).filter(Boolean);
			if (!lines.length) { return; }
			var q = newQ(), expl = [], opts = [], ci = -1;
			q.text = lines.shift();
			lines.forEach(function (l) {
				var m = /^(?:explanation|توضیح|توضیحات)\s*[:：]\s*(.*)$/i.exec(l);
				if (m) { expl.push(m[1]); return; }
				if (expl.length) { expl.push(l); return; }
				var star = /^[*★]\s*/.test(l);
				l = l.replace(/^[*★]\s*/, '').replace(/^(?:[A-Da-d]|\d{1,2})\s*[).]\s+/, '');
				if (star) { ci = opts.length; }
				opts.push({ text: l, text_en: '' });
			});
			if (opts.length < 2 || ci < 0 || opts.length > MAXOPT) { skipped++; return; }
			q.options = opts; q.correct = ci; q.explanation = expl.join('\n'); Q.push(q); added++;
		});
		render(); bt.value = '';
		say(added + ' question(s) added' + (skipped ? '; ' + skipped + ' skipped (needs 2-6 options and one option marked with *)' : '') + '.', skipped > 0 && !added);
	}));

	/* ---------- JSON import ---------- */
	var det = ta.closest('details'), jb = h('p');
	jb.appendChild(btn('Load this JSON into the editor', function () {
		try { var j = JSON.parse(ta.value); if (!j || !Array.isArray(j.questions)) { throw new Error('x'); } Q = normalize(j.questions); manual = false; render(); say('JSON loaded into the editor (' + Q.length + ' questions).'); }
		catch (e) { say('This JSON could not be read. Expected {"questions":[ … ]}.', true); }
	}));
	det.insertBefore(jb, ta);
	ta.addEventListener('input', function () { manual = true; });
	det.addEventListener('toggle', function () { if (det.open && !manual) { sync(); } });

	/* ---------- toolbar ---------- */
	bar.appendChild(count);
	bar.appendChild(btn('+ Add question', add, 'button button-primary'));
	bar.appendChild(btn('Add many from text', function () { bulk.hidden = !bulk.hidden; }));
	bar.appendChild(btn('Expand all', function () { [].forEach.call(list.children, function (d) { d.open = true; }); }));
	bar.appendChild(btn('Collapse all', function () { [].forEach.call(list.children, function (d) { d.open = false; }); }));
	bar.appendChild(search);
	root.textContent = '';
	root.appendChild(bar); root.appendChild(msg); root.appendChild(bulk); root.appendChild(list);
	root.appendChild(btn('+ Add question', add, 'button'));
	render();

	/* ---------- save ---------- */
	if (form) {
		form.addEventListener('submit', function (ev) {
			if (manual) { return; } // the JSON box was edited by hand: the server checks it
			var bad = problems();
			if (bad.length) {
				ev.preventDefault();
				[].forEach.call(list.children, function (d, i) { d.classList.toggle('bad', bad.indexOf(i) > -1); });
				var first = list.children[bad[0]]; first.open = true; first.scrollIntoView({ block: 'center' });
				say('Not saved: ' + bad.length + ' question(s) are incomplete (highlighted). Each needs a question text, at least 2 filled options and a correct answer selected. Fill them in or delete them.', true);
				var sb = form.querySelector('#publish'); if (sb) { sb.classList.remove('disabled'); }
				return;
			}
			sync();
		});
	}
})();
