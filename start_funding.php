<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'founder') {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/db/config.php';

$error = '';
$success = '';
$existingStartup = null;

$startup_id = (int)($_GET['id'] ?? 0);
if ($startup_id > 0) {
    $stmt = db()->prepare("SELECT * FROM startups WHERE id = ? AND founder_id = ?");
    $stmt->execute([$startup_id, $_SESSION['user_id']]);
    $existingStartup = $stmt->fetch();
    
    if (!$existingStartup) {
        header("Location: startups.php");
        exit;
    }
    
    // Check if there is already an active round
    $stmt = db()->prepare("SELECT id FROM funding_rounds WHERE startup_id = ? AND status = 'Active'");
    $stmt->execute([$startup_id]);
    if ($stmt->fetch()) {
        header("Location: startup_details.php?id=" . $startup_id);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $industry = trim($_POST['industry'] ?? '');
    $target = (float)($_POST['funding_target'] ?? 0);
    $status = $_POST['status'] ?? 'public';

    if ((!$existingStartup && (empty($name) || empty($description) || empty($industry))) || $target < 50) {
        $error = "Please fill in all required fields. Minimum target is £50.";
    } else {
        db()->beginTransaction();
        try {
            if ($existingStartup) {
                // Just create a new round for existing startup
                $stmt = db()->prepare("INSERT INTO funding_rounds (startup_id, funding_goal, status) VALUES (?, ?, 'Active')");
                $stmt->execute([$existingStartup['id'], $target]);
                $final_id = $existingStartup['id'];
            } else {
                // 1. Insert startup
                $stmt = db()->prepare("INSERT INTO startups (name, description, industry, founder_id, funding_target, status) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $description, $industry, $_SESSION['user_id'], $target, $status]);
                $new_startup_id = db()->lastInsertId();
                
                // 2. Insert initial funding round
                $stmt = db()->prepare("INSERT INTO funding_rounds (startup_id, funding_goal, status) VALUES (?, ?, 'Active')");
                $stmt->execute([$new_startup_id, $target]);
                $final_id = $new_startup_id;
            }
            
            db()->commit();
            $success = "Funding round is now active!";
            header("refresh:2;url=startup_details.php?id=" . $final_id);
        } catch (PDOException $e) {
            db()->rollBack();
            $error = "Database error: " . $e->getMessage();
        }
    }
}

$platformName = defined('PLATFORM_NAME') ? PLATFORM_NAME : 'Gatsby';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $existingStartup ? 'Start New Round' : 'Start Funding Round' ?> — <?= htmlspecialchars($platformName) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/custom.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body style="display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 40px 20px;">

<div class="card" style="width: 100%; max-width: 600px;">
    <h2 style="margin-bottom: 10px;"><?= $existingStartup ? 'Start New Round for ' . htmlspecialchars($existingStartup['name']) : 'List Your Startup' ?></h2>
    <p style="color: var(--text-secondary); margin-bottom: 30px;">
        <?= $existingStartup ? 'Set a new funding goal for your existing venture.' : 'Kickstart your project with micro-investments from peers.' ?>
    </p>

    <?php if ($error): ?>
        <div style="background: rgba(255, 0, 0, 0.1); border: 1px solid rgba(255, 0, 0, 0.3); color: #ff5555; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div style="background: rgba(0, 255, 0, 0.1); border: 1px solid rgba(0, 255, 0, 0.3); color: #55ff55; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php else: ?>
        <form method="POST">
            <?php if (!$existingStartup): ?>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">Startup Name</label>
                    <input type="text" name="name" required style="width: 100%; padding: 12px; border-radius: 12px; background: var(--surface-color); border: 1px solid var(--border-color); color: #fff;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">Industry</label>
                    <select name="industry" required style="width: 100%; padding: 12px; border-radius: 12px; background: var(--surface-color); border: 1px solid var(--border-color); color: #fff;">
                        <option value="">Select Industry</option>
                        <option value="Fintech">Fintech</option>
                        <option value="Healthtech">Healthtech</option>
                        <option value="Edtech">Edtech</option>
                        <option value="E-commerce">E-commerce</option>
                        <option value="SaaS">SaaS</option>
                        <option value="Clean Energy">Clean Energy</option>
                        <option value="AI & Robotics">AI & Robotics</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">Description</label>
                    <textarea name="description" required style="width: 100%; padding: 12px; border-radius: 12px; background: var(--surface-color); border: 1px solid var(--border-color); color: #fff; height: 120px; resize: none;"></textarea>
                </div>
                <div style="margin-bottom: 25px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">Listing Type</label>
                    <select name="status" style="width: 100%; padding: 12px; border-radius: 12px; background: var(--surface-color); border: 1px solid var(--border-color); color: #fff;">
                        <option value="public">Public (Visible to all investors)</option>
                        <option value="private">Private (Invite-only)</option>
                    </select>
                </div>
            <?php endif; ?>

            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">Funding Target (£)</label>
                <input type="number" name="funding_target" min="50" step="50" required style="width: 100%; padding: 12px; border-radius: 12px; background: var(--surface-color); border: 1px solid var(--border-color); color: #fff;">
                <span style="font-size: 12px; color: var(--text-secondary); margin-top: 4px; display: block;">Min investment per user will be £50.</span>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px;"><?= $existingStartup ? 'Launch New Round' : 'Launch Funding Round' ?></button>
            <a href="<?= $existingStartup ? 'startup_details.php?id=' . $startup_id : 'dashboard.php' ?>" class="btn btn-secondary" style="width: 100%; padding: 15px; margin-top: 10px; display: block; text-align: center; text-decoration: none;">Cancel</a>
        </form>
    <?php endif; ?>
</div>

</body>
</html>