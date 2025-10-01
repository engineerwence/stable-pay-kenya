<?php
require_once 'database.php';
require_once 'auth_functions.php';
redirectIfNotLoggedIn();

$db = new Database();
$conn = $db->getConnection();

// Get user wallets
$query = "SELECT * FROM wallets WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$wallets = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wallet - StablePay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .wallet-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            padding: 20px;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>My Wallet</h2>
                    <div>
                        <a href="send.php" class="btn btn-primary me-2">
                            <i class="fas fa-paper-plane"></i> Send
                        </a>
                        <a href="receive.php" class="btn btn-success">
                            <i class="fas fa-qrcode"></i> Receive
                        </a>
                    </div>
                </div>

                <div class="row">
                    <?php foreach ($wallets as $wallet): ?>
                    <div class="col-md-6">
                        <div class="wallet-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h4><?php echo $wallet['currency']; ?></h4>
                                    <h2><?php echo number_format($wallet['balance'], 2); ?> <?php echo $wallet['currency']; ?></h2>
                                    <p class="text-muted">$<?php echo number_format($wallet['balance'], 2); ?> USD</p>
                                </div>
                                <i class="fas fa-wallet fa-3x text-primary"></i>
                            </div>
                            <div class="mt-3">
                                <a href="send.php?currency=<?php echo $wallet['currency']; ?>" class="btn btn-outline-primary btn-sm me-2">Send</a>
                                <a href="receive.php?currency=<?php echo $wallet['currency']; ?>" class="btn btn-outline-success btn-sm">Receive</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>