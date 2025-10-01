<?php
session_start();
require_once 'auth.php';
$auth = new Auth();
$currentUser = $auth->getCurrentUser();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StablePay - Stablecoin Wallet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .auth-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        .balance-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin: 10px 0;
        }
        .dashboard-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .hidden {
            display: none;
        }
    </style>
</head>
<body>
    <?php if (!$auth->isLoggedIn()): ?>
    <!-- Authentication Section -->
    <div id="authSection" class="container d-flex align-items-center justify-content-center min-vh-100">
        <div class="row w-100">
            <div class="col-md-6 mx-auto">
                <div class="auth-container p-5">
                    <h2 class="text-center mb-4">
                        <i class="fas fa-wallet"></i> StablePay
                    </h2>
                    
                    <ul class="nav nav-tabs nav-fill mb-4">
                        <li class="nav-item">
                            <a class="nav-link active" id="login-tab" data-bs-toggle="tab" href="#login">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="register-tab" data-bs-toggle="tab" href="#register">Register</a>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="login">
                            <form id="loginForm">
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" id="loginEmail" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Password</label>
                                    <input type="password" class="form-control" id="loginPassword" required>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">Login</button>
                            </form>
                            <div id="loginMessage" class="mt-3"></div>
                        </div>

                        <div class="tab-pane fade" id="register">
                            <form id="registerForm">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">First Name</label>
                                        <input type="text" class="form-control" id="regFirstName" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Last Name</label>
                                        <input type="text" class="form-control" id="regLastName" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" id="regEmail" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Password</label>
                                    <input type="password" class="form-control" id="regPassword" required minlength="6">
                                </div>
                                <button type="submit" class="btn btn-success w-100">Create Account</button>
                            </form>
                            <div id="registerMessage" class="mt-3"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
    <!-- Main Application -->
    <div id="appSection">
        <nav class="navbar navbar-dark bg-dark">
            <div class="container">
                <a class="navbar-brand" href="#">
                    <i class="fas fa-wallet"></i> StablePay
                </a>
                <div class="navbar-nav ms-auto">
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo $_SESSION['user_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#" onclick="showSection('dashboard')">Dashboard</a></li>
                            <li><a class="dropdown-item" href="#" onclick="showSection('wallet')">Wallet</a></li>
                            <li><a class="dropdown-item" href="#" onclick="showSection('merchant')">Merchant Portal</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="#" onclick="logout()">Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>

        <div class="container mt-4">
            <div id="mainContent">
                <!-- Dashboard will be loaded here -->
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Modals -->
    <div class="modal fade" id="sendModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Send Stablecoins</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="sendForm">
                        <div class="mb-3">
                            <label class="form-label">Recipient Email</label>
                            <input type="email" class="form-control" id="recipientEmail" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Stablecoin</label>
                            <select class="form-select" id="sendCurrency" required>
                                <option value="USDC">USDC</option>
                                <option value="USDT">USDT</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Amount</label>
                            <input type="number" class="form-control" id="sendAmount" step="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description (Optional)</label>
                            <input type="text" class="form-control" id="sendDescription">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="processSend()">Send</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Authentication functions
        async function handleLogin(event) {
            event.preventDefault();
            const formData = new FormData();
            formData.append('action', 'login');
            formData.append('email', document.getElementById('loginEmail').value);
            formData.append('password', document.getElementById('loginPassword').value);

            try {
                const response = await fetch('auth.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (result.success) {
                    window.location.reload();
                } else {
                    showMessage('loginMessage', result.message, 'danger');
                }
            } catch (error) {
                showMessage('loginMessage', 'Login failed', 'danger');
            }
        }

        async function handleRegister(event) {
            event.preventDefault();
            const formData = new FormData();
            formData.append('action', 'register');
            formData.append('firstName', document.getElementById('regFirstName').value);
            formData.append('lastName', document.getElementById('regLastName').value);
            formData.append('email', document.getElementById('regEmail').value);
            formData.append('password', document.getElementById('regPassword').value);

            try {
                const response = await fetch('auth.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (result.success) {
                    showMessage('registerMessage', result.message, 'success');
                    document.getElementById('registerForm').reset();
                    setTimeout(() => {
                        document.getElementById('login-tab').click();
                        document.getElementById('loginEmail').value = document.getElementById('regEmail').value;
                    }, 1000);
                } else {
                    showMessage('registerMessage', result.message, 'danger');
                }
            } catch (error) {
                showMessage('registerMessage', 'Registration failed', 'danger');
            }
        }

        async function logout() {
            const formData = new FormData();
            formData.append('action', 'logout');
            
            await fetch('auth.php', {
                method: 'POST',
                body: formData
            });
            window.location.reload();
        }

        function showMessage(elementId, message, type) {
            const element = document.getElementById(elementId);
            element.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
        }

        // Wallet functions
        async function loadDashboard() {
            const [walletsResponse, transactionsResponse] = await Promise.all([
                fetch('wallet.php', {
                    method: 'POST',
                    body: new FormData().append('action', 'getWallets')
                }),
                fetch('wallet.php', {
                    method: 'POST',
                    body: new FormData().append('action', 'getTransactions')
                })
            ]);

            const walletsResult = await walletsResponse.json();
            const transactionsResult = await transactionsResponse.json();

            let totalBalance = 0;
            let walletsHtml = '';
            
            if (walletsResult.success) {
                walletsResult.wallets.forEach(wallet => {
                    totalBalance += parseFloat(wallet.balance);
                    walletsHtml += `
                        <div class="col-md-4">
                            <div class="balance-card">
                                <h6>${wallet.currency} Balance</h6>
                                <h3>${parseFloat(wallet.balance).toFixed(2)} ${wallet.currency}</h3>
                            </div>
                        </div>
                    `;
                });
            }

            let transactionsHtml = '<p class="text-muted">No transactions yet</p>';
            if (transactionsResult.success && transactionsResult.transactions.length > 0) {
                transactionsHtml = transactionsResult.transactions.map(tx => `
                    <div class="transaction-item">
                        <div>
                            <strong>${tx.description || 'Transfer'}</strong>
                            <div class="text-muted small">
                                ${new Date(tx.created_at).toLocaleDateString()}
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="badge ${tx.from_user_id == <?php echo $_SESSION['user_id'] ?? 0; ?> ? 'bg-danger' : 'bg-success'}">
                                ${tx.from_user_id == <?php echo $_SESSION['user_id'] ?? 0; ?> ? '-' : '+'}${tx.amount} ${tx.currency}
                            </span>
                        </div>
                    </div>
                `).join('');
            }

            document.getElementById('mainContent').innerHTML = `
                <div class="row">
                    <div class="col-12">
                        <h2 class="text-white mb-4">Welcome, <?php echo $_SESSION['user_name'] ?? 'User'; ?>!</h2>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-8">
                        <div class="dashboard-card">
                            <div class="card-body">
                                <h4>Wallet Overview</h4>
                                <div class="row">
                                    ${walletsHtml}
                                </div>
                            </div>
                        </div>
                        <div class="dashboard-card mt-4">
                            <div class="card-body">
                                <h5>Quick Actions</h5>
                                <div class="row text-center">
                                    <div class="col-3">
                                        <button class="btn btn-outline-primary w-100" onclick="showSendModal()">
                                            <i class="fas fa-paper-plane fa-2x mb-2"></i><br>Send
                                        </button>
                                    </div>
                                    <div class="col-3">
                                        <button class="btn btn-outline-success w-100" onclick="showReceiveModal()">
                                            <i class="fas fa-qrcode fa-2x mb-2"></i><br>Receive
                                        </button>
                                    </div>
                                    <div class="col-3">
                                        <button class="btn btn-outline-info w-100" onclick="showSection('wallet')">
                                            <i class="fas fa-wallet fa-2x mb-2"></i><br>Wallet
                                        </button>
                                    </div>
                                    <div class="col-3">
                                        <button class="btn btn-outline-warning w-100" onclick="showSection('merchant')">
                                            <i class="fas fa-store fa-2x mb-2"></i><br>Merchant
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="dashboard-card">
                            <div class="card-body">
                                <h5>Recent Transactions</h5>
                                <div id="recentTransactions">${transactionsHtml}</div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        async function showSection(section) {
            if (section === 'dashboard') {
                await loadDashboard();
            } else if (section === 'wallet') {
                // Implement wallet section
                alert('Wallet section would load here');
            } else if (section === 'merchant') {
                // Implement merchant section
                alert('Merchant section would load here');
            }
        }

        function showSendModal() {
            const modal = new bootstrap.Modal(document.getElementById('sendModal'));
            modal.show();
        }

        async function processSend() {
            const formData = new FormData();
            formData.append('action', 'sendMoney');
            formData.append('toEmail', document.getElementById('recipientEmail').value);
            formData.append('currency', document.getElementById('sendCurrency').value);
            formData.append('amount', document.getElementById('sendAmount').value);
            formData.append('description', document.getElementById('sendDescription').value);

            try {
                const response = await fetch('wallet.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (result.success) {
                    alert('Transfer successful!');
                    const modal = bootstrap.Modal.getInstance(document.getElementById('sendModal'));
                    modal.hide();
                    document.getElementById('sendForm').reset();
                    loadDashboard();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Transfer failed');
            }
        }

        // Initialize
        <?php if ($auth->isLoggedIn()): ?>
        document.addEventListener('DOMContentLoaded', function() {
            loadDashboard();
        });
        <?php else: ?>
        document.getElementById('loginForm').addEventListener('submit', handleLogin);
        document.getElementById('registerForm').addEventListener('submit', handleRegister);
        <?php endif; ?>
    </script>
</body>
</html>