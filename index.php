<?php
require_once "includes/db_connect.php";

// Fetch rates from database
try {
    $stmt = $pdo->query("SELECT * FROM exchange_rates");
    $rates = $stmt->fetchAll();
} catch (PDOException $e) {
    // Fallback mock data if table doesn't exist yet
    $rates = [
        ['currency_code' => 'USD', 'rate' => 410.5, 'change_perc' => 0.5],
        ['currency_code' => 'EUR', 'rate' => 450.2, 'change_perc' => -0.3],
        ['currency_code' => 'GBP', 'rate' => 520.75, 'change_perc' => 0.2],
        ['currency_code' => 'AU', 'rate' => 29000, 'change_perc' => 0.8],
    ];
}
?>
<!DOCTYPE html>
<html lang="hy">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ԲԱՆԿ ԷԼԻՏ | Գլխավոր</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>

<?php include "includes/header.php"; ?>

<main>
    <!-- HERO SECTION -->
    <section class="hero">
        <div class="container hero-grid">
            <div class="hero-content">
                <h1>Խելացի թվային բանկինգ նոր սերնդի համար</h1>
                <p>Արագ փոխանցումներ, բարձր անվտանգություն և լիարժեք վերահսկում ձեր ֆինանսների նկատմամբ մեկ հարթակում։</p>
                <div class="hero-buttons">
                    <?php if (isLoggedIn()): ?>
                        <a href="accounts.php" class="btn btn-primary">Գնալ Իմ Հաշիվ</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-primary">Բացել հաշիվ</a>
                        <a href="login.php" class="btn btn-outline">Մուտք</a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="hero-image">
                <!-- Use the generated mockup if available, else a placeholder -->
                <img src="images/bank_hero_mockup.png" alt="Banking App Mockup" onerror="this.src='https://images.unsplash.com/photo-1563986768609-322da13575f3?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80'">
            </div>
        </div>
    </section>

    <!-- EXCHANGE RATES SECTION -->
    <section class="section">
        <div class="container">
            <h2 class="section-title">Փոխարժեքներ</h2>
            <div class="rates-list">
                <?php foreach ($rates as $rate): ?>
                    <div class="rate-item">
                        <div class="rate-symbol"><?php echo htmlspecialchars($rate['currency_code']); ?></div>
                        <div class="rate-val"><?php echo number_format($rate['rate'], 2); ?> ֏</div>
                        <div class="rate-change <?php echo $rate['change_perc'] >= 0 ? 'up' : 'down'; ?>">
                            <?php echo $rate['change_perc'] >= 0 ? '+' : ''; ?><?php echo $rate['change_perc']; ?>%
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- FEATURES SECTION -->
    <section class="section">
        <div class="container">
            <h2 class="section-title">Մեր առավելությունները</h2>
            <div class="features-grid">
                <div class="card">
                    <div class="card-icon">🛡️</div>
                    <h3>Բարձր անվտանգություն</h3>
                    <p>Ձեր տվյալները պաշտպանված են առաջատար բիոմետրիկ և կայունացված համակարգերով։</p>
                </div>
                <div class="card">
                    <div class="card-icon">⚡</div>
                    <h3>Արագ փոխանցումներ</h3>
                    <p>Ուղարկեք գումար վայրկյանների ընթացքում աշխարհի ցանկացած կետ առանց միջնորդավճարի։</p>
                </div>
                <div class="card">
                    <div class="card-icon">🛎️</div>
                    <h3>24/7 Աջակցություն</h3>
                    <p>Մեր աջակցման կենտրոնը միշտ պատրաստ է օգնել Ձեզ ցանկացած պահի և ցանկացած հարցով:</p>
                </div>
            </div>
        </div>
    </section>

    <!-- OFFERS SECTION -->
    <?php include "includes/offers.php"; ?>

    <!-- CALL TO ACTION -->
    <section class="section container">
        <div class="card" style="background: var(--gradient-primary); text-align: center; color: white;">
            <h2>Սկսեք ձեր ֆինանսական ապագան այսօր</h2>
            <p style="color: rgba(255,255,255,0.8); margin: 20px 0 35px;">Միացեք հազարավոր օգտատերերին, ովքեր արդեն վստահում են ԲԱՆԿ ԷԼԻՏԻՆ։</p>
            <a href="contact.php" class="btn btn-outline" style="background: white; color: var(--secondary); border: none;">Կապ մեզ հետ</a>
        </div>
    </section>
</main>

<?php include "includes/footer.php"; ?>

</body>
</html>