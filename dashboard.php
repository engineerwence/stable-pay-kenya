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

// Get transactions
$query = "SELECT t.*, 
                 u1.first_name as from_first_name, u1.last_name as from_last_name,
                 u2.first_name as to_first_name, u2.last_name as to_last_name
          FROM transactions t
          LEFT JOIN users u1 ON t.from_user_id = u1.id
          LEFT JOIN users u2 ON t.to_user_id = u2.id
          WHERE t.from_user_id = ? OR t.to_user_id = ?
          ORDER BY t.created_at DESC
          LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total balance and convert to KES (assuming 1 USD = 150 KES)
$exchangeRate = 150;
$totalBalanceUSD = 0;
foreach ($wallets as $wallet) {
    $totalBalanceUSD += $wallet['balance'];
}
$totalBalanceKES = $totalBalanceUSD * $exchangeRate;

// Get wallet balances in KES
$usdcBalance = 0;
$usdtBalance = 0;
foreach ($wallets as $wallet) {
    if ($wallet['currency'] === 'USDC') {
        $usdcBalance = $wallet['balance'];
    }
    if ($wallet['currency'] === 'USDT') {
        $usdtBalance = $wallet['balance'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - StablePay Kenya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2E8B57;
            --primary-dark: #276749;
            --secondary: #F59E0B;
            --accent: #10B981;
            --dark: #1F2937;
            --light: #F9FAFB;
            --border: #E5E7EB;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
        }
        
        .app-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            min-height: 100vh;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark)) !important;
            box-shadow: 0 4px 20px rgba(46, 139, 87, 0.3);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        
        .balance-card {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 25px;
            border: none;
            box-shadow: 0 10px 30px rgba(46, 139, 87, 0.3);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .balance-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
            transform: rotate(45deg);
        }
        
        .balance-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(46, 139, 87, 0.4);
        }
        
        .balance-card.usdc {
            background: linear-gradient(135deg, #2779bd, #1c64f2);
        }
        
        .balance-card.usdt {
            background: linear-gradient(135deg, #0e9f6e, #047857);
        }
        
        .dashboard-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            border: 1px solid var(--border);
            margin-bottom: 25px;
            transition: transform 0.3s ease;
        }
        
        .dashboard-card:hover {
            transform: translateY(-2px);
        }
        
        .card-header {
            background: transparent;
            border-bottom: 1px solid var(--border);
            padding: 20px 25px;
            font-weight: 600;
        }
        
        .card-body {
            padding: 25px;
        }
        
        .quick-action-btn {
            padding: 25px 15px;
            text-align: center;
            border-radius: 15px;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            background: var(--light);
            color: var(--dark);
            text-decoration: none;
            display: block;
        }
        
        .quick-action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            border-color: var(--primary);
            color: var(--primary);
            background: white;
        }
        
        .quick-action-btn i {
            font-size: 2.5rem;
            margin-bottom: 10px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .transaction-item {
            border-bottom: 1px solid var(--border);
            padding: 15px 0;
            transition: background-color 0.2s ease;
        }
        
        .transaction-item:hover {
            background-color: var(--light);
            border-radius: 10px;
            padding: 15px;
            margin: 0 -10px;
        }
        
        .transaction-item:last-child {
            border-bottom: none;
        }
        
        .currency-badge {
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 6px;
            background: var(--light);
            color: var(--dark);
        }
        
        .welcome-section {
            background: linear-gradient(135deg, rgba(255,255,255,0.9), rgba(255,255,255,0.7));
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
            background: rgba(46, 139, 87, 0.1);
            border-radius: 15px;
        }
        
        .kes-amount {
            font-family: 'Courier New', monospace;
            font-weight: 600;
        }
        
        .flag-icon {
            width: 20px;
            height: 15px;
            display: inline-block;
            background: linear-gradient(180deg, #000 33%, #FF0000 33%, #FF0000 66%, #006600 66%);
            border-radius: 2px;
            margin-right: 5px;
            position: relative;
        }
        
        .flag-icon::after {
            content: '▲';
            position: absolute;
            top: -2px;
            left: 50%;
            transform: translateX(-50%);
            color: #000;
            font-size: 6px;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Navigation -->
        <nav class="navbar navbar-expand-lg navbar-dark">
            <div class="container">
                <a class="navbar-brand" href="dashboard.php">
                    <i class="fas fa-wallet me-2"></i>StablePay Kenya
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link active" href="dashboard.php">
                                <i class="fas fa-home me-1"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="wallet.php">
                                <i class="fas fa-wallet me-1"></i> Wallet
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="merchant.php">
                                <i class="fas fa-store me-1"></i> Merchant Portal
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="transactions.php">
                                <i class="fas fa-exchange-alt me-1"></i> Transactions
                            </a>
                        </li>
                    </ul>
                    <ul class="navbar-nav">
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle me-1"></i> <?php echo $_SESSION['user_name']; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                                <li><a class="dropdown-item" href="#"><i class="fas fa-cog me-2"></i>Settings</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="container mt-4">
            <!-- Welcome Message -->
            <div class="welcome-section">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h2 class="mb-2">Habari, <?php echo explode(' ', $_SESSION['user_name'])[0]; ?>! 👋</h2>
                        <p class="text-muted mb-0">Karibu nyumbani - Here's your financial overview</p>
                    </div>
                    <div class="col-md-4 text-end">
                        <div class="stats-grid">
                            <div class="stat-item">
                                <small class="text-muted">Exchange Rate</small>
                                <div class="kes-amount">1 USD = KES <?php echo number_format($exchangeRate, 2); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Balance Cards -->
            <div class="row">
                <div class="col-lg-4 col-md-6">
                    <div class="balance-card">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="mb-3">Jumla ya Salio</h6>
                                <h2 class="kes-amount mb-1">KES <?php echo number_format($totalBalanceKES, 2); ?></h2>
                                <small class="opacity-75">$<?php echo number_format($totalBalanceUSD, 2); ?> USD</small>
                            </div>
                            <i class="fas fa-kenya-flag fa-2x opacity-25"></i>
                        </div>
                        <div class="mt-3">
                            <span class="flag-icon"></span>
                            <small>Kenyan Shillings</small>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="balance-card usdc">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="mb-3">USDC Balance</h6>
                                <h3 class="mb-1"><?php echo number_format($usdcBalance, 2); ?> USDC</h3>
                                <small class="opacity-75">KES <?php echo number_format($usdcBalance * $exchangeRate, 2); ?></small>
                            </div>
                            <i class="fas fa-coins fa-2x opacity-25"></i>
                        </div>
                        <div class="mt-3">
                            <span class="currency-badge">USD Coin</span>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="balance-card usdt">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="mb-3">USDT Balance</h6>
                                <h3 class="mb-1"><?php echo number_format($usdtBalance, 2); ?> USDT</h3>
                                <small class="opacity-75">KES <?php echo number_format($usdtBalance * $exchangeRate, 2); ?></small>
                            </div>
                            <i class="fas fa-chart-line fa-2x opacity-25"></i>
                        </div>
                        <div class="mt-3">
                            <span class="currency-badge">Tether</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions and Transactions -->
            <div class="row mt-4">
                <div class="col-lg-8">
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Haraka Matumizi</h5>
                        </div>
                        <div class="card-body">
                            <div class="row text-center g-3">
                                <div class="col-6 col-md-3">
                                    <a href="send.php" class="quick-action-btn">
                                        <i class="fas fa-paper-plane"></i>
                                        <div>Tuma</div>
                                        <small class="text-muted">Send Money</small>
                                    </a>
                                </div>
                                <div class="col-6 col-md-3">
                                    <a href="receive.php" class="quick-action-btn">
                                        <i class="fas fa-qrcode"></i>
                                        <div>Pokewa</div>
                                        <small class="text-muted">Receive</small>
                                    </a>
                                </div>
                                <div class="col-6 col-md-3">
                                    <a href="wallet.php" class="quick-action-btn">
                                        <i class="fas fa-wallet"></i>
                                        <div>Mkoba</div>
                                        <small class="text-muted">Wallet</small>
                                    </a>
                                </div>
                                <div class="col-6 col-md-3">
                                    <a href="merchant.php" class="quick-action-btn">
                                        <i class="fas fa-store"></i>
                                        <div>Wafanyabiashara</div>
                                        <small class="text-muted">Merchant</small>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Additional Stats Card -->
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Statistics</h5>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-4">
                                    <div class="stat-item">
                                        <div class="h4 text-primary mb-1"><?php echo count($transactions); ?></div>
                                        <small class="text-muted">Total Transactions</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="stat-item">
                                        <div class="h4 text-success mb-1">2</div>
                                        <small class="text-muted">Active Wallets</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="stat-item">
                                        <div class="h4 text-warning mb-1">100%</div>
                                        <small class="text-muted">Success Rate</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Transactions</h5>
                        </div>
                        <div class="card-body">
                            <div id="recentTransactions">
                                <?php if (empty($transactions)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-exchange-alt fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Hakuna muamala bado</p>
                                        <small>No transactions yet</small>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($transactions as $transaction): ?>
                                        <div class="transaction-item">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                                        <strong class="text-truncate" style="max-width: 150px;">
                                                            <?php
                                                            if ($transaction['from_user_id'] == $_SESSION['user_id']) {
                                                                echo 'To: ' . $transaction['to_first_name'];
                                                            } else {
                                                                echo 'From: ' . $transaction['from_first_name'];
                                                            }
                                                            ?>
                                                        </strong>
                                                        <span class="badge <?php echo $transaction['from_user_id'] == $_SESSION['user_id'] ? 'bg-danger' : 'bg-success'; ?> ms-2">
                                                            <?php echo $transaction['from_user_id'] == $_SESSION['user_id'] ? '-' : '+'; ?>
                                                            <?php echo number_format($transaction['amount'], 2); ?>
                                                        </span>
                                                    </div>
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <small class="text-muted">
                                                            <?php echo date('M j, Y', strtotime($transaction['created_at'])); ?>
                                                        </small>
                                                        <span class="currency-badge"><?php echo $transaction['currency']; ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <div class="text-center mt-3">
                                <a href="transactions.php" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-list me-1"></i>Angalia Muamala Yote
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add some interactive animations
        document.addEventListener('DOMContentLoaded', function() {
            // Animate balance cards on load
            const balanceCards = document.querySelectorAll('.balance-card');
            balanceCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                card.classList.add('animate__animated', 'animate__fadeInUp');
            });
            
            // Add hover effects to dashboard cards
            const dashboardCards = document.querySelectorAll('.dashboard-card');
            dashboardCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>