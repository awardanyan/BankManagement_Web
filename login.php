<?php
require_once "includes/db_connect.php";

// If already logged in, redirect to accounts
if (isLoggedIn()) {
    header("Location: accounts.php");
    exit();
}

$error = "";
$success = "";

// Handle login or signup
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'];

    if ($action == "login") {
        $username = clean($_POST['username']);
        $password = $_POST['password'];

        if ($username == 'ADMIN_2026' && $password == '1234') {
            $_SESSION['user_id'] = 0;
            $_SESSION['user_name'] = 'Ադմինիստրատոր';
            $_SESSION['is_admin'] = true;
            header("Location: admin.php");
            exit();
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['is_admin'] = false;
            header("Location: accounts.php");
            exit();
        } else {
            $error = "Սխալ օգտանուն կամ գաղտնաբառ։";
        }
    } else if ($action == "signup") {
        $username = clean($_POST['username']);
        $fullname = clean($_POST['fullname']);
        $passport_series = clean($_POST['passport_series']);
        $phone_number = clean($_POST['phone_number']);
        $email = clean($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

        try {
            $pdo->beginTransaction();
            
            // 1. Create User
            $stmt = $pdo->prepare("INSERT INTO users (username, full_name, passport_series, phone_number, email, password_hash) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$username, $fullname, $passport_series, $phone_number, $email, $password]);
            $user_id = $pdo->lastInsertId();

            // 2. Automatically Open a Starter Account
            $account_num = "AM" . date("y") . "0099" . str_pad(mt_rand(1, 99999), 5, "0", STR_PAD_LEFT);
            $acc_stmt = $pdo->prepare("INSERT INTO accounts (account_number, user_id, balance, type) VALUES (?, ?, ?, ?)");
            $acc_stmt->execute([$account_num, $user_id, 0.00, 'Current']);

            $pdo->commit();
            $success = "Գրանցումը հաջողվեց։ Ձեր առաջին հաշիվը (".$account_num.") ավտոմատ բացվել է։ Այժմ կարող եք մուտք գործել։";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Գրանցումը ձախողվեց։ Գուցե օգտանունն արդեն զբաղված է։";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hy">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Մուտք | ԲԱՆԿ ԷԼԻՏ</title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .auth-container { max-width: 450px; margin: 100px auto; padding: 40px; }
        .tabs { display: flex; gap: 20px; margin-bottom: 30px; justify-content: center; }
        .tab { cursor: pointer; color: var(--accent-dim); font-weight: 600; padding-bottom: 5px; border-bottom: 2px solid transparent; }
        .tab.active { color: var(--primary); border-color: var(--primary); }
        .auth-form { display: none; }
        .auth-form.active { display: block; }
    </style>
</head>
<body>

<?php include "includes/header.php"; ?>

<main class="container">
    <div class="auth-container card">
        <div class="tabs">
            <div class="tab active" onclick="showForm('login')">Մուտք</div>
            <div class="tab" onclick="showForm('signup')">Գրանցում</div>
        </div>

        <!-- LOGIN FORM -->
        <form id="login-form" class="auth-form active" action="login.php" method="POST">
            <input type="hidden" name="action" value="login">
            <div class="form-group">
                <label>Օգտանուն</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>Գաղտնաբառ</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;">Մուտք</button>
        </form>

        <!-- SIGNUP FORM -->
        <form id="signup-form" class="auth-form" action="login.php" method="POST">
            <input type="hidden" name="action" value="signup">
            <div class="form-group">
                <label>Լրիվ Անուն</label>
                <input type="text" name="fullname" required>
            </div>
            <div class="form-group">
                <label>Անձնագրի Սերիա</label>
                <input type="text" name="passport_series" placeholder="Օրինակ՝ AN010203" required>
            </div>
            <div class="form-group">
                <label>Հեռախոսահամար</label>
                <input type="tel" name="phone_number" placeholder="Օրինակ՝ +374 99 999999" required>
            </div>
            <div class="form-group">
                <label>Օգտանուն</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>Էլ. Հասցե</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>Գաղտնաբառ</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;">Գրանցվել</button>
        </form>
    </div>

    <!-- Toast Container -->
    <div class="toast-container">
        <?php if ($error): ?>
            <div class="toast error">
                <div class="toast-icon">❌</div>
                <div class="toast-msg"><?php echo $error; ?></div>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="toast success">
                <div class="toast-icon">✅</div>
                <div class="toast-msg"><?php echo $success; ?></div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        setTimeout(() => {
            const toasts = document.querySelectorAll('.toast');
            toasts.forEach(t => {
                t.style.opacity = '0';
                t.style.transform = 'translateX(100%)';
                t.style.transition = '0.5s ease';
                setTimeout(() => t.remove(), 500);
            });
        }, 5000);
    </script>
</main>

<script>
    function showForm(type) {
        document.querySelectorAll('.auth-form').forEach(f => f.classList.remove('active'));
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        
        if (type === 'login') {
            document.getElementById('login-form').classList.add('active');
            document.querySelector('.tabs .tab:nth-child(1)').classList.add('active');
        } else {
            document.getElementById('signup-form').classList.add('active');
            document.querySelector('.tabs .tab:nth-child(2)').classList.add('active');
        }
    }
</script>

<?php include "includes/footer.php"; ?>

</body>
</html>
