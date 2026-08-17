<?php
// ==========================================
// ԴՐԱՄԱԿԱՆ ՓՈԽԱՆՑՈՒՄՆԵՐԻ ԿԱՏԱՐՈՒՄ (TRANSFER.PHP)
// ==========================================

// 1. Միացնում ենք տվյալների բազայի կապը և ստուգում մուտքը
require_once "includes/db_connect.php";
requireLogin();

$user_id = $_SESSION['user_id'];
$msg = "";
$error = "";

// 2. Ընտրում ենք տվյալ օգտատիրոջ ակտիվ հաշիվները՝ փոխանցման ցուցակում (Dropdown) ցուցադրելու համար
$stmt = $pdo->prepare("SELECT * FROM accounts WHERE user_id = ? AND status = 'Active'");
$stmt->execute([$user_id]);
$accounts = $stmt->fetchAll();

// ==========================================
// ՓՈԽԱՆՑՄԱՆ ԳՈՐԾԸՆԹԱՑԻ ՄՇԱԿՈՒՄ (POST REQUEST)
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sender_id = $_POST['sender_account_id']; // Ուղարկող հաշվի ID
    $receiver_iban = clean($_POST['receiver_iban']); // Ստացողի հաշվեհամարը (IBAN)
    $amount = (float)$_POST['amount']; // Փոխանցման գումարը
    $purpose = clean($_POST['purpose']); // Փոխանցման նպատակը

    // 1. Գտնում ենք ուղարկող հաշիվը և ստուգում, որ այն պատկանում է հենց տվյալ օգտատիրոջը
    $sender_stmt = $pdo->prepare("SELECT * FROM accounts WHERE id = ? AND user_id = ?");
    $sender_stmt->execute([$sender_id, $user_id]);
    $sender = $sender_stmt->fetch();

    // 2. Գտնում ենք ստացող հաշիվը բազայից և համոզվում, որ այն գոյություն ունի և ակտիվ է
    $receiver_stmt = $pdo->prepare("SELECT * FROM accounts WHERE account_number = ? AND status = 'Active'");
    $receiver_stmt->execute([$receiver_iban]);
    $receiver = $receiver_stmt->fetch();

    // ==========================================
    // ՎԱՎԵՐԱՑՈՒՄՆԵՐ (VALIDATIONS)
    // ==========================================
    if (!$sender) {
        $error = "Սխալ ուղարկող հաշիվ:";
    } elseif ($amount < 500) {
        $error = "Նվազագույն փոխանցման գումարը 500 ֏ է:";
    } elseif ($sender['balance'] < $amount) {
        $error = "Հաշվին չկա բավարար միջոցներ:";
    } elseif (!$receiver) {
        $error = "Ստացողի հաշվեհամարը գոյություն չունի կամ ակտիվ չէ:";
    } elseif ($sender['account_number'] === $receiver_iban) {
        $error = "Դուք չեք կարող փոխանցում կատարել նույն հաշվեհամարին:";
    } else {
        // ==========================================
        // ԲՈՒՆ ՓՈԽԱՆՑՄԱՆ ԳՈՐԾԱՐՔԸ ՏՐԱՆԶԱԿՑԻԱՅՈՎ
        // ==========================================
        try {
            // Սկսում ենք SQL տրանզակցիան
            $pdo->beginTransaction();

            // 1. Պակասեցնում ենք գումարը ուղարկողի հաշվից
            $update_sender = $pdo->prepare("UPDATE accounts SET balance = balance - ? WHERE id = ?");
            $update_sender->execute([$amount, $sender_id]);

            // 2. Գրանցում ենք գործարքը տրանզակցիաների աղյուսակում (transactions)
            $log_stmt = $pdo->prepare("INSERT INTO transactions (sender_account_id, receiver_account_number, amount, purpose) VALUES (?, ?, ?, ?)");
            $log_stmt->execute([$sender_id, $receiver_iban, $amount, $purpose]);

            // 3. Ավելացնում ենք գումարը ստացողի հաշվին
            $update_receiver = $pdo->prepare("UPDATE accounts SET balance = balance + ? WHERE account_number = ?");
            $update_receiver->execute([$amount, $receiver_iban]);

            // Հաստատում ենք տրանզակցիան
            $pdo->commit();
            $msg = "Փոխանցումը հաջողությամբ կատարվեց:";
            $error = ""; // Մաքրում ենք նախորդ սխալները
        } catch (Exception $e) {
            // Սխալի դեպքում հետ ենք շրջում բոլոր փոփոխությունները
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
    <title>Փոխանցում | ԲԱՆԿ ԷԼԻՏ</title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .transfer-container { max-width: 800px; margin: 40px auto; }
        .transfer-grid { display: grid; grid-template-columns: 1.5fr 1fr; gap: 30px; }
        .form-group label { color: var(--accent-dim) !important; font-size: 14px; margin-bottom: 8px; }
        @media (max-width: 800px) { .transfer-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<?php include "includes/header.php"; ?>

<main class="container section">
    <h1 class="section-title">Դրամական Փոխանցում</h1>

    <div class="transfer-container">
        <div class="transfer-grid">
            <div class="contact-form">
                <?php if ($msg): ?>
                    <div class="card" style="border-color: var(--success); background: rgba(16, 185, 129, 0.1); margin-bottom: 20px;">
                        <h3 style="color: var(--success); margin: 0;"><?php echo $msg; ?></h3>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="card" style="border-color: var(--error); background: rgba(239, 68, 68, 0.1); margin-bottom: 20px;">
                        <p style="color: var(--error); margin: 0;"><?php echo $error; ?></p>
                    </div>
                <?php endif; ?>

                <form action="transfer.php" method="POST" class="card" style="padding: 30px;">
                    <div class="form-group">
                        <label>Ուղարկող Հաշիվ</label>
                        <select name="sender_account_id" required style="width: 100%; padding: 15px; background: rgba(255,255,255,0.05); color: white; border-radius: 12px; border: 1px solid var(--border);">
                            <?php foreach ($accounts as $acc): ?>
                                <option value="<?php echo $acc['id']; ?>">
                                    <?php echo htmlspecialchars($acc['type']); ?> (<?php echo number_format($acc['balance'], 2); ?> ֏) - <?php echo $acc['account_number']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Ստացողի Հաշվեհամար (IBAN)</label>
                        <input type="text" name="receiver_iban" placeholder="AM00 0000 0000 0000" required>
                    </div>
                    <div class="form-group">
                        <label>Գումար (֏)</label>
                        <input type="number" step="0.01" name="amount" placeholder="500.00" min="500" required>
                        <small style="color: var(--accent-dim); margin-top: 5px; display: block;">Նվազագույն փոխանցման գումարը՝ 500 ֏</small>
                    </div>
                    <div class="form-group">
                        <label>Նպատակ</label>
                        <textarea rows="3" name="purpose" placeholder="Օրինակ՝ Նվեր կամ Վճարում"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%; border-radius: 15px; margin-top: 20px;">Կատարել Փոխանցում</button>
                </form>
            </div>

            <div class="transfer-info">
                <div class="card" style="margin-bottom: 20px;">
                    <h3 style="color: var(--primary); font-size: 18px; margin-bottom: 15px;">Փոխանցման Մանրամասներ</h3>
                    <ul style="list-style: none; font-size: 14px; color: var(--accent-dim);">
                        <li style="margin-bottom: 10px; display: flex; justify-content: space-between;">
                            <span>Միջնորդավճար:</span>
                            <span style="color: #fff;">0 ֏</span>
                        </li>
                        <li style="display: flex; justify-content: space-between;">
                            <span>Տևողություն:</span>
                            <span style="color: #fff;">Ակնթարթային</span>
                        </li>
                    </ul>
                </div>
                <div class="card" style="background: rgba(77, 163, 255, 0.05); border-color: var(--primary);">
                    <p style="font-size: 13px; text-align: center;">
                        🛡️ Ձեր փոխանցումը պաշտպանված է 256-բիթանոց կոդավորմամբ և SSL սերտիֆիկատով։
                    </p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include "includes/footer.php"; ?>

</body>
</html>