/* Ô chọn và lịch tự vẽ (không dùng giao diện mặc định của trình duyệt).
   Giữ nguyên <select> và <input> thật ở dưới để form vẫn gửi dữ liệu bình thường. */
(function () {
    'use strict';

    if (window.__uiLoaded) return; // nếu file bị nạp 2 lần thì chỉ chạy 1 lần
    window.__uiLoaded = true;

    var openPopup = null;

    function closePopup() {
        if (openPopup) {
            openPopup.el.remove();
            openPopup.trigger.classList.remove('open');
            openPopup = null;
        }
    }
    function place(trigger, el, minWidth) {
        // Căn theo cả khung ô (không phải chỉ cái nút bên trong) cho thẳng mép
        var r = (trigger.closest('.sf') || trigger).getBoundingClientRect();
        el.style.minWidth = Math.max(minWidth || 0, r.width) + 'px';
        el.style.left = Math.min(r.left, window.innerWidth - el.offsetWidth - 12) + 'px';
        var below = window.innerHeight - r.bottom;
        el.style.top = (below > el.offsetHeight + 16 || r.top < el.offsetHeight ? r.bottom + 8 : r.top - el.offsetHeight - 8) + 'px';
    }
    function show(trigger, el, minWidth) {
        closePopup();
        document.body.appendChild(el);
        place(trigger, el, minWidth);
        trigger.classList.add('open');
        openPopup = { el: el, trigger: trigger };
    }
    document.addEventListener('click', function (e) {
        if (!openPopup) return;
        // composedPath: tính cả phần tử đã bị vẽ lại (ví dụ nút chuyển tháng), tránh đóng nhầm
        var path = e.composedPath();
        if (path.indexOf(openPopup.el) === -1 && path.indexOf(openPopup.trigger) === -1) closePopup();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closePopup(); });
    window.addEventListener('resize', closePopup);
    window.addEventListener('scroll', function (e) {
        if (openPopup && !openPopup.el.contains(e.target)) closePopup();
    }, true);

    /* ---------- Ô chọn (thay <select>) ---------- */
    function enhanceSelect(sel) {
        if (sel.dataset.csDone) return; // đã thay rồi thì không thay lần nữa (tránh hiện 2 ô)
        sel.dataset.csDone = '1';
        sel.style.display = 'none';
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'cs-btn';
        btn.innerHTML = '<span class="cs-label"></span><svg class="cs-chev" viewBox="0 0 20 20" width="18" height="18"><path d="M5 7.5l5 5 5-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        sel.parentNode.insertBefore(btn, sel.nextSibling);
        var label = btn.querySelector('.cs-label');

        function sync() {
            var o = sel.options[sel.selectedIndex];
            label.textContent = o ? o.text : '';
            label.classList.toggle('placeholder', !o || o.value === '');
        }
        sync();

        function build() {
            var list = document.createElement('ul');
            list.className = 'cs-list';
            list.setAttribute('role', 'listbox');
            Array.prototype.forEach.call(sel.options, function (o) {
                var li = document.createElement('li');
                li.setAttribute('role', 'option');
                var m = /^(.*) \(([A-Z]{3})\)$/.exec(o.text);
                li.innerHTML = m ? '<span>' + m[1] + '</span><i>' + m[2] + '</i>' : '<span></span>';
                if (!m) li.firstChild.textContent = o.text;
                if (o.value === sel.value) li.classList.add('sel');
                li.addEventListener('click', function () {
                    sel.value = o.value;
                    sel.dispatchEvent(new Event('change', { bubbles: true }));
                    sync();
                    closePopup();
                });
                list.appendChild(li);
            });
            return list;
        }
        btn.addEventListener('click', function () {
            if (openPopup && openPopup.trigger === btn) return closePopup();
            show(btn, build(), 220);
        });
    }

    /* ---------- Lịch chọn ngày (thay <input type=date>) ---------- */
    // Chữ của lịch theo ngôn ngữ trang (thẻ <html lang="..."> do server đặt)
    var I18N = {
        vi: {
            months: ['Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6', 'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12'],
            dow: ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'],
            pick: 'Chọn ngày', clear: 'Xóa', today: 'Hôm nay', prev: 'Tháng trước', next: 'Tháng sau'
        },
        en: {
            months: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
            dow: ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'],
            pick: 'Pick a date', clear: 'Clear', today: 'Today', prev: 'Previous month', next: 'Next month'
        }
    };
    var L = I18N[(document.documentElement.lang || 'vi').slice(0, 2)] || I18N.vi;
    var MONTHS = L.months;
    var DOW = L.dow;
    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
    function parse(s) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || ''); return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null; }
    function pretty(d) { return pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + d.getFullYear(); }

    function enhanceDate(inp) {
        if (inp.dataset.csDone) return;
        inp.dataset.csDone = '1';
        inp.style.display = 'none';
        var min = parse(inp.getAttribute('min'));
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'cs-btn';
        btn.innerHTML = '<span class="cs-label"></span><svg class="cs-chev cs-cal" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="5" width="17" height="15.5" rx="3"/><path d="M3.5 10h17M8 3v4M16 3v4"/><circle cx="8.5" cy="14.5" r=".9" fill="currentColor" stroke="none"/><circle cx="12" cy="14.5" r=".9" fill="currentColor" stroke="none"/><circle cx="15.5" cy="14.5" r=".9" fill="currentColor" stroke="none"/></svg>';
        inp.parentNode.insertBefore(btn, inp.nextSibling);
        var label = btn.querySelector('.cs-label');

        function sync() {
            var d = parse(inp.value);
            label.textContent = d ? pretty(d) : L.pick;
            label.classList.toggle('placeholder', !d);
        }
        sync();

        var today = new Date(); today.setHours(0, 0, 0, 0);

        function build() {
            var sel = parse(inp.value);
            var view = sel ? new Date(sel.getFullYear(), sel.getMonth(), 1) : new Date(today.getFullYear(), today.getMonth(), 1);
            var el = document.createElement('div');
            var months = 1; // chỉ hiện 1 tháng, chuyển tháng bằng nút ‹ ›
            el.className = 'dp' + (months === 2 ? ' dp-two' : '');

            function monthHtml(y, m) {
                var offset = (new Date(y, m, 1).getDay() + 6) % 7; // thứ 2 là cột đầu
                var days = new Date(y, m + 1, 0).getDate();
                var h = '<div class="dp-month"><div class="dp-title">' + MONTHS[m] + ' ' + y + '</div><div class="dp-grid">' +
                    DOW.map(function (d) { return '<span class="dp-dow">' + d + '</span>'; }).join('');
                for (var i = 0; i < offset; i++) h += '<span></span>';
                for (var d = 1; d <= days; d++) {
                    var date = new Date(y, m, d);
                    var cls = 'dp-day';
                    if (min && date < min) cls += ' off';
                    if (+date === +today) cls += ' today';
                    if (sel && +date === +sel) cls += ' sel';
                    h += '<button type="button" class="' + cls + '" data-d="' + iso(date) + '"' + (cls.indexOf('off') > -1 ? ' disabled' : '') + '>' + d + '</button>';
                }
                return h + '</div></div>';
            }

            function render() {
                var y = view.getFullYear(), m = view.getMonth();
                var prevOk = !min || new Date(y, m, 0) >= min;
                var h = '<div class="dp-nav-row"><button type="button" class="dp-nav" data-n="-1"' + (prevOk ? '' : ' disabled') + ' aria-label="' + L.prev + '">‹</button>' +
                    '<button type="button" class="dp-nav" data-n="1" aria-label="' + L.next + '">›</button></div><div class="dp-months">';
                for (var k = 0; k < months; k++) {
                    var v = new Date(y, m + k, 1);
                    h += monthHtml(v.getFullYear(), v.getMonth());
                }
                h += '</div><div class="dp-foot"><button type="button" data-a="clear">' + L.clear + '</button><button type="button" data-a="today">' + L.today + '</button></div>';
                el.innerHTML = h;
            }
            render();

            el.addEventListener('click', function (e) {
                var t = e.target.closest('button');
                if (!t || t.disabled) return;
                if (t.dataset.n) { view = new Date(view.getFullYear(), view.getMonth() + (+t.dataset.n), 1); render(); return; }
                var value = t.dataset.d;
                if (t.dataset.a === 'clear') value = '';
                if (t.dataset.a === 'today') value = iso(today);
                if (t.dataset.d !== undefined || t.dataset.a) {
                    inp.value = value;
                    inp.dispatchEvent(new Event('change', { bubbles: true }));
                    sync();
                    closePopup();
                }
            });
            return el;
        }
        btn.addEventListener('click', function () {
            if (openPopup && openPopup.trigger === btn) return closePopup();
            show(btn, build(), 0);
        });
    }

    function init() {
        // Mỗi ô tự bảo vệ bằng try/catch để một ô lỗi không làm các ô khác mất giao diện
        document.querySelectorAll('.search select, form.booking select').forEach(function (s) { try { enhanceSelect(s); } catch (e) { console.error(e); } });
        document.querySelectorAll('.search input[type=date]').forEach(function (i) { try { enhanceDate(i); } catch (e) { console.error(e); } });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
    window.addEventListener('load', init); // chạy lại lần nữa cho chắc (đã chặn trùng bằng csDone)
})();
