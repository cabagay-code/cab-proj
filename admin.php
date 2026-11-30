<?php
session_start();
require 'db.php';

// Check kung naka-login at ADMIN
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Kunin ang lahat ng listings
$stmt = $pdo->query("SELECT l.*, u.username FROM listings l LEFT JOIN users u ON l.user_id = u.id ORDER BY l.created_at DESC");
$listings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Delete handler
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM listings WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: admin.php?success=Item deleted successfully");
    exit;
}

// Edit handler — Load data
$editItem = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM listings WHERE id = ?");
    $stmt->execute([$id]);
    $editItem = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Update handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_item'])) {
    $id = (int)$_POST['id'];
    $title = trim($_POST['title']);
    $type = $_POST['type'];
    $location = trim($_POST['location']);
    $status = $_POST['status'];
    $description = trim($_POST['description'] ?? '');

    $stmt = $pdo->prepare("UPDATE listings SET title=?, type=?, location=?, status=?, description=? WHERE id=?");
    $stmt->execute([$title, $type, $location, $status, $description, $id]);
    header("Location: admin.php?success=Item updated successfully");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel — Foundly</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:"Segoe UI",Arial,sans-serif;}
:root{
    --bg: #0c0a16; --panel: #171326; --border: #332747;
    --purple: #8b5cf6; --plight: #c4b5fd; --text: #f5f3ff;
    --muted: #a69ab9; --red: #fb7185; --green: #22c55e; --btn: #6366f1;
}
body{background:var(--bg);color:var(--text);min-height:100vh;padding:30px;}
.container{max-width:1200px;margin:0 auto;}
header{display:flex;justify-content:space-between;align-items:center;margin-bottom:35px;padding-bottom:20px;border-bottom:1px solid var(--border);flex-wrap:wrap;gap:15px;}
h1{font-size:28px;color:var(--plight);}
nav a{color:var(--plight);text-decoration:none;margin-left:20px;}
nav a:hover{text-decoration:underline;}
.success{background:rgba(34,197,94,.1);color:var(--green);padding:12px 16px;border-radius:8px;margin-bottom:25px;}
table{width:100%;border-collapse:collapse;background:var(--panel);border:1px solid var(--border);border-radius:12px;overflow:hidden;}
th,td{padding:14px 16px;text-align:left;border-bottom:1px solid var(--border);font-size:14px;}
th{background:rgba(139,92,246,.1);color:var(--plight);font-weight:600;}
tr:hover{background:rgba(255,255,255,.02);}
.delete-btn{background:var(--red);color:white;border:none;padding:6px 12px;border-radius:6px;cursor:pointer;font-size:13px;text-decoration:none;display:inline-block;margin-right:5px;}
.delete-btn:hover{background:#e05268;}
.edit-btn{background:var(--btn);color:white;border:none;padding:6px 12px;border-radius:6px;cursor:pointer;font-size:13px;text-decoration:none;display:inline-block;margin-right:5px;}
.edit-btn:hover{background:#4f46e5;}
.status-badge{display:inline-block;padding:3px 10px;border-radius:12px;font-size:12px;font-weight:500;}
.status-active{background:rgba(34,197,94,.15);color:var(--green);}
.status-reunited{background:rgba(139,92,246,.15);color:var(--plight);}
.empty{text-align:center;padding:60px 20px;color:var(--muted);}

/* Edit Form Styles */
.modal{display:block;position:fixed;z-index:1000;left:0;top:0;width:100%;height:100%;overflow:auto;background:rgba(0,0,0,0.7);padding-top:60px;}
.modal-content{background:var(--panel);margin:auto;padding:30px;border:1px solid var(--border);border-radius:12px;max-width:500px;}
.modal h2{color:var(--plight);margin-bottom:20px;font-size:20px;}
.modal label{display:block;margin:15px 0 5px;font-size:14px;color:var(--text);}
.modal input, .modal select, .modal textarea{width:100%;padding:10px 14px;background:#0f0d19;border:1px solid var(--border);color:white;border-radius:8px;outline:none;font-size:14px;}
.modal input:focus, .modal select:focus, .modal textarea:focus{border-color:var(--purple);}
.modal textarea{min-height:100px;resize:vertical;}
.form-buttons{margin-top:20px;display:flex;gap:10px;justify-content:flex-end;}
.save-btn{background:var(--green);color:white;border:none;padding:10px 20px;border-radius:8px;cursor:pointer;font-size:14px;}
.cancel-btn{background:var(--muted);color:white;border:none;padding:10px 20px;border-radius:8px;cursor:pointer;font-size:14px;text-decoration:none;}
.save-btn:hover{background:#16a34a;}
.cancel-btn:hover{background:#78716c;}
</style>
</head>
<body>
<div class="container">
    <header>
        <h1>⚙️ Admin Panel</h1>
        <nav>
            <a href="index.php">← Back to Site</a>
            <span style="color:var(--muted);margin:0 10px;">|</span>
            <span>👤 <?= htmlspecialchars($_SESSION['username']) ?> (Admin)</span>
            <a href="logout.php" style="margin-left:20px;">🚪 Logout</a>
        </nav>
    </header>

    <?php if(isset($_GET['success'])): ?>
        <div class="success">✅ <?= htmlspecialchars($_GET['success']) ?></div>
    <?php endif; ?>

    <h2 style="margin-bottom:20px;">📋 All Listings</h2>

    <?php if(empty($listings)): ?>
        <div class="empty">No listings yet.</div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Type</th>
                    <th>Location</th>
                    <th>Posted By</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($listings as $item): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($item['title']) ?></strong></td>
                    <td><?= $item['type'] === 'Lost' ? '🔍 Lost' : '📦 Found' ?></td>
                    <td><?= htmlspecialchars($item['location']) ?></td>
                    <td><?= htmlspecialchars($item['username'] ?? 'Unknown') ?></td>
                    <td>
                        <span class="status-badge <?= $item['status'] === 'Active' ? 'status-active' : 'status-reunited' ?>">
                            <?= htmlspecialchars($item['status']) ?>
                        </span>
                    </td>
                    <td><?= date('M j, Y', strtotime($item['created_at'])) ?></td>
                    <td>
                        <a href="admin.php?edit=<?= $item['id'] ?>" class="edit-btn">✏️ Edit</a>
                        <a href="admin.php?delete=<?= $item['id'] ?>" class="delete-btn" onclick="return confirm('Delete this item?')">🗑️ Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php if ($editItem): ?>
<!-- Edit Form Modal -->
<div class="modal">
    <div class="modal-content">
        <h2>✏️ Edit Listing</h2>
        <form method="POST" action="admin.php">
            <input type="hidden" name="id" value="<?= $editItem['id'] ?>">
            
            <label>Title *</label>
            <input type="text" name="title" value="<?= htmlspecialchars($editItem['title']) ?>" required>
            
            <label>Type *</label>
            <select name="type" required>
                <option value="Lost" <?= $editItem['type'] === 'Lost' ? 'selected' : '' ?>>🔍 Lost</option>
                <option value="Found" <?= $editItem['type'] === 'Found' ? 'selected' : '' ?>>📦 Found</option>
            </select>
            
            <label>Location *</label>
            <input type="text" name="location" value="<?= htmlspecialchars($editItem['location']) ?>" required>
            
            <label>Status *</label>
            <select name="status" required>
                <option value="Active" <?= $editItem['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                <option value="Reunited" <?= $editItem['status'] === 'Reunited' ? 'selected' : '' ?>>Reunited</option>
            </select>
            
            <label>Description</label>
            <textarea name="description"><?= htmlspecialchars($editItem['description'] ?? '') ?></textarea>
            
            <div class="form-buttons">
                <a href="admin.php" class="cancel-btn">Cancel</a>
                <button type="submit" name="update_item" class="save-btn">💾 Save Changes</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

</body>
</html>
