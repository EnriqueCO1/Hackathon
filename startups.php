<?php
require_once 'db/config.php';
session_start();

$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) { header('Location: login.php'); exit; }

$stmt = db()->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
if (!$user) { header('Location: login.php'); exit; }

$platformName = defined('PLATFORM_NAME') ? PLATFORM_NAME : 'Gatsby';

// Fetch Trending Startups based on total funding raised
$stmt = db()->prepare("
    SELECT id
    FROM startups
    ORDER BY funding_raised DESC
    LIMIT 10
");
$stmt->execute();
$trendingIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

if ($user['role'] === 'founder') {
    $stmt = db()->prepare("
        SELECT s.*, fr.funding_goal as active_goal, fr.funding_raised as active_raised, fr.status as round_status 
        FROM startups s 
        LEFT JOIN funding_rounds fr ON s.id = fr.startup_id AND fr.status = 'Active'
        WHERE s.founder_id = ? 
        ORDER BY s.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $myStartups = $stmt->fetchAll();
} else {
    // Browse all startups for investors
    $stmt = db()->prepare("
        SELECT s.*, fr.funding_goal as active_goal, fr.funding_raised as active_raised, fr.status as round_status, u.full_name as founder_name
        FROM startups s 
        LEFT JOIN funding_rounds fr ON s.id = fr.startup_id AND fr.status = 'Active'
        LEFT JOIN users u ON s.founder_id = u.id
        ORDER BY s.funding_raised DESC, s.created_at DESC
    ");
    $stmt->execute();
    $myStartups = $stmt->fetchAll();
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $user['role'] === 'founder' ? 'My Startups' : 'Student Startups' ?> — <?= htmlspecialchars($platformName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/custom.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .trending-badge {
            position: absolute;
            top: -10px;
            right: -10px;
            background: linear-gradient(45deg, #FFD700, #FFA500);
            color: #000;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            box-shadow: 0 4px 10px rgba(255, 165, 0, 0.4);
            display: flex;
            align-items: center;
            gap: 5px;
            z-index: 10;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body>

<header>
    <div class="container" style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
        <a href="dashboard.php" class="logo-container">
            <img src="assets/images/logo.svg" alt="<?= htmlspecialchars($platformName) ?> Logo" class="logo-img">
            <span class="logo-text"><?= htmlspecialchars($platformName) ?></span>
        </a>
        <nav class="nav-links">
            <?php if ($user['role'] === 'founder'): ?>
                <a href="startups.php" class="active">My Startups</a>
                <a href="partners.php">Find Partners</a>
            <?php else: ?>
                <a href="startups.php" class="active">Browse Startups</a>
                <a href="funding_rounds.php">Funding Rounds</a>
                <a href="portfolio.php">Portfolio</a>
                <a href="discover.php">Discovery Hub</a>
            <?php endif; ?>
            <a href="messages.php">Messages</a>
        </nav>
        <div style="display: flex; align-items: center; gap: 15px;">
            <a href="notifications.php" style="color: var(--text-secondary); position: relative; font-size: 18px;">
                <i class="fas fa-bell"></i>
            </a>
            <div style="display: flex; align-items: center; gap: 10px; padding: 5px 12px; background: rgba(255,255,255,0.05); border-radius: 50px; border: 1px solid var(--border-color);">
                <div style="width: 24px; height: 24px; background: var(--gradient-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 10px; color: #fff; font-weight: 800;">
                    <?= substr($user['full_name'], 0, 1) ?>
                </div>
                <span style="font-size: 13px; font-weight: 600;"><?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?></span>
            </div>
            <a href="logout.php" class="btn btn-secondary" style="padding: 8px 16px; font-size: 12px; border-radius: 10px;">Log Out</a>
        </div>
    </div>
</header>

<main class="container" style="padding-top: 50px; padding-bottom: 50px;">
    <div class="hero-bg">
        <div class="hero-blob" style="top: 10%; right: -10%;"></div>
    </div>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px;">
        <div>
            <h1><?= $user['role'] === 'founder' ? 'My Startups' : 'Student Startups' ?></h1>
            <p style="color: var(--text-secondary);"><?= $user['role'] === 'founder' ? 'Manage and track your ventures.' : 'Discover the next generation of student-led innovation.' ?></p>
        </div>
        <?php if ($user['role'] === 'founder'): ?>
            <a href="founder_onboarding.php" class="btn btn-primary">List New Startup</a>
        <?php endif; ?>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 25px;">
        <?php if (empty($myStartups)): ?>
            <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 60px 20px;">
                <i class="fas fa-rocket" style="font-size: 64px; color: var(--accent-blue); opacity: 0.2; margin-bottom: 30px;"></i>
                <h3>No startups found</h3>
                <p style="color: var(--text-secondary);">Start your journey by listing your first startup or idea.</p>
                <?php if ($user['role'] === 'founder'): ?>
                    <a href="founder_onboarding.php" class="btn btn-primary" style="margin-top: 25px;">Start Funding Round</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($myStartups as $startup): 
                $goal = $startup['active_goal'] ?? $startup['funding_target'];
                $raised = $startup['active_raised'] ?? $startup['funding_raised'];
                $progress = round(($raised / ($goal ?: 1)) * 100);
                $isTrending = in_array($startup['id'], $trendingIds);
            ?>
                <div class="card" style="position: relative;">
                    <?php if ($isTrending): ?>
                        <div class="trending-badge">
                            <i class="fas fa-fire"></i> Trending
                        </div>
                    <?php endif; ?>
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                        <div>
                            <h3 style="margin: 0;"><?= htmlspecialchars($startup['name']) ?></h3>
                            <?php if ($user['role'] === 'investor'): ?>
                                <div style="font-size: 12px; color: var(--text-secondary); margin-top: 4px;">by <?= $startup['founder_name'] ? htmlspecialchars($startup['founder_name']) : 'Account Deleted' ?></div>
                            <?php endif; ?>
                        </div>
                        <span style="font-size: 10px; text-transform: uppercase; padding: 4px 8px; background: rgba(0, 242, 255, 0.1); color: var(--accent-blue); border-radius: 4px; border: 1px solid rgba(0, 242, 255, 0.3);">
                            <?= $startup['round_status'] === 'Active' ? 'Active Round' : 'No Active Round' ?>
                        </span>
                    </div>
                    <p style="font-size: 14px; color: var(--text-secondary); margin-bottom: 25px; line-height: 1.6; height: 42px; overflow: hidden;">
                        <?= htmlspecialchars(substr($startup['description'], 0, 120)) ?>...
                    </p>
                    <div style="margin-bottom: 10px; font-weight: 600; display: flex; justify-content: space-between; font-size: 13px;">
                        <span>£<?= number_format($raised) ?> Raised</span>
                        <span style="color: var(--text-secondary);"><?= $progress ?>%</span>
                    </div>
                    <div style="width: 100%; height: 6px; background: var(--border-color); border-radius: 3px; overflow: hidden; margin-bottom: 25px;">
                        <div style="width: <?= min(100, $progress) ?>%; height: 100%; background: var(--gradient-primary);"></div>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <a href="startup_details.php?id=<?= $startup['id'] ?>" class="btn btn-outline" style="flex: 1; padding: 10px; font-size: 13px;">View Details</a>
                        <?php if ($user['role'] === 'founder'): ?>
                            <a href="create_startup.php?id=<?= $startup['id'] ?>" class="btn btn-secondary" style="padding: 10px; font-size: 13px;"><i class="fas fa-edit"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<footer style="margin-top: 80px; padding: 60px 0; border-top: 1px solid var(--border-color); background: rgba(0,0,0,0.2);">
    <div class="container" style="text-align: center;">
        <div class="logo-container" style="justify-content: center; margin-bottom: 25px;">
            <img src="assets/images/logo.svg" alt="<?= htmlspecialchars($platformName) ?> Logo" class="logo-img" style="width: 30px; height: 30px;">
            <span class="logo-text" style="font-size: 20px;"><?= htmlspecialchars($platformName) ?></span>
        </div>
        <p style="color: var(--text-secondary); font-size: 14px;">&copy; <?= date('Y') ?> <?= htmlspecialchars($platformName) ?>. All rights reserved.</p>
    </div>
</footer>

<script src="assets/js/main.js"></script>
</body>
</html>