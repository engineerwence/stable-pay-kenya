<?php
require_once 'database.php';
require_once 'auth_functions.php';
redirectIfNotLoggedIn();

$db = new Database();
$conn = $db->getConnection();

// Get filter parameters
$filter = $_GET['filter'] ?? 'all';
$currency = $_GET['currency'] ?? 'all';
$dateRange = $_GET['date_range'] ?? 'all';

// Build query with filters
$query = "SELECT t.*, 
                 u1.first_name as from_first_name, u1.last_name as from_last_name,
                 u2.first_name as to_first_name, u2.last_name as to_last_name
          FROM transactions t
          LEFT JOIN users u1 ON t.from_user_id = u1.id
          LEFT JOIN users u2 ON t.to_user_id = u2.id
          WHERE (t.from_user_id = ? OR t.to_user_id = ?)";

$params = [$_SESSION['user_id'], $_SESSION['user_id']];

// Apply filters
if ($filter !== 'all') {
    if ($filter === 'sent') {
        $query .= " AND t.from_user_id = ?";
        $params[] = $_SESSION['user_id'];
    } elseif ($filter === 'received') {
        $query .= " AND t.to_user_id = ?";
        $params[] = $_SESSION['user_id'];
    }
}

if ($currency !== 'all') {
    $query .= " AND t.currency = ?";
    $params[] = $currency;
}

if ($dateRange !== 'all') {
    $dateCondition = "";
    switch ($dateRange) {
        case 'today':
            $dateCondition = "DATE(t.created_at) = CURDATE()";
            break;
        case 'week':
            $dateCondition = "t.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $dateCondition = "t.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
            break;
    }
    $query .= " AND " . $dateCondition;
}

$query .= " ORDER BY t.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get transaction stats
$query = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN from_user_id = ? THEN amount ELSE 0 END) as sent_amount,
            SUM(CASE WHEN to_user_id = ? THEN amount ELSE 0 END) as received_amount
          FROM transactions 
          WHERE from_user_id = ? OR to_user_id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - StablePay Kenya</title>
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
        
        .dashboard-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            border: 1px solid var(--border);
            margin-bottom: 25px;
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border-radius: 20px 20px 0 0;
            padding: 20px 25px;
            font-weight: 600;
        }
        
        .stat-card {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .transaction-item {
            border-left: 4px solid var(--primary);
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 10px;
            background: var(--light);
            transition: transform 0.2s ease;
        }
        
        .transaction-item:hover {
            transform: translateX(5px);
            background: white;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
        }
        
        .transaction-sent {
            border-left-color: #EF4444;
        }
        
        .transaction-received {
            border-left-color: #10B981;
        }
        
        .filter-active {
            background: var(--primary) !important;
            color: white !important;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <?php include 'navbar.php'; ?>

        <div class="container mt-4">
            <!-- Header -->
            <div class="row mb-4">
                <div class="col-12">
                    <h2><i class="fas fa-exchange-alt me-2"></i>Transactions History</h2>
                    <p class="text-muted">View and filter your transaction history</p>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="stat-card">
                        <i class="fas fa-list-alt fa-2x mb-2"></i>
                        <h4><?php echo $stats['total'] ?? 0; ?></h4>
                        <p>Total Transactions</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card" style="background: linear-gradient(135deg, #EF4444, #DC2626);">
                        <i class="fas fa-arrow-up fa-2x mb-2"></i>
                        <h4>$<?php echo number_format($stats['sent_amount'] ?? 0, 2); ?></h4>
                        <p>Total Sent</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card" style="background: linear-gradient(135deg, #10B981, #059669);">
                        <i class="fas fa-arrow-down fa-2x mb-2"></i>
                        <h4>$<?php echo number_format($stats['received_amount'] ?? 0, 2); ?></h4>
                        <p>Total Received</p>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="dashboard-card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Transaction Type</label>
                            <select class="form-select" name="filter">
                                <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Transactions</option>
                                <option value="sent" <?php echo $filter === 'sent' ? 'selected' : ''; ?>>Sent Only</option>
                                <option value="received" <?php echo $filter === 'received' ? 'selected' : ''; ?>>Received Only</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Currency</label>
                            <select class="form-select" name="currency">
                                <option value="all" <?php echo $currency === 'all' ? 'selected' : ''; ?>>All Currencies</option>
                                <option value="USDC" <?php echo $currency === 'USDC' ? 'selected' : ''; ?>>USDC</option>
                                <option value="USDT" <?php echo $currency === 'USDT' ? 'selected' : ''; ?>>USDT</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Date Range</label>
                            <select class="form-select" name="date_range">
                                <option value="all" <?php echo $dateRange === 'all' ? 'selected' : ''; ?>>All Time</option>
                                <option value="today" <?php echo $dateRange === 'today' ? 'selected' : ''; ?>>Today</option>
                                <option value="week" <?php echo $dateRange === 'week' ? 'selected' : ''; ?>>Last 7 Days</option>
                                <option value="month" <?php echo $dateRange === 'month' ? 'selected' : ''; ?>>Last 30 Days</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-filter me-2"></i>Apply Filters
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Transactions List -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-history me-2"></i>
                        Transaction History 
                        <span class="badge bg-light text-dark ms-2"><?php echo count($transactions); ?> records</span>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($transactions)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-exchange-alt fa-4x text-muted mb-3"></i>
                            <h5 class="text-muted">No transactions found</h5>
                            <p class="text-muted">Your transaction history will appear here</p>
                            <a href="send.php" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-2"></i>Make Your First Transaction
                            </a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($transactions as $transaction): ?>
                            <?php
                            $isSent = $transaction['from_user_id'] == $_SESSION['user_id'];
                            $transactionClass = $isSent ? 'transaction-sent' : 'transaction-received';
                            ?>
                            <div class="transaction-item <?php echo $transactionClass; ?>">
                                <div class="row align-items-center">
                                    <div class="col-md-6">
                                        <div class="d-flex align-items-center">
                                            <div class="me-3">
                                                <div class="rounded-circle bg-<?php echo $isSent ? 'danger' : 'success'; ?> text-white p-2">
                                                    <i class="fas fa-<?php echo $isSent ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                                </div>
                                            </div>
                                            <div>
                                                <h6 class="mb-1">
                                                    <?php if ($isSent): ?>
                                                        To: <?php echo $transaction['to_first_name'] . ' ' . $transaction['to_last_name']; ?>
                                                    <?php else: ?>
                                                        From: <?php echo $transaction['from_first_name'] . ' ' . $transaction['from_last_name']; ?>
                                                    <?php endif; ?>
                                                </h6>
                                                <p class="mb-1 text-muted"><?php echo $transaction['description'] ?: 'Payment transfer'; ?></p>
                                                <small class="text-muted">
                                                    <i class="fas fa-clock me-1"></i>
                                                    <?php echo date('M j, Y g:i A', strtotime($transaction['created_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3 text-center">
                                        <span class="badge bg-light text-dark fs-6">
                                            <?php echo $transaction['currency']; ?>
                                        </span>
                                    </div>
                                    <div class="col-md-3 text-end">
                                        <div class="h5 mb-1 <?php echo $isSent ? 'text-danger' : 'text-success'; ?>">
                                            <?php echo ($isSent ? '-' : '+') . number_format($transaction['amount'], 2); ?>
                                        </div>
                                        <small class="text-muted">
                                            KES <?php echo number_format($transaction['amount'] * 150, 2); ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>