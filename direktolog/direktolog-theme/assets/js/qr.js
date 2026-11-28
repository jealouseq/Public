/*! Директолог: компактный генератор QR-кода (байтовый режим, уровень коррекции M, версии 1-10, до 213 байт). MIT. */
(function (w) {
  'use strict';

  /* Арифметика в GF(256) для кодов Рида-Соломона */
  var EXP = [], LOG = [], i, x = 1;
  for (i = 0; i < 255; i++) { EXP[i] = x; LOG[x] = i; x <<= 1; if (x & 256) x ^= 0x11d; }
  for (i = 255; i < 512; i++) EXP[i] = EXP[i - 255];
  function mul(a, b) { return a && b ? EXP[LOG[a] + LOG[b]] : 0; }

  function remainder(data, n) {
    var gen = [1], j, k;
    for (j = 0; j < n; j++) {
      var next = [];
      for (k = 0; k <= gen.length; k++) next[k] = (k < gen.length ? gen[k] : 0) ^ (k > 0 ? mul(gen[k - 1], EXP[j]) : 0);
      gen = next;
    }
    var r = [];
    for (j = 0; j < n; j++) r[j] = 0;
    data.forEach(function (b) {
      var f = b ^ r[0];
      r.shift(); r.push(0);
      if (f) for (var q = 0; q < n; q++) r[q] ^= mul(gen[q + 1], f);
    });
    return r;
  }

  /* Уровень M: [байт коррекции на блок, блоков в 1-й группе, данных в блоке, блоков во 2-й группе, данных в блоке] */
  var BLOCKS = [0, [10, 1, 16, 0, 0], [16, 1, 28, 0, 0], [26, 1, 44, 0, 0], [18, 2, 32, 0, 0], [24, 2, 43, 0, 0],
    [16, 4, 27, 0, 0], [18, 4, 31, 0, 0], [22, 2, 38, 2, 39], [22, 3, 36, 2, 37], [26, 4, 43, 1, 44]];
  var ALIGN = [0, [], [6, 18], [6, 22], [6, 26], [6, 30], [6, 34], [6, 22, 38], [6, 24, 42], [6, 26, 46], [6, 28, 50]];

  function dataSize(v) { var b = BLOCKS[v]; return b[1] * b[2] + b[3] * b[4]; }

  function bytesOf(text) {
    var s = unescape(encodeURIComponent(text)), out = [], c;
    for (c = 0; c < s.length; c++) out.push(s.charCodeAt(c));
    return out;
  }

  function codewords(bytes, v) {
    var bits = [], total = dataSize(v) * 8;
    function put(val, len) { for (var k = len - 1; k >= 0; k--) bits.push((val >> k) & 1); }
    put(4, 4);
    put(bytes.length, v < 10 ? 8 : 16);
    bytes.forEach(function (b) { put(b, 8); });
    for (var t = 0; t < 4 && bits.length < total; t++) bits.push(0);
    while (bits.length % 8) bits.push(0);
    var cw = [], k;
    for (k = 0; k < bits.length; k += 8) {
      var byte = 0;
      for (var q = 0; q < 8; q++) byte = (byte << 1) | bits[k + q];
      cw.push(byte);
    }
    for (k = 0; cw.length < dataSize(v); k++) cw.push(k % 2 ? 0x11 : 0xec);

    /* Делим на блоки, считаем коррекцию, перемешиваем */
    var b = BLOCKS[v], blocks = [], pos = 0, g, n;
    for (g = 0; g < b[1] + b[3]; g++) {
      n = g < b[1] ? b[2] : b[4];
      blocks.push(cw.slice(pos, pos + n));
      pos += n;
    }
    var ecs = blocks.map(function (bl) { return remainder(bl, b[0]); });
    var out = [], max = Math.max(b[2], b[4]);
    for (k = 0; k < max; k++) blocks.forEach(function (bl) { if (k < bl.length) out.push(bl[k]); });
    for (k = 0; k < b[0]; k++) ecs.forEach(function (ec) { out.push(ec[k]); });
    return out;
  }

  function bch(value, poly, topBit, shift) {
    var rem = value << shift;
    for (var k = topBit; k >= shift; k--) if ((rem >> k) & 1) rem ^= poly << (k - shift);
    return (value << shift) | rem;
  }

  var MASKS = [
    function (r, c) { return (r + c) % 2 === 0; },
    function (r) { return r % 2 === 0; },
    function (r, c) { return c % 3 === 0; },
    function (r, c) { return (r + c) % 3 === 0; },
    function (r, c) { return (Math.floor(r / 2) + Math.floor(c / 3)) % 2 === 0; },
    function (r, c) { return (r * c) % 2 + (r * c) % 3 === 0; },
    function (r, c) { return ((r * c) % 2 + (r * c) % 3) % 2 === 0; },
    function (r, c) { return ((r + c) % 2 + (r * c) % 3) % 2 === 0; }
  ];

  function penalty(m, n) {
    var p = 0, r, c, run, dark = 0, line, k;
    for (r = 0; r < n; r++) {
      for (c = 0; c < n; c++) if (m[r][c]) dark++;
      for (k = 0; k < 2; k++) {
        run = 1;
        for (c = 1; c <= n; c++) {
          var a = k ? m[c - 1] && m[c - 1][r] : m[r][c - 1];
          var b = c < n ? (k ? m[c][r] : m[r][c]) : null;
          if (c < n && a === b) run++;
          else { if (run >= 5) p += 3 + run - 5; run = 1; }
        }
      }
      for (c = 0; c < n - 1; c++) if (r < n - 1) {
        var s = m[r][c] + m[r][c + 1] + m[r + 1][c] + m[r + 1][c + 1];
        if (s === 0 || s === 4) p += 3;
      }
    }
    var pat1 = '10111010000', pat2 = '00001011101';
    for (r = 0; r < n; r++) {
      var row = m[r].map(Number).join(''), col = '';
      for (c = 0; c < n; c++) col += Number(m[c][r]);
      for (k = 0; k + 11 <= n; k++) {
        line = row.substr(k, 11); if (line === pat1 || line === pat2) p += 40;
        line = col.substr(k, 11); if (line === pat1 || line === pat2) p += 40;
      }
    }
    p += Math.floor(Math.abs(dark * 100 / (n * n) - 50) / 5) * 10;
    return p;
  }

  function build(text) {
    var bytes = bytesOf(text), v = 1;
    while (v <= 10 && bytes.length > Math.floor((dataSize(v) * 8 - 4 - (v < 10 ? 8 : 16)) / 8)) v++;
    if (v > 10) return null;
    var n = 17 + 4 * v, m = [], f = [], r, c, k;
    for (r = 0; r < n; r++) { m.push([]); f.push([]); for (c = 0; c < n; c++) { m[r].push(false); f[r].push(false); } }
    function fn(row, col, dark) { if (row >= 0 && col >= 0 && row < n && col < n) { m[row][col] = !!dark; f[row][col] = true; } }

    function finder(row, col) {
      for (var dy = -1; dy <= 7; dy++) for (var dx = -1; dx <= 7; dx++) {
        var d = Math.max(Math.abs(dx - 3), Math.abs(dy - 3));
        fn(row + dy, col + dx, d !== 2 && d !== 4);
      }
    }
    finder(0, 0); finder(0, n - 7); finder(n - 7, 0);
    for (k = 8; k < n - 8; k++) { fn(6, k, k % 2 === 0); fn(k, 6, k % 2 === 0); }
    var al = ALIGN[v], last = al.length - 1;
    al.forEach(function (ar, ai) {
      al.forEach(function (ac, aj) {
        if ((ai === 0 && aj === 0) || (ai === 0 && aj === last) || (ai === last && aj === 0)) return;
        for (var dy = -2; dy <= 2; dy++) for (var dx = -2; dx <= 2; dx++) fn(ar + dy, ac + dx, Math.max(Math.abs(dx), Math.abs(dy)) !== 1);
      });
    });
    for (k = 0; k < 9; k++) { if (k !== 6) { fn(8, k, 0); fn(k, 8, 0); } }
    for (k = 0; k < 8; k++) fn(8, n - 1 - k, 0);
    for (k = 0; k < 7; k++) fn(n - 1 - k, 8, 0);
    fn(n - 8, 8, 1);
    if (v >= 7) {
      var vinfo = bch(v, 0x1f25, 17, 12);
      for (k = 0; k < 18; k++) {
        var bit = (vinfo >> k) & 1, a = Math.floor(k / 3), b = k % 3 + n - 11;
        fn(a, b, bit); fn(b, a, bit);
      }
    }

    /* Данные идут змейкой снизу вверх по парам столбцов */
    var cw = codewords(bytes, v), data = [], dir = -1, row = n - 1, bi = 0, col;
    for (col = n - 1; col > 0; col -= 2) {
      if (col === 6) col--;
      for (;;) {
        for (c = 0; c < 2; c++) {
          if (!f[row][col - c]) {
            data.push([row, col - c, bi < cw.length * 8 ? (cw[bi >> 3] >> (7 - (bi & 7))) & 1 : 0]);
            bi++;
          }
        }
        row += dir;
        if (row < 0 || row >= n) { row -= dir; dir = -dir; break; }
      }
    }

    var best = null, bestScore = 1e9;
    MASKS.forEach(function (test, mask) {
      var t = m.map(function (line) { return line.slice(); });
      data.forEach(function (d) { t[d[0]][d[1]] = !!d[2] !== test(d[0], d[1]); });
      var info = bch((0 << 3) | mask, 0x537, 14, 10) ^ 0x5412;
      for (var q = 0; q < 15; q++) {
        var on = ((info >> q) & 1) === 1;
        t[q < 6 ? q : q < 8 ? q + 1 : n - 15 + q][8] = on;
        t[8][q < 8 ? n - 1 - q : q < 9 ? 7 : 14 - q] = on;
      }
      var s = penalty(t, n);
      if (s < bestScore) { bestScore = s; best = t; }
    });
    return { n: n, m: best };
  }

  /* SVG: тёмные модули на белом, вокруг поле в 4 модуля (так код читается любой камерой) */
  function svg(text, dark) {
    var q = build(String(text || ''));
    if (!q) return '';
    var n = q.n, pad = 4, d = '', r, c, s;
    for (r = 0; r < n; r++) {
      for (c = 0; c < n; c++) {
        if (!q.m[r][c]) continue;
        s = c;
        while (c + 1 < n && q.m[r][c + 1]) c++;
        d += 'M' + (s + pad) + ' ' + (r + pad) + 'h' + (c - s + 1) + 'v1h-' + (c - s + 1) + 'z';
      }
    }
    var size = n + pad * 2;
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + size + ' ' + size + '" shape-rendering="crispEdges" role="img" aria-hidden="true" focusable="false">' +
      '<rect width="' + size + '" height="' + size + '" fill="#fff"/><path d="' + d + '" fill="' + (dark || '#0a0f1f') + '"/></svg>';
  }

  w.dlQr = { svg: svg, build: build };
})(window);
