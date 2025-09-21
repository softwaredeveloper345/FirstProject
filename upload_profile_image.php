<?php
require_once 'includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Oturum açmanız gerekiyor.']);
    exit();
}

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_image'])) {
    $userId = $_SESSION['user_id'];
    $uploadDir = 'uploads/profiles/';
    
    // Create upload directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $file = $_FILES['profile_image'];
    
    // Validate file
    $validation = validateProfileImage($file);
    if (!$validation['valid']) {
        $response['message'] = $validation['message'];
        echo json_encode($response);
        exit();
    }
    
    // Get current user
    $db = Database::getInstance();
    $user = $db->fetch("SELECT profile_image FROM users WHERE id = ?", [$userId]);
    
    if (!$user) {
        $response['message'] = 'Kullanıcı bulunamadı.';
        echo json_encode($response);
        exit();
    }
    
    // Generate unique filename
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fileName = 'user_' . $userId . '_' . time() . '.' . $fileExtension;
    $uploadPath = $uploadDir . $fileName;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        // Resize image
        $resized = resizeImage($uploadPath, $uploadPath, 300, 300);
        
        if ($resized) {
            // Update database
            $updated = $db->execute("UPDATE users SET profile_image = ?, updated_at = NOW() WHERE id = ?", 
                                   [$fileName, $userId]);
            
            if ($updated) {
                // Delete old profile image
                if ($user['profile_image'] && file_exists($uploadDir . $user['profile_image'])) {
                    unlink($uploadDir . $user['profile_image']);
                }
                
                // Log activity
                $userObj = new User();
                $userObj->logActivity($userId, 'profile_image_upload', 'User uploaded new profile image');
                
                $response['success'] = true;
                $response['message'] = 'Profil resmi başarıyla yüklendi.';
                $response['image_url'] = $uploadPath;
            } else {
                $response['message'] = 'Veritabanı güncellenirken hata oluştu.';
                // Clean up uploaded file
                if (file_exists($uploadPath)) {
                    unlink($uploadPath);
                }
            }
        } else {
            $response['message'] = 'Resim boyutlandırılırken hata oluştu.';
            if (file_exists($uploadPath)) {
                unlink($uploadPath);
            }
        }
    } else {
        $response['message'] = 'Dosya yüklenirken hata oluştu.';
    }
}

echo json_encode($response);

function validateProfileImage($file) {
    $result = ['valid' => false, 'message' => ''];
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $result['message'] = 'Dosya yükleme hatası: ' . $file['error'];
        return $result;
    }
    
    // Check file size (5MB max)
    $maxSize = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $maxSize) {
        $result['message'] = 'Dosya boyutu çok büyük. Maksimum 5MB olmalıdır.';
        return $result;
    }
    
    // Check file type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes)) {
        $result['message'] = 'Geçersiz dosya türü. Sadece JPG, PNG, GIF ve WebP dosyaları kabul edilir.';
        return $result;
    }
    
    // Check if it's actually an image
    $imageInfo = getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        $result['message'] = 'Geçersiz resim dosyası.';
        return $result;
    }
    
    // Check image dimensions
    $width = $imageInfo[0];
    $height = $imageInfo[1];
    
    if ($width < 50 || $height < 50) {
        $result['message'] = 'Resim çok küçük. Minimum 50x50 piksel olmalıdır.';
        return $result;
    }
    
    if ($width > 5000 || $height > 5000) {
        $result['message'] = 'Resim çok büyük. Maksimum 5000x5000 piksel olmalıdır.';
        return $result;
    }
    
    $result['valid'] = true;
    return $result;
}

function resizeImage($source, $destination, $maxWidth, $maxHeight, $quality = 85) {
    $imageInfo = getimagesize($source);
    if (!$imageInfo) {
        return false;
    }
    
    $width = $imageInfo[0];
    $height = $imageInfo[1];
    $mimeType = $imageInfo['mime'];
    
    // Calculate new dimensions
    $ratio = min($maxWidth / $width, $maxHeight / $height);
    $newWidth = (int)($width * $ratio);
    $newHeight = (int)($height * $ratio);
    
    // Create source image
    switch ($mimeType) {
        case 'image/jpeg':
            $sourceImage = imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $sourceImage = imagecreatefrompng($source);
            break;
        case 'image/gif':
            $sourceImage = imagecreatefromgif($source);
            break;
        case 'image/webp':
            $sourceImage = imagecreatefromwebp($source);
            break;
        default:
            return false;
    }
    
    if (!$sourceImage) {
        return false;
    }
    
    // Create new image
    $newImage = imagecreatetruecolor($newWidth, $newHeight);
    
    // Preserve transparency for PNG and GIF
    if ($mimeType === 'image/png' || $mimeType === 'image/gif') {
        imagecolortransparent($newImage, imagecolorallocatealpha($newImage, 0, 0, 0, 127));
        imagealphablending($newImage, false);
        imagesavealpha($newImage, true);
    }
    
    // Resize image
    imagecopyresampled($newImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    
    // Save image
    $result = false;
    switch ($mimeType) {
        case 'image/jpeg':
            $result = imagejpeg($newImage, $destination, $quality);
            break;
        case 'image/png':
            $result = imagepng($newImage, $destination, (int)(9 - ($quality / 10)));
            break;
        case 'image/gif':
            $result = imagegif($newImage, $destination);
            break;
        case 'image/webp':
            $result = imagewebp($newImage, $destination, $quality);
            break;
    }
    
    // Clean up memory
    imagedestroy($sourceImage);
    imagedestroy($newImage);
    
    return $result;
}
?>