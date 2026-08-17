<?php
// ==========================================
// ՏՎՅԱԼՆԵՐԻ ԲԱԶԱՅԻ ՄԻԱՑՈՒՄ ԵՎ ԳԼԽԱՎՈՐ ՖՈՒՆԿՑԻԱՆԵՐ (DB_CONNECT.PHP)
// ==========================================

// Սկսում ենք PHP սեսիան (session), որպեսզի կարողանանք պահել օգտատիրոջ տվյալները (օր.՝ user_id, user_name) էջից էջ անցնելիս
session_start();

// Տվյալների բազայի միացման կարգավորումներ (XAMPP-ի համար)
$host = '127.0.0.1';   // Լոկալ սերվերի հասցեն
$db   = 'bank_db';     // Բազայի անունը
$user = 'root';        // Օգտատիրոջ անունը (լռելյայն` root)
$pass = '1234';        // Գաղտնաբառը (կախված ձեր XAMPP-ի կարգավորումներից)
$charset = 'utf8mb4';  // Կոդավորումը՝ հայերեն և այլ յունիկոդ սիմվոլների ճիշտ ցուցադրման համար

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Սխալների դեպքում գեներացնել Exception
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Տվյալները վերադարձնել ասոցիատիվ զանգվածի տեսքով
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Անվտանգության համար (SQL injection-ից պաշտպանվելու համար)
];

try {
     // Ստեղծում ենք PDO օբյեկտը՝ բազային միանալու համար
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // Եթե միացումը ձախողվի, ցուցադրում ենք սխալի հաղորդագրությունը
     die("Connection failed: " . $e->getMessage()); 
}

// Ֆունկցիա՝ մուտքագրված տվյալները մաքրելու և անվտանգ դարձնելու համար
function clean($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

// Ֆունկցիա՝ ստուգելու համար, արդյոք օգտատերը մուտք գործել է համակարգ
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Ֆունկցիա՝ եթե օգտատերը մուտք չի գործել, ավտոմատ տեղափոխում է մուտքի էջ (login.php)
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}
?>
