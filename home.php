
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SSL Checker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4C24CF;
            --primary-dark: #3a1aa3;
            --bg: #f4f3fb;
            --text: #1e1b2e;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        /* ---------- Header ---------- */
        header {
            position: sticky;
            top: 0;
            z-index: 100;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 32px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            box-shadow: 0 4px 20px rgba(76, 36, 207, 0.25);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-icon {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 10px;
        }

        .brand h1 {
            color: #ffffff;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -0.3px;
        }

        .header-actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 16px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            color: #ffffff;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 10px;
            cursor: pointer;
            transition: background 0.2s ease, transform 0.15s ease;
        }

        .btn:hover {
            background: rgba(255, 255, 255, 0.22);
            transform: translateY(-1px);
        }

        .btn:active {
            transform: translateY(0);
        }

        .btn svg {
            width: 16px;
            height: 16px;
        }

        .btn-icon {
            padding: 9px;
        }

        a.btn { text-decoration: none; }

        #refreshBtn:hover svg {
            transform: rotate(180deg);
        }

        #refreshBtn svg {
            transition: transform 0.4s ease;
        }

        /* ---------- Body ---------- */
        main {
            max-width: 1200px;
            margin: 32px auto;
            padding: 0 24px;
        }


        /* ---------- Records table ---------- */
        .table-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 1px 2px rgba(30, 27, 46, 0.04), 0 10px 32px rgba(76, 36, 207, 0.08);
            overflow: hidden;
        }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        thead th {
            padding: 16px 20px;
            text-align: left;
            font-size: 12px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.8px;
            color: #6b6880;
            background: #faf9ff;
            border-bottom: 1px solid #e1def2;
            white-space: nowrap;
        }
        tbody td {
            padding: 14px 20px;
            border-bottom: 1px solid #f0eefb;
            white-space: nowrap;
        }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: #f8f7fe; }
        td.domain { font-weight: 600; }
        .badge {
            display: inline-block;
            padding: 4px 14px;
            border-radius: 999px;
            font-size: 12px; font-weight: 700;
        }
        td.dash { color: #b5b2c8; }
        #tableStatus { padding: 28px; text-align: center; color: #6b6880; font-size: 14px; }
        #tableStatus:empty { display: none; }


        /* ---------- Mobile ---------- */
        @media (max-width: 600px) {
            header {
                padding: 14px 16px;
            }

            .brand h1 {
                font-size: 17px;
            }

            .btn .label {
                display: none;
            }

            .btn {
                padding: 9px;
            }
        }
    </style>
</head>
<body>

    <header>
        <div class="brand">
            <div class="brand-icon">
                <!-- Shield-lock icon -->
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    <rect x="9" y="11" width="6" height="5" rx="1"/>
                    <path d="M10 11V9a2 2 0 0 1 4 0v2"/>
                </svg>
            </div>
            <h1>SSL Checker</h1>
        </div>

        <div class="header-actions">
            

            <form method="post" style="display:inline;">
                <input type="hidden" name="action" value="refresh">
                    <button type="button" class="btn" id="refreshBtn" title="Refresh">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="23 4 23 10 17 10"/>
                        <polyline points="1 20 1 14 7 14"/>
                        <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/>
                        </svg>
                        <span class="label">Refresh</span>
                    </button>
            </form>


            <a href="settings.php" class="btn" id="settingsBtn" title="Settings">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="3"/>
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                </svg>
                <span class="label">Settings</span>
            </a>
        </div>
    </header>

    <main>
        <div class="table-card">
        <div class="table-wrap">
            <table>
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
                <tbody id="recordsBody"></tbody>
            </table>
        </div>
        <div id="tableStatus"></div>
    </div>
    </main>

</body>
<script>
    const VALIDITY = {
        ok:      { label: 'OK',      bg: '#32CD32', color: '#0d2b14' },
        expired: { label: 'Expired', bg: '#F7022A', color: '#ffffff' },
        not_yet: { label: 'Not Yet', bg: '#FFF700', color: '#3a3600' }
    };

    const ERROR_BADGE = { label: 'Error', bg: '#F7022A', color: '#ffffff' };

    // "86 days, 10 hours, 5 minutes, 3 seconds"  ->  "86 days, 10 hours"
    function formatDuration(text) {
        const m = /(\d+)\s*days?,\s*(\d+)\s*hours?/i.exec(text || '');
        if (!m) return text || '';
        const d = Number(m[1]), h = Number(m[2]);
        return d + (d === 1 ? ' day, ' : ' days, ') + h + (h === 1 ? ' hour' : ' hours');
    }

    function cell(row, text, className) {
        const td = document.createElement('td');
        if (className) td.className = className;
        td.textContent = text ?? '';
        row.appendChild(td);
        return td;
    }

    function renderRecords(records) {
        const body = document.getElementById('recordsBody');
        const status = document.getElementById('tableStatus');
        body.innerHTML = '';

        // show every record; failed or unchecked rows get dashes and an "Error" badge
if (!records.length) {
    status.textContent = 'No records to show yet.';
    return;
}
status.textContent = '';

records.forEach(r => {
    const failed = Number(r.is_error) === 1 || !r.validity;
    const tr = document.createElement('tr');

    cell(tr, r.domain, 'domain');

    if (failed) {
        cell(tr, '-', 'dash');   // Subject
        cell(tr, '-', 'dash');   // Not Before
        cell(tr, '-', 'dash');   // Not After
    } else {
        cell(tr, r.subject);
        cell(tr, r.not_before);
        cell(tr, r.not_after);
    }

    // Validity
    const v = failed ? ERROR_BADGE : VALIDITY[r.validity];
    const vt = document.createElement('td');
    if (v) {
        const badge = document.createElement('span');
        badge.className = 'badge';
        badge.textContent = v.label;
        badge.style.background = v.bg;
        badge.style.color = v.color;
        vt.appendChild(badge);
    } else {
        vt.textContent = r.validity;
    }
    tr.appendChild(vt);

    // Duration
    if (failed) {
        cell(tr, '-', 'dash');
    } else {
        cell(tr, formatDuration(r.duration));
    }

    body.appendChild(tr);
});
    }

    async function loadRecords() {
        const status = document.getElementById('tableStatus');
        status.textContent = 'Loading…';
        try {
            const res  = await fetch('core/api.php?action=records');
            const data = await res.json();
            if (!data.ok) throw new Error(data.message || 'Request failed.');
            renderRecords(data.records);
        } catch (e) {
            document.getElementById('recordsBody').innerHTML = '';
            status.textContent = 'Could not load records: ' + e.message;
        }
    }

    loadRecords();
</script>

</html>