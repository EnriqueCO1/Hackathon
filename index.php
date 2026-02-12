<?php
require_once __DIR__ . '/db/config.php';
$projectDescription = $_SERVER['PROJECT_DESCRIPTION'] ?? 'Modern AI-ready Chat Assistant';
$projectImageUrl = $_SERVER['PROJECT_IMAGE_URL'] ?? '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chat Assistant</title>
    <?php if ($projectDescription): ?>
        <meta name="description" content="<?= htmlspecialchars($projectDescription) ?>">
        <meta property="og:description" content="<?= htmlspecialchars($projectDescription) ?>">
    <?php endif; ?>
    <?php if ($projectImageUrl): ?>
        <meta property="og:image" content="<?= htmlspecialchars($projectImageUrl) ?>">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/custom.css?v=<?php echo time(); ?>">
</head>
<body>
<div class="bg-animations">
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>
    <div class="blob blob-3"></div>
</div>
<div class="main-wrapper">
    <div class="chat-container">
        <div class="chat-header">
            <span>Chat Assistant</span>
            <a href="admin.php" class="admin-link">Admin</a>
        </div>
        <div class="chat-messages" id="chat-messages">
            <div class="message bot">
                Hello! I'm your assistant. How can I help you today?
            </div>
        </div>
        <div class="chat-input-area">
            <form id="chat-form">
                <input type="text" id="chat-input" placeholder="Type your message..." autocomplete="off">
                <button type="submit">Send</button>
            </form>
        </div>
    </div>
</div>

<script src="assets/js/main.js?v=<?php echo time(); ?>"></script>
</body>
</html>