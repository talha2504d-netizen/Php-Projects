<?php
session_start();

/* ============================================
   VELOCITY MOTORS
   COMPLETE SINGLE FILE PHP + MYSQL PROJECT
   FRONTEND + BACKEND + ADMIN PANEL
============================================ */

$host = "127.0.0.1";
$port = "3307";
$dbName = "velocity_motors";
$dbUser = "root";
$dbPass = "";

$adminUsername = "admin";
$adminPassword = "Velocity@123";

$error = "";
$success = "";
$page = $_GET['page'] ?? 'home';

/* ============================================
   DATABASE CONNECTION & AUTO SETUP
============================================ */

try {
    $server = new PDO(
        "mysql:host=$host;port=$port;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $server->exec(
        "CREATE DATABASE IF NOT EXISTS `$dbName`
         CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    );

    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

    /* CREATE TABLES */

    $pdo->exec("CREATE TABLE IF NOT EXISTS cars (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        category VARCHAR(100) NOT NULL,
        price DECIMAL(12,2) NOT NULL,
        image TEXT,
        description TEXT,
        status VARCHAR(30) DEFAULT 'Available',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_name VARCHAR(150) NOT NULL,
        email VARCHAR(150) NOT NULL,
        phone VARCHAR(30) NOT NULL,
        car_id INT,
        pickup_date DATE NOT NULL,
        return_date DATE NOT NULL,
        message TEXT,
        status VARCHAR(30) DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE SET NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS contacts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        email VARCHAR(150) NOT NULL,
        subject VARCHAR(200),
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL
    )");

    /* DEFAULT ADMIN */

    $checkAdmin = $pdo->prepare(
        "SELECT id FROM admins WHERE username = ?"
    );
    $checkAdmin->execute([$adminUsername]);

    if (!$checkAdmin->fetch()) {
        $stmt = $pdo->prepare(
            "INSERT INTO admins (username,password) VALUES (?,?)"
        );
        $stmt->execute([
            $adminUsername,
            password_hash($adminPassword, PASSWORD_DEFAULT)
        ]);
    }

    /* DEFAULT CARS */

    $count = $pdo->query("SELECT COUNT(*) FROM cars")->fetchColumn();

    if ($count == 0) {
        $cars = [
            [
                "Lamborghini Huracan",
                "Super Cars & Exotics",
                85000,
                "https://images.unsplash.com/photo-1511919884226-fd3cad34687c?w=900",
                "Experience the ultimate Italian supercar."
            ],
            [
                "Mercedes Benz S-Class",
                "Luxury Sedans",
                45000,
                "https://images.unsplash.com/photo-1618843479313-40f8afb4b4d8?w=900",
                "Elegant luxury and executive comfort."
            ],
            [
                "Range Rover Vogue",
                "Prestige SUV Fleet",
                55000,
                "https://images.unsplash.com/photo-1519641471654-76ce0107ad1b?w=900",
                "Premium SUV with exceptional comfort."
            ],
            [
                "Porsche 911",
                "Super Cars & Exotics",
                95000,
                "https://images.unsplash.com/photo-1503376780353-7e6692767b70?w=900",
                "Iconic Porsche performance and design."
            ],
            [
                "BMW 7 Series",
                "Luxury Sedans",
                40000,
                "https://images.unsplash.com/photo-1555215695-3004980ad54e?w=900",
                "Sophisticated executive driving experience."
            ],
            [
                "Audi Q8",
                "Prestige SUV Fleet",
                50000,
                "https://images.unsplash.com/photo-1606664515524-ed2f786a0bd6?w=900",
                "Modern luxury SUV with premium styling."
            ]
        ];

        $insertCar = $pdo->prepare(
            "INSERT INTO cars
            (name,category,price,image,description)
            VALUES (?,?,?,?,?)"
        );

        foreach ($cars as $car) {
            $insertCar->execute($car);
        }
    }

} catch (PDOException $e) {
    die(
        "<div style='background:#111;color:white;padding:30px;font-family:Arial'>
        <h2 style='color:#e10600'>Velocity Motors Database Error</h2>
        <p>" . htmlspecialchars($e->getMessage()) . "</p>
        <p>Check MySQL service, port and database credentials.</p>
        </div>"
    );
}

/* ============================================
   HELPER FUNCTIONS
============================================ */

function clean($value) {
    return htmlspecialchars(
        trim((string)$value),
        ENT_QUOTES,
        'UTF-8'
    );
}

function go($url) {
    header("Location: $url");
    exit;
}

function adminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

/* ============================================
   CSRF SECURITY
============================================ */

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function verifyToken() {
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request. Please refresh the page.");
    }
}

/* ============================================
   BACKEND ACTIONS
============================================ */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    verifyToken();

    /* ADMIN LOGIN */

    if ($action === 'admin_login') {

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare(
            "SELECT * FROM admins WHERE username = ?"
        );
        $stmt->execute([$username]);

        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {

            session_regenerate_id(true);

            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];

            go("?page=admin");

        } else {
            $error = "Invalid admin username or password.";
        }
    }

    /* CUSTOMER BOOKING */

    if ($action === 'booking') {

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $carId = (int)($_POST['car_id'] ?? 0);
        $pickup = $_POST['pickup_date'] ?? '';
        $return = $_POST['return_date'] ?? '';
        $message = trim($_POST['message'] ?? '');

        $carCheck = $pdo->prepare(
            "SELECT id FROM cars WHERE id = ? AND status = 'Available'"
        );
        $carCheck->execute([$carId]);

        if (
            $name === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            $phone === '' ||
            !$carCheck->fetch() ||
            !$pickup ||
            !$return ||
            $pickup < date('Y-m-d') ||
            $return < $pickup
        ) {
            $error = "Please enter valid booking information.";
            $page = 'booking';
        } else {

            $stmt = $pdo->prepare(
                "INSERT INTO bookings
                (customer_name,email,phone,car_id,pickup_date,return_date,message)
                VALUES (?,?,?,?,?,?,?)"
            );

            $stmt->execute([
                $name,
                $email,
                $phone,
                $carId,
                $pickup,
                $return,
                $message
            ]);

            $success = "Your booking request has been submitted successfully!";
            $page = 'booking';
        }
    }

    /* CONTACT FORM */

    if ($action === 'contact') {

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (
            $name === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            $message === ''
        ) {
            $error = "Please fill in all required contact fields.";
            $page = 'contact';
        } else {

            $stmt = $pdo->prepare(
                "INSERT INTO contacts (name,email,subject,message)
                VALUES (?,?,?,?)"
            );

            $stmt->execute([$name,$email,$subject,$message]);

            $success = "Thank you! Your message has been received.";
            $page = 'contact';
        }
    }

    /* ADMIN ACTIONS */

    if (
        in_array($action, [
            'add_car',
            'delete_car',
            'update_booking',
            'delete_booking'
        ]) && !adminLoggedIn()
    ) {
        go("?page=admin");
    }

    /* ADD CAR */

    if ($action === 'add_car' && adminLoggedIn()) {

        $name = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $image = trim($_POST['image'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (
            $name !== '' &&
            $category !== '' &&
            $price > 0 &&
            filter_var($image, FILTER_VALIDATE_URL)
        ) {
            $stmt = $pdo->prepare(
                "INSERT INTO cars
                (name,category,price,image,description)
                VALUES (?,?,?,?,?)"
            );

            $stmt->execute([
                $name,
                $category,
                $price,
                $image,
                $description
            ]);

            $success = "Car added successfully!";
        } else {
            $error = "Enter valid car information and image URL.";
        }

        $page = 'admin';
    }

    /* DELETE CAR */

    if ($action === 'delete_car' && adminLoggedIn()) {

        $id = (int)$_POST['id'];

        $stmt = $pdo->prepare("DELETE FROM cars WHERE id = ?");
        $stmt->execute([$id]);

        $success = "Car deleted successfully!";
        $page = 'admin';
    }

    /* UPDATE BOOKING STATUS */

    if ($action === 'update_booking' && adminLoggedIn()) {

        $id = (int)$_POST['id'];
        $status = $_POST['status'] ?? 'Pending';

        if (in_array($status, ['Pending','Approved','Rejected','Completed'])) {

            $stmt = $pdo->prepare(
                "UPDATE bookings SET status = ? WHERE id = ?"
            );

            $stmt->execute([$status,$id]);

            $success = "Booking status updated!";
        }

        $page = 'admin';
    }

    /* DELETE BOOKING */

    if ($action === 'delete_booking' && adminLoggedIn()) {

        $stmt = $pdo->prepare(
            "DELETE FROM bookings WHERE id = ?"
        );

        $stmt->execute([(int)$_POST['id']]);

        $success = "Booking deleted!";
        $page = 'admin';
    }
}

/* ============================================
   LOGOUT
============================================ */

if (isset($_GET['logout'])) {

    $_SESSION = [];
    session_destroy();

    go("?page=admin");
}

/* ============================================
   FETCH DATA
============================================ */

$cars = $pdo->query(
    "SELECT * FROM cars ORDER BY id DESC"
)->fetchAll();

$totalCars = $pdo->query(
    "SELECT COUNT(*) FROM cars"
)->fetchColumn();

$totalBookings = $pdo->query(
    "SELECT COUNT(*) FROM bookings"
)->fetchColumn();

$totalCustomers = $pdo->query(
    "SELECT COUNT(DISTINCT email) FROM bookings"
)->fetchColumn();

$pendingBookings = $pdo->query(
    "SELECT COUNT(*) FROM bookings WHERE status='Pending'"
)->fetchColumn();

$bookings = $pdo->query(
    "SELECT bookings.*, cars.name AS car_name
     FROM bookings
     LEFT JOIN cars ON bookings.car_id=cars.id
     ORDER BY bookings.id DESC"
)->fetchAll();

$contacts = $pdo->query(
    "SELECT * FROM contacts ORDER BY id DESC"
)->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Velocity Motors | Luxury Automotive Experience</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

/* ============================================
   GLOBAL DESIGN
============================================ */

:root {
    --black:#090909;
    --dark:#111111;
    --card:#181818;
    --red:#e10600;
    --silver:#bfc3c9;
    --white:#ffffff;
}

* {
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body {
    background:var(--black);
    color:white;
    font-family:Arial, sans-serif;
}

a {
    text-decoration:none;
}

.btn-red {
    background:var(--red);
    border:1px solid var(--red);
    color:white;
    padding:12px 25px;
    font-weight:bold;
    border-radius:5px;
    transition:.3s;
}

.btn-red:hover {
    background:#b80000;
    border-color:#b80000;
    color:white;
    transform:translateY(-2px);
}

.btn-outline-red {
    border:1px solid var(--red);
    color:white;
    padding:11px 23px;
    border-radius:5px;
}

.btn-outline-red:hover {
    background:var(--red);
    color:white;
}

/* ============================================
   TOP BAR
============================================ */

.topbar {
    background:#1a1a1a;
    color:#ccc;
    text-align:center;
    font-size:11px;
    padding:9px;
    letter-spacing:1px;
    border-bottom:1px solid #333;
}

/* ============================================
   NAVIGATION
============================================ */

.navbar {
    background:#101010;
    padding:15px 0;
    border-bottom:1px solid #333;
}

.brand {
    font-size:25px;
    font-weight:900;
    color:white;
    letter-spacing:2px;
    line-height:1;
}

.brand span {
    display:block;
    color:var(--red);
    font-size:12px;
    letter-spacing:8px;
    text-align:center;
    margin-top:5px;
}

.navbar .nav-link {
    color:#ddd;
    font-size:12px;
    margin:0 6px;
    text-transform:uppercase;
    transition:.3s;
}

.navbar .nav-link:hover {
    color:var(--red);
}

/* ============================================
   HERO
============================================ */

.hero {
    min-height:550px;
    display:flex;
    align-items:center;
    background:
    linear-gradient(90deg,rgba(0,0,0,.96) 0%,rgba(0,0,0,.75) 45%,rgba(0,0,0,.1) 100%),
    url('https://images.unsplash.com/photo-1503376780353-7e6692767b70?w=1800') center/cover;
    border-bottom:3px solid var(--red);
}

.hero-content {
    padding:80px 0;
}

.hero-label {
    color:var(--red);
    letter-spacing:3px;
    font-size:12px;
    font-weight:bold;
}

.hero h1 {
    font-size:clamp(40px,6vw,72px);
    font-weight:900;
    line-height:1.02;
    margin:20px 0;
}

.hero h1 span {
    color:var(--red);
}

.hero p {
    color:#ccc;
    font-size:17px;
    max-width:480px;
    line-height:1.8;
}

/* ============================================
   GENERAL SECTIONS
============================================ */

.section {
    padding:75px 0;
}

.section-title {
    font-size:30px;
    font-weight:900;
    border-left:5px solid var(--red);
    padding-left:15px;
    margin-bottom:35px;
}

.section-subtitle {
    color:#999;
    margin-top:-20px;
    margin-bottom:35px;
}

.dark-section {
    background:#111;
}

.category-card {
    background:linear-gradient(145deg,#202020,#101010);
    border:1px solid #383838;
    border-radius:10px;
    padding:35px 15px;
    text-align:center;
    height:100%;
    transition:.3s;
}

.category-card:hover {
    border-color:var(--red);
    transform:translateY(-7px);
    box-shadow:0 10px 30px rgba(225,6,0,.12);
}

.category-card i {
    color:var(--red);
    font-size:40px;
    margin-bottom:20px;
}

.category-card h5 {
    font-size:15px;
    font-weight:bold;
}

/* ============================================
   CAR CARDS
============================================ */

.car-card {
    background:var(--card);
    border:1px solid #333;
    border-radius:10px;
    overflow:hidden;
    height:100%;
    transition:.3s;
}

.car-card:hover {
    border-color:var(--red);
    transform:translateY(-5px);
}

.car-card img {
    width:100%;
    height:220px;
    object-fit:cover;
}

.car-info {
    padding:22px;
}

.car-info h4 {
    font-size:19px;
    font-weight:bold;
}

.car-category {
    color:var(--silver);
    font-size:12px;
}

.car-price {
    color:var(--red);
    font-size:21px;
    font-weight:bold;
    margin:15px 0;
}

/* ============================================
   SHOWROOM
============================================ */

.showroom {
    background:
    linear-gradient(rgba(0,0,0,.78),rgba(0,0,0,.88)),
    url('https://images.unsplash.com/photo-1492144534655-ae79c964c9d7?w=1600') center/cover;
    padding:100px 20px;
    text-align:center;
}

.showroom h2 {
    font-size:42px;
    font-weight:900;
}

/* ============================================
   FORMS
============================================ */

.form-control,
.form-select {
    background:#171717;
    color:white;
    border:1px solid #444;
    padding:13px;
}

.form-control:focus,
.form-select:focus {
    background:#202020;
    color:white;
    border-color:var(--red);
    box-shadow:0 0 0 .2rem rgba(225,6,0,.15);
}

.form-control::placeholder {
    color:#888;
}

.form-select option {
    background:#171717;
    color:white;
}

.form-label {
    color:#ddd;
    font-size:13px;
}

/* ============================================
   BOOKING AND CONTACT
============================================ */

.form-box {
    background:#161616;
    border:1px solid #333;
    padding:35px;
    border-radius:12px;
}

/* ============================================
   FOOTER
============================================ */

footer {
    background:#111;
    border-top:1px solid #333;
    padding:55px 0 20px;
}

footer h3 {
    font-weight:900;
    letter-spacing:3px;
}

footer h3 span {
    color:var(--red);
}

footer p,
footer a {
    color:#999;
    font-size:14px;
}

footer a:hover {
    color:var(--red);
}

.footer-bottom {
    border-top:1px solid #333;
    margin-top:35px;
    padding-top:20px;
    text-align:center;
    color:#777;
}

/* ============================================
   ADMIN PANEL
============================================ */

.admin-sidebar {
    background:#141414;
    border:1px solid #333;
    border-radius:10px;
    padding:25px;
}

.admin-sidebar a {
    display:block;
    color:#ddd;
    padding:12px;
    border-bottom:1px solid #292929;
}

.admin-sidebar a:hover {
    color:var(--red);
}

.admin-card {
    background:#191919;
    border:1px solid #333;
    padding:25px;
    border-radius:10px;
}

.admin-card h2 {
    color:var(--red);
    font-weight:900;
}

.admin-table {
    color:white;
    vertical-align:middle;
}

.admin-table th {
    color:var(--red);
}

.admin-table td {
    color:#ddd;
}

.table-dark {
    --bs-table-bg:#171717;
}

.login-box {
    max-width:450px;
    margin:80px auto;
    background:#181818;
    padding:40px;
    border:1px solid #444;
    border-radius:12px;
}

/* ============================================
   RESPONSIVE
============================================ */

@media(max-width:768px) {

    .hero {
        background-position:center;
        min-height:500px;
    }

    .hero h1 {
        font-size:43px;
    }

    .section {
        padding:50px 0;
    }

    .section-title {
        font-size:24px;
    }

    .showroom h2 {
        font-size:30px;
    }

    .form-box {
        padding:22px;
    }

    .admin-table {
        min-width:750px;
    }

}

</style>
</head>

<body>

<?php if ($page !== 'admin'): ?>

<!-- TOP BAR -->

<div class="topbar">
    <i class="fa-solid fa-flag-checkered"></i>
    PRE-LAUNCH RESERVATIONS OPENING
    &nbsp; • &nbsp; EXOTIC & LUXURY FLEET
    &nbsp; • &nbsp; NATIONWIDE DELIVERY
    &nbsp; • &nbsp; 24/7 CONCIERGE
</div>

<!-- NAVBAR -->

<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
<div class="container">

<a class="navbar-brand brand" href="?page=home">
    VELOCITY
    <span>MOTORS</span>
</a>

<button class="navbar-toggler" type="button"
data-bs-toggle="collapse" data-bs-target="#navMenu">
    <span class="navbar-toggler-icon"></span>
</button>

<div class="collapse navbar-collapse" id="navMenu">

<ul class="navbar-nav ms-auto align-items-lg-center">

<li class="nav-item">
<a class="nav-link" href="?page=home">Home</a>
</li>

<li class="nav-item">
<a class="nav-link" href="?page=fleet">Our Fleet</a>
</li>

<li class="nav-item">
<a class="nav-link" href="?page=showroom">Showroom</a>
</li>

<li class="nav-item">
<a class="nav-link" href="?page=rentals">Exotic Rentals</a>
</li>

<li class="nav-item">
<a class="nav-link" href="?page=chauffeur">Chauffeur</a>
</li>

<li class="nav-item">
<a class="nav-link" href="?page=membership">VIP Membership</a>
</li>

<li class="nav-item">
<a class="nav-link" href="?page=contact">Contact</a>
</li>

<li class="nav-item ms-lg-3 mt-3 mt-lg-0">
<a href="?page=booking" class="btn btn-red">
BOOK A DRIVE
</a>
</li>

</ul>
</div>
</div>
</nav>

<?php endif; ?>

<?php if ($success): ?>
<div class="container mt-3">
<div class="alert alert-success">
<?= clean($success) ?>
</div>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="container mt-3">
<div class="alert alert-danger">
<?= clean($error) ?>
</div>
</div>
<?php endif; ?>

<?php if ($page === 'home'): ?>

<!-- ============================================
     HOMEPAGE
============================================ -->

<section class="hero">
<div class="container hero-content">

<div class="col-lg-7">

<div class="hero-label">
WELCOME TO VELOCITY MOTORS
</div>

<h1>
EXPERIENCE<br>
PURE <span>VELOCITY</span>
</h1>

<p>
Elite Exotic Car Rentals & Prestigious Luxury Auto Showroom.
Discover exceptional vehicles and enjoy an unforgettable
driving experience.
</p>

<a href="?page=fleet" class="btn btn-red mt-3">
PREVIEW FLEET
</a>

<a href="?page=showroom" class="btn btn-outline-red mt-3 ms-2">
SHOWROOM TOUR
</a>

</div>
</div>
</section>

<!-- CATEGORIES -->

<section class="section">
<div class="container">

<h2 class="section-title">EXPLORE OUR CATEGORIES</h2>

<div class="row g-4">

<div class="col-md-3">
<div class="category-card">
<i class="fa-solid fa-gauge-high"></i>
<h5>SUPER CARS & EXOTICS</h5>
<p class="text-secondary small">Experience extraordinary performance.</p>
<a href="?page=fleet" class="btn btn-outline-red btn-sm">Explore</a>
</div>
</div>

<div class="col-md-3">
<div class="category-card">
<i class="fa-solid fa-car"></i>
<h5>LUXURY SEDANS</h5>
<p class="text-secondary small">Comfort and elegance.</p>
<a href="?page=fleet" class="btn btn-outline-red btn-sm">Explore</a>
</div>
</div>

<div class="col-md-3">
<div class="category-card">
<i class="fa-solid fa-truck-monster"></i>
<h5>PRESTIGE SUV FLEET</h5>
<p class="text-secondary small">Power meets sophistication.</p>
<a href="?page=fleet" class="btn btn-outline-red btn-sm">Explore</a>
</div>
</div>

<div class="col-md-3">
<div class="category-card">
<i class="fa-solid fa-user-tie"></i>
<h5>CHAUFFEUR SERVICE</h5>
<p class="text-secondary small">Travel with professional comfort.</p>
<a href="?page=chauffeur" class="btn btn-outline-red btn-sm">Explore</a>
</div>
</div>

</div>
</div>
</section>

<!-- FEATURED CARS -->

<section class="section dark-section">
<div class="container">

<h2 class="section-title">FEATURED LUXURY FLEET</h2>

<p class="section-subtitle">
Explore our exclusive collection of premium vehicles.
</p>

<div class="row g-4">

<?php foreach (array_slice($cars,0,3) as $car): ?>

<div class="col-md-4">

<div class="car-card">

<img src="<?= clean($car['image']) ?>"
alt="<?= clean($car['name']) ?>"
loading="lazy">

<div class="car-info">

<div class="car-category">
<?= clean($car['category']) ?>
</div>

<h4><?= clean($car['name']) ?></h4>

<div class="car-price">
Rs. <?= number_format($car['price']) ?>
<span class="text-secondary fs-6">/ day</span>
</div>

<a href="?page=booking&car=<?= $car['id'] ?>"
class="btn btn-red w-100">
BOOK THIS CAR
</a>

</div>
</div>
</div>

<?php endforeach; ?>

</div>

<div class="text-center mt-5">
<a href="?page=fleet" class="btn btn-outline-red">
VIEW COMPLETE FLEET
</a>
</div>

</div>
</section>

<!-- SHOWROOM BANNER -->

<section class="showroom">
<div class="container">

<h2>DISCOVER THE ART OF LUXURY</h2>

<p class="text-light mt-3">
Premium vehicles. Exceptional service. Unforgettable journeys.
</p>

<a href="?page=showroom" class="btn btn-red mt-3">
EXPLORE SHOWROOM
</a>

</div>
</section>

<!-- WHY CHOOSE US -->

<section class="section">
<div class="container">

<h2 class="section-title">WHY VELOCITY MOTORS?</h2>

<div class="row g-4">

<div class="col-md-3">
<div class="category-card">
<i class="fa-solid fa-shield-halved"></i>
<h5>PREMIUM QUALITY</h5>
<p class="text-secondary small">Carefully selected luxury vehicles.</p>
</div>
</div>

<div class="col-md-3">
<div class="category-card">
<i class="fa-solid fa-headset"></i>
<h5>24/7 CONCIERGE</h5>
<p class="text-secondary small">Dedicated customer assistance.</p>
</div>
</div>

<div class="col-md-3">
<div class="category-card">
<i class="fa-solid fa-car-side"></i>
<h5>EXCLUSIVE FLEET</h5>
<p class="text-secondary small">Exceptional driving experiences.</p>
</div>
</div>

<div class="col-md-3">
<div class="category-card">
<i class="fa-solid fa-star"></i>
<h5>VIP EXPERIENCE</h5>
<p class="text-secondary small">Service beyond expectations.</p>
</div>
</div>

</div>
</div>
</section>

<?php elseif ($page === 'fleet' || $page === 'rentals'): ?>

<!-- ============================================
     COMPLETE FLEET
============================================ -->

<section class="section">
<div class="container">

<h2 class="section-title">
<?= $page === 'rentals' ? 'EXOTIC CAR RENTALS' : 'OUR LUXURY FLEET' ?>
</h2>

<p class="section-subtitle">
Find your perfect driving experience.
</p>

<div class="row g-4">

<?php foreach ($cars as $car): ?>

<div class="col-md-4">

<div class="car-card">

<img src="<?= clean($car['image']) ?>"
alt="<?= clean($car['name']) ?>"
loading="lazy">

<div class="car-info">

<span class="car-category">
<?= clean($car['category']) ?>
</span>

<h4 class="mt-2">
<?= clean($car['name']) ?>
</h4>

<p class="text-secondary small">
<?= clean($car['description']) ?>
</p>

<div class="car-price">
Rs. <?= number_format($car['price']) ?> / day
</div>

<span class="badge bg-success mb-3">
<?= clean($car['status']) ?>
</span>

<a href="?page=booking&car=<?= $car['id'] ?>"
class="btn btn-red w-100">
BOOK NOW
</a>

</div>
</div>
</div>

<?php endforeach; ?>

</div>
</div>
</section>

<?php elseif ($page === 'booking'): ?>

<!-- ============================================
     BOOKING PAGE
============================================ -->

<section class="section">
<div class="container">

<h2 class="section-title">BOOK YOUR DRIVE</h2>

<p class="text-secondary mb-4">
Complete the form below to request your luxury vehicle.
</p>

<div class="row justify-content-center">

<div class="col-lg-8">

<div class="form-box">

<form method="POST">

<input type="hidden" name="action" value="booking">
<input type="hidden" name="csrf_token"
value="<?= $_SESSION['csrf_token'] ?>">

<div class="row g-3">

<div class="col-md-6">
<label class="form-label">Full Name *</label>
<input type="text" name="name"
class="form-control" placeholder="Your name" required>
</div>

<div class="col-md-6">
<label class="form-label">Email Address *</label>
<input type="email" name="email"
class="form-control" placeholder="Your email" required>
</div>

<div class="col-md-6">
<label class="form-label">Phone Number *</label>
<input type="tel" name="phone"
class="form-control" placeholder="+92..." required>
</div>

<div class="col-md-6">
<label class="form-label">Select Vehicle *</label>

<select name="car_id" class="form-select" required>

<option value="">Choose a car</option>

<?php foreach ($cars as $car): ?>
<?php if ($car['status'] === 'Available'): ?>

<option value="<?= $car['id'] ?>"
<?= (isset($_GET['car']) && (int)$_GET['car'] === (int)$car['id']) ? 'selected' : '' ?>>
<?= clean($car['name']) ?> - Rs. <?= number_format($car['price']) ?>/day
</option>

<?php endif; ?>
<?php endforeach; ?>

</select>
</div>

<div class="col-md-6">
<label class="form-label">Pickup Date *</label>
<input type="date" name="pickup_date"
min="<?= date('Y-m-d') ?>"
class="form-control" required>
</div>

<div class="col-md-6">
<label class="form-label">Return Date *</label>
<input type="date" name="return_date"
min="<?= date('Y-m-d') ?>"
class="form-control" required>
</div>

<div class="col-12">
<label class="form-label">Additional Message</label>
<textarea name="message" class="form-control"
rows="4" placeholder="Additional requirements..."></textarea>
</div>

<div class="col-12">
<button type="submit" class="btn btn-red w-100">
SUBMIT BOOKING REQUEST
</button>
</div>

</div>
</form>

</div>
</div>
</div>
</div>
</section>

<?php elseif ($page === 'showroom'): ?>

<section class="section">
<div class="container">

<h2 class="section-title">OUR PRESTIGIOUS SHOWROOM</h2>

<div class="row align-items-center g-4">

<div class="col-lg-6">
<img
src="https://images.unsplash.com/photo-1492144534655-ae79c964c9d7?w=1000"
class="img-fluid rounded"
alt="Luxury automotive showroom">
</div>

<div class="col-lg-6">
<h2>EXPERIENCE LUXURY IN EVERY DETAIL</h2>

<p class="text-secondary mt-3">
Explore a premium automotive environment where
exceptional design, performance and comfort come together.
</p>

<a href="?page=fleet" class="btn btn-red mt-3">
EXPLORE OUR FLEET
</a>
</div>

</div>
</div>
</section>

<?php elseif ($page === 'chauffeur'): ?>

<section class="section">
<div class="container">

<h2 class="section-title">PREMIUM CHAUFFEUR SERVICE</h2>

<div class="row align-items-center g-4">

<div class="col-lg-6">
<img
src="https://images.unsplash.com/photo-1563720223185-11003d516935?w=1000"
class="img-fluid rounded"
alt="Luxury chauffeur vehicle">
</div>

<div class="col-lg-6">
<h2>ARRIVE IN STYLE</h2>

<p class="text-secondary">
Enjoy comfortable executive transportation
with a professional chauffeur experience.
Ideal for business meetings, special events
and private journeys.
</p>

<a href="?page=booking" class="btn btn-red">
REQUEST A DRIVE
</a>
</div>

</div>
</div>
</section>

<?php elseif ($page === 'membership'): ?>

<section class="section">
<div class="container text-center">

<h2 class="section-title">VELOCITY VIP MEMBERSHIP</h2>

<p class="text-secondary">
A premium automotive experience with exclusive benefits.
</p>

<div class="row justify-content-center mt-5">

<div class="col-lg-5">
<div class="category-card">

<i class="fa-solid fa-crown"></i>

<h2>VIP MEMBER</h2>

<h3 class="text-danger mt-3">EXCLUSIVE ACCESS</h3>

<p class="text-secondary mt-3">
Priority booking requests<br>
Exclusive fleet experiences<br>
Dedicated concierge assistance<br>
Premium customer support
</p>

<a href="?page=contact" class="btn btn-red mt-3">
ENQUIRE NOW
</a>

</div>
</div>

</div>
</div>
</section>

<?php elseif ($page === 'contact'): ?>

<!-- ============================================
     CONTACT PAGE
============================================ -->

<section class="section">
<div class="container">

<h2 class="section-title">CONTACT VELOCITY MOTORS</h2>

<p class="text-secondary mb-4">
We are here to assist you with your luxury automotive experience.
</p>

<div class="row g-4">

<div class="col-lg-5">

<div class="category-card text-start">

<h4>GET IN TOUCH</h4>

<hr class="border-secondary">

<p>
<i class="fa-solid fa-phone text-danger me-2"></i>
+92 300 1234567
</p>

<p>
<i class="fa-solid fa-envelope text-danger me-2"></i>
info@velocitymotors.com
</p>

<p>
<i class="fa-solid fa-location-dot text-danger me-2"></i>
Karachi, Pakistan
</p>

<p>
<i class="fa-solid fa-clock text-danger me-2"></i>
24/7 Customer Assistance
</p>

</div>

</div>

<div class="col-lg-7">

<div class="form-box">

<form method="POST">

<input type="hidden" name="action" value="contact">
<input type="hidden" name="csrf_token"
value="<?= $_SESSION['csrf_token'] ?>">

<div class="mb-3">
<label class="form-label">Your Name *</label>
<input type="text" name="name"
class="form-control" required>
</div>

<div class="mb-3">
<label class="form-label">Your Email *</label>
<input type="email" name="email"
class="form-control" required>
</div>

<div class="mb-3">
<label class="form-label">Subject</label>
<input type="text" name="subject"
class="form-control">
</div>

<div class="mb-3">
<label class="form-label">Message *</label>
<textarea name="message" rows="5"
class="form-control" required></textarea>
</div>

<button class="btn btn-red w-100" type="submit">
SEND MESSAGE
</button>

</form>

</div>
</div>

</div>
</div>
</section>

<?php elseif ($page === 'admin'): ?>

<!-- ============================================
     ADMIN LOGIN
============================================ -->

<?php if (!adminLoggedIn()): ?>

<div class="container">

<div class="login-box">

<div class="text-center mb-4">
<h2 class="fw-bold">VELOCITY <span class="text-danger">MOTORS</span></h2>
<p class="text-secondary">Administrator Login</p>
</div>

<form method="POST">

<input type="hidden" name="action" value="admin_login">
<input type="hidden" name="csrf_token"
value="<?= $_SESSION['csrf_token'] ?>">

<div class="mb-3">
<label class="form-label">Username</label>
<input type="text" name="username"
class="form-control" required>
</div>

<div class="mb-4">
<label class="form-label">Password</label>
<input type="password" name="password"
class="form-control" required>
</div>

<button type="submit" class="btn btn-red w-100">
LOGIN TO DASHBOARD
</button>

</form>

<div class="text-secondary small mt-4">
Default username: admin<br>
Default password: Velocity@123
</div>

<div class="text-center mt-3">
<a href="?page=home" class="text-danger">
Back to Website
</a>
</div>

</div>
</div>

<?php else: ?>

<!-- ============================================
     ADMIN DASHBOARD
============================================ -->

<div class="container-fluid py-5 px-lg-5">

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-5">

<div>
<h2 class="fw-bold">
VELOCITY <span class="text-danger">ADMIN PANEL</span>
</h2>

<p class="text-secondary">
Welcome, <?= clean($_SESSION['admin_username']) ?>
</p>
</div>

<div>
<a href="?page=home" class="btn btn-outline-light">
VIEW WEBSITE
</a>

<a href="?page=admin&logout=1" class="btn btn-red">
LOGOUT
</a>
</div>

</div>

<!-- DASHBOARD STATS -->

<div class="row g-4 mb-5">

<div class="col-md-3">
<div class="admin-card">
<p class="text-secondary">TOTAL CARS</p>
<h2><?= $totalCars ?></h2>
</div>
</div>

<div class="col-md-3">
<div class="admin-card">
<p class="text-secondary">TOTAL BOOKINGS</p>
<h2><?= $totalBookings ?></h2>
</div>
</div>

<div class="col-md-3">
<div class="admin-card">
<p class="text-secondary">CUSTOMERS</p>
<h2><?= $totalCustomers ?></h2>
</div>
</div>

<div class="col-md-3">
<div class="admin-card">
<p class="text-secondary">PENDING BOOKINGS</p>
<h2><?= $pendingBookings ?></h2>
</div>
</div>

</div>

<!-- ADD CAR -->

<div class="admin-card mb-5">

<h4 class="mb-4">ADD NEW VEHICLE</h4>

<form method="POST">

<input type="hidden" name="action" value="add_car">
<input type="hidden" name="csrf_token"
value="<?= $_SESSION['csrf_token'] ?>">

<div class="row g-3">

<div class="col-md-4">
<label class="form-label">Car Name</label>
<input type="text" name="name"
class="form-control" required>
</div>

<div class="col-md-3">
<label class="form-label">Category</label>
<select name="category" class="form-select" required>
<option value="">Select Category</option>
<option>Super Cars & Exotics</option>
<option>Luxury Sedans</option>
<option>Prestige SUV Fleet</option>
</select>
</div>

<div class="col-md-2">
<label class="form-label">Daily Price</label>
<input type="number" name="price"
class="form-control" min="1" required>
</div>

<div class="col-md-3">
<label class="form-label">Image URL</label>
<input type="url" name="image"
class="form-control" required>
</div>

<div class="col-12">
<label class="form-label">Description</label>
<textarea name="description"
class="form-control" rows="2"></textarea>
</div>

<div class="col-12">
<button class="btn btn-red">
ADD VEHICLE
</button>
</div>

</div>
</form>

</div>

<!-- MANAGE CARS -->

<div class="admin-card mb-5">

<h4 class="mb-4">MANAGE VEHICLES</h4>

<div class="table-responsive">

<table class="table table-dark admin-table">

<thead>
<tr>
<th>ID</th>
<th>Vehicle</th>
<th>Category</th>
<th>Daily Price</th>
<th>Status</th>
<th>Action</th>
</tr>
</thead>

<tbody>

<?php foreach ($cars as $car): ?>

<tr>

<td><?= $car['id'] ?></td>

<td><?= clean($car['name']) ?></td>

<td><?= clean($car['category']) ?></td>

<td>Rs. <?= number_format($car['price']) ?></td>

<td><?= clean($car['status']) ?></td>

<td>

<form method="POST"
onsubmit="return confirm('Delete this vehicle?')">

<input type="hidden" name="action"
value="delete_car">

<input type="hidden" name="csrf_token"
value="<?= $_SESSION['csrf_token'] ?>">

<input type="hidden" name="id"
value="<?= $car['id'] ?>">

<button class="btn btn-sm btn-danger">
DELETE
</button>

</form>

</td>

</tr>

<?php endforeach; ?>

</tbody>
</table>
</div>
</div>

<!-- MANAGE BOOKINGS -->

<div class="admin-card mb-5">

<h4 class="mb-4">CUSTOMER BOOKINGS</h4>

<div class="table-responsive">

<table class="table table-dark admin-table">

<thead>
<tr>
<th>ID</th>
<th>Customer</th>
<th>Vehicle</th>
<th>Phone</th>
<th>Pickup</th>
<th>Return</th>
<th>Status</th>
<th>Action</th>
</tr>
</thead>

<tbody>

<?php foreach ($bookings as $booking): ?>

<tr>

<td><?= $booking['id'] ?></td>

<td>
<?= clean($booking['customer_name']) ?><br>
<small class="text-secondary">
<?= clean($booking['email']) ?>
</small>
</td>

<td><?= clean($booking['car_name'] ?? 'Vehicle removed') ?></td>

<td><?= clean($booking['phone']) ?></td>

<td><?= clean($booking['pickup_date']) ?></td>

<td><?= clean($booking['return_date']) ?></td>

<td><?= clean($booking['status']) ?></td>

<td>

<form method="POST" class="d-flex gap-2 mb-2">

<input type="hidden" name="action"
value="update_booking">

<input type="hidden" name="csrf_token"
value="<?= $_SESSION['csrf_token'] ?>">

<input type="hidden" name="id"
value="<?= $booking['id'] ?>">

<select name="status"
class="form-select form-select-sm">

<?php foreach (['Pending','Approved','Rejected','Completed'] as $status): ?>

<option value="<?= $status ?>"
<?= $booking['status'] === $status ? 'selected' : '' ?>>
<?= $status ?>
</option>

<?php endforeach; ?>

</select>

<button class="btn btn-sm btn-success">
SAVE
</button>

</form>

<form method="POST"
onsubmit="return confirm('Delete booking?')">

<input type="hidden" name="action"
value="delete_booking">

<input type="hidden" name="csrf_token"
value="<?= $_SESSION['csrf_token'] ?>">

<input type="hidden" name="id"
value="<?= $booking['id'] ?>">

<button class="btn btn-sm btn-danger">
DELETE
</button>

</form>

</td>

</tr>

<?php endforeach; ?>

</tbody>
</table>
</div>
</div>

<!-- CONTACT MESSAGES -->

<div class="admin-card">

<h4 class="mb-4">CONTACT MESSAGES</h4>

<div class="table-responsive">

<table class="table table-dark admin-table">

<thead>
<tr>
<th>ID</th>
<th>Name</th>
<th>Email</th>
<th>Subject</th>
<th>Message</th>
</tr>
</thead>

<tbody>

<?php foreach ($contacts as $contact): ?>

<tr>
<td><?= $contact['id'] ?></td>
<td><?= clean($contact['name']) ?></td>
<td><?= clean($contact['email']) ?></td>
<td><?= clean($contact['subject']) ?></td>
<td><?= clean($contact['message']) ?></td>
</tr>

<?php endforeach; ?>

</tbody>
</table>
</div>
</div>

</div>

<?php endif; ?>

<?php else: ?>

<!-- ============================================
     404 PAGE
============================================ -->

<section class="section text-center">

<h1 class="display-1 fw-bold text-danger">404</h1>

<h2>PAGE NOT FOUND</h2>

<p class="text-secondary">
The page you are looking for does not exist.
</p>

<a href="?page=home" class="btn btn-red mt-3">
BACK TO HOMEPAGE
</a>

</section>

<?php endif; ?>

<?php if ($page !== 'admin'): ?>

<!-- ============================================
     FOOTER
============================================ -->

<footer>

<div class="container">

<div class="row g-4">

<div class="col-md-4">

<h3>VELOCITY <span>MOTORS</span></h3>

<p class="mt-3">
Drive the excellence. Experience the extraordinary.
Your destination for premium automotive experiences.
</p>

</div>

<div class="col-md-2">

<h5>QUICK LINKS</h5>

<p><a href="?page=home">Home</a></p>
<p><a href="?page=fleet">Our Fleet</a></p>
<p><a href="?page=showroom">Showroom</a></p>
<p><a href="?page=contact">Contact</a></p>

</div>

<div class="col-md-3">

<h5>OUR SERVICES</h5>

<p><a href="?page=rentals">Exotic Rentals</a></p>
<p><a href="?page=chauffeur">Chauffeur Service</a></p>
<p><a href="?page=membership">VIP Membership</a></p>
<p><a href="?page=booking">Book a Drive</a></p>

</div>

<div class="col-md-3">

<h5>CONTACT</h5>

<p>Karachi, Pakistan</p>
<p>+92 300 1234567</p>
<p>info@velocitymotors.com</p>

</div>

</div>

<div class="footer-bottom">

<p>
&copy; <?= date('Y') ?> VELOCITY MOTORS.
ALL RIGHTS RESERVED.
</p>

<a href="?page=admin" class="text-danger small">
ADMIN LOGIN
</a>

</div>

</div>

</footer>

<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

/* VELOCITY MOTORS JAVASCRIPT */

document.addEventListener("DOMContentLoaded", function() {

    console.log("Velocity Motors successfully loaded.");

    const pickup = document.querySelector('[name="pickup_date"]');
    const returnDate = document.querySelector('[name="return_date"]');

    if (pickup && returnDate) {

        pickup.addEventListener("change", function() {

            returnDate.min = pickup.value;

            if (returnDate.value && returnDate.value < pickup.value) {
                returnDate.value = pickup.value;
            }

        });

    }

});

</script>

</body>
</html>