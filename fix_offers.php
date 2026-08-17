<?php
require_once "includes/db_connect.php";

$pdo->exec("TRUNCATE TABLE offers");

$offers = [
    ['Ժամկետային Ավանդ', 'Ապահովեք Ձեր ապագան բարձր տոկոսադրույքով։', 'Deposit', 'Տարեկան 9.5%', '🏦'],
    ['Արագ Սպառողական Վարկ', 'Գումար վայրկյանների ընթացքում։', 'Loan', 'Տարեկան 14.5%', '⚡'],
    ['Հիփոթեքային Վարկ', 'Ձեր երազանքի տունը։', 'Loan', 'Տարեկան 8.2%', '🏠'],
    ['Elite Credit Card', 'Cashback 5% բոլոր գնումներից։', 'Card', '0% առաջին 3 ամիսը', '💳']
];

$stmt = $pdo->prepare("INSERT INTO offers (title, description, type, rate_info, icon) VALUES (?, ?, ?, ?, ?)");

foreach ($offers as $o) {
    $stmt->execute($o);
}

echo "Offers repopulated!";
