<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/site-data.php';
$sitePdo = $pdo ?? erv_try_database();
$siteClubName = $sitePdo ? erv_setting($sitePdo,'club_name','East Rand Veteran') : 'East Rand Veteran';
$siteSlogan = $sitePdo ? erv_setting($sitePdo,'club_slogan','Pride of East Rand') : 'Pride of East Rand';
$siteHomeGround = $sitePdo ? erv_setting($sitePdo,'home_ground','Club Home Ground') : 'Club Home Ground';
$siteAddress = $sitePdo ? erv_setting($sitePdo,'club_address','Venue address to be configured') : 'Venue address to be configured';
$sitePhone = $sitePdo ? erv_setting($sitePdo,'public_phone','') : '';
$siteEmail = $sitePdo ? erv_setting($sitePdo,'public_email','') : '';
$siteSeason = $sitePdo ? erv_setting($sitePdo,'current_season','2026') : '2026';

$pageTitle = $pageTitle ?? 'Home';
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$isHeaderActive = static fn(string $page): string => $currentPage === $page ? 'active' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Official website of <?= htmlspecialchars($siteClubName); ?> Football Club in Primrose, Gauteng.">
    <meta name="theme-color" content="#111318">
    <title><?= htmlspecialchars($pageTitle); ?> | <?= htmlspecialchars(APP_NAME); ?></title>

    <link rel="stylesheet" href="<?= htmlspecialchars(erv_asset('css/style.css')); ?>">
    <?php if (!empty($pageStyles) && is_array($pageStyles)): ?>
        <?php foreach ($pageStyles as $stylesheet): ?>
            <link rel="stylesheet" href="<?= htmlspecialchars(erv_asset('css/' . $stylesheet)); ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(erv_asset('css/site-v52.css')); ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(erv_asset('css/responsive.css')); ?>">
</head>
<body class="site-body">
<header class="site-header" id="siteHeader">
    <div class="header-container">
        <a href="<?= BASE_URL; ?>/index.php" class="club-logo" aria-label="<?= htmlspecialchars($siteClubName); ?> home">
            <img src="<?= htmlspecialchars(erv_asset('images/logo.png')); ?>" alt="East Rand Veteran Football Club crest">
            <span class="club-wordmark">
                <strong class="brand-lockup--light"><span class="brand-east">East Rand</span> <span class="brand-veteran">Veteran</span></strong>
                <small><?= htmlspecialchars($siteSlogan); ?></small>
            </span>
        </a>

        <nav class="main-navigation" id="mainNavigation" aria-label="Primary navigation">
            <a href="<?= BASE_URL; ?>/index.php" class="<?= $isHeaderActive('index.php'); ?>">Home</a>
            <a href="<?= BASE_URL; ?>/about.php" class="<?= $isHeaderActive('about.php'); ?>">Club</a>
            <a href="<?= BASE_URL; ?>/teams.php" class="<?= $isHeaderActive('teams.php'); ?>">Teams</a>
            <a href="<?= BASE_URL; ?>/fixtures.php" class="<?= $isHeaderActive('fixtures.php'); ?>">Fixtures</a>
            <a href="<?= BASE_URL; ?>/results.php" class="<?= $isHeaderActive('results.php'); ?>">Results</a>
            <a href="<?= BASE_URL; ?>/tournaments.php" class="<?= $isHeaderActive('tournaments.php'); ?>">Competitions</a>
            <a href="<?= BASE_URL; ?>/gallery.php" class="<?= $isHeaderActive('gallery.php'); ?>">Media</a>
            <a href="<?= BASE_URL; ?>/sponsors.php" class="<?= $isHeaderActive('sponsors.php'); ?>">Partners</a>
            <a href="<?= BASE_URL; ?>/contact.php" class="<?= $isHeaderActive('contact.php'); ?>">Contact</a>
        </nav>

        <div class="header-actions">
            <a href="<?= BASE_URL; ?>/login.php" class="header-login-button <?= $isHeaderActive('login.php'); ?>">Login</a>
            <a href="<?= BASE_URL; ?>/join.php" class="header-join-button <?= $isHeaderActive('join.php'); ?>">Join Club</a>
        </div>

        <button class="header-toggle" id="headerToggle" type="button" aria-label="Open navigation menu" aria-controls="mainNavigation" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
    </div>
</header>
<div class="header-menu-overlay" id="headerMenuOverlay" aria-hidden="true"></div>
<main>
