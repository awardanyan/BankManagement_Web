<?php
require_once "includes/db_connect.php";
requireLogin();

$user_id = $_SESSION['user_id'];

// Fetch all transactions for the user
$stmt = $pdo->prepare("
    SELECT t.*, 
           a_send.account_number AS sender_num,
           a_send.type AS sender_type,
           a_send.user_id AS sender_uid,
           a_recv.account_number AS receiver_num,
           a_recv.type AS receiver_type,
           a_recv.user_id AS receiver_uid
    FROM transactions t
    LEFT JOIN accounts a_send ON t.sender_account_id = a_send.id
    LEFT JOIN accounts a_recv ON t.receiver_account_number = a_recv.account_number
    WHERE a_send.user_id = ? OR a_recv.user_id = ?
    ORDER BY t.transaction_date DESC
");
$stmt->execute([$user_id, $user_id]);
$transactions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="hy">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Գործարքների Պատմություն | ԲԱՆԿ ԷԼԻՏ</title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .tx-container { max-width: 1000px; margin: 40px auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; background: var(--bg-card); border-radius: 16px; overflow: hidden; }
        th, td { padding: 18px 20px; text-align: left; border-bottom: 1px solid var(--border); }
        th { background: rgba(77, 163, 255, 0.05); color: var(--primary); font-weight: 600; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; }
        tr:hover { background: rgba(255, 255, 255, 0.02); }
        .badge-tx { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; display: inline-block; }
        .badge-tx.in { background: rgba(16, 185, 129, 0.15); color: #34D399; }
        .badge-tx.out { background: rgba(239, 68, 68, 0.15); color: #FCA5A5; }
        .amount-in { color: var(--success); font-weight: 700; }
        .amount-out { color: var(--error); font-weight: 700; }
    </style>
</head>
<body>

<?php include "includes/header.php"; ?>

<main class="container section">
    <h1 class="section-title" style="text-align: left; margin-bottom: 40px;">Գործարքների Պատմություն</h1>

    <div class="tx-container">
        <?php if (count($transactions) == 0): ?>
            <div class="card" style="text-align: center; padding: 50px;">
                <span style="font-size: 48px; display: block; margin-bottom: 20px;">🔍</span>
                <h3 style="color: var(--accent-dim); margin-bottom: 10px;">Գործարքներ չեն գտնվել</h3>
                <p style="color: var(--accent-dim); font-size: 14px;">Դուք դեռևս չունեք կատարված դրամական փոխանցումներ կամ մուտքեր։</p>
                <a href="transfer.php" class="btn btn-primary" style="margin-top: 25px;">Կատարել առաջին փոխանցումը</a>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="card" style="border: 1px solid var(--border); padding: 0;">
                    <thead>
                        <tr>
                            <th>Ամսաթիվ</th>
                            <th>Տեսակ</th>
                            <th>Ուղղություն (Հաշիվ)</th>
                            <th>Նպատակ</th>
                            <th>Գումար</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $tx): 
                            $is_outgoing = ($tx['sender_uid'] == $user_id);
                            $tx_type_class = $is_outgoing ? 'out' : 'in';
                            $tx_type_label = $is_outgoing ? 'Ելք 📉' : 'Մուտք 📈';
                            $amount_class = $is_outgoing ? 'amount-out' : 'amount-in';
                            $amount_prefix = $is_outgoing ? '-' : '+';
                            
                            // ==========================================
                            // ԳՈՐԾԸՆԿԵՐՈՋ ՀԱՇՎԵՀԱՄԱՐԻ ՑՈՒՑԱԴՐՄԱՆ ՏՐԱՄԱԲԱՆՈՒԹՅՈՒՆ
                            // ==========================================
                            
                            // 1. Ստուգում ենք՝ արդյոք գործարքը ելքային է (ուղարկել է տվյալ օգտատերը)
                            if ($is_outgoing) {
                                // Եթե ելքային է, ապա ցուցադրում ենք ստացողի հաշվեհամարը (receiver_account_number)
                                // Օգտագործում ենք բազայի receiver_account_number դաշտը, քանի որ այն երբեք NULL չէ
                                $partner_label = "Դեպի՝ " . htmlspecialchars($tx['receiver_account_number']);
                            } else {
                                // 2. Եթե մուտքային է, ապա ստուգում ենք՝ արդյոք ունենք ուղարկողի հաշվեհամարը (sender_num)
                                // Եթե այն դատարկ չէ, ապա ցույց ենք տալիս ուղարկողի հաշվեհամարը
                                // Եթե դատարկ է (օրինակ՝ համակարգային բոնուսներ կամ ավանդի տոկոսներ), գրում ենք «Համակարգային մուտք»
                                // Սա կանխում է PHP 8.1+ տարբերակներում NULL-ը htmlspecialchars()-ին փոխանցելու սխալը (Warning/Error)
                                $partner_label = !empty($tx['sender_num']) ? "Ումից՝ " . htmlspecialchars($tx['sender_num']) : "Համակարգային մուտք";
                            }
                        ?>
                            <tr>
                                <td style="font-size: 14px; color: var(--accent-dim);">
                                    <?php echo date('d.m.Y H:i', strtotime($tx['transaction_date'])); ?>
                                </td>
                                <td>
                                    <span class="badge-tx <?php echo $tx_type_class; ?>">
                                        <?php echo $tx_type_label; ?>
                                    </span>
                                </td>
                                <td style="font-size: 14px; font-weight: 500; color: #fff;">
                                    <?php echo $partner_label; ?>
                                </td>
                                <td style="font-size: 14px; color: var(--accent-dim);">
                                    <?php echo htmlspecialchars($tx['purpose'] ?: 'Առանց նպատակի'); ?>
                                </td>
                                <td class="<?php echo $amount_class; ?>" style="font-size: 16px;">
                                    <?php echo $amount_prefix . number_format($tx['amount'], 2); ?> ֏
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include "includes/footer.php"; ?>

</body>
</html>
