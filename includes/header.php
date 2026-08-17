<header>
    <div class="container header-flex">
        <div class="logo">
            <a href="index.php" class="logo-text">BANK ELITE</a>
        </div>
        <nav>
            <ul>
                <li><a href="index.php">Գլխավոր</a></li>
                <?php if (isLoggedIn()): ?>
                    <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true): ?>
                        <li><a href="admin.php" style="color: var(--primary);">Ադմին</a></li>
                    <?php else: ?>
                        <li><a href="accounts.php">Հաշիվներ</a></li>
                        <li><a href="transfer.php">Փոխանցում</a></li>
                        <li><a href="transactions.php">Գործարքներ</a></li>
                    <?php endif; ?>
                <?php endif; ?>
                <li><a href="contact.php">Կապ</a></li>
            </ul>
        </nav>
        <div class="header-cta">
            <?php if (isLoggedIn()): ?>
                <div style="display: flex; align-items: center; gap: 15px;">
                    <span style="font-size: 13px; color: var(--accent-dim);">
                        <?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : 'Օգտատեր'; ?>
                    </span>
                    <a href="logout.php" class="btn btn-outline" style="padding: 10px 20px; font-size: 14px;">Ելք</a>
                </div>
            <?php else: ?>
                <a href="login.php" class="btn btn-primary" style="padding: 10px 20px; font-size: 14px;">Մուտք</a>
            <?php endif; ?>
        </div>
    </div>
</header>