<?php
session_start();

/* ==========================================
   APPVERSE UI LABS
   PHP + MYSQL + BOOTSTRAP + JQUERY
========================================== */

// DATABASE CONNECTION
$host = "127.0.0.1";
$db = "appverse_db";
$dbuser = "root";
$dbpass = "";
$port = "3307";

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;charset=utf8mb4",
        $dbuser,
        $dbpass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$db`");

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(150) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role VARCHAR(20) DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS templates (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category_id INT NULL,
        title VARCHAR(150) NOT NULL,
        description TEXT,
        image VARCHAR(500),
        price DECIMAL(10,2) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY(category_id) REFERENCES categories(id)
        ON DELETE SET NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS contacts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100),
        email VARCHAR(150),
        subject VARCHAR(200),
        message TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS subscribers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(150) UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS plans (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100),
        price DECIMAL(10,2),
        description TEXT
    )");

    // DEFAULT ADMIN
    $check = $pdo->prepare("SELECT id FROM users WHERE email=?");
    $check->execute(["admin@appverse.com"]);

    if (!$check->fetch()) {
        $stmt = $pdo->prepare(
            "INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)"
        );

        $stmt->execute([
            "Administrator",
            "admin@appverse.com",
            password_hash("Admin@12345", PASSWORD_DEFAULT),
            "admin"
        ]);
    }

    // DEFAULT CATEGORIES
    $defaultCategories = [
        "Finance",
        "Food Delivery",
        "Shopping",
        "Health & Fitness"
    ];

    foreach ($defaultCategories as $category) {
        $check = $pdo->prepare("SELECT id FROM categories WHERE name=?");
        $check->execute([$category]);

        if (!$check->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO categories(name) VALUES(?)");
            $stmt->execute([$category]);
        }
    }

    // DEFAULT PLANS
    if ($pdo->query("SELECT COUNT(*) FROM plans")->fetchColumn() == 0) {
        $stmt = $pdo->prepare(
            "INSERT INTO plans(name,price,description) VALUES(?,?,?)"
        );

        $stmt->execute(["Free", 0, "Explore free UI designs"]);
        $stmt->execute(["Pro", 1500, "Premium UI templates"]);
        $stmt->execute(["Business", 3500, "Complete business solution"]);
    }

} catch (PDOException $e) {
    die("Database Error: " . htmlspecialchars($e->getMessage()));
}


// HELPERS
$message = "";
$error = "";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function adminOnly() {
    return isset($_SESSION["user"]) &&
           $_SESSION["user"]["role"] === "admin";
}

function redirectHome() {
    header("Location: appverse.php");
    exit;
}


// LOGOUT
if (isset($_GET["logout"])) {
    $_SESSION = [];
    session_destroy();
    header("Location: appverse.php");
    exit;
}


// FORM ACTIONS
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    // REGISTER
    if ($action === "register") {

        $name = trim($_POST["name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";

        if (
            !$name ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($password) < 8
        ) {
            $error = "Please enter valid details. Password must be at least 8 characters.";
        } else {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO users(name,email,password) VALUES(?,?,?)"
                );

                $stmt->execute([
                    $name,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT)
                ]);

                $message = "Registration successful! Please login.";

            } catch (PDOException $ex) {
                $error = "Email already exists.";
            }
        }
    }

    // LOGIN
    if ($action === "login") {

        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email=?");
        $stmt->execute([$email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user["password"])) {

            session_regenerate_id(true);

            $_SESSION["user"] = [
                "id" => $user["id"],
                "name" => $user["name"],
                "email" => $user["email"],
                "role" => $user["role"]
            ];

            redirectHome();

        } else {
            $error = "Invalid email or password.";
        }
    }

    // PHP CONTACT FALLBACK
    if ($action === "contact") {

        $name = trim($_POST["name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $subject = trim($_POST["subject"] ?? "");
        $msg = trim($_POST["message"] ?? "");

        if (
            $name &&
            filter_var($email, FILTER_VALIDATE_EMAIL) &&
            $subject &&
            $msg
        ) {
            $stmt = $pdo->prepare(
                "INSERT INTO contacts(name,email,subject,message) VALUES(?,?,?,?)"
            );

            $stmt->execute([$name, $email, $subject, $msg]);

            $message = "Your message has been submitted!";

        } else {
            $error = "Please enter valid contact information.";
        }
    }

    // NEWSLETTER
    if ($action === "subscribe") {

        $email = trim($_POST["email"] ?? "");

        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {

            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO subscribers(email) VALUES(?)"
                );

                $stmt->execute([$email]);

                $message = "Successfully subscribed!";

            } catch (PDOException $ex) {
                $error = "Email already subscribed.";
            }

        } else {
            $error = "Please enter a valid email.";
        }
    }

    // ADD TEMPLATE
    if ($action === "add_template" && adminOnly()) {

        $title = trim($_POST["title"] ?? "");
        $description = trim($_POST["description"] ?? "");
        $image = trim($_POST["image"] ?? "");
        $price = max(0, (float)($_POST["price"] ?? 0));
        $categoryId = (int)($_POST["category_id"] ?? 0);

        if ($title) {

            $stmt = $pdo->prepare(
                "INSERT INTO templates(category_id,title,description,image,price)
                 VALUES(?,?,?,?,?)"
            );

            $stmt->execute([
                $categoryId ?: null,
                $title,
                $description,
                $image,
                $price
            ]);

            $message = "Template added successfully!";

        } else {
            $error = "Template title required.";
        }
    }

    // DELETE TEMPLATE
    if ($action === "delete_template" && adminOnly()) {

        $id = (int)($_POST["id"] ?? 0);

        $stmt = $pdo->prepare("DELETE FROM templates WHERE id=?");
        $stmt->execute([$id]);

        $message = "Template deleted.";
    }

    // ADD CATEGORY
    if ($action === "add_category" && adminOnly()) {

        $name = trim($_POST["name"] ?? "");

        if ($name) {
            $stmt = $pdo->prepare("INSERT INTO categories(name) VALUES(?)");
            $stmt->execute([$name]);

            $message = "Category added!";
        }
    }

    // DELETE CATEGORY
    if ($action === "delete_category" && adminOnly()) {

        $id = (int)($_POST["id"] ?? 0);

        $stmt = $pdo->prepare("DELETE FROM categories WHERE id=?");
        $stmt->execute([$id]);

        $message = "Category deleted.";
    }
}


// FETCH DATA
$categories = $pdo->query(
    "SELECT * FROM categories ORDER BY id ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$templates = $pdo->query(
    "SELECT t.*, c.name AS category_name
     FROM templates t
     LEFT JOIN categories c ON t.category_id=c.id
     ORDER BY t.id DESC"
)->fetchAll(PDO::FETCH_ASSOC);

$plans = $pdo->query(
    "SELECT * FROM plans ORDER BY price ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalTemplates = $pdo->query("SELECT COUNT(*) FROM templates")->fetchColumn();
$totalMessages = $pdo->query("SELECT COUNT(*) FROM contacts")->fetchColumn();
$totalSubscribers = $pdo->query("SELECT COUNT(*) FROM subscribers")->fetchColumn();

$contacts = adminOnly()
    ? $pdo->query("SELECT * FROM contacts ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC)
    : [];

$allUsers = adminOnly()
    ? $pdo->query("SELECT id,name,email,role,created_at FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC)
    : [];


// CATEGORY IMAGES
$categoryImages = [
    "Finance" => [
        "image" => "Pictures/finance.jfif",
        "description" => "Smart financial application designs."
    ],
    "Food Delivery" => [
        "image" => "Pictures/food.jfif",
        "description" => "Modern food ordering app designs."
    ],
    "Shopping" => [
        "image" => "Pictures/shopping.jfif",
        "description" => "Beautiful online shopping experiences."
    ],
    "Health & Fitness" => [
        "image" => "Pictures/download.jfif",
        "description" => "Health and fitness app interfaces."
    ]
];

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>AppVerse UI Labs - Premium App Designs</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>

:root {
    --bg: #090817;
    --card: #151329;
    --card2: #1c1833;
    --cyan: #22d3ee;
    --purple: #8b5cf6;
    --text: #f8fafc;
    --muted: #a7a3b8;
    --border: #302a48;
}

* {
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    background: var(--bg);
    color: var(--text);
    font-family: 'Inter', sans-serif;
    overflow-x: hidden;
}

section {
    padding: 90px 0;
}

a {
    text-decoration: none;
}

.navbar {
    background: rgba(9,8,23,.94);
    backdrop-filter: blur(15px);
    border-bottom: 1px solid rgba(139,92,246,.15);
    padding: 17px 0;
}

.navbar-brand {
    color: white !important;
    font-size: 25px;
    font-weight: 900;
    letter-spacing: 1px;
}

.navbar-brand span {
    color: var(--cyan);
}

.nav-link {
    color: #d8d5e5 !important;
    font-size: 14px;
    font-weight: 600;
    margin: 0 7px;
    transition: .3s;
}

.nav-link:hover {
    color: var(--cyan) !important;
}

.btn-main {
    background: linear-gradient(110deg,var(--purple),#5b42d6);
    border: 0;
    color: white;
    padding: 13px 23px;
    border-radius: 10px;
    font-weight: 700;
    transition: .3s;
}

.btn-main:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 30px #8b5cf655;
    color: white;
}

.btn-outline {
    display: inline-block;
    color: white;
    border: 1px solid var(--cyan);
    border-radius: 10px;
    padding: 12px 22px;
    margin-left: 10px;
    font-weight: 700;
    transition: .3s;
}

.btn-outline:hover {
    background: var(--cyan);
    color: #090817;
}

.hero {
    padding: 105px 0 90px;
    background:
        radial-gradient(circle at 80% 20%,#44277b55,transparent 35%),
        radial-gradient(circle at 10% 80%,#087b9b22,transparent 35%);
}

.tag {
    display: inline-block;
    background: #8b5cf622;
    border: 1px solid #8b5cf655;
    color: var(--cyan);
    padding: 9px 15px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.5px;
}

.hero h1 {
    font-size: clamp(40px,5vw,66px);
    font-weight: 900;
    line-height: 1.12;
    margin-top: 25px;
}

.gradient-text {
    background: linear-gradient(100deg,var(--cyan),#a78bfa);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.hero p {
    color: var(--muted);
    font-size: 16px;
    line-height: 1.9;
    max-width: 540px;
    margin-top: 20px;
}

.hero-image {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 20px;
    perspective: 1000px;
}

.phone {
    width: 205px;
    min-height: 390px;
    background: linear-gradient(150deg,#24203e,#111024);
    border: 5px solid #51456e;
    border-radius: 30px;
    padding: 24px 15px;
    box-shadow: 0 25px 70px #0008;
    transform: rotate(-5deg);
}

.phone:nth-child(2) {
    transform: rotate(5deg) translateY(35px);
}

.phone-top {
    width: 65px;
    height: 6px;
    border-radius: 10px;
    background: #69617d;
    margin: -10px auto 28px;
}

.phone h5 {
    font-size: 16px;
    font-weight: 800;
}

.phone p {
    font-size: 10px;
    margin: 8px 0 20px;
}

.phone-card {
    background: linear-gradient(130deg,#43246d,#087b9b);
    padding: 20px 13px;
    border-radius: 15px;
    margin: 15px 0;
}

.phone-card small {
    font-size: 10px;
}

.phone-card h4 {
    font-weight: 900;
    margin-top: 8px;
}

.phone-line {
    height: 9px;
    background: #37314d;
    border-radius: 20px;
    margin: 18px 0;
}

.section-title {
    font-size: clamp(28px,4vw,40px);
    text-align: center;
    font-weight: 900;
    margin-bottom: 15px;
}

.section-desc {
    color: var(--muted);
    text-align: center;
    max-width: 600px;
    margin: 0 auto 48px;
    line-height: 1.8;
}

.feature-card,
.category-card,
.price-card,
.contact-box,
.admin-panel,
.stat-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 18px;
    transition: .3s;
}

.feature-card {
    padding: 32px;
    height: 100%;
}

.feature-card:hover,
.price-card:hover {
    transform: translateY(-7px);
    border-color: var(--cyan);
    box-shadow: 0 15px 40px #8b5cf622;
}

.feature-icon {
    width: 60px;
    height: 60px;
    border-radius: 15px;
    background: #8b5cf622;
    color: var(--cyan);
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 25px;
    margin-bottom: 22px;
}

.feature-card h4 {
    font-size: 19px;
    font-weight: 800;
    margin-bottom: 14px;
}

.feature-card p {
    color: var(--muted);
    line-height: 1.8;
    margin-bottom: 0;
}

/* CATEGORY IMAGE CARDS */

.category-card {
    overflow: hidden;
    height: 100%;
    text-align: center;
    padding: 0;
}

.category-card:hover {
    transform: translateY(-8px);
    border-color: var(--cyan);
    box-shadow: 0 15px 40px #8b5cf622;
}

.category-card img {
    width: 100%;
    height: 200px;
    object-fit: cover;
    display: block;
}

.category-card-content {
    padding: 20px 12px;
}

.category-card h5 {
    color: white;
    font-size: 16px;
    font-weight: 800;
    margin: 0 0 10px;
}

.category-card p {
    color: var(--muted);
    font-size: 13px;
    margin: 0;
}

/* ==============================
   TEMPLATES GALLERY
============================== */

.template-card {
    background: var(--card);
    border: 1px solid rgba(139, 92, 246, 0.20);
    border-radius: 18px;
    overflow: hidden;
    height: 100%;
    transition: 0.3s ease;
}

.template-card:hover {
    transform: translateY(-8px);
    border-color: var(--cyan);
    box-shadow: 0 12px 35px rgba(34, 211, 238, 0.12);
}

.template-image {
    width: 100%;
    height: 220px;
    object-fit: cover;
    background: #24203c;
}

.template-placeholder {
    height: 220px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #24203c, #151329);
    color: var(--cyan);
    font-size: 55px;
}

.template-content {
    padding: 22px;
}

.template-content h5 {
    color: var(--text);
    font-weight: 700;
    margin-bottom: 10px;
}

.template-content p {
    color: var(--muted);
    font-size: 14px;
    min-height: 45px;
}

.template-price {
    color: var(--cyan);
    font-size: 20px;
    font-weight: 800;
}

.template-filter {
    border: 1px solid var(--purple);
    color: var(--text);
    background: transparent;
    border-radius: 30px;
    padding: 9px 20px;
    margin: 5px;
    transition: 0.3s;
}

.template-filter:hover,
.template-filter.active {
    background: var(--purple);
    color: white;
}

.template-empty {
    color: var(--muted);
    text-align: center;
    padding: 35px;
}

.price-card {
    padding: 35px 28px;
    height: 100%;
}

.price-card h4 {
    font-weight: 800;
}

.price-card h2 {
    font-size: 35px;
    font-weight: 900;
}

.price-card p {
    color: var(--muted);
    margin-top: 18px;
}

.contact-box {
    padding: 35px;
}

.form-control,
.form-select {
    background: #0e0c20 !important;
    border: 1px solid #38304e !important;
    color: white !important;
    padding: 14px;
    border-radius: 10px;
    margin-bottom: 17px;
}

.form-control:focus,
.form-select:focus {
    border-color: var(--cyan) !important;
    box-shadow: 0 0 0 .2rem #22d3ee22 !important;
}

.form-control::placeholder {
    color: #88839b;
}

.admin-panel {
    padding: 30px;
    margin-top: 25px;
}

.admin-panel h4 {
    font-weight: 800;
}

.stat-card {
    padding: 25px;
    text-align: center;
}

.stat-card h3 {
    color: var(--cyan);
    font-size: 32px;
    font-weight: 900;
}

.stat-card p {
    color: var(--muted);
    margin: 0;
}

.admin-table {
    color: white !important;
}

.admin-table th,
.admin-table td {
    background: transparent !important;
    color: white !important;
    border-color: #38304e !important;
    padding: 13px;
}

.modal-content {
    background: #151329;
    color: white;
    border: 1px solid var(--border);
    border-radius: 18px;
}

.modal-header,
.modal-footer {
    border-color: var(--border) !important;
}

.nav-pills .nav-link {
    color: white !important;
    background: #24203c;
    border-radius: 8px;
}

.nav-pills .nav-link.active {
    background: linear-gradient(110deg,var(--purple),#5b42d6);
}

footer {
    background: #070614;
    border-top: 1px solid var(--border);
    padding: 65px 0 25px;
}

footer p,
footer a {
    color: var(--muted);
}

footer a:hover {
    color: var(--cyan);
}

footer h5 {
    font-weight: 800;
    margin-bottom: 20px;
}

@media(max-width:991px) {
    .hero {
        padding: 75px 0;
    }

    .hero-image {
        margin-top: 30px;
    }
}

@media(max-width:576px) {
    section {
        padding: 65px 0;
    }

    .phone {
        width: 160px;
        min-height: 330px;
        padding: 20px 12px;
    }

    .category-card img {
        height: 145px;
    }

    .contact-box {
        padding: 22px;
    }

    .btn-outline {
        margin: 12px 0 0;
    }
}

</style>
</head>

<body>

<!-- NAVBAR -->

<nav class="navbar navbar-expand-lg sticky-top">

<div class="container">

<a class="navbar-brand" href="appverse.php">
APPVERSE<span>.</span>
</a>

<button class="navbar-toggler bg-light" type="button"
data-bs-toggle="collapse" data-bs-target="#navMenu">

<span class="navbar-toggler-icon"></span>

</button>

<div class="collapse navbar-collapse" id="navMenu">

<ul class="navbar-nav ms-auto align-items-lg-center">

<li class="nav-item"><a class="nav-link" href="#home">Home</a></li>
<li class="nav-item"><a class="nav-link" href="#features">Features</a></li>
<li class="nav-item"><a class="nav-link" href="#categories">Categories</a></li>
<li class="nav-item"><a class="nav-link" href="#templates">Templates</a></li>
<li class="nav-item"><a class="nav-link" href="#pricing">Pricing</a></li>
<li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>

<?php if (isset($_SESSION["user"])): ?>

<li class="nav-item">
<a class="nav-link" href="#account">
<i class="fas fa-user-circle"></i>
<?= e($_SESSION["user"]["name"]) ?>
</a>
</li>

<?php if (adminOnly()): ?>
<li class="nav-item"><a class="nav-link" href="#admin">Admin</a></li>
<?php endif; ?>

<li class="nav-item">
<a class="nav-link" href="?logout=1">Logout</a>
</li>

<?php else: ?>

<li class="nav-item ms-lg-3">
<button class="btn btn-main"
data-bs-toggle="modal"
data-bs-target="#loginModal">
Login / Register
</button>
</li>

<?php endif; ?>

</ul>
</div>
</div>
</nav>


<!-- ALERTS -->

<?php if ($message): ?>
<div class="container mt-3">
<div class="alert alert-success"><?= e($message) ?></div>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="container mt-3">
<div class="alert alert-danger"><?= e($error) ?></div>
</div>
<?php endif; ?>


<!-- HERO -->

<div class="hero" id="home">

<div class="container">

<div class="row align-items-center">

<div class="col-lg-6">

<span class="tag">
<i class="fas fa-sparkles"></i>
NEXT GENERATION APP DESIGN
</span>

<h1>
Design Your
<span class="gradient-text">Digital</span>
Experience.
</h1>

<p>
Discover premium mobile app UI kits, modern design systems
and creative templates. Build beautiful digital products
with AppVerse UI Labs.
</p>

<div class="mt-4">

<a href="#categories" class="btn btn-main">
Explore Designs
<i class="fas fa-arrow-right ms-2"></i>
</a>

<a href="#contact" class="btn-outline">Contact Us</a>

</div>

<div class="row mt-5">

<div class="col-4">
<h3 class="fw-bold">50+</h3>
<small class="text-secondary">UI Concepts</small>
</div>

<div class="col-4">
<h3 class="fw-bold">20+</h3>
<small class="text-secondary">Categories</small>
</div>

<div class="col-4">
<h3 class="fw-bold">100%</h3>
<small class="text-secondary">Responsive</small>
</div>

</div>
</div>

<div class="col-lg-6 mt-5 mt-lg-0">

<div class="hero-image">

<div class="phone">
<div class="phone-top"></div>
<h5>Good Morning!</h5>
<p>Welcome to your dashboard</p>

<div class="phone-card">
<small>Total Balance</small>
<h4>$12,450</h4>
</div>

<div class="phone-line"></div>
<div class="phone-line"></div>
<div class="phone-line"></div>
</div>

<div class="phone">
<div class="phone-top"></div>
<h5>Discover</h5>
<p>Explore amazing products</p>

<div class="phone-card">
<i class="fas fa-shopping-bag fa-2x"></i>
<h5 class="mt-2">Premium Store</h5>
</div>

<div class="phone-line"></div>
<div class="phone-line"></div>
<div class="phone-line"></div>
</div>

</div>
</div>

</div>
</div>
</div>


<!-- FEATURES -->

<section id="features">

<div class="container">

<h2 class="section-title">Powerful Design Features</h2>

<p class="section-desc">
Everything you need to create amazing digital experiences.
</p>

<div class="row g-4">

<div class="col-md-4">
<div class="feature-card">
<div class="feature-icon"><i class="fas fa-mobile-screen"></i></div>
<h4>Modern UI Design</h4>
<p>Beautiful mobile app interfaces with clean layouts and modern design systems.</p>
</div>
</div>

<div class="col-md-4">
<div class="feature-card">
<div class="feature-icon"><i class="fas fa-code"></i></div>
<h4>Developer Friendly</h4>
<p>Organized templates and reusable design concepts for developers.</p>
</div>
</div>

<div class="col-md-4">
<div class="feature-card">
<div class="feature-icon"><i class="fas fa-bolt"></i></div>
<h4>Fast Performance</h4>
<p>Responsive pages with smooth interactions and optimized user experience.</p>
</div>
</div>

</div>
</div>
</section>


<!-- CATEGORIES - ONLY ONE SECTION -->

<section id="categories">

<div class="container">

<h2 class="section-title">Explore Categories</h2>

<p class="section-desc">
Discover UI designs for different industries.
</p>

<div class="row g-4">

<?php foreach ($categories as $cat): ?>

<?php
$categoryName = $cat["name"];
$image = $categoryImages[$categoryName]["image"] ?? "";
$description = $categoryImages[$categoryName]["description"]
    ?? "Explore our latest app designs.";
?>

<div class="col-6 col-lg-3">

<div class="category-card">

<?php if ($image): ?>

<img
src="<?= e($image) ?>"
alt="<?= e($categoryName) ?>"
loading="lazy"
onerror="this.style.display='none'"
>

<?php else: ?>

<div style="height:200px;display:flex;align-items:center;justify-content:center;background:#24203c;">
<i class="fas fa-layer-group fa-3x text-info"></i>
</div>

<?php endif; ?>

<div class="category-card-content">
<h5><?= e($categoryName) ?></h5>
<p><?= e($description) ?></p>
</div>

</div>
</div>

<?php endforeach; ?>

</div>
</div>
</section>

<!-- ==============================
     TEMPLATES GALLERY
============================== -->

<section id="templates">

    <div class="container">

        <h2 class="section-title">Explore Our Templates</h2>

        <p class="section-desc">
            Discover premium app designs and ready-to-use UI templates.
        </p>

        <!-- CATEGORY FILTERS -->

        <div class="text-center mb-4">

            <button
                class="template-filter active"
                data-filter="all"
                type="button">
                All Templates
            </button>

            <?php foreach ($categories as $cat): ?>

                <button
                    class="template-filter"
                    data-filter="<?= (int)$cat['id'] ?>"
                    type="button">

                    <?= e($cat['name']) ?>

                </button>

            <?php endforeach; ?>

        </div>


        <!-- TEMPLATE CARDS -->

        <div class="row g-4" id="templateGallery">

            <?php if (!empty($templates)): ?>

                <?php foreach ($templates as $template): ?>

                    <div
                        class="col-sm-6 col-lg-4 template-item"
                        data-category="<?= (int)($template['category_id'] ?? 0) ?>">

                        <div class="template-card">

                            <?php if (!empty($template['image'])): ?>

                                <img
                                    src="<?= e($template['image']) ?>"
                                    alt="<?= e($template['title']) ?>"
                                    class="template-image"
                                    loading="lazy"
                                    onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">

                                <div
                                    class="template-placeholder"
                                    style="display:none;">

                                    <i class="fas fa-layer-group"></i>

                                </div>

                            <?php else: ?>

                                <div class="template-placeholder">

                                    <i class="fas fa-layer-group"></i>

                                </div>

                            <?php endif; ?>


                            <div class="template-content">

                                <span class="badge bg-info text-dark mb-3">
                                    <?= e($template['category_name'] ?? 'General') ?>
                                </span>

                                <h5>
                                    <?= e($template['title']) ?>
                                </h5>

                                <p>
                                    <?= e($template['description'] ?: 'Explore this premium app design template.') ?>
                                </p>

                                <div class="d-flex justify-content-between align-items-center">

                                    <span class="template-price">

                                        <?php if ((float)$template['price'] <= 0): ?>

                                            Free

                                        <?php else: ?>

                                            Rs. <?= number_format((float)$template['price']) ?>

                                        <?php endif; ?>

                                    </span>

                                    <a
                                        href="#contact"
                                        class="btn btn-main btn-sm">

                                        Enquire Now
                                        <i class="fas fa-arrow-right ms-1"></i>

                                    </a>

                                </div>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="col-12">

                    <div class="template-empty">

                        <i class="fas fa-box-open fa-3x mb-3"></i>

                        <h4>No Templates Available</h4>

                        <p>
                            New templates will appear here soon.
                        </p>

                    </div>

                </div>

            <?php endif; ?>

        </div>

        <div
            id="noTemplatesFound"
            class="template-empty"
            style="display:none;">

            No templates found in this category.

        </div>

    </div>

</section>


<!-- PRICING -->

<section id="pricing">

<div class="container">

<h2 class="section-title">Simple Pricing Plans</h2>

<p class="section-desc">
Choose the right plan for your creative journey.
</p>

<div class="row g-4 justify-content-center">

<?php foreach ($plans as $plan): ?>

<div class="col-md-4">

<div class="price-card">

<h4><?= e($plan["name"]) ?></h4>

<h2 class="gradient-text mt-3">
<?= ((float)$plan["price"] == 0)
    ? "Free"
    : "Rs. " . number_format((float)$plan["price"]) ?>
</h2>

<p><?= e($plan["description"]) ?></p>

<hr style="border-color:#49415f">

<p><i class="fas fa-check text-info me-2"></i> Modern UI Designs</p>
<p><i class="fas fa-check text-info me-2"></i> Responsive Experience</p>
<p><i class="fas fa-check text-info me-2"></i> Premium Support Concept</p>

<?php if (isset($_SESSION["user"])): ?>

<a href="#contact" class="btn btn-main w-100">Choose Plan</a>

<?php else: ?>

<button class="btn btn-main w-100"
data-bs-toggle="modal"
data-bs-target="#loginModal">
Get Started
</button>

<?php endif; ?>

</div>
</div>

<?php endforeach; ?>

</div>
</div>
</section>


<!-- CONTACT -->

<section id="contact">

<div class="container">

<h2 class="section-title">Let's Work Together</h2>

<p class="section-desc">
Have a project in mind? Send us a message.
</p>

<div class="row justify-content-center">

<div class="col-lg-7">

<div class="contact-box">

<form id="contactForm">

<input type="text" name="name" class="form-control"
placeholder="Your Name" required maxlength="100">

<input type="email" name="email" class="form-control"
placeholder="Your Email" required maxlength="150">

<input type="text" name="subject" class="form-control"
placeholder="Subject" required maxlength="200">

<textarea name="message" class="form-control"
rows="5" placeholder="Your Message" required></textarea>

<button type="submit" class="btn btn-main w-100" id="contactBtn">
Send Message
<i class="fas fa-paper-plane ms-2"></i>
</button>

<div id="contactResponse" class="mt-3" aria-live="polite"></div>

</form>

</div>
</div>
</div>

</div>
</section>


<!-- NEWSLETTER -->

<section>

<div class="container text-center">

<h2 class="section-title">Stay In The Loop</h2>

<p class="section-desc">
Subscribe to receive our latest updates.
</p>

<form method="POST" class="row justify-content-center">

<input type="hidden" name="action" value="subscribe">

<div class="col-md-5">
<input type="email" name="email" class="form-control"
placeholder="Enter your email address" required>
</div>

<div class="col-md-2">
<button class="btn btn-main w-100" type="submit">Subscribe</button>
</div>

</form>

</div>
</section>


<!-- ACCOUNT -->

<?php if (isset($_SESSION["user"])): ?>

<section id="account">

<div class="container">

<div class="feature-card">

<h2>Welcome, <?= e($_SESSION["user"]["name"]) ?>!</h2>

<p>Your account is active.</p>

<p>Email: <?= e($_SESSION["user"]["email"]) ?></p>

<a href="?logout=1" class="btn btn-main">Logout</a>

</div>

</div>
</section>

<?php endif; ?>


<!-- ADMIN PANEL -->

<?php if (adminOnly()): ?>

<section id="admin">

<div class="container">

<h2 class="section-title">Admin Dashboard</h2>

<p class="section-desc">Manage your AppVerse platform.</p>

<div class="row g-3 mb-4">

<div class="col-6 col-lg-3">
<div class="stat-card">
<h3><?= $totalUsers ?></h3>
<p>Users</p>
</div>
</div>

<div class="col-6 col-lg-3">
<div class="stat-card">
<h3><?= $totalTemplates ?></h3>
<p>Templates</p>
</div>
</div>

<div class="col-6 col-lg-3">
<div class="stat-card">
<h3><?= $totalMessages ?></h3>
<p>Messages</p>
</div>
</div>

<div class="col-6 col-lg-3">
<div class="stat-card">
<h3><?= $totalSubscribers ?></h3>
<p>Subscribers</p>
</div>
</div>

</div>


<!-- ADD TEMPLATE -->

<div class="admin-panel">

<h4 class="mb-4">Add New Template</h4>

<form method="POST">

<input type="hidden" name="action" value="add_template">

<input name="title" class="form-control"
placeholder="Template Title" required>

<textarea name="description" class="form-control"
placeholder="Description" rows="3"></textarea>

<select name="category_id" class="form-control">
<option value="">Select Category</option>

<?php foreach ($categories as $cat): ?>
<option value="<?= $cat["id"] ?>"><?= e($cat["name"]) ?></option>
<?php endforeach; ?>

</select>

<input name="image" type="url" class="form-control"
placeholder="Image URL (optional)">

<input name="price" type="number" min="0" step="0.01"
class="form-control" placeholder="Price">

<button class="btn btn-main" type="submit">Add Template</button>

</form>
</div>


<!-- MANAGE CATEGORIES -->

<div class="admin-panel">

<h4 class="mb-4">Manage Categories</h4>

<form method="POST" class="row g-2">

<input type="hidden" name="action" value="add_category">

<div class="col-md-8">
<input name="name" class="form-control"
placeholder="New category name" required>
</div>

<div class="col-md-4">
<button class="btn btn-main w-100">Add Category</button>
</div>

</form>

<?php foreach ($categories as $cat): ?>

<div class="d-flex justify-content-between align-items-center border-bottom py-3"
style="border-color:#38304e!important">

<span><?= e($cat["name"]) ?></span>

<form method="POST">

<input type="hidden" name="action" value="delete_category">
<input type="hidden" name="id" value="<?= $cat["id"] ?>">

<button class="btn btn-sm btn-danger"
onclick="return confirm('Delete this category?')">
Delete
</button>

</form>
</div>

<?php endforeach; ?>

</div>


<!-- MANAGE TEMPLATES -->

<div class="admin-panel">

<h4 class="mb-4">Manage Templates</h4>

<div class="table-responsive">

<table class="table admin-table">

<thead>
<tr>
<th>ID</th>
<th>Title</th>
<th>Price</th>
<th>Action</th>
</tr>
</thead>

<tbody>

<?php foreach ($templates as $t): ?>

<tr>

<td><?= $t["id"] ?></td>
<td><?= e($t["title"]) ?></td>
<td>Rs. <?= number_format((float)$t["price"],2) ?></td>

<td>

<form method="POST">

<input type="hidden" name="action" value="delete_template">
<input type="hidden" name="id" value="<?= $t["id"] ?>">

<button class="btn btn-sm btn-danger"
onclick="return confirm('Delete this template?')">
Delete
</button>

</form>

</td>
</tr>

<?php endforeach; ?>

</tbody>
</table>
</div>
</div>


<!-- REGISTERED USERS -->

<div class="admin-panel">

<h4 class="mb-4">Registered Users</h4>

<div class="table-responsive">

<table class="table admin-table">

<thead>
<tr>
<th>Name</th>
<th>Email</th>
<th>Role</th>
</tr>
</thead>

<tbody>

<?php foreach ($allUsers as $u): ?>

<tr>
<td><?= e($u["name"]) ?></td>
<td><?= e($u["email"]) ?></td>
<td><?= e($u["role"]) ?></td>
</tr>

<?php endforeach; ?>

</tbody>
</table>
</div>
</div>


<!-- CONTACT MESSAGES -->

<div class="admin-panel">

<h4 class="mb-4">Contact Messages</h4>

<?php foreach ($contacts as $c): ?>

<div class="border-bottom py-3"
style="border-color:#38304e!important">

<h6><?= e($c["name"]) ?> — <?= e($c["email"]) ?></h6>

<p class="text-info"><?= e($c["subject"]) ?></p>

<p><?= nl2br(e($c["message"])) ?></p>

<small class="text-secondary"><?= e($c["created_at"]) ?></small>

</div>

<?php endforeach; ?>

</div>

</div>
</section>

<?php endif; ?>


<!-- LOGIN / REGISTER MODAL -->

<div class="modal fade" id="loginModal" tabindex="-1">

<div class="modal-dialog modal-dialog-centered">

<div class="modal-content">

<div class="modal-header border-secondary">

<h5 class="modal-title">Welcome to AppVerse</h5>

<button type="button" class="btn-close btn-close-white"
data-bs-dismiss="modal"></button>

</div>

<div class="modal-body">

<ul class="nav nav-pills nav-fill mb-4">

<li class="nav-item">
<button class="nav-link active"
data-bs-toggle="pill" data-bs-target="#loginTab">
Login
</button>
</li>

<li class="nav-item">
<button class="nav-link"
data-bs-toggle="pill" data-bs-target="#registerTab">
Register
</button>
</li>

</ul>

<div class="tab-content">

<!-- LOGIN -->

<div class="tab-pane fade show active" id="loginTab">

<form method="POST">

<input type="hidden" name="action" value="login">

<input type="email" name="email" class="form-control"
placeholder="Email Address" required>

<input type="password" name="password" class="form-control"
placeholder="Password" required>

<button class="btn btn-main w-100">Login Now</button>

</form>
</div>


<!-- REGISTER -->

<div class="tab-pane fade" id="registerTab">

<form method="POST">

<input type="hidden" name="action" value="register">

<input name="name" class="form-control"
placeholder="Full Name" required>

<input type="email" name="email" class="form-control"
placeholder="Email Address" required>

<input type="password" name="password" class="form-control"
placeholder="Password (minimum 8 characters)"
minlength="8" required>

<button class="btn btn-main w-100">Create Account</button>

</form>
</div>

</div>
</div>
</div>
</div>
</div>


<!-- FOOTER -->

<footer>

<div class="container">

<div class="row g-4">

<div class="col-lg-5">

<h3 class="fw-bold">
APPVERSE<span style="color:#22d3ee">.</span>
</h3>

<p class="mt-3">
Creating beautiful digital experiences with modern
mobile application designs and premium UI concepts.
</p>

</div>

<div class="col-lg-3">

<h5>Quick Links</h5>

<p><a href="#home">Home</a></p>
<p><a href="#features">Features</a></p>
<p><a href="#categories">Categories</a></p>
<p><a href="#pricing">Pricing</a></p>

</div>

<div class="col-lg-4">

<h5>Follow Us</h5>

<p><i class="fab fa-instagram me-2"></i> Instagram</p>
<p><i class="fab fa-github me-2"></i> GitHub</p>
<p><i class="fab fa-linkedin me-2"></i> LinkedIn</p>

</div>

</div>

<hr style="border-color:#28233e">

<p class="text-center mb-0">
© <?= date("Y") ?> AppVerse UI Labs. All Rights Reserved.
</p>

</div>
</footer>


<!-- JAVASCRIPT -->

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

$(document).ready(function() {

    // SMOOTH SCROLLING
    $('a[href^="#"]').on("click", function(e) {

        const target = $(this.getAttribute("href"));

        if (target.length) {
            e.preventDefault();

            $("html, body").animate({
                scrollTop: target.offset().top - 75
            }, 500);
        }
    });


    // CONTACT FORM - NODE.JS API
    $("#contactForm").on("submit", async function(e) {

        e.preventDefault();

        const form = this;
        const button = $("#contactBtn");
        const response = $("#contactResponse");

        const formData = {
            name: form.elements["name"].value.trim(),
            email: form.elements["email"].value.trim(),
            subject: form.elements["subject"].value.trim(),
            message: form.elements["message"].value.trim()
        };

        if (
            !formData.name ||
            !formData.email ||
            !formData.subject ||
            !formData.message
        ) {
            response.html(
                '<div class="alert alert-danger">Please fill in all fields.</div>'
            );
            return;
        }

        button.prop("disabled", true).html("Sending...");
        response.empty();

        try {

            const result = await fetch(
                "http://localhost:3000/api/contact",
                {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify(formData)
                }
            );

            const data = await result.json();

            if (!result.ok || !data.success) {
                throw new Error(data.message || "Message could not be sent.");
            }

            response.html(
                '<div class="alert alert-success">' +
                data.message +
                '</div>'
            );

            form.reset();

        } catch (error) {

            console.error("Contact Form Error:", error);

            response.html(
                '<div class="alert alert-danger">' +
                $("<div>").text(error.message).html() +
                '</div>'
            );

        } finally {

            button.prop("disabled", false).html(
                'Send Message <i class="fas fa-paper-plane ms-2"></i>'
            );

        }

    });

});

</script>

<script>

/* ==============================
   TEMPLATE CATEGORY FILTER
============================== */

$(document).ready(function () {

    $('.template-filter').on('click', function () {

        let selectedCategory = String($(this).data('filter'));

        $('.template-filter').removeClass('active');

        $(this).addClass('active');

        let visibleCount = 0;

        $('.template-item').each(function () {

            let templateCategory = String($(this).data('category'));

            if (
                selectedCategory === 'all' ||
                selectedCategory === templateCategory
            ) {

                $(this).fadeIn(200);

                visibleCount++;

            } else {

                $(this).hide();

            }

        });

        if (visibleCount === 0) {

            $('#noTemplatesFound').show();

        } else {

            $('#noTemplatesFound').hide();

        }

    });

});

</script>

</body>
</html>