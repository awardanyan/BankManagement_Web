<?php
require_once "includes/db_connect.php";
requireLogin();

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: index.php");
    exit();
}

$success_msg = "";
$error_msg = "";

// Handle POST actions for loan approval or rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $acc_id = isset($_POST['account_id']) ? (int)$_POST['account_id'] : 0;
    
    if ($action === 'approve_loan' && $acc_id > 0) {
        try {
            $pdo->beginTransaction();
            
            // 1. Fetch loan details
            $stmt = $pdo->prepare("SELECT * FROM accounts WHERE id = ? AND type = 'Loan' AND status = 'Pending'");
            $stmt->execute([$acc_id]);
            $loan = $stmt->fetch();
            
            if ($loan) {
                $user_id = $loan['user_id'];
                $amount = $loan['principal_amount'];
                
                // 2. Find primary current account
                $stmt_curr = $pdo->prepare("SELECT * FROM accounts WHERE user_id = ? AND type = 'Current' ORDER BY created_at ASC LIMIT 1");
                $stmt_curr->execute([$user_id]);
                $curr_acc = $stmt_curr->fetch();
                
                // If not found, create a fallback current account
                if (!$curr_acc) {
                    $new_curr_num = "AM" . date("y") . "0099" . str_pad(mt_rand(1, 99999), 5, "0", STR_PAD_LEFT);
                    $acc_stmt = $pdo->prepare("INSERT INTO accounts (account_number, user_id, balance, type) VALUES (?, ?, ?, 'Current')");
                    $acc_stmt->execute([$new_curr_num, $user_id, 0.00]);
                    $curr_acc_id = $pdo->lastInsertId();
                    
                    $curr_acc = [
                        'id' => $curr_acc_id,
                        'account_number' => $new_curr_num
                    ];
                }
                
                // 3. Update loan status to Active
                $stmt_up_loan = $pdo->prepare("UPDATE accounts SET status = 'Active' WHERE id = ?");
                $stmt_up_loan->execute([$acc_id]);
                
                // 4. Credit the primary current account
                $stmt_up_curr = $pdo->prepare("UPDATE accounts SET balance = balance + ? WHERE id = ?");
                $stmt_up_curr->execute([$amount, $curr_acc['id']]);
                
                // 5. Log transaction from loan account to current account
                $stmt_log_tx = $pdo->prepare("INSERT INTO transactions (sender_account_id, receiver_account_number, amount, purpose) VALUES (?, ?, ?, ?)");
                $stmt_log_tx->execute([$acc_id, $curr_acc['account_number'], $amount, "Վարկի տրամադրում (Հայտ #" . $acc_id . ")"]);
                
                $pdo->commit();
                $success_msg = "Վարկը հաջողությամբ հաստատվեց և փոխանցվեց " . $curr_acc['account_number'] . " ընթացիկ հաշվին:";
            } else {
                $pdo->rollBack();
                $error_msg = "Սխալ. Վարկային դիմումը չգտնվեց կամ արդեն հաստատված է:";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = "Սխալ տեղի ունեցավ հաստատման ժամանակ. " . $e->getMessage();
        }
    } elseif ($action === 'reject_loan' && $acc_id > 0) {
        try {
            $pdo->beginTransaction();
            
            // Update status to Closed
            $stmt_up_loan = $pdo->prepare("UPDATE accounts SET status = 'Closed' WHERE id = ? AND type = 'Loan' AND status = 'Pending'");
            $stmt_up_loan->execute([$acc_id]);
            
            if ($stmt_up_loan->rowCount() > 0) {
                $pdo->commit();
                $success_msg = "Վարկային դիմումը մերժվեց:";
            } else {
                $pdo->rollBack();
                $error_msg = "Սխալ. Վարկային դիմումը չգտնվեց կամ արդեն մշակված է:";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = "Սխալ տեղի ունեցավ մերժման ժամանակ. " . $e->getMessage();
        }
    }
}

// Fetch all users
$stmt_users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt_users->fetchAll();

// Fetch all accounts
$stmt_accs = $pdo->query("SELECT a.*, u.full_name, u.username FROM accounts a JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC");
$accounts = $stmt_accs->fetchAll();

// Fetch all transactions
$stmt_tx = $pdo->query("SELECT * FROM transactions ORDER BY transaction_date DESC LIMIT 50");
$transactions = $stmt_tx->fetchAll();

// Fetch pending loan accounts
$stmt_pending = $pdo->query("SELECT a.*, u.full_name, u.username FROM accounts a JOIN users u ON a.user_id = u.id WHERE a.type = 'Loan' AND a.status = 'Pending' ORDER BY a.created_at DESC");
$pending_loans = $stmt_pending->fetchAll();
?>
<!DOCTYPE html>
<html lang="hy">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ադմինիստրատորի Վահանակ | ԲԱՆԿ ԷԼԻՏ</title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .admin-section { margin-bottom: 50px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; background: var(--bg-card); border-radius: 12px; overflow: hidden; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid var(--border); }
        th { background: rgba(77, 163, 255, 0.1); color: var(--primary); font-weight: 600; }
        tr:hover { background: rgba(255, 255, 255, 0.03); }
        .badge-type { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; background: rgba(255, 255, 255, 0.1); }
        .badge-type.Loan { background: rgba(239, 68, 68, 0.2); color: #FCA5A5; }
        .badge-type.Current { background: rgba(16, 185, 129, 0.2); color: #6EE7B7; }
        .badge-type.Savings { background: rgba(77, 163, 255, 0.2); color: #93C5FD; }
    </style>
</head>
<body>

<?php include "includes/header.php"; ?>

<main class="container section">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px;">
        <h1 style="color: var(--primary);">Ադմինիստրատորի Վահանակ</h1>
    </div>

    <?php if ($success_msg): ?>
        <div class="card success-toast" style="border-color: var(--success); background: rgba(16, 185, 129, 0.1); margin-bottom: 30px; text-align: center; padding: 20px; border-radius: 12px;">
            <p style="color: var(--success); font-weight: 700; margin: 0;"><?php echo $success_msg; ?></p>
        </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="card error-toast" style="border-color: var(--error); background: rgba(239, 68, 68, 0.1); margin-bottom: 30px; text-align: center; padding: 20px; border-radius: 12px;">
            <p style="color: var(--error); font-weight: 700; margin: 0;"><?php echo $error_msg; ?></p>
        </div>
    <?php endif; ?>

    <!-- PENDING LOAN APPLICATIONS SECTION -->
    <div class="admin-section" style="background: rgba(245, 158, 11, 0.02); padding: 30px; border-radius: 20px; border: 1px solid rgba(245, 158, 11, 0.15); margin-bottom: 50px; backdrop-filter: blur(10px);">
        <h2 style="color: #F59E0B; display: flex; align-items: center; gap: 10px; font-size: 22px;">
            <span>⌛</span> Վարկային Հայտեր (Սպասում են հաստատման՝ <?php echo count($pending_loans); ?>)
        </h2>
        <?php if (count($pending_loans) == 0): ?>
            <p style="color: var(--accent-dim); margin-top: 15px; font-style: italic; font-size: 14px;">Այս պահին սպասող վարկային հայտեր չկան։</p>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="margin-top: 15px;">
                    <tr>
                        <th>Հաճախորդ</th>
                        <th>Վարկի Գումար</th>
                        <th>Տոկոսադրույք</th>
                        <th>Ամսական Վճար</th>
                        <th>Ժամկետ</th>
                        <th>Գործողություն</th>
                    </tr>
                    <?php foreach ($pending_loans as $pl): ?>
                    <tr>
                        <td>
                            <strong style="color: #fff; font-size: 14px;"><?php echo htmlspecialchars($pl['full_name']); ?></strong>
                            <br><small style="color:var(--accent-dim);">@<?php echo htmlspecialchars($pl['username']); ?></small>
                        </td>
                        <td style="font-weight: 700; color: #fff;"><?php echo number_format($pl['principal_amount'], 2); ?> ֏</td>
                        <td style="color: var(--primary); font-weight: 600;"><?php echo $pl['interest_rate']; ?>%</td>
                        <td style="color: var(--error); font-weight: 600;"><?php echo number_format($pl['monthly_payment'], 2); ?> ֏</td>
                        <td style="color: var(--accent-dim);"><?php echo $pl['duration_months']; ?> ամիս</td>
                        <td>
                            <div style="display: flex; gap: 10px;">
                                <form method="POST" action="" style="margin: 0;" onsubmit="return confirm('Համոզվա՞ծ եք, որ ցանկանում եք հաստատել այս վարկը:');">
                                    <input type="hidden" name="action" value="approve_loan">
                                    <input type="hidden" name="account_id" value="<?php echo $pl['id']; ?>">
                                    <button type="submit" class="btn btn-primary" style="padding: 8px 16px; font-size: 12px; background: var(--success); box-shadow: none; height: auto;">Հաստատել</button>
                                </form>
                                <form method="POST" action="" style="margin: 0;" onsubmit="return confirm('Համոզվա՞ծ եք, որ ցանկանում եք մերժել այս վարկը:');">
                                    <input type="hidden" name="action" value="reject_loan">
                                    <input type="hidden" name="account_id" value="<?php echo $pl['id']; ?>">
                                    <button type="submit" class="btn btn-outline" style="padding: 8px 16px; font-size: 12px; border-color: var(--error); color: var(--error); height: auto;">Մերժել</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="admin-section">
        <h2>👥 Օգտատերեր (<?php echo count($users); ?>)</h2>
        <div style="overflow-x: auto;">
            <table>
                <tr>
                    <th>ID</th>
                    <th>Օգտանուն</th>
                    <th>Լրիվ Անուն</th>
                    <th>Անձնագիր</th>
                    <th>Հեռախոս</th>
                    <th>Էլ. Հասցե</th>
                    <th>Գրանցման Ամսաթիվ</th>
                </tr>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?php echo $u['id']; ?></td>
                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                    <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($u['passport_series'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($u['phone_number'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                    <td><?php echo $u['created_at']; ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <div class="admin-section">
        <h2>💳 Բոլոր Հաշիվները և Վարկերը</h2>
        <div style="overflow-x: auto;">
            <table>
                <tr>
                    <th>Հաշվեհամար</th>
                    <th>Հաճախորդ</th>
                    <th>Տեսակ</th>
                    <th>Մնացորդ</th>
                    <th>Տոկոսադրույք</th>
                    <th>Կարգավիճակ</th>
                </tr>
                <?php foreach ($accounts as $a): ?>
                <tr>
                    <td><?php echo $a['account_number']; ?></td>
                    <td><?php echo htmlspecialchars($a['full_name']); ?> <br><small style="color:var(--accent-dim);">@<?php echo htmlspecialchars($a['username']); ?></small></td>
                    <td><span class="badge-type <?php echo $a['type']; ?>"><?php echo $a['type']; ?></span></td>
                    <td style="font-weight: 700;"><?php echo number_format($a['balance'], 2); ?> ֏</td>
                    <td><?php echo $a['interest_rate']; ?>%</td>
                    <td>
                        <?php if ($a['status'] === 'Active'): ?>
                            <span style="font-size: 11px; font-weight: 700; color: #10B981; background: rgba(16, 185, 129, 0.1); padding: 3px 8px; border-radius: 12px;">Ակտիվ</span>
                        <?php elseif ($a['status'] === 'Pending'): ?>
                            <span style="font-size: 11px; font-weight: 700; color: #F59E0B; background: rgba(245, 158, 11, 0.1); padding: 3px 8px; border-radius: 12px;">⌛ Սպասում</span>
                        <?php else: ?>
                            <span style="font-size: 11px; font-weight: 700; color: #ef4444; background: rgba(239, 68, 68, 0.1); padding: 3px 8px; border-radius: 12px;">Մերժված</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <div class="admin-section">
        <h2>🔄 Վերջին Գործարքներ (Տրանզակցիաներ)</h2>
        <div style="overflow-x: auto;">
            <table>
                <tr>
                    <th>ID</th>
                    <th>Ուղարկողի Հաշիվ (ID)</th>
                    <th>Ստացողի Հաշվեհամար</th>
                    <th>Գումար</th>
                    <th>Նպատակ</th>
                    <th>Ամսաթիվ</th>
                </tr>
                <?php foreach ($transactions as $t): ?>
                <tr>
                    <td><?php echo $t['id']; ?></td>
                    <td><?php echo $t['sender_account_id']; ?></td>
                    <td><?php echo htmlspecialchars($t['receiver_account_number']); ?></td>
                    <td style="color: var(--success); font-weight: bold;"><?php echo number_format($t['amount'], 2); ?> ֏</td>
                    <td><?php echo htmlspecialchars($t['purpose']); ?></td>
                    <td><?php echo $t['transaction_date']; ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
</main>

<?php include "includes/footer.php"; ?>

</body>
</html>
<?php
require_once "includes/db_connect.php";
requireLogin();

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: index.php");
    exit();
}

$success_msg = "";
$error_msg = "";

// Handle POST actions for loan approval or rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $acc_id = isset($_POST['account_id']) ? (int)$_POST['account_id'] : 0;
    
    if ($action === 'approve_loan' && $acc_id > 0) {
        try {
            $pdo->beginTransaction();
            
            // 1. Fetch loan details
            $stmt = $pdo->prepare("SELECT * FROM accounts WHERE id = ? AND type = 'Loan' AND status = 'Pending'");
            $stmt->execute([$acc_id]);
            $loan = $stmt->fetch();
            
            if ($loan) {
                $user_id = $loan['user_id'];
                $amount = $loan['principal_amount'];
                
                // 2. Find primary current account
                $stmt_curr = $pdo->prepare("SELECT * FROM accounts WHERE user_id = ? AND type = 'Current' ORDER BY created_at ASC LIMIT 1");
                $stmt_curr->execute([$user_id]);
                $curr_acc = $stmt_curr->fetch();
                
                // If not found, create a fallback current account
                if (!$curr_acc) {
                    $new_curr_num = "AM" . date("y") . "0099" . str_pad(mt_rand(1, 99999), 5, "0", STR_PAD_LEFT);
                    $acc_stmt = $pdo->prepare("INSERT INTO accounts (account_number, user_id, balance, type) VALUES (?, ?, ?, 'Current')");
                    $acc_stmt->execute([$new_curr_num, $user_id, 0.00]);
                    $curr_acc_id = $pdo->lastInsertId();
                    
                    $curr_acc = [
                        'id' => $curr_acc_id,
                        'account_number' => $new_curr_num
                    ];
                }
                
                // 3. Update loan status to Active
                $stmt_up_loan = $pdo->prepare("UPDATE accounts SET status = 'Active' WHERE id = ?");
                $stmt_up_loan->execute([$acc_id]);
                
                // 4. Credit the primary current account
                $stmt_up_curr = $pdo->prepare("UPDATE accounts SET balance = balance + ? WHERE id = ?");
                $stmt_up_curr->execute([$amount, $curr_acc['id']]);
                
                // 5. Log transaction from loan account to current account
                $stmt_log_tx = $pdo->prepare("INSERT INTO transactions (sender_account_id, receiver_account_number, amount, purpose) VALUES (?, ?, ?, ?)");
                $stmt_log_tx->execute([$acc_id, $curr_acc['account_number'], $amount, "Վարկի տրամադրում (Հայտ #" . $acc_id . ")"]);
                
                $pdo->commit();
                $success_msg = "Վարկը հաջողությամբ հաստատվեց և փոխանցվեց " . $curr_acc['account_number'] . " ընթացիկ հաշվին:";
            } else {
                $pdo->rollBack();
                $error_msg = "Սխալ. Վարկային դիմումը չգտնվեց կամ արդեն հաստատված է:";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = "Սխալ տեղի ունեցավ հաստատման ժամանակ. " . $e->getMessage();
        }
    } elseif ($action === 'reject_loan' && $acc_id > 0) {
        try {
            $pdo->beginTransaction();
            
            // Update status to Closed
            $stmt_up_loan = $pdo->prepare("UPDATE accounts SET status = 'Closed' WHERE id = ? AND type = 'Loan' AND status = 'Pending'");
            $stmt_up_loan->execute([$acc_id]);
            
            if ($stmt_up_loan->rowCount() > 0) {
                $pdo->commit();
                $success_msg = "Վարկային դիմումը մերժվեց:";
            } else {
                $pdo->rollBack();
                $error_msg = "Սխալ. Վարկային դիմումը չգտնվեց կամ արդեն մշակված է:";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = "Սխալ տեղի ունեցավ մերժման ժամանակ. " . $e->getMessage();
        }
    }
}

// Fetch all users
$stmt_users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt_users->fetchAll();

// Fetch all accounts
$stmt_accs = $pdo->query("SELECT a.*, u.full_name, u.username FROM accounts a JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC");
$accounts = $stmt_accs->fetchAll();

// Fetch all transactions
$stmt_tx = $pdo->query("SELECT * FROM transactions ORDER BY transaction_date DESC LIMIT 50");
$transactions = $stmt_tx->fetchAll();

// Fetch pending loan accounts
$stmt_pending = $pdo->query("SELECT a.*, u.full_name, u.username FROM accounts a JOIN users u ON a.user_id = u.id WHERE a.type = 'Loan' AND a.status = 'Pending' ORDER BY a.created_at DESC");
$pending_loans = $stmt_pending->fetchAll();
?>
<!DOCTYPE html>
<html lang="hy">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ադմինիստրատորի Վահանակ | ԲԱՆԿ ԷԼԻՏ</title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .admin-section { margin-bottom: 50px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; background: var(--bg-card); border-radius: 12px; overflow: hidden; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid var(--border); }
        th { background: rgba(77, 163, 255, 0.1); color: var(--primary); font-weight: 600; }
        tr:hover { background: rgba(255, 255, 255, 0.03); }
        .badge-type { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; background: rgba(255, 255, 255, 0.1); }
        .badge-type.Loan { background: rgba(239, 68, 68, 0.2); color: #FCA5A5; }
        .badge-type.Current { background: rgba(16, 185, 129, 0.2); color: #6EE7B7; }
        .badge-type.Savings { background: rgba(77, 163, 255, 0.2); color: #93C5FD; }
    </style>
</head>
<body>

<?php include "includes/header.php"; ?>

<main class="container section">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px;">
        <h1 style="color: var(--primary);">Ադմինիստրատորի Վահանակ</h1>
    </div>

    <?php if ($success_msg): ?>
        <div class="card success-toast" style="border-color: var(--success); background: rgba(16, 185, 129, 0.1); margin-bottom: 30px; text-align: center; padding: 20px; border-radius: 12px;">
            <p style="color: var(--success); font-weight: 700; margin: 0;"><?php echo $success_msg; ?></p>
        </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="card error-toast" style="border-color: var(--error); background: rgba(239, 68, 68, 0.1); margin-bottom: 30px; text-align: center; padding: 20px; border-radius: 12px;">
            <p style="color: var(--error); font-weight: 700; margin: 0;"><?php echo $error_msg; ?></p>
        </div>
    <?php endif; ?>

    <!-- PENDING LOAN APPLICATIONS SECTION -->
    <div class="admin-section" style="background: rgba(245, 158, 11, 0.02); padding: 30px; border-radius: 20px; border: 1px solid rgba(245, 158, 11, 0.15); margin-bottom: 50px; backdrop-filter: blur(10px);">
        <h2 style="color: #F59E0B; display: flex; align-items: center; gap: 10px; font-size: 22px;">
            <span>⌛</span> Վարկային Հայտեր (Սպասում են հաստատման՝ <?php echo count($pending_loans); ?>)
        </h2>
        <?php if (count($pending_loans) == 0): ?>
            <p style="color: var(--accent-dim); margin-top: 15px; font-style: italic; font-size: 14px;">Այս պահին սպասող վարկային հայտեր չկան։</p>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="margin-top: 15px;">
                    <tr>
                        <th>Հաճախորդ</th>
                        <th>Վարկի Գումար</th>
                        <th>Տոկոսադրույք</th>
                        <th>Ամսական Վճար</th>
                        <th>Ժամկետ</th>
                        <th>Գործողություն</th>
                    </tr>
                    <?php foreach ($pending_loans as $pl): ?>
                    <tr>
                        <td>
                            <strong style="color: #fff; font-size: 14px;"><?php echo htmlspecialchars($pl['full_name']); ?></strong>
                            <br><small style="color:var(--accent-dim);">@<?php echo htmlspecialchars($pl['username']); ?></small>
                        </td>
                        <td style="font-weight: 700; color: #fff;"><?php echo number_format($pl['principal_amount'], 2); ?> ֏</td>
                        <td style="color: var(--primary); font-weight: 600;"><?php echo $pl['interest_rate']; ?>%</td>
                        <td style="color: var(--error); font-weight: 600;"><?php echo number_format($pl['monthly_payment'], 2); ?> ֏</td>
                        <td style="color: var(--accent-dim);"><?php echo $pl['duration_months']; ?> ամիս</td>
                        <td>
                            <div style="display: flex; gap: 10px;">
                                <form method="POST" action="" style="margin: 0;" onsubmit="return confirm('Համոզվա՞ծ եք, որ ցանկանում եք հաստատել այս վարկը:');">
                                    <input type="hidden" name="action" value="approve_loan">
                                    <input type="hidden" name="account_id" value="<?php echo $pl['id']; ?>">
                                    <button type="submit" class="btn btn-primary" style="padding: 8px 16px; font-size: 12px; background: var(--success); box-shadow: none; height: auto;">Հաստատել</button>
                                </form>
                                <form method="POST" action="" style="margin: 0;" onsubmit="return confirm('Համոզվա՞ծ եք, որ ցանկանում եք մերժել այս վարկը:');">
                                    <input type="hidden" name="action" value="reject_loan">
                                    <input type="hidden" name="account_id" value="<?php echo $pl['id']; ?>">
                                    <button type="submit" class="btn btn-outline" style="padding: 8px 16px; font-size: 12px; border-color: var(--error); color: var(--error); height: auto;">Մերժել</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="admin-section">
        <h2>👥 Օգտատերեր (<?php echo count($users); ?>)</h2>
        <div style="overflow-x: auto;">
            <table>
                <tr>
                    <th>ID</th>
                    <th>Օգտանուն</th>
                    <th>Լրիվ Անուն</th>
                    <th>Անձնագիր</th>
                    <th>Հեռախոս</th>
                    <th>Էլ. Հասցե</th>
                    <th>Գրանցման Ամսաթիվ</th>
                </tr>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?php echo $u['id']; ?></td>
                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                    <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($u['passport_series'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($u['phone_number'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                    <td><?php echo $u['created_at']; ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <div class="admin-section">
        <h2>💳 Բոլոր Հաշիվները և Վարկերը</h2>
        <div style="overflow-x: auto;">
            <table>
                <tr>
                    <th>Հաշվեհամար</th>
                    <th>Հաճախորդ</th>
                    <th>Տեսակ</th>
                    <th>Մնացորդ</th>
                    <th>Տոկոսադրույք</th>
                    <th>Կարգավիճակ</th>
                </tr>
                <?php foreach ($accounts as $a): ?>
                <tr>
                    <td><?php echo $a['account_number']; ?></td>
                    <td><?php echo htmlspecialchars($a['full_name']); ?> <br><small style="color:var(--accent-dim);">@<?php echo htmlspecialchars($a['username']); ?></small></td>
                    <td><span class="badge-type <?php echo $a['type']; ?>"><?php echo $a['type']; ?></span></td>
                    <td style="font-weight: 700;"><?php echo number_format($a['balance'], 2); ?> ֏</td>
                    <td><?php echo $a['interest_rate']; ?>%</td>
                    <td>
                        <?php if ($a['status'] === 'Active'): ?>
                            <span style="font-size: 11px; font-weight: 700; color: #10B981; background: rgba(16, 185, 129, 0.1); padding: 3px 8px; border-radius: 12px;">Ակտիվ</span>
                        <?php elseif ($a['status'] === 'Pending'): ?>
                            <span style="font-size: 11px; font-weight: 700; color: #F59E0B; background: rgba(245, 158, 11, 0.1); padding: 3px 8px; border-radius: 12px;">⌛ Սպասում</span>
                        <?php else: ?>
                            <span style="font-size: 11px; font-weight: 700; color: #ef4444; background: rgba(239, 68, 68, 0.1); padding: 3px 8px; border-radius: 12px;">Մերժված</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <div class="admin-section">
        <h2>🔄 Վերջին Գործարքներ (Տրանզակցիաներ)</h2>
        <div style="overflow-x: auto;">
            <table>
                <tr>
                    <th>ID</th>
                    <th>Ուղարկողի Հաշիվ (ID)</th>
                    <th>Ստացողի Հաշվեհամար</th>
                    <th>Գումար</th>
                    <th>Նպատակ</th>
                    <th>Ամսաթիվ</th>
                </tr>
                <?php foreach ($transactions as $t): ?>
                <tr>
                    <td><?php echo $t['id']; ?></td>
                    <td><?php echo $t['sender_account_id']; ?></td>
                    <td><?php echo htmlspecialchars($t['receiver_account_number']); ?></td>
                    <td style="color: var(--success); font-weight: bold;"><?php echo number_format($t['amount'], 2); ?> ֏</td>
                    <td><?php echo htmlspecialchars($t['purpose']); ?></td>
                    <td><?php echo $t['transaction_date']; ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
</main>

<?php include "includes/footer.php"; ?>

</body>
</html>
