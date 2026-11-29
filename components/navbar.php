<nav class="navbar">
    <div class="container navbar-inner">
        <a href="/" class="navbar-brand">
            <img src="<?= asset('images/artatix-logo.png') ?>" alt="" class="brand-icon" width="40" height="40">
            <span>Artatix</span>
        </a>
        
        <div class="navbar-menu" id="navbarMenu" role="navigation" aria-label="Utama">
            <a href="/" class="nav-link <?= isCurrentPath('/') ? 'active' : '' ?>" <?= isCurrentPath('/') ? 'aria-current="page"' : '' ?>>Beranda</a>
            <a href="/pages/events/list.php" class="nav-link <?= isCurrentPath('/pages/events/list.php') ? 'active' : '' ?>" <?= isCurrentPath('/pages/events/list.php') ? 'aria-current="page"' : '' ?>>Acara</a>
            
            <?php if (is_login()): ?>
                <?php if (is_admin()): ?>
                    <a href="/pages/admin/dashboard.php" class="nav-link <?= (strpos(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/pages/admin/') === 0) ? 'active' : '' ?>">Admin</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="navbar-actions">
            <?php if (!is_login()): ?>
                <a href="/pages/auth/login.php" class="nav-link">Login</a>
                <a href="/pages/auth/register.php" class="btn btn-primary">Daftar</a>
            <?php endif; ?>
            <?php if (is_login()): ?>
            <div class="nav-dropdown" id="accountDropdown">
                <button type="button" class="nav-dropdown-toggle" id="accountToggle" aria-haspopup="menu" aria-expanded="false" aria-controls="accountMenu">
                    <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr(current_user()['name'] ?? '?', 0, 1))) ?></span>
                    <span class="user-name"><?= e(current_user()['name']) ?></span>
                    <svg class="chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
                </button>
                <div class="nav-dropdown-menu" id="accountMenu" role="menu" aria-label="Akun">
                    <div class="nav-dropdown-header">
                        <div class="nav-dropdown-name"><?= e(current_user()['name']) ?></div>
                        <div class="nav-dropdown-email"><?= e(current_user()['email']) ?></div>
                    </div>
                    <a href="/pages/user/orders.php" class="nav-dropdown-item <?= isCurrentPath('/pages/user/orders.php') ? 'active' : '' ?>" role="menuitem">Tiket Saya</a>
                    <a href="/pages/user/settings.php" class="nav-dropdown-item <?= isCurrentPath('/pages/user/settings.php') ? 'active' : '' ?>" role="menuitem">Pengaturan Akun</a>
                    <div class="nav-dropdown-divider"></div>
                    <form action="/actions/admin_action.php" method="POST"><input type="hidden" name="action" value="logout">
                        <?= csrf_field() ?>
                        <button type="submit" class="nav-dropdown-item nav-dropdown-logout" role="menuitem">Logout</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
            <button type="button" class="theme-toggle" aria-label="Ganti ke tema gelap" aria-pressed="false" title="Ganti tema">
                <svg class="icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                <svg class="icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="4"></line><line x1="12" y1="20" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="4" y2="12"></line><line x1="20" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>
            </button>
            <button class="navbar-toggle" id="navbarToggle" aria-label="Toggle menu" aria-expanded="false" aria-controls="navbarMenu">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
</nav>