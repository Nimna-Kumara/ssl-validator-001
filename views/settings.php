<?php
/**
 * settings.php  (project root)
 *
 * Expects these functions to exist (normally in common/main.php):
 *   editDomain(string $oldDomain, string $newDomain)
 *   deleteDomain(string $domain)
 *   addNewDomain(string $domain)
 *   refresh_records()
 * A function counts as failed only if it returns false or throws.
 */

// Load common/main.php if index.php hasn't already. Adjust this path to match your project.
$mainPhp = __DIR__ . '/common/main.php';
if (is_file($mainPhp)) {
    require_once $mainPhp;
}

require_once dirname(__DIR__) . '/core/App.php';

//const DOMAIN_PATTERN = '/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/i';

const DOMAIN_PATTERN = '/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/i';

function isValidPort(string $port): bool {
    return filter_var($port, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535],
    ]) !== false;
}

function isValidEntry(string $entry): bool {
    $parts = explode(':', $entry);
    if (count($parts) > 2 || !preg_match(DOMAIN_PATTERN, $parts[0])) return false;
    return count($parts) === 1 || isValidPort($parts[1]);
}

/* ---------- AJAX actions (Edit / Delete / Add / Refresh) ---------- */

/* ---------- AJAX actions (Edit / Delete / Add / Refresh) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    while (ob_get_level()) {
        ob_end_clean();
    }
    header('Content-Type: application/json');

    $respond = function (bool $ok, string $message) {
        echo json_encode(['ok' => $ok, 'message' => $message]);
        exit;
    };

    $action = $_POST['action'];
    $domain = strtolower(trim($_POST['domain'] ?? ''));
    $old    = strtolower(trim($_POST['old'] ?? ''));

    try {
        switch ($action) {
            case 'edit':
                $port    = trim($_POST['port'] ?? '');
                $oldPort = trim($_POST['oldPort'] ?? '');
                if (!preg_match(DOMAIN_PATTERN, $old) || !preg_match(DOMAIN_PATTERN, $domain)) $respond(false, 'Invalid domain name.');
                if (!isValidPort($port) || !isValidPort($oldPort)) $respond(false, 'Invalid port.');
                if (!function_exists('editDomain')) $respond(false, 'editDomain() is not defined.');
                $respond(editDomain($old, $domain, $port, $oldPort) !== false, 'Domain updated.');
                break;

            case 'delete':
                if (!isValidEntry($domain)) $respond(false, 'Invalid domain name.');
                if (!function_exists('deleteDomain')) $respond(false, 'deleteDomain() is not defined.');
                $respond(deleteDomain($domain) !== false, 'Domain deleted.');
                break;

            case 'add':
                $port = trim($_POST['port'] ?? '');
                if (!preg_match(DOMAIN_PATTERN, $domain)) $respond(false, 'Invalid domain name.');
                if (!isValidPort($port)) $respond(false, 'Invalid port.');
                if (!function_exists('addNewDomain')) $respond(false, 'addNewDomain() is not defined.');
                $respond(addNewDomain($domain, $port) !== false, 'Domain added.');
                break;

            case 'refresh':
                if (!function_exists('refresh_records')) $respond(false, 'refresh_records() is not defined.');
                $respond(refresh_records() !== false, 'Records refreshed.');
                break;

            default:
                $respond(false, 'Unknown action.');
        }
    } catch (Throwable $e) {
        $respond(false, 'Server error: ' . $e->getMessage());
    }
}

/* ---------- Load domain list ---------- */
/* ---------- Load domain list ---------- */
$domains = [];
$loadError = null;
try {
    $domains = (new App())->getDomains();
} catch (Throwable $e) {
    $loadError = $e->getMessage();
    echo $e->getMessage();
}


// function addNewDomain(){
//     return false;
// }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SSL Checker - Settings</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4C24CF;
            --primary-dark: #3a1aa3;
            --danger: #FE414C;
            --info: #049BBC;
            --lime: #32CD32;
            --save: #2EAD4B;
            --bg: #f4f3fb;
            --text: #1e1b2e;
            --muted: #6b6880;
            --border: #e1def2;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        /* ---------- Header (same as home.php) ---------- */
        /* header {
            position: sticky;
            top: 0;
            z-index: 100;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 32px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            box-shadow: 0 4px 20px rgba(76, 36, 207, 0.25);
        } */
        /* .brand { display: flex; align-items: center; gap: 12px; }
        .brand-icon {
            width: 38px; height: 38px;
            display: grid; place-items: center;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 10px;
        }
        .brand h1 { color: #fff; font-size: 20px; font-weight: 700; letter-spacing: -0.3px; }
        .header-actions { display: flex; gap: 10px; }
        .hbtn {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 9px 16px;
            font-family: inherit; font-size: 14px; font-weight: 600;
            color: #fff;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 10px;
            cursor: pointer;
            transition: background 0.2s ease, transform 0.15s ease;
        }
        .hbtn:hover { background: rgba(255, 255, 255, 0.22); transform: translateY(-1px); }
        .hbtn:active { transform: translateY(0); }
        .hbtn.active { background: rgba(255, 255, 255, 0.28); }
        .hbtn svg { width: 16px; height: 16px; transition: transform 0.4s ease; }
        #refreshBtn:hover svg { transform: rotate(180deg); }

        a.hbtn { text-decoration: none; } */

        /* ---------- Layout ---------- */
        main {
            max-width: 1040px;
            margin: 40px auto;
            padding: 0 24px;
            display: grid;
            grid-template-columns: 340px 1fr;
            gap: 28px;
            align-items: start;
        }

        .card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 1px 2px rgba(30, 27, 46, 0.04), 0 10px 32px rgba(76, 36, 207, 0.08);
        }

        /* ---------- Domain list ---------- */
        .list-card { display: flex; flex-direction: column; height: 480px; overflow: hidden; }
        .list-title {
            display: flex; align-items: center; justify-content: space-between;
            padding: 22px 24px 14px;
            font-size: 12px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.8px;
            color: var(--muted);
        }
        .count {
            padding: 3px 10px;
            font-size: 12px; letter-spacing: 0;
            color: var(--primary);
            background: #efecfb;
            border-radius: 999px;
        }
        .domain-list {
            list-style: none;
            overflow-y: auto;
            flex: 1;
            padding: 0 12px 12px;
            scrollbar-width: thin;
            scrollbar-color: #d9d4f3 transparent;
        }
        .domain-list li {
            display: flex; align-items: center; gap: 12px;
            padding: 12px 14px;
            margin-bottom: 4px;
            font-size: 14px; font-weight: 500;
            border-radius: 12px;
            cursor: pointer;
            word-break: break-all;
            transition: background 0.18s ease, box-shadow 0.18s ease;
        }
        .domain-list li::before {
            content: '';
            flex: none;
            width: 8px; height: 8px;
            border-radius: 50%;
            background: #cfc9ee;
        }
        .domain-list li:hover { background: #f4f2fd; }
        .domain-list li.selected {
            background: var(--primary);
            color: #fff;
            box-shadow: 0 6px 16px rgba(76, 36, 207, 0.3);
        }
        .domain-list li.selected::before { background: #fff; }
        .empty { padding: 24px; color: var(--muted); font-size: 14px; text-align: center; }

        /* ---------- Detail panel ---------- */
        .right-col { display: flex; flex-direction: column; gap: 24px; }
        .detail-card { padding: 28px; }

        .detail-label {
            margin-bottom: 12px;
            font-size: 12px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.8px;
            color: var(--muted);
        }

        .domain-display {
            min-height: 84px;
            display: flex; align-items: center; justify-content: center;
            padding: 14px 20px;
            font-size: 20px; font-weight: 600; letter-spacing: -0.2px;
            text-align: center;
            word-break: break-all;
            background: #f6f5fd;
            border-radius: 16px;
        }
        .domain-display input {
            width: 100%;
            padding: 10px 14px;
            font: inherit; text-align: center;
            background: #fff;
            border: 2px solid var(--primary);
            border-radius: 12px;
            outline: none;
            box-shadow: 0 0 0 4px rgba(76, 36, 207, 0.12);
        }

        .action-row { display: flex; gap: 14px; margin-top: 20px; }

        .btn {
            flex: 1;
            padding: 13px 18px;
            font-family: inherit; font-size: 14px; font-weight: 600;
            color: #fff;
            border: none; border-radius: 12px;
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
        }
        .btn:hover:not(:disabled) { transform: translateY(-2px); }
        .btn:active:not(:disabled) { transform: translateY(0); }
        .btn:disabled { opacity: 0.4; cursor: not-allowed; box-shadow: none; }
        .btn-edit   { background: var(--primary); box-shadow: 0 6px 16px rgba(76, 36, 207, 0.25); }
        .btn-delete { background: var(--danger);  box-shadow: 0 6px 16px rgba(254, 65, 76, 0.25); }
        .btn-save   { background: var(--save);    box-shadow: 0 6px 16px rgba(46, 173, 75, 0.25); }
        .btn-add    { background: var(--info);    box-shadow: 0 6px 16px rgba(4, 155, 188, 0.25); flex: none; min-width: 130px; }
        .btn-lime   { background: var(--lime); color: #0d2b14; box-shadow: 0 6px 16px rgba(50, 205, 50, 0.25); flex: none; padding: 13px 20px; }
        .btn-cancel { background: #f1effa; color: var(--text); }

        /* ---------- Add new row ---------- */
        .add-row { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .add-fields { display: none; align-items: center; gap: 10px; flex: 1; min-width: 280px; }
        .add-fields.open { display: flex; }
        .add-fields input {
            flex: 1; min-width: 160px;
            padding: 13px 16px;
            font: inherit; font-size: 14px;
            background: #fff;
            border: 1.5px solid var(--border);
            border-radius: 12px;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .add-fields input:focus {
            border-color: var(--info);
            box-shadow: 0 0 0 4px rgba(4, 155, 188, 0.14);
        }

        /* ---------- Modal ---------- */
        .overlay {
            position: fixed; inset: 0; z-index: 200;
            display: none; place-items: center;
            background: rgba(20, 16, 40, 0.45);
            backdrop-filter: blur(3px);
        }
        .overlay.open { display: grid; }
        .modal {
            width: min(400px, 90vw);
            padding: 28px;
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 24px 64px rgba(0, 0, 0, 0.28);
        }
        .modal h2 { font-size: 18px; margin-bottom: 8px; }
        .modal p { font-size: 14px; color: var(--muted); line-height: 1.6; }
        .modal p strong { color: var(--text); word-break: break-all; }
        .modal .action-row { margin-top: 24px; }

        /* ---------- Toast ---------- */
        #toast {
            position: fixed; top: 84px; right: 24px; z-index: 300;
            padding: 14px 20px;
            font-size: 14px; font-weight: 600; color: #fff;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
            opacity: 0; transform: translateY(-10px);
            pointer-events: none;
            transition: opacity 0.25s ease, transform 0.25s ease;
        }
        #toast.show { opacity: 1; transform: translateY(0); }
        #toast.success { background: var(--save); }
        #toast.error   { background: var(--danger); }
        #toast.info    { background: var(--primary); }

        /* ---------- Mobile ---------- */
        @media (max-width: 800px) {
            main { grid-template-columns: 1fr; }
            .list-card { height: 280px; }
        }
        @media (max-width: 600px) {
            header { padding: 14px 16px; }
            .brand h1 { font-size: 17px; }
            .hbtn .label { display: none; }
            .hbtn { padding: 9px; }
        }
    </style>
    <link rel="stylesheet" href="/ssl-checker-001/views/css/header.css">
</head>
<body>

    <?php include 'header.php'; ?>

    <main>
        <!-- Left: scrollable domain list -->
        <section class="card list-card">
            <div class="list-title">Domains <span class="count" id="domainCount">0</span></div>
            <ul class="domain-list" id="domainList"></ul>
        </section>

        <!-- Right: selected domain + add new -->
        <section class="right-col">
            <div class="card detail-card">
                <div class="detail-label">Selected domain</div>
                <div class="domain-display" id="domainDisplay"></div>
                <div class="detail-label">Port</div>
                <div class="domain-display" id="portDisplay"></div>
                <div class="action-row">
                    <button type="button" class="btn btn-edit" id="editBtn">Edit</button>
                    <button type="button" class="btn btn-delete" id="deleteSaveBtn">Delete</button>
                </div>
            </div>

            <div class="add-row">
                <button type="button" class="btn btn-add" id="addNewBtn">Add new</button>
                <div class="add-fields" id="addFields">
                    <input type="text" id="newDomainInput" placeholder="e.g. eng.pdn.ac.lk" autocomplete="off" spellcheck="false">
                    <input type="text" id="newPortInput" placeholder="e.g. 443" autocomplete="off" spellcheck="false">
                    <button type="button" class="btn btn-lime" id="applyBtn">Apply</button>
                    <button type="button" class="btn btn-lime" id="cancelAddBtn">Cancel</button>
                </div>
            </div>
        </section>
    </main>

    <!-- Delete confirmation -->
    <div class="overlay" id="deleteOverlay">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="deleteTitle">
            <h2 id="deleteTitle">Delete domain?</h2>
            <p>Are you sure you want to delete <strong id="deleteTarget"></strong>? This cannot be undone.</p>
            <div class="action-row">
                <button type="button" class="btn btn-cancel" id="deleteCancelBtn">Cancel</button>
                <button type="button" class="btn btn-delete" id="deleteConfirmBtn">Delete</button>
            </div>
        </div>
    </div>

    <div id="toast"></div>

    <script>
        const DOMAIN_RE = /^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/i;

        //const isValidPort = p => /^\d{1,5}$/.test(p) && +p >= 1 && +p <= 65535;

        const isValidPort = p => /^\d{1,5}$/.test(p) && +p >= 1 && +p <= 65535;

        // accepts "example.com" or "example.com:443"
        function isValidEntry(entry) {
            const parts = entry.split(':');
            if (parts.length > 2) return false;
            return DOMAIN_RE.test(parts[0]) && (parts.length === 1 || isValidPort(parts[1]));
        }
        
        const toEntry = d => {
            if (typeof d === 'string') {
                const [domain, port = '443'] = d.split(':');
                return { domain, port };
            }
            return { domain: d.domain, port: String(d.port ?? '443') };
        };
        const labelOf = e => `${e.domain}:${e.port}`;

        const state = {
            domains: (<?= json_encode(array_values($domains), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>).map(toEntry),
            selected: null,
            editing: false
        };
        state.selected = state.domains[0] ?? null;

        const $ = id => document.getElementById(id);
        const listEl = $('domainList'), displayEl = $('domainDisplay');
        const editBtn = $('editBtn'), deleteSaveBtn = $('deleteSaveBtn');
        const addFields = $('addFields'), newInput = $('newDomainInput');
        const portInput = $('newPortInput'), displayPort = $('portDisplay');

        /* ---------- Helpers ---------- */
        let toastTimer;
        function showAlert(message, type = 'info') {
            const t = $('toast');
            t.textContent = message;
            t.className = 'show ' + type;
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => t.className = '', 3200);
        }

        async function post(data) {
            try {
                const res = await fetch(window.location.href, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'fetch' },
                    body: new URLSearchParams(data)
                });
                return await res.json();
            } catch (e) {
                return { ok: false, message: 'Request failed. Check the server response.' };
            }
        }

        /* ---------- Rendering ---------- */
        function renderList() {
            $('domainCount').textContent = state.domains.length;
            listEl.innerHTML = '';
            if (!state.domains.length) {
                listEl.innerHTML = '<div class="empty">No domains yet</div>';
                return;
            }
            state.domains.forEach(d => {
                //const name = nameOf(d);
                const li = document.createElement('li');
                li.textContent = d.domain;
                if (d === state.selected) li.classList.add('selected');
                li.addEventListener('click', () => {
                    state.selected = d;
                    state.editing = false;
                    render();
                });
                listEl.appendChild(li);
            });
        }

        function makeInput(id, value) {
            const input = document.createElement('input');
            input.type = 'text';
            input.id = id;
            input.value = value;
            input.spellcheck = false;
            input.addEventListener('keydown', e => {
                if (e.key === 'Enter') saveEdit();
                if (e.key === 'Escape') { state.editing = false; render(); }
            });
            return input;
        }

        function renderDetail() {
            const sel = state.selected;
            const has = sel !== null;
            displayEl.innerHTML = '';
            displayPort.innerHTML = '';

            if (!has) {
                displayEl.textContent = 'No domain selected';
            } else if (state.editing) {
                const domainInput = makeInput('editInput', sel.domain);
                displayEl.appendChild(domainInput);
                displayPort.appendChild(makeInput('editPortInput', sel.port));
                domainInput.focus();
                domainInput.select();
            } else {
                displayEl.textContent = sel.domain;
                displayPort.textContent = sel.port;
            }

            editBtn.disabled = !has || state.editing;
            deleteSaveBtn.disabled = !has;
            deleteSaveBtn.textContent = state.editing ? 'Save' : 'Delete';
            deleteSaveBtn.className = state.editing ? 'btn btn-save' : 'btn btn-delete';
        }

        function render() { renderList(); renderDetail(); }

        /* ---------- Edit / Save ---------- */
        editBtn.addEventListener('click', () => {
            if (state.selected === null) return;
            state.editing = true;
            renderDetail();
        });

        async function saveEdit() {
            const old = state.selected;
            const domain = $('editInput').value.trim().toLowerCase();
            let port = $('editPortInput').value.trim();

            if (!DOMAIN_RE.test(domain)) return showAlert('Please enter a valid domain name.', 'error');
            if (!isValidPort(port)) return showAlert('Port must be between 1 and 65535.', 'error');
            port = String(Number(port));

            if (domain === old.domain && port === old.port) {
                state.editing = false;
                render();
                return showAlert('No changes to save.', 'info');
            }
            if (state.domains.some(e => e !== old && e.domain === domain && e.port === port)) {
                return showAlert('That domain and port already exist.', 'error');
            }

            deleteSaveBtn.disabled = true;
            const r = await post({ action: 'edit', old: old.domain, oldPort: old.port, domain, port });
            if (r.ok) {
                Object.assign(old, { domain, port });
                state.editing = false;
                render();
                showAlert('Domain updated successfully.', 'success');
            } else {
                deleteSaveBtn.disabled = false;
                showAlert(r.message || 'Could not update the domain.', 'error');
            }
        }

        /* ---------- Delete ---------- */
        const overlay = $('deleteOverlay');
        function closeDeleteModal() { overlay.classList.remove('open'); }

        deleteSaveBtn.addEventListener('click', () => {
            if (state.editing) { saveEdit(); return; }
            if (state.selected === null) return;
            $('deleteTarget').textContent = labelOf(state.selected);
            overlay.classList.add('open');
        });

        $('deleteCancelBtn').addEventListener('click', closeDeleteModal);
        overlay.addEventListener('click', e => { if (e.target === overlay) closeDeleteModal(); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDeleteModal(); });

        $('deleteConfirmBtn').addEventListener('click', async () => {
            const target = state.selected;
            closeDeleteModal();
            const r = await post({ action: 'delete', domain: target.domain, port: target.port });
            if (r.ok) {
                const i = state.domains.indexOf(target);
                state.domains.splice(i, 1);
                state.selected = state.domains.length
                    ? state.domains[Math.min(i, state.domains.length - 1)]
                    : null;
                state.editing = false;
                render();
                showAlert('Domain deleted.', 'success');
            } else {
                showAlert(r.message || 'Could not delete the domain.', 'error');
            }
        });

        /* ---------- Add new ---------- */
        $('addNewBtn').addEventListener('click', () => {
            addFields.classList.add('open');
            newInput.focus();
        });

        function closeAdd() {
            newInput.value = '';
            portInput.value = '';
            addFields.classList.remove('open');
        }
        $('cancelAddBtn').addEventListener('click', closeAdd);

    async function applyAdd() {
        const name = newInput.value.trim().toLowerCase();
        const port = portInput.value.trim() || '443'; // default if left empty

        if (!DOMAIN_RE.test(name)) {
            showAlert('Please enter a valid domain name.', 'error');
            return;
        }
        if (!isValidPort(port)) {
            showAlert('Port must be between 1 and 65535.', 'error');
            return;
        }
        const entry = { domain: name, port: String(Number(port)) };
        if (state.domains.some(e => labelOf(e) === labelOf(entry))) {
            showAlert('That domain and port already exist.', 'error');
            return;
        }

        $('applyBtn').disabled = true;
        const r = await post({ action: 'add', domain: name, port });
        $('applyBtn').disabled = false;

        if (r.ok) {
            state.domains.push(entry);
            state.selected = entry;
            state.editing = false;
            closeAdd();
            render();
            listEl.lastElementChild?.scrollIntoView({ block: 'nearest' });
            showAlert('Domain added successfully.', 'success');
        } else {
            showAlert(r.message || 'Could not add the domain.', 'error');
        }
    }

    $('applyBtn').addEventListener('click', applyAdd);
    [newInput, portInput].forEach(el =>
        el.addEventListener('keydown', e => { if (e.key === 'Enter') applyAdd(); })
    );


        /* ---------- Header buttons ---------- */
        $('refreshBtn').addEventListener('click', async () => {
            const r = await post({ action: 'refresh' });
            showAlert(r.ok ? 'Records refreshed.' : (r.message || 'Refresh failed.'), r.ok ? 'success' : 'error');
        });

        <?php if ($loadError): ?>
        showAlert(<?= json_encode('Could not load domains: ' . $loadError) ?>, 'error');
        <?php endif; ?>

        render();
    </script>
</body>
</html>
