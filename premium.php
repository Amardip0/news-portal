<?php
session_start();
require 'admin/config.php';

if (empty($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user info
$user_query = $conn->prepare("SELECT name, email, is_premium FROM users WHERE id = ?");
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_result = $user_query->get_result();
$user = $user_result->fetch_assoc();

// Get active subscription if any
$subscription_query = $conn->prepare("
    SELECT ps.*, pp.name as plan_name, pp.duration_days 
    FROM premium_subscriptions ps
    JOIN premium_plans pp ON ps.plan_id = pp.id
    WHERE ps.user_id = ? AND ps.status = 'active' AND ps.end_date >= CURDATE()
    ORDER BY ps.end_date DESC
    LIMIT 1
");
$subscription_query->bind_param("i", $user_id);
$subscription_query->execute();
$subscription_result = $subscription_query->get_result();
$active_subscription = $subscription_result->fetch_assoc();

// Get all premium plans
$plans_query = $conn->query("SELECT * FROM premium_plans WHERE is_active = TRUE ORDER BY price");
$plans = [];
while($plan = $plans_query->fetch_assoc()) {
    $plan['features'] = json_decode($plan['features'], true);
    $plans[] = $plan;
}

// Handle subscription (simplified - in production integrate with payment gateway)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subscribe'])) {
    $plan_id = (int)$_POST['plan_id'];
    $plan_query = $conn->prepare("SELECT * FROM premium_plans WHERE id = ?");
    $plan_query->bind_param("i", $plan_id);
    $plan_query->execute();
    $plan = $plan_query->get_result()->fetch_assoc();
    
    if ($plan) {
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d', strtotime("+{$plan['duration_days']} days"));
        $payment_id = 'PAY_' . uniqid() . '_' . time();
        
        // Create subscription
        $stmt = $conn->prepare("
            INSERT INTO premium_subscriptions 
            (user_id, plan_id, payment_id, amount, start_date, end_date, status)
            VALUES (?, ?, ?, ?, ?, ?, 'active')
        ");
        $stmt->bind_param("iisdss", $user_id, $plan_id, $payment_id, $plan['price'], $start_date, $end_date);
        
        if ($stmt->execute()) {
            // Update user premium status
            $update_user = $conn->prepare("UPDATE users SET is_premium = TRUE WHERE id = ?");
            $update_user->bind_param("i", $user_id);
            $update_user->execute();
            
            $_SESSION['success'] = "Premium subscription activated successfully!";
            header("Location: premium.php");
            exit;
        }
    }
}

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_subscription'])) {
    $update = $conn->prepare("UPDATE premium_subscriptions SET status = 'cancelled' WHERE user_id = ? AND status = 'active'");
    $update->bind_param("i", $user_id);
    
    if ($update->execute()) {
        $update_user = $conn->prepare("UPDATE users SET is_premium = FALSE WHERE id = ?");
        $update_user->bind_param("i", $user_id);
        $update_user->execute();
        
        $_SESSION['success'] = "Subscription cancelled successfully";
        header("Location: premium.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Membership - News Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --dark-green: #134E5E;
            --light-green: #71B280;
            --light-bg: #F0F7F1;
            --white: #ffffff;
            --text-dark: #134E5E;
            --text-light: #5D737E;
            --gradient-bg: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
            --gradient-light: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
            --gold-gradient: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
            --platinum-gradient: linear-gradient(135deg, #E5E4E2 0%, #B9B6B2 100%);
        }

        body {
            background-color: var(--light-bg);
            color: var(--text-dark);
            font-family: 'Inter', 'Segoe UI', sans-serif;
        }

        .gradient-text {
            background: var(--gradient-bg);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .gold-gradient-text {
            background: var(--gold-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .card-shadow {
            box-shadow: 0 10px 40px rgba(19, 78, 94, 0.1);
        }

        .premium-badge {
            background: var(--gold-gradient);
            color: #856404;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .plan-card {
            transition: all 0.3s ease;
            border-radius: 20px;
            overflow: hidden;
            position: relative;
        }

        .plan-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(19, 78, 94, 0.2);
        }

        .plan-card.popular {
            border: 3px solid var(--light-green);
            position: relative;
            top: -20px;
        }

        .plan-card.popular::before {
            content: 'MOST POPULAR';
            position: absolute;
            top: -15px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--gradient-bg);
            color: white;
            padding: 6px 20px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            z-index: 10;
        }

        .feature-list li {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .feature-list i {
            color: var(--light-green);
        }

        .price {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .currency {
            font-size: 1.5rem;
            vertical-align: super;
        }

        .premium-article-lock {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(19, 78, 94, 0.9);
            color: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            backdrop-filter: blur(10px);
            z-index: 20;
            width: 80%;
            max-width: 300px;
        }

        .premium-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, rgba(19, 78, 94, 0.7), rgba(113, 178, 128, 0.7));
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10;
        }
    </style>
</head>
<body>
    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- Header (Same as index.php) -->
    <div class="header-fixed">
        <nav class="bg-[#134E5E] text-white shadow-lg">
            <div class="container mx-auto px-4 py-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        <div class="flex items-center space-x-2">
                            <a href="index.php" class="flex items-center space-x-2 hover:opacity-80 transition">
                                <i class="fas fa-tree w-6 h-6 text-[#71B280]"></i>
                                <h1 class="text-xl font-bold">News Hub</h1>
                            </a>
                        </div>
                    </div>
                    <div class="flex items-center space-x-4">
                        <!-- User Profile -->
                        <div class="relative group">
                            <button class="flex items-center space-x-2 focus:outline-none">
                                <div class="w-9 h-9 rounded-full bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white font-semibold shadow-md">
                                    <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
                                </div>
                                <span class="hidden md:inline text-sm font-medium"><?= htmlspecialchars($user['name'] ?? 'User') ?></span>
                                <i class="fas fa-chevron-down w-4 h-4 hidden md:block"></i>
                            </button>
                            <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2 z-50 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200">
                                <div class="px-4 py-3 border-b border-gray-100">
                                    <p class="text-sm font-semibold text-gray-800"><?= htmlspecialchars($user['name'] ?? 'User') ?></p>
                                    <p class="text-xs text-gray-600 truncate"><?= htmlspecialchars($user['email'] ?? '') ?></p>
                                </div>
                                <a href="index.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-home mr-2"></i> Home
                                </a>
                                <a href="premium.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-crown mr-2"></i> Premium
                                </a>
                                <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-gray-50">
                                    <i class="fas fa-sign-out-alt mr-2"></i> Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="pt-16 pb-12">
        <div class="container mx-auto px-4">
            <!-- Premium Status Banner -->
            <div class="mb-8">
                <div class="bg-gradient-to-r from-[#134E5E] via-[#71B280] to-[#9CCB86] rounded-2xl p-6 text-white card-shadow">
                    <div class="flex flex-col md:flex-row items-center justify-between">
                        <div class="text-center md:text-left">
                            <h1 class="text-3xl font-bold mb-2">Premium Membership</h1>
                            <p class="text-white/90 text-lg">
                                <?php if($user['is_premium'] && $active_subscription): ?>
                                    <span class="premium-badge">
                                        <i class="fas fa-crown"></i> PREMIUM MEMBER
                                    </span>
                                    <span class="ml-4">Your plan: <strong><?= $active_subscription['plan_name'] ?></strong> 
                                    (Valid until <?= date('M d, Y', strtotime($active_subscription['end_date'])) ?>)</span>
                                <?php else: ?>
                                    Upgrade to unlock exclusive features and content
                                <?php endif; ?>
                            </p>
                        </div>
                        <?php if(!$user['is_premium']): ?>
                        <button onclick="document.getElementById('plans').scrollIntoView({behavior: 'smooth'})" 
                                class="mt-4 md:mt-0 bg-white text-[#134E5E] px-6 py-3 rounded-full font-bold hover:bg-gray-100 transition-all duration-200 shadow-lg">
                            <i class="fas fa-bolt mr-2"></i> Upgrade Now
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Benefits Section -->
            <div class="mb-12">
                <h2 class="text-2xl font-bold text-center mb-8 gradient-text">Why Go Premium?</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-white rounded-2xl p-6 card-shadow text-center">
                        <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gradient-to-br from-[#134E5E] to-[#71B280] flex items-center justify-center">
                            <i class="fas fa-newspaper text-2xl text-white"></i>
                        </div>
                        <h3 class="text-xl font-bold mb-3">Exclusive Articles</h3>
                        <p class="text-gray-600">Access premium-only content from top journalists and industry experts.</p>
                    </div>
                    
                    <div class="bg-white rounded-2xl p-6 card-shadow text-center">
                        <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gradient-to-br from-[#134E5E] to-[#71B280] flex items-center justify-content">
                            <i class="fas fa-adjust text-2xl text-white"></i>
                        </div>
                        <h3 class="text-xl font-bold mb-3">Ad-Free Experience</h3>
                        <p class="text-gray-600">Read without interruptions and enjoy a clean, focused reading experience.</p>
                    </div>
                    
                    <div class="bg-white rounded-2xl p-6 card-shadow text-center">
                        <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gradient-to-br from-[#134E5E] to-[#71B280] flex items-center justify-content">
                            <i class="fas fa-download text-2xl text-white"></i>
                        </div>
                        <h3 class="text-xl font-bold mb-3">Offline Reading</h3>
                        <p class="text-gray-600">Download articles and read them anytime, anywhere without internet.</p>
                    </div>
                </div>
            </div>

            <!-- Subscription Plans -->
            <div id="plans" class="mb-12">
                <h2 class="text-2xl font-bold text-center mb-2 gradient-text">Choose Your Plan</h2>
                <p class="text-gray-600 text-center mb-8">Select the plan that best fits your reading habits</p>
                
                <?php if(isset($_SESSION['success'])): ?>
                    <div class="mb-6 p-4 bg-green-100 text-green-700 rounded-lg">
                        <?= $_SESSION['success'] ?>
                        <?php unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-5xl mx-auto">
                    <?php foreach($plans as $index => $plan): ?>
                        <div class="plan-card <?= $plan['name'] == 'Yearly' ? 'popular' : '' ?>">
                            <div class="bg-white h-full rounded-2xl overflow-hidden border border-gray-200">
                                <?php if($plan['name'] == 'Yearly'): ?>
                                    <div class="bg-gradient-to-r from-[#134E5E] to-[#71B280] text-white text-center py-3">
                                        <i class="fas fa-fire mr-2"></i> BEST VALUE
                                    </div>
                                <?php endif; ?>
                                
                                <div class="p-8">
                                    <h3 class="text-2xl font-bold mb-4 text-center"><?= $plan['name'] ?></h3>
                                    <div class="text-center mb-6">
                                        <div class="price gold-gradient-text">
                                            <span class="currency">$</span><?= $plan['price'] ?>
                                        </div>
                                        <p class="text-gray-600">
                                            <?php if($plan['duration_days'] >= 365): ?>
                                                per year
                                            <?php elseif($plan['duration_days'] >= 30): ?>
                                                per month
                                            <?php else: ?>
                                                one time
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    
                                    <ul class="feature-list mb-8">
                                        <?php foreach($plan['features'] as $feature): ?>
                                            <li>
                                                <i class="fas fa-check-circle"></i>
                                                <span><?= htmlspecialchars($feature) ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                    
                                    <?php if($user['is_premium'] && $active_subscription): ?>
                                        <?php if($active_subscription['plan_id'] == $plan['id']): ?>
                                            <button class="w-full bg-gray-300 text-gray-600 py-3 rounded-full font-bold cursor-not-allowed">
                                                <i class="fas fa-check mr-2"></i> Current Plan
                                            </button>
                                        <?php else: ?>
                                            <form method="POST" onsubmit="return confirm('Are you sure you want to switch to this plan?')">
                                                <input type="hidden" name="plan_id" value="<?= $plan['id'] ?>">
                                                <button type="submit" name="subscribe" 
                                                        class="w-full bg-gradient-to-r from-[#134E5E] to-[#71B280] text-white py-3 rounded-full font-bold hover:opacity-90 transition-all duration-200">
                                                    Switch Plan
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <form method="POST">
                                            <input type="hidden" name="plan_id" value="<?= $plan['id'] ?>">
                                            <button type="submit" name="subscribe" 
                                                    class="w-full bg-gradient-to-r from-[#134E5E] to-[#71B280] text-white py-3 rounded-full font-bold hover:opacity-90 transition-all duration-200">
                                                Get Started
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Current Subscription Details -->
            <?php if($user['is_premium'] && $active_subscription): ?>
            <div class="bg-white rounded-2xl p-8 card-shadow max-w-3xl mx-auto mb-12">
                <h2 class="text-2xl font-bold mb-6 gradient-text text-center">Your Premium Account</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-gradient-to-br from-[#F0F7F1] to-[#E4EDE6] p-6 rounded-xl">
                        <h3 class="font-bold text-lg mb-4 flex items-center">
                            <i class="fas fa-crown mr-2 text-yellow-500"></i>
                            Subscription Details
                        </h3>
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Plan:</span>
                                <span class="font-bold"><?= $active_subscription['plan_name'] ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Started:</span>
                                <span class="font-bold"><?= date('M d, Y', strtotime($active_subscription['start_date'])) ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Expires:</span>
                                <span class="font-bold"><?= date('M d, Y', strtotime($active_subscription['end_date'])) ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Status:</span>
                                <span class="font-bold text-green-600">ACTIVE</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-gradient-to-br from-[#F0F7F1] to-[#E4EDE6] p-6 rounded-xl">
                        <h3 class="font-bold text-lg mb-4 flex items-center">
                            <i class="fas fa-gem mr-2 text-[#71B280]"></i>
                            Premium Benefits
                        </h3>
                        <ul class="space-y-2">
                            <li class="flex items-center">
                                <i class="fas fa-check text-green-500 mr-2"></i>
                                <span>Unlimited premium articles</span>
                            </li>
                            <li class="flex items-center">
                                <i class="fas fa-check text-green-500 mr-2"></i>
                                <span>Ad-free reading experience</span>
                            </li>
                            <li class="flex items-center">
                                <i class="fas fa-check text-green-500 mr-2"></i>
                                <span>Offline downloads available</span>
                            </li>
                            <li class="flex items-center">
                                <i class="fas fa-check text-green-500 mr-2"></i>
                                <span>Priority customer support</span>
                            </li>
                        </ul>
                    </div>
                </div>
                
                <div class="mt-8 pt-6 border-t border-gray-200 text-center">
                    <form method="POST" onsubmit="return confirm('Are you sure you want to cancel your subscription? You will lose access to premium features immediately.')">
                        <button type="submit" name="cancel_subscription" 
                                class="bg-gradient-to-r from-red-500 to-red-600 text-white px-8 py-3 rounded-full font-bold hover:shadow-lg transition-all duration-200">
                            <i class="fas fa-times mr-2"></i> Cancel Subscription
                        </button>
                    </form>
                    <p class="text-sm text-gray-600 mt-4">
                        Cancellation takes effect immediately. No refunds for unused time.
                    </p>
                </div>
            </div>
            <?php endif; ?>

            <!-- FAQ Section -->
            <div class="max-w-3xl mx-auto">
                <h2 class="text-2xl font-bold text-center mb-8 gradient-text">Frequently Asked Questions</h2>
                <div class="space-y-4">
                    <div class="bg-white rounded-xl p-6 card-shadow">
                        <h3 class="font-bold text-lg mb-2 flex items-center">
                            <i class="fas fa-question-circle mr-2 text-[#71B280]"></i>
                            Can I cancel my subscription anytime?
                        </h3>
                        <p class="text-gray-600">Yes, you can cancel your subscription at any time. Your premium access will remain active until the end of your current billing period.</p>
                    </div>
                    
                    <div class="bg-white rounded-xl p-6 card-shadow">
                        <h3 class="font-bold text-lg mb-2 flex items-center">
                            <i class="fas fa-question-circle mr-2 text-[#71B280]"></i>
                            Do you offer refunds?
                        </h3>
                        <p class="text-gray-600">We offer a 7-day money-back guarantee for new subscribers. If you're not satisfied, contact our support team within 7 days of purchase.</p>
                    </div>
                    
                    <div class="bg-white rounded-xl p-6 card-shadow">
                        <h3 class="font-bold text-lg mb-2 flex items-center">
                            <i class="fas fa-question-circle mr-2 text-[#71B280]"></i>
                            Can I switch between plans?
                        </h3>
                        <p class="text-gray-600">Yes, you can upgrade or downgrade your plan at any time. The changes will take effect at the start of your next billing cycle.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showToast(message, type = 'success', duration = 3000) {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');

            toast.className = `toast ${type}`;
            toast.innerHTML = `
                <div class="toast-icon">
                    <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'exclamation' : 'info'}-circle"></i>
                </div>
                <div class="toast-content">
                    <div class="toast-title">${type === 'success' ? 'Success!' : type === 'error' ? 'Error!' : 'Info!'}</div>
                    <div class="toast-message">${message}</div>
                </div>
                <button class="toast-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            `;

            container.appendChild(toast);
            setTimeout(() => toast.classList.add('show'), 10);

            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, duration);
        }
    </script>
</body>
</html>