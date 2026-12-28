<dialog id="domain-card" class="domain-card" aria-labelledby="dc-title">
    <h2 id="dc-title" class="domain-card__title">Certificate</h2>

    <dl class="domain-card__list">
        <dt>Common Name:</dt> <dd data-field="common_name"></dd>
        <dt>Organization:</dt> <dd data-field="organization"></dd>
        <dt>SANs:</dt> <dd data-field="sans"></dd>
    </dl>

    <h3>Issued by</h3>
    <dl class="domain-card__list domain-card__list--indent">
        <dt>Common Name:</dt> <dd data-field="issuer_common_name"></dd>
        <dt>Organization:</dt> <dd data-field="issuer_organization"></dd>
    </dl>

    <h3>Validity period</h3>
    <dl class="domain-card__list domain-card__list--indent">
        <dt>Issued On:</dt> <dd data-field="not_before"></dd>
        <dt>Expires On:</dt> <dd data-field="not_after"></dd>
    </dl>

    <dl class="domain-card__list">
        <dt>Status:</dt> <dd data-field="status"></dd>
    </dl>

    <form method="dialog" class="domain-card__actions">
        <button type="submit" class="domain-card__close">Close</button>
    </form>
</dialog>

<script>
(() => {
    const RECORD_URL = '/ssl-checker-001/core/apiv1.php?action=record&id=';

    const card  = document.getElementById('domain-card');
    const title = document.getElementById('dc-title');
    const field = (name) => card.querySelector(`[data-field="${name}"]`);
    let latestRequest = 0;

    function setText(name, value) {
        field(name).textContent = value || '-';
    }

    // Dates are taken to be UTC and shown in local time
    function formatDate(value) {
        if (!value) return '-';
        const d = new Date(value.replace(' ', 'T') + 'Z');
        const p = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())} ` +
               `${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
    }

    function clear() {
        card.querySelectorAll('[data-field]').forEach((el) => el.replaceChildren());
    }

    function fill(r) {
        title.textContent = `Certificate for ${r.domain}`;
        setText('common_name', r.common_name);
        setText('organization', r.organization);
        setText('issuer_common_name', r.issuer_common_name);
        // also accepts the "isuuer" spelling
        setText('issuer_organization', r.issuer_organization ?? r.isuuer_organization);
        setText('not_before', formatDate(r.not_before));
        setText('not_after', formatDate(r.not_after));

        const sans = (r.sans || []).map((name) => {
            const div = document.createElement('div');
            div.textContent = name;
            return div;
        });
        field('sans').replaceChildren(...(sans.length ? sans : ['-']));

        const status = r.status || 'Error';
        const badge = document.createElement('span');
        badge.className = 'ssl-badge ssl-badge--' +
            status.trim().toLowerCase().replace(/[\s_]+/g, '-');
        badge.textContent = status;
        field('status').replaceChildren(badge);
    }

    window.openDomainCard = async (id) => {
        const request = ++latestRequest;
        clear();
        title.textContent = 'Loading...';
        if (!card.open) card.showModal();

        try {
            const res = await fetch(RECORD_URL + encodeURIComponent(id));
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const json = await res.json();
            if (request !== latestRequest) return; // a newer row was clicked
            if (json.success === false) throw new Error(json.message || 'Request failed');
            fill(json.data ?? json); // with or without the success/data wrapper
        } catch (err) {
            if (request !== latestRequest) return;
            title.textContent = `Could not load record: ${err.message}`;
        }
    };
})();
</script>