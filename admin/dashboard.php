<?php
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$db = Database::getInstance();
$currentUser = $db->fetch("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);

if (!$currentUser || $currentUser['role'] !== 'admin') {
    header('Location: ../dashboard.php');
    exit();
}

$error = '';
$success = '';

// Handle user actions
if ($_POST) {
    if (isset($_POST['toggle_user_status'])) {
        $userId = (int)$_POST['user_id'];
        $newStatus = $_POST['new_status'];
        
        if (in_array($newStatus, ['active', 'inactive']) && $userId !== $currentUser['id']) {
            $updated = $db->execute("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?", 
                                   [$newStatus, $userId]);
            
            if ($updated) {
                $userObj = new User();
                $userObj->logActivity($currentUser['id'], 'user_status_change', 
                                    "Changed user status to {$newStatus} for user ID: {$userId}");
                $success = 'Kullanıcı durumu başarıyla güncellendi.';
            } else {
                $error = 'Kullanıcı durumu güncellenirken bir hata oluştu.';
            }
        }
    }
    
    if (isset($_POST['change_user_role'])) {
        $userId = (int)$_POST['user_id'];
        $newRole = $_POST['new_role'];
        
        if (in_array($newRole, ['admin', 'user']) && $userId !== $currentUser['id']) {
            $updated = $db->execute("UPDATE users SET role = ?, updated_at = NOW() WHERE id = ?", 
                                   [$newRole, $userId]);
            
            if ($updated) {
                $userObj = new User();
                $userObj->logActivity($currentUser['id'], 'role_change', 
                                    "Changed user role to {$newRole} for user ID: {$userId}");
                $success = 'Kullanıcı rolü başarıyla güncellendi.';
            } else {
                $error = 'Kullanıcı rolü güncellenirken bir hata oluştu.';
            }
        }
    }
    
    if (isset($_POST['delete_user'])) {
        $userId = (int)$_POST['user_id'];
        
        if ($userId !== $currentUser['id']) {
            $deleted = $db->execute("DELETE FROM users WHERE id = ?", [$userId]);
            
            if ($deleted) {
                $userObj = new User();
                $userObj->logActivity($currentUser['id'], 'user_delete', 
                                    "Deleted user ID: {$userId}");
                $success = 'Kullanıcı başarıyla silindi.';
            } else {
                $error = 'Kullanıcı silinirken bir hata oluştu.';
            }
        }
    }
}

// Get statistics
$totalUsers = $db->fetch("SELECT COUNT(*) as count FROM users")['count'];
$activeUsers = $db->fetch("SELECT COUNT(*) as count FROM users WHERE status = 'active'")['count'];
$adminUsers = $db->fetch("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")['count'];
$newUsersToday = $db->fetch("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()")['count'];

// Get recent activities
$recentActivities = $db->fetchAll("
    SELECT al.*, u.first_name, u.last_name, u.username 
    FROM activity_log al
    JOIN users u ON al.user_id = u.id
    ORDER BY al.created_at DESC 
    LIMIT 15
");

// Get users list
$users = $db->fetchAll("
    SELECT id, username, email, first_name, last_name, role, status, 
           profile_image, created_at, last_login
    FROM users 
    ORDER BY created_at DESC
");

// Get user details if requested
$selectedUser = null;
if (isset($_GET['user_id'])) {
    $userId = (int)$_GET['user_id'];
    $selectedUser = $db->fetch("SELECT * FROM users WHERE id = ?", [$userId]);
    
    if ($selectedUser) {
        $userActivities = $db->fetchAll("
            SELECT action, description, ip_address, created_at 
            FROM activity_log 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT 20
        ", [$userId]);
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - User Management System</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <h2>Admin Panel</h2>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="#overview" class="menu-link active" data-tab="overview">
                    <i class="icon">📊</i> Genel Bakış
                </a></li>
                <li><a href="#users" class="menu-link" data-tab="users">
                    <i class="icon">👥</i> Kullanıcılar
                </a></li>
                <li><a href="#photos" class="menu-link" data-tab="photos">
                    <i class="icon">📸</i> Fotoğraf Galerisi
                </a></li>
                <li><a href="#activities" class="menu-link" data-tab="activities">
                    <i class="icon">📋</i> Aktiviteler
                </a></li>
                <li><a href="#settings" class="menu-link" data-tab="settings">
                    <i class="icon">⚙️</i> Ayarlar
                </a></li>
                <li><a href="../dashboard.php" class="menu-link">
                    <i class="icon">👤</i> Profil
                </a></li>
                <li><a href="../logout.php" class="menu-link logout">
                    <i class="icon">🚪</i> Çıkış
                </a></li>
            </ul>
        </nav>
        
        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <header class="content-header">
                <h1>Admin Dashboard</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php if ($currentUser['profile_image']): ?>
                            <img src="../uploads/profiles/<?php echo htmlspecialchars($currentUser['profile_image']); ?>" alt="Profile">
                        <?php else: ?>
                            <div class="avatar-placeholder">
                                <?php echo strtoupper(substr($currentUser['first_name'], 0, 1) . substr($currentUser['last_name'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="user-details">
                        <span class="user-name"><?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?></span>
                        <span class="user-role">Administrator</span>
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
            
            <!-- Overview Tab -->
            <div id="overview" class="tab-content active">
                <div class="content-section">
                    <h2>Sistem İstatistikleri</h2>
                    
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon">👥</div>
                            <div class="stat-info">
                                <span class="stat-value"><?php echo $totalUsers; ?></span>
                                <span class="stat-label">Toplam Kullanıcı</span>
                            </div>
                        </div>
                        
                        <div class="stat-card" style="background: linear-gradient(135deg, #28a745, #20c997);">
                            <div class="stat-icon">✅</div>
                            <div class="stat-info">
                                <span class="stat-value"><?php echo $activeUsers; ?></span>
                                <span class="stat-label">Aktif Kullanıcı</span>
                            </div>
                        </div>
                        
                        <div class="stat-card" style="background: linear-gradient(135deg, #ffc107, #fd7e14);">
                            <div class="stat-icon">🔐</div>
                            <div class="stat-info">
                                <span class="stat-value"><?php echo $adminUsers; ?></span>
                                <span class="stat-label">Yönetici</span>
                            </div>
                        </div>
                        
                        <div class="stat-card" style="background: linear-gradient(135deg, #6f42c1, #e83e8c);">
                            <div class="stat-icon">🆕</div>
                            <div class="stat-info">
                                <span class="stat-value"><?php echo $newUsersToday; ?></span>
                                <span class="stat-label">Bugün Kaydolan</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="content-section">
                    <h2>Son Aktiviteler</h2>
                    
                    <div class="activity-list">
                        <?php if (empty($recentActivities)): ?>
                            <div class="no-data">
                                <i class="icon">📋</i>
                                <p>Henüz aktivite bulunmuyor.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach (array_slice($recentActivities, 0, 8) as $activity): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <?php 
                                        switch($activity['action']) {
                                            case 'login': echo '🔐'; break;
                                            case 'logout': echo '🚪'; break;
                                            case 'profile_update': echo '✏️'; break;
                                            case 'password_change': echo '🔒'; break;
                                            case 'user_status_change': echo '🔄'; break;
                                            case 'role_change': echo '👑'; break;
                                            case 'user_delete': echo '🗑️'; break;
                                            default: echo '📝'; break;
                                        }
                                        ?>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-description">
                                            <strong><?php echo htmlspecialchars($activity['first_name'] . ' ' . $activity['last_name']); ?></strong>
                                            - <?php echo htmlspecialchars($activity['description']); ?>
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
            
            <!-- Users Tab -->
            <div id="users" class="tab-content">
                <div class="content-section">
                    <div class="section-header">
                        <h2>Kullanıcı Yönetimi</h2>
                        <div class="section-actions">
                            <input type="text" id="userSearch" placeholder="Kullanıcı ara..." class="search-input">
                            <select id="roleFilter" class="filter-select">
                                <option value="">Tüm Roller</option>
                                <option value="admin">Yönetici</option>
                                <option value="user">Kullanıcı</option>
                            </select>
                            <select id="statusFilter" class="filter-select">
                                <option value="">Tüm Durumlar</option>
                                <option value="active">Aktif</option>
                                <option value="inactive">Pasif</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="users-table-container">
                        <table class="users-table">
                            <thead>
                                <tr>
                                    <th>Kullanıcı</th>
                                    <th>E-posta</th>
                                    <th>Rol</th>
                                    <th>Durum</th>
                                    <th>Kayıt Tarihi</th>
                                    <th>Son Giriş</th>
                                    <th>İşlemler</th>
                                </tr>
                            </thead>
                            <tbody id="usersTableBody">
                                <?php foreach ($users as $user): ?>
                                    <tr data-role="<?php echo $user['role']; ?>" data-status="<?php echo $user['status']; ?>">
                                        <td>
                                            <div class="user-cell">
                                                <div class="user-avatar-sm">
                                                    <?php if ($user['profile_image']): ?>
                                                        <img src="../uploads/profiles/<?php echo htmlspecialchars($user['profile_image']); ?>" 
                                                             alt="Profile" 
                                                             style="cursor: pointer; border: 2px solid #007bff;" 
                                                             onclick="openPhotoModal('../uploads/profiles/<?php echo htmlspecialchars($user['profile_image']); ?>', '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?> - Profil Fotoğrafı')"
                                                             title="Fotoğrafı büyütmek için tıklayın">
                                                    <?php else: ?>
                                                        <div class="avatar-placeholder-sm">
                                                            <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="user-info-cell">
                                                    <div class="user-name-cell"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                                                    <div class="user-username-cell">@<?php echo htmlspecialchars($user['username']); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <span class="status-badge role-<?php echo $user['role']; ?>">
                                                <?php echo $user['role'] === 'admin' ? 'Yönetici' : 'Kullanıcı'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $user['status']; ?>">
                                                <?php echo $user['status'] === 'active' ? 'Aktif' : 'Pasif'; ?>
                                            </span>
                                        </td>
                                        <td><?php echo formatDate($user['created_at']); ?></td>
                                        <td><?php echo $user['last_login'] ? formatDate($user['last_login']) : 'Henüz giriş yapmadı'; ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <button onclick="viewUser(<?php echo $user['id']; ?>)" class="btn btn-sm btn-primary" title="Görüntüle">
                                                    👁️
                                                </button>
                                                <?php if ($user['id'] !== $currentUser['id']): ?>
                                                    <button onclick="toggleUserStatus(<?php echo $user['id']; ?>, '<?php echo $user['status']; ?>')" 
                                                            class="btn btn-sm btn-warning" title="Durum Değiştir">
                                                        🔄
                                                    </button>
                                                    <button onclick="changeUserRole(<?php echo $user['id']; ?>, '<?php echo $user['role']; ?>')" 
                                                            class="btn btn-sm btn-info" title="Rol Değiştir">
                                                        👑
                                                    </button>
                                                    <button onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')" 
                                                            class="btn btn-sm btn-danger" title="Sil">
                                                        🗑️
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-muted">Kendi hesabınız</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Activities Tab -->
            <div id="activities" class="tab-content">
                <div class="content-section">
                    <h2>Tüm Aktiviteler</h2>
                    
                    <div class="activity-list full-height">
                        <?php foreach ($recentActivities as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <?php 
                                    switch($activity['action']) {
                                        case 'login': echo '🔐'; break;
                                        case 'logout': echo '🚪'; break;
                                        case 'profile_update': echo '✏️'; break;
                                        case 'password_change': echo '🔒'; break;
                                        case 'user_status_change': echo '🔄'; break;
                                        case 'role_change': echo '👑'; break;
                                        case 'user_delete': echo '🗑️'; break;
                                        default: echo '📝'; break;
                                    }
                                    ?>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-description">
                                        <strong><?php echo htmlspecialchars($activity['first_name'] . ' ' . $activity['last_name']); ?></strong>
                                        (@<?php echo htmlspecialchars($activity['username']); ?>)
                                        - <?php echo htmlspecialchars($activity['description']); ?>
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
                    </div>
                </div>
            </div>
            
            <!-- Photo Gallery Tab -->
            <div id="photos" class="tab-content">
                <div class="content-section">
                    <h2>📸 Kullanıcı Fotoğraf Galerisi</h2>
                    
                    <div style="margin-bottom: 20px;">
                        <p style="color: #666;">Tüm kullanıcıların profil ve ikinci fotoğraflarını görüntüleyebilirsiniz.</p>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px;">
                        <?php 
                        $usersWithPhotos = $db->fetchAll("
                            SELECT id, username, first_name, last_name, profile_image, secondary_image, gender
                            FROM users 
                            WHERE (profile_image IS NOT NULL AND profile_image != '') 
                               OR (secondary_image IS NOT NULL AND secondary_image != '')
                            ORDER BY first_name, last_name
                        ");
                        
                        foreach ($usersWithPhotos as $photoUser): 
                            // Check if files actually exist
                            $profileImageExists = false;
                            $secondaryImageExists = false;
                            
                            if ($photoUser['profile_image']) {
                                // Check both possible locations
                                if (file_exists('../uploads/profiles/' . $photoUser['profile_image'])) {
                                    $profileImageExists = true;
                                    $profileImagePath = '../uploads/profiles/' . $photoUser['profile_image'];
                                } elseif (file_exists('../uploads/' . $photoUser['profile_image'])) {
                                    $profileImageExists = true;
                                    $profileImagePath = '../uploads/' . $photoUser['profile_image'];
                                } elseif (file_exists('../' . $photoUser['profile_image'])) {
                                    $profileImageExists = true;
                                    $profileImagePath = '../' . $photoUser['profile_image'];
                                }
                            }
                            
                            if ($photoUser['secondary_image']) {
                                // Check both possible locations
                                if (file_exists('../uploads/profiles/' . $photoUser['secondary_image'])) {
                                    $secondaryImageExists = true;
                                    $secondaryImagePath = '../uploads/profiles/' . $photoUser['secondary_image'];
                                } elseif (file_exists('../uploads/' . $photoUser['secondary_image'])) {
                                    $secondaryImageExists = true;
                                    $secondaryImagePath = '../uploads/' . $photoUser['secondary_image'];
                                } elseif (file_exists('../' . $photoUser['secondary_image'])) {
                                    $secondaryImageExists = true;
                                    $secondaryImagePath = '../' . $photoUser['secondary_image'];
                                }
                            }
                            
                            // Only show users who actually have existing photos
                            if (!$profileImageExists && !$secondaryImageExists) continue;
                        ?>
                            <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                                <div style="text-align: center; margin-bottom: 15px;">
                                    <h4 style="margin: 0; color: #333;">
                                        <?php echo htmlspecialchars($photoUser['first_name'] . ' ' . $photoUser['last_name']); ?>
                                        <?php if ($photoUser['gender']): ?>
                                            <span style="font-size: 18px; margin-left: 5px;">
                                                <?php echo $photoUser['gender'] === 'male' ? '👨' : '🧕'; ?>
                                            </span>
                                        <?php endif; ?>
                                    </h4>
                                    <p style="margin: 5px 0 0 0; color: #666; font-size: 14px;">@<?php echo htmlspecialchars($photoUser['username']); ?></p>
                                </div>
                                
                                <div style="display: flex; gap: 10px; justify-content: center;">
                                    <?php if ($profileImageExists): ?>
                                        <div style="text-align: center;">
                                            <p style="font-size: 12px; color: #666; margin-bottom: 5px;">Profil</p>
                                            <img src="<?php echo htmlspecialchars($profileImagePath); ?>" 
                                                 style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px; cursor: pointer; border: 2px solid #007bff; transition: transform 0.2s;"
                                                 onmouseover="this.style.transform='scale(1.05)'" 
                                                 onmouseout="this.style.transform='scale(1)'"
                                                 onclick="openPhotoModal('<?php echo htmlspecialchars($profileImagePath); ?>', '<?php echo htmlspecialchars($photoUser['first_name'] . ' ' . $photoUser['last_name']); ?> - Profil Fotoğrafı')"
                                                 title="Büyütmek için tıklayın">
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($secondaryImageExists): ?>
                                        <div style="text-align: center;">
                                            <p style="font-size: 12px; color: #666; margin-bottom: 5px;">İkinci Fotoğraf</p>
                                            <img src="<?php echo htmlspecialchars($secondaryImagePath); ?>" 
                                                 style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px; cursor: pointer; border: 2px solid #28a745; transition: transform 0.2s;"
                                                 onmouseover="this.style.transform='scale(1.05)'" 
                                                 onmouseout="this.style.transform='scale(1)'"
                                                 onclick="openPhotoModal('<?php echo htmlspecialchars($secondaryImagePath); ?>', '<?php echo htmlspecialchars($photoUser['first_name'] . ' ' . $photoUser['last_name']); ?> - İkinci Fotoğraf')"
                                                 title="Büyütmek için tıklayın">
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div style="text-align: center; margin-top: 15px;">
                                    <a href="view_profile.php?id=<?php echo $photoUser['id']; ?>" 
                                       style="background: #007bff; color: white; padding: 8px 16px; text-decoration: none; border-radius: 6px; font-size: 14px;">
                                        Profili Görüntüle
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($usersWithPhotos)): ?>
                            <div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #666;">
                                <div style="font-size: 48px; margin-bottom: 15px;">📸</div>
                                <p>Henüz fotoğraf yükleyen kullanıcı bulunmuyor.</p>
                                <small style="color: #999;">Kullanıcılar profil sayfalarından fotoğraf yükleyebilirler.</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Settings Tab -->
            <div id="settings" class="tab-content">
                <div class="content-section">
                    <h2>Sistem Ayarları</h2>
                    
                    <div class="settings-grid">
                        <div class="setting-card">
                            <h3>Güvenlik</h3>
                            <p>Sistem güvenlik ayarları ve politikaları</p>
                            <ul>
                                <li>Minimum şifre uzunluğu: 6 karakter</li>
                                <li>Oturum süresi: 24 saat</li>
                                <li>Otomatik çıkış: Etkin</li>
                            </ul>
                        </div>
                        
                        <div class="setting-card">
                            <h3>Kullanıcı Yönetimi</h3>
                            <p>Kullanıcı hesap yönetimi ayarları</p>
                            <ul>
                                <li>Yeni kullanıcı kaydı: Açık</li>
                                <li>E-posta doğrulama: Kapalı</li>
                                <li>Profil resmi yükleme: Aktif</li>
                            </ul>
                        </div>
                        
                        <div class="setting-card">
                            <h3>Sistem Bilgileri</h3>
                            <p>Sistem ve versiyon bilgileri</p>
                            <ul>
                                <li>PHP Version: <?php echo PHP_VERSION; ?></li>
                                <li>Sistem: User Management v1.0</li>
                                <li>Veritabanı: MySQL</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Photo Modal -->
    <div id="photoModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.8); cursor: pointer;" onclick="closePhotoModal()">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); max-width: 90%; max-height: 90%;">
            <img id="modalImage" style="max-width: 100%; max-height: 100%; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.5);">
            <div id="modalCaption" style="text-align: center; color: white; font-size: 18px; margin-top: 15px; background: rgba(0,0,0,0.7); padding: 10px; border-radius: 5px;"></div>
        </div>
        <span style="position: absolute; top: 15px; right: 35px; color: #fff; font-size: 40px; font-weight: bold; cursor: pointer;" onclick="closePhotoModal()">&times;</span>
    </div>

    <!-- User Detail Modal -->
    <div id="userModal" class="modal">
        <div class="modal-content modal-large">
            <span class="close" onclick="closeUserModal()">&times;</span>
            <div id="userModalContent">
                <!-- Content will be loaded here -->
            </div>
        </div>
    </div>
    
    <!-- Hidden Forms for Actions -->
    <form id="statusForm" method="POST" style="display: none;">
        <input type="hidden" name="toggle_user_status" value="1">
        <input type="hidden" name="user_id" id="statusUserId">
        <input type="hidden" name="new_status" id="newStatus">
    </form>
    
    <form id="roleForm" method="POST" style="display: none;">
        <input type="hidden" name="change_user_role" value="1">
        <input type="hidden" name="user_id" id="roleUserId">
        <input type="hidden" name="new_role" id="newRole">
    </form>
    
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="delete_user" value="1">
        <input type="hidden" name="user_id" id="deleteUserId">
    </form>
    
    <script src="../assets/js/admin.js"></script>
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
        
        // Photo modal functions
        function openPhotoModal(imageSrc, caption) {
            document.getElementById('modalImage').src = imageSrc;
            document.getElementById('modalCaption').textContent = caption;
            document.getElementById('photoModal').style.display = 'block';
            document.body.style.overflow = 'hidden'; // Prevent scrolling
        }
        
        function closePhotoModal() {
            document.getElementById('photoModal').style.display = 'none';
            document.body.style.overflow = 'auto'; // Re-enable scrolling
        }
        
        // Close photo modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closePhotoModal();
            }
        });
    </script>
</body>
</html>