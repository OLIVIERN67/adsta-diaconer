<?php
session_start();
require_once '../includes/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }

try {
    $member_count   = $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
    $group_count    = $pdo->query("SELECT COUNT(*) FROM groups")->fetchColumn();
    $transfer_count = $pdo->query("SELECT COUNT(*) FROM transfer_logs")->fetchColumn();
    $user_count     = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $coordinators   = $pdo->query("SELECT * FROM coordinators ORDER BY id ASC")->fetchAll();
    $recent_transfers = $pdo->query("
        SELECT t.*, m.lastname, m.firstname, g1.name as from_group, g2.name as to_group
        FROM transfer_logs t JOIN members m ON t.member_id=m.id
        JOIN groups g1 ON t.from_group_id=g1.id JOIN groups g2 ON t.to_group_id=g2.id
        ORDER BY t.transfer_date DESC LIMIT 5
    ")->fetchAll();
    $group_leaders = $pdo->query("
        SELECT g.name as group_name, m.lastname, m.firstname, m.phone_number, m.profile_image
        FROM member_group mg JOIN members m ON mg.member_id=m.id JOIN groups g ON mg.group_id=g.id
        WHERE mg.role='Leader' ORDER BY g.name ASC
    ")->fetchAll();
} catch (PDOException $e) { die("Database Error: " . $e->getMessage()); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diaconer - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="partials/mms.css">
</head>
<body>
<?php include 'partials/nav.php'; ?>
<div class="mms-layout">
<?php include 'partials/sidebar.php'; ?>
<main class="mms-main">

    <!-- Coordinator Banner -->
    <div class="mms-banner mb-5">
        <p style="font-size:.65rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.5);margin-bottom:.75rem;position:relative;z-index:1">System Coordinators</p>
        <div class="mms-banner-coordinators">
            <?php foreach ($coordinators as $c): ?>
            <div class="mms-banner-coord">
                <div class="mms-banner-coord-avatar"><?php echo strtoupper(substr($c['name'],0,1)); ?></div>
                <div>
                    <p class="mms-banner-coord-name"><?php echo htmlspecialchars($c['name']); ?></p>
                    <?php if ($c['phone']): ?>
                    <a href="tel:<?php echo $c['phone']; ?>" class="mms-banner-coord-phone">📞 <?php echo htmlspecialchars($c['phone']); ?></a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Stats -->
    <div class="mms-stat-grid">
        <div class="mms-stat" style="--stat-color:#2563eb;animation-delay:.05s">
            <p class="stat-label">Total Members</p>
            <p class="stat-value"><?php echo $member_count; ?></p>
            <p class="stat-sub">registered</p>
        </div>
        <div class="mms-stat" style="--stat-color:#16a34a;animation-delay:.1s">
            <p class="stat-label">Total Groups</p>
            <p class="stat-value"><?php echo $group_count; ?></p>
            <p class="stat-sub">active groups</p>
        </div>
        <div class="mms-stat" style="--stat-color:#f59e0b;animation-delay:.15s">
            <p class="stat-label">Transfers</p>
            <p class="stat-value"><?php echo $transfer_count; ?></p>
            <p class="stat-sub">total transfers</p>
        </div>
        <div class="mms-stat" style="--stat-color:#8b5cf6;animation-delay:.2s">
            <p class="stat-label">System Users</p>
            <p class="stat-value"><?php echo $user_count; ?></p>
            <p class="stat-sub">admin accounts</p>
        </div>
    </div>

    <!-- Two column cards -->
    <div class="dash-two-col">
        <!-- Group Leaders -->
        <div class="mms-card" style="animation-delay:.2s">
            <div class="mms-card-header"><span class="mms-card-title">🏅 Group Leaders</span></div>
            <div class="mms-card-body" style="padding-top:.9rem">
                <div style="display:flex;flex-direction:column;gap:.4rem">
                    <?php foreach ($group_leaders as $l): ?>
                    <div style="display:flex;align-items:center;gap:.7rem;padding:.55rem .65rem;border-radius:9px;transition:background .18s"
                         onmouseover="this.style.background='#eff6ff'" onmouseout="this.style.background='transparent'">
                        <?php if ($l['profile_image'] && file_exists(__DIR__.'/../uploads/members/'.$l['profile_image'])): ?>
                            <img src="../uploads/members/<?php echo htmlspecialchars($l['profile_image']); ?>"
                                 class="mms-avatar ring-leader" style="width:36px;height:36px">
                        <?php else: ?>
                            <div class="mms-avatar-initial ring-leader" style="width:36px;height:36px;background:#fef3c7;color:#92400e;font-size:.85rem">
                                <?php echo strtoupper(substr($l['lastname'],0,1)); ?>
                            </div>
                        <?php endif; ?>
                        <div style="flex:1;min-width:0">
                            <p style="font-weight:600;font-size:.83rem;color:#1e293b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                                <?php echo htmlspecialchars($l['lastname'].' '.$l['firstname']); ?>
                            </p>
                            <p style="font-size:.72rem;color:#94a3b8">
                                <?php echo htmlspecialchars($l['group_name']); ?> &mdash; <span style="color:#d97706;font-weight:600">⭐ Leader</span>
                            </p>
                        </div>
                        <?php if ($l['phone_number']): ?>
                        <span style="font-size:.72rem;color:#94a3b8;white-space:nowrap;flex-shrink:0"><?php echo htmlspecialchars($l['phone_number']); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($group_leaders)): ?>
                    <p style="color:#94a3b8;font-size:.875rem;text-align:center;padding:1.5rem 0;font-style:italic">No leaders assigned yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Transfers -->
        <div class="mms-card" style="animation-delay:.25s">
            <div class="mms-card-header"><span class="mms-card-title">🔄 Recent Transfers</span></div>
            <div class="mms-table-wrap">
                <table class="mms-table">
                    <thead><tr><th>Member</th><th>From → To</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php foreach ($recent_transfers as $t): ?>
                        <tr>
                            <td style="font-weight:500;white-space:nowrap"><?php echo htmlspecialchars($t['lastname'].' '.$t['firstname']); ?></td>
                            <td style="white-space:nowrap">
                                <span class="mms-badge badge-red"><?php echo htmlspecialchars($t['from_group']); ?></span>
                                <span style="color:#94a3b8;margin:0 .2rem">→</span>
                                <span class="mms-badge badge-green"><?php echo htmlspecialchars($t['to_group']); ?></span>
                            </td>
                            <td style="color:#94a3b8;font-size:.78rem;white-space:nowrap"><?php echo substr($t['transfer_date'],0,10); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recent_transfers)): ?>
                        <tr><td colspan="3" style="text-align:center;padding:2rem;color:#94a3b8;font-style:italic">No transfers yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</main>
</div>
<?php include 'partials/footer.php'; ?>
</body></html>
