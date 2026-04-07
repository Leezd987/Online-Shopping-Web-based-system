<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';
$username = '';
$full_name = '';
$email = '';
$phone = '';
$address = '';
$city = '';
$postal_code = '';
$selected_role = 'user';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $selected_role = $_POST['role'] ?? 'user';
    
    $errors = [];
    
    // Validation
    if (strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters';
    }
    
    if (empty($full_name)) {
        $errors[] = 'Full name is required';
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address';
    }
    
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
    
    if (!empty($phone) && !preg_match('/^\d{3}-\d{7,8}$/', $phone)) {
        $errors[] = 'Phone number must be in the format 01X-XXXXXXX or 01X-XXXXXXXX';
    }
    
    // Check username exists
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM user WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->rowCount() > 0) {
            $errors[] = 'Username already exists';
        }
    }
    
    // Check email exists
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM user WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $errors[] = 'Email already exists';
        }
    }
    
    // Handle profile photo upload
    $photo_filename = 'default.jpg';
    if (empty($errors) && isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        if (!defined('UPLOAD_PATH_PROFILES')) {
            define('UPLOAD_PATH_PROFILES', $_SERVER['DOCUMENT_ROOT'] . '/assets/uploads/profiles/');
        }

        if (!file_exists(UPLOAD_PATH_PROFILES)) {
            mkdir(UPLOAD_PATH_PROFILES, 0777, true);
        }

        $file_ext     = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($file_ext, $allowed_types)) {
            $photo_filename = 'user_' . uniqid() . '.' . $file_ext;
            $upload_path    = UPLOAD_PATH_PROFILES . $photo_filename;

            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                $errors[] = 'Failed to upload photo';
                $photo_filename = 'default.jpg';
            }
        } else {
            $errors[] = 'Only JPG, PNG, GIF, WEBP files are allowed';
        }
    }
    
    // Insert user
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO user (username, full_name, email, password_hash, photo_url, phone, address, city, postal_code, role, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())");
        
        if ($stmt->execute([$username, $full_name, $email, $hashed_password, $photo_filename, $phone, $address, $city, $postal_code, $selected_role])) {
            $success = "Registration successful! You can now <a href='login.php'>login</a>.";
            $username = $full_name = $email = $phone = $address = $city = $postal_code = '';
            $_POST = array();
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
    }
    
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    }
}
?>

<?php include 'templates/header.php'; ?>

<style>
.register-container {
    max-width: 650px;
    margin: 50px auto;
}
.register-card {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}
.register-card h2 {
    text-align: center;
    margin-bottom: 25px;
    color: #333;
}
.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}
.form-row .form-group {
    flex: 1;
    margin-bottom: 0;
}
.form-group {
    margin-bottom: 20px;
}
.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #555;
}
.form-group input, .form-group select, .form-group textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 15px;
    transition: border-color 0.3s;
}
.form-group input:focus, .form-group select:focus, .form-group textarea:focus {
    outline: none;
    border-color: #007bff;
}
.form-group small {
    display: block;
    margin-top: 5px;
    color: #666;
    font-size: 12px;
}
.role-options {
    display: flex;
    gap: 20px;
    align-items: center;
}
.role-options label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: normal;
    cursor: pointer;
}
.role-options input {
    width: auto;
}
.btn-register {
    background: #007bff;
    color: white;
    padding: 12px 20px;
    border: none;
    border-radius: 6px;
    width: 100%;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.3s;
}
.btn-register:hover {
    background: #0056b3;
}
.alert {
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 20px;
}
.alert-error {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}
.login-link {
    text-align: center;
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px solid #eee;
}
.login-link a {
    color: #007bff;
    text-decoration: none;
}
.login-link a:hover {
    text-decoration: underline;
}
.photo-preview {
    margin-top: 10px;
    max-width: 100px;
    border-radius: 50%;
    display: none;
}
</style>

<div class="register-container">
    <div class="register-card">
        <h2>Create Account</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (!$success): ?>
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-row">
                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" required>
                    <small>Minimum 3 characters</small>
                </div>
                
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($full_name); ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" required minlength="6">
                    <small>Minimum 6 characters</small>
                </div>
                
                <div class="form-group">
                    <label>Confirm Password *</label>
                    <input type="password" name="confirm_password" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($phone); ?>" pattern="\d{3}-\d{7,8}">
                    <small>Format: 01X-XXXXXXX or 01X-XXXXXXXX</small>
                </div>
                
                <div class="form-group">
                    <label>Postal Code</label>
                    <input type="text" name="postal_code" value="<?php echo htmlspecialchars($postal_code); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label>Address</label>
                <textarea name="address" rows="2"><?php echo htmlspecialchars($address); ?></textarea>
            </div>
            
            <div class="form-group">
                <label>City</label>
                <input type="text" name="city" value="<?php echo htmlspecialchars($city); ?>">
            </div>
            
            <div class="form-group">
                <label>Profile Photo</label>
                <input type="file" name="photo" accept="image/*" id="photo-input">
                <small>Optional. JPG, PNG, GIF only</small>
                <img id="photo-preview" class="photo-preview" alt="Preview">
            </div>
            
            <div class="form-group">
                <label>Register As *</label>
                <div class="role-options">
                    <label>
                        <input type="radio" name="role" value="member" <?php echo $selected_role == 'member' ? 'checked' : ''; ?>>
                        👤 User (Normal Member)
                    </label>
                    <label>
                        <input type="radio" name="role" value="admin" <?php echo $selected_role == 'admin' ? 'checked' : ''; ?>>
                        👑 Admin (Administrator)
                    </label>
                </div>
                <small>Select your account type</small>
            </div>
            
            <button type="submit" class="btn-register">Register</button>
            
            <div class="login-link">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<script>
// Phone auto-format
document.querySelector('input[name="phone"]').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, ''); // strip non-digits
    if (value.length > 3) {
        value = value.slice(0, 3) + '-' + value.slice(3, 11); // max 3+8 digits
    }
    e.target.value = value;
});

// Photo preview
document.getElementById('photo-input').addEventListener('change', function(e) {
    const preview = document.getElementById('photo-preview');
    const file = e.target.files[0];
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
            preview.style.width = '100px';
            preview.style.height = '100px';
            preview.style.objectFit = 'cover';
            preview.style.borderRadius = '50%';
        }
        reader.readAsDataURL(file);
    } else {
        preview.style.display = 'none';
    }
});
</script>

<?php include 'templates/footer.php'; ?>