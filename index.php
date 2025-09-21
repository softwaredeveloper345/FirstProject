<?php
require_once 'includes/config.php';

// If user is already logged in, redirect to appropriate dashboard
if (isset($_SESSION['user_id'])) {
    $db = Database::getInstance();
    $user = $db->fetch("SELECT role FROM users WHERE id = ?", [$_SESSION['user_id']]);
    
    if ($user) {
        if ($user['role'] === 'admin') {
            header('Location: admin/dashboard.php');
        } else {
            header('Location: dashboard.php');
        }
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management System</title>
    <link rel="stylesheet" href="assets/css/home.css">
</head>
<body>
    <div class="container">
        <header class="hero-section">
            <div class="hero-content">
                <h1 class="hero-title">User Management System</h1>
                <p class="hero-subtitle">Modern, güvenli ve kullanıcı dostu yönetim sistemi</p>
                <div class="hero-buttons">
                    <a href="login.php" class="btn btn-primary">Giriş Yap</a>
                    <a href="register.php" class="btn btn-secondary">Kayıt Ol</a>
                </div>
            </div>
            <div class="hero-illustration">
                <div class="illustration-card">
                    <div class="card-icon">👥</div>
                    <h3>Kullanıcı Yönetimi</h3>
                    <p>Kapsamlı kullanıcı profili ve rol yönetimi</p>
                </div>
                <div class="illustration-card">
                    <div class="card-icon">🔐</div>
                    <h3>Güvenlik</h3>
                    <p>Modern şifreleme ve güvenlik protokolleri</p>
                </div>
                <div class="illustration-card">
                    <div class="card-icon">📊</div>
                    <h3>Admin Panel</h3>
                    <p>Detaylı raporlama ve yönetim araçları</p>
                </div>
            </div>
        </header>
        
        <section class="features-section">
            <div class="container-inner">
                <h2 class="section-title">Özellikler</h2>
                
                <div class="features-grid">
                    <div class="feature-item">
                        <div class="feature-icon">👤</div>
                        <h3>Profil Yönetimi</h3>
                        <p>Kullanıcılar kendi profillerini kolayca düzenleyebilir, profil resmi yükleyebilir ve kişisel bilgilerini güncelleyebilir.</p>
                    </div>
                    
                    <div class="feature-item">
                        <div class="feature-icon">🔑</div>
                        <h3>Rol Tabanlı Yetkilendirme</h3>
                        <p>Admin ve kullanıcı rolleri ile farklı yetki seviyeleri. Yöneticiler tüm kullanıcıları yönetebilir.</p>
                    </div>
                    
                    <div class="feature-item">
                        <div class="feature-icon">📋</div>
                        <h3>Aktivite Takibi</h3>
                        <p>Tüm kullanıcı aktiviteleri loglanır ve yöneticiler tarafından izlenebilir.</p>
                    </div>
                    
                    <div class="feature-item">
                        <div class="feature-icon">🎨</div>
                        <h3>Modern Tasarım</h3>
                        <p>Responsive ve kullanıcı dostu arayüz. Tüm cihazlarda mükemmel görünüm.</p>
                    </div>
                    
                    <div class="feature-item">
                        <div class="feature-icon">🔒</div>
                        <h3>Güvenli Kimlik Doğrulama</h3>
                        <p>Güçlü şifre politikaları ve güvenli oturum yönetimi.</p>
                    </div>
                    
                    <div class="feature-item">
                        <div class="feature-icon">⚡</div>
                        <h3>Hızlı ve Verimli</h3>
                        <p>Optimize edilmiş veritabanı sorguları ve modern PHP teknolojileri.</p>
                    </div>
                </div>
            </div>
        </section>
        
        <section class="demo-section">
            <div class="container-inner">
                <h2 class="section-title">Demo Hesapları</h2>
                <p class="section-subtitle">Sistemi test etmek için aşağıdaki demo hesaplarını kullanabilirsiniz:</p>
                
                <div class="demo-accounts">
                    <div class="demo-account admin">
                        <div class="demo-icon">👑</div>
                        <h3>Admin Hesabı</h3>
                        <div class="demo-credentials">
                            <p><strong>Kullanıcı Adı:</strong> admin</p>
                            <p><strong>Şifre:</strong> admin123</p>
                        </div>
                        <p class="demo-description">Tüm yönetim özelliklerine erişim</p>
                        <a href="login.php" class="btn btn-admin">Admin Girişi</a>
                    </div>
                    
                    <div class="demo-account user">
                        <div class="demo-icon">👤</div>
                        <h3>Kullanıcı Hesabı</h3>
                        <div class="demo-credentials">
                            <p><strong>Kullanıcı Adı:</strong> john_doe</p>
                            <p><strong>Şifre:</strong> user123</p>
                        </div>
                        <p class="demo-description">Standart kullanıcı özellikleri</p>
                        <a href="login.php" class="btn btn-user">Kullanıcı Girişi</a>
                    </div>
                </div>
            </div>
        </section>
        
        <section class="tech-section">
            <div class="container-inner">
                <h2 class="section-title">Teknolojiler</h2>
                
                <div class="tech-grid">
                    <div class="tech-item">
                        <div class="tech-icon">🐘</div>
                        <h3>PHP 8.2+</h3>
                        <p>Modern PHP özellikleri</p>
                    </div>
                    
                    <div class="tech-item">
                        <div class="tech-icon">🗄️</div>
                        <h3>MySQL</h3>
                        <p>Güvenilir veritabanı</p>
                    </div>
                    
                    <div class="tech-item">
                        <div class="tech-icon">🎨</div>
                        <h3>CSS3</h3>
                        <p>Modern stilizasyon</p>
                    </div>
                    
                    <div class="tech-item">
                        <div class="tech-icon">⚡</div>
                        <h3>JavaScript</h3>
                        <p>İnteraktif arayüz</p>
                    </div>
                </div>
            </div>
        </section>
        
        <footer class="footer">
            <div class="container-inner">
                <p>&copy; 2024 User Management System. Tüm hakları saklıdır.</p>
                <div class="footer-links">
                    <a href="login.php">Giriş</a>
                    <a href="register.php">Kayıt</a>
                </div>
            </div>
        </footer>
    </div>
    
    <script>
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Add animation to cards when they come into view
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);
        
        // Observe all animated elements
        document.querySelectorAll('.feature-item, .demo-account, .tech-item, .illustration-card').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(el);
        });
        
        // Auto-fill demo credentials on login page
        function fillDemoCredentials(username, password) {
            localStorage.setItem('demoUsername', username);
            localStorage.setItem('demoPassword', password);
            window.location.href = 'login.php';
        }
        
        // Add click handlers to demo account buttons
        document.addEventListener('DOMContentLoaded', function() {
            const adminBtn = document.querySelector('.btn-admin');
            const userBtn = document.querySelector('.btn-user');
            
            if (adminBtn) {
                adminBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    fillDemoCredentials('admin', 'admin123');
                });
            }
            
            if (userBtn) {
                userBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    fillDemoCredentials('john_doe', 'user123');
                });
            }
        });
    </script>
</body>
</html>