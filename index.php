<?php
// index.php - Landing Page
session_start();
include 'config/database.php';

$system = new SalonSystem();
$conn = $system->getConnection();

$stmt = $conn->prepare("
    SELECT c.catID, c.category_name, c.is_event_type,
           (SELECT COUNT(*) FROM service s WHERE s.catID = c.catID AND s.is_active = 1) as service_count
    FROM service_categories c
    ORDER BY c.catID
");
$stmt->execute();
$categories = $stmt->fetchAll();

$stmt = $conn->prepare("
    SELECT s.serviceID, s.serviceName, s.servicePrice, s.duration, c.category_name
    FROM service s
    JOIN service_categories c ON s.catID = c.catID
    WHERE s.is_active = 1
    ORDER BY s.servicePrice ASC
    LIMIT 8
");
$stmt->execute();
$popularServices = $stmt->fetchAll();

$galleryImages = [
    'https://images.pexels.com/photos/3993449/pexels-photo-3993449.jpeg?w=700&h=850&fit=crop',
    'https://images.pexels.com/photos/3998404/pexels-photo-3998404.jpeg?w=700&h=850&fit=crop',
    'https://images.pexels.com/photos/3998412/pexels-photo-3998412.jpeg?w=700&h=850&fit=crop',
    'https://images.pexels.com/photos/3993448/pexels-photo-3993448.jpeg?w=700&h=850&fit=crop'
];

function categoryIcon($categoryName) {
    $icons = [
        'Hair Services' => 'fa-cut',
        'Massage Services' => 'fa-hand-holding-heart',
        'Makeup Services' => 'fa-paint-brush',
        'Wedding Makeup' => 'fa-ring',
        'Facial Services' => 'fa-face-smile',
        'Eyelash Services' => 'fa-eye',
        'Brow Services' => 'fa-archway',
        'Waxing Services' => 'fa-feather',
        'Hand & Foot Spa' => 'fa-hand-peace',
        'Nail Services' => 'fa-paint-roller'
    ];

    return $icons[$categoryName] ?? 'fa-spa';
}

function formatDuration($duration) {
    if (!$duration) {
        return 'Flexible duration';
    }

    $parts = explode(':', $duration);
    $hours = isset($parts[0]) ? (int)$parts[0] : 0;
    $minutes = isset($parts[1]) ? (int)$parts[1] : 0;

    if ($hours > 0 && $minutes > 0) {
        return $hours . ' hr' . ($hours > 1 ? 's' : '') . ' ' . $minutes . ' min';
    }

    if ($hours > 0) {
        return $hours . ' hr' . ($hours > 1 ? 's' : '');
    }

    return max($minutes, 1) . ' min';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Janet's Beauty Salon | Baguio City</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary: #8B3A52;
            --primary-dark: #6B2A3E;
            --primary-light: #D4939F;
            --rose-gold: #C5A15B;
            --rose-gold-lt: #ecdcb0;
            --cream: #fdf6f0;
            --dark: #1e1014;
            --muted: #9e7a84;
            --border: rgba(139,58,82,0.15);
            --soft: #fdf6f8;
        }

        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--dark);
            overflow-x: hidden;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background:
                radial-gradient(ellipse 60% 50% at 8% 15%, rgba(139,58,82,0.07) 0%, transparent 65%),
                radial-gradient(ellipse 55% 65% at 92% 85%, rgba(197,161,91,0.09) 0%, transparent 65%);
            pointer-events: none;
        }

        a { color: inherit; text-decoration: none; }
        img { display: block; max-width: 100%; }

        .petal {
            position: fixed;
            border-radius: 50% 0 50% 0;
            opacity: 0;
            pointer-events: none;
            animation: floatUp linear infinite;
            z-index: 0;
        }

        @keyframes floatUp {
            0% { transform: translateY(105vh) rotate(0deg); opacity: 0; }
            8% { opacity: 0.45; }
            92% { opacity: 0.18; }
            100% { transform: translateY(-8vh) rotate(800deg); opacity: 0; }
        }

        .site-shell {
            min-height: 100vh;
            position: relative;
            z-index: 1;
        }

        .nav {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 20;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 22px;
            padding: 18px clamp(22px, 5vw, 64px);
            background: rgba(253, 246, 240, 0.88);
            backdrop-filter: blur(18px);
            border-bottom: 1px solid var(--border);
        }

        .brand-mark {
            min-width: max-content;
        }

        .brand-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.55rem;
            line-height: 1;
            font-weight: 600;
            color: var(--primary-dark);
        }

        .brand-name em {
            display: block;
            color: var(--rose-gold);
            font-size: 0.9rem;
            font-weight: 300;
        }

        .nav-links {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: clamp(12px, 2vw, 28px);
            flex-wrap: wrap;
            font-size: 0.82rem;
            color: var(--muted);
        }

        .nav-links a {
            transition: color 0.2s;
        }

        .nav-links a:hover { color: var(--primary); }

        .btn-main,
        .btn-ghost {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 42px;
            border-radius: 10px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.9rem;
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s, background 0.2s, border-color 0.2s;
        }

        .btn-main {
            padding: 12px 20px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: #fff;
            box-shadow: 0 10px 28px rgba(139,58,82,0.28);
        }

        .btn-main:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 32px rgba(139,58,82,0.34);
        }

        .btn-ghost {
            padding: 10px 16px;
            color: var(--primary);
            border: 1.5px solid var(--border);
            background: rgba(255,255,255,0.45);
        }

        .btn-ghost:hover {
            background: #fff;
            border-color: var(--primary-light);
            transform: translateY(-1px);
        }

        .hero {
            min-height: 92vh;
            display: grid;
            align-items: center;
            padding-top: 78px;
            overflow: hidden;
            position: relative;
            background:
                linear-gradient(90deg, rgba(253,246,240,0.96) 0%, rgba(253,246,240,0.86) 42%, rgba(253,246,240,0.3) 72%),
                url('https://images.pexels.com/photos/3993449/pexels-photo-3993449.jpeg?auto=compress&cs=tinysrgb&w=1600');
            background-size: cover;
            background-position: center right;
        }

        .hero::after {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse 58% 42% at 16% 24%, rgba(139,58,82,0.08) 0%, transparent 70%),
                radial-gradient(ellipse 38% 48% at 82% 72%, rgba(197,161,91,0.12) 0%, transparent 70%);
            pointer-events: none;
        }

        .hero-inner {
            width: min(1180px, calc(100% - 44px));
            margin: 0 auto;
            display: grid;
            grid-template-columns: minmax(0, 0.95fr) minmax(280px, 0.72fr);
            gap: clamp(26px, 5vw, 72px);
            align-items: center;
            position: relative;
            z-index: 1;
        }

        .hero-copy {
            padding: clamp(28px, 5vw, 52px) 0;
        }

        .hero-copy h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: clamp(3rem, 6vw, 5.4rem);
            font-weight: 300;
            line-height: 0.95;
            letter-spacing: 0;
            max-width: 560px;
        }

        .hero-copy h1 em {
            display: block;
            color: var(--primary);
            font-style: italic;
        }

        .hero-copy p {
            max-width: 520px;
            margin-top: 20px;
            color: var(--muted);
            font-size: 0.95rem;
            line-height: 1.75;
        }

        .hero-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 26px;
        }

        .hero-steps {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-top: 34px;
        }

        .hero-step {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            color: var(--muted);
            font-size: 0.86rem;
            line-height: 1.45;
        }

        .hero-step i {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(139,58,82,0.09);
            color: var(--primary);
            border: 1px solid rgba(139,58,82,0.14);
            flex-shrink: 0;
        }

        .quick-panel {
            display: grid;
            gap: 14px;
            align-content: stretch;
        }

        .mini-stat,
        .mini-action {
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 17px;
            background: var(--soft);
        }

        .mini-stat strong {
            display: block;
            font-family: 'Cormorant Garamond', serif;
            font-size: 2rem;
            line-height: 1;
            color: var(--primary);
        }

        .mini-stat span {
            display: block;
            margin-top: 7px;
            color: var(--muted);
            font-size: 0.8rem;
        }

        .mini-action {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 16px;
            background: rgba(255,255,255,0.96);
        }

        .mini-action p {
            color: var(--muted);
            font-size: 0.88rem;
            line-height: 1.6;
        }

        .section {
            padding: 76px clamp(22px, 5vw, 64px);
        }

        .section-inner {
            width: min(1180px, 100%);
            margin: 0 auto;
        }

        .section-head {
            display: flex;
            align-items: end;
            justify-content: space-between;
            gap: 28px;
            margin-bottom: 28px;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary);
            font-size: 0.74rem;
            font-weight: 600;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .section-head h2,
        .story-copy h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: clamp(2.2rem, 4vw, 3.3rem);
            font-weight: 300;
            line-height: 1.02;
            color: var(--dark);
        }

        .section-head p,
        .story-copy p {
            max-width: 470px;
            color: var(--muted);
            line-height: 1.7;
            font-size: 0.94rem;
        }

        .category-grid,
        .popular-grid,
        .promise-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
        }

        .category-card,
        .service-card,
        .promise-item {
            background: rgba(255,255,255,0.9);
            border: 1px solid var(--border);
            border-radius: 12px;
            transition: transform 0.2s, box-shadow 0.2s, border-color 0.2s;
        }

        .category-card {
            min-height: 156px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            cursor: pointer;
        }

        .category-card:hover,
        .service-card:hover,
        .promise-item:hover {
            transform: translateY(-3px);
            border-color: rgba(139,58,82,0.28);
            box-shadow: 0 18px 45px rgba(30,16,20,0.08);
        }

        .category-icon,
        .promise-icon {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(139,58,82,0.08);
            color: var(--primary);
            margin-bottom: 18px;
        }

        .category-card h3,
        .service-card h3,
        .promise-item h3 {
            color: var(--dark);
            font-size: 1rem;
            font-weight: 600;
            line-height: 1.25;
        }

        .card-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            color: var(--muted);
            font-size: 0.8rem;
            margin-top: 10px;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            width: max-content;
            padding: 4px 9px;
            border-radius: 999px;
            background: rgba(197,161,91,0.18);
            color: #7a5b21;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .story {
            background: #fff;
        }

        .story-grid {
            display: grid;
            grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr);
            gap: clamp(26px, 5vw, 64px);
            align-items: center;
        }

        .story-copy p {
            margin-top: 16px;
        }

        .story-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-top: 28px;
        }

        .story-stat {
            border-left: 1px solid var(--border);
            padding-left: 14px;
        }

        .story-stat strong {
            display: block;
            font-family: 'Cormorant Garamond', serif;
            font-size: 2rem;
            color: var(--primary);
            line-height: 1;
        }

        .story-stat span {
            color: var(--muted);
            font-size: 0.78rem;
        }

        .story-image {
            border-radius: 18px;
            min-height: 430px;
            overflow: hidden;
            border: 1px solid var(--border);
            box-shadow: 0 28px 70px rgba(30,16,20,0.12);
        }

        .story-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .services {
            background: var(--soft);
        }

        .service-card {
            overflow: hidden;
            cursor: pointer;
        }

        .service-img {
            height: 170px;
            background:
                linear-gradient(135deg, rgba(139,58,82,0.18), rgba(197,161,91,0.12)),
                url('https://images.pexels.com/photos/3992874/pexels-photo-3992874.jpeg?w=600&h=400&fit=crop');
            background-size: cover;
            background-position: center;
        }

        .service-info {
            padding: 17px;
            display: grid;
            gap: 8px;
        }

        .service-info p,
        .service-duration,
        .promise-item p,
        .location-details p {
            color: var(--muted);
            font-size: 0.84rem;
            line-height: 1.55;
        }

        .price {
            color: var(--primary);
            font-weight: 700;
            font-size: 1rem;
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
        }

        .gallery-item {
            min-height: 320px;
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid var(--border);
            background: #fff;
        }

        .gallery-item:nth-child(even) {
            transform: translateY(30px);
        }

        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s;
        }

        .gallery-item:hover img {
            transform: scale(1.04);
        }

        .promise-item {
            padding: 22px;
            min-height: 185px;
        }

        .promise-item h3 {
            margin-bottom: 9px;
        }

        .location {
            background: #fff;
        }

        .location-grid {
            display: grid;
            grid-template-columns: minmax(280px, 0.78fr) minmax(0, 1fr);
            gap: 22px;
            align-items: stretch;
        }

        .location-details {
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 24px;
            background: var(--soft);
            display: grid;
            align-content: center;
            gap: 18px;
        }

        .location-details p {
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .location-details i {
            width: 18px;
            color: var(--primary);
            margin-top: 3px;
        }

        .location .btn-main i {
            color: white;
        }

        .map-container {
            min-height: 340px;
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid var(--border);
        }

        .map-container iframe {
            width: 100%;
            height: 100%;
            border: 0;
        }

        footer {
            padding: 28px clamp(22px, 5vw, 64px);
            background: var(--dark);
            color: rgba(255,255,255,0.48);
            font-size: 0.82rem;
        }

        .footer-inner {
            width: min(1180px, 100%);
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
        }

        @media (max-width: 980px) {
            .nav {
                position: sticky;
            }

            .hero {
                padding-top: 0;
                min-height: auto;
            }

            .hero-inner {
                grid-template-columns: 1fr;
                padding: 58px 0;
            }

            .story-grid,
            .location-grid {
                grid-template-columns: 1fr;
            }

            .quick-panel {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }

            .gallery-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 700px) {
            .nav {
                align-items: flex-start;
                flex-direction: column;
            }

            .nav-links {
                width: 100%;
                justify-content: flex-start;
            }

            .nav-links a:not(.btn-main) {
                display: none;
            }

            .hero {
                background:
                    linear-gradient(180deg, rgba(253,246,240,0.96) 0%, rgba(253,246,240,0.9) 62%, rgba(253,246,240,0.74) 100%),
                    url('https://images.pexels.com/photos/3993449/pexels-photo-3993449.jpeg?auto=compress&cs=tinysrgb&w=1000');
                background-size: cover;
                background-position: center;
            }

            .section {
                padding: 38px 22px;
            }

            .hero-inner {
                width: calc(100% - 44px);
                padding: 44px 0;
            }

            .hero-steps,
            .quick-panel,
            .section-head,
            .story-stats {
                grid-template-columns: 1fr;
            }

            .section-head {
                display: grid;
            }

            .story-image {
                min-height: 310px;
            }

            .gallery-grid {
                grid-template-columns: 1fr;
            }

            .gallery-item,
            .gallery-item:nth-child(even) {
                min-height: 280px;
                transform: none;
            }
        }
    </style>
</head>
<body>
<?php
$pcolors = ['rgba(139,58,82,0.22)', 'rgba(197,161,91,0.28)', 'rgba(212,147,159,0.26)'];
for($i = 0; $i < 10; $i++):
    $c = $pcolors[$i % 3];
    $l = rand(2, 98);
    $dur = rand(13, 24);
    $del = rand(0, 12);
    $sz = rand(5, 12);
?>
    <div class="petal" style="left:<?= $l ?>%;background:<?= $c ?>;width:<?= $sz ?>px;height:<?= $sz ?>px;animation-duration:<?= $dur ?>s;animation-delay:<?= $del ?>s;"></div>
<?php endfor; ?>

    <div class="site-shell">
        <nav class="nav">
            <a class="brand-mark" href="#home">
                <div class="brand-name">Janet's<em>Beauty Salon</em></div>
            </a>
            <div class="nav-links">
                <a href="#story">Story</a>
                <a href="#categories">Services</a>
                <a href="#gallery">Gallery</a>
                <a href="#location">Visit</a>
                <a href="auth/login.php" class="btn-main"><i class="fas fa-calendar-check"></i> Login / Book</a>
            </div>
        </nav>

        <main>
            <section id="home" class="hero">
                <div class="hero-inner">
                    <div class="hero-copy">
                        <span class="eyebrow"><i class="fas fa-spa"></i> Baguio City, Philippines</span>
                        <h1>Janet's<em>Beauty Salon</em></h1>
                        <p>Premium hair, makeup, nails, facial, massage, and event beauty services shaped with care, warmth, and detail.</p>
                        <div class="hero-actions">
                            <a href="auth/login.php" class="btn-main"><i class="fas fa-calendar-check"></i> Book appointment</a>
                            <a href="auth/register.php" class="btn-ghost"><i class="fas fa-user-plus"></i> Create account</a>
                        </div>
                        <div class="hero-steps">
                            <div class="hero-step"><i class="fas fa-list"></i><span><?= count($categories) ?> curated service categories</span></div>
                            <div class="hero-step"><i class="fas fa-clock"></i><span>Open daily from 7AM to 10PM</span></div>
                            <div class="hero-step"><i class="fas fa-home"></i><span>Salon and home-service appointments</span></div>
                        </div>
                    </div>

                    <div class="quick-panel">
                        <div class="mini-stat"><strong>20+</strong><span>Years of salon experience</span></div>
                        <div class="mini-stat"><strong>82+</strong><span>Available beauty services</span></div>
                        <div class="mini-action">
                            <p>Abanao-Zandueta-Kayong-Chugum-Otek, Baguio City. Appointments, walk-ins, and event styling are welcome.</p>
                            <a href="#location" class="btn-ghost"><i class="fas fa-location-dot"></i> Visit details</a>
                        </div>
                    </div>
                </div>
            </section>

            <section id="story" class="section story">
                <div class="section-inner story-grid">
                    <div class="story-copy">
                        <span class="eyebrow"><i class="fas fa-heart"></i> Our Story</span>
                        <h2>Quiet luxury, careful hands, and a deeply personal salon experience.</h2>
                        <p>Founded by Janet Arkias, the salon brings together modern beauty techniques and the familiar warmth clients return to. Every appointment is handled with attention to timing, comfort, and the look you want to carry out the door.</p>
                        <div class="story-stats">
                            <div class="story-stat"><strong>15k+</strong><span>Clients served</span></div>
                            <div class="story-stat"><strong>10</strong><span>Beauty experts</span></div>
                            <div class="story-stat"><strong>7</strong><span>Days open</span></div>
                        </div>
                    </div>
                    <div class="story-image">
                        <img src="https://images.pexels.com/photos/3998424/pexels-photo-3998424.jpeg?auto=compress&cs=tinysrgb&w=1000" alt="Salon interior">
                    </div>
                </div>
            </section>

            <section id="categories" class="section">
                <div class="section-inner">
                    <div class="section-head">
                        <div>
                            <span class="eyebrow"><i class="fas fa-wand-magic-sparkles"></i> Service Menu</span>
                            <h2>Beauty services for daily care and special moments.</h2>
                        </div>
                        <p>Browse by category, then sign in to choose your service, preferred date, and available staff.</p>
                    </div>

                    <div class="category-grid">
                        <?php foreach($categories as $category): ?>
                            <a class="category-card" href="auth/login.php">
                                <div>
                                    <div class="category-icon"><i class="fas <?= categoryIcon($category['category_name']); ?>"></i></div>
                                    <h3><?= htmlspecialchars($category['category_name']); ?></h3>
                                </div>
                                <div class="card-meta">
                                    <span><?= (int)$category['service_count']; ?> services</span>
                                    <?php if($category['is_event_type']): ?>
                                        <span class="badge"><i class="fas fa-star"></i> Event</span>
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <section id="services" class="section services">
                <div class="section-inner">
                    <div class="section-head">
                        <div>
                            <span class="eyebrow"><i class="fas fa-gem"></i> Popular Picks</span>
                            <h2>Affordable favorites to begin with.</h2>
                        </div>
                        <a href="auth/login.php" class="btn-main"><i class="fas fa-calendar-check"></i> View all services</a>
                    </div>

                    <div class="popular-grid">
                        <?php foreach($popularServices as $service): ?>
                            <a class="service-card" href="auth/login.php">
                                <div class="service-img"></div>
                                <div class="service-info">
                                    <h3><?= htmlspecialchars($service['serviceName']); ?></h3>
                                    <p><?= htmlspecialchars($service['category_name']); ?></p>
                                    <div class="card-meta">
                                        <span class="price">PHP <?= number_format($service['servicePrice']); ?></span>
                                        <span class="service-duration"><i class="far fa-clock"></i> <?= formatDuration($service['duration']); ?></span>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <section id="gallery" class="section">
                <div class="section-inner">
                    <div class="section-head">
                        <div>
                            <span class="eyebrow"><i class="fas fa-images"></i> Gallery</span>
                            <h2>A glimpse of the salon experience.</h2>
                        </div>
                        <p>Soft finishes, polished details, and a setting made for relaxed appointments.</p>
                    </div>
                    <div class="gallery-grid">
                        <?php foreach($galleryImages as $img): ?>
                            <div class="gallery-item"><img src="<?= htmlspecialchars($img); ?>" alt="Salon gallery image"></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <section class="section services">
                <div class="section-inner">
                    <div class="section-head">
                        <div>
                            <span class="eyebrow"><i class="fas fa-check-circle"></i> Why Clients Return</span>
                            <h2>Practical comforts that make booking easier.</h2>
                        </div>
                    </div>
                    <div class="promise-grid">
                        <div class="promise-item">
                            <div class="promise-icon"><i class="fas fa-home"></i></div>
                            <h3>Home service available</h3>
                            <p>Selected services can be arranged at your home for added comfort.</p>
                        </div>
                        <div class="promise-item">
                            <div class="promise-icon"><i class="fas fa-clock"></i></div>
                            <h3>Flexible hours</h3>
                            <p>Daily operating hours give you more room to book around your schedule.</p>
                        </div>
                        <div class="promise-item">
                            <div class="promise-icon"><i class="fas fa-user-check"></i></div>
                            <h3>Experienced professionals</h3>
                            <p>Salon staff handle appointments with skill, care, and clear service timing.</p>
                        </div>
                        <div class="promise-item">
                            <div class="promise-icon"><i class="fas fa-tag"></i></div>
                            <h3>Accessible pricing</h3>
                            <p>Choose from a wide service menu with transparent starting prices.</p>
                        </div>
                    </div>
                </div>
            </section>

            <section id="location" class="section location">
                <div class="section-inner">
                    <div class="section-head">
                        <div>
                            <span class="eyebrow"><i class="fas fa-location-dot"></i> Visit Us</span>
                            <h2>Find us in Baguio City.</h2>
                        </div>
                    </div>

                    <div class="location-grid">
                        <div class="location-details">
                            <p><i class="fas fa-map-marker-alt"></i> <span>Abanao-Zandueta-Kayong-Chugum-Otek, Baguio City, Philippines 2600</span></p>
                            <p><i class="fas fa-phone-alt"></i> <span>+63 912 345 6789</span></p>
                            <p><i class="far fa-clock"></i> <span>Mon - Sun: 7AM - 10PM</span></p>
                            <a href="auth/login.php" class="btn-main"><i class="fas fa-calendar-check"></i> Book an appointment</a>
                        </div>
                        <div class="map-container">
                            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d956.8049201734657!2d120.59329696962541!3d16.413665699019823!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3391a144a8b992fb%3A0xdbd76993e1f91201!2sHabanyero%20Street%20Burger!5e0!3m2!1sen!2sph!4v1777904987152!5m2!1sen!2sph" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                        </div>
                        <a 
                        href="https://www.google.com/maps/place/Habanyero+Street+Burger/@16.4136657,120.593297,19z/data=!4m6!3m5!1s0x3391a144a8b992fb:0xdbd76993e1f91201!8m2!3d16.4136657!4d120.5939407!16s%2Fg%2F11w81qdsqw?entry=ttu&g_ep=EgoyMDI2MDQyOS4wIKXMDSoASAFQAw%3D%3D" 
                        target="_blank" 
                        class="btn-ghost"
                        style="margin-top:10px; display:inline-flex;">
                        <i class="fas fa-map"></i> Open in Google Maps
                        </a>
                    </div>
                </div>
            </section>
        </main>

        <footer>
            <div class="footer-inner">
                <span>Copyright <?= date('Y'); ?> Janet's Beauty Salon</span>
                <span>Baguio's premium beauty destination</span>
            </div>
        </footer>
    </div>
</body>
</html>
