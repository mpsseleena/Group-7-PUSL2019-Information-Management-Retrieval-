
<?php
$nav = [
    'dashboard'     => ['Dashboard', 'dashboard.php'],
    'profile'       => ['My Profile', 'profile.php'],
    'find-projects' => ['Find Projects', 'find-projects.php'],
    'skills'        => ['My Skills', 'skills.php'],
    'services'      => ['My Services', 'services.php'],
    'proposals'     => ['My Proposals', 'proposals.php'],
    'my-projects'   => ['My Projects', 'my-projects.php'],
    'payments'      => ['Payments', 'payments.php'],
    'reviews'       => ['Reviews', 'reviews.php'],
    'logout'        => ['Logout', 'logout.php']
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle ?? 'Freelancer', ENT_QUOTES, 'UTF-8') ?> | AI TASKSPACE</title>
    <link rel="stylesheet" href="assets/freelancer.css">
</head>

<body>

<aside class="sidebar">
        <div class="logo">
    <span class="logo-ai">AI</span>
    <span class="logo-taskspace">TASKSPACE</span>
    </div>

    <nav>
        <?php foreach ($nav as $key => $item): ?>
            <a
                href="<?= htmlspecialchars($item[1], ENT_QUOTES, 'UTF-8') ?>"
                class="<?= ($active ?? '') === $key ? 'active' : '' ?>"
                <?= $key === 'logout' ? "onclick=\"return confirm('Are you sure you want to logout?');\"" : '' ?>
            >
                <?= htmlspecialchars($item[0], ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>

<main class="main">

    <div class="topbar">
        <div>
            <h1><?= htmlspecialchars($pageTitle ?? '', ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="subtitle"><?= htmlspecialchars($pageSubtitle ?? '', ENT_QUOTES, 'UTF-8') ?></p>
        </div>

        <div class="welcome">
            Welcome,
            <strong><?= htmlspecialchars($freelancerName, ENT_QUOTES, 'UTF-8') ?></strong>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert <?= htmlspecialchars($flash[0], ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars($flash[1], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
