<?php
$lvItem = (isset($selected) && is_array($selected)) ? $selected : null;
if (empty($lvItem['id'])) {
    echo '<p class="notice">Select an event from the dropdown.</p>';
    return;
}
?>
<style>
  .lv-root .lv-bar { display:flex; flex-wrap:wrap; gap:.5rem; margin-bottom:.5rem; }
  .lv-root button, .lv-root select {
    min-height:var(--tap); padding:0 .75rem; font:inherit; color:var(--text);
    background:var(--input-bg); border:1px solid var(--border); border-radius:var(--radius);
  }
  .lv-root button[aria-pressed="true"] { border:2px solid var(--accent); font-weight:700; }
  .lv-root .lv-scroll { overflow-x:auto; }
  .lv-root .lv-grid { display:grid; gap:4px; }
  .lv-root .lv-time { position:sticky; left:0; z-index:2; background:var(--card-bg); }
  .lv-root .lv-col { position:relative; }
  .lv-root .lv-head { text-align:center; font-family:var(--font-gothic); }
  .lv-root .lv-hour { position:absolute; font-size:.75rem; color:var(--muted); }
  .lv-root .lv-set {
    display:block; box-sizing:border-box; width:100%; padding:2px 4px; overflow:hidden;
    text-align:left; font-size:.75rem; line-height:1.25; background:var(--card-bg);
  }
  .lv-root .lv-grid .lv-set { position:absolute; min-height:0; }
  .lv-root .lv-list .lv-set { padding:.5rem .75rem; margin-bottom:.5rem; font-size:.95rem; }
  .lv-root .lv-need { border-left:5px solid var(--accent); }
  .lv-root .lv-want { border-left:5px dashed var(--accent); }
  .lv-root .lv-detail {
    position:sticky; bottom:0; z-index:20; padding:.75rem; background:var(--card-bg);
    border:1px solid var(--border-strong); border-radius:var(--radius); white-space:pre-line;
  }
</style>

<div class="lv-root" id="lv-root"
         data-item-id="<?= (int) $lvItem['id'] ?>"
         data-endpoint="ajax/lineup_view.php">
    <p class="notice lv-status" role="status">Loading lineup…</p>
    <div class="lv-bar lv-days"></div>
    <div class="lv-bar lv-stages"></div>
    <div class="lv-bar"><select class="lv-person" aria-label="Whose picks" hidden></select></div>
    <div class="lv-view"></div>
    <div class="lv-detail" aria-live="polite" hidden></div>
</div>

<script>
(() => {
  const root = document.getElementById('lv-root');
  const $ = (c) => root.querySelector('.lv-' + c);
  const PEOPLE = ['Steven', 'Nicole', 'Sophia', 'Raen'];
  const PX = 2.2; // pixels per minute
  let sets = [], days = [], stages = [], day, on = [], person = '', picked = null, showPicks = false;

  const el = (tag, cls, text) => {
    const n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  };
  const button = (label, pressed, fn) => {
    const b = el('button', '', label);
    b.type = 'button';
    b.setAttribute('aria-pressed', pressed);
    b.addEventListener('click', fn);
    return b;
  };
  const start = (s) => Number(s.start_minutes);
  const end = (s) => Number(s.end_minutes) > start(s) ? Number(s.end_minutes) : start(s) + 30;
  const timed = (s) => s.start_minutes !== null;
  const times = (s) => timed(s)
    ? s.start_Time + (s.end_Time ? '–' + s.end_Time : '') : 'Time to be announced';
  const picks = (s) => PEOPLE.filter((p) => s[p] && (!person || p === person));

  const card = (s) => {
    const mine = picks(s);
    const level = mine.some((p) => s[p] === 'Need') ? ' lv-need' : mine.length ? ' lv-want' : '';
    const b = button('', picked === s.ID, () => { picked = s.ID; detail(s); draw(); });
    b.className = 'lv-set' + level;
    const tags = mine.map((p) => p.slice(0, 2) + (s[p] === 'Need' ? '!' : '')).join(' ');
    b.append(el('strong', '', s.performer), el('br'), el('span', '', times(s)));
    if (tags) b.append(el('br'), el('span', '', tags));
    b.setAttribute('aria-label', [s.performer, s.stage, times(s),
      ...mine.map((p) => p + ' ' + s[p])].join(', '));
    return b;
  };

  const detail = (s) => {
    const same = timed(s) ? sets.filter((o) => o.ID !== s.ID && o.day === s.day &&
      o.stage !== s.stage && timed(o) && start(o) < end(s) && start(s) < end(o)) : [];
    const lines = [s.performer, s.stage + ', ' + times(s),
      PEOPLE.filter((p) => s[p]).map((p) => p + ': ' + s[p]).join(', ') || (showPicks ? 'No picks yet' : '')]
      .filter(Boolean);
    if (same.length) {
      lines.push('At the same time: ' + same.map((o) => o.performer + ' (' + o.stage + ')').join(', '));
    }
    const box = $('detail');
    box.replaceChildren(el('div', '', lines.join('\n')),
      button('Close', false, () => { picked = null; box.hidden = true; draw(); }));
    box.hidden = false;
  };

  const change = (fn) => { fn(); picked = null; $('detail').hidden = true; draw(); };

  const draw = () => {
    $('days').replaceChildren(...days.map((d) =>
      button(d, d === day, () => change(() => { day = d; }))));
    $('stages').replaceChildren(
      button('All stages', on.length === stages.length, () => change(() => { on = [...stages]; })),
      ...stages.map((st) => button(st, on.includes(st), () => change(() => {
        // From "All", a tap narrows to that one stage.
        if (on.length === stages.length) on = [st];
        else if (!on.includes(st)) on = stages.filter((x) => x === st || on.includes(x));
        else if (on.length > 1) on = on.filter((x) => x !== st);
      }))));

    const view = $('view');
    const shown = sets.filter((s) => s.day === day && on.includes(s.stage));
    const list = el('div', 'lv-list');
    const oldScroll = view.querySelector('.lv-scroll');
    const left = oldScroll ? oldScroll.scrollLeft : 0;

    if (on.length === 1) {
      list.append(...shown.map(card));
      if (!shown.length) list.append(el('p', 'muted', 'No sets on this stage this day.'));
      view.replaceChildren(list);
      return;
    }

    const known = shown.filter(timed);
    list.append(...shown.filter((s) => !timed(s)).map(card));
    if (!known.length) {
      if (!shown.length) list.append(el('p', 'muted', 'No sets on these stages this day.'));
      view.replaceChildren(list);
      return;
    }
    const lo = Math.floor(Math.min(...known.map(start)) / 60) * 60;
    const hi = Math.max(...known.map(end));
    const scroll = el('div', 'lv-scroll');
    const grid = el('div', 'lv-grid');
    grid.style.gridTemplateColumns = '3rem repeat(' + on.length + ', minmax(7.5rem, 1fr))';
    grid.append(el('div', 'lv-time'), ...on.map((st) => el('div', 'lv-head', st)));

    const column = (cls) => {
      const c = el('div', cls);
      c.style.height = (hi - lo) * PX + 'px';
      grid.append(c);
      return c;
    };
    const axis = column('lv-col lv-time');
    axis.style.position = 'sticky';
    for (let m = lo; m < hi; m += 60) {
      const h = Math.floor(m / 60) % 24;
      const label = el('span', 'lv-hour', ((h + 11) % 12 + 1) + (h < 12 ? ' AM' : ' PM'));
      label.style.top = (m - lo) * PX + 'px';
      axis.append(label);
    }
    on.forEach((st) => {
      const col = column('lv-col');
      known.filter((s) => s.stage === st).forEach((s) => {
        const c = card(s);
        c.style.top = (start(s) - lo) * PX + 'px';
        c.style.height = (end(s) - start(s)) * PX + 'px';
        col.append(c);
      });
    });
    scroll.append(grid);
    view.replaceChildren(scroll, list);
    scroll.scrollLeft = left;
  };

  const load = async () => {
    const status = $('status');
    const body = new FormData();
    body.append('action', 'load');
    body.append('festival_id', root.dataset.itemId);
    try {
      const res = await fetch(root.dataset.endpoint,
        { method: 'POST', body, credentials: 'same-origin' });
      const json = await res.json();
      if (!res.ok || !json.success) throw new Error(json.message || 'Request failed.');
      if (!root.isConnected) return;
      sets = json.sets;
      if (!sets.length) { status.textContent = 'No lineup loaded for this event yet.'; return; }
      days = [...new Set(sets.map((s) => s.day))];
      stages = [...new Set(sets.map((s) => s.stage))].sort();
      day = days[0];
      on = stages.slice(0, 2);
      const sel = $('person');
      sel.append(new Option('Everyone’s picks', ''),
        ...PEOPLE.map((p) => new Option(p + '’s picks', p)));
      sel.addEventListener('change', () => change(() => { person = sel.value; }));
      showPicks = json.show_picks;
      sel.hidden = !showPicks;
      status.hidden = true;
      draw();
    } catch (err) {
      if (!root.isConnected) return;
      status.textContent = 'Could not load the lineup. ' + err.message + ' ';
      status.classList.add('notice--error');
      status.append(button('Try again', false, () => {
        status.classList.remove('notice--error');
        status.textContent = 'Loading lineup…';
        load();
      }));
    }
  };
  load();
})();
</script>
