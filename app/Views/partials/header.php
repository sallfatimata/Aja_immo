<?php
$activeTab = $activeTab ?? '';
if ($activeTab === 'apropos') {
    $activeTab = 'propos'; // certaines vues utilisent "apropos", la route s'appelle "propos"
}

// slug (= route = valeur de $activeTab) => libellé du menu
$navItems = [
    'accueil'    => 'Accueil',
    'proprietes' => 'Propriétés',
    'agences'    => 'Agences',
    'contact'    => 'Contact',
    'propos'     => 'À propos',
];

// Confort d'affichage uniquement : la vraie protection = Filter CI4 sur /admin/*
if (session()->get('role') === 'admin') {
    $navItems['admin'] = 'Admin';
}
?>
<header>
    <div class="header-inner">
        <a href="<?= base_url('accueil') ?>" class="logo">
            <div class="mark">A</div>
            <div class="logo-text">
                <span class="word">AJAMAT</span>
                <span class="tag mono">Immobilier &middot; Sénégal</span>
            </div>
        </a>

        <button class="nav-toggle" id="btn-toggle-menu" aria-label="Menu">☰</button>

        <nav id="nav">
            <?php foreach ($navItems as $slug => $label): ?>
            <a href="<?= base_url($slug) ?>" class="<?= $activeTab === $slug ? 'active' : '' ?>"><?= esc($label) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>
