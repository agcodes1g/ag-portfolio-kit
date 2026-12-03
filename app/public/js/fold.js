// Collapsible blocks with a pin (admin menu groups, dashboard cards).
//   data-fold="name"        the block            data-pin-default="1"  pinned open until the admin says otherwise
//   data-current="1"        holds the current screen, so it starts open
// Pinned = open on every visit. The choice is remembered in this browser. Closing a pinned block unpins it.
(function () {
    function read(k) { try { return localStorage.getItem('ag-pin-' + k); } catch (e) { return null; } }
    function write(k, on) { try { localStorage.setItem('ag-pin-' + k, on ? '1' : '0'); } catch (e) {} }

    Array.prototype.forEach.call(document.querySelectorAll('[data-fold]'), function (box) {
        var key = box.getAttribute('data-fold'), saved = read(key);
        var pinned = saved === null ? box.getAttribute('data-pin-default') === '1' : saved === '1';
        var open = pinned || box.getAttribute('data-current') === '1';
        var toggle = box.querySelector('.fold-toggle'), pin = box.querySelector('.fold-pin');

        function paint() {
            box.classList.toggle('is-closed', !open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            pin.setAttribute('aria-pressed', pinned ? 'true' : 'false');
            pin.title = pinned ? 'Pinned open (click to unpin)' : 'Pin open';
        }
        toggle.addEventListener('click', function () {
            open = !open;
            if (!open && pinned) { pinned = false; write(key, false); }
            paint();
        });
        pin.addEventListener('click', function () {
            pinned = !pinned;
            if (pinned) open = true;
            write(key, pinned);
            paint();
        });
        paint();
    });
})();
