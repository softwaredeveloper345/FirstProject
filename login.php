<?php
require_once 'includes/config.php';

// If user is already logged in, redirect to dashboard
if (User::isLoggedIn()) {
    $user = User::getCurrentUser();
    if ($user['role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: dashboard.php');
    }
    exit();
}

$error = '';
$success = '';

if ($_POST) {
    if (isset($_POST['login'])) {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        
        if (empty($username) || empty($password)) {
            $error = 'Kullanıcı adı ve şifre gereklidir.';
        } else {
            $user = new User();
            $result = $user->login($username, $password);
            
            if ($result['success']) {
                // Log the activity
                $user->logActivity($_SESSION['user_id'], 'login', 'User logged in successfully');
                
                if ($result['user']['role'] === 'admin') {
                    header('Location: admin/dashboard.php');
                } else {
                    header('Location: dashboard.php');
                }
                exit();
            } else {
                $error = $result['message'];
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap - User Management System</title>
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1>Giriş Yap</h1>
                <p>Hesabınıza giriş yapın</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="icon-error">⚠️</i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="icon-success">✅</i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="auth-form">
                <div class="form-group">
                    <label for="username">Kullanıcı Adı veya E-posta</label>
                    <input type="text" id="username" name="username" required 
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Şifre</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember_me">
                        <span class="checkmark"></span>
                        Beni hatırla
                    </label>
                </div>
                
                <button type="submit" name="login" class="btn btn-primary">
                    Giriş Yap
                </button>
            </form>
            
            <div class="auth-footer">
                <p>Hesabınız yok mu? <a href="register.php">Kayıt olun</a></p>
                <p><a href="forgot-password.php">Şifremi unuttum</a></p>
            </div>
            
            <!-- Demo Accounts -->
            <div class="demo-accounts">
                <h3>Demo Hesaplar</h3>
                <div class="demo-list">
                    <div class="demo-item">
                        <strong>Admin:</strong> admin / admin123
                        <button type="button" onclick="fillCredentials('admin', 'admin123')" class="btn-demo">Doldur</button>
                    </div>
                    <div class="demo-item">
                        <strong>Kullanıcı:</strong> john_doe / user123
                        <button type="button" onclick="fillCredentials('john_doe', 'user123')" class="btn-demo">Doldur</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function fillCredentials(username, password) {
            document.getElementById('username').value = username;
            document.getElementById('password').value = password;
        }
        
        // Form validation
        document.querySelector('.auth-form').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            
            if (!username || !password) {
                e.preventDefault();
                alert('Lütfen tüm alanları doldurun.');
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Şifre en az 6 karakter olmalıdır.');
                return false;
            }
        });
    </script>
</body>
</html>