/**
 * Data safety test (/test-siguranta-datelor, /en/data-safety-test; Frontend\Learn).
 * Everything is computed here, in the browser: the answers are not sent, saved or stored anywhere.
 * Score = number of "Yes" answers: 9-10 green, 6-8 amber, 0-5 red. A warning when question 3, 4 or 5 is not "Yes";
 * a recommendation for every question not answered "Yes". The texts come from the JSON #drTestTexts of the view.
 */
(function () {
    'use strict';
    var form = document.getElementById('drTestForm');
    var textsEl = document.getElementById('drTestTexts');
    if (!form || !textsEl) return;

    var T = JSON.parse(textsEl.textContent);
    var go = document.getElementById('drTestGo');
    var result = document.getElementById('drTestResult');
    var COLORS = { green: 'var(--dr-green)', amber: 'var(--dr-amber)', red: 'var(--dr-red)' };

    function answers() {
        var a = {};
        for (var i = 1; i <= 10; i++) {
            var c = form.querySelector('input[name=q' + i + ']:checked');
            a[i] = c ? c.value : null;
        }
        return a;
    }

    form.addEventListener('change', function () {
        var a = answers(), n = 0;
        for (var i = 1; i <= 10; i++) if (a[i]) n++;
        document.getElementById('drTestCount').textContent = T.count.replace('{n}', n);
        document.getElementById('drTestBar').style.width = (n * 10) + '%';
        go.disabled = n < 10;
    });

    go.addEventListener('click', function () {
        var a = answers(), da = 0, no = [];
        for (var i = 1; i <= 10; i++) {
            if (a[i] === 'da') da++; else no.push(i);
        }
        var level = da >= 9 ? 'green' : (da >= 6 ? 'amber' : 'red');
        var c = COLORS[level];
        result.style.setProperty('--c', c);
        document.getElementById('drTestScore').textContent = da;
        var lvl = document.getElementById('drTestLevel');
        lvl.textContent = T.levels[level][0];
        lvl.style.color = c;
        document.getElementById('drTestLevelText').textContent = T.levels[level][1];
        document.getElementById('drTestWarn').hidden = ![3, 4, 5].some(function (q) { return a[q] !== 'da'; });

        var fx = document.getElementById('drTestFixes');
        fx.textContent = '';
        if (no.length) {
            var h = document.createElement('h3');
            h.textContent = T.fixes_title;
            var ol = document.createElement('ol');
            no.forEach(function (q) {
                var li = document.createElement('li'), b = document.createElement('b'), s = document.createElement('span');
                b.textContent = q;
                s.textContent = T.fix[q];
                li.appendChild(b);
                li.appendChild(s);
                ol.appendChild(li);
            });
            fx.appendChild(h);
            fx.appendChild(ol);
        }
        result.classList.add('show');
        result.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    document.getElementById('drTestAgain').addEventListener('click', function () {
        form.reset();
        form.dispatchEvent(new Event('change'));
        result.classList.remove('show');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
})();
