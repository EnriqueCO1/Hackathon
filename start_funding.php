<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'founder') {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/db/config.php';
require_once __DIR__ . '/ai/LocalAIApi.php';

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
    $equity_structure = trim($_POST['equity_structure'] ?? '');
    $target = (float)($_POST['funding_target'] ?? 0);
    $status = $_POST['status'] ?? 'public';
    $founder_return_rate = isset($_POST['founder_return_rate']) && $_POST['founder_return_rate'] !== '' ? (float)$_POST['founder_return_rate'] : null;

    // Financial Document Upload
    $financial_doc_path = '';
    if (isset($_FILES['financial_doc']) && $_FILES['financial_doc']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'assets/docs/financials/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0775, true);
        }
        $file_ext = pathinfo($_FILES['financial_doc']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid('fin_', true) . '.' . $file_ext;
        $dest_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['financial_doc']['tmp_name'], $dest_path)) {
            $financial_doc_path = $dest_path;
        } else {
            $error = "Failed to upload financial documentation.";
        }
    } elseif (!$existingStartup) {
        $error = "Financial documentation is mandatory for new startups.";
    }

    if (!$error) {
        if ((!$existingStartup && (empty($name) || empty($description) || empty($industry) || empty($equity_structure) || empty($financial_doc_path))) || $target < 50) {
            $error = "Please fill in all required fields and upload financial documents. Minimum target is £50.";
        } else {
            // AI Calculation for Recommended Return Rate
            $recommended_return_rate = 5.0; // Default fallback
            
            $prompt = "As a financial analyst for a startup investment platform, calculate a recommended annual dividend yield (interest percentage) for the following startup.
            Startup Name: {$name}
            Industry: {$industry}
            Description: {$description}
            Funding Target: £{$target}
            Equity Structure: {$equity_structure}
            
            Respond ONLY with a JSON object containing a single key 'recommended_rate' with a numeric value (percentage). Example: {\"recommended_rate\": 8.5}";
            
            $aiResponse = LocalAIApi::createResponse([
                'input' => [['role' => 'system', 'content' => 'You are a professional financial analyst. Return JSON only.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
            ]);
            
            if (!empty($aiResponse['success'])) {
                $decoded = LocalAIApi::decodeJsonFromResponse($aiResponse);
                if (isset($decoded['recommended_rate'])) {
                    $recommended_return_rate = (float)$decoded['recommended_rate'];
                }
            }

            db()->beginTransaction();
            try {
                if ($existingStartup) {
                    // Update existing startup with new return rates if provided
                    $stmt = db()->prepare("UPDATE startups SET recommended_return_rate = ?, founder_return_rate = ? WHERE id = ?");
                    $stmt->execute([$recommended_return_rate, $founder_return_rate, $existingStartup['id']]);
                    
                    // Create a new round
                    $stmt = db()->prepare("INSERT INTO funding_rounds (startup_id, funding_goal, status) VALUES (?, ?, 'Active')");
                    $stmt->execute([$existingStartup['id'], $target]);
                    $final_id = $existingStartup['id'];
                } else {
                    // 1. Insert startup with new fields
                    $stmt = db()->prepare("INSERT INTO startups (name, description, industry, equity_structure, financial_doc_path, founder_id, funding_target, status, recommended_return_rate, founder_return_rate) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $description, $industry, $equity_structure, $financial_doc_path, $_SESSION['user_id'], $target, $status, $recommended_return_rate, $founder_return_rate]);
                    $new_startup_id = db()->lastInsertId();
                    
                    // 2. Insert initial funding round
                    $stmt = db()->prepare("INSERT INTO funding_rounds (startup_id, funding_goal, status) VALUES (?, ?, 'Active')");
                    $stmt->execute([$new_startup_id, $target]);
                    $final_id = $new_startup_id;
                }
                
                db()->commit();
                $success = "Startup successfully listed with a recommended return rate of " . number_format($recommended_return_rate, 2) . "%!";
                header("refresh:3;url=startup_details.php?id=" . $final_id);
            } catch (PDOException $e) {
                db()->rollBack();
                $error = "Database error: " . $e->getMessage();
            }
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
    <title><?= $existingStartup ? 'Start New Round' : 'Launch Startup' ?> — <?= htmlspecialchars($platformName) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/custom.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body style="display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 40px 20px;">

<div class="card" style="width: 100%; max-width: 650px;">
    <h2 style="margin-bottom: 10px;"><?= $existingStartup ? 'Start New Round for ' . htmlspecialchars($existingStartup['name']) : 'Launch Your Startup' ?></h2>
    <p style="color: var(--text-secondary); margin-bottom: 30px;">
        <?= $existingStartup ? 'Update your funding goal and return rates.' : 'Complete the form below to list your startup and receive a platform-calculated return rate recommendation.' ?>
    </p>

    <?php if ($error): ?>
        <div style="background: rgba(255, 0, 0, 0.1); border: 1px solid rgba(255, 0, 0, 0.3); color: #ff5555; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
            <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div style="background: rgba(0, 255, 0, 0.1); border: 1px solid rgba(0, 255, 0, 0.3); color: #55ff55; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
            <i class="fas fa-check-circle" style="margin-right: 8px;"></i> <?= htmlspecialchars($success) ?>
        </div>
    <?php else: ?>
        <form method="POST" enctype="multipart/form-data">
            <?php if (!$existingStartup): ?>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">Startup Name *</label>
                        <input type="text" name="name" required style="width: 100%; padding: 12px; border-radius: 12px; background: var(--surface-color); border: 1px solid var(--border-color); color: #fff;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">Industry *</label>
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
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">Description *</label>
                    <textarea name="description" placeholder="What does your startup do?" required style="width: 100%; padding: 12px; border-radius: 12px; background: var(--surface-color); border: 1px solid var(--border-color); color: #fff; height: 100px; resize: none;"></textarea>
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">Equity Structure *</label>
                    <textarea name="equity_structure" placeholder="Explain the distribution of ownership..." required style="width: 100%; padding: 12px; border-radius: 12px; background: var(--surface-color); border: 1px solid var(--border-color); color: #fff; height: 80px; resize: none;"></textarea>
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">Financial Documentation * (PDF, Images)</label>
                    <input type="file" name="financial_doc" required accept=".pdf,image/*" style="width: 100%; padding: 10px; border-radius: 12px; background: var(--surface-color); border: 1px dashed var(--border-color); color: #fff;">
                    <span style="font-size: 12px; color: var(--text-secondary); margin-top: 4px; display: block;">Upload revenue statements, projections, or balance sheets.</span>
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">Listing Type</label>
                    <select name="status" style="width: 100%; padding: 12px; border-radius: 12px; background: var(--surface-color); border: 1px solid var(--border-color); color: #fff;">
                        <option value="public">Public (Visible to all investors)</option>
                        <option value="private">Private (Invite-only)</option>
                    </select>
                </div>
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 25px;">
                <div>
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">Funding Target (£) *</label>
                    <input type="number" name="funding_target" min="50" step="50" required style="width: 100%; padding: 12px; border-radius: 12px; background: var(--surface-color); border: 1px solid var(--border-color); color: #fff;">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500;">Proposed Dividend (%) (Optional)</label>
                    <input type="number" name="founder_return_rate" min="0" max="100" step="0.1" placeholder="e.g. 8.5" style="width: 100%; padding: 12px; border-radius: 12px; background: var(--surface-color); border: 1px solid var(--border-color); color: #fff;">
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px; font-weight: 600; font-size: 16px;">
                <i class="fas fa-rocket" style="margin-right: 8px;"></i> <?= $existingStartup ? 'Launch New Round' : 'Launch Startup' ?>
            </button>
            <a href="<?= $existingStartup ? 'startup_details.php?id=' . $startup_id : 'dashboard.php' ?>" class="btn btn-secondary" style="width: 100%; padding: 15px; margin-top: 10px; display: block; text-align: center; text-decoration: none;">Cancel</a>
        </form>
    <?php endif; ?>
</div>

</body>
</html>
