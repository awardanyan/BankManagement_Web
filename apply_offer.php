<?php
// ==========================================
// ԱՌԱՋԱՐԿԻ ԿԻՐԱՌՈՒՄ / ԸՆԴՈՒՆՈՒՄ (APPLY_OFFER.PHP)
// ==========================================

// 1. Միացնում ենք բազայի կապը և ստուգում, որ օգտատերը մուտք ունի համակարգ
require_once "includes/db_connect.php";
requireLogin();

$user_id = $_SESSION['user_id'];
$offer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0; // Ստանում ենք առաջարկի ID-ն URL-ից

if ($offer_id > 0) {
    // 2. Բազայից վերցնում ենք առաջարկի մանրամասները
    $stmt = $pdo->prepare("SELECT * FROM offers WHERE id = ?");
    $stmt->execute([$offer_id]);
    $offer = $stmt->fetch();

    if ($offer) {
        try {
            // Սահմանում ենք լռելյայն արժեքներ նոր բացվող հաշվի համար
            $acc_type = 'Current';
            $initial_balance = 0.00;
            $success_msg = "Ձեր հայտը հաստատված է:";

            // Կախված առաջարկի տեսակից (type)` ձևավորում ենք ստեղծվող հաշվի պարամետրերը
            if ($offer['type'] == 'Deposit') {
                $acc_type = 'Savings';
                $initial_balance = 50000.00; // Բոնուսային մեկնարկային գումար ավանդի համար (Mock)
                $success_msg = "Շնորհավորում ենք: Ձեր Խնայողական հաշիվը բացվել է 50,000 ֏ մեկնարկային մնացորդով:";
            } elseif ($offer['type'] == 'Loan') {
                $acc_type = 'Investment'; 
                $initial_balance = -500000.00; // Բացասական մնացորդ՝ որպես վարկային պարտք (Mock)
                $success_msg = "Վարկը հաստատված է: Ձեր հաշվին փոխանցվել է 500,000 ֏: Ձեր ընդհանուր վարկային պարտքը կազմում է -500,000 ֏:";
            } elseif ($offer['type'] == 'Card') {
                $initial_balance = 2000.00; // Քարտի բոնուսային գումար (Mock)
                $success_msg = "Քարտը պատվիրված է: Դուք ստացել եք 2,000 ֏ բոնուս նոր քարտի համար:";
            }

            // Գեներացնում ենք պատահական հաշվեհամար
            $account_num = "AM" . date("y") . "0088" . str_pad(mt_rand(1, 99999), 5, "0", STR_PAD_LEFT);
            
            // Գրանցում ենք նոր հաշիվը տվյալների բազայում
            $acc_stmt = $pdo->prepare("INSERT INTO accounts (account_number, user_id, balance, type) VALUES (?, ?, ?, ?)");
            $acc_stmt->execute([$account_num, $user_id, $initial_balance, $acc_type]);

            // Պահպանում ենք հաջողության հաղորդագրությունը սեսիայի մեջ և գնում հաշիվների էջ
            $_SESSION['app_success'] = $success_msg;
            header("Location: accounts.php");
            exit();
        } catch (PDOException $e) {
            // Սխալների մշակում
            die("Error applying for product: " . $e->getMessage());
        }
    }
}

// Եթե առաջարկը չգտնվեց, տեղափոխում ենք գլխավոր էջ
header("Location: index.php");
exit();
?>
