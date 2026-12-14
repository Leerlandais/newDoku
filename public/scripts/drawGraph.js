
function drawTrafficChart(data) {
    const svg = document.getElementById('traffic-svg');

    const grid = document.getElementById('chart-grid');
    const area = document.getElementById('chart-area');
    const line = document.getElementById('chart-line');
    const points = document.getElementById('chart-points');
    const labels = document.getElementById('x-axis-labels');

    const NS = 'http://www.w3.org/2000/svg';

    // Graph dimensions
    const left = 65;
    const right = 770;
    const top = 30;
    const bottom = 250;

    const width = right - left;
    const height = bottom - top;

    // Clear previous graph
    [grid, area, line, points, labels].forEach(el => {
        el.replaceChildren();
    });

    if (!data.length) return;

    // Calculate a sensible Y-axis maximum
    const maxVisits = Math.max(...data.map(d => d.visits), 0);

    const rawStep = Math.max(maxVisits / 5, 1);
    const magnitude = Math.pow(10, Math.floor(Math.log10(rawStep)));
    const normalized = rawStep / magnitude;

    const niceStep =
        (normalized <= 1 ? 1 :
            normalized <= 2 ? 2 :
                normalized <= 5 ? 5 : 10) * magnitude;

    const maxY = niceStep * 5;

    // SVG element helper
    const create = (tag, attrs = {}) => {
        const el = document.createElementNS(NS, tag);

        Object.entries(attrs).forEach(([key, value]) => {
            el.setAttribute(key, value);
        });

        return el;
    };

    // Format ISO week as a date range: 14-20/09/26
    const formatWeek = value => {
        const year = Number(String(value).substring(0, 4));
        const week = Number(String(value).substring(4));

        // January 4th always belongs to ISO week 1
        const jan4 = new Date(Date.UTC(year, 0, 4));

        // Find Monday of ISO week 1
        const monday = new Date(jan4);
        monday.setUTCDate(
            jan4.getUTCDate() - ((jan4.getUTCDay() + 6) % 7)
        );

        // Move to the requested ISO week
        monday.setUTCDate(monday.getUTCDate() + (week - 1) * 7);

        // Sunday of the same week
        const sunday = new Date(monday);
        sunday.setUTCDate(monday.getUTCDate() + 6);

        const formatDay = date =>
            String(date.getUTCDate()).padStart(2, '0');

        const formatMonth = date =>
            String(date.getUTCMonth() + 1).padStart(2, '0');

        const formatYear = date =>
            String(date.getUTCFullYear()).slice(-2);

        // Same month: 14-20/09/26
        if (monday.getUTCMonth() === sunday.getUTCMonth()) {
            return `${formatDay(monday)}-${formatDay(sunday)}/${formatMonth(monday)}/${formatYear(sunday)}`;
        }

        // Different months: 28/09-04/10/26
        return `${formatDay(monday)}/${formatMonth(monday)}-${formatDay(sunday)}/${formatMonth(sunday)}/${formatYear(sunday)}`;
    };

    // Y-axis gridlines and labels
    for (let i = 0; i <= 5; i++) {
        const value = maxY - (i * niceStep);
        const y = top + (i * height / 5);

        grid.append(
            create('line', {
                x1: left,
                x2: right,
                y1: y,
                y2: y,
                stroke: '#CBD5E1',
                'stroke-width': 1,
                'stroke-dasharray': i === 5 ? '' : '4 4'
            })
        );

        const label = create('text', {
            x: left - 10,
            y: y + 4,
            'text-anchor': 'end',
            fill: '#64748B',
            'font-family': 'JetBrains Mono, monospace',
            'font-size': 11
        });

        label.textContent = value.toLocaleString();

        grid.append(label);
    }

    // Calculate data point coordinates
    const coordinates = data.map((item, index) => {
        const x = data.length === 1
            ? left + width / 2
            : left + (index * width / (data.length - 1));

        const y = bottom - (item.visits / maxY * height);

        return { ...item, x, y };
    });

    // Build graph paths
    const path = coordinates
        .map((point, index) =>
            `${index === 0 ? 'M' : 'L'} ${point.x} ${point.y}`
        )
        .join(' ');

    line.setAttribute('d', path);

    area.setAttribute(
        'd',
        `${path} L ${coordinates.at(-1).x} ${bottom} ` +
        `L ${coordinates[0].x} ${bottom} Z`
    );

    // Data markers and X-axis labels
    coordinates.forEach(point => {
        const circle = create('circle', {
            cx: point.x,
            cy: point.y,
            r: 4.5,
            fill: '#FFFFFF',
            stroke: '#0F766E',
            'stroke-width': 2.5
        });

        const tooltip = create('title');
        tooltip.textContent =
            `${point.period}: ${point.visits.toLocaleString()} visits`;

        circle.append(tooltip);
        points.append(circle);

        // Format period label
        let labelText = point.period;

        // Weekly: 14-20/09/26
        if (/^\d{6}$/.test(String(point.period))) {
            labelText = formatWeek(point.period);
        }

        // Monthly: Sep 26
        else if (/^\d{4}-\d{2}$/.test(point.period)) {
            const [year, month] = point.period.split('-');

            labelText = new Date(
                Number(year),
                Number(month) - 1
            ).toLocaleDateString('en-GB', {
                month: 'short',
                year: '2-digit'
            });
        }

        const label = create('text', {
            x: point.x,
            y: 274,
            'text-anchor': 'middle',
            fill: '#64748B',
            'font-family': 'JetBrains Mono, monospace',
            'font-size': 11
        });

        label.textContent = labelText;
        labels.append(label);
    });
}

// Draw graph
drawTrafficChart(visitData);
