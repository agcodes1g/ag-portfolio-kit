// Light / dark toggle for the public site (choice remembered in this browser only). No external requests.
document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-theme-toggle]');
    if (!b) return;
    var root = document.documentElement;
    var next = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
    root.setAttribute('data-theme', next);
    try { localStorage.setItem('ag-site-theme', next); } catch (err) {}
});

// Contact details (mail / phone) are shipped encoded while Anti-scraping is on; put them in place here.
// The base64 payload is UTF-8 JSON {h: link, l: label}. Only mailto: and tel: links are accepted.
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('a[data-ob]').forEach(function (a) {
        try {
            var d = JSON.parse(decodeURIComponent(escape(atob(a.getAttribute('data-ob')))));
            if (!/^(mailto:|tel:)/i.test(d.h)) return;
            a.setAttribute('href', d.h);
            var l = a.querySelector('[data-ob-label]');
            if (l) l.textContent = d.l;
            a.removeAttribute('data-ob');
        } catch (e) {}
    });
});
