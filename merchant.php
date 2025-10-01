<?php
require_once 'database.php';
require_once 'auth_functions.php';
redirectIfNotLoggedIn();

$db = new Database();
$conn = $db->getConnection();

// Handle invoice creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_invoice'])) {
    $amount = floatval($_POST['amount']);
    $currency = $_POST['currency'];
    $description = $_POST['description'];
    
    $query = "INSERT INTO invoices (merchant_id, amount, currency, description) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    
    if ($stmt->execute([$_SESSION['user_id'], $amount, $currency, $description])) {
        $success = "Invoice created successfully!";
    } else {
        $error = "Failed to create invoice. Please try again.";
    }
}

// Get merchant invoices
$query = "SELECT * FROM invoices WHERE merchant_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get merchant stats
$query = "SELECT 
            COUNT(*) as total_invoices,
            SUM(amount) as total_amount,
            SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as paid_amount
          FROM invoices 
          WHERE merchant_id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Merchant Portal - StablePay Kenya</title>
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
            transition: transform 0.3s ease;
        }
        
        .dashboard-card:hover {
            transform: translateY(-2px);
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
        }
        
        .invoice-item {
            border-left: 4px solid var(--primary);
            padding-left: 15px;
            margin-bottom: 15px;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-pending { background: #FEF3C7; color: #92400E; }
        .status-paid { background: #D1FAE5; color: #065F46; }
        .status-expired { background: #FEE2E2; color: #991B1B; }
    </style>
</head>
<body>
    <div class="app-container">
        <?php include 'navbar.php'; ?>

        <div class="container mt-4">
            <!-- Header -->
            <div class="row mb-4">
                <div class="col-12">
                    <h2><i class="fas fa-store me-2"></i>Merchant Portal</h2>
                    <p class="text-muted">Manage your business payments and invoices</p>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="stat-card">
                        <i class="fas fa-receipt fa-2x mb-2"></i>
                        <h4><?php echo $stats['total_invoices'] ?? 0; ?></h4>
                        <p>Total Invoices</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card" style="background: linear-gradient(135deg, #F59E0B, #D97706);">
                        <i class="fas fa-money-bill-wave fa-2x mb-2"></i>
                        <h4>KES <?php echo number_format(($stats['total_amount'] ?? 0) * 150, 2); ?></h4>
                        <p>Total Volume</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card" style="background: linear-gradient(135deg, #10B981, #059669);">
                        <i class="fas fa-check-circle fa-2x mb-2"></i>
                        <h4>KES <?php echo number_format(($stats['paid_amount'] ?? 0) * 150, 2); ?></h4>
                        <p>Paid Amount</p>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Create Invoice Form -->
                <div class="col-lg-6">
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Create New Invoice</h5>
                        </div>
                        <div class="card-body">
                            <?php if (isset($success)): ?>
                                <div class="alert alert-success"><?php echo $success; ?></div>
                            <?php endif; ?>
                            <?php if (isset($error)): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>

                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Amount (USD)</label>
                                    <input type="number" class="form-control" name="amount" step="0.01" min="0.01" required>
                                    <small class="text-muted">Amount in US Dollars</small>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Currency</label>
                                    <select class="form-select" name="currency" required>
                                        <option value="USDC">USDC</option>
                                        <option value="USDT">USDT</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea class="form-control" name="description" rows="3" placeholder="Describe the product or service..." required></textarea>
                                </div>
                                <button type="submit" name="create_invoice" class="btn btn-primary w-100">
                                    <i class="fas fa-receipt me-2"></i>Create Invoice
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Payment Instructions -->
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Payment Instructions</h5>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info">
                                <h6>How customers can pay:</h6>
                                <ol class="mb-0">
                                    <li>Share your invoice ID with the customer</li>
                                    <li>Customer goes to "Pay Invoice" in their wallet</li>
                                    <li>They enter the invoice ID and complete payment</li>
                                    <li>Payment status updates automatically</li>
                                </ol>
                            </div>
                            <div class="text-center">
                                <p class="mb-1"><strong>Your Merchant ID:</strong></p>
                                <code class="bg-light p-2 rounded">MERCHANT<?php echo $_SESSION['user_id']; ?></code>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Invoices List -->
                <div class="col-lg-6">
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-list me-2"></i>Recent Invoices</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($invoices)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No invoices created yet</p>
                                    <small>Create your first invoice to get started</small>
                                </div>
                            <?php else: ?>
                                <?php foreach ($invoices as $invoice): ?>
                                    <div class="invoice-item">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h6 class="mb-1">Invoice #<?php echo $invoice['id']; ?></h6>
                                                <p class="mb-1 text-muted"><?php echo $invoice['description']; ?></p>
                                                <small class="text-muted">
                                                    Created: <?php echo date('M j, Y g:i A', strtotime($invoice['created_at'])); ?>
                                                </small>
                                            </div>
                                            <span class="status-badge status-<?php echo $invoice['status']; ?>">
                                                <?php echo ucfirst($invoice['status']); ?>
                                            </span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="h5 mb-0">
                                                <?php echo number_format($invoice['amount'], 2); ?> <?php echo $invoice['currency']; ?>
                                            </span>
                                            <div>
                                                <small class="text-muted me-2">
                                                    KES <?php echo number_format($invoice['amount'] * 150, 2); ?>
                                                </small>
                                                <button class="btn btn-sm btn-outline-primary" onclick="copyInvoiceId(<?php echo $invoice['id']; ?>)">
                                                    <i class="fas fa-copy"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function copyInvoiceId(invoiceId) {
            navigator.clipboard.writeText('INV' + invoiceId).then(function() {
                alert('Invoice ID copied to clipboard: INV' + invoiceId);
            });
        }
    </script>
</body>
</html>