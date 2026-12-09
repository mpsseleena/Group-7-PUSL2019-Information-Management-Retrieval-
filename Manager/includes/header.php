
<?php

$nav = [
    'dashboard'   => ['Dashboard', 'dashboard.php'],
    'projects'    => ['Projects', 'projects.php'],
    'assignments' => ['Assignments', 'assignments.php'],
    'payments'    => ['Payments', 'payments.php'],
    'complaints'  => ['Complaints', 'complaints.php'],
    'reviews'     => ['Reviews', 'reviews.php'],
    'reports'     => ['Reports', 'reports.php'],
    'profile'     => ['My Profile', 'profile.php'],
    'logout'      => ['Logout', 'logout.php'],
];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        <?= htmlspecialchars($pageTitle ?? 'Manager', ENT_QUOTES, 'UTF-8') ?>
        | AI TASKSPACE Manager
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

        <?php foreach ($nav as $key => $item): ?>

            <?php
            $label = $item[0];
            $href = $item[1];
            ?>

            <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
               class="<?= ($active ?? '') === $key ? 'active' : '' ?>"
               <?= $key === 'logout' ? "onclick=\"return confirm('Are you sure you want to logout?');\"" : '' ?>>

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
                <?= htmlspecialchars($managerName ?? 'Manager', ENT_QUOTES, 'UTF-8') ?>
            </strong>

            <span class="role">Manager</span>

        </div>

    </div>

    <?php if (!empty($flash)): ?>

        <div class="alert <?= htmlspecialchars($flash[0], ENT_QUOTES, 'UTF-8') ?>">

            <?= htmlspecialchars($flash[1], ENT_QUOTES, 'UTF-8') ?>

        </div>

    <?php endif; ?>
