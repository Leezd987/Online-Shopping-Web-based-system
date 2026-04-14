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
$country = '';

// Country and City data
$countries = [
    'Malaysia' => ['Kuala Lumpur', 'Penang', 'Johor Bahru', 'Selangor', 'Sabah', 'Sarawak', 'Ipoh', 'Malacca'],
    'Singapore' => ['Singapore City', 'Jurong', 'Woodlands', 'Tampines', 'Bedok'],
    'Indonesia' => ['Jakarta', 'Surabaya', 'Bandung', 'Medan', 'Bali'],
    'Thailand' => ['Bangkok', 'Chiang Mai', 'Phuket', 'Pattaya', 'Krabi'],
    'Vietnam' => ['Ho Chi Minh City', 'Hanoi', 'Da Nang', 'Nha Trang'],
    'Philippines' => ['Manila', 'Cebu', 'Davao', 'Quezon City'],
    'United States' => ['New York', 'Los Angeles', 'Chicago', 'Houston', 'Miami'],
    'United Kingdom' => ['London', 'Manchester', 'Birmingham', 'Liverpool'],
    'Australia' => ['Sydney', 'Melbourne', 'Brisbane', 'Perth'],
    'Japan' => ['Tokyo', 'Osaka', 'Kyoto', 'Yokohama'],
    'South Korea' => ['Seoul', 'Busan', 'Incheon', 'Daegu'],
    'China' => ['Beijing', 'Shanghai', 'Guangzhou', 'Shenzhen'],
    'India' => ['Mumbai', 'Delhi', 'Bangalore', 'Chennai']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $errors = [];
    
    // Username validation
    if (strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters';
    } elseif (!preg_match('/^[a-zA-Z]+$/', $username)) {
        $errors[] = 'Username must contain only English letters (a-z, A-Z)';
    }
    
    // Full name validation
    if (empty($full_name)) {
        $errors[] = 'Full name is required';
    } elseif (!preg_match('/^[a-zA-Z\s]+$/', $full_name)) {
        $errors[] = 'Full name must contain only English letters and spaces';
    }
    
    // Email validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address';
    }
    
    // Strong password validation
    $password_pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/';
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters';
    } elseif (!preg_match($password_pattern, $password)) {
        $errors[] = 'Password must contain: uppercase, lowercase, number, and special character (@$!%*?&)';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
    
    // Phone validation
    if (!empty($phone) && !preg_match('/^\d{3}-\d{7,8}$/', $phone)) {
        $errors[] = 'Phone number must be in format: 01X-XXXXXXX';
    }
    
    // Postal code validation
    if (!empty($postal_code) && !preg_match('/^\d{5}$/', $postal_code)) {
        $errors[] = 'Postal code must be exactly 5 digits';
    }
    
    // Country validation
    if (empty($country)) {
        $errors[] = 'Please select a country';
    }
    
    // City validation
    if (empty($city)) {
        $errors[] = 'Please select a city';
    }
    
    // Address validation
    if (empty($address)) {
        $errors[] = 'Address is required';
    } elseif (strlen($address) < 10) {
        $errors[] = 'Please enter a complete address (at least 10 characters)';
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
        $upload_dir = 'uploads/profiles/';
        
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($file_ext, $allowed_types)) {
            $photo_filename = 'user_' . uniqid() . '.' . $file_ext;
            $upload_path = $upload_dir . $photo_filename;
            
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                $errors[] = 'Failed to upload photo';
                $photo_filename = 'default.jpg';
            }
        } else {
            $errors[] = 'Only JPG, JPEG, PNG, GIF, WEBP files are allowed';
        }
    }
    
    // Insert user (role is always 'member')
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO user (username, full_name, email, password_hash, photo_url, phone, address, city, postal_code, country, role, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'member', 'active', NOW())");
        
        if ($stmt->execute([$username, $full_name, $email, $hashed_password, $photo_filename, $phone, $address, $city, $postal_code, $country])) {
            $user_id = $pdo->lastInsertId();
            $token = bin2hex(random_bytes(32));
            $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
            
            $verifyStmt = $pdo->prepare("INSERT INTO email_verifications (user_id, token, expires_at) VALUES (?, ?, ?)");
            $verifyStmt->execute([$user_id, $token, $expires_at]);
            
            $verify_link = "http://" . $_SERVER['HTTP_HOST'] . "/ONLINE-SHOP/verify.php?token=" . $token;
            
            $success = "Registration successful! <br><br>
                        Please verify your email by clicking the link below:<br>
                        <a href='$verify_link' target='_blank'>$verify_link</a><br><br>
                        <strong>Note:</strong> You cannot login until you verify your email. The link expires in 24 hours.";
            
            $username = $full_name = $email = $phone = $address = $city = $postal_code = $country = '';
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

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Online Fruit Store</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            background: #ffffff;
            min-height: 100vh;
        }

        .register-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .register-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .register-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .register-header h2 {
            margin: 0;
            font-size: 28px;
            font-weight: 600;
        }

        .register-header p {
            margin: 10px 0 0;
            opacity: 0.9;
            font-size: 14px;
        }

        .register-body {
            padding: 40px;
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
            color: #333;
            font-size: 14px;
        }

        .form-group label .required {
            color: #e74c3c;
            margin-left: 3px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group small {
            display: block;
            margin-top: 5px;
            color: #888;
            font-size: 12px;
        }

        .form-group small.hint {
            color: #17a2b8;
        }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 45px;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #888;
            font-size: 18px;
            transition: color 0.2s ease;
        }

        .toggle-password:hover {
            color: #667eea;
        }

        .photo-preview {
            margin-top: 15px;
            max-width: 120px;
            border-radius: 50%;
            display: none;
            border: 3px solid #667eea;
            padding: 3px;
        }

        .btn-register {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 8px;
            width: 100%;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            font-family: 'Times New Roman', Times, serif;
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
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
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        hr {
            margin: 25px 0;
            border: none;
            border-top: 1px solid #eee;
        }

        @media (max-width: 768px) {
            .register-body {
                padding: 25px;
            }
            .form-row {
                flex-direction: column;
                gap: 0;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <h2>Create New Account</h2>
                <p>Join us and start shopping today!</p>
            </div>
            
            <div class="register-body">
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
                            <label>Username <span class="required">*</span></label>
                            <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" placeholder="e.g., John" required>
                            <small>Only letters (a-z, A-Z), minimum 3 characters</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Full Name <span class="required">*</span></label>
                            <input type="text" name="full_name" value="<?php echo htmlspecialchars($full_name); ?>" placeholder="e.g., John Doe" required>
                            <small>Only letters and spaces</small>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Email Address <span class="required">*</span></label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="e.g., john@example.com" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Password <span class="required">*</span></label>
                            <div class="password-wrapper">
                                <input type="password" name="password" id="password" placeholder="Enter password" required>
                                <i class="fa-regular fa-eye toggle-password" onclick="togglePassword('password')"></i>
                            </div>
                            <small class="hint">Minimum 8 chars: uppercase, lowercase, number, special (@$!%*?&)</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Confirm Password <span class="required">*</span></label>
                            <div class="password-wrapper">
                                <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm password" required>
                                <i class="fa-regular fa-eye toggle-password" onclick="togglePassword('confirm_password')"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" name="phone" value="<?php echo htmlspecialchars($phone); ?>" placeholder="012-3456789">
                            <small>Format: 01X-XXXXXXX</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Postal Code</label>
                            <input type="text" name="postal_code" value="<?php echo htmlspecialchars($postal_code); ?>" placeholder="12345" maxlength="5">
                            <small>Exactly 5 digits</small>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Address <span class="required">*</span></label>
                        <textarea name="address" rows="3" placeholder="e.g., 123, Jalan SS2/24, 47300 Petaling Jaya"><?php echo htmlspecialchars($address); ?></textarea>
                        <small>Please enter your complete address</small>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Country <span class="required">*</span></label>
                            <select name="country" id="country" required>
                                <option value="">-- Select Country --</option>
                                <?php foreach ($countries as $country_name => $cities): ?>
                                    <option value="<?php echo $country_name; ?>" <?php echo $country == $country_name ? 'selected' : ''; ?>>
                                        <?php echo $country_name; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>City <span class="required">*</span></label>
                            <select name="city" id="city" required>
                                <option value="">-- Select City --</option>
                                <?php if ($country && isset($countries[$country])): ?>
                                    <?php foreach ($countries[$country] as $city_name): ?>
                                        <option value="<?php echo $city_name; ?>" <?php echo $city == $city_name ? 'selected' : ''; ?>>
                                            <?php echo $city_name; ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Profile Photo</label>
                        <input type="file" name="photo" accept="image/*" id="photo-input">
                        <small>Optional: JPG, PNG, GIF, WEBP (No size limit)</small>
                        <img id="photo-preview" class="photo-preview" alt="Preview">
                    </div>
                    
                    <button type="submit" class="btn-register">Create Account</button>
                    
                    <div class="login-link">
                        Already have an account? <a href="login.php">Login here</a>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = field.nextElementSibling;
            
            if (field.type === "password") {
                field.type = "text";
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = "password";
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        document.getElementById('country').addEventListener('change', function() {
            const country = this.value;
            const citySelect = document.getElementById('city');
            
            citySelect.innerHTML = '<option value="">-- Select City --</option>';
            
            if (country) {
                fetch('get_cities.php?country=' + encodeURIComponent(country))
                    .then(response => response.json())
                    .then(data => {
                        if (data.cities) {
                            data.cities.forEach(city => {
                                const option = document.createElement('option');
                                option.value = city;
                                option.textContent = city;
                                citySelect.appendChild(option);
                            });
                        }
                    })
                    .catch(error => console.error('Error:', error));
            }
        });

        document.querySelector('input[name="phone"]').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 3) {
                value = value.slice(0, 3) + '-' + value.slice(3, 11);
            }
            e.target.value = value;
        });

        document.querySelector('input[name="postal_code"]').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 5);
        });

        document.querySelector('input[name="username"]').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^a-zA-Z]/g, '');
        });

        document.querySelector('input[name="full_name"]').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^a-zA-Z\s]/g, '');
        });

        document.getElementById('photo-input').addEventListener('change', function(e) {
            const preview = document.getElementById('photo-preview');
            const file = e.target.files[0];
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    preview.style.width = '120px';
                    preview.style.height = '120px';
                    preview.style.objectFit = 'cover';
                    preview.style.borderRadius = '50%';
                }
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        });
    </script>
</body>
</html>