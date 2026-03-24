<?php
$current = basename($_SERVER['PHP_SELF']);
function nav_link($href, $label, $current) {
    $file   = basename($href);
    $active = ($current === $file) ? 'active' : '';
    echo "<li><a href=\"$href\" class=\"$active\">$label</a></li>";
}
?>
<aside class="mms-sidebar">
<div class="mms-sidebar-inner">
    <p class="sidebar-section-label">Navigation</p>
    <ul class="mms-sidebar-nav">
        <?php nav_link('dashboard.php',        '🏠 Home',        $current); ?>
        <?php nav_link('members.php',          '👥 Manage Members',   $current); ?>
        <?php nav_link('groups.php',           '📂 Manage Groups',    $current); ?>
        <?php nav_link('members_by_group.php', '🗂️ Members by Group', $current); ?>
        <?php nav_link('transfer.php',         '🔄 Move Member',  $current); ?>
        <?php nav_link('users.php',            '🔐 Manage Users',     $current); ?>
    </ul>
</div>
</aside>
