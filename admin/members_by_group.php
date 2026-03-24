<?php
session_start();
require_once '../includes/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }

// Fetch all groups with member count
$groups = $pdo->query("
    SELECT g.*, COUNT(mg.member_id) as member_count
    FROM groups g
    LEFT JOIN member_group mg ON g.id = mg.group_id
    GROUP BY g.id ORDER BY g.name ASC
")->fetchAll();

// Fetch all members organized by group
$members_raw = $pdo->query("
    SELECT m.*, mg.group_id, mg.role as group_role, g.name as group_name
    FROM members m
    JOIN member_group mg ON m.id = mg.member_id
    JOIN groups g ON mg.group_id = g.id
    ORDER BY mg.role DESC, m.lastname ASC
")->fetchAll();

$members_by_group = [];
foreach ($members_raw as $m) {
    $members_by_group[$m['group_id']][] = $m;
}

// Summary stats
$total_members = count($members_raw);
$total_groups  = count($groups);
$total_leaders = count(array_filter($members_raw, function($m) { return $m['group_role'] === 'Leader'; }));
$total_active  = count(array_filter($members_raw, function($m) { return $m['status'] === 'Active'; }));

$status_config = [
    'Active'        => ['color' => '#22c55e', 'bg' => '#f0fdf4'],
    'Absent'        => ['color' => '#f59e0b', 'bg' => '#fffbeb'],
    'Transferred'   => ['color' => '#3b82f6', 'bg' => '#eff6ff'],
    'Not Available' => ['color' => '#ef4444', 'bg' => '#fef2f2'],
];

$group_colors = [
    '#1d4ed8',
    '#0369a1',
    '#0f766e',
    '#6d28d9',
    '#be185d',
    '#b45309',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Members by Group — MMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="partials/mms.css">
    <style>
        /* ── Page header ── */
        .mbg-page-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .mbg-page-title {
            font-family: 'DM Serif Display', serif;
            font-size: 1.75rem;
            color: var(--gray-800);
            line-height: 1.1;
        }
        .mbg-page-subtitle {
            font-size: .85rem;
            color: var(--gray-400);
            margin-top: .2rem;
        }

        /* ── Group tab strip ── */
        .mbg-tab-strip {
            display: flex;
            gap: .4rem;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
        }
        .mbg-tab {
            display: flex;
            align-items: center;
            gap: .4rem;
            padding: .5rem 1rem;
            border-radius: 999px;
            font-size: .8rem;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            border: 2px solid transparent;
            cursor: pointer;
            background: white;
            color: var(--gray-600);
            border-color: var(--gray-200);
            transition: all 180ms cubic-bezier(.4,0,.2,1);
            white-space: nowrap;
        }
        .mbg-tab:hover {
            border-color: var(--tab-color);
            color: var(--tab-color);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,.08);
        }
        .mbg-tab.active {
            background: var(--tab-color);
            border-color: var(--tab-color);
            color: white;
            box-shadow: 0 4px 16px rgba(0,0,0,.15);
        }
        .mbg-tab .tab-count {
            background: rgba(255,255,255,.25);
            padding: .1rem .45rem;
            border-radius: 999px;
            font-size: .68rem;
            font-weight: 700;
        }
        .mbg-tab:not(.active) .tab-count {
            background: var(--gray-100);
            color: var(--gray-500);
        }

        /* ── Group panel ── */
        .mbg-panel {
            display: none;
            animation: mbgFadeSlide .35s cubic-bezier(.4,0,.2,1) both;
        }
        .mbg-panel.active { display: block; }

        @keyframes mbgFadeSlide {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── Group panel header card ── */
        .mbg-panel-header {
            background: white;
            border-radius: 14px 14px 0 0;
            border-left: 5px solid var(--group-color);
            padding: 1.1rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
            box-shadow: 0 1px 4px rgba(0,0,0,.05);
        }
        .mbg-panel-dot {
            width: 11px; height: 11px;
            border-radius: 50%;
            background: var(--group-color);
            flex-shrink: 0;
        }
        .mbg-panel-info { flex: 1; min-width: 100px; }
        .mbg-panel-name {
            font-family: 'DM Serif Display', serif;
            font-size: 1.2rem;
            color: var(--gray-800);
        }
        .mbg-panel-desc { font-size: .78rem; color: var(--gray-400); margin-top: .1rem; }
        .mbg-panel-badge {
            background: var(--group-color);
            color: white;
            font-size: .7rem;
            font-weight: 700;
            padding: .25rem .8rem;
            border-radius: 999px;
            flex-shrink: 0;
        }

        /* ── Search row inside panel ── */
        .mbg-panel-search {
            background: white;
            border-top: 1px solid var(--gray-100);
            padding: .85rem 1.5rem;
            display: flex;
            align-items: center;
            gap: .65rem;
            flex-wrap: wrap;
        }
        .mbg-panel-search-wrap { position: relative; flex: 1; min-width: 180px; }
        .mbg-panel-search-wrap svg {
            position: absolute; left: .8rem; top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400); pointer-events: none;
            transition: color 180ms ease;
        }
        .mbg-panel-search-wrap:focus-within svg { color: var(--blue-500); }
        .mbg-panel-search-input {
            width: 100%;
            border: 1.5px solid var(--gray-200);
            background: var(--gray-50);
            padding: .55rem .9rem .55rem 2.3rem;
            border-radius: 999px;
            font-size: .82rem;
            font-family: 'DM Sans', sans-serif;
            color: var(--gray-800);
            outline: none;
            transition: border-color 180ms, box-shadow 180ms, background 180ms;
        }
        .mbg-panel-search-input:focus {
            border-color: var(--blue-500);
            box-shadow: 0 0 0 3px rgba(59,130,246,.1);
            background: white;
        }
        .mbg-status-filter-btn {
            padding: .38rem .75rem;
            border-radius: 999px;
            border: 1.5px solid var(--gray-200);
            background: white;
            font-size: .73rem;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            color: var(--gray-600);
            cursor: pointer;
            transition: all 180ms ease;
            white-space: nowrap;
        }
        .mbg-status-filter-btn:hover { border-color: var(--blue-600); color: var(--blue-800); }
        .mbg-status-filter-btn.active { background: var(--blue-600); border-color: var(--blue-600); color: white; }

        /* ── Member grid ── */
        .mbg-member-grid-panel {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
            gap: 1px;
            background: var(--gray-100);
            border-radius: 0 0 14px 14px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,.06);
        }
        .mbg-member-card-panel {
            background: white;
            padding: 1.2rem 1rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: .5rem;
            transition: background 180ms ease;
            cursor: default;
        }
        .mbg-member-card-panel:hover { background: var(--blue-50); }
        .mbg-member-card-panel.is-leader { background: #fffdf0; }
        .mbg-member-card-panel.is-leader:hover { background: #fff8d6; }
        .mbg-member-card-panel.hidden-card { display: none; }

        /* avatar */
        .mbg-av-wrap { position: relative; width: 58px; height: 58px; }
        .mbg-av-img {
            width: 58px; height: 58px;
            border-radius: 50%; object-fit: cover;
            border: 2.5px solid var(--group-color);
            transition: transform 180ms, box-shadow 180ms;
        }
        .mbg-av-img:hover { transform: scale(1.07); box-shadow: 0 4px 12px rgba(0,0,0,.15); }
        .mbg-av-init {
            width: 58px; height: 58px;
            border-radius: 50%;
            display: grid; place-items: center;
            font-family: 'DM Serif Display', serif;
            font-size: 1.35rem;
            color: var(--group-color);
            background: color-mix(in srgb, var(--group-color) 10%, white);
            border: 2.5px solid var(--group-color);
            transition: transform 180ms;
        }
        .mbg-av-init:hover { transform: scale(1.07); }
        .mbg-crown {
            position: absolute; top: -5px; right: -4px;
            font-size: .85rem;
            filter: drop-shadow(0 1px 2px rgba(0,0,0,.2));
        }

        .mbg-card-name { font-weight: 600; font-size: .82rem; color: var(--gray-800); line-height: 1.2; }
        .mbg-card-phone { font-size: .72rem; color: var(--gray-400); }
        .mbg-card-role {
            font-size: .63rem; font-weight: 700;
            letter-spacing: .06em; text-transform: uppercase;
            padding: .18rem .55rem; border-radius: 999px;
        }
        .mbg-card-role.leader { background: #fef3c7; color: #92400e; }
        .mbg-card-role.member { background: var(--gray-100); color: var(--gray-500); }
        .mbg-card-status {
            font-size: .68rem; font-weight: 500;
            padding: .16rem .5rem; border-radius: 999px;
            display: inline-flex; align-items: center; gap: .3rem;
        }
        .mbg-card-status-dot { width: 6px; height: 6px; border-radius: 50%; }

        .mbg-empty-panel {
            background: white;
            border-radius: 0 0 14px 14px;
            padding: 3rem;
            text-align: center;
            color: var(--gray-400);
            font-size: .9rem;
            font-style: italic;
            box-shadow: 0 2px 8px rgba(0,0,0,.06);
        }

        /* ── Navigation bar ── */
        .mbg-nav-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 1.25rem;
            padding: .9rem 1.25rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 6px rgba(0,0,0,.05);
            flex-wrap: wrap;
            gap: .75rem;
        }
        .mbg-nav-btn {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            padding: .55rem 1.25rem;
            border-radius: 10px;
            border: 1.5px solid var(--gray-200);
            background: white;
            font-size: .85rem;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            color: var(--gray-600);
            cursor: pointer;
            transition: all 180ms ease;
            text-decoration: none;
        }
        .mbg-nav-btn:hover:not(:disabled) {
            border-color: var(--blue-600);
            color: var(--blue-700);
            background: var(--blue-50);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(37,99,235,.12);
        }
        .mbg-nav-btn:disabled {
            opacity: .35;
            cursor: not-allowed;
        }
        .mbg-nav-btn.next-btn {
            background: var(--blue-600);
            border-color: var(--blue-600);
            color: white;
            box-shadow: 0 2px 8px rgba(37,99,235,.25);
        }
        .mbg-nav-btn.next-btn:hover:not(:disabled) {
            background: var(--blue-700);
            border-color: var(--blue-700);
            box-shadow: 0 6px 18px rgba(37,99,235,.35);
            color: white;
        }
        .mbg-nav-center {
            display: flex;
            align-items: center;
            gap: .5rem;
            flex-wrap: wrap;
            justify-content: center;
        }
        .mbg-nav-indicator {
            display: flex;
            gap: .35rem;
            align-items: center;
        }
        .mbg-nav-dot {
            width: 8px; height: 8px;
            border-radius: 50%;
            background: var(--gray-200);
            cursor: pointer;
            transition: all 180ms ease;
        }
        .mbg-nav-dot.active {
            background: var(--blue-600);
            transform: scale(1.35);
        }
        .mbg-nav-dot:hover { background: var(--blue-400); }
        .mbg-nav-label {
            font-size: .8rem;
            color: var(--gray-400);
            font-weight: 500;
        }

        /* ── No results msg ── */
        .mbg-no-results {
            display: none;
            text-align: center;
            padding: 2rem;
            color: var(--gray-400);
            font-size: .875rem;
            font-style: italic;
            background: var(--gray-50);
            border-radius: 0 0 14px 14px;
        }

        /* ── Download button ── */
        .mbg-download-btn {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .42rem 1rem;
            border-radius: 8px;
            border: 1.5px solid var(--group-color, #1d4ed8);
            background: white;
            color: var(--group-color, #1d4ed8);
            font-size: .78rem;
            font-weight: 700;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            flex-shrink: 0;
            transition: all 180ms ease;
        }
        .mbg-download-btn:hover {
            background: var(--group-color, #1d4ed8);
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(0,0,0,.15);
        }
        .mbg-download-btn.loading {
            opacity: .6;
            cursor: wait;
        }

        /* ── Hidden printable card ── */
        .mbg-print-card {
            position: fixed;
            left: -9999px;
            top: 0;
            width: 1000px;
            background: white;
            font-family: 'DM Sans', sans-serif;
        }
        .pcard-header {
            background: linear-gradient(135deg, #0f2444 0%, #1d4ed8 100%);
            padding: 28px 36px 22px;
            color: white;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .pcard-header::before {
            content: '';
            position: absolute;
            top: -40px; right: -40px;
            width: 200px; height: 200px;
            background: rgba(255,255,255,.06);
            border-radius: 50%;
        }
        .pcard-header::after {
            content: '';
            position: absolute;
            bottom: -60px; left: 20px;
            width: 160px; height: 160px;
            background: rgba(255,255,255,.04);
            border-radius: 50%;
        }
        .pcard-church {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .2em;
            text-transform: uppercase;
            color: rgba(255,255,255,.6);
            margin-bottom: 6px;
            position: relative;
            z-index: 1;
        }
        .pcard-church-name {
            font-family: 'DM Serif Display', serif;
            font-size: 32px;
            font-weight: 400;
            color: white;
            letter-spacing: .02em;
            margin-bottom: 4px;
            position: relative;
            z-index: 1;
        }
        .pcard-church-sub {
            font-size: 12px;
            color: rgba(255,255,255,.5);
            margin-bottom: 16px;
            position: relative;
            z-index: 1;
        }
        .pcard-divider {
            width: 48px; height: 2px;
            background: rgba(255,255,255,.3);
            margin: 0 auto 16px;
            border-radius: 1px;
            position: relative;
            z-index: 1;
        }
        .pcard-group-pill {
            display: inline-block;
            padding: 6px 20px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: .05em;
            text-transform: uppercase;
            position: relative;
            z-index: 1;
        }
        .pcard-group-title {
            font-family: 'DM Serif Display', serif;
            font-size: 22px;
            color: white;
            margin-top: 8px;
            position: relative;
            z-index: 1;
        }
        .pcard-group-desc {
            font-size: 12px;
            color: rgba(255,255,255,.5);
            margin-top: 3px;
            position: relative;
            z-index: 1;
        }

        /* Leaders section */
        .pcard-leaders {
            background: #fffbeb;
            border-bottom: 2px solid #fde68a;
            padding: 14px 36px;
        }
        .pcard-leaders-title {
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .15em;
            text-transform: uppercase;
            color: #92400e;
            margin-bottom: 10px;
        }
        .pcard-leaders-list {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
        }
        .pcard-leader-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .pcard-leader-avatar {
            width: 38px; height: 38px;
            border-radius: 50%;
            background: #fde68a;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'DM Serif Display', serif;
            font-size: 16px;
            color: #92400e;
            border: 2px solid #f59e0b;
            flex-shrink: 0;
            font-weight: 400;
        }
        .pcard-leader-name {
            font-weight: 700;
            font-size: 12px;
            color: #1e293b;
        }
        .pcard-leader-phone {
            font-size: 11px;
            color: #64748b;
            margin-top: 1px;
        }

        /* Members grid */
        .pcard-members-header {
            padding: 12px 36px 8px;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .15em;
            text-transform: uppercase;
            color: #64748b;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .pcard-members-grid {
            padding: 16px 36px 20px;
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 12px;
        }
        .pcard-member-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            text-align: center;
            gap: 6px;
            padding: 12px 8px 10px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .pcard-member-avatar {
            width: 44px; height: 44px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'DM Serif Display', serif;
            font-size: 18px;
            font-weight: 400;
            flex-shrink: 0;
        }
        .pcard-member-info {
            width: 100%;
        }
        .pcard-member-name {
            font-size: 11px;
            font-weight: 700;
            color: #1e293b;
            text-align: center;
            line-height: 1.3;
            word-break: break-word;
            white-space: normal;
        }
        .pcard-member-status {
            font-size: 9px;
            font-weight: 600;
            margin-top: 3px;
            text-align: center;
        }

        /* Footer */
        .pcard-footer {
            background: #0f2444;
            padding: 14px 36px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }
        .pcard-footer-brand {
            font-family: 'DM Serif Display', serif;
            font-size: 13px;
            color: white;
        }
        .pcard-footer-coords {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }
        .pcard-footer-coord {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .pcard-footer-coord-tag {
            background: rgba(255,255,255,.15);
            color: rgba(255,255,255,.7);
            font-size: 8px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            padding: 2px 6px;
            border-radius: 999px;
        }
        .pcard-footer-coord-name {
            font-size: 11px;
            font-weight: 600;
            color: white;
        }
        .pcard-footer-coord-phone {
            font-size: 10px;
            color: rgba(255,255,255,.5);
        }
        .pcard-footer-date {
            font-size: 10px;
            color: rgba(255,255,255,.4);
            text-align: right;
        }
        @media (max-width: 640px) {
            .mbg-page-title { font-size: 1.4rem; }
            .mbg-tab { padding: .4rem .75rem; font-size: .75rem; }
            .mbg-panel-header { padding: .9rem 1rem; }
            .mbg-panel-name { font-size: 1rem; }
            .mbg-member-grid-panel { grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); }
            .mbg-nav-bar { padding: .75rem 1rem; }
            .mbg-nav-btn { padding: .45rem .9rem; font-size: .78rem; }
        }
        @media (max-width: 400px) {
            .mbg-member-grid-panel { grid-template-columns: repeat(2, 1fr); }
            .mbg-tab .tab-count { display: none; }
        }
    </style>
</head>
<body>

<?php include 'partials/nav.php'; ?>

<div class="mms-layout">
<?php include 'partials/sidebar.php'; ?>

<main class="mms-main">

    <!-- Page Header -->
    <div class="mbg-page-header">
        <div>
            <h1 class="mbg-page-title">Members by Group</h1>
            <p class="mbg-page-subtitle">Browse each group and their assigned members</p>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="mbg-summary-grid" style="margin-bottom:1.5rem">
        <div class="mms-stat" style="--stat-color:#1d4ed8;animation-delay:.05s">
            <p class="stat-label">Total Groups</p>
            <p class="stat-value"><?php echo $total_groups; ?></p>
            <p class="stat-sub">active groups</p>
        </div>
        <div class="mms-stat" style="--stat-color:#0369a1;animation-delay:.1s">
            <p class="stat-label">Total Members</p>
            <p class="stat-value"><?php echo $total_members; ?></p>
            <p class="stat-sub">across all groups</p>
        </div>
        <div class="mms-stat" style="--stat-color:#f59e0b;animation-delay:.15s">
            <p class="stat-label">Leaders</p>
            <p class="stat-value"><?php echo $total_leaders; ?></p>
            <p class="stat-sub">group leaders</p>
        </div>
        <div class="mms-stat" style="--stat-color:#22c55e;animation-delay:.2s">
            <p class="stat-label">Active</p>
            <p class="stat-value"><?php echo $total_active; ?></p>
            <p class="stat-sub">active members</p>
        </div>
    </div>

    <!-- Group Tab Strip -->
    <div class="mbg-tab-strip" id="tabStrip">
        <?php foreach ($groups as $gi => $group):
            $color = $group_colors[$gi % count($group_colors)];
            $mcount = count($members_by_group[$group['id']] ?? []);
        ?>
        <button class="mbg-tab <?php echo $gi === 0 ? 'active' : ''; ?>"
                style="--tab-color: <?php echo $color; ?>"
                data-panel="panel-<?php echo $group['id']; ?>"
                data-index="<?php echo $gi; ?>"
                onclick="switchPanel(<?php echo $gi; ?>)">
            <?php echo htmlspecialchars($group['name']); ?>
            <span class="tab-count"><?php echo $mcount; ?></span>
        </button>
        <?php endforeach; ?>
    </div>

    <!-- Group Panels (one per group) -->
    <?php foreach ($groups as $gi => $group):
        $color   = $group_colors[$gi % count($group_colors)];
        $members = $members_by_group[$group['id']] ?? [];
    ?>
    <div class="mbg-panel <?php echo $gi === 0 ? 'active' : ''; ?>"
         id="panel-<?php echo $group['id']; ?>"
         data-index="<?php echo $gi; ?>"
         data-color="<?php echo $color; ?>">

        <!-- Panel header -->
        <div class="mbg-panel-header" style="--group-color:<?php echo $color; ?>">
            <div class="mbg-panel-dot"></div>
            <div class="mbg-panel-info">
                <div class="mbg-panel-name"><?php echo htmlspecialchars($group['name']); ?></div>
                <?php if ($group['description']): ?>
                <div class="mbg-panel-desc"><?php echo htmlspecialchars($group['description']); ?></div>
                <?php endif; ?>
            </div>
            <span class="mbg-panel-badge"><?php echo count($members); ?> member<?php echo count($members) !== 1 ? 's' : ''; ?></span>
            <button class="mbg-download-btn" onclick="downloadGroupCard(<?php echo $group['id']; ?>)" title="Download as JPG">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                Download JPG
            </button>
        </div>

        <!-- Panel search + filter -->
        <div class="mbg-panel-search">
            <div class="mbg-panel-search-wrap">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                </svg>
                <input type="text" class="mbg-panel-search-input panel-search"
                       placeholder="Search in <?php echo htmlspecialchars($group['name']); ?>…"
                       oninput="filterPanel(this)">
            </div>
            <button class="mbg-status-filter-btn active" data-status="all" onclick="setStatusFilter(this)">All</button>
            <button class="mbg-status-filter-btn" data-status="Active" onclick="setStatusFilter(this)">Active</button>
            <button class="mbg-status-filter-btn" data-status="Absent" onclick="setStatusFilter(this)">Absent</button>
            <button class="mbg-status-filter-btn" data-status="Transferred" onclick="setStatusFilter(this)">Transferred</button>
            <button class="mbg-status-filter-btn" data-status="Not Available" onclick="setStatusFilter(this)">N/A</button>
        </div>

        <!-- Member cards grid -->
        <?php if (empty($members)): ?>
        <div class="mbg-empty-panel">No members assigned to this group yet.</div>
        <?php else: ?>
        <div class="mbg-member-grid-panel" style="--group-color:<?php echo $color; ?>">
            <?php foreach ($members as $m):
                $isLeader = $m['group_role'] === 'Leader';
                $sc       = $status_config[$m['status']] ?? ['color'=>'#94a3b8','bg'=>'#f1f5f9'];
                $initial  = strtoupper(substr($m['lastname'], 0, 1));
                $fullname = trim($m['lastname'] . ' ' . ($m['firstname'] ?? ''));
            ?>
            <div class="mbg-member-card-panel <?php echo $isLeader ? 'is-leader' : ''; ?>"
                 data-name="<?php echo strtolower(htmlspecialchars($fullname)); ?>"
                 data-phone="<?php echo htmlspecialchars($m['phone_number'] ?? ''); ?>"
                 data-status="<?php echo htmlspecialchars($m['status']); ?>">

                <div class="mbg-av-wrap">
                    <?php if (!empty($m['profile_image']) && file_exists(__DIR__.'/../uploads/members/'.$m['profile_image'])): ?>
                        <img src="../uploads/members/<?php echo htmlspecialchars($m['profile_image']); ?>"
                             class="mbg-av-img" alt="<?php echo htmlspecialchars($fullname); ?>">
                    <?php else: ?>
                        <div class="mbg-av-init"><?php echo $initial; ?></div>
                    <?php endif; ?>
                    <?php if ($isLeader): ?><span class="mbg-crown">👑</span><?php endif; ?>
                </div>

                <div>
                    <div class="mbg-card-name"><?php echo htmlspecialchars($fullname); ?></div>
                    <?php if (!empty($m['phone_number'])): ?>
                    <div class="mbg-card-phone"><?php echo htmlspecialchars($m['phone_number']); ?></div>
                    <?php endif; ?>
                </div>

                <span class="mbg-card-role <?php echo $isLeader ? 'leader' : 'member'; ?>">
                    <?php echo $isLeader ? '⭐ Leader' : 'Member'; ?>
                </span>

                <span class="mbg-card-status" style="background:<?php echo $sc['bg']; ?>;color:<?php echo $sc['color']; ?>">
                    <span class="mbg-card-status-dot" style="background:<?php echo $sc['color']; ?>"></span>
                    <?php echo $m['status']; ?>
                </span>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="mbg-no-results" id="no-results-<?php echo $group['id']; ?>">No members match your search.</div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <!-- Prev / Next Navigation Bar -->
    <div class="mbg-nav-bar" id="navBar">
        <button class="mbg-nav-btn" id="prevBtn" onclick="navigate(-1)" disabled>
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            Previous
        </button>

        <div class="mbg-nav-center">
            <div class="mbg-nav-indicator" id="navDots"></div>
            <span class="mbg-nav-label" id="navLabel"></span>
        </div>

        <button class="mbg-nav-btn next-btn" id="nextBtn" onclick="navigate(1)">
            Next
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </button>
    </div>

</main>
</div>

<?php include 'partials/footer.php'; ?>

<!-- ══════════════════════════════════════════════
     HIDDEN PRINTABLE CARDS (one per group)
══════════════════════════════════════════════ -->
<?php
// Fetch coordinators for footer
$coordinators = $pdo->query("SELECT * FROM coordinators ORDER BY id ASC")->fetchAll();
?>

<?php foreach ($groups as $gi => $group):
    $color   = $group_colors[$gi % count($group_colors)];
    $members = $members_by_group[$group['id']] ?? [];
    $leaders = array_filter($members, function($m){ return $m['group_role'] === 'Leader'; });
    $regular = array_filter($members, function($m){ return $m['group_role'] !== 'Leader'; });

    // Light tint of group color for member avatars
    $status_labels = [
        'Active'        => ['color'=>'#166534','bg'=>'#dcfce7'],
        'Absent'        => ['color'=>'#92400e','bg'=>'#fef3c7'],
        'Transferred'   => ['color'=>'#1e40af','bg'=>'#dbeafe'],
        'Not Available' => ['color'=>'#991b1b','bg'=>'#fee2e2'],
    ];
?>
<div class="mbg-print-card" id="printcard-<?php echo $group['id']; ?>">

    <!-- ── Header ── -->
    <div class="pcard-header">
        <div class="pcard-church">ADSTA — Diaconie</div>
        <div class="pcard-church-name">ADSTA</div>
        <div class="pcard-church-sub">Association des Diacres & Travailleurs Sociaux ADSTA</div>
        <div class="pcard-divider"></div>
        <div class="pcard-group-pill" style="background:rgba(255,255,255,.15);color:white;border:1.5px solid rgba(255,255,255,.3)">
            GROUP MEMBERS DIRECTORY
        </div>
        <div class="pcard-group-title"><?php echo htmlspecialchars($group['name']); ?></div>
        <?php if ($group['description']): ?>
        <div class="pcard-group-desc"><?php echo htmlspecialchars($group['description']); ?></div>
        <?php endif; ?>
    </div>

    <!-- ── Leaders ── -->
    <?php if (!empty($leaders)): ?>
    <div class="pcard-leaders">
        <div class="pcard-leaders-title">👑 Group Leader<?php echo count($leaders) > 1 ? 's' : ''; ?></div>
        <div class="pcard-leaders-list">
            <?php foreach ($leaders as $l): ?>
            <div class="pcard-leader-item">
                <?php if (!empty($l['profile_image']) && file_exists(__DIR__.'/../uploads/members/'.$l['profile_image'])): ?>
                    <img src="../uploads/members/<?php echo htmlspecialchars($l['profile_image']); ?>"
                         style="width:38px;height:38px;border-radius:50%;object-fit:cover;border:2px solid #f59e0b;flex-shrink:0">
                <?php else: ?>
                    <div class="pcard-leader-avatar"><?php echo strtoupper(substr($l['lastname'],0,1)); ?></div>
                <?php endif; ?>
                <div>
                    <div class="pcard-leader-name">⭐ <?php echo htmlspecialchars(trim($l['lastname'].' '.($l['firstname']??''))); ?></div>
                    <?php if (!empty($l['phone_number'])): ?>
                    <div class="pcard-leader-phone">📞 <?php echo htmlspecialchars($l['phone_number']); ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ── Members list ── -->
    <div class="pcard-members-header">
        <span>👥 All Members (<?php echo count($members); ?>)</span>
        <span><?php echo date('d M Y'); ?></span>
    </div>
    <div class="pcard-members-grid">
        <?php foreach ($members as $idx => $m):
            $isLeader = $m['group_role'] === 'Leader';
            $sl = $status_labels[$m['status']] ?? ['color'=>'#475569','bg'=>'#f1f5f9'];
            $initial = strtoupper(substr($m['lastname'],0,1));
            $fullname = trim($m['lastname'].' '.($m['firstname']??''));
            $bgAvatar = $isLeader ? '#fde68a' : '#dbeafe';
            $fgAvatar = $isLeader ? '#92400e' : '#1e40af';
        ?>
        <div class="pcard-member-item" style="<?php echo $isLeader ? 'background:#fffbeb;border-color:#fde68a' : ''; ?>">
            <?php if (!empty($m['profile_image']) && file_exists(__DIR__.'/../uploads/members/'.$m['profile_image'])): ?>
                <img src="../uploads/members/<?php echo htmlspecialchars($m['profile_image']); ?>"
                     class="pcard-member-avatar" style="object-fit:cover;border:1.5px solid <?php echo $isLeader ? '#f59e0b' : $color; ?>">
            <?php else: ?>
                <div class="pcard-member-avatar" style="background:<?php echo $bgAvatar; ?>;color:<?php echo $fgAvatar; ?>;border:1.5px solid <?php echo $isLeader ? '#f59e0b' : $color; ?>">
                    <?php echo $initial; ?>
                </div>
            <?php endif; ?>
            <div class="pcard-member-info">
                <div class="pcard-member-name"><?php echo htmlspecialchars($fullname); ?></div>
                <div class="pcard-member-status" style="color:<?php echo $sl['color']; ?>">
                    <?php echo $isLeader ? '⭐ Leader' : $m['status']; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($members)): ?>
        <div style="grid-column:span 4;text-align:center;padding:20px;color:#94a3b8;font-style:italic;font-size:12px">
            No members assigned to this group yet.
        </div>
        <?php endif; ?>
    </div>

    <!-- ── Footer ── -->
    <div class="pcard-footer">
        <div class="pcard-footer-brand">🕊️ Member Management System</div>
        <div class="pcard-footer-coords">
            <?php foreach ($coordinators as $ci => $coord): ?>
            <div class="pcard-footer-coord">
                <span class="pcard-footer-coord-tag">Coordinator</span>
                <div>
                    <div class="pcard-footer-coord-name"><?php echo htmlspecialchars($coord['name']); ?></div>
                    <?php if ($coord['phone']): ?>
                    <div class="pcard-footer-coord-phone"><?php echo htmlspecialchars($coord['phone']); ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($ci < count($coordinators)-1): ?>
            <div style="width:1px;height:24px;background:rgba(255,255,255,.15)"></div>
            <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <div class="pcard-footer-date">
            Generated: <?php echo date('d M Y, H:i'); ?><br>
            ADSTA &mdash; <?php echo htmlspecialchars($group['name']); ?>
        </div>
    </div>

</div><!-- /printcard -->
<?php endforeach; ?>

<!-- html2canvas library -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script>
function downloadGroupCard(groupId) {
    const btn    = event.currentTarget;
    const card   = document.getElementById('printcard-' + groupId);
    if (!card) return;

    // Show loading state
    btn.classList.add('loading');
    btn.innerHTML = '<svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" style="animation:spin .8s linear infinite"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg> Generating…';

    // Temporarily make card visible for capture
    card.style.position  = 'fixed';
    card.style.left      = '-9999px';
    card.style.top       = '0';
    card.style.display   = 'block';
    card.style.visibility = 'visible';

    // Get group name for filename
    const panelEl   = document.querySelector('.mbg-panel[data-index="' + (groupId - 1) + '"]') ||
                      document.getElementById('panel-' + groupId);
    const groupName = card.querySelector('.pcard-group-title')
                      ? card.querySelector('.pcard-group-title').textContent.trim()
                      : 'Group';

    setTimeout(function() {
        html2canvas(card, {
            scale: 2,
            useCORS: true,
            allowTaint: true,
            backgroundColor: '#ffffff',
            logging: false,
            width: 1000,
            windowWidth: 1000
        }).then(function(canvas) {
            // Download
            const link = document.createElement('a');
            const date = new Date().toISOString().slice(0,10);
            link.download = 'ADSTA_' + groupName.replace(/\s+/g,'_') + '_' + date + '.jpg';
            link.href = canvas.toDataURL('image/jpeg', 0.95);
            link.click();

            // Restore button
            btn.classList.remove('loading');
            btn.innerHTML = '<svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg> Download JPG';
        }).catch(function(err) {
            console.error('Download error:', err);
            btn.classList.remove('loading');
            btn.innerHTML = '<svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg> Download JPG';
            alert('Download failed. Please try again.');
        });
    }, 100);
}
</script>
<style>
@keyframes spin { from{transform:rotate(0deg)} to{transform:rotate(360deg)} }
</style>

<script>
const panels    = Array.from(document.querySelectorAll('.mbg-panel'));
const tabs      = Array.from(document.querySelectorAll('.mbg-tab'));
const prevBtn   = document.getElementById('prevBtn');
const nextBtn   = document.getElementById('nextBtn');
const navLabel  = document.getElementById('navLabel');
const navDots   = document.getElementById('navDots');
let   current   = 0;

// Build nav dots
panels.forEach((_, i) => {
    const dot = document.createElement('span');
    dot.className = 'mbg-nav-dot' + (i === 0 ? ' active' : '');
    dot.title = tabs[i] ? tabs[i].textContent.trim() : 'Group ' + (i+1);
    dot.addEventListener('click', () => switchPanel(i));
    navDots.appendChild(dot);
});

function switchPanel(index) {
    if (index < 0 || index >= panels.length) return;

    // Hide current
    panels[current].classList.remove('active');
    tabs[current].classList.remove('active');

    // Show new
    current = index;
    panels[current].classList.add('active');
    tabs[current].classList.add('active');

    // Update dots
    document.querySelectorAll('.mbg-nav-dot').forEach((d, i) => {
        d.classList.toggle('active', i === current);
    });

    // Update label
    const tabText = tabs[current] ? tabs[current].childNodes[0].textContent.trim() : '';
    navLabel.textContent = tabText + ' (' + (current + 1) + ' of ' + panels.length + ')';

    // Update buttons
    prevBtn.disabled = current === 0;
    nextBtn.disabled = current === panels.length - 1;

    // Scroll tabs into view on small screens
    if (tabs[current]) {
        tabs[current].scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
    }

    // Scroll main panel into view smoothly
    panels[current].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function navigate(dir) {
    switchPanel(current + dir);
}

// Per-panel search filter
function filterPanel(input) {
    const panel = input.closest('.mbg-panel');
    applyPanelFilters(panel);
}

function setStatusFilter(btn) {
    const panel = btn.closest('.mbg-panel');
    // Toggle active on status buttons within this panel
    panel.querySelectorAll('.mbg-status-filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    applyPanelFilters(panel);
}

function applyPanelFilters(panel) {
    const q          = (panel.querySelector('.panel-search').value || '').toLowerCase().trim();
    const activeBtn  = panel.querySelector('.mbg-status-filter-btn.active');
    const status     = activeBtn ? activeBtn.dataset.status : 'all';
    const cards      = panel.querySelectorAll('.mbg-member-card-panel');
    const noResults  = panel.querySelector('.mbg-no-results');
    let   visible    = 0;

    cards.forEach(card => {
        const name    = (card.dataset.name  || '');
        const phone   = (card.dataset.phone || '');
        const cStatus = (card.dataset.status || '');
        const matchQ  = !q || name.includes(q) || phone.includes(q);
        const matchS  = status === 'all' || cStatus === status;

        if (matchQ && matchS) {
            card.classList.remove('hidden-card');
            visible++;
        } else {
            card.classList.add('hidden-card');
        }
    });

    if (noResults) {
        noResults.style.display = visible === 0 && cards.length > 0 ? 'block' : 'none';
    }
}

// Init label and button states
(function init() {
    const tabText = tabs[0] ? tabs[0].childNodes[0].textContent.trim() : '';
    navLabel.textContent = tabText + ' (1 of ' + panels.length + ')';
    prevBtn.disabled = true;
    nextBtn.disabled = panels.length <= 1;
})();

// Keyboard arrow navigation
document.addEventListener('keydown', function(e) {
    // Only when not typing in an input
    if (e.target.tagName === 'INPUT') return;
    if (e.key === 'ArrowRight') navigate(1);
    if (e.key === 'ArrowLeft')  navigate(-1);
});
</script>

</body>
</html>
