<?php
include 'koneksi.php';

$filter = "";
$params = [];

if(isset($_GET['kategori']) && $_GET['kategori'] != '') {
    $filter = "WHERE kategori = :kategori";
    $params[':kategori'] = $_GET['kategori'];
}

$sql = "SELECT * FROM products $filter";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Helper untuk menentukan gambar placeholder jika field gambar di DB kosong/tidak sesuai
function getProductImage($data) {
    if (!empty($data['gambar']) && file_exists("images/" . $data['gambar'])) {
        return "images/" . $data['gambar'];
    }
    
    // Fallback menggunakan Unsplash berdasarkan keyword kategori
    $kategori = isset($data['kategori']) ? strtolower($data['kategori']) : 'product';
    switch ($kategori) {
        case 'elektronik':
            return 'https://images.unsplash.com/photo-1546868871-7041f2a55e12?q=80&w=500'; // Keyboard/Gadget
        case 'laptop':
            return 'https://images.unsplash.com/photo-1496181130204-755241524eab?q=80&w=500';
        case 'smartphone':
            return 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=500';
        case 'fashion':
            return 'https://images.unsplash.com/photo-1556821840-3a63f95609a7?q=80&w=500'; // Hoodie
        case 'aksesoris':
            return 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?q=80&w=500'; // Headset
        default:
            return 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?q=80&w=500';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Toko Online Sederhana</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            background-color: #f8fafc;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #334155;
        }

        /* --- NAVBAR --- */
        .navbar {
            background-color: #0c1e43 !important; /* Biru gelap Navy sesuai gambar */
            padding: 15px 0;
        }
        .navbar-brand {
            font-size: 1.15rem;
            letter-spacing: 0.5px;
        }
        .navbar-brand span {
            color: #3b82f6;
        }
        .nav-link {
            font-size: 0.95rem;
            color: #cbd5e1 !important;
            margin-offset: 0 10px;
            transition: color 0.2s;
        }
        .nav-link.active, .nav-link:hover {
            color: #ffffff !important;
        }
        .btn-cart {
            background-color: #1e293b;
            color: #ffffff;
            border: 1px solid #334155;
            padding: 6px 16px;
            border-radius: 8px;
            font-size: 0.9rem;
        }

        /* --- HERO BANNER --- */
        .hero-banner {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            border-radius: 24px;
            color: white;
            padding: 60px;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }
        .hero-badge {
            background-color: rgba(255, 255, 255, 0.2);
            padding: 6px 16px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 20px;
        }
        .hero-title {
            font-size: 2.5rem;
            font-weight: 700;
            line-height: 1.3;
        }
        .hero-subtitle {
            color: #bfdbfe;
            font-size: 1.1rem;
            margin-bottom: 30px;
        }
        .btn-hero-primary {
            background-color: #ffffff;
            color: #1d4ed8;
            font-weight: 600;
            padding: 12px 24px;
            border-radius: 10px;
            border: none;
            font-size: 0.95rem;
        }
        .btn-hero-secondary {
            background-color: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            font-weight: 500;
            padding: 12px 24px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-size: 0.95rem;
        }
        .hero-img-container img {
            max-width: 100%;
            height: auto;
            transform: scale(1.05);
        }

        /* --- CATEGORY BUTTONS --- */
        .btn-filter {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            color: #64748b;
            padding: 10px 24px;
            font-weight: 500;
            font-size: 0.95rem;
            border-radius: 10px;
            transition: all 0.2s ease;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }
        .btn-filter:hover {
            border-color: #cbd5e1;
            color: #334155;
        }
        .btn-filter.active-all { background-color: #1e293b !important; color: #fff !important; border-color: #1e293b; }
        .btn-filter.active-elektronik { border-color: #3b82f6; color: #3b82f6; background-color: #eff6ff; }
        .btn-filter.active-laptop { border-color: #10b981; color: #10b981; background-color: #ecfdf5; }
        .btn-filter.active-smartphone { border-color: #f59e0b; color: #f59e0b; background-color: #fffbeb; }
        .btn-filter.active-fashion { border-color: #ef4444; color: #ef4444; background-color: #fef2f2; }
        .btn-filter.active-aksesoris { border-color: #06b6d4; color: #06b6d4; background-color: #ecfeff; }

        /* --- PRODUCT CARD --- */
        .card-produk {
            border: 1px solid #f1f5f9;
            border-radius: 16px;
            overflow: hidden;
            background: #ffffff;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }
        .card-produk:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 20px rgba(0, 0, 0, 0.05);
        }
        .img-wrapper {
            position: relative;
            background-color: #f8fafc;
            padding: 15px;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .produk-img {
            height: 200px;
            width: 100%;
            object-fit: contain;
            border-radius: 12px;
        }
        .badge-kategori {
            position: absolute;
            top: 15px;
            left: 15px;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 6px;
            text-transform: capitalize;
        }
        /* Dinamis warna badge sesuai gambar */
        .bg-badge-elektronik { background-color: #10b981; color: white; }
        .bg-badge-laptop { background-color: #10b981; color: white; }
        .bg-badge-smartphone { background-color: #f59e0b; color: white; }
        .bg-badge-fashion { background-color: #ef4444; color: white; }
        .bg-badge-aksesoris { background-color: #06b6d4; color: white; }

        .card-title {
            font-size: 1rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 6px;
        }
        .card-text {
            font-size: 0.85rem;
            color: #64748b;
            height: 38px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        .harga {
            color: #2563eb;
            font-weight: 700;
            font-size: 1.15rem;
        }
        .stok-info {
            font-size: 0.825rem;
            color: #10b981;
            font-weight: 500;
        }
        .btn-beli {
            background-color: #2563eb;
            color: white;
            border: none;
            font-weight: 500;
            font-size: 0.9rem;
            padding: 10px;
            border-radius: 10px;
            transition: background-color 0.2s;
        }
        .btn-beli:hover {
            background-color: #1d4ed8;
            color: white;
        }

        /* --- FOOTER --- */
        .footer {
            background-color: #0a1128;
            color: #94a3b8;
            font-size: 0.875rem;
            padding: 60px 0 30px;
            margin-top: 80px;
        }
        .footer h6 {
            color: #ffffff;
            font-weight: 600;
            margin-bottom: 20px;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 1px;
        }
        .footer-brand {
            color: #ffffff;
            font-weight: 700;
            font-size: 1.1rem;
        }
        .footer-links list-unstyled li {
            margin-bottom: 10px;
        }
        .footer-links a {
            color: #94a3b8;
            text-decoration: none;
            transition: color 0.2s;
        }
        .footer-links a:hover {
            color: #ffffff;
        }
        .social-icons a {
            background-color: #1e293b;
            color: white;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50px;
            margin-right: 8px;
            transition: background-color 0.2s;
        }
        .social-icons a:hover {
            background-color: #2563eb;
        }
        .footer-bottom {
            border-top: 1px solid #1e293b;
            margin-top: 40px;
            padding-top: 25px;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
            <i class="bi bi-bag-fill text-primary me-2"></i> TOKO ONLINE <span class="ms-1 fw-light text-white-50">SEDERHANA</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-house-door me-1"></i> Beranda</a></li>
                <li class="nav-item"><a class="nav-link active" href="#"><i class="bi bi-box-seam me-1"></i> Produk</a></li>
                <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-info-circle me-1"></i> Tentang</a></li>
                <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-envelope me-1"></i> Kontak</a></li>
            </ul>
            <div class="d-flex">
                <button class="btn btn-cart d-flex align-items-center">
                    <i class="bi bi-cart3 me-2"></i> Keranjang <span class="badge bg-primary ms-2 rounded-circle">0</span>
                </button>
            </div>
        </div>
    </div>
</nav>

<div class="container mt-5">

    <div class="hero-banner shadow-sm">
        <div class="row align-items-center">
            <div class="col-lg-7 ps-lg-5">
                <div class="hero-badge"><i class="bi bi-lightning-charge-fill text-warning me-1"></i> BELANJA MUDAH</div>
                <h1 class="hero-title">Temukan Produk<br>Terbaik untuk Anda</h1>
                <p class="hero-subtitle">Kualitas terbaik dengan harga terjangkau</p>
                <div class="d-flex gap-3">
                    <button class="btn btn-hero-primary shadow-sm"><i class="bi bi-bag me-2"></i> Belanja Sekarang</button>
                    <button class="btn btn-hero-secondary"><i class="bi bi-grid me-2"></i> Lihat Semua Produk</button>
                </div>
            </div>
            <div class="col-lg-5 text-center d-none d-lg-block hero-img-container">
                <img src="https://cdni.iconscout.com/illustration/premium/thumb/online-shopping-store-illustration-download-in-svg-png-gif-formats--e-commerce-marketplace-shop-pack-business-illustrations-5381831.png" alt="Shopping Cart Illustration">
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-center gap-2 mb-5">
        <?php 
            $curr_cat = isset($_GET['kategori']) ? $_GET['kategori'] : ''; 
        ?>
        <a href="index.php" class="btn btn-filter d-flex align-items-center <?php echo $curr_cat == '' ? 'active-all' : ''; ?>">
            <i class="bi bi-grid-fill me-2"></i> Semua Produk
        </a>
        <a href="?kategori=Elektronik" class="btn btn-filter d-flex align-items-center <?php echo $curr_cat == 'Elektronik' ? 'active-elektronik' : ''; ?>">
            <i class="bi bi-lightning me-2 text-primary"></i> Elektronik
        </a>
        <a href="?kategori=Laptop" class="btn btn-filter d-flex align-items-center <?php echo $curr_cat == 'Laptop' ? 'active-laptop' : ''; ?>">
            <i class="bi bi-laptop me-2 text-success"></i> Laptop
        </a>
        <a href="?kategori=Smartphone" class="btn btn-filter d-flex align-items-center <?php echo $curr_cat == 'Smartphone' ? 'active-smartphone' : ''; ?>">
            <i class="bi bi-phone me-2 text-warning"></i> Smartphone
        </a>
        <a href="?kategori=Fashion" class="btn btn-filter d-flex align-items-center <?php echo $curr_cat == 'Fashion' ? 'active-fashion' : ''; ?>">
            <i class="bi bi-jacket me-2 text-danger"></i> Fashion
        </a>
        <a href="?kategori=Aksesoris" class="btn btn-filter d-flex align-items-center <?php echo $curr_cat == 'Aksesoris' ? 'active-aksesoris' : ''; ?>">
            <i class="bi bi-headphones me-2 text-info"></i> Aksesoris
        </a>
    </div>

    <div class="row g-4">
        <?php if(count($products) > 0): ?>
            <?php foreach($products as $data) { 
                $slug_kategori = strtolower($data['kategori']);
            ?>
            <div class="col-sm-6 col-md-4 col-lg-3">
                <div class="card-produk h-100 d-flex flex-column p-3">
                    
                    <div class="img-wrapper">
                        <span class="badge badge-kategori bg-badge-<?php echo $slug_kategori; ?>">
                            <?php echo htmlspecialchars($data['kategori']); ?>
                        </span>
                        <img src="<?php echo getProductImage($data); ?>" class="produk-img" alt="<?php echo htmlspecialchars($data['nama_produk']); ?>">
                    </div>

                    <div class="card-body p-2 d-flex flex-column mt-2">
                        <h5 class="card-title text-truncate" title="<?php echo htmlspecialchars($data['nama_produk']); ?>">
                            <?php echo htmlspecialchars($data['nama_produk']); ?>
                        </h5>
                        <p class="card-text mb-3">
                            <?php echo htmlspecialchars($data['deskripsi']); ?>
                        </p>
                        
                        <div class="mt-auto">
                            <div class="harga mb-1">
                                Rp <?php echo number_format($data['harga'], 0, ',', '.'); ?>
                            </div>
                            <div class="stok-info d-flex align-items-center mb-3">
                                <i class="bi bi-check-circle-fill me-1 small"></i> Stok: <?php echo $data['stok']; ?>
                            </div>
                            <button class="btn btn-beli w-100 d-flex align-items-center justify-content-center">
                                <i class="bi bi-cart-plus me-2 fs-5"></i> Beli Sekarang
                            </button>
                        </div>
                    </div>

                </div>
            </div>
            <?php } ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <i class="bi bi-box-seam text-muted display-4"></i>
                <p class="text-muted mt-2">Produk pada kategori ini belum tersedia.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<footer class="footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="footer-brand d-flex align-items-center mb-3">
                    <i class="bi bi-bag-fill text-primary me-2"></i> TOKO ONLINE <span class="ms-1 fw-light text-white-50">SEDERHANA</span>
                </div>
                <p class="small text-white-50 lh-lg">Toko online terpercaya yang menyediakan berbagai produk berkualitas dengan harga terjangkau untuk kebutuhan Anda.</p>
                <div class="social-icons mt-3">
                    <a href="#"><i class="bi bi-facebook"></i></a>
                    <a href="#"><i class="bi bi-instagram"></i></a>
                    <a href="#"><i class="bi bi-whatsapp"></i></a>
                    <a href="#"><i class="bi bi-youtube"></i></a>
                </div>
            </div>
            <div class="col-lg-2 col-md-6 footer-links">
                <h6>Menu</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><a href="#">Beranda</a></li>
                    <li class="mb-2"><a href="#">Produk</a></li>
                    <li class="mb-2"><a href="#">Tentang Kami</a></li>
                    <li class="mb-2"><a href="#">Kontak</a></li>
                </ul>
            </div>
            <div class="col-lg-2 col-md-6 footer-links">
                <h6>Kategori</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><a href="?kategori=Elektronik">Elektronik</a></li>
                    <li class="mb-2"><a href="?kategori=Laptop">Laptop</a></li>
                    <li class="mb-2"><a href="?kategori=Smartphone">Smartphone</a></li>
                    <li class="mb-2"><a href="?kategori=Fashion">Fashion</a></li>
                    <li class="mb-2"><a href="?kategori=Aksesoris">Aksesoris</a></li>
                </ul>
            </div>
            <div class="col-lg-4 col-md-6">
                <h6>Kontak Kami</h6>
                <ul class="list-unstyled small text-white-50">
                    <li class="mb-2 d-flex align-items-start"><i class="bi bi-geo-alt-fill text-primary me-2 mt-1"></i> Jakarta, Indonesia</li>
                    <li class="mb-2 d-flex align-items-center"><i class="bi bi-telephone-fill text-primary me-2"></i> 0812-3456-7890</li>
                    <li class="mb-2 d-flex align-items-center"><i class="bi bi-envelope-fill text-primary me-2"></i> info@tokoonline.com</li>
                    <li class="mb-2 d-flex align-items-center"><i class="bi bi-clock-fill text-primary me-2"></i> Senin - Minggu: 08.00 - 20.00</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom text-center text-white-50">
            <p class="mb-0">&copy; 2025 Toko Online Sederhana. All rights reserved.</p>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>