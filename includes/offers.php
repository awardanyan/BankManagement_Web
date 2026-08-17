<?php
require_once "includes/db_connect.php";

// Fetch offers from database
try {
    $stmt = $pdo->query("SELECT * FROM offers");
    $db_offers = $stmt->fetchAll();
} catch (PDOException $e) {
    // Fallback if table doesn't exist yet
    $db_offers = [
        ['title' => 'Խնայողական Ավանդ', 'description' => 'Ապահովեք Ձեր ապագան բարձր տոկոսադրույքով և ճկուն պայմաններով։', 'type' => 'Deposit', 'rate_info' => 'Տարեկան մինչև 9.5%', 'icon' => '🏦', 'cta_link' => '#'],
        ['title' => 'Արագ Սպառողական Վարկ', 'description' => 'Ստացեք գումարը վայրկյանների ընթացքում՝ առանց ավելորդ փաստաթղթերի։', 'type' => 'Loan', 'rate_info' => 'Սկսած 12.5%', 'icon' => '⚡', 'cta_link' => '#'],
    ];
}
?>
<section class="section" id="offers">
    <div class="container">
        <h2 class="section-title">Հատուկ Առաջարկներ</h2>
        <div class="features-grid">
            <?php foreach ($db_offers as $off): ?>
                <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div class="card-icon" style="font-size: 32px; background: none;"><?php echo htmlspecialchars($off['icon']); ?></div>
                        <h3 style="margin-bottom: 10px;"><?php echo htmlspecialchars($off['title']); ?></h3>
                        <p style="margin-bottom: 15px; min-height: 4.5em; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical;">
                            <?php echo htmlspecialchars($off['description']); ?>
                        </p>
                        <div class="badge" style="display: inline-block; padding: 5px 12px; border-radius: 20px; font-size: 13px; font-weight: 700; background: rgba(77, 163, 255, 0.1); color: var(--primary); margin-bottom: 20px;">
                            <?php echo htmlspecialchars($off['rate_info']); ?>
                        </div>
                    </div>
                    <?php 
                        $link = isLoggedIn() ? "product_details.php?id=" . (isset($off['id']) ? $off['id'] : 0) : "login.php";
                    ?>
                    <a href="<?php echo $link; ?>" class="btn btn-outline" style="width: 100%; border-color: var(--primary); color: var(--primary);">Դիմել Հիմա</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
