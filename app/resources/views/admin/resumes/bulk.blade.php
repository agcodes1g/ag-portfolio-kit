{{-- Tick-and-delete bar. Rows use <input class="js-pick" form="bulk" name="ids[]">. Expects $action, $noun. --}}
<form id="bulk" method="POST" action="{{ $action }}">@csrf<input type="hidden" name="confirm" value=""></form>
<div class="bulk-bar">
    <label class="bulk-all"><input type="checkbox" id="checkAll"> Select all on this page</label>
    <span class="muted" id="selCount">0 selected</span>
    <button class="agui-btn agui-btn-sm agui-btn-danger" id="bulkDelete" form="bulk" type="submit" disabled>Delete selected</button>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var all = document.getElementById('checkAll'), form = document.getElementById('bulk'), btn = document.getElementById('bulkDelete');
    var picks = Array.prototype.slice.call(document.querySelectorAll('.js-pick'));
    function sync() {
        var n = picks.filter(function (p) { return p.checked; }).length;
        document.getElementById('selCount').textContent = n + ' selected';
        btn.disabled = n === 0;
        all.checked = n > 0 && n === picks.length; all.indeterminate = n > 0 && n < picks.length;
    }
    all.addEventListener('change', function () { picks.forEach(function (p) { p.checked = all.checked; }); sync(); });
    picks.forEach(function (p) { p.addEventListener('change', sync); });
    form.addEventListener('submit', function (e) {
        var v = prompt('Type DELETE to remove the selected {{ $noun }}');
        if (v !== 'DELETE') { e.preventDefault(); return; }
        form.querySelector('[name=confirm]').value = v;
    });
    sync();
});
</script>
