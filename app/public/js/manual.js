// Admin manual: live search over every topic, filtered table of contents and highlighted matches.
(function () {
    var input = document.getElementById('manSearch'), status = document.getElementById('manStatus'), body = document.getElementById('manBody');
    if (!input || !body) return;
    var topics = Array.prototype.slice.call(body.querySelectorAll('.man-topic')).map(function (el) {
        return { el: el, text: (el.textContent + ' ' + (el.dataset.keywords || '')).toLowerCase(), link: document.querySelector('[data-toc="' + el.id + '"]') };
    });

    function clearMarks() {
        body.querySelectorAll('mark').forEach(function (m) {
            var parent = m.parentNode;
            parent.replaceChild(document.createTextNode(m.textContent), m);
            parent.normalize();
        });
    }

    function mark(el, words) {
        var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT), nodes = [], n;
        while ((n = walker.nextNode())) nodes.push(n);
        nodes.forEach(function (node) {
            var text = node.nodeValue, lower = text.toLowerCase(), frag = null, from = 0;
            for (;;) {
                var at = -1, len = 0;
                words.forEach(function (w) { var i = lower.indexOf(w, from); if (i !== -1 && (at === -1 || i < at)) { at = i; len = w.length; } });
                if (at === -1) break;
                frag = frag || document.createDocumentFragment();
                frag.appendChild(document.createTextNode(text.slice(from, at)));
                var m = document.createElement('mark');
                m.textContent = text.slice(at, at + len);
                frag.appendChild(m);
                from = at + len;
            }
            if (!frag) return;
            frag.appendChild(document.createTextNode(text.slice(from)));
            node.parentNode.replaceChild(frag, node);
        });
    }

    function filter() {
        var words = input.value.trim().toLowerCase().split(/\s+/).filter(Boolean), found = 0;
        clearMarks();
        topics.forEach(function (t) {
            var hit = words.every(function (w) { return t.text.indexOf(w) !== -1; });
            t.el.hidden = !hit;
            if (t.link) t.link.hidden = !hit;
            if (hit) { found++; if (words.length && words.join('').length > 1) mark(t.el, words); }
        });
        document.querySelectorAll('.man-toc-group').forEach(function (g) { g.hidden = !g.querySelector('a:not([hidden])'); });
        status.hidden = !words.length;
        status.textContent = found ? found + (found === 1 ? ' topic matches.' : ' topics match.') : 'Nothing matches. Try one word, such as "password" or "image".';
    }

    input.addEventListener('input', filter);

    // A link to a topic that the search has hidden clears the search first.
    document.addEventListener('click', function (e) {
        var a = e.target.closest('a[href^="#"]');
        if (!a) return;
        var target = document.getElementById(a.getAttribute('href').slice(1));
        if (target && target.hidden) { input.value = ''; filter(); }
    });

    // On narrow screens the contents list starts closed and closes again after a choice.
    var toc = document.getElementById('manToc');
    if (toc && window.matchMedia('(max-width: 1023px)').matches) {
        toc.open = false;
        toc.addEventListener('click', function (e) { if (e.target.closest('a')) toc.open = false; });
    }
    if (location.hash) {
        var start = document.getElementById(location.hash.slice(1));
        if (start) start.scrollIntoView();
    }
})();
