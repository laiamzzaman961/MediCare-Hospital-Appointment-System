/**
 * Lightweight pure-SVG charts for MediCare+ (Zero external dependencies)
 */
(function () {
  function svgEl(tag, attrs) {
    const el = document.createElementNS('http://www.w3.org/2000/svg', tag);
    for (const [k, v] of Object.entries(attrs || {})) {
      el.setAttribute(k, String(v));
    }
    return el;
  }

  window.MedicareCharts = {
    renderLineChart(containerId, labels, values, opts = {}) {
      const wrap = document.getElementById(containerId);
      if (!wrap || !values.length) return;
      wrap.innerHTML = '';

      const W = 580;
      const H = 225;
      const pad = { top: 28, right: 20, bottom: 30, left: 40 };
      const cw = W - pad.left - pad.right;
      const ch = H - pad.top - pad.bottom;
      const maxVal = opts.maxVal || Math.max(...values, 100) * 1.15;
      const stroke = opts.color || '#378ADD';

      const svg = svgEl('svg', { viewBox: `0 0 ${W} ${H}`, style: 'width:100%;height:auto;display:block;', role: 'img' });

      // Horizontal gridlines
      const steps = 3;
      for (let i = 0; i <= steps; i++) {
        const y = pad.top + ch - (ch * i) / steps;
        const val = Math.round((maxVal * i) / steps);
        svg.appendChild(svgEl('line', { x1: pad.left, y1: y, x2: W - pad.right, y2: y, stroke: '#EDF0F4', 'stroke-width': 1 }));
        const t = svgEl('text', { x: pad.left - 8, y: y + 4, 'text-anchor': 'end', fill: '#6C757D', 'font-size': 11 });
        t.textContent = val >= 1000 ? (val / 1000).toFixed(1).replace(/\.0$/, '') + 'k' : String(val);
        svg.appendChild(t);
      }

      const pts = values.map((v, i) => ({
        x: pad.left + (cw * i) / Math.max(1, values.length - 1),
        y: pad.top + ch - (ch * v) / maxVal,
        v,
        label: labels[i] || '',
      }));

      // Smooth cubic path
      let d = `M ${pts[0].x} ${pts[0].y}`;
      for (let i = 0; i < pts.length - 1; i++) {
        const p0 = pts[i];
        const p1 = pts[i + 1];
        const cx = (p0.x + p1.x) / 2;
        d += ` C ${cx} ${p0.y}, ${cx} ${p1.y}, ${p1.x} ${p1.y}`;
      }

      const areaD = `${d} L ${pts[pts.length - 1].x} ${pad.top + ch} L ${pts[0].x} ${pad.top + ch} Z`;
      const defs = svgEl('defs');
      const grad = svgEl('linearGradient', { id: containerId + '_grad', x1: '0', y1: '0', x2: '0', y2: '1' });
      grad.appendChild(svgEl('stop', { offset: '0%', 'stop-color': stroke, 'stop-opacity': '0.22' }));
      grad.appendChild(svgEl('stop', { offset: '100%', 'stop-color': stroke, 'stop-opacity': '0.01' }));
      defs.appendChild(grad);
      svg.appendChild(defs);

      svg.appendChild(svgEl('path', { d: areaD, fill: `url(#${containerId}_grad)` }));
      svg.appendChild(svgEl('path', { d, fill: 'none', stroke, 'stroke-width': 2.5, 'stroke-linecap': 'round' }));

      // Highlight peak point
      let peakIdx = 0;
      values.forEach((v, i) => { if (v > values[peakIdx]) peakIdx = i; });
      const peak = pts[peakIdx];
      svg.appendChild(svgEl('line', {
        x1: peak.x, y1: peak.y, x2: peak.x, y2: pad.top + ch,
        stroke: '#94A3B8', 'stroke-dasharray': '4 3', 'stroke-width': 1
      }));

      // Tooltip box above peak
      const tipG = svgEl('g');
      const tipX = Math.min(Math.max(peak.x - 42, pad.left), W - 96);
      const tipY = Math.max(4, peak.y - 30);
      tipG.appendChild(svgEl('rect', { x: tipX, y: tipY, width: 88, height: 22, rx: 6, fill: '#FFFFFF', stroke: '#DEE2E6' }));
      const tipText = svgEl('text', { x: tipX + 44, y: tipY + 15, 'text-anchor': 'middle', fill: '#1B315E', 'font-size': 11, 'font-weight': 600 });
      tipText.textContent = `${peak.label}: ${peak.v.toLocaleString()}`;
      tipG.appendChild(tipText);
      svg.appendChild(tipG);

      pts.forEach((p, idx) => {
        svg.appendChild(svgEl('circle', {
          cx: p.x, cy: p.y, r: idx === peakIdx ? 5 : 3.5,
          fill: idx === peakIdx ? '#FFFFFF' : stroke, stroke, 'stroke-width': idx === peakIdx ? 2.5 : 1.5
        }));
        const lbl = svgEl('text', { x: p.x, y: H - 8, 'text-anchor': 'middle', fill: '#6C757D', 'font-size': 11 });
        lbl.textContent = p.label;
        svg.appendChild(lbl);
      });

      wrap.appendChild(svg);
    },

    renderDonutChart(containerId, segments, centerTotal, centerSub = 'Total') {
      const wrap = document.getElementById(containerId);
      if (!wrap) return;
      wrap.innerHTML = '';

      const size = 172;
      const cx = size / 2;
      const cy = size / 2;
      const r = 62;
      const circ = 2 * Math.PI * r;
      const total = segments.reduce((acc, s) => acc + Number(s.value || 0), 0) || 1;

      const svg = svgEl('svg', { viewBox: `0 0 ${size} ${size}`, width: size, height: size, role: 'img' });
      let offset = 0;

      segments.forEach((seg) => {
        const frac = Number(seg.value || 0) / total;
        const dash = frac * circ;
        const circle = svgEl('circle', {
          cx, cy, r, fill: 'none',
          stroke: seg.color || '#4A90E2',
          'stroke-width': 22,
          'stroke-dasharray': `${dash} ${circ - dash}`,
          'stroke-dashoffset': -offset,
          transform: `rotate(-90 ${cx} ${cy})`
        });
        svg.appendChild(circle);
        offset += dash;
      });

      const t1 = svgEl('text', { x: cx, y: cy - 2, 'text-anchor': 'middle', fill: '#212529', 'font-size': 22, 'font-weight': 700 });
      t1.textContent = String(centerTotal);
      const t2 = svgEl('text', { x: cx, y: cy + 16, 'text-anchor': 'middle', fill: '#6C757D', 'font-size': 12 });
      t2.textContent = centerSub;
      svg.appendChild(t1);
      svg.appendChild(t2);

      wrap.appendChild(svg);
    },

    renderHealthGauge(containerId, percent) {
      const wrap = document.getElementById(containerId);
      if (!wrap) return;
      wrap.innerHTML = '';
      const size = 104;
      const cx = 52;
      const cy = 52;
      const r = 40;
      const circ = 2 * Math.PI * r;
      const pct = Math.max(0, Math.min(100, Number(percent || 0)));
      const dash = (pct / 100) * circ;

      const svg = svgEl('svg', { viewBox: `0 0 ${size} ${size}`, width: size, height: size });
      svg.appendChild(svgEl('circle', { cx, cy, r, fill: 'none', stroke: '#E9ECEF', 'stroke-width': 9 }));
      svg.appendChild(svgEl('circle', {
        cx, cy, r, fill: 'none', stroke: '#28A745', 'stroke-width': 9, 'stroke-linecap': 'round',
        'stroke-dasharray': `${dash} ${circ - dash}`,
        transform: `rotate(-90 ${cx} ${cy})`
      }));
      const txt = svgEl('text', { x: cx, y: cy + 6, 'text-anchor': 'middle', fill: '#212529', 'font-size': 18, 'font-weight': 700 });
      txt.textContent = pct + '%';
      svg.appendChild(txt);
      wrap.appendChild(svg);
    },

    renderSparkline(containerId, values, color = '#4A90E2') {
      const wrap = document.getElementById(containerId);
      if (!wrap || !values.length) return;
      wrap.innerHTML = '';
      const W = 74, H = 28;
      const max = Math.max(...values, 1);
      const min = Math.min(...values, 0);
      const span = Math.max(1, max - min);
      const pts = values.map((v, i) => {
        const x = (W * i) / Math.max(1, values.length - 1);
        const y = H - 4 - ((v - min) / span) * (H - 8);
        return `${x.toFixed(1)},${y.toFixed(1)}`;
      }).join(' ');
      const svg = svgEl('svg', { viewBox: `0 0 ${W} ${H}`, width: W, height: H });
      svg.appendChild(svgEl('polyline', { fill: 'none', stroke: color, 'stroke-width': 2, 'stroke-linecap': 'round', points: pts }));
      wrap.appendChild(svg);
    }
  };
})();
