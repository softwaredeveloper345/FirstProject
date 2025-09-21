<?php
require_once 'includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get current user
$db = Database::getInstance();
$user = $db->fetch("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);

if (!$user) {
    header('Location: logout.php');
    exit();
}

// Redirect admin to admin dashboard
if ($user['role'] === 'admin') {
    header('Location: admin/dashboard.php');
    exit();
}

$error = '';
$success = '';

// Handle profile update
if ($_POST && isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $bio = trim($_POST['bio']);
    
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error = 'Ad, soyad ve e-posta alanları zorunludur.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Geçerli bir e-posta adresi girin.';
    } else {
        // Check if email already exists (excluding current user)
        $existingUser = $db->fetch("SELECT id FROM users WHERE email = ? AND id != ?", [$email, $user['id']]);
        
        if ($existingUser) {
            $error = 'Bu e-posta adresi başka bir kullanıcı tarafından kullanılıyor.';
        } else {
            $updated = $db->execute("
                UPDATE users 
                SET first_name = ?, last_name = ?, email = ?, phone = ?, bio = ?, updated_at = NOW()
                WHERE id = ?
            ", [$first_name, $last_name, $email, $phone, $bio, $user['id']]);
            
            if ($updated) {
                // Log activity
                $userObj = new User();
                $userObj->logActivity($user['id'], 'profile_update', 'User updated profile information');
                
                $success = 'Profil bilgileri başarıyla güncellendi.';
                // Reload user data
                $user = $db->fetch("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
            } else {
                $error = 'Profil güncellenirken bir hata oluştu.';
            }
        }
    }
}

// Handle password change
if ($_POST && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'Tüm şifre alanlarını doldurun.';
    } elseif (!password_verify($current_password, $user['password'])) {
        $error = 'Mevcut şifre yanlış.';
    } elseif (strlen($new_password) < 6) {
        $error = 'Yeni şifre en az 6 karakter olmalıdır.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Yeni şifreler eşleşmiyor.';
    } else {
        $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
        $updated = $db->execute("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?", 
                               [$hashedPassword, $user['id']]);
        
        if ($updated) {
            // Log activity
            $userObj = new User();
            $userObj->logActivity($user['id'], 'password_change', 'User changed password');
            
            $success = 'Şifre başarıyla değiştirildi.';
        } else {
            $error = 'Şifre değiştirilirken bir hata oluştu.';
        }
    }
}

// Get user activity log
$activities = $db->fetchAll("
    SELECT action, description, ip_address, created_at 
    FROM activity_log 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
", [$user['id']]);

// Get user stats
$loginCount = $db->fetch("SELECT COUNT(*) as count FROM activity_log WHERE user_id = ? AND action = 'login'", [$user['id']])['count'];
$lastLogin = $db->fetch("SELECT created_at FROM activity_log WHERE user_id = ? AND action = 'login' ORDER BY created_at DESC LIMIT 1, 1", [$user['id']]);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></title>
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <h2>User Panel</h2>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="#profile" class="menu-link active" data-tab="profile">
                    <i class="icon">👤</i> Profil
                </a></li>
                <li><a href="#settings" class="menu-link" data-tab="settings">
                    <i class="icon">⚙️</i> Ayarlar
                </a></li>
                <li><a href="#activity" class="menu-link" data-tab="activity">
                    <i class="icon">📋</i> Aktiviteler
                </a></li>
                <li><a href="logout.php" class="menu-link logout">
                    <i class="icon">🚪</i> Çıkış
                </a></li>
            </ul>
        </nav>
        
        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <header class="content-header">
                <h1>Hoşgeldiniz, <?php echo htmlspecialchars($user['first_name']); ?>!</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php if ($user['profile_image']): ?>
                            <img src="uploads/profiles/<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Profile">
                        <?php else: ?>
                            <div class="avatar-placeholder">
                                <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="user-details">
                        <span class="user-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></span>
                        <span class="user-role"><?php echo $user['role'] === 'admin' ? 'Yönetici' : 'Kullanıcı'; ?></span>
                    </div>
                </div>
            </header>
            
            <!-- Alerts -->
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
            
            <!-- Profile Tab -->
            <div id="profile" class="tab-content active">
                <div class="content-section">
                    <h2>Profil Bilgileri</h2>
                    
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon">📅</div>
                            <div class="stat-info">
                                <span class="stat-value"><?php echo formatDate($user['created_at']); ?></span>
                                <span class="stat-label">Üyelik Tarihi</span>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">🔐</div>
                            <div class="stat-info">
                                <span class="stat-value"><?php echo $loginCount; ?></span>
                                <span class="stat-label">Toplam Giriş</span>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">⏰</div>
                            <div class="stat-info">
                                <span class="stat-value"><?php echo $lastLogin ? formatDate($lastLogin['created_at']) : 'İlk giriş'; ?></span>
                                <span class="stat-label">Son Giriş</span>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">✅</div>
                            <div class="stat-info">
                                <span class="stat-value"><?php echo $user['status'] === 'active' ? 'Aktif' : 'Pasif'; ?></span>
                                <span class="stat-label">Hesap Durumu</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Profile Image Upload -->
                    <div class="profile-image-section">
                        <div class="current-profile-image">
                            <?php if ($user['profile_image']): ?>
                                <img id="profileImagePreview" src="uploads/profiles/<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Profile">
                            <?php else: ?>
                                <div id="profileImagePreview" class="avatar-placeholder-large">
                                    <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="profile-image-controls">
                            <input type="file" id="profileImageInput" accept="image/*" style="display: none;">
                            <button type="button" onclick="document.getElementById('profileImageInput').click()" class="btn btn-secondary">
                                Resim Değiştir
                            </button>
                            <?php if ($user['profile_image']): ?>
                                <button type="button" onclick="removeProfileImage()" class="btn btn-danger">
                                    Resmi Kaldır
                                </button>
                            <?php endif; ?>
                        </div>
                        <div id="uploadProgress" class="upload-progress" style="display: none;">
                            <div class="progress-bar"></div>
                            <span class="progress-text">Yükleniyor...</span>
                        </div>
                    </div>

                    <form method="POST" class="profile-form">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="first_name">Ad</label>
                                <input type="text" id="first_name" name="first_name" 
                                       value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="last_name">Soyad</label>
                                <input type="text" id="last_name" name="last_name" 
                                       value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="username">Kullanıcı Adı</label>
                                <input type="text" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                <small class="form-help">Kullanıcı adı değiştirilemez</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">E-posta</label>
                                <input type="email" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">Telefon</label>
                                <input type="text" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="bio">Biyografi</label>
                                <textarea id="bio" name="bio" rows="4" 
                                          placeholder="Kendiniz hakkında birkaç cümle..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            Profili Güncelle
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Settings Tab -->
            <div id="settings" class="tab-content">
                <div class="content-section">
                    <h2>Şifre Değiştir</h2>
                    
                    <form method="POST" class="password-form">
                        <div class="form-group">
                            <label for="current_password">Mevcut Şifre</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">Yeni Şifre</label>
                            <input type="password" id="new_password" name="new_password" required>
                            <small class="form-help">En az 6 karakter olmalıdır</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Yeni Şifre Tekrar</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <button type="submit" name="change_password" class="btn btn-primary">
                            Şifreyi Değiştir
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Activity Tab -->
            <div id="activity" class="tab-content">
                <div class="content-section">
                    <h2>Son Aktiviteler</h2>
                    
                    <div class="activity-list">
                        <?php if (empty($activities)): ?>
                            <div class="no-data">
                                <i class="icon">📋</i>
                                <p>Henüz aktivite bulunmuyor.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($activities as $activity): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <?php 
                                        switch($activity['action']) {
                                            case 'login': echo '🔐'; break;
                                            case 'logout': echo '🚪'; break;
                                            case 'profile_update': echo '✏️'; break;
                                            case 'password_change': echo '🔒'; break;
                                            default: echo '📝'; break;
                                        }
                                        ?>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-description">
                                            <?php echo htmlspecialchars($activity['description']); ?>
                                        </div>
                                        <div class="activity-meta">
                                            <span class="activity-date"><?php echo formatDate($activity['created_at']); ?></span>
                                            <?php if ($activity['ip_address']): ?>
                                                <span class="activity-ip">IP: <?php echo htmlspecialchars($activity['ip_address']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Tab switching
        document.querySelectorAll('.menu-link[data-tab]').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Remove active classes
                document.querySelectorAll('.menu-link').forEach(l => l.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
                
                // Add active class to clicked link
                this.classList.add('active');
                
                // Show corresponding tab
                const tabId = this.dataset.tab;
                document.getElementById(tabId).classList.add('active');
            });
        });
        
        // Profile image upload
        document.getElementById('profileImageInput').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                uploadProfileImage(file);
            }
        });
        
        function uploadProfileImage(file) {
            // Validate file
            if (!file.type.startsWith('image/')) {
                alert('Lütfen bir resim dosyası seçin.');
                return;
            }
            
            if (file.size > 5 * 1024 * 1024) { // 5MB
                alert('Dosya boyutu çok büyük. Maksimum 5MB olmalıdır.');
                return;
            }
            
            // Show progress
            const progressDiv = document.getElementById('uploadProgress');
            progressDiv.style.display = 'block';
            
            // Create FormData
            const formData = new FormData();
            formData.append('profile_image', file);
            
            // Upload file
            fetch('upload_profile_image.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                progressDiv.style.display = 'none';
                
                if (data.success) {
                    // Update preview
                    const preview = document.getElementById('profileImagePreview');
                    if (preview.tagName === 'IMG') {
                        preview.src = data.image_url + '?t=' + Date.now();
                    } else {
                        // Replace placeholder with image
                        const img = document.createElement('img');
                        img.id = 'profileImagePreview';
                        img.src = data.image_url + '?t=' + Date.now();
                        img.alt = 'Profile';
                        preview.parentNode.replaceChild(img, preview);
                    }
                    
                    // Update header avatar
                    const headerAvatar = document.querySelector('.user-avatar img');
                    if (headerAvatar) {
                        headerAvatar.src = data.image_url + '?t=' + Date.now();
                    }
                    
                    alert('Profil resmi başarıyla yüklendi!');
                    
                    // Reload page to show remove button
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    alert('Hata: ' + data.message);
                }
            })
            .catch(error => {
                progressDiv.style.display = 'none';
                console.error('Upload error:', error);
                alert('Resim yüklenirken bir hata oluştu.');
            });
        }
        
        function removeProfileImage() {
            if (confirm('Profil resmini kaldırmak istediğinizden emin misiniz?')) {
                fetch('remove_profile_image.php', {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Hata: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Remove error:', error);
                    alert('Resim kaldırılırken bir hata oluştu.');
                });
            }
        }
        
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword !== confirmPassword) {
                this.setCustomValidity('Şifreler eşleşmiyor');
            } else {
                this.setCustomValidity('');
            }
        });
        
        // Form validation
        document.querySelector('.password-form').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Yeni şifreler eşleşmiyor.');
                return false;
            }
            
            if (newPassword.length < 6) {
                e.preventDefault();
                alert('Yeni şifre en az 6 karakter olmalıdır.');
                return false;
            }
        });
    </script>
</body>
</html>