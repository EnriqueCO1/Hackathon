<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/db/config.php';

$stmt = db()->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$platformName = defined('PLATFORM_NAME') ? PLATFORM_NAME : 'Gatsby';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $interests = trim($_POST['interests'] ?? '');
    $investment_appetite = trim($_POST['investment_appetite'] ?? '');

    if (empty($full_name)) {
        $error = "Name cannot be empty.";
    } else {
        $stmt = db()->prepare("UPDATE users SET full_name = ?, bio = ?, interests = ?, investment_appetite = ? WHERE id = ?");
        try {
            $stmt->execute([$full_name, $bio, $interests, $investment_appetite, $_SESSION['user_id']]);
            $success = "Profile updated successfully!";
            // Update session if name changed
            $_SESSION['full_name'] = $full_name;
            // Refresh user data
            $stmt = db()->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
        } catch (PDOException $e) {
            $error = "Update failed: " . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Profile — <?= htmlspecialchars($platformName) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/custom.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body style="padding-bottom: 60px;">

<header>
    <div class="container" style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
        <div class="logo"><?= htmlspecialchars($platformName) ?></div>
        <nav class="nav-links">
            <?php if ($user['role'] === 'founder'): ?>
                <a href="startups.php">My Startups</a>
                <a href="partners.php">Find Partners</a>
            <?php else: ?>
                <a href="discover.php">Discover</a>
                <a href="portfolio.php">Portfolio</a>
            <?php endif; ?>
            <a href="messages.php">Messages</a>
            <a href="notifications.php">Notifications</a>
        </nav>
        <div style="display: flex; align-items: center; gap: 15px;">
            <a href="dashboard.php" class="btn btn-secondary" style="padding: 8px 16px;">Back to Dashboard</a>
        </div>
    </div>
</header>

<main class="container" style="padding-top: 50px;">
    <div style="max-width: 600px; margin: 0 auto;">
        <h1>Edit Profile</h1>
        <p style="color: var(--text-secondary); margin-bottom: 40px;">Manage your public presence in the <?= htmlspecialchars($platformName) ?> community.</p>

        <?php if ($error): ?>
            <div style="background: rgba(255, 0, 0, 0.1); border: 1px solid rgba(255, 0, 0, 0.3); color: #ff5555; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div style="background: rgba(0, 255, 0, 0.1); border: 1px solid rgba(0, 255, 0, 0.3); color: #55ff55; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <form method="POST">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">Full Name</label>
                    <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required style="width: 100%; padding: 12px; border-radius: 12px; background: var(--surface-color); border: 1px solid var(--border-color); color: #fff;">
                </div>
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">University</label>
                    <input type="text" value="<?= htmlspecialchars($user['university']) ?>" disabled style="width: 100%; padding: 12px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid var(--border-color); color: var(--text-secondary);">
                    <span style="font-size: 12px; color: var(--text-secondary); margin-top: 4px; display: block;">University status is verified and cannot be changed.</span>
                </div>
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">Bio / Vision</label>
                    <textarea name="bio" placeholder="What are you building or looking for?" style="width: 100%; padding: 12px; border-radius: 12px; background: var(--surface-color); border: 1px solid var(--border-color); color: #fff; height: 120px; resize: none;"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                </div>
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">Interests / Skills (Comma separated)</label>
                    <input type="text" name="interests" value="<?= htmlspecialchars($user['interests'] ?? '') ?>" placeholder="Fintech, AI, Sustainable Fashion, Marketing" style="width: 100%; padding: 12px; border-radius: 12px; background: var(--surface-color); border: 1px solid var(--border-color); color: #fff;">
                </div>
                <?php if ($user['role'] === 'investor'): ?>
                    <div style="margin-bottom: 30px;">
                        <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">Investment Appetite</label>
                        <select name="investment_appetite" style="width: 100%; padding: 12px; border-radius: 12px; background: var(--surface-color); border: 1px solid var(--border-color); color: #fff;">
                            <option value="Micro (£50 - £500)" <?= ($user['investment_appetite'] === 'Micro (£50 - £500)') ? 'selected' : '' ?>>Micro (£50 - £500)</option>
                            <option value="Standard (£500 - £5k)" <?= ($user['investment_appetite'] === 'Standard (£500 - £5k)') ? 'selected' : '' ?>>Standard (£500 - £5k)</option>
                            <option value="Angel (£5k+)" <?= ($user['investment_appetite'] === 'Angel (£5k+)') ? 'selected' : '' ?>>Angel (£5k+)</option>
                        </select>
                    </div>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px;">Save Changes</button>
            </form>
        </div>
    </div>
</main>

</body>
</html>
