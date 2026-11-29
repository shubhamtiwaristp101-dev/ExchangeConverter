/* Stock Luma loads the converter and its exact-decimal formatter on this page only. */
require(['ShubhamCodes_ExchangeConverter/js/converted-amount', 'domReady!'], function (createAmountFormatter) {
    'use strict';

    function mount(root) {
        const options = JSON.parse(root.dataset.exchangeConverter);
        const element = id => root.querySelector('#ec-' + id);
        const base = element('base'), quote = element('quote'), amount = element('amount');
        const source = element('source'), metadata = element('metadata');
        const retry = element('retry'), periods = root.querySelectorAll('[data-days]');
        const locale = document.documentElement.lang || undefined;
        const rateText = new Intl.NumberFormat(locale, {maximumSignificantDigits: 8});
        const formatAmount = createAmountFormatter(locale);
        const dateText = new Intl.DateTimeFormat(locale, {dateStyle: 'medium', timeZone: 'UTC'});
        const showDate = date => dateText.format(new Date(date + 'T00:00:00Z'));
        let days = 30, observation = null, latestRequest, historyRequest, detailsRequest;
        let catalogueError = false, latestError = false, historyError = false, detailsError = false;

        const views = root.querySelectorAll('[data-chart-view]');
        let chartView = 'trend', series = [];
        let loadedDetails = null;

        function updateRetry() {
            retry.hidden = !(catalogueError || latestError || historyError || detailsError);
        }

        async function read(path, signal) {
            const response = await fetch(options.api + path, {signal, headers: {Accept: 'application/json'}});
            if (!response.ok) {
                const error = new Error('Exchange request failed');
                error.status = response.status;
                throw error;
            }
            return response.json();
        }

        function total() {
            if (!observation) {
                element('total').textContent = '—';
                return;
            }
            const value = amount.validity.valid ? formatAmount(amount.value, observation.rate, observation.quote) : null;
            if (value === null) {
                element('total').textContent = '—';
                element('equation').textContent = options.invalid;
                return;
            }
            element('total').textContent = value;
            element('equation').textContent = '1 ' + observation.base + ' = ' +
                rateText.format(observation.rate) + ' ' + observation.quote;
        }

        function svgElement(name, attributes) {
            const node = document.createElementNS('http://www.w3.org/2000/svg', name);
            Object.entries(attributes).forEach(([key, value]) => node.setAttribute(key, value));
            return node;
        }

        function draw(points) {
            if (!points.length) {
                element('chart-status').textContent = options.empty;
                return;
            }
            const rates = points.map(p => p.rate);
            const low = Math.min(...rates), high = Math.max(...rates);
            const change = (rates[rates.length - 1] - rates[0]) / rates[0];
            const percent = new Intl.NumberFormat(locale, {
                style: 'percent', maximumFractionDigits: 2, signDisplay: 'exceptZero'
            });
            element('change').textContent = rates.length < 2 ? '—' : percent.format(change);
            element('low').textContent = rateText.format(low);
            element('high').textContent = rateText.format(high);
            element('range-stats').hidden = false;
            const unit = options.rateUnit.replace('%1', quote.value).replace('%2', base.value);
            caption(element('change'), 'small', rates.length < 2 ? options.onePoint : options.periodComparison);
            caption(element('low'), 'small', unit);
            caption(element('high'), 'small', unit);
            series = points;
            renderView();
            const rows = document.createDocumentFragment();
            points.slice().reverse().forEach(point => {
                const row = document.createElement('tr');
                row.insertCell().textContent = showDate(point.date);
                row.insertCell().textContent = rateText.format(point.rate);
                rows.append(row);
            });
            const context = points.length === 1 ? options.oneObservation : options.observations;
            element('daily-context').textContent = context.replace('%1', element('pair').textContent)
                .replace('%2', new Intl.NumberFormat(locale).format(points.length));
            element('rate-heading').textContent = options.tableRate.replace('%1', quote.value).replace('%2', base.value);
            element('rows').replaceChildren(rows);
            element('details').hidden = false;
        }

        function trendPlot(points, low, high) {
            const left = 80, right = 530, top = 20, bottom = 205;
            const first = Date.parse(points[0].date), last = Date.parse(points[points.length - 1].date);
            const svg = svgElement('svg', {viewBox: '0 0 540 225', direction: 'ltr'});
            // X is elapsed calendar time. A weekend or missing publication keeps its true spacing.
            const x = day => first === last ? (left + right) / 2 :
                left + (Date.parse(day) - first) / (last - first) * (right - left);
            const y = rate => high === low ? (top + bottom) / 2 : bottom - (rate - low) / (high - low) * (bottom - top);
            const ticks = high === low ? [low] : [high, (high + low) / 2, low];
            ticks.forEach(value => {
                const label = svgElement('text', {x: left - 9, y: y(value) + 4, 'text-anchor': 'end'});
                label.textContent = rateText.format(value);
                svg.append(label, svgElement('line', {x1: left, x2: right, y1: y(value), y2: y(value),
                    'stroke-dasharray': '3 4'}));
            });
            const line = points.map(p => x(p.date) + ',' + y(p.rate)).join(' ');
            svg.append(svgElement('polyline', {points: line, fill: 'none',
                'stroke-width': 3, 'stroke-linejoin': 'round'}));
            const end = points[points.length - 1];
            svg.append(svgElement('circle', {cx: x(end.date), cy: y(end.rate), r: 4}));
            element('plot').replaceChildren(svg);
            const startLabel = document.createElement('span'), endLabel = document.createElement('span');
            startLabel.textContent = showDate(points[0].date);
            endLabel.textContent = first === last ? '' : showDate(end.date);
            element('dates').replaceChildren(startLabel, endLabel);
        }

        function caption(parent, tag, value) {
            const node = document.createElement(tag);
            node.textContent = value;
            parent.append(node);
            return node;
        }

        function changePlot(panel, points) {
            caption(panel, 'h3', options.changesTitle);
            if (points.length < 2) {
                caption(panel, 'p', options.needTwo);
                return;
            }
            const percent = new Intl.NumberFormat(locale, {
                style: 'percent', maximumSignificantDigits: 3, signDisplay: 'exceptZero'
            });
            const changes = points.slice(1).map((point, i) => ({
                date: point.date, value: (point.rate - points[i].rate) / points[i].rate
            }));
            const peak = changes.reduce((best, item) => Math.abs(item.value) > Math.abs(best.value) ? item : best);
            const limit = Math.abs(peak.value);
            if (limit === 0) {
                caption(panel, 'p', options.flatRate.replace('%1', rateText.format(points[0].rate)));
                return;
            }
            caption(panel, 'p', options.changesHelp.replace('%1', base.value).replace('%2', quote.value));
            const svg = svgElement('svg', {viewBox: '0 0 540 182', 'aria-hidden': 'true', direction: 'ltr'});
            const zero = 90, amplitude = 67, left = 84, right = 534;
            [1, 0, -1].forEach(tick => {
                const y = zero - tick * amplitude;
                const line = svgElement('line', {x1: left, x2: right, y1: y, y2: y, class: tick ? 'ec-guide' : 'ec-zero'});
                const label = svgElement('text', {x: left - 8, y: y + 4, 'text-anchor': 'end'});
                label.textContent = percent.format(tick * limit);
                svg.append(line, label);
            });
            // One bar per publication interval. Holidays and weekends generate no extra bars.
            const step = (right - left) / changes.length, barWidth = Math.min(32, step * 0.72);
            const accessible = document.createElement('ul');
            accessible.className = 'ec-sr';
            changes.forEach((change, i) => {
                const height = Math.abs(change.value) / limit * amplitude;
                const bar = svgElement('rect', {
                    x: left + step * (i + 0.5) - barWidth / 2, width: barWidth,
                    y: change.value > 0 ? zero - height : zero, height: height,
                    class: change.value < 0 ? 'ec-fall' : 'ec-rise'
                });
                const title = svgElement('title', {});
                title.textContent = showDate(change.date) + ' · ' + percent.format(change.value);
                bar.append(title);
                svg.append(bar);
                caption(accessible, 'li', title.textContent);
            });
            panel.append(svg, accessible);
            const dates = document.createElement('div');
            dates.className = 'ec-dates';
            caption(dates, 'span', showDate(changes[0].date));
            if (changes.length > 1) caption(dates, 'span', showDate(changes[changes.length - 1].date));
            panel.append(dates);
            caption(panel, 'p', options.biggestMove.replace('%1', percent.format(peak.value))
                .replace('%2', showDate(peak.date)));
        }

        function distributionPlot(panel, points, low, high) {
            caption(panel, 'h3', options.rangeTitle);
            if (low === high) {
                const message = points.length === 1 ? options.singleRate : options.flatRate;
                caption(panel, 'p', message.replace('%1', rateText.format(low)));
                return;
            }
            caption(panel, 'p', options.distributionHelp.replace('%1', String(points.length)));
            const bins = Math.min(6, Math.ceil(Math.sqrt(points.length)));
            const width = (high - low) / bins, counts = Array(bins).fill(0);
            // Lower bounds are inclusive; the last bucket also contains the maximum.
            const bucket = rate => Math.min(bins - 1, Math.floor((rate - low) / width));
            points.forEach(point => counts[bucket(point.rate)]++);
            const latest = bucket(points[points.length - 1].rate);
            const list = document.createElement('ul');
            list.className = 'ec-bins';
            counts.forEach((count, i) => {
                const row = document.createElement('li');
                const range = options.rangeFromTo.replace('%1', rateText.format(low + i * width))
                    .replace('%2', rateText.format(i === bins - 1 ? high : low + (i + 1) * width));
                const label = caption(row, 'span', range);
                if (i === latest) caption(label, 'small', options.recentRange);
                const track = document.createElement('span');
                track.className = 'ec-bin-track';
                const fill = document.createElement('span');
                fill.className = i === latest ? 'ec-bin ec-current' : 'ec-bin';
                // SVG geometry is compatible with a storefront that restricts inline styles.
                const bar = svgElement('svg', {viewBox: '0 0 100 12', preserveAspectRatio: 'none', 'aria-hidden': 'true'});
                bar.append(svgElement('rect', {width: count / Math.max(...counts) * 100, height: 12}));
                fill.append(bar);
                track.append(fill);
                row.append(track);
                caption(row, 'strong', String(count));
                list.append(row);
            });
            panel.append(list);
        }

        function renderView() {
            const panel = element('analytics');
            panel.replaceChildren();
            panel.hidden = chartView === 'trend' || !series.length;
            element('plot').hidden = chartView !== 'trend';
            element('dates').hidden = chartView !== 'trend';
            if (!series.length) return;
            const rates = series.map(point => point.rate);
            const low = Math.min(...rates), high = Math.max(...rates);
            if (chartView === 'trend') trendPlot(series, low, high);
            else if (chartView === 'changes') changePlot(panel, series);
            else distributionPlot(panel, series, low, high);
        }

        function pairPath() {
            return encodeURIComponent(base.value) + '/' + encodeURIComponent(quote.value);
        }

        function sourceQuery() {
            return source.value ? '?' + new URLSearchParams({source: source.value}) : '';
        }

        async function loadDetails() {
            const key = pairPath() + sourceQuery();
            if (loadedDetails === key) return;
            detailsRequest?.abort();
            const request = detailsRequest = new AbortController();
            detailsError = false;
            updateRetry();
            element('meta-status').textContent = options.loading;
            element('source-note').textContent = '';
            element('currency-names').textContent = '—';
            element('coverage').textContent = '—';
            try {
                const selected = source.value;
                const info = await read('details/' + pairPath() + sourceQuery(), request.signal);
                if (request !== detailsRequest) return;
                const from = info.base_currency, to = info.quote_currency;
                const label = item => [item.name, item.symbol].filter(Boolean).join(' · ');
                element('currency-names').textContent = label(from) + ' → ' + label(to);
                source.replaceChildren(new Option(options.blend, ''),
                    ...info.sources.map(item => new Option(item.name + ' (' + item.key + ')', item.key)));
                source.value = selected;
                source.disabled = !info.sources.length;
                const identical = from.code === to.code;
                element('coverage').textContent = info.start_date && info.end_date ?
                    showDate(info.start_date) + ' – ' + showDate(info.end_date) : (identical ? '—' : options.noDates);
                const sourceFacts = [info.rate_type, info.frequency];
                if (info.dataset_count != null) sourceFacts.push(options.datasets.replace('%1', info.dataset_count));
                element('source-note').textContent = identical ? options.sameNote :
                    (selected ? sourceFacts.filter(Boolean).join(' · ') : options.blendNote);
                loadedDetails = key;
                element('meta-status').textContent = '';
            } catch (error) {
                if (request !== detailsRequest) return;
                detailsError = error.status !== 404;
                element('meta-status').textContent = detailsError ? options.metadataError : options.noDates;
                updateRetry();
            }
        }

        async function latest() {
            latestRequest?.abort();
            const request = latestRequest = new AbortController();
            observation = null;
            latestError = false;
            updateRetry();
            total();
            element('asof').textContent = '';
            element('equation').textContent = options.loading;
            try {
                const result = await read('latest/' + pairPath() + sourceQuery(), request.signal);
                if (request !== latestRequest) return;
                observation = result;
                total();
                const message = result.base === result.quote ? options.identity : options.published;
                element('asof').textContent = message.replace('%1', showDate(result.date)) +
                    (source.value ? ' · ' + source.value : '');
            } catch (error) {
                if (request !== latestRequest) return;
                latestError = error.status !== 404;
                element('equation').textContent = latestError ? options.unavailable : options.missing;
                updateRetry();
            }
        }

        async function history() {
            series = [];
            renderView();
            historyRequest?.abort();
            const request = historyRequest = new AbortController();
            historyError = false;
            updateRetry();
            element('details').hidden = true;
            element('range-stats').hidden = true;
            ['plot', 'dates', 'rows'].forEach(id => element(id).replaceChildren());
            element('pair').textContent = base.value + ' → ' + quote.value + ' · ' + options.days.replace('%1', days) +
                (source.value ? ' · ' + source.value : '');
            element('chart-status').textContent = options.loading;
            try {
                const points = await read('history/' + pairPath() + '/' + days + sourceQuery(), request.signal);
                if (request !== historyRequest) return;
                element('chart-status').textContent = '';
                draw(points);
            } catch (error) {
                if (request !== historyRequest) return;
                historyError = error.status !== 404;
                element('chart-status').textContent = historyError ? options.unavailable : options.empty;
                updateRetry();
            }
        }

        function refresh() {
            loadedDetails = null;
            detailsRequest?.abort();
            detailsRequest = null;
            detailsError = false;
            latest();
            history();
            if (metadata.open) loadDetails();
        }

        function changePair() {
            source.replaceChildren(new Option(options.blend, ''));
            source.disabled = true;
            refresh();
        }

        async function catalogue() {
            catalogueError = false;
            updateRetry();
            element('equation').textContent = options.loading;
            try {
                const list = await read('currencies');
                [base, quote].forEach(select => {
                    select.replaceChildren(...list.map(item => new Option(item.code + ' · ' + item.name, item.code)));
                    select.disabled = false;
                });
                const codes = list.map(item => item.code);
                base.value = codes.includes(options.base) ? options.base : codes[0];
                quote.value = codes.includes(options.quote) ? options.quote : codes.find(code => code !== base.value) || base.value;
                element('swap').disabled = false;
                refresh();
            } catch (error) {
                catalogueError = true;
                element('equation').textContent = options.unavailable;
                updateRetry();
            }
        }

        amount.addEventListener('input', total);
        [base, quote].forEach(select => select.addEventListener('change', changePair));
        source.addEventListener('change', refresh);
        metadata.addEventListener('toggle', () => {
            if (metadata.open && base.value) {
                loadDetails();
            } else if (!metadata.open) {
                detailsRequest?.abort();
                detailsRequest = null;
                detailsError = false;
                updateRetry();
            }
        });
        element('swap').addEventListener('click', () => {
            [base.value, quote.value] = [quote.value, base.value];
            refresh();
        });
        views.forEach(button => button.addEventListener('click', () => {
            chartView = button.dataset.chartView;
            views.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
            renderView();
        }));
        periods.forEach(button => button.addEventListener('click', () => {
            days = Number(button.dataset.days);
            periods.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
            if (base.value) history();
        }));
        retry.addEventListener('click', () => {
            if (catalogueError) {
                catalogue();
            } else {
                if (latestError) latest();
                if (historyError) history();
                if (detailsError) loadDetails();
            }
        });
        catalogue();
    }

    document.querySelectorAll('[data-exchange-converter]').forEach(mount);
});
