<?php
require_once "includes/db_connect.php";

$message_sent = false;
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = clean($_POST['name']);
    $email = clean($_POST['email']);
    $subject = clean($_POST['subject']);
    $msg = clean($_POST['message']);

    if (!empty($name) && !empty($email) && !empty($msg)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO contacts (name, email, subject, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $subject, $msg]);
            $message_sent = true;
        } catch (PDOException $e) {
            $error = "Հաղորդագրությունն ուղարկելիս սխալ տեղի ունեցավ։ " . $e->getMessage();
        }
    } else {
        $error = "Խնդրում ենք լրացնել բոլոր դաշտերը։";
    }
}
?>
<!DOCTYPE html>
<html lang="hy">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Կապ Մեզ Հետ | ԲԱՆԿ ԷԼԻՏ</title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .contact-details { list-style: none; margin-top: 30px; }
        .contact-details li { display: flex; align-items: center; gap: 20px; margin-bottom: 25px; }
        .contact-icon { width: 50px; height: 50px; background: rgba(77, 163, 255, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px; color: var(--primary); flex-shrink: 0; }
        .contact-text strong { display: block; font-size: 13px; color: var(--accent-dim); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px; }
        .contact-text span { font-size: 16px; color: #fff; }
    </style>
</head>
<body>

<?php include "includes/header.php"; ?>

<main class="container section">
    <div class="contact-grid">
        <div class="contact-info">
            <h2>Հետադարձ Կապ</h2>
            <p>Մեր մասնագետները միշտ պատրաստ են օգնել ձեզ ցանկացած հարցով։ Ուղարկեք մեզ հայտ, և մենք կկապվենք ձեզ հետ 24 ժամվա ընթացքում։</p>
            
            <div class="card" style="margin-top: 40px; padding: 40px;">
                <ul class="contact-details">
                    <li>
                        <div class="contact-icon">📍</div>
                        <div class="contact-text">
                            <strong>Հասցե</strong>
                            <span>ք. Երևան, Հանրապետության Հրապարակ 1</span>
                        </div>
                    </li>
                    <li>
                        <div class="contact-icon">📞</div>
                        <div class="contact-text">
                            <strong>Հեռախոս</strong>
                            <span>+374 10 000 000</span>
                        </div>
                    </li>
                    <li>
                        <div class="contact-icon">📧</div>
                        <div class="contact-text">
                            <strong>Էլ. հասցե</strong>
                            <span>support@bankelite.am</span>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <div class="contact-form">
            <?php if ($message_sent): ?>
                <div class="card" style="border-color: var(--success); background: rgba(16, 185, 129, 0.1); margin-bottom: 30px;">
                    <h3 style="color: var(--success); margin: 0;">✅ Հաղորդագրությունը հաջողությամբ ուղարկվել է:</h3>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="card" style="border-color: var(--error); background: rgba(239, 68, 68, 0.1); margin-bottom: 30px;">
                    <p style="color: var(--error); margin: 0;"><?php echo $error; ?></p>
                </div>
            <?php endif; ?>

            <form action="contact.php" method="POST" class="card">
                <div class="form-group">
                    <label>Անուն Ազգանուն</label>
                    <input type="text" name="name" placeholder="Ձեր անունը" required>
                </div>
                <div class="form-group">
                    <label>Էլ. Հասցե</label>
                    <input type="email" name="email" placeholder="example@mail.com" required>
                </div>
                <div class="form-group">
                    <label>Թեմա</label>
                    <input type="text" name="subject" placeholder="Ինչի մասին եք ուզում հարցնել">
                </div>
                <div class="form-group">
                    <label>Հաղորդագրություն</label>
                    <textarea name="message" rows="5" required></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Ուղարկել</button>
            </form>
        </div>
    </div>
</main>

<?php include "includes/footer.php"; ?>

</body>
</html>