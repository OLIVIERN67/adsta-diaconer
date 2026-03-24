<?php
session_start();
require_once '../includes/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }
if ($_SESSION['role'] !== 'admin') { header("Location: dashboard.php"); exit; }
$message=''; $msg_type='success';
if (isset($_POST['add_user'])) {
    try {
        $u=trim($_POST['username']); $p=$_POST['password']; $r=$_POST['role'];
        if(empty($u)||empty($p)) throw new Exception("Username and password are required.");
        $pdo->prepare("INSERT INTO users (username,password,role) VALUES (?,?,?)")->execute([$u,$p,$r]);
        $message="User '$u' added!";
    } catch(Exception $e){ $message="Error: ".$e->getMessage(); $msg_type='error'; }
}
if (isset($_POST['edit_user'])) {
    try {
        $id=(int)$_POST['user_id']; $u=trim($_POST['username']); $r=$_POST['role'];
        if(empty($u)) throw new Exception("Username is required.");
        if(!empty($_POST['password'])) $pdo->prepare("UPDATE users SET username=?,password=?,role=? WHERE id=?")->execute([$u,$_POST['password'],$r,$id]);
        else $pdo->prepare("UPDATE users SET username=?,role=? WHERE id=?")->execute([$u,$r,$id]);
        if($id==$_SESSION['user_id']) $_SESSION['username']=$u;
        $message="User updated!";
    } catch(Exception $e){ $message="Error: ".$e->getMessage(); $msg_type='error'; }
}
if (isset($_GET['delete'])) {
    $id=(int)$_GET['delete'];
    if($id==$_SESSION['user_id']){ $message="Error: Cannot delete your own account."; $msg_type='error'; }
    else { $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]); $message="User deleted."; }
}
$users=$pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users — MMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="partials/mms.css">
    <style>
        .user-add-grid{display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:1rem;align-items:flex-end;}
        @media(max-width:900px){.user-add-grid{grid-template-columns:1fr 1fr;}}
        @media(max-width:640px){.user-add-grid{grid-template-columns:1fr;}}
        @media(max-width:640px){.user-add-grid>button{width:100%;justify-content:center;}}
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
        <div class="mms-card-header"><span class="mms-card-title">➕ Add New User</span></div>
        <div class="mms-card-body">
            <form method="POST" class="user-add-grid">
                <div><label class="mms-label">Username *</label><input type="text" name="username" required class="mms-input"></div>
                <div><label class="mms-label">Password *</label><input type="password" name="password" required class="mms-input"></div>
                <div>
                    <label class="mms-label">Role</label>
                    <select name="role" class="mms-input mms-select"><option value="user">User</option><option value="admin">Admin</option></select>
                </div>
                <button type="submit" name="add_user" class="mms-btn mms-btn-primary">Add User</button>
            </form>
        </div>
    </div>

    <div class="mms-card">
        <div class="mms-card-header">
            <span class="mms-card-title">🔐 System Users</span>
            <span class="mms-badge badge-blue"><?php echo count($users); ?> users</span>
        </div>
        <div class="mms-table-wrap">
        <table class="mms-table">
            <thead><tr><th>#</th><th>Username</th><th>Role</th><th>Created At</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($users as $i => $u): ?>
                <tr>
                    <td style="color:#94a3b8"><?php echo $i+1; ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap">
                            <div class="mms-avatar-initial" style="width:32px;height:32px;background:#ede9fe;color:#6d28d9;font-size:.8rem"><?php echo strtoupper(substr($u['username'],0,1)); ?></div>
                            <span style="font-weight:600"><?php echo htmlspecialchars($u['username']); ?></span>
                            <?php if ($u['id']==$_SESSION['user_id']): ?><span class="mms-badge badge-blue" style="font-size:.62rem">You</span><?php endif; ?>
                        </div>
                    </td>
                    <td><span class="mms-badge <?php echo $u['role']==='admin'?'badge-yellow':'badge-gray'; ?>"><?php echo ucfirst($u['role']); ?></span></td>
                    <td style="color:#94a3b8;font-size:.8rem;white-space:nowrap"><?php echo $u['created_at']; ?></td>
                    <td>
                        <div style="display:flex;gap:.4rem;flex-wrap:wrap">
                            <button onclick="openUserEdit(<?php echo htmlspecialchars(json_encode(['id'=>$u['id'],'username'=>$u['username'],'role'=>$u['role']])); ?>)" class="mms-btn mms-btn-warning mms-btn-sm">Edit</button>
                            <?php if ($u['id']!=$_SESSION['user_id']): ?>
                            <a href="?delete=<?php echo $u['id']; ?>" onclick="return confirm('Delete user \'<?php echo htmlspecialchars($u['username']); ?>\'?')" class="mms-btn mms-btn-danger mms-btn-sm">Delete</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

</main>
</div>

<div id="userModal" class="mms-modal-backdrop hidden">
    <div class="mms-modal">
        <div class="mms-modal-header">
            <span class="mms-modal-title">✏️ Edit User</span>
            <button onclick="closeUserModal()" class="mms-modal-close">&times;</button>
        </div>
        <form method="POST">
            <div class="mms-modal-body" style="display:flex;flex-direction:column;gap:1rem">
                <input type="hidden" name="user_id" id="u_id">
                <div><label class="mms-label">Username *</label><input type="text" name="username" id="u_username" required class="mms-input"></div>
                <div><label class="mms-label">New Password <span style="font-weight:400;text-transform:none;color:#94a3b8">(blank = keep current)</span></label><input type="password" name="password" class="mms-input" placeholder="Enter new password…"></div>
                <div><label class="mms-label">Role</label><select name="role" id="u_role" class="mms-input mms-select"><option value="user">User</option><option value="admin">Admin</option></select></div>
            </div>
            <div class="mms-modal-footer">
                <button type="submit" name="edit_user" class="mms-btn mms-btn-primary">Save Changes</button>
                <button type="button" onclick="closeUserModal()" class="mms-btn mms-btn-ghost">Cancel</button>
            </div>
        </form>
    </div>
</div>
<script>
function openUserEdit(u){document.getElementById('u_id').value=u.id;document.getElementById('u_username').value=u.username;var rs=document.getElementById('u_role');for(var o of rs.options){if(o.value===u.role){o.selected=true;break;}}document.getElementById('userModal').classList.remove('hidden');}
function closeUserModal(){document.getElementById('userModal').classList.add('hidden');}
document.getElementById('userModal').addEventListener('click',function(e){if(e.target===this)closeUserModal();});
</script>
<?php include 'partials/footer.php'; ?>
</body></html>
