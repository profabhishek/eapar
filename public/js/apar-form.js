/* Live section averages and weighted overall while an officer enters grades.
   Display only: the server recalculates every score itself. */
(function () {
    'use strict';
    document.querySelectorAll('[data-grade-table]').forEach(function (table) {
        function recalc() {
            var overall = 0, complete = true;
            table.querySelectorAll('tr[data-section]').forEach(function (row) {
                var idx = row.getAttribute('data-section');
                var weight = parseFloat(row.getAttribute('data-weight')) || 0;
                var inputs = table.querySelectorAll('input[data-grade][data-section="' + idx + '"]');
                var sum = 0, n = 0;
                inputs.forEach(function (i) {
                    var v = parseFloat(i.value);
                    var ok = !isNaN(v) && v >= 1 && v <= 10;
                    i.classList.toggle('is-invalid', i.value !== '' && !ok);
                    if (ok) { sum += v; n++; } else { complete = false; }
                });
                var avg = n ? sum / n : null;
                row.querySelector('[data-section-avg]').textContent = avg === null ? '—' : avg.toFixed(2);
                overall += (avg || 0) * weight / 100;
            });
            var out = table.querySelector('[data-overall]');
            if (out) { out.textContent = complete ? overall.toFixed(2) : '— (fill all grades)'; }
        }
        table.addEventListener('input', recalc);
        recalc();
    });
})();
