<?php

function getAppNavItems(): array
{
    return [
        ['section' => 'Overview'],
        ['page' => 'dashboard', 'href' => 'index.php', 'icon' => 'layout-dashboard', 'label' => 'Hub'],
        ['section' => 'Work'],
        ['page' => 'calendar', 'href' => 'plan.php', 'icon' => 'calendar-days', 'label' => 'Plan'],
        ['page' => 'clusters', 'href' => 'clusters.php', 'icon' => 'layers', 'label' => 'Clusters'],
        ['page' => 'whiteboards', 'href' => 'whiteboards.php', 'icon' => 'presentation', 'label' => 'Whiteboards'],
        ['page' => 'discussions', 'href' => 'discussions.php', 'icon' => 'messages-square', 'label' => 'Discussions'],
        ['section' => 'Finance'],
        ['page' => 'transactions', 'href' => 'transactions.php', 'icon' => 'list', 'label' => 'Transactions'],
        ['page' => 'add', 'href' => 'add-transaction.php', 'icon' => 'plus-circle', 'label' => 'Add Transaction'],
        ['page' => 'reports', 'href' => 'reports.php', 'icon' => 'bar-chart-3', 'label' => 'Reports'],
    ];
}

function getMobileNavItems(): array
{
    return [
        ['page' => 'dashboard', 'href' => 'index.php', 'icon' => 'layout-dashboard', 'label' => 'Hub'],
        ['page' => 'calendar', 'href' => 'plan.php', 'icon' => 'calendar-days', 'label' => 'Plan'],
        ['page' => 'whiteboards', 'href' => 'whiteboards.php', 'icon' => 'presentation', 'label' => 'Ideas'],
        ['page' => 'menu', 'href' => '#', 'icon' => 'menu', 'label' => 'Menu', 'action' => 'toggleSidebar()'],
    ];
}

function isNavItemActive(string $currentPage, array $item): bool
{
    if (empty($item['page'])) {
        return false;
    }

    if ($item['page'] === $currentPage) {
        return true;
    }

    $groups = [
        'cluster' => 'clusters',
        'work' => 'calendar',
        'work-item' => 'calendar',
        'whiteboard' => 'whiteboards',
    ];

    return ($groups[$currentPage] ?? null) === $item['page'];
}
