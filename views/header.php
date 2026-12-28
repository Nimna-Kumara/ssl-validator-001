<?php
// Customize these
$brandName = "SSLValidator";
$logoPath  = "/ssl-checker-001/views/imgs/logo.png";

// Detect current page for the active link highlight
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<header class="site-header">
    <div class="header-container">

        <a href="home.php" class="brand">
            <img src="<?= htmlspecialchars($logoPath) ?>" alt="<?= htmlspecialchars($brandName) ?> logo" class="brand-logo">
            <span class="brand-name"><?= htmlspecialchars($brandName) ?></span>
        </a>

        <nav class="navbar">
            <ul class="nav-list">
                <li>
                    <a href="home.php" class="nav-link <?= $currentPage === 'home.php' ? 'active' : '' ?>">Home</a>
                </li>
                <li>
                    <a href="settings.php" class="nav-link <?= $currentPage === 'settings.php' ? 'active' : '' ?>">Settings</a>
                </li>
                <li>
                    <button type="button" class="nav-link refresh-btn" id="refreshBtn" aria-label="Refresh page">
                        <svg class="refresh-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 12a9 9 0 1 1-3-6.7"/>
                            <polyline points="21 3 21 9 15 9"/>
                        </svg>
                        <span>Refresh</span>
                    </button>
                </li>
            </ul>
        </nav>

    </div>
</header>

<script>
document.getElementById('refreshBtn').addEventListener('click', async function () {
    const btn = this;
    btn.disabled = true;
    btn.classList.add('loading');
    try {
        const res  = await fetch('/ssl-checker-001/core/apiv1.php', {
            method: 'POST',
            body: new URLSearchParams({ action: 'refresh' })
        });
        const data = await res.json();
        if (!data.ok) throw new Error(data.message || 'Refresh failed.');

        // update the table if this page has one, otherwise reload
        if (typeof loadRecords === 'function') {
            loadRecords();
        } else {
            location.reload();
        }
    } catch (e) {
        alert(e.message || 'Refresh failed.');
    }
    btn.disabled = false;
    btn.classList.remove('loading');
});
</script>