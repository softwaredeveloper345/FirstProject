<?php
require_once 'includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Oturum açmanız gerekiyor.']);
    exit();
}

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_SESSION['user_id'];
    $uploadDir = 'uploads/profiles/';
    
    // Get current user
    $db = Database::getInstance();
    $user = $db->fetch("SELECT profile_image FROM users WHERE id = ?", [$userId]);
    
    if (!$user) {
        $response['message'] = 'Kullanıcı bulunamadı.';
        echo json_encode($response);
        exit();
    }
    
    if ($user['profile_image']) {
        // Delete file from filesystem
        $filePath = $uploadDir . $user['profile_image'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        
        // Update database
        $updated = $db->execute("UPDATE users SET profile_image = NULL, updated_at = NOW() WHERE id = ?", [$userId]);
        
        if ($updated) {
            // Log activity
            $userObj = new User();
            $userObj->logActivity($userId, 'profile_image_remove', 'User removed profile image');
            
            $response['success'] = true;
            $response['message'] = 'Profil resmi başarıyla kaldırıldı.';
        } else {
            $response['message'] = 'Veritabanı güncellenirken hata oluştu.';
        }
    } else {
        $response['message'] = 'Kaldırılacak profil resmi bulunamadı.';
    }
}

echo json_encode($response);
?>