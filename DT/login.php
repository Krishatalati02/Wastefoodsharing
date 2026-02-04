<?php
session_start();
require_once 'config.php'; // Loads $pdo

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Please fill in both fields.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, name, password FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid email or password.";
            }
        } catch (Exception $e) {
            $error = "Login failed. Try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Login | Meal Bridge</title>

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

  <style>
    :root {
      --primary: #38b371;
      --danger: #dc3545;
      --dark: #212529;
    }

    /* Animated gradient background */
    body {
      min-height: 100vh;
      background: linear-gradient(-45deg, #e6f9ec, #d0f4e2, #b8ead6, #a1e0c9);
      background-size: 400% 400%;
      animation: gradientShift 12s ease infinite;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    @keyframes gradientShift {
      0%   {background-position: 0% 50%;}
      50%  {background-position: 100% 50%;}
      100% {background-position: 0% 50%;}
    }

    /* Navbar */
    .navbar {
      background: rgba(255,255,255,0.12) !important;
      backdrop-filter: blur(10px);
      border-bottom: 1px solid rgba(255,255,255,0.2);
    }

    /* Login card – glassmorphism */
    .login-card {
      background: rgba(255,255,255,0.22);
      backdrop-filter: blur(12px);
      border-radius: 1.8rem;
      border: 1px solid rgba(255,255,255,0.3);
      box-shadow: 0 12px 35px rgba(0,0,0,0.12);
      padding: 2.5rem 2rem;
      max-width: 420px;
      width: 100%;
    }

    .login-title {
      font-weight: 800;
      font-size: 1.85rem;
      background: linear-gradient(135deg, var(--primary), var(--danger));
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
    }

    /* Input focus glow */
    .form-control {
      border-radius: .85rem;
      border: 1.5px solid rgba(56,179,113,0.3);
      background: rgba(255,255,255,0.6);
      transition: all .25s ease;
    }
    .form-control:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 0.25rem rgba(56,179,113,0.25);
      background: #fff;
    }

    /* Button */
    .btn-login {
      border-radius: 50px;
      padding: .75rem;
      font-weight: 600;
      background: linear-gradient(135deg, var(--primary), #2d8f5b);
      border: none;
      transition: all .3s ease;
    }
    .btn-login:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(56,179,113,0.4);
    }

    /* Social buttons */
    .btn-social {
      border-radius: 50px;
      padding: .65rem;
      font-weight: 500;
    }

    /* Divider */
    .divider {
      display: flex;
      align-items: center;
      text-align: center;
      color: #666;
      font-size: .9rem;
      margin: 1.5rem 0;
    }
    .divider::before,
    .divider::after {
      content: '';
      flex: 1;
      border-bottom: 1px solid #ddd;
      margin: 0 .75rem;
    }

    /* Alert */
    .alert {
      border-radius: .85rem;
      font-size: .9rem;
    }

    /* Responsive */
    @media (max-width: 480px) {
      .login-card { padding: 2rem 1.5rem; }
      .login-title { font-size: 1.6rem; }
    }
  </style>
</head>
<body>

  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
      <a class="navbar-brand text-success fw-bold fs-3" href="dashboard.php">
        Meal <span class="text-danger">Bridge</span>
      </a>
    </div>
  </nav>

  <!-- Login Card -->
  <div class="container" style="margin-top: 80px;">
    <div class="login-card mx-auto">
      <div class="text-center mb-4">
        <h3 class="login-title">Login to Meal Bridge</h3>
        <p class="text-muted small">Share food, reduce waste, feed hope.</p>
      </div>

      <!-- Error Message -->
      <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <!-- Login Form -->
      <form method="POST" action="">
        <div class="mb-3">
          <label for="email" class="form-label fw-semibold">Email address</label>
          <input type="email" name="email" class="form-control" id="email" placeholder="you@example.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required />
        </div>

        <div class="mb-3">
          <label for="password" class="form-label fw-semibold">Password</label>
          <input type="password" name="password" class="form-control" id="password" placeholder="••••••••" required />
        </div>

        <button type="submit" class="btn btn-login w-100 text-white">
          <i class="bi bi-box-arrow-in-right me-2"></i> Login
        </button>
      </form>

      <!-- Divider -->
      <div class="divider">or continue with</div>

      <!-- Social Login (optional) -->
      <div class="d-grid gap-2">
        <button type="button" class="btn btn-outline-danger btn-social" onclick="alert('Google login coming soon!')">
          <i class="bi bi-google"></i> Google
        </button>
        <button type="button" class="btn btn-outline-primary btn-social" onclick="alert('Facebook login coming soon!')">
          <i class="bi bi-facebook"></i> Facebook
        </button>
      </div>

      <div class="text-center mt-4">
        <small class="text-muted">
          Don't have an account?
          <a href="signup.php" class="text-danger text-decoration-none fw-semibold">Sign Up</a>
        </small>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>