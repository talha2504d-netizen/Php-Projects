<?php
session_start();

/* ==========================================
   NEXALAB DIGITAL - PREMIUM EDITION
   PHP + MYSQL + BOOTSTRAP
   CHAMPAGNE GOLD & PLATINUM THEME
========================================== */

/* DATABASE CONFIGURATION */
$host = "127.0.0.1";
$port = "3307";
$dbname = "nexalab";
$dbuser = "root";
$dbpass = "";

$success = "";
$error = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;charset=utf8mb4",
        $dbuser,
        $dbpass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

    $pdo->exec("
        CREATE DATABASE IF NOT EXISTS `$dbname`
        CHARACTER SET utf8mb4
        COLLATE utf8mb4_unicode_ci
    ");

    $pdo->exec("USE `$dbname`");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS contacts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            email VARCHAR(150) NOT NULL,
            service VARCHAR(150),
            message TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

} catch (PDOException $e) {
    die("Database Connection Error: " .
        htmlspecialchars($e->getMessage()));
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* CONTACT FORM BACKEND */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {

        $error = "Invalid request. Please refresh the page.";

    } else {

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $service = trim($_POST['service'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (
            $name === '' ||
            strlen($name) > 150 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 150 ||
            $message === '' ||
            strlen($message) > 5000
        ) {

            $error = "Please enter valid contact information.";

        } else {

            try {

                $stmt = $pdo->prepare("
                    INSERT INTO contacts
                    (name, email, service, message)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $name,
                    $email,
                    $service,
                    $message
                ]);

                $success = "Thank you! Your message has been received.";

            } catch (PDOException $ex) {

                $error = "Unable to submit your message. Please try again.";

            }
        }
    }
}

/* FEATURED PROJECTS */

$projects = [

    [
        "Waffle Website",
        "A modern and attractive website experience for a premium waffle brand.",
        "Food & Restaurant",
        "PHP · MySQL · Bootstrap",
        "https://images.unsplash.com/photo-1562376552-0d160a2f238d?w=900"
    ],

    [
        "Smart Accessories",
        "A stylish online store for modern gadgets and smart accessories.",
        "Technology Store",
        "PHP · MySQL · Bootstrap",
        "https://images.unsplash.com/photo-1468495244123-6c6c332eeece?w=900"
    ],

    [
        "Restaurant Website",
        "A professional restaurant website with an elegant menu and booking experience.",
        "Restaurant",
        "HTML · CSS · JavaScript · PHP",
        "https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=900"
    ],

    [
        "Taste House",
        "An online food ordering experience with a modern menu and checkout interface.",
        "Food Ordering",
        "PHP · MySQL · JavaScript",
        "https://images.unsplash.com/photo-1555396273-367ea4eb4db5?w=900"
    ],

    [
        "Give Aid",
        "A donation-focused platform designed to connect people with meaningful causes.",
        "Donation Platform",
        "HTML · CSS · PHP · MySQL",
        "https://images.unsplash.com/photo-1469571486292-0ba58a3f068b?w=900"
    ]

];

$services = [
    ["fa-code","Website Development","Modern, responsive and professional websites for businesses."],
    ["fa-cart-shopping","E-Commerce Solutions","Complete online shopping experiences and digital stores."],
    ["fa-laptop-code","Web Applications","Functional web applications designed around your workflow."],
    ["fa-pen-ruler","UI/UX Design","Beautiful and user-friendly digital interfaces."],
    ["fa-database","Database Solutions","Secure and organized database development and integration."],
    ["fa-bullhorn","Digital Marketing","Digital strategies to improve your brand presence."]
];

$technologies = [
    "HTML5","CSS3","JavaScript","jQuery",
    "Bootstrap","React.js","Angular",
    "PHP","Laravel","Node.js","Python",
    "C#","ASP.NET Core","Java",
    "MySQL","SQL Server","MongoDB",
    "PostgreSQL","XML","JSON",
    "WordPress","REST API","Git","GitHub"
];

?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>NEXALAB DIGITAL | Premium Digital Solutions</title>

<meta name="description" content="NexaLab Digital builds premium websites, software solutions, e-commerce platforms and modern digital experiences.">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Playfair+Display:wght@600;700;800&family=Orbitron:wght@600;700;800&display=swap" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

<style>

/* ==========================================
   01. PREMIUM DESIGN SYSTEM
========================================== */

:root {
    --bg: #090B10;
    --bg2: #11151D;
    --bg3: #171B24;
    --card: #171B24;

    --gold: #C5A66A;
    --platinum: #87939C;
    --gold-light: var(--platinum);
    --gold-dark: var(--platinum);

    --white: #F3EFE6;
    --muted: #A6A6A2;
    --border: rgba(197,166,106,.23);

    --shadow: 0 15px 45px rgba(0,0,0,.3);
    --gold-shadow: 0 8px 30px rgba(197,166,106,.12);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    scroll-behavior: smooth;
}

body {
    background: var(--bg);
    color: var(--white);
    font-family: 'Inter', sans-serif;
    overflow-x: hidden;
}

a {
    text-decoration: none;
}

img {
    max-width: 100%;
}

section {
    padding: 105px 0;
    scroll-margin-top: 80px;
}

.container {
    max-width: 1190px;
}

::selection {
    background: var(--gold);
    color: #090B10;
}

/* ==========================================
   02. COMMON ELEMENTS
========================================== */

.section-label {
    color: var(--gold);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 3px;
    text-transform: uppercase;
}

.section-title {
    font-size: clamp(31px,4.5vw,46px);
    font-weight: 900;
    margin-top: 15px;
    letter-spacing: -1.5px;
}

.section-description {
    max-width: 650px;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.9;
    margin: 16px auto 0;
}

.gradient-text {
    background: linear-gradient(
        100deg,
        #87939C,
        #C5A66A,
        #87939C
    );
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.primary-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 14px 23px;
    border-radius: 7px;
    background: linear-gradient(120deg,#C5A66A,#87939C);
    color: #11100C;
    font-size: 12px;
    font-weight: 800;
    border: 1px solid #87939C;
    transition: .35s;
    cursor: pointer;
}

.primary-btn:hover {
    transform: translateY(-3px);
    background: linear-gradient(120deg,#87939C,#C5A66A);
    color: #090B10;
    box-shadow: 0 10px 30px rgba(197,166,106,.22);
}

.outline-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 13px 22px;
    border-radius: 7px;
    border: 1px solid var(--gold-dark);
    color: var(--white);
    font-size: 12px;
    font-weight: 700;
    transition: .3s;
}

.outline-btn:hover {
    background: var(--gold);
    color: #090B10;
    border-color: var(--gold);
}

/* ==========================================
   03. TOP ANNOUNCEMENT BAR
========================================== */

.topbar {
    text-align: center;
    padding: 9px 12px;
    background: var(--bg2);
    border-bottom: 1px solid rgba(197,166,106,.2);
    color: var(--platinum);
    font-size: 10px;
    letter-spacing: .7px;
}

/* ==========================================
   04. NAVIGATION BAR
========================================== */

.navbar {
    background: rgba(9,11,16,.97);
    backdrop-filter: blur(18px);
    border-bottom: 1px solid var(--border);
    padding: 15px 0;
    position: sticky;
    top: 0;
    z-index: 1000;
}

.brand {
    display: flex;
    align-items: center;
    gap: 11px;
}

.brand-symbol {
    width: 46px;
    height: 46px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--gold-light);
    background: linear-gradient(145deg,#292116,#11151D);
    border: 1px solid var(--gold);
    font-family: 'Orbitron', sans-serif;
    font-size: 25px;
    font-weight: 900;
    box-shadow: 0 0 22px rgba(197,166,106,.12);
}

.brand-name {
    font-size: 20px;
    font-weight: 900;
    letter-spacing: 1px;
    color: white;
    line-height: 1.1;
}

.brand small {
    color: var(--gold);
    letter-spacing: 4px;
    font-size: 9px;
    font-weight: 800;
}

.navbar-nav .nav-link {
    color: #D6D1C7 !important;
    font-size: 11px;
    font-weight: 600;
    margin: 0 6px;
    transition: .3s;
}

.navbar-nav .nav-link:hover {
    color: var(--gold-light) !important;
}

.navbar-toggler {
    border-color: var(--gold);
}

.navbar-toggler-icon {
    filter: invert(1);
}

/* ==========================================
   05. HERO SECTION
========================================== */

.hero {
    min-height: 640px;
    display: flex;
    align-items: center;
    position: relative;
    overflow: hidden;

    background:
        radial-gradient(
            ellipse at 82% 45%,
            rgba(197,166,106,.15),
            transparent 34%
        ),
        radial-gradient(
            ellipse at 10% 90%,
            rgba(197,166,106,.06),
            transparent 35%
        ),
        linear-gradient(120deg,#090B10,#151820);
}

.hero::before {
    content: "";
    position: absolute;
    inset: 0;

    background-image:
        linear-gradient(rgba(197,166,106,.035) 1px,transparent 1px),
        linear-gradient(90deg,rgba(197,166,106,.035) 1px,transparent 1px);

    background-size: 55px 55px;
    mask-image: linear-gradient(to right,transparent,black);
}

.hero-content {
    position: relative;
    z-index: 2;
    padding: 70px 0;
}

.hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    color: var(--gold-light);
    background: rgba(197,166,106,.08);
    border: 1px solid rgba(197,166,106,.35);
    padding: 10px 16px;
    border-radius: 30px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1px;
    margin-bottom: 26px;
}

.hero h1 {
    font-size: clamp(40px,5.7vw,70px);
    font-weight: 900;
    letter-spacing: -3px;
    line-height: 1.09;
    max-width: 650px;
}

.hero p {
    color: #B5B2AA;
    line-height: 2;
    font-size: 13px;
    max-width: 530px;
    margin: 24px 0 30px;
}

.hero-image-wrap {
    position: relative;
    z-index: 2;
    padding: 20px;
}

.hero-image {
    width: 100%;
    max-width: 540px;
    border-radius: 16px;
    object-fit: cover;
    filter: sepia(.15) saturate(.8);
    animation: floatImage 6s ease-in-out infinite;
    box-shadow: 0 25px 60px rgba(0,0,0,.35);
    border: 1px solid rgba(197,166,106,.22);
}

@keyframes floatImage {
    0%,100% { transform: translateY(0); }
    50% { transform: translateY(-12px); }
}

.hero-bottom {
    display: flex;
    gap: 22px;
    flex-wrap: wrap;
    margin-top: 35px;
    color: #B8B3A8;
    font-size: 10px;
}

.hero-bottom i {
    color: var(--gold);
    margin-right: 6px;
}

/* ==========================================
   06. STATISTICS
========================================== */

.stats-section {
    padding: 35px 0;
    background: #11151D;
    border-top: 1px solid var(--border);
    border-bottom: 1px solid var(--border);
}

.stat-box {
    text-align: center;
    padding: 13px;
}

.stat-box h2 {
    color: var(--gold-light);
    font-size: 35px;
    font-weight: 900;
}

.stat-box p {
    color: var(--muted);
    font-size: 10px;
    margin: 0;
    letter-spacing: .5px;
}

/* ==========================================
   07. ABOUT SECTION
========================================== */

.about-section {
    background: var(--bg);
}

.about-box {
    background: linear-gradient(145deg,#1B1D23,#11151D);
    border: 1px solid var(--border);
    border-radius: 15px;
    padding: 36px;
    height: 100%;
    box-shadow: var(--shadow);
}

.about-box p {
    color: var(--muted);
    font-size: 12px;
    line-height: 2;
}

.about-feature {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    margin-top: 22px;
}

.about-feature i {
    color: var(--gold);
    font-size: 19px;
    margin-top: 3px;
}

.about-feature h6 {
    font-size: 13px;
    margin-bottom: 5px;
    color: var(--white);
}

.about-feature span {
    font-size: 10px;
    color: var(--muted);
}

.about-visual {
    min-height: 340px;
    border-radius: 15px;
    border: 1px solid var(--border);
    background:
        linear-gradient(rgba(9,11,16,.48),rgba(9,11,16,.85)),
        url('https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=1000') center/cover;
    display: flex;
    align-items: flex-end;
    padding: 30px;
    overflow: hidden;
}

.about-visual h3 {
    font-family: 'Playfair Display',serif;
    font-size: 32px;
    color: var(--platinum);
}

/* ==========================================
   08. SERVICES SECTION
========================================== */

.services-section {
    background: #11151D;
}

.service-card {
    background: linear-gradient(145deg,#1B1D23,#131720);
    border: 1px solid rgba(197,166,106,.18);
    border-radius: 13px;
    padding: 30px 25px;
    height: 100%;
    transition: .35s;
}

.service-card:hover {
    transform: translateY(-8px);
    border-color: var(--gold);
    box-shadow: var(--gold-shadow);
}

.service-icon {
    width: 52px;
    height: 52px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
    color: var(--gold-light);
    background: rgba(197,166,106,.1);
    border: 1px solid rgba(197,166,106,.22);
    margin-bottom: 23px;
}

.service-card h5 {
    font-size: 15px;
    font-weight: 800;
    color: var(--white);
}

.service-card p {
    color: var(--muted);
    font-size: 11px;
    line-height: 1.9;
    margin: 12px 0 0;
}

/* ==========================================
   09. TECHNOLOGY STACK
========================================== */

.tech-section {
    background: var(--bg);
}

.tech-list {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 13px;
    margin-top: 40px;
}

.tech-item {
    padding: 14px 21px;
    border: 1px solid rgba(197,166,106,.27);
    background: linear-gradient(145deg,#1A1D24,#11151D);
    color: var(--platinum);
    border-radius: 7px;
    font-size: 11px;
    font-weight: 700;
    transition: .3s;
}

.tech-item:hover {
    background: var(--gold);
    color: #11100C;
    border-color: var(--gold);
    transform: translateY(-4px);
}

/* ==========================================
   10. FEATURED PROJECTS
========================================== */

.projects-section {
    background:
        radial-gradient(ellipse at 90% 10%,rgba(197,166,106,.08),transparent 30%),
        #0D1017;
}

.project-card {
    background: #171B24;
    border: 1px solid rgba(197,166,106,.2);
    border-radius: 13px;
    overflow: hidden;
    height: 100%;
    transition: .35s;
}

.project-card:hover {
    transform: translateY(-8px);
    border-color: var(--gold);
    box-shadow: 0 15px 40px rgba(0,0,0,.35);
}

.project-image {
    height: 210px;
    position: relative;
    overflow: hidden;
    background: #171B24;
}

.project-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: .5s;
}

.project-card:hover .project-image img {
    transform: scale(1.08);
}

.project-category {
    position: absolute;
    top: 14px;
    left: 14px;
    padding: 7px 12px;
    background: rgba(9,11,16,.9);
    color: var(--gold-light);
    border: 1px solid rgba(197,166,106,.4);
    border-radius: 30px;
    font-size: 9px;
    font-weight: 700;
}

.project-info {
    padding: 23px;
}

.project-info h5 {
    font-size: 16px;
    font-weight: 800;
    margin-bottom: 11px;
    color: var(--white);
}

.project-info p {
    color: var(--muted);
    font-size: 11px;
    line-height: 1.9;
    min-height: 43px;
}

.project-tags {
    color: var(--platinum);
    font-size: 9px;
    margin: 16px 0 18px;
}

.project-link {
    color: var(--gold-light);
    font-size: 11px;
    font-weight: 800;
    transition: .3s;
}

.project-link:hover {
    color: white;
}

/* ==========================================
   11. DEVELOPMENT PROCESS
========================================== */

.process-section {
    background: var(--bg);
}

.process-card {
    border-left: 2px solid var(--gold);
    padding: 15px 20px;
    margin-bottom: 20px;
    background: linear-gradient(90deg,rgba(197,166,106,.08),transparent);
}

.process-card small {
    color: var(--gold);
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 2px;
}

.process-card h5 {
    font-size: 15px;
    margin: 9px 0;
}

.process-card p {
    color: var(--muted);
    font-size: 11px;
    line-height: 1.8;
    margin: 0;
}

/* ==========================================
   12. INSIGHTS SECTION
========================================== */

.insights-section {
    background: #11151D;
}

.insight-card {
    background: linear-gradient(145deg,#1A1D24,#12161F);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 28px;
    height: 100%;
    transition: .3s;
}

.insight-card:hover {
    border-color: var(--gold);
    transform: translateY(-5px);
}

.insight-card i {
    color: var(--gold-light);
    font-size: 25px;
    margin-bottom: 20px;
}

.insight-card h5 {
    font-size: 14px;
    font-weight: 800;
}

.insight-card p {
    color: var(--muted);
    font-size: 11px;
    line-height: 1.9;
    margin-top: 12px;
}

/* ==========================================
   13. CONTACT SECTION
========================================== */

.contact-section {
    background:
        radial-gradient(ellipse at 10% 80%,rgba(197,166,106,.08),transparent 35%),
        var(--bg);
}

.contact-box {
    background: linear-gradient(145deg,#191D26,#11151D);
    border: 1px solid var(--border);
    border-radius: 15px;
    padding: 35px;
    height: 100%;
    box-shadow: var(--shadow);
}

.contact-detail {
    display: flex;
    gap: 15px;
    align-items: center;
    margin: 28px 0;
}

.contact-detail i {
    color: var(--gold-light);
    font-size: 20px;
    width: 28px;
}

.contact-detail span {
    display: block;
    color: var(--muted);
    font-size: 10px;
    margin-bottom: 5px;
}

.contact-detail h6 {
    color: var(--white);
    font-size: 12px;
    margin: 0;
    word-break: break-word;
}

.form-control,
.form-select {
    background: #0D1119 !important;
    border: 1px solid rgba(197,166,106,.2) !important;
    color: white !important;
    padding: 14px 15px;
    border-radius: 7px;
    font-size: 11px;
}

.form-control:focus,
.form-select:focus {
    border-color: var(--gold) !important;
    box-shadow: 0 0 0 3px rgba(197,166,106,.08) !important;
}

.form-control::placeholder {
    color: #85847E;
}

.form-select option {
    background: #11151D;
    color: white;
}

.social-links {
    display: flex;
    gap: 10px;
    margin-top: 25px;
}

.social-links a {
    width: 38px;
    height: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(197,166,106,.3);
    border-radius: 8px;
    color: var(--gold-light);
    transition: .3s;
}

.social-links a:hover {
    background: var(--gold);
    color: #090B10;
}

/* ==========================================
   14. FOOTER
========================================== */

footer {
    background: #050609;
    border-top: 1px solid rgba(197,166,106,.22);
    padding: 55px 0 20px;
}

.footer-text {
    color: var(--muted);
    font-size: 11px;
    line-height: 2;
    max-width: 350px;
    margin-top: 18px;
}

.footer-heading {
    color: var(--white);
    font-size: 13px;
    font-weight: 800;
    margin-bottom: 20px;
}

.footer-links a {
    display: block;
    color: var(--muted);
    font-size: 11px;
    margin-bottom: 13px;
    transition: .3s;
}

.footer-links a:hover {
    color: var(--gold-light);
    padding-left: 4px;
}

.copyright {
    border-top: 1px solid rgba(197,166,106,.13);
    text-align: center;
    padding-top: 20px;
    margin-top: 40px;
    color: #85847E;
    font-size: 10px;
    line-height: 2;
}

/* ==========================================
   15. SCROLL ANIMATIONS
========================================== */

.reveal {
    opacity: 0;
    transform: translateY(25px);
    transition: .75s ease;
}

.reveal.active {
    opacity: 1;
    transform: translateY(0);
}

/* ==========================================
   16. RESPONSIVE DESIGN
========================================== */

@media(max-width:991px) {

    .navbar-nav {
        padding-top: 15px;
    }

    .navbar-nav .nav-link {
        padding: 10px 0;
    }

    .hero {
        text-align: center;
    }

    .hero h1,
    .hero p {
        margin-left: auto;
        margin-right: auto;
    }

    .hero-bottom {
        justify-content: center;
    }

    .hero-image {
        max-width: 440px;
        margin: 25px auto;
    }

    .hero-image-wrap {
        padding: 0 20px 45px;
    }
}

@media(max-width:576px) {

    section {
        padding: 75px 0;
    }

    .hero {
        min-height: auto;
    }

    .hero h1 {
        letter-spacing: -1.5px;
    }

    .hero-content {
        padding: 60px 0 30px;
    }

    .hero-bottom {
        gap: 15px;
    }

    .about-box,
    .contact-box {
        padding: 23px;
    }

    .project-image {
        height: 190px;
    }

    .stat-box h2 {
        font-size: 27px;
    }

    .tech-item {
        padding: 11px 14px;
        font-size: 10px;
    }

    .brand-name {
        font-size: 17px;
    }

}

/* REDUCED MOTION */

@media(prefers-reduced-motion:reduce) {
    *,
    *::before,
    *::after {
        scroll-behavior: auto !important;
        animation-duration: .01ms !important;
        transition-duration: .01ms !important;
    }
}

</style>

</head>

<body>

<!-- ==========================================
     TOP BAR
========================================== -->

<div class="topbar">
    <i class="fa-solid fa-crown me-2"></i>
    ENGINEERING THE FUTURE
    &nbsp; • &nbsp; WEB DEVELOPMENT
    &nbsp; • &nbsp; DIGITAL INNOVATION
</div>

<!-- ==========================================
     NAVBAR
========================================== -->

<nav class="navbar navbar-expand-lg">

<div class="container">

    <a class="brand" href="#home">

        <div class="brand-symbol">N</div>

        <div>
            <div class="brand-name">NEXALAB</div>
            <small>DIGITAL</small>
        </div>

    </a>

    <button class="navbar-toggler"
        type="button"
        data-bs-toggle="collapse"
        data-bs-target="#mainNav">

        <span class="navbar-toggler-icon"></span>

    </button>

    <div class="collapse navbar-collapse" id="mainNav">

        <ul class="navbar-nav ms-auto align-items-lg-center">

            <li class="nav-item">
                <a class="nav-link" href="#home">Home</a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="#about">About</a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="#services">Services</a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="#tech">Tech Stack</a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="#projects">Our Work</a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="#insights">Insights</a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="#contact">Contact</a>
            </li>

            <li class="nav-item ms-lg-3 mt-3 mt-lg-0">
                <a href="#contact" class="primary-btn">
                    Get a Quote
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>
            </li>

        </ul>

    </div>

</div>
</nav>

<!-- ==========================================
     HERO SECTION
========================================== -->

<section class="hero" id="home">

<div class="container">

<div class="row align-items-center">

    <div class="col-lg-6 hero-content">

        <div class="hero-badge">
            <i class="fa-solid fa-star"></i>
            CREATIVITY MEETS TECHNOLOGY
        </div>

        <h1>
            BUILDING<br>
            DIGITAL <span class="gradient-text">REVOLUTIONS.</span>
        </h1>

        <p>
            We engineer modern websites, powerful software solutions
            and exceptional digital experiences that help businesses
            grow and succeed in the digital world.
        </p>

        <div class="d-flex gap-3 flex-wrap">

            <a href="#projects" class="primary-btn">
                Explore Projects
                <i class="fa-solid fa-arrow-right"></i>
            </a>

            <a href="#services" class="outline-btn">
                Our Services
            </a>

        </div>

        <div class="hero-bottom">

            <span>
                <i class="fa-solid fa-code"></i>
                Modern Development
            </span>

            <span>
                <i class="fa-solid fa-shield-halved"></i>
                Quality Solutions
            </span>

            <span>
                <i class="fa-solid fa-gem"></i>
                Premium Design
            </span>

        </div>

    </div>

    <div class="col-lg-6 hero-image-wrap text-center">

        <img
            src="https://images.unsplash.com/photo-1677442136019-21780ecad995?w=1100"
            alt="NexaLab Digital Technology"
            class="hero-image">

    </div>

</div>
</div>
</section>

<!-- ==========================================
     STATISTICS
========================================== -->

<div class="stats-section">

<div class="container">

<div class="row">

    <div class="col-6 col-lg-3 stat-box">
        <h2>06+</h2>
        <p>FEATURED PROJECTS</p>
    </div>

    <div class="col-6 col-lg-3 stat-box">
        <h2>24+</h2>
        <p>TECHNOLOGIES</p>
    </div>

    <div class="col-6 col-lg-3 stat-box">
        <h2>100%</h2>
        <p>COMMITMENT</p>
    </div>

    <div class="col-6 col-lg-3 stat-box">
        <h2>24/7</h2>
        <p>DIGITAL INNOVATION</p>
    </div>

</div>

</div>
</div>

<!-- ==========================================
     ABOUT
========================================== -->

<section class="about-section" id="about">

<div class="container">

<div class="row align-items-center g-4">

    <div class="col-lg-6 reveal">

        <span class="section-label">ABOUT NEXALAB</span>

        <h2 class="section-title">
            Technology Meets
            <span class="gradient-text">Creativity.</span>
        </h2>

        <p class="section-description" style="margin-left:0">

            NEXALAB DIGITAL is focused on building modern digital
            experiences through creative design, advanced development
            and innovative technology.

            We transform ideas into powerful online solutions
            designed for performance, usability and growth.

        </p>

        <div class="about-feature">

            <i class="fa-solid fa-circle-check"></i>

            <div>
                <h6>Modern & Responsive Design</h6>
                <span>Beautiful experiences across desktop, tablet and mobile.</span>
            </div>

        </div>

        <div class="about-feature">

            <i class="fa-solid fa-circle-check"></i>

            <div>
                <h6>Reliable Development</h6>
                <span>Clean code and functional digital solutions.</span>
            </div>

        </div>

        <div class="about-feature">

            <i class="fa-solid fa-circle-check"></i>

            <div>
                <h6>Future-Ready Technology</h6>
                <span>Modern tools and scalable development practices.</span>
            </div>

        </div>

    </div>

    <div class="col-lg-6 reveal">

        <div class="about-visual">

            <div>
                <span class="section-label">OUR VISION</span>

                <h3>
                    Creating What's<br>
                    Next.
                </h3>

            </div>

        </div>

    </div>

</div>
</div>
</section>

<!-- ==========================================
     SERVICES
========================================== -->

<section class="services-section" id="services">

<div class="container">

    <div class="text-center mb-5 reveal">

        <span class="section-label">WHAT WE DELIVER</span>

        <h2 class="section-title">
            Our <span class="gradient-text">Services.</span>
        </h2>

        <p class="section-description">
            Powerful digital services to take your business forward.
        </p>

    </div>

    <div class="row g-4">

        <?php foreach ($services as $service): ?>

        <div class="col-md-6 col-lg-4 reveal">

            <div class="service-card">

                <div class="service-icon">
                    <i class="fa-solid <?= e($service[0]) ?>"></i>
                </div>

                <h5><?= e($service[1]) ?></h5>

                <p><?= e($service[2]) ?></p>

            </div>

        </div>

        <?php endforeach; ?>

    </div>

</div>
</section>

<!-- ==========================================
     TECHNOLOGY STACK
========================================== -->

<section class="tech-section" id="tech">

<div class="container text-center">

    <span class="section-label">POWERED BY TECHNOLOGY</span>

    <h2 class="section-title">
        Our <span class="gradient-text">Tech Stack.</span>
    </h2>

    <p class="section-description">
        Modern tools and technologies for building digital solutions.
    </p>

    <div class="tech-list">

        <?php foreach ($technologies as $technology): ?>

            <div class="tech-item">
                <?= e($technology) ?>
            </div>

        <?php endforeach; ?>

    </div>

</div>
</section>

<!-- ==========================================
     FEATURED PROJECTS
========================================== -->

<section class="projects-section" id="projects">

<div class="container">

    <div class="text-center mb-5 reveal">

        <span class="section-label">OUR CREATIVE PORTFOLIO</span>

        <h2 class="section-title">
            Featured <span class="gradient-text">Projects.</span>
        </h2>

        <p class="section-description">
            Explore selected digital projects showcasing our design
            and development capabilities.
        </p>

    </div>

    <div class="row g-4">

        <?php foreach ($projects as $project): ?>

        <div class="col-md-6 col-lg-4 reveal">

            <div class="project-card">

                <div class="project-image">

                    <img
                        src="<?= e($project[4]) ?>"
                        alt="<?= e($project[0]) ?>"
                        loading="lazy">

                    <span class="project-category">
                        <?= e($project[2]) ?>
                    </span>

                </div>

                <div class="project-info">

                    <h5>
                        <?= e($project[0]) ?>
                    </h5>

                    <p>
                        <?= e($project[1]) ?>
                    </p>

                    <div class="project-tags">
                        <i class="fa-solid fa-code me-1"></i>
                        <?= e($project[3]) ?>
                    </div>

                    <a
                        href="#contact"
                        class="project-link"
                        onclick="selectProject('<?= e($project[0]) ?>')">

                        Discuss This Project
                        <i class="fa-solid fa-arrow-right ms-1"></i>

                    </a>

                </div>

            </div>

        </div>

        <?php endforeach; ?>

    </div>

</div>
</section>

<!-- ==========================================
     DEVELOPMENT PROCESS
========================================== -->

<section class="process-section" id="process">

<div class="container">

    <div class="text-center mb-5 reveal">

        <span class="section-label">HOW WE WORK</span>

        <h2 class="section-title">
            Our Development <span class="gradient-text">Process.</span>
        </h2>

        <p class="section-description">
            A structured approach to turning ideas into digital products.
        </p>

    </div>

    <div class="row g-4">

        <div class="col-lg-3 col-md-6 reveal">

            <div class="process-card">
                <small>STEP 01</small>
                <h5>Discovery</h5>
                <p>Understanding your goals, ideas and requirements.</p>
            </div>

        </div>

        <div class="col-lg-3 col-md-6 reveal">

            <div class="process-card">
                <small>STEP 02</small>
                <h5>Design</h5>
                <p>Planning the layout and creating the user experience.</p>
            </div>

        </div>

        <div class="col-lg-3 col-md-6 reveal">

            <div class="process-card">
                <small>STEP 03</small>
                <h5>Development</h5>
                <p>Building the frontend, backend and database.</p>
            </div>

        </div>

        <div class="col-lg-3 col-md-6 reveal">

            <div class="process-card">
                <small>STEP 04</small>
                <h5>Delivery</h5>
                <p>Testing, refining and preparing the final product.</p>
            </div>

        </div>

    </div>

</div>
</section>

<!-- ==========================================
     INSIGHTS
========================================== -->

<section class="insights-section" id="insights">

<div class="container">

    <div class="text-center mb-5 reveal">

        <span class="section-label">LATEST INSIGHTS</span>

        <h2 class="section-title">
            Explore <span class="gradient-text">Innovation.</span>
        </h2>

        <p class="section-description">
            Discover ideas and trends shaping the digital world.
        </p>

    </div>

    <div class="row g-4">

        <div class="col-md-4 reveal">

            <div class="insight-card">

                <i class="fa-solid fa-code"></i>

                <h5>Modern Web Development</h5>

                <p>
                    Discover how modern technologies help create
                    better websites and applications.
                </p>

            </div>

        </div>

        <div class="col-md-4 reveal">

            <div class="insight-card">

                <i class="fa-solid fa-brain"></i>

                <h5>Artificial Intelligence</h5>

                <p>
                    Explore the role of intelligent technology
                    in the future of digital experiences.
                </p>

            </div>

        </div>

        <div class="col-md-4 reveal">

            <div class="insight-card">

                <i class="fa-solid fa-mobile-screen"></i>

                <h5>Responsive Design</h5>

                <p>
                    Learn why responsive design is essential
                    for today's digital products.
                </p>

            </div>

        </div>

    </div>

</div>
</section>

<!-- ==========================================
     CONTACT
========================================== -->

<section class="contact-section" id="contact">

<div class="container">

    <div class="text-center mb-5 reveal">

        <span class="section-label">LET'S BUILD SOMETHING GREAT</span>

        <h2 class="section-title">
            Start Your <span class="gradient-text">Project.</span>
        </h2>

        <p class="section-description">
            Have an idea? Tell us about it and let's make it happen.
        </p>

    </div>

    <div class="row g-4">

        <div class="col-lg-5 reveal">

            <div class="contact-box">

                <h4 class="mb-3">Let's Connect</h4>

                <p style="color:var(--muted);font-size:11px;line-height:2">
                    We're ready to discuss your next website,
                    application or digital project.
                </p>

                <div class="contact-detail">

                    <i class="fa-solid fa-envelope"></i>

                    <div>
                        <span>Email</span>
                        <h6>hello@nexalabdigital.com</h6>
                    </div>

                </div>

                <div class="contact-detail">

                    <i class="fa-solid fa-globe"></i>

                    <div>
                        <span>Website</span>
                        <h6>NexaLab Digital</h6>
                    </div>

                </div>

                <div class="contact-detail">

                    <i class="fa-solid fa-location-dot"></i>

                    <div>
                        <span>Location</span>
                        <h6>Karachi, Pakistan</h6>
                    </div>

                </div>

                <div class="social-links">

                    <a href="#contact" aria-label="Facebook">
                        <i class="fa-brands fa-facebook-f"></i>
                    </a>

                    <a href="#contact" aria-label="Instagram">
                        <i class="fa-brands fa-instagram"></i>
                    </a>

                    <a href="#contact" aria-label="LinkedIn">
                        <i class="fa-brands fa-linkedin-in"></i>
                    </a>

                    <a href="#contact" aria-label="GitHub">
                        <i class="fa-brands fa-github"></i>
                    </a>

                </div>

            </div>

        </div>

        <div class="col-lg-7 reveal">

            <div class="contact-box">

                <?php if ($success): ?>

                    <div class="alert alert-success">
                        <?= e($success) ?>
                    </div>

                <?php endif; ?>

                <?php if ($error): ?>

                    <div class="alert alert-danger">
                        <?= e($error) ?>
                    </div>

                <?php endif; ?>

                <form method="POST" action="#contact">

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= e($_SESSION['csrf']) ?>">

                    <div class="row g-3">

                        <div class="col-md-6">

                            <input
                                type="text"
                                name="name"
                                class="form-control"
                                placeholder="Your Full Name"
                                maxlength="150"
                                required>

                        </div>

                        <div class="col-md-6">

                            <input
                                type="email"
                                name="email"
                                class="form-control"
                                placeholder="Your Email Address"
                                maxlength="150"
                                required>

                        </div>

                        <div class="col-12">

                            <select
                                name="service"
                                id="serviceSelect"
                                class="form-select">

                                <option value="">Select a Service</option>

                                <option>Website Development</option>
                                <option>E-Commerce Development</option>
                                <option>Web Application</option>
                                <option>UI/UX Design</option>
                                <option>Database Development</option>
                                <option>Digital Marketing</option>
                                <option>Other</option>

                            </select>

                        </div>

                        <div class="col-12">

                            <textarea
                                name="message"
                                class="form-control"
                                rows="5"
                                maxlength="5000"
                                placeholder="Tell us about your project..."
                                required></textarea>

                        </div>

                        <div class="col-12">

                            <button type="submit" class="primary-btn w-100">

                                Send Your Message
                                <i class="fa-solid fa-paper-plane"></i>

                            </button>

                        </div>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>
</section>

<!-- ==========================================
     FOOTER
========================================== -->

<footer>

<div class="container">

    <div class="row g-4">

        <div class="col-lg-4">

            <a class="brand" href="#home">

                <div class="brand-symbol">N</div>

                <div>
                    <div class="brand-name">NEXALAB</div>
                    <small>DIGITAL</small>
                </div>

            </a>

            <p class="footer-text">
                Engineering the future through innovative technology,
                creative design and powerful digital solutions.
            </p>

        </div>

        <div class="col-6 col-lg-2">

            <h6 class="footer-heading">Quick Links</h6>

            <div class="footer-links">
                <a href="#home">Home</a>
                <a href="#about">About</a>
                <a href="#services">Services</a>
                <a href="#projects">Our Work</a>
                <a href="#contact">Contact</a>
            </div>

        </div>

        <div class="col-6 col-lg-3">

            <h6 class="footer-heading">Our Services</h6>

            <div class="footer-links">
                <a href="#services">Web Development</a>
                <a href="#services">E-Commerce</a>
                <a href="#services">Web Applications</a>
                <a href="#services">UI/UX Design</a>
                <a href="#services">Digital Solutions</a>
            </div>

        </div>

        <div class="col-lg-3">

            <h6 class="footer-heading">Explore More</h6>

            <div class="footer-links">
                <a href="#projects">Featured Projects</a>
                <a href="#tech">Technologies</a>
                <a href="#process">Our Process</a>
                <a href="#insights">Insights</a>
                <a href="#contact">Get a Quote</a>
            </div>

        </div>

    </div>

    <div class="copyright">

        © <?= date('Y') ?> NEXALAB DIGITAL. All Rights Reserved.

        <br>

        ENGINEERING THE FUTURE.

    </div>

</div>
</footer>

<!-- ==========================================
     JAVASCRIPT
========================================== -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

/* MOBILE NAVIGATION */

document.querySelectorAll('.navbar-nav .nav-link').forEach(link => {

    link.addEventListener('click', () => {

        const menu = document.getElementById('mainNav');

        if (menu.classList.contains('show')) {
            bootstrap.Collapse.getOrCreateInstance(menu).hide();
        }

    });

});

/* SCROLL REVEAL */

const observer = new IntersectionObserver(entries => {

    entries.forEach(entry => {

        if (entry.isIntersecting) {

            entry.target.classList.add('active');

            observer.unobserve(entry.target);

        }

    });

}, {
    threshold: 0.12
});

document.querySelectorAll('.reveal').forEach(element => {
    observer.observe(element);
});

/* PROJECT CONTACT PREFILL */

function selectProject(projectName) {

    const message = document.querySelector('textarea[name="message"]');

    const service = document.getElementById('serviceSelect');

    if (message) {
        message.value = "I would like to discuss the project: " + projectName;
    }

    if (service) {
        service.value = "Website Development";
    }

}

</script>

</body>
</html>