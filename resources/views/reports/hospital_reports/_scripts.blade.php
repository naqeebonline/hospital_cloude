<script id="apexcharts-local" src="{{ asset('assets/vendors/js/charts/apexcharts.js') }}"></script>
<script>
(function () {
    function toDateInputValue(date) {
        var y = date.getFullYear();
        var m = String(date.getMonth() + 1).padStart(2, '0');
        var d = String(date.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + d;
    }

    function applyPreset(preset) {
        var fromInput = document.getElementById('from_date');
        var toInput = document.getElementById('to_date');
        if (!preset || !fromInput || !toInput) return;
        var now = new Date();
        var from = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        var to = new Date(now.getFullYear(), now.getMonth(), now.getDate());

        if (preset === 'yesterday') {
            from.setDate(from.getDate() - 1);
            to.setDate(to.getDate() - 1);
        } else if (preset === 'week') {
            var day = now.getDay() || 7;
            from.setDate(now.getDate() - day + 1);
        } else if (preset === 'month') {
            from = new Date(now.getFullYear(), now.getMonth(), 1);
        } else if (preset === 'last_month') {
            from = new Date(now.getFullYear(), now.getMonth() - 1, 1);
            to = new Date(now.getFullYear(), now.getMonth(), 0);
        } else if (preset === 'year') {
            from = new Date(now.getFullYear(), 0, 1);
        }

        fromInput.value = toDateInputValue(from);
        toInput.value = toDateInputValue(to);
        document.getElementById('hrd-filter-form').submit();
    }

    var quickRange = document.getElementById('quick_range');
    if (quickRange) {
        quickRange.addEventListener('change', function () {
            if (this.value) applyPreset(this.value);
        });
    }
    ['from_date', 'to_date'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener('change', function () {
            if (quickRange) quickRange.value = '';
        });
    });

    window.hrdEnsureApex = function (cb) {
        if (typeof ApexCharts !== 'undefined') {
            cb();
            return;
        }
        var s = document.createElement('script');
        s.src = "{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}";
        s.onload = cb;
        document.body.appendChild(s);
    };

    window.hrdMoney = function (n) {
        return 'Rs ' + Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };
})();
</script>
