<?php
// ==========================================
// ՎԱՐԿԵՐԻ ՄԱՐՈՒՄ (REPAY_LOAN.PHP)
// ==========================================

// 1. Միացնում ենք բազայի կապը և ստուգում մուտքը
require_once "includes/db_connect.php";
requireLogin();

$user_id = $_SESSION['user_id'];
$loan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0; // Ստանում ենք վարկի ID-ն URL-ից
$error = "";

// 2. Բազայից վերցնում ենք վարկի մանրամասները (պետք է պատկանի տվյալ օգտատիրոջը, լինի Loan տեսակի և Active կարգավիճակում)
$loan_stmt = $pdo->prepare("SELECT * FROM accounts WHERE id = ? AND user_id = ? AND type = 'Loan' AND status = 'Active'");
$loan_stmt->execute([$loan_id, $user_id]);
$loan = $loan_stmt->fetch();

// Եթե վարկը չգտնվեց, տեղափոխում ենք հաշիվների էջ
if (!$loan) {
    header("Location: accounts.php");
    exit();
}

// Հաշվում ենք մնացորդ պարտքը (որը բազայում պահվում է բացասական թվով)
$remaining_debt = abs($loan['balance']);

// 3. Բազայից ընտրում ենք օգտատիրոջ ակտիվ Ընթացիկ (Current) հաշիվները, որոնցից կարող է կատարվել վճարումը
$curr_stmt = $pdo->prepare("SELECT * FROM accounts WHERE user_id = ? AND type = 'Current' AND status = 'Active'");
$curr_stmt->execute([$user_id]);
$current_accounts = $curr_stmt->fetchAll();

// ==========================================
// ՎՃԱՐՄԱՆ ԳՈՐԾԸՆԹԱՑԻ ՄՇԱԿՈՒՄ (POST REQUEST)
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sender_id = (int)$_POST['sender_account_id']; // Ընթացիկ հաշվի ID-ն, որից կատարվում է վճարումը
    $amount = (float)$_POST['amount']; // Մարման գումարը

    // Ստուգում ենք վճարող հաշիվը և դրա պատկանելիությունը
    $sender_stmt = $pdo->prepare("SELECT * FROM accounts WHERE id = ? AND user_id = ? AND type = 'Current' AND status = 'Active'");
    $sender_stmt->execute([$sender_id, $user_id]);
    $sender = $sender_stmt->fetch();

    // ==========================================
    // ՎԱՎԵՐԱՑՈՒՄՆԵՐ (VALIDATIONS)
    // ==========================================
    if (!$sender) {
        $error = "Սխալ վճարող հաշիվ:";
    } elseif ($amount <= 0) {
        $error = "Գումարը պետք է լինի դրական:";
    } elseif ($amount > $sender['balance']) {
        $error = "Վճարող հաշվին չկա բավարար միջոցներ:";
    } elseif ($amount > $remaining_debt) {
        $error = "Մարման գումարը չի կարող գերազանցել վարկի մնացորդը (" . number_format($remaining_debt, 2) . " ֏):";
    } else {
        // ==========================================
        // ՄԱՐՄԱՆ ԳՈՐԾԱՐՔԸ ՏՐԱՆԶԱԿՑԻԱՅՈՎ
        // ==========================================
        try {
            $pdo->beginTransaction();

            // Ա. Պակասեցնում ենք գումարը Ընթացիկ հաշվից
            $update_sender = $pdo->prepare("UPDATE accounts SET balance = balance - ? WHERE id = ?");
            $update_sender->execute([$amount, $sender_id]);

            // Բ. Ավելացնում ենք գումարը վարկային հաշվին (բացասական մնացորդը մոտեցնելով 0-ի)
            $new_loan_balance = $loan['balance'] + $amount;
            
            // Ստուգում ենք կլորացման հնարավոր սխալները
            if ($new_loan_balance >= -0.01 && $new_loan_balance <= 0.01) {
                $new_loan_balance = 0.00;
            }

            // Եթե վարկն ամբողջությամբ մարվել է
            if ($new_loan_balance >= 0) {
                $new_loan_balance = 0.00;
                // Փոխում ենք կարգավիճակը Closed (Մարված)
                $update_loan = $pdo->prepare("UPDATE accounts SET balance = ?, status = 'Closed' WHERE id = ?");
                $update_loan->execute([$new_loan_balance, $loan_id]);
                $success_msg = "Շնորհավորում ենք: Վարկն ամբողջությամբ մարվել է:";
            } else {
                // Եթե մասնակի է մարվել
                $update_loan = $pdo->prepare("UPDATE accounts SET balance = ? WHERE id = ?");
                $update_loan->execute([$new_loan_balance, $loan_id]);
                $success_msg = "Վարկի մասնակի մարումը հաջողությամբ կատարվեց:";
            }

            // Գ. Գրանցում ենք գործարքը տրանզակցիաների պատմության մեջ
            $log_stmt = $pdo->prepare("INSERT INTO transactions (sender_account_id, receiver_account_number, amount, purpose) VALUES (?, ?, ?, ?)");
            $log_stmt->execute([$sender_id, $loan['account_number'], $amount, "Վարկի մարում՝ " . $loan['account_number']]);

            $pdo->commit();
            
            $_SESSION['app_success'] = "🎉 " . $success_msg;
            header("Location: accounts.php");
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Գործողությունը ձախողվեց. " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hy">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Վարկի Մարում | ԲԱՆԿ ԷԼԻՏ</title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .repay-container { max-width: 800px; margin: 40px auto; }
        .repay-grid { display: grid; grid-template-columns: 1.5fr 1fr; gap: 30px; }
        .form-group label { color: var(--accent-dim) !important; font-size: 14px; margin-bottom: 8px; }
        @media (max-width: 800px) { .repay-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<?php include "includes/header.php"; ?>

<main class="container section">
    <h1 class="section-title">Վարկի Մարում</h1>

    <div class="repay-container">
        <div class="repay-grid">
            <div class="repay-form-box">
                <?php if ($error): ?>
                    <div class="card" style="border-color: var(--error); background: rgba(239, 68, 68, 0.1); margin-bottom: 20px;">
                        <p style="color: var(--error); margin: 0;"><?php echo $error; ?></p>
                    </div>
                <?php endif; ?>

                <form action="repay_loan.php?id=<?php echo $loan['id']; ?>" method="POST" class="card" style="padding: 30px;">
                    <div class="form-group">
                        <label>Վճարող Հաշիվ (Ընթացիկ)</label>
                        <?php if (count($current_accounts) == 0): ?>
                            <p style="color: var(--error); font-size: 14px;">Դուք չունեք ակտիվ Ընթացիկ հաշիվ, որտեղից կարող եք վճարել:</p>
                        <?php else: ?>
                            <select name="sender_account_id" required style="width: 100%; padding: 15px; background: rgba(255,255,255,0.05); color: white; border-radius: 12px; border: 1px solid var(--border);">
                                <?php foreach ($current_accounts as $acc): ?>
                                    <option value="<?php echo $acc['id']; ?>">
                                        Ընթացիկ (<?php echo number_format($acc['balance'], 2); ?> ֏) - <?php echo $acc['account_number']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label>Մարման Գումար (֏)</label>
                        <input type="number" step="0.01" name="amount" value="<?php echo htmlspecialchars($loan['monthly_payment']); ?>" max="<?php echo htmlspecialchars($remaining_debt); ?>" min="1" required>
                        <small style="color: var(--accent-dim); margin-top: 5px; display: block;">
                            Խորհուրդ է տրվում՝ <strong><?php echo number_format($loan['monthly_payment'], 2); ?> ֏</strong> (ամսական վճար)
                        </small>
                    </div>

                    <?php if (count($current_accounts) > 0): ?>
                        <button type="submit" class="btn btn-primary" style="width: 100%; border-radius: 15px; margin-top: 20px; background: var(--success); border-color: var(--success);">Կատարել Մարում</button>
                    <?php endif; ?>
                </form>
            </div>

            <div class="repay-info">
                <div class="card" style="margin-bottom: 20px; border-color: rgba(239, 68, 68, 0.2);">
                    <h3 style="color: var(--error); font-size: 18px; margin-bottom: 15px;">Վարկի Տվյալներ</h3>
                    <ul style="list-style: none; font-size: 14px; color: var(--accent-dim);">
                        <li style="margin-bottom: 10px; display: flex; justify-content: space-between;">
                            <span>Վարկի Համար:</span>
                            <span style="color: #fff; font-weight: 600;"><?php echo $loan['account_number']; ?></span>
                        </li>
                        <li style="margin-bottom: 10px; display: flex; justify-content: space-between;">
                            <span>Վարկի Գումար:</span>
                            <span style="color: #fff;"><?php echo number_format($loan['principal_amount'], 2); ?> ֏</span>
                        </li>
                        <li style="margin-bottom: 10px; display: flex; justify-content: space-between;">
                            <span>Ամսական վճար:</span>
                            <span style="color: var(--error); font-weight: bold;"><?php echo number_format($loan['monthly_payment'], 2); ?> ֏</span>
                        </li>
                        <li style="margin-bottom: 10px; display: flex; justify-content: space-between;">
                            <span>Տոկոսադրույք:</span>
                            <span style="color: #fff;"><?php echo $loan['interest_rate']; ?>%</span>
                        </li>
                        <li style="border-top: 1px solid var(--border); padding-top: 10px; display: flex; justify-content: space-between;">
                            <span>Մնացորդ պարտք:</span>
                            <span style="color: #fff; font-weight: 700; font-size: 1.1em;"><?php echo number_format($remaining_debt, 2); ?> ֏</span>
                        </li>
                    </ul>
                </div>
                <div class="card" style="background: rgba(16, 185, 129, 0.05); border-color: var(--success);">
                    <p style="font-size: 13px; text-align: center;">
                        🌱 Յուրաքանչյուր մարում անմիջապես նվազեցնում է Ձեր վարկի մայր գումարը և տոկոսները։
                    </p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include "includes/footer.php"; ?>

</body>
</html>
