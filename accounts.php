<?php
// ==========================================
// ՕԳՏԱՏԻՐՈՋ ՀԱՇԻՎՆԵՐԻ ԿԱՌԱՎԱՐՈՒՄ (ACCOUNTS.PHP)
// ==========================================

// 1. Միացնում ենք տվյալների բազայի կապը (db_connect.php)
require_once "includes/db_connect.php";

// 2. Ստուգում ենք՝ արդյոք օգտատերը մուտք գործել է (եթե ոչ, ապա տեղափոխում ենք login.php)
requireLogin();

// 3. Պահպանում ենք օգտատիրոջ ID-ն սեսիայից
$user_id = $_SESSION['user_id'];

// ==========================================
// ՆՈՐ ՀԱՇԻՎ ԲԱՑԵԼՈՒ ՏՐԱՄԱԲԱՆՈՒԹՅՈՒՆ (POST REQUEST)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'open_account') {
    // Որոշում ենք հաշվի տեսակը. լռելյայն այն 'Current' (Ընթացիկ) է
    $type = isset($_POST['account_type']) ? $_POST['account_type'] : 'Current';
    
    // Գեներացնում ենք նոր հաշվեհամար՝ AM + տարեթիվ + 0044 + 5 նիշ պատահական թիվ
    $account_num = "AM" . date("y") . "0044" . str_pad(mt_rand(1, 99999), 5, "0", STR_PAD_LEFT);
    
    try {
        // Եթե օգտատերը ընտրել է Խնայողական (Savings) հաշիվ
        if ($type === 'Savings') {
            // Գրանցում ենք նոր խնայողական հաշիվը 7.5% տարեկան տոկոսով և 1 տարի ժամկետով (expiry_date)
            $acc_stmt = $pdo->prepare("INSERT INTO accounts (account_number, user_id, balance, type, principal_amount, interest_rate, expiry_date) VALUES (?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 1 YEAR))");
            $acc_stmt->execute([$account_num, $user_id, 0.00, 'Savings', 0.00, 7.5]);
            $_SESSION['app_success'] = "Շնորհավորում ենք: Նոր Խնայողական հաշիվը (7.5%) հաջողությամբ բացվեց:";
        } else {
            // Եթե օգտատերը ընտրել է Ընթացիկ (Current) հաշիվ
            $acc_stmt = $pdo->prepare("INSERT INTO accounts (account_number, user_id, balance, type) VALUES (?, ?, ?, ?)");
            $acc_stmt->execute([$account_num, $user_id, 0.00, 'Current']);
            $_SESSION['app_success'] = "Շնորհավորում ենք: Նոր Ընթացիկ հաշիվը հաջողությամբ բացվեց:";
        }
        header("Location: accounts.php");
        exit();
    } catch (PDOException $e) {
        // Եթե բազայում չկան լրացուցիչ սյուներ (նախնական տարբերակի դեպքում), փորձում ենք ավելի պարզ INSERT անել
        try {
            $acc_stmt = $pdo->prepare("INSERT INTO accounts (account_number, user_id, balance, type) VALUES (?, ?, ?, ?)");
            $acc_stmt->execute([$account_num, $user_id, 0.00, $type]);
            $_SESSION['app_success'] = "Շնորհավորում ենք: Նոր հաշիվը հաջողությամբ բացվեց:";
            header("Location: accounts.php");
            exit();
        } catch (PDOException $ex) {
            $_SESSION['app_success'] = "Սխալ տեղի ունեցավ հաշիվը բացելիս: " . $ex->getMessage();
        }
    }
}

// ==========================================
// ՏՎՅԱԼՆԵՐԻ ԸՆՏՐՈՒԹՅՈՒՆ (SELECT) ԵՎ ՍՏԱՏԻՍՏԻԿԱՅԻ ՀԱՇՎԱՐԿ
// ==========================================

// 1. Բազայից վերցնում ենք տվյալ օգտատիրոջ բոլոր հաշիվները՝ դասավորելով ըստ ստեղծման ամսաթվի
$account_stmt = $pdo->prepare("SELECT * FROM accounts WHERE user_id = ? ORDER BY created_at DESC");
$account_stmt->execute([$user_id]);
$user_accounts = $account_stmt->fetchAll();

// 2. Մանրամասն ստատիստիկայի հաշվարկ (մնացորդներ և պարտքեր)
$total_assets = 0; // Ընդհանուր դրական մնացորդները
$total_debt = 0;   // Ընդհանուր վարկային պարտքերը
foreach($user_accounts as $acc) {
    if($acc['status'] === 'Active') {
        if ($acc['balance'] >= 0) {
            $total_assets += $acc['balance']; // Գումարում ենք ակտիվների մեջ
        } else {
            $total_debt += abs($acc['balance']); // Ավելացնում ենք պարտքերի մեջ
        }
    }
}
$net_balance = $total_assets - $total_debt; // Զուտ մնացորդը

// 3. Հաջողության մասին ծանուցումների (Toast/Notification) կառավարում սեսիայի միջոցով
$app_success = "";
if (isset($_SESSION['app_success'])) {
    $app_success = $_SESSION['app_success'];
    unset($_SESSION['app_success']); // Ջնջում ենք, որ հաջորդ անգամ չերևա
}
?>
<!DOCTYPE html>
<html lang="hy">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Իմ Հաշիվները | ԲԱՆԿ ԷԼԻՏ</title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .dashboard-grid { display: grid; grid-template-columns: 2.2fr 1fr; gap: 30px; margin-top: 40px; }
        .stat-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: var(--bg-card); padding: 25px; border-radius: 20px; border: 1px solid var(--border); text-align: center; }
        .stat-card h4 { color: var(--accent-dim); font-size: 14px; margin-bottom: 10px; }
        .stat-card .val { font-size: 24px; font-weight: 700; color: #fff; }
        
        /* Product Specific Styles */
        .product-card { padding: 30px; position: relative; overflow: hidden; height: auto; }
        .p-type { display: inline-block; font-size: 12px; font-weight: 700; text-transform: uppercase; margin-bottom: 15px; color: var(--primary); }
        .p-info { margin: 20px 0; border-top: 1px solid var(--border); padding-top: 20px; }
        .p-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 13px; color: var(--accent-dim); }
        .p-row strong { color: #fff; }

        .card-savings { background: linear-gradient(135deg, #10b98111, #070b18) !important; border-color: #10b98144 !important; }
        .card-loan { background: linear-gradient(135deg, #ef444411, #070b18) !important; border-color: #ef444444 !important; }
        .card-card { background: linear-gradient(135deg, #3b82f611, #070b18) !important; border-color: #3b82f644 !important; }

        @media (max-width: 1000px) { .dashboard-grid { grid-template-columns: 1fr; } .stat-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<?php include "includes/header.php"; ?>

<main class="container section">
    <?php if ($app_success): ?>
        <div class="card success-toast" style="border-color: var(--success); background: rgba(16, 185, 129, 0.1); margin-bottom: 40px; text-align: center; animation: slideDown 0.5s ease-out;">
            <p style="color: var(--success); font-weight: 700;"><?php echo $app_success; ?></p>
        </div>
    <?php endif; ?>

    <h1 class="section-title" style="text-align: left; margin-bottom: 40px;">Բարի գալուստ, <?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : 'Հաճախորդ'; ?></h1>

    <div class="stat-grid" style="grid-template-columns: repeat(2, 1fr);">
        <div class="stat-card">
            <h4>Մնացորդ</h4>
            <div class="val" style="color: var(--success);"><?php echo number_format($total_assets, 2); ?> ֏</div>
        </div>
        <div class="stat-card">
            <h4>Վարկային պարտք</h4>
            <div class="val" style="color: var(--error);"><?php echo number_format($total_debt, 2); ?> ֏</div>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="main-panel">
            <h3 style="margin-bottom: 25px;">Ֆինանսական Տվյալներ</h3>
            <div class="features-grid">
                <?php foreach ($user_accounts as $acc): 
                    // Խնայողական հաշվի անվանման որոշում. եթե մայր գումարը (principal_amount) 0-ից մեծ է, ապա այն ժամկետային Ավանդ է, հակառակ դեպքում՝ սովորական Խնայողական հաշիվ
                    $type_label = ($acc['type'] == 'Savings') ? (($acc['principal_amount'] > 0) ? 'Ավանդ' : 'Խնայողական') : (($acc['type'] == 'Loan') ? 'Վարկ' : (($acc['type'] == 'Card') ? 'Քարտ' : 'Ընթացիկ'));
                    $card_style_override = '';
                    $card_class = ($acc['type'] == 'Savings') ? 'card-savings' : (($acc['type'] == 'Loan') ? 'card-loan' : (($acc['type'] == 'Card') ? 'card-card' : ''));
                    
                    if ($acc['status'] === 'Pending') {
                        $card_style_override = 'style="border-color: #f59e0b55; background: linear-gradient(135deg, rgba(245, 158, 11, 0.05), #070b18) !important;"';
                    } elseif ($acc['status'] === 'Closed') {
                        $card_style_override = 'style="border-color: #ef444455; background: linear-gradient(135deg, rgba(239, 68, 68, 0.05), #070b18) !important;"';
                    }
                ?>
                    <div class="card product-card <?php echo $card_class; ?>" <?php echo $card_style_override; ?>>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <div class="p-type" style="margin-bottom: 0;"><?php echo $type_label; ?></div>
                            <?php if ($acc['status'] === 'Pending'): ?>
                                <span style="font-size: 11px; font-weight: 700; color: #F59E0B; background: rgba(245, 158, 11, 0.1); padding: 3px 8px; border-radius: 12px;">⌛ Սպասման մեջ</span>
                            <?php elseif ($acc['status'] === 'Closed'): ?>
                                <span style="font-size: 11px; font-weight: 700; color: #ef4444; background: rgba(239, 68, 68, 0.1); padding: 3px 8px; border-radius: 12px;">❌ Մերժված</span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size: 26px; font-weight: 800; margin-bottom: 5px;"><?php echo number_format($acc['balance'], 2); ?> ֏</div>
                        <div style="font-size: 13px; color: var(--accent-dim);">Համար՝ <?php echo $acc['account_number']; ?></div>

                        <div class="p-info">
                            <?php if ($acc['type'] == 'Savings'): ?>
                                <div class="p-row">
                                    <span>Մայր գումար</span>
                                    <strong><?php echo number_format($acc['principal_amount'], 2); ?> ֏</strong>
                                </div>
                                <div class="p-row">
                                    <span>Տոկոսադրույք</span>
                                    <strong style="color: var(--success);"><?php echo $acc['interest_rate']; ?>%</strong>
                                </div>
                                <div class="p-row">
                                    <span>Վերջնաժամկետ</span>
                                    <strong><?php echo date('d.m.Y', strtotime($acc['expiry_date'])); ?></strong>
                                </div>
                            <?php elseif ($acc['type'] == 'Loan'): ?>
                                <div class="p-row">
                                    <span>Վարկի գումար</span>
                                    <strong><?php echo number_format($acc['principal_amount'], 2); ?> ֏</strong>
                                </div>
                                <div class="p-row">
                                    <span>Ամսական վճար</span>
                                    <strong style="color: var(--error);"><?php echo number_format($acc['monthly_payment'], 2); ?> ֏</strong>
                                </div>
                                <div class="p-row">
                                    <span>Մարման ժամկետ</span>
                                    <strong><?php echo date('d.m.Y', strtotime($acc['expiry_date'])); ?></strong>
                                </div>
                            <?php elseif ($acc['type'] == 'Card'): ?>
                                <div class="p-row">
                                    <span>Քարտի տեսակ</span>
                                    <strong>Դեբետային</strong>
                                </div>
                                <div class="p-row">
                                    <span>Սպասարկում</span>
                                    <strong style="color: var(--success);">Անվճար</strong>
                                </div>
                                <div class="p-row">
                                    <span>Գործողության ժամկետ</span>
                                    <strong><?php echo date('m/y', strtotime($acc['expiry_date'])); ?></strong>
                                </div>
                            <?php else: ?>
                                <p style="font-size: 12px; color: var(--accent-dim);">Սա Ձեր հիմնական հաշիվն է փոխանցումների համար:</p>
                            <?php endif; ?>
                        </div>
                        
                        <div style="margin-top: 15px; display: flex; gap: 10px;">
                            <?php if ($acc['type'] == 'Loan' && $acc['status'] == 'Active'): ?>
                                <a href="repay_loan.php?id=<?php echo $acc['id']; ?>" class="btn btn-primary" style="padding: 8px 15px; font-size: 12px; height: auto; background: var(--success); border-color: var(--success); box-shadow: none;">Մարել</a>
                            <?php endif; ?>
                            <a href="transfer.php" class="btn btn-outline" style="padding: 8px 15px; font-size: 12px; height: auto;">Մանրամասներ</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="side-panel">
            <h3 style="margin-bottom: 20px;">Արագ Գործողություններ</h3>
            <div class="card" style="padding: 25px;">
                <a href="transfer.php" class="btn btn-primary" style="width: 100%; margin-bottom: 15px;">Նոր Փոխանցում</a>
                <a href="transactions.php" class="btn btn-outline" style="width: 100%; margin-bottom: 15px;">Գործարքների Պատմություն</a>
                <a href="index.php#offers" class="btn btn-outline" style="width: 100%; margin-bottom: 15px;">Նոր Ավանդ կամ Վարկ</a>

                <hr style="border: none; border-top: 1px solid var(--border); margin: 15px 0;">
                
                <form method="POST" action="accounts.php" onsubmit="return confirm('Համոզվա՞ծ եք, որ ցանկանում եք բացել նոր հաշիվ:');">
                    <input type="hidden" name="action" value="open_account">
                    <div class="form-group" style="margin-bottom: 15px;">
                        <label style="font-size: 13px; color: var(--accent-dim); display: block; margin-bottom: 5px;">Ընտրեք հաշվի տեսակը</label>
                        <select name="account_type" style="width: 100%; padding: 10px; border-radius: 8px; background: var(--bg); color: #fff; border: 1px solid var(--border); outline: none; cursor: pointer;">
                            <option value="Current">Ընթացիկ (Ստանդարտ)</option>
                            <option value="Savings">Խնայողական (7.5% տոկոսով)</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%; background: var(--success);">Բացել Հաշիվ</button>
                </form>
            </div>
        </div>
    </div>
</main>

<?php include "includes/footer.php"; ?>

</body>
</html>