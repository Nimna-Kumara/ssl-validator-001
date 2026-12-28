<div class="ssl-card">
    <table class="ssl-table">
        <thead>
            <tr>
                <th>Domain</th>
                <th>Subject</th>
                <th>Not Before</th>
                <th>Not After</th>
                <th>Validity</th>
                <th>Duration</th>
            </tr>
        </thead>
        <tbody id="ssl-rows">
            <tr><td colspan="6" class="ssl-message">Loading...</td></tr>
        </tbody>
    </table>
</div>

<dialog id="ssl-dialog" class="ssl-dialog">
    <h2 id="ssl-dialog-title"></h2>
    <dl id="ssl-dialog-body"></dl>
    <form method="dialog">
        <button type="submit">Close</button>
    </form>
</dialog>

<script>
(() => {
    const LIST_URL   = '/ssl-checker-001/core/apiv1.php?action=records';
    const RECORD_URL = '/ssl-checker-001/core/apiv1.php?action=record&id=';

    const tbody  = document.getElementById('ssl-rows');
    const dialog = document.getElementById('ssl-dialog');
    const title  = document.getElementById('ssl-dialog-title');
    const body   = document.getElementById('ssl-dialog-body');

    // The API sends certificate dates in UTC
    const parseUtc = (value) => new Date(value.replace(' ', 'T') + 'Z');

    // Show them in the browser's local time: YYYY-MM-DD HH:MM:SS
    function formatDate(value) {
        if (!value) return '-';
        const d = parseUtc(value);
        const p = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())} ` +
               `${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
    }

    function formatDuration(notAfter) {
        if (!notAfter) return '-';
        const ms = parseUtc(notAfter) - Date.now();
        if (ms <= 0) return 'Expired';
        const hours = Math.floor(ms / 3600000);
        return `${Math.floor(hours / 24)} days, ${hours % 24} hours`;
    }

    function badge(validity) {
        const span = document.createElement('span');
        const key = String(validity || 'error').toLowerCase().replace(/[\s_]+/g, '-');
        span.className = `ssl-badge ssl-badge--${key}`;
        span.textContent = validity || 'Error';
        return span;
    }

    function cell(content) {
        const td = document.createElement('td');
        td.append(content); // strings are added as text, not HTML
        return td;
    }

    function message(text) {
        const tr = document.createElement('tr');
        const td = cell(text);
        td.colSpan = 6;
        td.className = 'ssl-message';
        tr.append(td);
        tbody.replaceChildren(tr);
    }

    async function getData(url) {
        const res = await fetch(url);
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const json = await res.json();
        if (!json.success) throw new Error(json.message || 'Request failed');
        return json.data;
    }

    function buildRow(r) {
        const tr = document.createElement('tr');
        tr.className = 'ssl-row';
        tr.tabIndex = 0;
        tr.append(
            cell(r.domain),
            cell(r.subject || '-'),
            cell(formatDate(r.not_before)),
            cell(formatDate(r.not_after)),
            cell(badge(r.is_error ? 'Error' : r.validity)),
            cell(formatDuration(r.not_after))
        );
        tr.addEventListener('click', () => openRecord(r.id));
        tr.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') openRecord(r.id);
        });
        return tr;
    }

    async function loadTable() {
        try {
            const rows = await getData(LIST_URL);
            if (!rows.length) return message('No domains found.');
            rows.sort((a, b) => a.domain.localeCompare(b.domain));
            tbody.replaceChildren(...rows.map(buildRow));
        } catch (err) {
            message(`Could not load records: ${err.message}`);
        }
    }

    let latestRequest = 0;

    async function openRecord(id) {
        const request = ++latestRequest;
        title.textContent = 'Loading...';
        body.replaceChildren();
        if (!dialog.open) dialog.showModal();

        try {
            const data = await getData(RECORD_URL + encodeURIComponent(id));
            if (request !== latestRequest) return; // a newer row was clicked
            const record = Array.isArray(data) ? data[0] : data;
            if (!record) throw new Error('Record not found');

            title.textContent = record.domain;
            for (const [key, value] of Object.entries(record)) {
                const dt = document.createElement('dt');
                const dd = document.createElement('dd');
                dt.textContent = key.replace(/_/g, ' ');
                dd.textContent = ['not_before', 'not_after'].includes(key)
                    ? formatDate(value)
                    : value ?? '-';
                body.append(dt, dd);
            }
        } catch (err) {
            if (request !== latestRequest) return;
            title.textContent = `Could not load record: ${err.message}`;
        }
    }

    loadTable();
})();
</script>