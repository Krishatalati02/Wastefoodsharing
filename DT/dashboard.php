<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';
$message   = '';

/* --------------------  DONATION HANDLER  -------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['donate'])) {

    $food_name   = trim($_POST['food_name']);
    $quantity    = (int)$_POST['quantity'];
    $expiry      = $_POST['expiry'];
    $location    = trim($_POST['location']);
    $description = trim($_POST['description']);
    $contact_no  = trim($_POST['contact_no']);  // NEW
    $is_bulk     = isset($_POST['is_bulk']) ? 1 : 0;

    // Validate contact number (basic)
    if (!preg_match('/^\+?[0-9]{10,15}$/', $contact_no)) {
        $message = '<div class="alert alert-danger">Please enter a valid phone number (10–15 digits, optional +).</div>';
    } else {

        $image_path = '';

        // ---- IMAGE UPLOAD ----
        if (isset($_FILES['food_image']) && $_FILES['food_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['food_image'];
            $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','webp'];

            if (in_array($ext, $allowed) && $file['size'] <= 5 * 1024 * 1024) {
                $filename   = 'food_' . time() . '_' . $user_id . '.' . $ext;
                $upload_dir = 'uploads/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                    $image_path = $upload_dir . $filename;
                }
            }
        }

        // ---- INSERT ----
        try {
            $sql = "INSERT INTO foods 
                    (user_id, food_name, quantity, expiry, location, description, contact_no, image, is_bulk, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'available')";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $user_id, $food_name, $quantity, $expiry,
                $location, $description, $contact_no, $image_path, $is_bulk
            ]);

            $message = '<div class="alert alert-success">
                            Donation listed! <a href="foods.php" class="text-decoration-underline">See it live</a>
                        </div>';
        } catch (Exception $e) {
            $message = '<div class="alert alert-danger">
                            Error: ' . htmlspecialchars($e->getMessage()) . '
                        </div>';
        }
    }
}

/* --------------------  MY DONATIONS  -------------------- */
try {
    $stmt = $pdo->prepare(
        "SELECT * FROM foods 
         WHERE user_id = ? 
         ORDER BY created_at DESC"
    );
    $stmt->execute([$user_id]);
    $myDonations = $stmt->fetchAll();
} catch (Exception $e) {
    $myDonations = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | Meal Bridge</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {background: linear-gradient(135deg, #f9fbe7, #e9f8ee); min-height: 100vh;}
        .navbar {background: rgba(56,179,113,0.13); backdrop-filter: blur(12px);}
        .hero {background: linear-gradient(135deg, #38b371, #2d8f5b); color:white; border-radius:1.5rem; padding:3rem; text-align:center;}
        .choice-card {background:#fff; border-radius:1.2rem; padding:2rem; text-align:center;
                      box-shadow:0 6px 20px rgba(0,0,0,.1); cursor:pointer; transition:.2s;}
        .choice-card:hover{transform:translateY(-5px);box-shadow:0 12px 30px rgba(0,0,0,.15);}
        .donate-form{background:#fff;border-radius:1.2rem;padding:2rem;
                     box-shadow:0 6px 20px rgba(0,0,0,.1);margin-top:2rem;display:none;}
        .btn-donate{background:linear-gradient(135deg,#dc3545,#c82333);border:none;color:white;}
        .btn-donate:hover{background:linear-gradient(135deg,#c82333,#a71d2a);}
        .donation-table img{max-height:80px;object-fit:cover;border-radius:.5rem;}
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg fixed-top shadow-sm">
    <div class="container">
        <a class="navbar-brand text-success fw-bold fs-3" href="dashboard.php">
            Meal <span class="text-danger">Bridge</span>
        </a>
        <span class="ms-auto text-secondary fw-semibold">Welcome, <?php echo htmlspecialchars($user_name); ?>!</span>
        <a href="logout.php" class="btn btn-outline-danger btn-sm ms-3">Logout</a>
    </div>
</nav>

<div class="container" style="margin-top:110px;">

    <div class="hero mb-5">
        <h1 class="display-5 mb-3">Hi, <?php echo htmlspecialchars($user_name); ?>!</h1>
        <p class="lead">What would you like to do today?</p>

        <div class="row g-4 mt-3">
            <div class="col-md-6">
                <div class="choice-card text-success" onclick="window.location.href='foods.php'">
                    <i class="bi bi-basket3-fill" style="font-size:3rem;"></i>
                    <h4 class="mt-3">I Need Food</h4>
                    <p class="text-muted small">Browse available meals near you</p>
                </div>
            </div>

            <div class="col-md-6">
                <div class="choice-card text-danger" onclick="toggleDonateForm()">
                    <i class="bi bi-heart-fill" style="font-size:3rem;"></i>
                    <h4 class="mt-3">I Want to Donate</h4>
                    <p class="text-muted small">Share your extra vegetarian food</p>
                </div>
            </div>
        </div>
    </div>

    <?php echo $message; ?>

    <!-- ======================  DONATE FORM  ====================== -->
    <div id="donateForm" class="donate-form mx-auto" style="max-width:600px;">
        <h3 class="text-center text-danger mb-4">Donate Your Food</h3>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="donate" value="1">

            <div class="mb-3">
                <label class="form-label">Food Name <span class="text-danger">*</span></label>
                <input type="text" name="food_name" class="form-control" required maxlength="100">
            </div>

            <div class="mb-3">
                <label class="form-label">Quantity (servings) <span class="text-danger">*</span></label>
                <input type="number" name="quantity" class="form-control" min="1" max="500" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Best Before <span class="text-danger">*</span></label>
                <input type="datetime-local" name="expiry" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Pickup Location <span class="text-danger">*</span></label>
                <input type="text" name="location" class="form-control" required>
            </div>

            <!-- NEW: Contact Number -->
            <div class="mb-3">
                <label class="form-label">Contact Number <span class="text-danger">*</span></label>
                <input type="tel" name="contact_no" class="form-control" 
                       placeholder="+919876543210" required 
                       pattern="^\+?[0-9]{10,15}$" 
                       title="Enter 10–15 digits, optional +">
                <small class="text-muted">Your number for pickup coordination</small>
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="2"></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Food Photo (optional)</label>
                <input type="file" name="food_image" class="form-control" accept="image/*">
                <small class="text-muted">Max 5 MB</small>
            </div>

            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="is_bulk" id="is_bulk">
                <label class="form-check-label" for="is_bulk">
                    <strong>Bulk Donation</strong> (10+ servings)
                </label>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-donate flex-fill py-2 fw-bold">List My Donation</button>
                <button type="button" class="btn btn-outline-secondary flex-fill py-2" onclick="toggleDonateForm()">Cancel</button>
            </div>
        </form>
    </div>

    <!-- ======================  MY DONATIONS  ====================== -->
    <div class="mt-5">
        <h3 class="text-success mb-4">My Donations</h3>

        <?php if (empty($myDonations)): ?>
            <p class="text-muted">You haven’t donated anything yet. <a href="#" onclick="toggleDonateForm();return false;">Donate now!</a></p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle donation-table">
                    <thead class="table-light">
                        <tr>
                            <th>Image</th>
                            <th>Food</th>
                            <th>Qty</th>
                            <th>Contact</th> <!-- NEW -->
                            <th>Expires</th>
                            <th>Bulk?</th>
                            <th>Status</th>
                            <th>Listed</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myDonations as $d): ?>
                            <tr>
                                <td>
                                    <?php if ($d['image']): ?>
                                        <img src="<?php echo htmlspecialchars($d['image']); ?>" alt="food">
                                    <?php else: ?>
                                        <img src="https://via.placeholder.com/80x80/cccccc/999999?text=No+Img" alt="no img">
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($d['food_name']); ?></td>
                                <td><?php echo (int)$d['quantity']; ?> servings</td>
                                <td>
                                    <a href="tel:<?php echo htmlspecialchars($d['contact_no']); ?>" class="text-success">
                                        <?php echo htmlspecialchars($d['contact_no']); ?>
                                    </a>
                                </td>
                                <td><?php echo date('d M Y, g:i A', strtotime($d['expiry'])); ?></td>
                                <td><?php echo $d['is_bulk'] ? '<span class="badge bg-warning">Yes</span>' : 'No'; ?></td>
                                <td>
                                    <span class="badge <?php echo $d['status']=='available' ? 'bg-success' : 'bg-secondary'; ?>">
                                        <?php echo ucfirst($d['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d M Y, g:i A', strtotime($d['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
    function toggleDonateForm() {
        const f = document.getElementById('donateForm');
        f.style.display = (f.style.display === 'block') ? 'none' : 'block';
    }

    // Set minimum datetime to “now”
    const exp = document.querySelector('input[name="expiry"]');
    if (exp) {
        const now = new Date();
        now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
        exp.min = now.toISOString().slice(0,16);
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>