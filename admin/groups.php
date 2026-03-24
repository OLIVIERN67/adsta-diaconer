<?php
session_start();
require_once '../includes/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }

$message = ''; $msg_type = 'success';
if (isset($_POST['add_group'])) {
    try {
        $pdo->prepare("INSERT INTO groups (name, description) VALUES (?,?)")->execute([trim($_POST['name']), trim($_POST['description'])]);
        $message = "Group added successfully!";
    } catch (Exception $e) { $message = "Error: ".$e->getMessage(); $msg_type = 'error'; }
}
if (isset($_POST['edit_group'])) {
    try {
        $pdo->prepare("UPDATE groups SET name=?,description=? WHERE id=?")->execute([trim($_POST['name']), trim($_POST['description']), (int)$_POST['group_id']]);
        $message = "Group updated!";
    } catch (Exception $e) { $message = "Error: ".$e->getMessage(); $msg_type = 'error'; }
}
if (isset($_GET['delete'])) {
    try {
        $id = (int)$_GET['delete'];
        $c = $pdo->prepare("SELECT COUNT(*) FROM member_group WHERE group_id=?"); $c->execute([$id]);
        if ($c->fetchColumn() > 0) throw new Exception("Cannot delete group with assigned members.");
        $pdo->prepare("DELETE FROM groups WHERE id=?")->execute([$id]);
        $message = "Group deleted.";
    } catch (Exception $e) { $message = "Error: ".$e->getMessage(); $msg_type = 'error'; }
}
$groups = $pdo->query("SELECT g.*, COUNT(mg.member_id) as member_count FROM groups g LEFT JOIN member_group mg ON g.id=mg.group_id GROUP BY g.id ORDER BY g.name ASC")->fetchAll();
$leaders_raw = $pdo->query("SELECT mg.group_id, m.lastname, m.firstname, m.phone_number, m.profile_image FROM member_group mg JOIN members m ON mg.member_id=m.id WHERE mg.role='Leader'")->fetchAll();
$leaders_by_group = [];
foreach ($leaders_raw as $l) { $leaders_by_group[$l['group_id']][] = $l; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Groups — MMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="partials/mms.css">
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
        <div class="mms-card-header"><span class="mms-card-title">➕ Add New Group</span></div>
        <div class="mms-card-body">
            <form method="POST" class="grid-form-2" style="display:grid;gap:1rem;align-items:flex-end">
                <div><label class="mms-label">Group Name *</label><input type="text" name="name" required class="mms-input" placeholder="e.g. Team 1"></div>
                <div style="display:flex;gap:.75rem;align-items:flex-end">
                    <div style="flex:1"><label class="mms-label">Description</label><input type="text" name="description" class="mms-input" placeholder="Short description…"></div>
                    <button type="submit" name="add_group" class="mms-btn mms-btn-primary" style="flex-shrink:0">Add Group</button>
                </div>
            </form>
        </div>
    </div>

    <div class="mms-card">
        <div class="mms-card-header">
            <span class="mms-card-title">📂 Group List</span>
            <span class="mms-badge badge-blue"><?php echo count($groups); ?> groups</span>
        </div>
        <div class="mms-table-wrap">
        <table class="mms-table">
            <thead><tr><th>#</th><th>Name</th><th>Description</th><th>Leader(s)</th><th>Members</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($groups as $i => $g): ?>
                <tr>
                    <td style="color:#94a3b8"><?php echo $i+1; ?></td>
                    <td style="font-weight:600"><?php echo htmlspecialchars($g['name']); ?></td>
                    <td style="color:#64748b;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?php echo htmlspecialchars($g['description']); ?></td>
                    <td>
                        <?php $gls = $leaders_by_group[$g['id']] ?? []; ?>
                        <?php if ($gls): foreach ($gls as $gl): ?>
                        <div style="display:flex;align-items:center;gap:.45rem;margin-bottom:.25rem;flex-wrap:wrap">
                            <?php if ($gl['profile_image'] && file_exists(__DIR__.'/../uploads/members/'.$gl['profile_image'])): ?>
                                <img src="../uploads/members/<?php echo htmlspecialchars($gl['profile_image']); ?>" class="mms-avatar" style="width:24px;height:24px;border:2px solid #fde68a">
                            <?php else: ?>
                                <div class="mms-avatar-initial" style="width:24px;height:24px;background:#fef3c7;color:#92400e;font-size:.65rem;border:2px solid #fde68a"><?php echo strtoupper(substr($gl['lastname'],0,1)); ?></div>
                            <?php endif; ?>
                            <span style="font-size:.78rem;font-weight:500;white-space:nowrap"><?php echo htmlspecialchars($gl['lastname'].' '.$gl['firstname']); ?></span>
                            <span class="mms-badge badge-yellow" style="font-size:.6rem">⭐</span>
                        </div>
                        <?php endforeach; else: ?>
                            <span style="color:#94a3b8;font-size:.78rem;font-style:italic">No leader</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="mms-badge badge-blue"><?php echo $g['member_count']; ?></span></td>
                    <td>
                        <div style="display:flex;gap:.4rem;flex-wrap:wrap">
                            <button onclick="openGroupEdit(<?php echo htmlspecialchars(json_encode($g)); ?>)" class="mms-btn mms-btn-warning mms-btn-sm">Edit</button>
                            <a href="?delete=<?php echo $g['id']; ?>" onclick="return confirm('Delete group \'<?php echo htmlspecialchars($g['name']); ?>\'?')" class="mms-btn mms-btn-danger mms-btn-sm">Delete</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($groups)): ?>
                <tr><td colspan="6" style="text-align:center;padding:2rem;color:#94a3b8;font-style:italic">No groups found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>

</main>
</div>

<div id="groupModal" class="mms-modal-backdrop hidden">
    <div class="mms-modal">
        <div class="mms-modal-header">
            <span class="mms-modal-title">✏️ Edit Group</span>
            <button onclick="closeGroupModal()" class="mms-modal-close">&times;</button>
        </div>
        <form method="POST">
            <div class="mms-modal-body" style="display:flex;flex-direction:column;gap:1rem">
                <input type="hidden" name="group_id" id="g_id">
                <div><label class="mms-label">Group Name *</label><input type="text" name="name" id="g_name" required class="mms-input"></div>
                <div><label class="mms-label">Description</label><textarea name="description" id="g_desc" rows="3" class="mms-textarea mms-input"></textarea></div>
            </div>
            <div class="mms-modal-footer">
                <button type="submit" name="edit_group" class="mms-btn mms-btn-primary">Save Changes</button>
                <button type="button" onclick="closeGroupModal()" class="mms-btn mms-btn-ghost">Cancel</button>
            </div>
        </form>
    </div>
</div>
<script>
function openGroupEdit(g) {
    document.getElementById('g_id').value=g.id;
    document.getElementById('g_name').value=g.name;
    document.getElementById('g_desc').value=g.description||'';
    document.getElementById('groupModal').classList.remove('hidden');
}
function closeGroupModal(){document.getElementById('groupModal').classList.add('hidden');}
document.getElementById('groupModal').addEventListener('click',function(e){if(e.target===this)closeGroupModal();});
</script>
<?php include 'partials/footer.php'; ?>
</body></html>
