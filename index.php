<?php
session_start();

// Check kung naka-login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once "db.php";

if (empty($_SESSION['name']) && !empty($_SESSION['fullname'])) {
    $_SESSION['name'] = $_SESSION['fullname'];
}

// Handle comment submission
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['submit_item_comment'])) {
    $listing_id = (int)($_POST['listing_id'] ?? 0);
    $name = trim($_POST['comment_name'] ?? '');
    $comment = trim($_POST['item_comment'] ?? '');

    if ($listing_id > 0 && $name !== "" && $comment !== "") {
        try {
            $stmt = $pdo->prepare("INSERT INTO item_comments (listing_id, name, comment, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$listing_id, $name, $comment]);
        } catch (PDOException $e) {
            // Silent fail
        }
    }
    header("Location: index.php#item-" . $listing_id);
    exit;
}

// Get all listings
$stmt = $pdo->query("SELECT * FROM listings ORDER BY created_at DESC");
$listings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all comments
$commentsByListing = [];
try {
    $commentStmt = $pdo->query("SELECT * FROM item_comments ORDER BY created_at ASC");
    $allComments = $commentStmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($allComments as $c) {
        $commentsByListing[$c['listing_id']][] = $c;
    }
} catch (PDOException $e) {
    // No comments yet
}

// Count stats
$totalListings = count($listings);
$active = $reunited = $lost = $found = 0;
foreach ($listings as $item) {
    if (($item['status'] ?? "") === "Active") $active++;
    if (($item['status'] ?? "") === "Reunited") $reunited++;
    if (($item['type'] ?? "") === "Lost") $lost++;
    if (($item['type'] ?? "") === "Found") $found++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Foundly - Lost & Found</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
:root{
    --bg:#0c0a16; --panel:#171326; --border:#332747;
    --purple:#8b5cf6; --plight:#c4b5fd; --text:#f5f3ff;
    --muted:#a69ab9; --green:#22c55e; --red:#fb7185; --yel:#fbbf24;
}
body{font-family:"Segoe UI",Arial,sans-serif;background:radial-gradient(circle at top right,#241541 0%,transparent 35%),var(--bg);color:var(--text);min-height:100vh;}
.layout{display:flex;min-height:100vh;}
.sidebar{width:250px;background:rgba(17,13,29,.96);border-right:1px solid var(--border);padding:28px 18px;position:fixed;height:100vh;overflow-y:auto;}
.logo{font-size:30px;font-weight:800;color:var(--plight);margin-bottom:35px;}
.logo span{color:white;}
.nav-title{color:var(--muted);font-size:11px;margin:22px 0 12px;text-transform:uppercase;letter-spacing:1px;}
.nav-link{display:flex;align-items:center;gap:10px;color:#c9c1da;text-decoration:none;padding:12px 14px;margin-bottom:6px;border-radius:10px;transition:.25s;}
.nav-link:hover,.nav-link.active{background:linear-gradient(135deg,#49306d,#33234f);color:white;transform:translateX(3px);}
.account-box{margin-top:25px;padding:15px;background:rgba(139,92,246,.08);border-radius:10px;}
.account-name{font-weight:600;font-size:14px;}
.account-role{font-size:12px;color:var(--plight);margin-top:3px;}
.main-content{margin-left:250px;padding:30px 35px;width:calc(100% - 250px);}
.topbar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;margin-bottom:30px;}
.topbar h1{font-size:28px;}
.topbar p{color:var(--muted);margin-top:5px;}
.report-btn{background:linear-gradient(135deg,#8b5cf6,#6d28d9);color:white;padding:12px 22px;border-radius:10px;text-decoration:none;font-weight:600;transition:.25s;}
.report-btn:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(139,92,246,.3);}
.alert{padding:14px 18px;border-radius:10px;margin-bottom:25px;}
.alert.success{background:rgba(34,197,94,.12);color:#86efac;border:1px solid rgba(34,197,94,.2);}
.alert.error{background:rgba(251,113,133,.12);color:#fda4af;border:1px solid rgba(251,113,133,.2);}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;margin-bottom:40px;}
.stat-card{background:linear-gradient(145deg,#1c1730,#151122);border:1px solid var(--border);padding:22px;border-radius:14px;}
.stat-card h3{font-size:13px;color:var(--muted);margin-bottom:10px;}
.stat-num{font-size:28px;font-weight:800;}
.total .stat-num{color:var(--plight);}
.active .stat-num{color:var(--green);}
.lost .stat-num{color:var(--red);}
.found .stat-num{color:var(--yel);}
.section{margin-bottom:50px;}
.section-title{font-size:20px;margin-bottom:20px;padding-bottom:10px;border-bottom:1px solid var(--border);}
.form-card{background:linear-gradient(145deg,#1b162b,#151121);border:1px solid var(--border);border-radius:16px;padding:30px;}
.form-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:18px;}
.form-group{display:flex;flex-direction:column;gap:6px;}
.form-group.full{grid-column:1/-1;}
.form-group label{font-size:14px;color:#ddd;}
.form-group input,.form-group select,.form-group textarea{background:#0f0d19;border:1px solid var(--border);color:white;padding:11px 14px;border-radius:8px;font-size:14px;outline:none;transition:.2s;}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--purple);}
.btn-primary{background:linear-gradient(135deg,#8b5cf6,#6d28d9);color:white;border:none;padding:12px 30px;border-radius:8px;font-size:15px;font-weight:600;cursor:pointer;transition:.2s;}
.btn-primary:hover{transform:translateY(-2px);}
.listing-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:22px;}
.listing-card{background:linear-gradient(145deg,#1b162b,#151121);border:1px solid var(--border);border-radius:16px;overflow:hidden;display:flex;flex-direction:column;}
.card-image{width:100%;height:180px;object-fit:cover;background:#282138;display:flex;align-items:center;justify-content:center;font-size:40px;color:#666;}
.card-body{padding:20px;flex:1;}
.badge{display:inline-block;padding:4px 10px;border-radius:20px;font-size:11px;font-weight:600;margin-right:6px;margin-bottom:10px;}
.badge.lost{background:rgba(251,113,133,.15);color:#fda4af;}
.badge.found{background:rgba(251,191,36,.15);color:#fcd34d;}
.badge.active{background:rgba(34,197,94,.15);color:#86efac;}
.badge.reunited{background:rgba(167,139,250,.15);color:#c4b5fd;}
.card-body h3{font-size:17px;margin-bottom:10px;}
.card-desc{color:#bbb;font-size:14px;line-height:1.6;margin-bottom:12px;}
.card-meta{font-size:13px;color:var(--muted);line-height:1.8;}
.empty-state{text-align:center;padding:60px 20px;color:var(--muted);border:1px dashed var(--border);border-radius:16px;}
.comment-wrap{margin-top:18px;padding-top:15px;border-top:1px dashed var(--border);}
.comment-wrap h4{font-size:14px;margin-bottom:10px;color:#ddd;}
.comment{background:#1e1a2f;padding:10px 12px;border-radius:8px;margin-bottom:8px;}
.comment strong{font-size:14px;color:var(--plight);}
.comment p{font-size:13px;color:#ccc;margin-top:3px;}
.comment small{font-size:11px;color:var(--muted);}
.cmt-form{margin-top:12px;display:flex;flex-direction:column;gap:8px;}
.cmt-form input,.cmt-form textarea{background:#0f0d19;border:1px solid var(--border);color:white;padding:8px 10px;border-radius:6px;font-size:13px;}
.cmt-form textarea{resize:vertical;min-height:60px;}
.cmt-btn{align-self:flex-start;background:#49306d;color:white;border:none;padding:7px 14px;border-radius:6px;font-size:13px;cursor:pointer;}
.cmt-btn:hover{background:#5a3a82;}
@media(max-width:1100px){.listing-grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:800px){
    .sidebar{position:relative;width:100%;height:auto;}
    .main-content{margin-left:0;padding:20px;}
    .layout{display:block;}
    .stats{grid-template-columns:repeat(2,1fr);}
    .listing-grid{grid-template-columns:1fr;}
    .form-grid{grid-template-columns:1fr;}
}
</style>
</head>
<body>
<div class="layout">
<aside class="sidebar">
    <div class="logo">Foundly<span>.</span></div>
    <div class="nav-title">Navigation</div>
    <a href="index.php" class="nav-link active">📊 Dashboard</a>
    <a href="#report" class="nav-link">📝 Report Item</a>
    <div class="nav-title">Account</div>
    <div class="account-box">
        <div class="account-name"><?= htmlspecialchars($_SESSION['name'] ?? $_SESSION['fullname'] ?? 'User') ?></div>
        <div class="account-role"><?= htmlspecialchars($_SESSION['role'] ?? 'user') ?></div>
    </div>
    <a href="logout.php" class="nav-link" style="margin-top:15px;">🚪 Logout</a>
</aside>
<main class="main-content">
    <div class="topbar">
        <div>
            <h1>Welcome, <?= htmlspecialchars($_SESSION['name'] ?? $_SESSION['fullname'] ?? 'Guest') ?> 👋</h1>
            <p>Here are the latest lost & found items</p>
        </div>
        <a href="#report" class="report-btn">+ Report New Item</a>
    </div>

    <?php if(isset($_GET['success'])): ?>
        <div class="alert success"><?= htmlspecialchars($_GET['success']) ?></div>
    <?php endif; ?>
    <?php if(isset($_GET['error'])): ?>
        <div class="alert error"><?= htmlspecialchars($_GET['error']) ?></div>
    <?php endif; ?>

    <div class="stats">
        <div class="stat-card total"><h3>Total Listings</h3><div class="stat-num"><?= $totalListings ?></div></div>
        <div class="stat-card active"><h3>Active</h3><div class="stat-num"><?= $active ?></div></div>
        <div class="stat-card lost"><h3>Lost Items</h3><div class="stat-num"><?= $lost ?></div></div>
        <div class="stat-card found"><h3>Found Items</h3><div class="stat-num"><?= $found ?></div></div>
    </div>

    <!-- REPORT FORM -->
    <div class="section" id="report">
        <h2 class="section-title">📝 Report a Lost or Found Item</h2>
        <div class="form-card">
            <form method="POST" action="submit.php" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Type *</label>
                        <select name="type" required>
                            <option value="">— Select —</option>
                            <option value="Lost">Lost Item</option>
                            <option value="Found">Found Item</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="Active" selected>Active</option>
                            <option value="Reunited">Reunited / Returned</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <input type="text" name="category" placeholder="e.g. Pet, Wallet, ID" required>
                    </div>
                    <div class="form-group">
                        <label>Title *</label>
                        <input type="text" name="title" required maxlength="100" placeholder="Short title (e.g. Black Wallet)">
                    </div>
                    <div class="form-group">
                        <label>Location *</label>
                        <input type="text" name="location" required placeholder="Where was it lost/found?">
                    </div>
                    <div class="form-group">
                        <label>Your Name</label>
                        <input type="text" name="contact_name" required placeholder="Your full name">
                    </div>
                    <div class="form-group full">
                        <label>Contact Info *</label>
                        <input type="text" name="contact_info" required placeholder="Phone number or Email">
                    </div>
                    <div class="form-group full">
                        <label>Description *</label>
                        <textarea name="description" required rows="4" placeholder="Describe the item — color, brand, unique marks..."></textarea>
                    </div>
                    <div class="form-group full">
                        <label>Photo (Optional)</label>
                        <input type="file" name="image" accept="image/*">
                    </div>
                    <div class="form-group full">
                        <button type="submit" class="btn-primary">➕ Submit Listing</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <!-- LISTINGS -->
    <div class="section">
        <h2 class="section-title">📋 Recent Listings</h2>

        <?php if (empty($listings)): ?>
            <div class="empty-state">
                <h3>No listings yet</h3>
                <p>Be the first to report a lost or found item above!</p>
            </div>
        <?php else: ?>
            <div class="listing-grid">
                <?php foreach ($listings as $item): ?>
                    <div class="listing-card" id="item-<?= $item['id'] ?>">
                        <?php if (!empty($item['image'])): ?>
                            <img src="<?= htmlspecialchars($item['image']) ?>" 
                                 alt="<?= htmlspecialchars($item['title']) ?>" class="card-image">
                        <?php else: ?>
                            <div class="card-image">📷</div>
                        <?php endif; ?>
                        
                        <div class="card-body">
                            <span class="badge <?= strtolower($item['type']) ?>">
                                <?= $item['type'] === 'Lost' ? '🔍 Lost' : '📦 Found' ?>
                            </span>
                            <span class="badge <?= strtolower($item['status']) ?>">
                                <?= $item['status'] === 'Active' ? '🟢 Active' : '✅ Reunited' ?>
                            </span>
                            
                            <h3><?= htmlspecialchars($item['title']) ?></h3>
                            <p class="card-desc">
                                <?= nl2br(htmlspecialchars(substr($item['description'], 0, 80))) ?>...
                            </p>
                            
                            <div class="card-meta">
                                <strong>📍 Location:</strong> <?= htmlspecialchars($item['location']) ?><br>
                                <?php if (!empty($item['category'])): ?>
                                    <strong>🏷️ Category:</strong> <?= htmlspecialchars($item['category']) ?><br>
                                <?php endif; ?>
                                <?php if (!empty($item['contact_name'])): ?>
                                    <strong>👤 Name:</strong> <?= htmlspecialchars($item['contact_name']) ?><br>
                                <?php endif; ?>
                                <strong>📞 Contact:</strong> <?= htmlspecialchars($item['contact_info']) ?><br>
                                <strong>🕐 Posted:</strong> 
                                <?= date('M j, Y g:i A', strtotime($item['created_at'])) ?>
                            </div>

                            <!-- COMMENTS -->
                            <div class="comment-wrap">
                                <h4>💬 Updates & Messages</h4>
                                
                                <?php if (!empty($commentsByListing[$item['id']])): ?>
                                    <?php foreach ($commentsByListing[$item['id']] as $c): ?>
                                        <div class="comment">
                                            <strong><?= htmlspecialchars($c['name']) ?></strong>
                                            <p><?= htmlspecialchars($c['comment']) ?></p>
                                            <small><?= date('M j, g:i A', strtotime($c['created_at'])) ?></small>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p style="font-size:13px;color:var(--muted);margin-top:5px;">
                                        No comments yet
                                    </p>
                                <?php endif; ?>

                                <!-- ADD COMMENT FORM -->
                                <form method="POST" class="cmt-form">
                                    <input type="hidden" name="listing_id" value="<?= $item['id'] ?>">
                                    <input type="hidden" name="submit_item_comment" value="1">
                                    
                                    <input type="text" name="comment_name" placeholder="Your name" required>
                                    <textarea name="item_comment" placeholder="Write a message..." required rows="2"></textarea>
                                    <button type="submit" class="cmt-btn">Post Comment</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
</div>
</body>
</html>
