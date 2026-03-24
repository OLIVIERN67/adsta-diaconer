<?php
session_start();
require_once '../includes/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }

$message = ''; $msg_type = 'success';

function handle_image_upload($file, $old_image = null) {
    if ($file['error'] !== UPLOAD_ERR_NO_FILE && $file['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        if (!in_array($file['type'], $allowed)) throw new Exception("Only JPG, PNG, GIF, WEBP images are allowed.");
        if ($file['size'] > 2 * 1024 * 1024) throw new Exception("Image must be under 2MB.");
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('member_') . '.' . $ext;
        $dest = __DIR__ . '/../uploads/members/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) throw new Exception("Failed to save uploaded image.");
        if ($old_image && file_exists(__DIR__ . '/../uploads/members/' . $old_image)) unlink(__DIR__ . '/../uploads/members/' . $old_image);
        return $filename;
    }
    return $old_image;
}
if (isset($_POST['add_member'])) {
    try {
        $pdo->beginTransaction();
        $image = handle_image_upload($_FILES['profile_image'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
        $stmt = $pdo->prepare("INSERT INTO members (lastname, firstname, phone_number, status, profile_image) VALUES (?,?,?,?,?)");
        $stmt->execute([trim($_POST['lastname']), trim($_POST['firstname']), trim($_POST['phone']), $_POST['status'], $image]);
        $pdo->prepare("INSERT INTO member_group (member_id, group_id, role) VALUES (?,?,?)")->execute([$pdo->lastInsertId(), (int)$_POST['group_id'], $_POST['group_role']??'Member']);
        $pdo->commit(); $message = "Member added successfully!";
    } catch (Exception $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $message = "Error: ".$e->getMessage(); $msg_type = 'error'; }
}
if (isset($_POST['edit_member'])) {
    try {
        $id = (int)$_POST['member_id'];
        $old = $pdo->prepare("SELECT profile_image FROM members WHERE id=?"); $old->execute([$id]);
        $image = handle_image_upload($_FILES['profile_image'] ?? ['error' => UPLOAD_ERR_NO_FILE], $old->fetchColumn());
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE members SET lastname=?,firstname=?,phone_number=?,status=?,profile_image=? WHERE id=?")->execute([trim($_POST['lastname']), trim($_POST['firstname']), trim($_POST['phone']), $_POST['status'], $image, $id]);
        $ex = $pdo->prepare("SELECT id FROM member_group WHERE member_id=?"); $ex->execute([$id]);
        if ($ex->fetch()) $pdo->prepare("UPDATE member_group SET group_id=?,role=? WHERE member_id=?")->execute([(int)$_POST['group_id'], $_POST['group_role']??'Member', $id]);
        else $pdo->prepare("INSERT INTO member_group (member_id,group_id,role) VALUES (?,?,?)")->execute([$id, (int)$_POST['group_id'], $_POST['group_role']??'Member']);
        $pdo->commit(); $message = "Member updated successfully!";
    } catch (Exception $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $message = "Error: ".$e->getMessage(); $msg_type = 'error'; }
}
if (isset($_GET['delete'])) {
    try {
        $id = (int)$_GET['delete'];
        $row = $pdo->prepare("SELECT profile_image FROM members WHERE id=?"); $row->execute([$id]);
        $img = $row->fetchColumn();
        if ($img && file_exists(__DIR__.'/../uploads/members/'.$img)) unlink(__DIR__.'/../uploads/members/'.$img);
        $pdo->prepare("DELETE FROM member_group WHERE member_id=?")->execute([$id]);
        $pdo->prepare("DELETE FROM members WHERE id=?")->execute([$id]);
        $message = "Member deleted.";
    } catch (Exception $e) { $message = "Error: ".$e->getMessage(); $msg_type = 'error'; }
}

$search = trim($_GET['search'] ?? '');
$sql = "SELECT m.*, g.name as group_name, mg.group_id, mg.role as group_role FROM members m LEFT JOIN member_group mg ON m.id=mg.member_id LEFT JOIN groups g ON mg.group_id=g.id";
if ($search) $sql .= " WHERE m.lastname LIKE ? OR m.firstname LIKE ? OR m.phone_number LIKE ?";
$sql .= " ORDER BY m.lastname ASC";
$stmt = $pdo->prepare($sql);
if ($search) { $like = "%$search%"; $stmt->execute([$like,$like,$like]); } else { $stmt->execute(); }
$members  = $stmt->fetchAll();
$groups   = $pdo->query("SELECT * FROM groups ORDER BY name ASC")->fetchAll();
$statuses = ['Active','Absent','Transferred','Not Available'];
$status_classes = ['Active'=>'badge-green','Absent'=>'badge-yellow','Transferred'=>'badge-orange','Not Available'=>'badge-red'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Members — MMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="partials/mms.css">
    <style>
        .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
        @media(max-width:640px){ .form-grid { grid-template-columns:1fr; } }
        .modal-grid { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
        @media(max-width:640px){ .modal-grid { grid-template-columns:1fr; } }
        .modal-grid .span2 { grid-column:span 2; }
        @media(max-width:640px){ .modal-grid .span2 { grid-column:span 1; } }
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
        <div class="mms-card-header"><span class="mms-card-title">➕ Add New Member</span></div>
        <div class="mms-card-body">
            <form method="POST" enctype="multipart/form-data" class="form-grid">
                <div><label class="mms-label">Last Name *</label><input type="text" name="lastname" required class="mms-input"></div>
                <div><label class="mms-label">First Name</label><input type="text" name="firstname" class="mms-input"></div>
                <div><label class="mms-label">Phone Number</label><input type="text" name="phone" class="mms-input"></div>
                <div>
                    <label class="mms-label">Initial Group *</label>
                    <select name="group_id" required class="mms-input mms-select">
                        <?php foreach ($groups as $g): ?><option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['name']); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="mms-label">Status</label>
                    <select name="status" class="mms-input mms-select">
                        <?php foreach ($statuses as $s): ?><option><?php echo $s; ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="mms-label">Group Role</label>
                    <select name="group_role" class="mms-input mms-select">
                        <option value="Member">Member</option>
                        <option value="Leader">⭐ Leader</option>
                    </select>
                </div>
                <div><label class="mms-label">Profile Photo</label><input type="file" name="profile_image" accept="image/*" class="mms-input" style="padding:.45rem"></div>
                <div style="display:flex;align-items:flex-end">
                    <button type="submit" name="add_member" class="mms-btn mms-btn-primary" style="width:100%">Add Member</button>
                </div>
            </form>
        </div>
    </div>

    <div class="mms-card">
        <div class="mms-card-header" style="flex-wrap:wrap;gap:.75rem">
            <span class="mms-card-title">👥 Member List <span style="font-size:.82rem;font-weight:400;color:#94a3b8;font-family:'DM Sans',sans-serif">(<?php echo count($members); ?>)</span></span>
            <form method="GET" style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap" class="search-row">
                <div class="mms-search-wrap" style="min-width:180px;flex:1">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search name or phone…" class="mms-search-input">
                </div>
                <button class="mms-btn mms-btn-ghost mms-btn-sm" type="submit">Search</button>
                <?php if ($search): ?><a href="members.php" class="mms-btn mms-btn-danger mms-btn-sm">Clear</a><?php endif; ?>
            </form>
        </div>
        <div class="mms-table-wrap">
        <table class="mms-table">
            <thead><tr><th>Photo</th><th>Name</th><th>Phone</th><th>Group</th><th>Status</th><th>Role</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($members as $m): ?>
                <tr>
                    <td>
                        <?php if ($m['profile_image'] && file_exists(__DIR__.'/../uploads/members/'.$m['profile_image'])): ?>
                            <img src="../uploads/members/<?php echo htmlspecialchars($m['profile_image']); ?>" class="mms-avatar" style="width:38px;height:38px;border:2px solid #dbeafe">
                        <?php else: ?>
                            <div class="mms-avatar-initial" style="width:38px;height:38px;background:#dbeafe;color:#1d4ed8;font-size:.85rem"><?php echo strtoupper(substr($m['lastname'],0,1)); ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="font-weight:500;white-space:nowrap"><?php echo htmlspecialchars($m['lastname'].' '.$m['firstname']); ?></td>
                    <td style="color:#64748b;white-space:nowrap"><?php echo htmlspecialchars($m['phone_number']); ?></td>
                    <td><span class="mms-badge badge-blue"><?php echo htmlspecialchars($m['group_name']?:'No Group'); ?></span></td>
                    <td><span class="mms-badge <?php echo $status_classes[$m['status']]??'badge-gray'; ?>"><span class="status-dot" style="background:currentColor;opacity:.7"></span><?php echo $m['status']; ?></span></td>
                    <td><?php echo $m['group_role']==='Leader' ? '<span class="mms-badge badge-yellow">⭐ Leader</span>' : '<span class="mms-badge badge-gray">Member</span>'; ?></td>
                    <td>
                        <div style="display:flex;gap:.4rem;flex-wrap:wrap">
                            <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($m)); ?>)" class="mms-btn mms-btn-warning mms-btn-sm">Edit</button>
                            <a href="?delete=<?php echo $m['id']; ?>" onclick="return confirm('Delete this member?')" class="mms-btn mms-btn-danger mms-btn-sm">Delete</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($members)): ?>
                <tr><td colspan="7" style="text-align:center;padding:2rem;color:#94a3b8;font-style:italic">No members found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>

</main>
</div>

<div id="editModal" class="mms-modal-backdrop hidden">
    <div class="mms-modal" style="max-width:560px">
        <div class="mms-modal-header">
            <span class="mms-modal-title">✏️ Edit Member</span>
            <button onclick="closeEditModal()" class="mms-modal-close">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <div class="mms-modal-body modal-grid">
                <input type="hidden" name="member_id" id="edit_id">
                <div><label class="mms-label">Last Name *</label><input type="text" name="lastname" id="edit_lastname" required class="mms-input"></div>
                <div><label class="mms-label">First Name</label><input type="text" name="firstname" id="edit_firstname" class="mms-input"></div>
                <div><label class="mms-label">Phone Number</label><input type="text" name="phone" id="edit_phone" class="mms-input"></div>
                <div>
                    <label class="mms-label">Group</label>
                    <select name="group_id" id="edit_group" class="mms-input mms-select">
                        <?php foreach ($groups as $g): ?><option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['name']); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="mms-label">Status</label>
                    <select name="status" id="edit_status" class="mms-input mms-select">
                        <?php foreach ($statuses as $s): ?><option><?php echo $s; ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="mms-label">Group Role</label>
                    <select name="group_role" id="edit_group_role" class="mms-input mms-select">
                        <option value="Member">Member</option>
                        <option value="Leader">⭐ Leader</option>
                    </select>
                </div>
                <div class="span2">
                    <label class="mms-label">Update Photo</label>
                    <div id="edit_current_photo" style="margin-bottom:.5rem"></div>
                    <input type="file" name="profile_image" accept="image/*" class="mms-input" style="padding:.45rem">
                </div>
            </div>
            <div class="mms-modal-footer">
                <button type="submit" name="edit_member" class="mms-btn mms-btn-primary">Save Changes</button>
                <button type="button" onclick="closeEditModal()" class="mms-btn mms-btn-ghost">Cancel</button>
            </div>
        </form>
    </div>
</div>
<script>
function openEditModal(m) {
    document.getElementById('edit_id').value=m.id;
    document.getElementById('edit_lastname').value=m.lastname;
    document.getElementById('edit_firstname').value=m.firstname||'';
    document.getElementById('edit_phone').value=m.phone_number||'';
    document.getElementById('edit_status').value=m.status;
    document.getElementById('edit_group_role').value=m.group_role||'Member';
    var gs=document.getElementById('edit_group');
    for(var o of gs.options){if(o.value==m.group_id){o.selected=true;break;}}
    var ph=document.getElementById('edit_current_photo');
    ph.innerHTML=m.profile_image?'<img src="../uploads/members/'+m.profile_image+'" style="width:40px;height:40px;border-radius:50%;object-fit:cover;border:2px solid #dbeafe">':'<span style="font-size:.8rem;color:#94a3b8">No current photo</span>';
    document.getElementById('editModal').classList.remove('hidden');
}
function closeEditModal(){document.getElementById('editModal').classList.add('hidden');}
document.getElementById('editModal').addEventListener('click',function(e){if(e.target===this)closeEditModal();});
</script>
<?php include 'partials/footer.php'; ?>
</body></html>
