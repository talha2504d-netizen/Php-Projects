<?php
session_start();

/* =========================================
   IRONPULSE - LUXURY FITNESS WEBSITE
   PHP + MYSQL + BOOTSTRAP 5.3.3
========================================= */

$host = "127.0.0.1";
$port = "3307";
$dbname = "ironpulse";
$dbuser = "root";
$dbpass = "";

/* WHATSAPP CONFIGURATION */
$whatsappNumber = "923363470991";
$whatsappLink = "https://wa.me/" . $whatsappNumber;

$success = "";
$error = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;charset=utf8mb4",
        $dbuser,
        $dbpass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
    $pdo->exec("USE `$dbname`");

    $pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(150) NOT NULL,
        email VARCHAR(150) NOT NULL,
        phone VARCHAR(30) NOT NULL,
        membership VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS contacts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(150) NOT NULL,
        email VARCHAR(150) NOT NULL,
        subject VARCHAR(200),
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if (isset($_POST['book_membership'])) {
            $stmt = $pdo->prepare(
                "INSERT INTO bookings
                (full_name,email,phone,membership)
                VALUES (?,?,?,?)"
            );

            $stmt->execute([
                trim($_POST['full_name']),
                trim($_POST['email']),
                trim($_POST['phone']),
                $_POST['membership']
            ]);

            $success = "Your membership request has been submitted successfully!";
        }

        if (isset($_POST['send_message'])) {
            $stmt = $pdo->prepare(
                "INSERT INTO contacts
                (full_name,email,subject,message)
                VALUES (?,?,?,?)"
            );

            $stmt->execute([
                trim($_POST['contact_name']),
                trim($_POST['contact_email']),
                trim($_POST['subject']),
                trim($_POST['message'])
            ]);

            $success = "Your message has been sent successfully!";
        }
    }

} catch (PDOException $e) {
    $error = "Database Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>IRONPULSE | Fitness & Performance</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700;800;900&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
:root {
    --emerald: #071B19;
    --gold: #C9A96E;
    --dark: #171B1B;
    --dark2: #202625;
    --light: #F4F1E9;
    --muted: #A9B0AA;
    --border: rgba(201,169,110,.22);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    scroll-behavior: smooth;
}

body {
    background: var(--emerald);
    color: var(--light);
    font-family: 'Inter', sans-serif;
    overflow-x: hidden;
}

a { text-decoration: none; }

section { padding: 100px 0; }

.container { max-width: 1200px; }

.gold { color: var(--gold); }

.section-label {
    color: var(--gold);
    letter-spacing: 4px;
    text-transform: uppercase;
    font-size: 11px;
    font-weight: 800;
    display: inline-block;
    margin-bottom: 15px;
}

.section-heading {
    font-family: 'Barlow Condensed', sans-serif;
    font-weight: 800;
    font-size: clamp(38px,5vw,60px);
    text-transform: uppercase;
    line-height: 1;
    margin-bottom: 22px;
}

.section-description {
    color: var(--muted);
    line-height: 1.9;
    font-size: 14px;
}

.btn-gold {
    background: var(--gold);
    color: #111;
    border: 1px solid var(--gold);
    padding: 14px 27px;
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1px;
    border-radius: 3px;
    transition: .3s;
}

.btn-gold:hover {
    background: transparent;
    color: var(--gold);
    border-color: var(--gold);
}

.btn-outline-gold {
    background: transparent;
    color: var(--gold);
    border: 1px solid var(--gold);
    padding: 14px 27px;
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
    border-radius: 3px;
    transition: .3s;
}

.btn-outline-gold:hover {
    background: var(--gold);
    color: #111;
}

/* TOP BAR */
.topbar {
    background: #050F0E;
    padding: 10px;
    text-align: center;
    color: var(--gold);
    font-size: 10px;
    letter-spacing: 2px;
}

/* NAVBAR */
.navbar {
    background: rgba(7,27,25,.97);
    border-bottom: 1px solid var(--border);
    padding: 18px 0;
}

.brand {
    color: var(--light);
    font-family: 'Barlow Condensed',sans-serif;
    font-size: 32px;
    font-weight: 900;
    letter-spacing: 1px;
}

.brand span { color: var(--gold); }
.brand:hover { color: var(--light); }

.navbar-nav .nav-link {
    color: #D4D8D3;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1px;
    margin: 0 8px;
    transition: .3s;
}

.navbar-nav .nav-link:hover { color: var(--gold); }
.navbar-toggler { border: 1px solid var(--gold); }
.navbar-toggler-icon { filter: invert(1); }

/* HERO */
.hero {
    min-height: 690px;
    display: flex;
    align-items: center;
    background:
    linear-gradient(90deg,rgba(3,17,15,.98),rgba(3,17,15,.78),rgba(3,17,15,.22)),
    url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=2000&q=90')
    center/cover;
}

.hero-content { max-width: 700px; }

.hero h1 {
    font-family: 'Barlow Condensed',sans-serif;
    font-size: clamp(58px,8vw,105px);
    font-weight: 900;
    line-height: .9;
    text-transform: uppercase;
}

.hero h1 span { color: var(--gold); }

.hero p {
    max-width: 550px;
    color: #D1D7D1;
    line-height: 1.9;
    margin: 28px 0;
    font-size: 14px;
}

.hero-tag {
    color: var(--gold);
    letter-spacing: 5px;
    font-size: 11px;
    font-weight: 800;
    margin-bottom: 22px;
}

/* STATS */
.stats {
    background: var(--gold);
    padding: 32px 0;
    color: #111;
}

.stat-item {
    text-align: center;
    border-right: 1px solid rgba(0,0,0,.2);
}

.stat-item:last-child { border: 0; }
.stat-item h2 { font-size: 33px; font-weight: 900; }

.stat-item p {
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 2px;
    margin: 0;
}

/* ABOUT */
.about-img {
    width: 100%;
    height: 470px;
    object-fit: cover;
    border: 1px solid var(--border);
}

.about-feature {
    margin: 19px 0;
    font-size: 13px;
    font-weight: 600;
}

.about-feature i {
    color: var(--gold);
    margin-right: 12px;
}

/* GENERAL CARDS */
.dark-section { background: var(--dark); }

.lux-card {
    height: 100%;
    padding: 32px 25px;
    background: linear-gradient(145deg,#202927,#111918);
    border: 1px solid var(--border);
    transition: .35s;
    border-radius: 4px;
}

.lux-card:hover {
    transform: translateY(-8px);
    border-color: var(--gold);
    box-shadow: 0 15px 40px rgba(0,0,0,.25);
}

.lux-icon {
    font-size: 38px;
    color: var(--gold);
    margin-bottom: 24px;
    display: inline-block;
}

.lux-card h3 {
    font-family: 'Barlow Condensed',sans-serif;
    font-size: 26px;
    text-transform: uppercase;
}

.lux-card p {
    color: var(--muted);
    font-size: 13px;
    line-height: 1.8;
    margin-top: 12px;
}

/* FACILITY */
.facility-img {
    width: 100%;
    height: 270px;
    object-fit: cover;
    transition: .4s;
}

.facility-card {
    overflow: hidden;
    border: 1px solid var(--border);
}

.facility-card:hover img { transform: scale(1.06); }

/* TRAINERS */
.trainer-card {
    background: #111A18;
    border: 1px solid var(--border);
    overflow: hidden;
    height: 100%;
}

.trainer-card img {
    width: 100%;
    height: 300px;
    object-fit: cover;
    filter: saturate(.8);
}

.trainer-info { padding: 23px; }

.trainer-info h3 {
    font-family: 'Barlow Condensed',sans-serif;
    font-size: 25px;
}

.trainer-info p {
    color: var(--gold);
    font-size: 10px;
    letter-spacing: 2px;
}

/* PRICING */
.price-card {
    background: #111B19;
    border: 1px solid var(--border);
    padding: 35px 25px;
    height: 100%;
    text-align: center;
    transition: .3s;
}

.price-card:hover,
.price-card.featured {
    border: 1px solid var(--gold);
    box-shadow: 0 15px 40px rgba(0,0,0,.2);
}

.price-card.featured {
    background: linear-gradient(160deg,#1B302B,#101A18);
    transform: translateY(-8px);
}

.price-card h3 {
    font-family: 'Barlow Condensed',sans-serif;
    font-size: 28px;
}

.price {
    font-size: 35px;
    font-weight: 900;
    color: var(--gold);
    margin: 22px 0;
}

.price-card ul {
    list-style: none;
    padding: 0;
    margin-bottom: 25px;
}

.price-card li {
    color: var(--muted);
    padding: 13px 0;
    border-bottom: 1px solid var(--border);
    font-size: 12px;
}

/* TIMETABLE */
.table-responsive { border: 1px solid var(--border); }

.table {
    margin: 0;
    --bs-table-bg: #111B19;
    --bs-table-color: var(--light);
    --bs-table-border-color: var(--border);
}

.table th {
    background: var(--gold);
    color: #111;
    padding: 18px;
    font-size: 11px;
    letter-spacing: 1px;
}

.table td { padding: 17px; font-size: 12px; }

/* FORMS */
.form-box {
    background: #111B19;
    border: 1px solid var(--border);
    padding: 35px;
}

.form-label {
    color: var(--light);
    font-size: 12px;
    font-weight: 600;
}

.form-control,
.form-select {
    background: #202927;
    border: 1px solid #3C4842;
    color: white;
    border-radius: 3px;
    padding: 13px;
    font-size: 13px;
}

.form-control::placeholder { color: #84908A; }

.form-control:focus,
.form-select:focus {
    background: #202927;
    border-color: var(--gold);
    color: white;
    box-shadow: 0 0 0 .2rem rgba(201,169,110,.12);
}

.form-select option {
    background: #171B1B;
    color: white;
}

/* CTA */
.cta {
    background:
    linear-gradient(rgba(7,27,25,.87),rgba(7,27,25,.91)),
    url('https://images.unsplash.com/photo-1517836357463-d25dfeac3438?auto=format&fit=crop&w=1800&q=85')
    center/cover;
    text-align: center;
    border-top: 1px solid var(--border);
    border-bottom: 1px solid var(--border);
}

.cta h2 {
    font-family: 'Barlow Condensed',sans-serif;
    font-size: clamp(42px,6vw,75px);
    font-weight: 900;
    text-transform: uppercase;
}

.cta h2 span { color: var(--gold); }

/* ALERTS */
.custom-alert {
    background: #182D25;
    color: var(--gold);
    border: 1px solid var(--gold);
    padding: 15px;
    text-align: center;
    margin-top: 15px;
}

/* FOOTER */
footer {
    background: #040F0D;
    padding: 75px 0 20px;
    border-top: 1px solid var(--border);
}

.footer-title {
    font-family: 'Barlow Condensed',sans-serif;
    color: var(--gold);
    font-size: 23px;
    margin-bottom: 22px;
}

.footer-text {
    color: var(--muted);
    font-size: 12px;
    line-height: 2;
}

.footer-links {
    list-style: none;
    padding: 0;
}

.footer-links li { margin-bottom: 14px; }

.footer-links a {
    color: var(--muted);
    font-size: 12px;
    transition: .3s;
}

.footer-links a:hover {
    color: var(--gold);
    padding-left: 5px;
}

.social-link {
    width: 39px;
    height: 39px;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    border: 1px solid var(--border);
    color: var(--gold);
    margin-right: 8px;
    transition: .3s;
}

.social-link:hover {
    background: var(--gold);
    color: #111;
}

.copyright {
    border-top: 1px solid var(--border);
    margin-top: 40px;
    padding-top: 22px;
    text-align: center;
    color: #77827C;
    font-size: 11px;
    letter-spacing: 1px;
}

/* WHATSAPP */
.whatsapp {
    position: fixed;
    right: 25px;
    bottom: 25px;
    width: 58px;
    height: 58px;
    background: #25D366;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 30px;
    z-index: 9999;
    box-shadow: 0 5px 25px rgba(37,211,102,.3);
    transition: .3s;
}

.whatsapp:hover {
    transform: scale(1.1);
    color: white;
}

/* RESPONSIVE */
@media(max-width:991px) {
    .navbar-nav { padding-top: 15px; }

    .navbar-nav .nav-link { padding: 12px 0; }

    .price-card.featured { transform: none; }

    section { padding: 75px 0; }
}

@media(max-width:575px) {
    .hero {
        min-height: 580px;
        background-position: 60% center;
    }

    .stat-item { border: none; }

    .about-img { height: 320px; }

    .form-box { padding: 22px; }

    .whatsapp {
        width: 52px;
        height: 52px;
        right: 18px;
        bottom: 18px;
    }
}
</style>
</head>

<body>

<div class="topbar">
    <i class="bi bi-lightning-charge-fill"></i>
    IRONPULSE FITNESS & PERFORMANCE
    <span class="d-none d-md-inline"> | STRENGTH • DISCIPLINE • PERFORMANCE</span>
</div>

<nav class="navbar navbar-expand-lg sticky-top">
<div class="container">

<a class="brand" href="#home">
    <i class="bi bi-heart-pulse-fill gold"></i>
    IRON<span>PULSE</span>
</a>

<button class="navbar-toggler" type="button"
data-bs-toggle="collapse" data-bs-target="#mainNav"
aria-controls="mainNav" aria-expanded="false"
aria-label="Toggle navigation">
    <span class="navbar-toggler-icon"></span>
</button>

<div class="collapse navbar-collapse" id="mainNav">
<ul class="navbar-nav ms-auto align-items-lg-center">
<li class="nav-item"><a class="nav-link" href="#home">HOME</a></li>
<li class="nav-item"><a class="nav-link" href="#about">ABOUT</a></li>
<li class="nav-item"><a class="nav-link" href="#facility">FACILITY</a></li>
<li class="nav-item"><a class="nav-link" href="#programs">PROGRAMS</a></li>
<li class="nav-item"><a class="nav-link" href="#trainers">TRAINERS</a></li>
<li class="nav-item"><a class="nav-link" href="#memberships">MEMBERSHIPS</a></li>
<li class="nav-item"><a class="nav-link" href="#contact">CONTACT</a></li>
<li class="nav-item ms-lg-3 mt-3 mt-lg-0">
<a href="#join" class="btn btn-gold">JOIN NOW</a>
</li>
</ul>
</div>
</div>
</nav>

<div class="container">
<?php if ($success): ?>
<div class="custom-alert">
<i class="bi bi-check-circle-fill"></i>
<?= htmlspecialchars($success) ?>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="custom-alert">
<i class="bi bi-exclamation-triangle-fill"></i>
<?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>
</div>

<section class="hero" id="home">
<div class="container">
<div class="hero-content">
<div class="hero-tag">ELITE FITNESS EXPERIENCE</div>
<h1>FORGE YOUR<br>ULTIMATE <span>SELF.</span></h1>
<p>
Discover a premium fitness experience built around
strength, discipline and performance. Train with purpose.
Push your boundaries. Become your strongest self.
</p>
<a href="#programs" class="btn btn-gold me-2 mb-2">EXPLORE PROGRAMS</a>
<a href="#join" class="btn btn-outline-gold mb-2">BECOME A MEMBER</a>
</div>
</div>
</section>

<div class="stats">
<div class="container">
<div class="row g-4">
<div class="col-6 col-lg-3 stat-item"><h2>24/7</h2><p>FITNESS MINDSET</p></div>
<div class="col-6 col-lg-3 stat-item"><h2>100%</h2><p>DEDICATION</p></div>
<div class="col-6 col-lg-3 stat-item"><h2>4+</h2><p>TRAINING PROGRAMS</p></div>
<div class="col-6 col-lg-3 stat-item"><h2>1 GOAL</h2><p>A BETTER YOU</p></div>
</div>
</div>
</div>

<section id="about">
<div class="container">
<div class="row align-items-center g-5">
<div class="col-lg-6">
<img class="about-img"
src="https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=1000&q=85"
alt="IronPulse fitness facility">
</div>
<div class="col-lg-6">
<span class="section-label">ABOUT IRONPULSE</span>
<h2 class="section-heading">MORE THAN A GYM.<br><span class="gold">A PERFORMANCE CULTURE.</span></h2>
<p class="section-description">
IRONPULSE is built for individuals who demand more
from themselves. Our fitness philosophy combines
strength, discipline, coaching and performance-focused
training to support your fitness journey.
</p>
<div class="about-feature"><i class="bi bi-check-circle-fill"></i>Modern Training Equipment</div>
<div class="about-feature"><i class="bi bi-check-circle-fill"></i>Professional Training Guidance</div>
<div class="about-feature"><i class="bi bi-check-circle-fill"></i>Personalized Fitness Programs</div>
<div class="about-feature"><i class="bi bi-check-circle-fill"></i>Performance-Focused Environment</div>
<a href="#facility" class="btn btn-gold mt-4">DISCOVER OUR FACILITY</a>
</div>
</div>
</div>
</section>

<section class="dark-section" id="programs">
<div class="container">
<div class="text-center mb-5">
<span class="section-label">TRAIN WITH PURPOSE</span>
<h2 class="section-heading">OUR <span class="gold">PROGRAMS</span></h2>
<p class="section-description">Training designed to develop strength and performance.</p>
</div>
<div class="row g-4">
<div class="col-md-6 col-lg-3"><div class="lux-card">
<i class="bi bi-barbell lux-icon"></i><h3>Strength & Conditioning</h3>
<p>Build muscle, increase strength and develop physical power through structured training.</p>
</div></div>
<div class="col-md-6 col-lg-3"><div class="lux-card">
<i class="bi bi-person-arms-up lux-icon"></i><h3>Personal Training</h3>
<p>Focused one-to-one coaching with personalized fitness guidance.</p>
</div></div>
<div class="col-md-6 col-lg-3"><div class="lux-card">
<i class="bi bi-lightning-charge lux-icon"></i><h3>HIIT & Functional</h3>
<p>Improve endurance, mobility and athletic performance with dynamic workouts.</p>
</div></div>
<div class="col-md-6 col-lg-3"><div class="lux-card">
<i class="bi bi-heart-pulse lux-icon"></i><h3>Nutrition & Recovery</h3>
<p>Support your fitness goals with balanced nutrition and recovery guidance.</p>
</div></div>
</div>
</div>
</section>

<section id="facility">
<div class="container">
<div class="text-center mb-5">
<span class="section-label">BUILT FOR PERFORMANCE</span>
<h2 class="section-heading">OUR <span class="gold">FACILITY</span></h2>
</div>
<div class="row g-4">
<div class="col-md-4"><div class="facility-card">
<img class="facility-img" src="https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=800&q=85" alt="Gym equipment">
</div></div>
<div class="col-md-4"><div class="facility-card">
<img class="facility-img" src="https://images.unsplash.com/photo-1583454110551-21f2fa2afe61?auto=format&fit=crop&w=800&q=85" alt="Strength training">
</div></div>
<div class="col-md-4"><div class="facility-card">
<img class="facility-img" src="https://images.unsplash.com/photo-1571902943202-507ec2618e8f?auto=format&fit=crop&w=800&q=85" alt="Fitness facility">
</div></div>
</div>
</div>
</section>

<section class="dark-section" id="trainers">
<div class="container">
<div class="text-center mb-5">
<span class="section-label">EXPERT GUIDANCE</span>
<h2 class="section-heading">MEET OUR <span class="gold">TRAINERS</span></h2>
</div>
<div class="row g-4">
<div class="col-md-6 col-lg-3"><div class="trainer-card">
<img src="https://images.unsplash.com/photo-1567013127542-490d757e51fc?auto=format&fit=crop&w=700&q=85" alt="Strength trainer">
<div class="trainer-info"><h3>Strength Coach</h3><p>STRENGTH & CONDITIONING</p></div>
</div></div>
<div class="col-md-6 col-lg-3"><div class="trainer-card">
<img src="https://images.unsplash.com/photo-1534367610401-9f5ed68180aa?auto=format&fit=crop&w=700&q=85" alt="Personal trainer">
<div class="trainer-info"><h3>Personal Coach</h3><p>PERSONAL TRAINING</p></div>
</div></div>
<div class="col-md-6 col-lg-3"><div class="trainer-card">
<img src="https://images.unsplash.com/photo-1583454110551-21f2fa2afe61?auto=format&fit=crop&w=700&q=85" alt="Fitness coach">
<div class="trainer-info"><h3>Fitness Coach</h3><p>FUNCTIONAL FITNESS</p></div>
</div></div>
<div class="col-md-6 col-lg-3"><div class="trainer-card">
<img src="https://images.unsplash.com/photo-1599058945522-28d584b6f0ff?auto=format&fit=crop&w=700&q=85" alt="Performance trainer">
<div class="trainer-info"><h3>Performance Coach</h3><p>ATHLETIC PERFORMANCE</p></div>
</div></div>
</div>
</div>
</section>

<section id="memberships">
<div class="container">
<div class="text-center mb-5">
<span class="section-label">INVEST IN YOURSELF</span>
<h2 class="section-heading">MEMBERSHIP <span class="gold">PLANS</span></h2>
<p class="section-description">Choose the membership that supports your goals.</p>
</div>
<div class="row g-4">
<div class="col-md-6 col-lg-3"><div class="price-card">
<h3>MONTHLY</h3><div class="price">Rs. 5,000</div>
<ul><li>Gym Access</li><li>Modern Equipment</li><li>General Training</li><li>Locker Facility</li></ul>
<a href="#join" class="btn btn-outline-gold w-100">CHOOSE PLAN</a>
</div></div>
<div class="col-md-6 col-lg-3"><div class="price-card featured">
<span class="section-label">POPULAR CHOICE</span><h3>QUARTERLY</h3><div class="price">Rs. 12,000</div>
<ul><li>Gym Access</li><li>All Equipment</li><li>Training Guidance</li><li>Locker Facility</li></ul>
<a href="#join" class="btn btn-gold w-100">CHOOSE PLAN</a>
</div></div>
<div class="col-md-6 col-lg-3"><div class="price-card">
<h3>YEARLY</h3><div class="price">Rs. 40,000</div>
<ul><li>Full Gym Access</li><li>All Equipment</li><li>Priority Training</li><li>Fitness Guidance</li></ul>
<a href="#join" class="btn btn-outline-gold w-100">CHOOSE PLAN</a>
</div></div>
<div class="col-md-6 col-lg-3"><div class="price-card">
<h3>PERSONAL</h3><div class="price">Custom</div>
<ul><li>One-to-One Coaching</li><li>Personal Workout Plan</li><li>Training Guidance</li><li>Fitness Assessment</li></ul>
<a href="#join" class="btn btn-outline-gold w-100">CHOOSE PLAN</a>
</div></div>
</div>
</div>
</section>

<section class="dark-section" id="timetable">
<div class="container">
<div class="text-center mb-5">
<span class="section-label">PLAN YOUR TRAINING</span>
<h2 class="section-heading">WEEKLY <span class="gold">TIMETABLE</span></h2>
</div>
<div class="table-responsive">
<table class="table table-bordered text-center align-middle">
<thead><tr><th>DAY</th><th>MORNING</th><th>AFTERNOON</th><th>EVENING</th></tr></thead>
<tbody>
<tr><td>Monday</td><td>Strength</td><td>Cardio</td><td>HIIT</td></tr>
<tr><td>Tuesday</td><td>Cardio</td><td>Functional</td><td>Strength</td></tr>
<tr><td>Wednesday</td><td>Strength</td><td>Recovery</td><td>HIIT</td></tr>
<tr><td>Thursday</td><td>Functional</td><td>Cardio</td><td>Strength</td></tr>
<tr><td>Friday</td><td>Strength</td><td>Recovery</td><td>HIIT</td></tr>
<tr><td>Saturday</td><td>Cardio</td><td>Functional</td><td>Open Training</td></tr>
</tbody>
</table>
</div>
</div>
</section>

<section id="join">
<div class="container">
<div class="text-center mb-5">
<span class="section-label">START YOUR JOURNEY</span>
<h2 class="section-heading">JOIN <span class="gold">IRONPULSE</span></h2>
<p class="section-description">Take the first step towards a stronger you.</p>
</div>
<div class="form-box mx-auto" style="max-width:850px">
<form method="POST">
<div class="row g-4">
<div class="col-md-6">
<label class="form-label">Full Name</label>
<input type="text" class="form-control" name="full_name" required placeholder="Enter your name">
</div>
<div class="col-md-6">
<label class="form-label">Email Address</label>
<input type="email" class="form-control" name="email" required placeholder="Enter your email">
</div>
<div class="col-md-6">
<label class="form-label">Phone Number</label>
<input type="tel" class="form-control" name="phone" required placeholder="Enter your phone">
</div>
<div class="col-md-6">
<label class="form-label">Membership Plan</label>
<select class="form-select" name="membership" required>
<option value="">Select membership</option>
<option value="Monthly">Monthly</option>
<option value="Quarterly">Quarterly</option>
<option value="Yearly">Yearly</option>
<option value="Personal Training">Personal Training</option>
</select>
</div>
<div class="col-12">
<button type="submit" name="book_membership" class="btn btn-gold w-100">SUBMIT MEMBERSHIP REQUEST</button>
</div>
</div>
</form>
</div>
</div>
</section>

<section class="cta">
<div class="container">
<span class="section-label">YOUR TIME IS NOW</span>
<h2>STOP WAITING.<br><span>START TRAINING.</span></h2>
<p class="section-description mb-4">Your strongest version starts with one decision.</p>
<a href="#join" class="btn btn-gold">BECOME A MEMBER</a>
</div>
</section>

<section class="dark-section" id="contact">
<div class="container">
<div class="text-center mb-5">
<span class="section-label">WE WOULD LOVE TO HEAR FROM YOU</span>
<h2 class="section-heading">CONTACT <span class="gold">US</span></h2>
</div>
<div class="row g-5 align-items-center">
<div class="col-lg-5">
<h3 class="section-heading" style="font-size:38px">LET'S TALK <span class="gold">FITNESS.</span></h3>
<p class="section-description mb-4">
Have questions about membership, programs or personal
training? Get in touch with our team.
</p>

<p>
<i class="bi bi-telephone gold me-3"></i>
<a href="tel:+923363470991" class="text-light">03363470991</a>
</p>

<p><i class="bi bi-envelope gold me-3"></i> info@ironpulse.com</p>
<p><i class="bi bi-geo-alt gold me-3"></i> Karachi, Pakistan</p>

<p>
<a href="<?= htmlspecialchars($whatsappLink) ?>"
target="_blank" rel="noopener noreferrer"
class="btn btn-outline-gold mt-2">
<i class="bi bi-whatsapp"></i> CHAT ON WHATSAPP
</a>
</p>
</div>

<div class="col-lg-7">
<div class="form-box">
<form method="POST">
<div class="mb-3">
<label class="form-label">Your Name</label>
<input type="text" class="form-control" name="contact_name" required placeholder="Your full name">
</div>
<div class="mb-3">
<label class="form-label">Email Address</label>
<input type="email" class="form-control" name="contact_email" required placeholder="Your email">
</div>
<div class="mb-3">
<label class="form-label">Subject</label>
<input type="text" class="form-control" name="subject" placeholder="Subject">
</div>
<div class="mb-3">
<label class="form-label">Message</label>
<textarea class="form-control" name="message" rows="5" required placeholder="Write your message"></textarea>
</div>
<button type="submit" name="send_message" class="btn btn-gold w-100">SEND MESSAGE</button>
</form>
</div>
</div>
</div>
</div>
</section>

<footer>
<div class="container">
<div class="row g-5">

<div class="col-lg-4">
<a class="brand" href="#home">
<i class="bi bi-heart-pulse-fill gold"></i>
IRON<span>PULSE</span>
</a>
<p class="footer-text mt-3">
A premium fitness and performance experience.
Build strength, develop discipline and unlock your full potential.
</p>
<div class="mt-4">
<a href="#" class="social-link"><i class="bi bi-facebook"></i></a>
<a href="#" class="social-link"><i class="bi bi-instagram"></i></a>
<a href="#" class="social-link"><i class="bi bi-youtube"></i></a>
</div>
</div>

<div class="col-6 col-lg-2">
<h3 class="footer-title">QUICK LINKS</h3>
<ul class="footer-links">
<li><a href="#home">Home</a></li>
<li><a href="#about">About Us</a></li>
<li><a href="#facility">Facility</a></li>
<li><a href="#programs">Programs</a></li>
<li><a href="#trainers">Trainers</a></li>
</ul>
</div>

<div class="col-6 col-lg-2">
<h3 class="footer-title">SERVICES</h3>
<ul class="footer-links">
<li><a href="#programs">Strength Training</a></li>
<li><a href="#programs">Personal Training</a></li>
<li><a href="#programs">HIIT Training</a></li>
<li><a href="#programs">Nutrition</a></li>
<li><a href="#memberships">Memberships</a></li>
</ul>
</div>

<div class="col-lg-4">
<h3 class="footer-title">GET IN TOUCH</h3>
<p class="footer-text">
<i class="bi bi-telephone gold me-2"></i>
<a href="tel:+923363470991" class="footer-text">03363470991</a>
</p>
<p class="footer-text"><i class="bi bi-envelope gold me-2"></i> info@ironpulse.com</p>
<p class="footer-text"><i class="bi bi-geo-alt gold me-2"></i> Karachi, Pakistan</p>

<a href="<?= htmlspecialchars($whatsappLink) ?>"
target="_blank"
rel="noopener noreferrer"
class="btn btn-outline-gold mt-2">
<i class="bi bi-whatsapp"></i> WHATSAPP US
</a>
</div>

</div>

<div class="copyright">
© <?= date('Y') ?> IRONPULSE FITNESS & PERFORMANCE. ALL RIGHTS RESERVED.
</div>
</div>
</footer>

<!-- WHATSAPP FLOATING BUTTON -->
<a href="<?= htmlspecialchars($whatsappLink) ?>"
target="_blank"
rel="noopener noreferrer"
class="whatsapp"
aria-label="Chat on WhatsApp">
<i class="bi bi-whatsapp"></i>
</a>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Smooth navigation and mobile menu close
document.querySelectorAll('.navbar-nav .nav-link').forEach(link => {
    link.addEventListener('click', () => {
        const menu = document.getElementById('mainNav');
        if (menu.classList.contains('show')) {
            bootstrap.Collapse.getOrCreateInstance(menu).hide();
        }
    });
});

// Membership buttons preselect their plans
document.querySelectorAll('.price-card .btn').forEach(button => {
    button.addEventListener('click', () => {
        const heading = button.closest('.price-card').querySelector('h3');
        const plan = heading.textContent.trim();
        const select = document.querySelector('select[name="membership"]');

        if (select) {
            const option = [...select.options].find(o =>
                o.value.toLowerCase() === plan.toLowerCase()
            );
            if (option) select.value = option.value;
        }
    });
});
</script>

</body>
</html>