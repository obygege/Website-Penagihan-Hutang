<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>

<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
    <div class="app-brand demo">
        <a href="index.html" class="app-brand-link">
            <span class="app-brand-logo demo">
                <img src="img/logo.png" alt="Logo Dapin AS" width="32">
            </span>
            <span class="app-brand-text demo menu-text fw-bold ms-2">Dapin AS</span>
        </a>

        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
            <i class="bx bx-chevron-left d-block d-xl-none align-middle"></i>
        </a>
    </div>

    <div class="menu-divider mt-0"></div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">
        <li class="menu-item <?php echo ($currentPage == 'dashboard.php') ? 'active' : ''; ?>">
            <a href="dashboard.php" class="menu-link">
                <i class="menu-icon tf-icons bx bx-home-smile"></i>
                <div class="text-truncate" data-i18n="Dashboards">Dashboard</div>
            </a>
        </li>
        <li class="menu-item <?php echo ($currentPage == 'data-peminjam.php') ? 'active' : ''; ?>">
            <a href="data-peminjam.php" class="menu-link">
                <i class="menu-icon tf-icons bx bx-layout"></i>
                <div class="text-truncate" data-i18n="Layouts">Data Peminjam</div>
            </a>
        </li>
        <li class="menu-item <?php echo ($currentPage == 'rekap-pinjaman.php') ? 'active' : ''; ?>">
            <a href="rekap-pinjaman.php" class="menu-link">
                <i class="menu-icon tf-icons bx bx-store"></i>
                <div class="text-truncate" data-i18n="Front Pages">Rekap Pinjaman</div>
            </a>
        </li>

        <li class="menu-header small text-uppercase">
            <span class="menu-header-text">Menu</span>
        </li>
        <li class="menu-item <?php echo ($currentPage == 'laporan-keuangan.php') ? 'active' : ''; ?>">
            <a href="laporan-keuangan.php" class="menu-link">
                <i class="menu-icon tf-icons bx bx-chat"></i>
                <div class="text-truncate" data-i18n="Chat">Laporan Keuangan</div>
            </a>
        </li>
        <li class="menu-item <?php echo ($currentPage == 'input-data.php') ? 'active' : ''; ?>">
            <a href="input-data.php" class="menu-link">
                <i class="menu-icon tf-icons bx bx-chat"></i>
                <div class="text-truncate" data-i18n="Chat">Input Data Manual</div>
            </a>
        </li>
        <li class="menu-item">
            <a href="logout.php" class="menu-link">
                <i class="menu-icon tf-icons bx bx-log-out"></i>
                <div class="text-truncate" data-i18n="Calendar">Log Out</div>
            </a>
        </li>
    </ul>
</aside>