document.querySelector('nav a[aria-current]')?.scrollIntoView({block: 'nearest', inline: 'center'});
(() => {
  const svg = document.querySelector('svg.map');
  if (!svg) return;
  const rows = [...document.querySelectorAll('.spawn')], marks = document.getElementById('marks'), NS = 'http://www.w3.org/2000/svg';
  let current = rows.find(r => !r.querySelector('select').value) || rows[0];
  const draw = () => {
    marks.replaceChildren();
    rows.forEach((row, i) => {
      row.classList.toggle('current', row === current);
      const [x, y] = [...row.querySelectorAll('input')].map(e => e.value);
      if (!row.querySelector('select').value || x === '' || y === '') return;
      const c = document.createElementNS(NS, 'circle'), t = document.createElementNS(NS, 'text');
      c.setAttribute('cx', +x + .5); c.setAttribute('cy', +y + .5); c.setAttribute('r', .85);
      t.setAttribute('x', +x + .5); t.setAttribute('y', +y + .9); t.textContent = i + 1;
      if (row === current) c.classList.add('current');
      marks.append(c, t);
    });
  };
  rows.forEach(row => {
    row.addEventListener('focusin', () => { current = row; draw(); });
    row.addEventListener('click', () => { current = row; draw(); });
    row.addEventListener('input', draw);
  });
  svg.addEventListener('click', e => {
    const p = new DOMPoint(e.clientX, e.clientY).matrixTransform(svg.getScreenCTM().inverse());
    const [ix, iy] = current.querySelectorAll('input');
    ix.value = Math.min(27, Math.max(0, Math.floor(p.x)));
    iy.value = Math.min(34, Math.max(0, Math.floor(p.y)));
    draw();
  });
  draw();
})();
