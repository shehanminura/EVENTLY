<?php
$pageTag  = $miniHero['tag'] ?? 'Current Page';
$pageName = $miniHero['page_name'] ?? ucwords(str_replace(['-', '_'], ' ', pathinfo($_SERVER['PHP_SELF'] ?? 'page.php', PATHINFO_FILENAME)));
?>

<section class="mini-hero">
    <div class="container">
        <div class="mini-hero-inner">
            <span class="mini-hero-tag">
                <i class="bi bi-stars"></i>
                <span><?= htmlspecialchars($pageTag); ?></span>
            </span>
            <h1 class="mini-hero-title"><?= htmlspecialchars($pageName); ?></h1>
            <span class="mini-hero-accent-line" aria-hidden="true"></span>
        </div>
    </div>
</section>