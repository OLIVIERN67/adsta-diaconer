<?php
session_start();
require_once '../includes/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }
$message=''; $msg_type='success';
if (isset($_POST['transfer_member'])) {
    try {
        $mid=(int)$_POST['member_id']; $tgid=(int)$_POST['to_group_id']; $reason=trim($_POST['reason']);
        $pdo->beginTransaction();
        $s=$pdo->prepare("SELECT group_id FROM member_group WHERE member_id=?"); $s->execute([$mid]);
        $fgid=$s->fetchColumn();
        if(!$fgid) throw new Exception("Member has no current group.");
        if($fgid==$tgid) throw new Exception("Member is already in that group.");
        $pdo->prepare("UPDATE member_group SET group_id=? WHERE member_id=?")->execute([$tgid,$mid]);
        $pdo->prepare("UPDATE members SET status='Transferred' WHERE id=?")->execute([$mid]);
        $pdo->prepare("INSERT INTO transfer_logs (member_id,from_group_id,to_group_id,reason) VALUES (?,?,?,?)")->execute([$mid,$fgid,$tgid,$reason]);
        $pdo->commit(); $message="Member transferred successfully!";
    } catch(Exception $e){ if($pdo->inTransaction())$pdo->rollBack(); $message="Error: ".$e->getMessage(); $msg_type='error'; }
}
$members=$pdo->query("SELECT m.id,m.lastname,m.firstname,g.name as group_name FROM members m JOIN member_group mg ON m.id=mg.member_id JOIN groups g ON mg.group_id=g.id ORDER BY m.lastname ASC")->fetchAll();
$groups=$pdo->query("SELECT * FROM groups ORDER BY name ASC")->fetchAll();
$logs=$pdo->query("SELECT t.*,m.lastname,m.firstname,g1.name as from_group,g2.name as to_group FROM transfer_logs t JOIN members m ON t.member_id=m.id JOIN groups g1 ON t.from_group_id=g1.id JOIN groups g2 ON t.to_group_id=g2.id ORDER BY t.transfer_date DESC LIMIT 20")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Member — MMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="partials/mms.css">
    <style>
        .transfer-grid{display:grid;grid-template-columns:1fr 1fr;gap:1rem;}
        .transfer-grid .span2{grid-column:span 2;}
        @media(max-width:640px){.transfer-grid{grid-template-columns:1fr;}.transfer-grid .span2{grid-column:span 1;}}
    </style>
</head>
<body>
<?php include 'partials/nav.php'; ?>
<div class="mms-layout">
<?php include 'partials/sidebar.php'; ?>
<main class="mms-main">

    <?php if ($message): ?>
    <div class="mms-alert mms-alert-<?php echo $msg_type; ?>"><?php echo $msg_type==='success'?'✅':'❌'; ?> <?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <div class="mms-card mb-5">
        <div class="mms-card-header"><span class="mms-card-title">🔄 Transfer Member Between Groups</span></div>
        <div class="mms-card-body">
            <form method="POST" class="transfer-grid">
                <div>
                    <label class="mms-label">Select Member</label>
                    <select name="member_id" required class="mms-input mms-select">
                        <option value="">— Select Member —</option>
                        <?php foreach ($members as $m): ?>
                        <option value="<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['lastname'].' '.$m['firstname'].' ('.$m['group_name'].')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="mms-label">Target Group</label>
                    <select name="to_group_id" required class="mms-input mms-select">
                        <option value="">— Select Group —</option>
                        <?php foreach ($groups as $g): ?><option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['name']); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="span2">
                    <label class="mms-label">Reason for Transfer</label>
                    <textarea name="reason" rows="3" class="mms-input mms-textarea" placeholder="Optional reason…"></textarea>
                </div>
                <div>
                    <button type="submit" name="transfer_member" class="mms-btn mms-btn-warning" style="width:100%">🔄 Execute Transfer</button>
                </div>
            </form>
        </div>
    </div>

    <div class="mms-card">
        <div class="mms-card-header">
            <span class="mms-card-title">📋 Transfer History</span>
            <span class="mms-badge badge-blue"><?php echo count($logs); ?> records</span>
        </div>
        <div class="mms-table-wrap">
        <table class="mms-table">
            <thead><tr><th>Member</th><th>From</th><th>To</th><th>Reason</th><th>Date</th></tr></thead>
            <tbody>
                <?php foreach ($logs as $t): ?>
                <tr>
                    <td style="font-weight:500;white-space:nowrap"><?php echo htmlspecialchars($t['lastname'].' '.$t['firstname']); ?></td>
                    <td><span class="mms-badge badge-red"><?php echo htmlspecialchars($t['from_group']); ?></span></td>
                    <td><span class="mms-badge badge-green"><?php echo htmlspecialchars($t['to_group']); ?></span></td>
                    <td style="color:#64748b;font-size:.82rem;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?php echo htmlspecialchars($t['reason']?:'—'); ?></td>
                    <td style="color:#94a3b8;font-size:.78rem;white-space:nowrap"><?php echo $t['transfer_date']; ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($logs)): ?>
                <tr><td colspan="5" style="text-align:center;padding:2rem;color:#94a3b8;font-style:italic">No transfers yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>

</main>
</div>
<?php include 'partials/footer.php'; ?>
</body></html>
