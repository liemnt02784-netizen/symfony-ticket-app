/* Vẽ máy bay nhìn từ trên xuống (SVG) làm nền cho sơ đồ ghế: thân, cánh, động cơ, đuôi,
   kính chắn gió lớn ở mũi. Sơ đồ ghế được đặt đè lên thân máy bay.
   Hệ tọa độ 700 x 1190; thân máy bay rộng 340 (x từ 180 đến 520). */
window.PlaneBg = (function () {
    'use strict';

    function mirror(points) {
        return points.map(function (p) { return [700 - p[0], p[1]]; });
    }
    function poly(points, attrs) {
        return '<polygon points="' + points.map(function (p) { return p.join(','); }).join(' ') + '" ' + attrs + '/>';
    }

    function windshield() {
        var cx = 350, cy = 192, r1 = 68, r2 = 102, out = '';
        function pt(r, deg) { var a = deg * Math.PI / 180; return (cx + r * Math.cos(a)).toFixed(1) + ',' + (cy + r * Math.sin(a)).toFixed(1); }
        for (var i = 0; i < 4; i++) {
            var s = -150 + i * 30, e = s + 26;
            out += '<path d="M' + pt(r2, s) + ' A' + r2 + ',' + r2 + ' 0 0 1 ' + pt(r2, e) + ' L' + pt(r1, e) + ' A' + r1 + ',' + r1 + ' 0 0 0 ' + pt(r1, s) + ' Z" fill="url(#pl-glass)" stroke="#34425b" stroke-width="3" stroke-linejoin="round"/>';
        }
        return out;
    }

    function wc() {
        function person(x) {
            return '<circle cx="' + x + '" cy="8" r="3" fill="#34425b"/><path d="M' + (x - 4) + ' 13h8l1.3 9.5h-2v8h-2.4v-8h-1.8v8h-2.4v-8h-2z" fill="#34425b"/>';
        }
        return '<g transform="translate(320,138)"><rect x="0" y="-4" width="60" height="42" rx="10" fill="#fff" stroke="#34425b" stroke-width="2.2"/>' +
            person(18) + person(42) + '<path d="M30 0v32" stroke="#b9cdf7" stroke-width="1.6" stroke-dasharray="2 2"/></g>';
    }

    function svg() {
        var wingL = [[186, 548], [10, 792], [30, 822], [186, 750]];
        var wing = 'fill="url(#pl-wing)" stroke="#b4cdfa" stroke-width="2.5" stroke-linejoin="round"';
        var engineL = '<rect x="86" y="596" width="52" height="86" rx="24" fill="#fff" stroke="#b4cdfa" stroke-width="2.5"/>' +
                      '<rect x="98" y="606" width="28" height="20" rx="10" fill="#e3edff"/>';
        var engineR = '<rect x="562" y="596" width="52" height="86" rx="24" fill="#fff" stroke="#b4cdfa" stroke-width="2.5"/>' +
                      '<rect x="574" y="606" width="28" height="20" rx="10" fill="#e3edff"/>';
        var body = 'M180,300 C180,132 262,22 350,22 C438,22 520,132 520,300 L520,1070 Q520,1100 488,1100 L212,1100 Q180,1100 180,1070 Z';

        return '<svg viewBox="0 0 700 1100" preserveAspectRatio="none" aria-hidden="true" focusable="false">' +
            '<defs>' +
            '<linearGradient id="pl-wing" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#cfe0ff"/><stop offset="1" stop-color="#eef4ff"/></linearGradient>' +
            '<linearGradient id="pl-body" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e6efff"/><stop offset=".25" stop-color="#f7faff"/><stop offset="1" stop-color="#f1f6ff"/></linearGradient>' +
            '<linearGradient id="pl-glass" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8aa0c4"/><stop offset="1" stop-color="#2c3850"/></linearGradient>' +
            '</defs>' +
            // đuôi và cánh nằm dưới thân
            poly(wingL, wing) + poly(mirror(wingL), wing) +
            engineL + engineR +
            '<path d="' + body + '" fill="url(#pl-body)" stroke="#b4cdfa" stroke-width="3"/>' +
            windshield() + wc() +
            '</svg>';
    }

    return {
        // Gắn nền máy bay vào phần tử bao (đặt phía sau mọi thứ khác)
        mount: function (wrap) {
            var d = document.createElement('div');
            d.className = 'plane-bg';
            d.innerHTML = svg();
            wrap.insertBefore(d, wrap.firstChild);
        }
    };
})();
