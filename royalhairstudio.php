<?php
session_start();

/* =========================================
   ROYAL HAIR STUDIO - DATABASE BACKEND
========================================= */

$host = "127.0.0.1";
$port = "3307";
$dbName = "royal_hair_studio";
$dbUser = "root";
$dbPass = "";

$adminUser = "admin";
$adminPass = "Royal@123";

$error = "";
$success = "";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName`
        CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $pdo->exec("USE `$dbName`");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS appointments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            phone VARCHAR(30) NOT NULL,
            service VARCHAR(150) NOT NULL,
            booking_date DATE NOT NULL,
            message TEXT,
            status ENUM('Pending','Approved','Rejected')
                NOT NULL DEFAULT 'Pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

} catch (PDOException $ex) {
    die("Database Error: " . e($ex->getMessage()));
}

/* =========================================
   FORM PROCESSING
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf'], $token)) {

        $error = "Invalid security token. Please refresh.";
    } else {

        $action = $_POST['action'] ?? '';

        /* ADMIN LOGIN */

        if ($action === 'login') {

            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if (
                hash_equals($adminUser, $username) &&
                hash_equals($adminPass, $password)
            ) {
                session_regenerate_id(true);
                $_SESSION['royal_admin'] = true;
                $_SESSION['csrf'] = bin2hex(random_bytes(32));

                header("Location: royalhairstudio.php?admin=1");
                exit;
            } else {
                $error = "Incorrect username or password.";
            }
        }

        /* CUSTOMER BOOKING */

        elseif ($action === 'booking') {

            $name = trim($_POST['name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $service = trim($_POST['service'] ?? '');
            $date = $_POST['date'] ?? '';
            $message = trim($_POST['message'] ?? '');

            $allowedServices = [
                "Signature Haircut",
                "Royal Beard Sculpting",
                "Hair Coloring & Highlights",
                "Luxury Facial & Grooming"
            ];

            $dateObject = DateTime::createFromFormat('!Y-m-d', $date);
            $validDate = $dateObject &&
                $dateObject->format('Y-m-d') === $date;

            if (
                $name === '' ||
                strlen($name) > 100 ||
                $phone === '' ||
                strlen($phone) > 30 ||
                !in_array($service, $allowedServices, true) ||
                !$validDate ||
                $date < date('Y-m-d') ||
                strlen($message) > 2000
            ) {
                $error = "Please enter valid booking details.";
            } else {

                $stmt = $pdo->prepare("
                    INSERT INTO appointments
                    (name, phone, service, booking_date, message)
                    VALUES (?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $name,
                    $phone,
                    $service,
                    $date,
                    $message
                ]);

                $_SESSION['royal_success'] =
                    "Your appointment request has been submitted successfully!";

                header("Location: royalhairstudio.php#contact");
                exit;
            }
        }

        /* UPDATE APPOINTMENT */

        elseif ($action === 'update' &&
            !empty($_SESSION['royal_admin'])) {

            $id = filter_var(
                $_POST['id'] ?? '',
                FILTER_VALIDATE_INT
            );

            $status = $_POST['status'] ?? '';

            if (
                $id &&
                in_array($status, ['Pending','Approved','Rejected'], true)
            ) {
                $stmt = $pdo->prepare(
                    "UPDATE appointments SET status=? WHERE id=?"
                );

                $stmt->execute([$status, $id]);
            }

            header("Location: royalhairstudio.php?admin=1");
            exit;
        }

        /* DELETE APPOINTMENT */

        elseif ($action === 'delete' &&
            !empty($_SESSION['royal_admin'])) {

            $id = filter_var(
                $_POST['id'] ?? '',
                FILTER_VALIDATE_INT
            );

            if ($id) {
                $stmt = $pdo->prepare(
                    "DELETE FROM appointments WHERE id=?"
                );

                $stmt->execute([$id]);
            }

            header("Location: royalhairstudio.php?admin=1");
            exit;
        }

        else {
            $error = "Please login as administrator.";
        }
    }
}

/* LOGOUT */

if (isset($_GET['logout'])) {
    unset($_SESSION['royal_admin']);
    session_regenerate_id(true);

    header("Location: royalhairstudio.php");
    exit;
}

if (isset($_SESSION['royal_success'])) {
    $success = $_SESSION['royal_success'];
    unset($_SESSION['royal_success']);
}

/* ADMIN DASHBOARD DATA */

$isAdmin = !empty($_SESSION['royal_admin']);

$total = $pending = $approved = $rejected = 0;
$appointments = [];

if ($isAdmin) {

    $appointments = $pdo->query(
        "SELECT * FROM appointments ORDER BY id DESC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $total = count($appointments);

    foreach ($appointments as $a) {
        if ($a['status'] === 'Pending') $pending++;
        if ($a['status'] === 'Approved') $approved++;
        if ($a['status'] === 'Rejected') $rejected++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Royal Hair Studio | Luxury Grooming</title>

<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
:root {
    --emerald:#071B19;
    --emerald-light:#104638;
    --gold:#C9A96E;
    --gold-light:#E7D3A6;
    --black:#111816;
    --white:#F5F0E6;
    --muted:#A9B7AE;
}

* {
    margin:0;
    padding:0;
    box-sizing:border-box;
    scroll-behavior:smooth;
}

body {
    background:var(--emerald);
    color:var(--white);
    font-family:'Poppins',sans-serif;
}

a {text-decoration:none;}

.main-wrapper {
    max-width:1250px;
    margin:25px auto;
    background:var(--black);
    border:1px solid var(--gold);
    border-radius:15px;
    overflow:hidden;
}

.navbar {
    background:#0A211E;
    border-bottom:1px solid var(--gold);
    padding:17px 4%;
}

.navbar-brand {
    color:var(--gold)!important;
    font-family:'Cinzel',serif;
    font-weight:700;
    font-size:23px;
}

.navbar-nav .nav-link {
    color:white!important;
    font-size:12px;
    margin:0 7px;
}

.navbar-nav .nav-link:hover {color:var(--gold)!important;}

.navbar-toggler {border-color:var(--gold);}

.navbar-toggler-icon {filter:invert(1);}

.royal-btn {
    background:linear-gradient(135deg,#E0C58D,#B28B49);
    color:#101A16;
    border:1px solid var(--gold-light);
    border-radius:5px;
    padding:11px 23px;
    font-weight:600;
}

.royal-btn:hover {
    background:var(--gold-light);
    color:#071B19;
}

.outline-btn {
    background:transparent;
    color:var(--gold);
    border:1px solid var(--gold);
    padding:11px 23px;
    border-radius:5px;
}

.outline-btn:hover {
    background:var(--gold);
    color:var(--black);
}

.hero {
    background:var(--emerald);
    min-height:500px;
    display:flex;
    align-items:center;
}

.hero-content {padding:55px 5%;}

.hero-tag {
    display:inline-block;
    background:var(--gold);
    color:#111;
    font-size:11px;
    font-weight:700;
    padding:7px 17px;
}

.hero h1 {
    font-family:'Cinzel',serif;
    font-size:clamp(35px,4.5vw,58px);
    font-weight:700;
    line-height:1.2;
    margin:25px 0 18px;
}

.hero h1 span {color:var(--gold);}

.hero p {
    color:var(--muted);
    font-size:14px;
    margin-bottom:27px;
}

.hero-image {
    min-height:500px;
    background:
        linear-gradient(90deg,var(--emerald),transparent 30%),
        url('https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&fit=crop&w=1200&q=85');
    background-size:cover;
    background-position:center;
}

.section-padding {padding:75px 6%;}

.section-heading {
    text-align:center;
    margin-bottom:45px;
}

.section-heading .small-title {
    color:var(--gold);
    font-size:11px;
    letter-spacing:4px;
    text-transform:uppercase;
}

.section-heading h2 {
    font-family:'Cinzel',serif;
    color:var(--gold);
    font-size:clamp(25px,3vw,35px);
    margin-top:10px;
}

.section-heading p {
    color:var(--muted);
    font-size:13px;
    margin-top:10px;
}

.services-section,.gallery-section {background:#101C19;}

.service-card {
    height:100%;
    padding:32px 15px;
    text-align:center;
    background:linear-gradient(145deg,#104638,#111D1B);
    border:1px solid #A88A55;
    border-radius:13px;
    transition:.3s;
}

.service-card:hover {
    transform:translateY(-9px);
    box-shadow:0 12px 30px #C9A96E28;
}

.service-icon {
    font-size:38px;
    color:var(--gold);
    margin-bottom:17px;
}

.service-card h5 {font-size:14px;}

.barber-card {
    background:#101F1B;
    border:1px solid #806B43;
    border-radius:12px;
    overflow:hidden;
    height:100%;
}

.barber-card img {
    width:100%;
    height:260px;
    object-fit:cover;
}

.barber-info {
    text-align:center;
    padding:20px;
}

.barber-info h5 {
    color:var(--gold);
    font-family:'Cinzel',serif;
}

.barber-info p {
    font-size:12px;
    color:var(--muted);
}

.gallery-img {
    width:100%;
    height:240px;
    object-fit:cover;
    border:1px solid #A88A55;
    border-radius:10px;
}

.club-section {
    text-align:center;
    background:linear-gradient(120deg,#0C4035,#071B19);
    border-top:1px solid var(--gold);
    border-bottom:1px solid var(--gold);
    padding:75px 20px;
}

.club-icon {
    color:var(--gold);
    font-size:45px;
}

.club-section h2 {
    color:var(--gold);
    font-family:'Cinzel',serif;
    margin:15px 0;
}

.club-section p {
    color:#d2d8d3;
    font-size:14px;
}

.contact-info,.booking-card {
    padding:30px;
    background:#10251F;
    border:1px solid #806B43;
    border-radius:12px;
    height:100%;
}

.contact-info h4,.booking-card h4 {
    color:var(--gold);
    font-family:'Cinzel',serif;
    margin-bottom:25px;
}

.contact-item {
    display:flex;
    align-items:center;
    gap:15px;
    margin:20px 0;
    color:var(--muted);
    font-size:13px;
}

.contact-item i {
    font-size:22px;
    color:var(--gold);
}

.form-control,.form-select {
    background:#142520!important;
    color:white!important;
    border:1px solid #806B43!important;
    padding:13px!important;
    border-radius:6px!important;
    font-size:13px;
}

.form-control::placeholder {color:#A9B7AE!important;}

.form-select option {background:#142520;color:white;}

.form-control:focus,.form-select:focus {
    border-color:var(--gold)!important;
    box-shadow:0 0 0 3px #C9A96E22!important;
}

input[type="date"]::-webkit-calendar-picker-indicator {
    filter:invert(1);
}

.royal-alert {
    background:#123A2B;
    border:1px solid var(--gold);
    color:white;
    border-radius:7px;
    padding:15px;
    margin-bottom:20px;
}

.error-alert {background:#652A2A;}

footer {
    background:#050E0C;
    padding:30px 15px;
    text-align:center;
    border-top:1px solid var(--gold);
    color:var(--muted);
    font-size:12px;
}

footer span,.footer-link {color:var(--gold);}

.admin-section {
    padding:40px 5%;
    background:var(--emerald);
    min-height:650px;
}

.admin-heading {
    display:flex;
    align-items:center;
    justify-content:space-between;
    flex-wrap:wrap;
    gap:15px;
    margin-bottom:30px;
}

.admin-heading h2 {
    font-family:'Cinzel',serif;
    color:var(--gold);
}

.stat-card {
    background:#10251F;
    border:1px solid #A88A55;
    padding:25px;
    border-radius:12px;
    text-align:center;
    height:100%;
}

.stat-card i {
    color:var(--gold);
    font-size:28px;
}

.stat-card h3 {
    color:var(--gold);
    font-size:32px;
    margin:12px 0 5px;
}

.stat-card p {
    color:var(--muted);
    font-size:12px;
}

.table-responsive {
    border:1px solid #806B43;
    border-radius:10px;
}

.royal-table {
    min-width:900px;
    width:100%;
    background:#10251F;
    color:white;
    border-collapse:collapse;
    font-size:12px;
}

.royal-table th {
    background:#0C4035;
    color:var(--gold);
    padding:15px;
}

.royal-table td {
    border-top:1px solid #35463F;
    padding:13px;
    vertical-align:middle;
}

.login-card {
    max-width:450px;
    margin:70px auto;
    padding:40px;
    background:#10251F;
    border:1px solid var(--gold);
    border-radius:15px;
}

.login-card h2 {
    font-family:'Cinzel',serif;
    text-align:center;
    color:var(--gold);
    margin-bottom:25px;
}

@media(max-width:768px) {
    .main-wrapper {margin:8px;}
    .hero {display:block;}
    .hero-content {padding:40px 25px;}
    .hero-image {min-height:300px;}
    .section-padding {padding:50px 6%;}
    .contact-info,.booking-card {padding:22px;}
}
</style>
</head>

<body>
<div class="main-wrapper">

<?php if (isset($_GET['admin']) && !$isAdmin): ?>

<div class="container py-5">
    <div class="login-card">
        <div class="text-center mb-4">
            <i class="bi bi-crown-fill" style="font-size:45px;color:var(--gold)"></i>
        </div>

        <h2>Royal Admin Login</h2>

        <?php if($error): ?>
            <div class="royal-alert error-alert"><?=e($error)?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
            <input type="hidden" name="action" value="login">

            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>

            <div class="mb-4">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>

            <button class="btn royal-btn w-100">Login to Dashboard</button>
        </form>

        <div class="text-center mt-4">
            <a href="royalhairstudio.php" class="footer-link">Back to Website</a>
        </div>
    </div>
</div>

<?php elseif($isAdmin): ?>

<section class="admin-section">

    <div class="admin-heading">
        <div>
            <span style="color:var(--gold);font-size:12px">ROYAL HAIR STUDIO</span>
            <h2>Admin Dashboard</h2>
        </div>

        <div class="d-flex gap-2">
            <a href="royalhairstudio.php" class="btn outline-btn">Website</a>
            <a href="?logout=1" class="btn royal-btn">Logout</a>
        </div>
    </div>

    <div class="row g-3 mb-5">

        <div class="col-md-3 col-6">
            <div class="stat-card">
                <i class="bi bi-calendar-check"></i>
                <h3><?=e($total)?></h3>
                <p>Total Bookings</p>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="stat-card">
                <i class="bi bi-hourglass-split"></i>
                <h3><?=e($pending)?></h3>
                <p>Pending</p>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="stat-card">
                <i class="bi bi-check-circle"></i>
                <h3><?=e($approved)?></h3>
                <p>Approved</p>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="stat-card">
                <i class="bi bi-x-circle"></i>
                <h3><?=e($rejected)?></h3>
                <p>Rejected</p>
            </div>
        </div>

    </div>

    <h4 style="color:var(--gold)" class="mb-3">Appointment Management</h4>

    <div class="table-responsive">
        <table class="royal-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th>Service</th>
                    <th>Date</th>
                    <th>Message</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach($appointments as $a): ?>
                <tr>
                    <td><?=e($a['id'])?></td>
                    <td><?=e($a['name'])?></td>
                    <td><?=e($a['phone'])?></td>
                    <td><?=e($a['service'])?></td>
                    <td><?=e($a['booking_date'])?></td>
                    <td><?=e($a['message'])?></td>
                    <td><?=e($a['status'])?></td>
                    <td>
                        <form method="POST" class="d-flex gap-2 mb-2">
                            <input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?=e($a['id'])?>">

                            <select name="status" class="form-select">
                                <option <?= $a['status']==='Pending'?'selected':'' ?>>Pending</option>
                                <option <?= $a['status']==='Approved'?'selected':'' ?>>Approved</option>
                                <option <?= $a['status']==='Rejected'?'selected':'' ?>>Rejected</option>
                            </select>

                            <button class="btn royal-btn">Save</button>
                        </form>

                        <form method="POST" onsubmit="return confirm('Delete this appointment?')">
                            <input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?=e($a['id'])?>">
                            <button class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if(empty($appointments)): ?>
                <tr><td colspan="8" class="text-center">No appointments found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php else: ?>

<!-- =========================================
     ROYAL HAIR STUDIO FRONTEND
========================================= -->

<nav class="navbar navbar-expand-lg">
    <div class="container-fluid">
        <a class="navbar-brand" href="#">ROYAL HAIR STUDIO</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#royalNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="royalNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="#home">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
                <li class="nav-item"><a class="nav-link" href="#services">Services</a></li>
                <li class="nav-item"><a class="nav-link" href="#barbers">Barbers</a></li>
                <li class="nav-item"><a class="nav-link" href="#gallery">Gallery</a></li>
                <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
                <li class="nav-item ms-lg-3">
                    <a href="#contact" class="btn royal-btn">Book Appointment</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<section class="hero" id="home">
    <div class="row g-0 w-100">
        <div class="col-lg-6 hero-content">
            <span class="hero-tag">PREMIUM GROOMING EXPERIENCE</span>
            <h1>THE ART OF <span>ROYAL</span> GROOMING</h1>
            <p>Discover the perfect blend of luxury, style and confidence. Experience premium grooming with our expert barbers.</p>
            <a href="#contact" class="btn royal-btn me-2">Book Appointment</a>
            <a href="#services" class="btn outline-btn">Explore Services</a>
        </div>
        <div class="col-lg-6 hero-image"></div>
    </div>
</section>

<section class="section-padding" id="about">
    <div class="section-heading">
        <span class="small-title">WELCOME TO ROYAL</span>
        <h2>Experience True Luxury</h2>
        <p>Where style meets elegance and every detail matters.</p>
    </div>

    <div class="row align-items-center g-4">
        <div class="col-md-6">
            <img src="https://images.unsplash.com/photo- barber-shop?auto=format&fit=crop&w=900&q=80"
                 onerror="this.src='https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&fit=crop&w=900&q=80'"
                 class="img-fluid rounded-3" alt="Barber studio">
        </div>
        <div class="col-md-6">
            <h3 style="color:var(--gold);font-family:Cinzel,serif">Your Style, Our Passion</h3>
            <p style="color:var(--muted)">Royal Hair Studio offers premium haircuts, beard styling and grooming services in a comfortable and luxurious environment.</p>
            <a href="#contact" class="btn royal-btn">Visit Our Studio</a>
        </div>
    </div>
</section>

<section class="section-padding services-section" id="services">
    <div class="section-heading">
        <span class="small-title">WHAT WE OFFER</span>
        <h2>Our Premium Services</h2>
        <p>Professional grooming services designed for you.</p>
    </div>

    <div class="row g-4">
        <div class="col-md-3 col-6">
            <div class="service-card">
                <i class="bi bi-scissors service-icon"></i>
                <h5>Signature Haircut</h5>
                <p style="color:var(--muted);font-size:12px">Modern cuts and styling.</p>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="service-card">
                <i class="bi bi-person-badge service-icon"></i>
                <h5>Royal Beard Sculpting</h5>
                <p style="color:var(--muted);font-size:12px">Professional beard shaping.</p>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="service-card">
                <i class="bi bi-palette service-icon"></i>
                <h5>Hair Coloring & Highlights</h5>
                <p style="color:var(--muted);font-size:12px">Premium hair color services.</p>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="service-card">
                <i class="bi bi-stars service-icon"></i>
                <h5>Luxury Facial & Grooming</h5>
                <p style="color:var(--muted);font-size:12px">Complete grooming experience.</p>
            </div>
        </div>
    </div>
</section>

<section class="section-padding" id="barbers">
    <div class="section-heading">
        <span class="small-title">OUR PROFESSIONALS</span>
        <h2>Meet Our Master Barbers</h2>
        <p>Expert hands. Exceptional style.</p>
    </div>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="barber-card">
                <img src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=700&q=80" alt="Master barber">
                <div class="barber-info">
                    <h5>Master Barber</h5>
                    <p>Hair Styling Specialist</p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="barber-card">
                <img src="https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=700&q=80" alt="Professional barber">
                <div class="barber-info">
                    <h5>Senior Barber</h5>
                    <p>Beard Grooming Specialist</p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="barber-card">
                <img src="https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?auto=format&fit=crop&w=700&q=80" alt="Barber">
                <div class="barber-info">
                    <h5>Style Expert</h5>
                    <p>Modern Grooming Specialist</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-padding gallery-section" id="gallery">
    <div class="section-heading">
        <span class="small-title">OUR WORK</span>
        <h2>Studio Gallery</h2>
        <p>A glimpse of our grooming experience.</p>
    </div>

    <div class="row g-3">
        <div class="col-md-4">
            <img class="gallery-img" src="https://images.unsplash.com/photo- barber?auto=format&fit=crop&w=800&q=80" alt="Studio gallery"
            onerror="this.src='https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&fit=crop&w=800&q=80'">
        </div>
        <div class="col-md-4">
            <img class="gallery-img" src="https://images.unsplash.com/photo-1621605815971-fbc98d665033?auto=format&fit=crop&w=800&q=80" alt="Haircut">
        </div>
        <div class="col-md-4">
            <img class="gallery-img" src="https://images.unsplash.com/photo- barber-shop?auto=format&fit=crop&w=800&q=80" alt="Barber shop"
            onerror="this.src='https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&fit=crop&w=800&q=80'">
        </div>
    </div>
</section>

<section class="club-section">
    <i class="bi bi-gem club-icon"></i>
    <h2>Join The Royal Club</h2>
    <p>Enjoy premium grooming and an experience designed around you.</p>
    <a href="#contact" class="btn royal-btn">Become a Member</a>
</section>

<section class="section-padding contact-section" id="contact">
    <div class="section-heading">
        <span class="small-title">GET IN TOUCH</span>
        <h2>Book Your Appointment</h2>
        <p>Reserve your premium grooming experience today.</p>
    </div>

    <div class="row g-4">

        <div class="col-lg-5">
            <div class="contact-info">
                <h4>Contact Information</h4>

                <div class="contact-item">
                    <i class="bi bi-geo-alt"></i>
                    <span>Karachi, Pakistan</span>
                </div>

                <div class="contact-item">
                    <i class="bi bi-telephone"></i>
                    <span>+92 300 1234567</span>
                </div>

                <div class="contact-item">
                    <i class="bi bi-envelope"></i>
                    <span>info@royalhairstudio.com</span>
                </div>

                <div class="contact-item">
                    <i class="bi bi-clock"></i>
                    <span>Daily: 10 AM – 10 PM</span>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="booking-card">
                <h4>Make A Reservation</h4>

                <?php if($error): ?>
                    <div class="royal-alert error-alert"><?=e($error)?></div>
                <?php endif; ?>

                <?php if($success): ?>
                    <div class="royal-alert"><?=e($success)?></div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
                    <input type="hidden" name="action" value="booking">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <input type="text" name="name" class="form-control" placeholder="Your Full Name" maxlength="100" required>
                        </div>

                        <div class="col-md-6">
                            <input type="tel" name="phone" class="form-control" placeholder="Phone Number" maxlength="30" required>
                        </div>

                        <div class="col-md-6">
                            <select name="service" class="form-select" required>
                                <option value="">Select Service</option>
                                <option>Signature Haircut</option>
                                <option>Royal Beard Sculpting</option>
                                <option>Hair Coloring & Highlights</option>
                                <option>Luxury Facial & Grooming</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <input type="date" name="date" class="form-control" min="<?=date('Y-m-d')?>" required>
                        </div>

                        <div class="col-12">
                            <textarea name="message" class="form-control" rows="4" placeholder="Additional Message"></textarea>
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn royal-btn w-100">
                                <i class="bi bi-calendar-check"></i> Confirm Appointment
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

    </div>
</section>

<?php endif; ?>

<footer>
    <p>© <?=date('Y')?> <span>Royal Hair Studio</span>. All Rights Reserved.</p>
    <a href="?admin=1" class="footer-link">Admin Login</a>
</footer>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const dateInput = document.querySelector('input[type="date"]');

    if (dateInput) {
        dateInput.min = new Date().toISOString().split("T")[0];
    }
});
</script>

</body>
</html>