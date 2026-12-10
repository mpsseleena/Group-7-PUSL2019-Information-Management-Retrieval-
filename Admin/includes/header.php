
<?php

require_once __DIR__ . "/../../db.php";

$nav = [
    'dashboard'   => ['Dashboard',   'dashboard.php'],
    'freelancers' => ['Freelancers', 'freelancers.php'],
    'clients'     => ['Clients',     'clients.php'],
    'skills'      => ['AI Skills',   'skills.php'],
    'services'    => ['AI Services', 'services.php'],
    'projects'    => ['Projects',    'projects.php'],
    'proposals'   => ['Proposals', 'proposals.php'],
    'reviews'     => ['Reviews',     'reviews.php'],
    'staff'       => ['Staff',       'adminStaff.php'],
    'profile'     => ['My Profile',  'profile.php'],
    'logout'      => ['Logout',      'logout.php'],
];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        <?= htmlspecialchars($pageTitle ?? 'Admin', ENT_QUOTES, 'UTF-8') ?>
        | AI TASKSPACE Admin
    </title>

    <link rel="stylesheet" href="assets/style.css">

</head>

<body>

<aside class="sidebar">

    <div class="logo">
    <span class="logo-ai">AI</span>
    <span class="logo-taskspace">TASKSPACE</span>
    </div>

    <nav>

        <?php foreach ($nav as $key => [$label, $href]): ?>

            <a
                href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
                class="<?= ($active ?? '') === $key ? 'active' : '' ?>"
                <?= $key === 'logout' ? "onclick=\"return confirm('Are you sure you want to logout?');\"" : '' ?>
            >
                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
            </a>

        <?php endforeach; ?>

    </nav>

</aside>


<main class="main">

    <div class="topbar">

        <div>

            <h1>
                <?= htmlspecialchars($pageTitle ?? '', ENT_QUOTES, 'UTF-8') ?>
            </h1>

            <p class="subtitle">
                <?= htmlspecialchars($pageSubtitle ?? '', ENT_QUOTES, 'UTF-8') ?>
            </p>

        </div>

        <div class="welcome">

            Welcome,

            <strong>
                <?= htmlspecialchars($adminName ?? 'Admin', ENT_QUOTES, 'UTF-8') ?>
            </strong>

            <span class="role">Admin</span>

        </div>

    </div>


    <?php if (!empty($flash)): ?>

        <div class="alert <?= htmlspecialchars($flash[0], ENT_QUOTES, 'UTF-8') ?>">

            <?= htmlspecialchars($flash[1], ENT_QUOTES, 'UTF-8') ?>

        </div>

    <?php endif; ?>
