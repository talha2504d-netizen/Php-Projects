<?php
ob_start();
session_start();

/* =====================================================
   MARTIFY - COMPLETE SINGLE FILE E-COMMERCE WEBSITE
   FRONTEND + BACKEND + DATABASE
===================================================== */

/* AUTOMATIC PROJECT URL */
$baseUrl = $_SERVER['SCRIPT_NAME'];

function pageUrl($page = 'home', $params = []) {
    global $baseUrl;

    if ($page !== 'home') {
        $params = array_merge(['page' => $page], $params);
    }

    $query = http_build_query($params);
    return $baseUrl . ($query ? '?' . $query : '');
}

/* =====================================================
   DATABASE CONFIGURATION
===================================================== */

$host = "127.0.0.1";
$port = "3307";
$dbname = "martify";
$dbuser = "root";
$dbpass = "";

/* DATABASE CONNECTION */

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

} catch (PDOException $e) {
    die("Database Connection Error: " .
        htmlspecialchars($e->getMessage()));
}

/* =====================================================
   DATABASE TABLES
===================================================== */

$pdo->exec("
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer','admin') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$pdo->exec("
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$pdo->exec("
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    old_price DECIMAL(10,2) DEFAULT NULL,
    image TEXT,
    stock INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
        ON DELETE SET NULL
)");

$pdo->exec("
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    address TEXT NOT NULL,
    phone VARCHAR(30) NOT NULL,
    payment_method VARCHAR(50) DEFAULT 'COD',
    status VARCHAR(50) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
)");

$pdo->exec("
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NULL,
    product_name VARCHAR(200) NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id)
        ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
        ON DELETE SET NULL
)");

/* =====================================================
   DEFAULT CATEGORIES
===================================================== */

$categories = [
    "Fashion & Apparel",
    "Tech & Gadgets",
    "Home & Living",
    "Beauty & Personal Care"
];

foreach ($categories as $category) {
    $stmt = $pdo->prepare(
        "INSERT IGNORE INTO categories (name) VALUES (?)"
    );
    $stmt->execute([$category]);
}

/* =====================================================
   DEFAULT DEMO PRODUCTS WITH IMAGES
===================================================== */

$totalProducts = (int)$pdo->query(
    "SELECT COUNT(*) FROM products"
)->fetchColumn();

if ($totalProducts === 0) {

    $demoProducts = [

        [
            "Fashion & Apparel",
            "Premium Casual Sneakers",
            "Comfortable premium sneakers for everyday style.",
            3499,
            4999,
            "https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=700",
            25
        ],

        [
            "Tech & Gadgets",
            "Wireless Headphones",
            "Premium wireless headphones with modern design.",
            5999,
            7999,
            "https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=700",
            20
        ],

        [
            "Tech & Gadgets",
            "Classic Smart Watch",
            "Stylish smartwatch for everyday use.",
            7499,
            9999,
            "https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=700",
            15
        ],

        [
            "Home & Living",
            "Modern Designer Chair",
            "Modern chair for a premium home interior.",
            8999,
            11999,
            "https://images.unsplash.com/photo-1503602642458-232111445657?w=700",
            10
        ],

        [
            "Fashion & Apparel",
            "Premium Travel Backpack",
            "Spacious and stylish backpack for travel.",
            2799,
            3999,
            "https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=700",
            30
        ],

        [
            "Beauty & Personal Care",
            "Luxury Skincare Set",
            "Premium skincare essentials.",
            4299,
            5499,
            "https://images.unsplash.com/photo-1608248543803-ba4f8c70ae0b?w=700",
            18
        ],

        [
            "Tech & Gadgets",
            "Professional Digital Camera",
            "Capture your moments with a professional camera.",
            24999,
            29999,
            "https://images.unsplash.com/photo-1516035069371-29a1b244cc32?w=700",
            8
        ],

        [
            "Fashion & Apparel",
            "Stylish Sunglasses",
            "Modern sunglasses for a premium look.",
            1999,
            2999,
            "https://images.unsplash.com/photo-1511499767150-a48a237f0083?w=700",
            40
        ]

    ];

    $categoryStmt = $pdo->prepare(
        "SELECT id FROM categories WHERE name = ?"
    );

    $insertProduct = $pdo->prepare("
        INSERT INTO products
        (category_id, name, description, price, old_price, image, stock)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($demoProducts as $demo) {

        $categoryStmt->execute([$demo[0]]);
        $categoryId = $categoryStmt->fetchColumn();

        if ($categoryId) {

            $insertProduct->execute([
                $categoryId,
                $demo[1],
                $demo[2],
                $demo[3],
                $demo[4],
                $demo[5],
                $demo[6]
            ]);

        }
    }
}

/* =====================================================
   DEFAULT ADMIN
===================================================== */

$adminEmail = "admin@martify.com";

$stmt = $pdo->prepare(
    "SELECT id FROM users WHERE email=?"
);
$stmt->execute([$adminEmail]);

if (!$stmt->fetch()) {

    $stmt = $pdo->prepare("
        INSERT INTO users (name,email,password,role)
        VALUES (?,?,?,'admin')
    ");

    $stmt->execute([
        "Martify Admin",
        $adminEmail,
        password_hash("ChangeMe123!", PASSWORD_DEFAULT)
    ]);
}

/* =====================================================
   SECURITY AND HELPER FUNCTIONS
===================================================== */

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function h($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function csrf() {
    return '<input type="hidden" name="csrf" value="' .
        h($_SESSION['csrf']) . '">';
}

function isAdmin() {
    return isset($_SESSION['user']) &&
        $_SESSION['user']['role'] === 'admin';
}

function redirect($url = null) {

    if ($url === null) {
        $url = pageUrl('home');
    }

    if (!headers_sent()) {
        header("Location: " . $url);
        exit;
    }

    echo '<script>window.location.href=' .
         json_encode($url) .
         ';</script>';

    echo '<noscript><meta http-equiv="refresh" content="0;url=' .
         h($url) . '"></noscript>';

    exit;
}

function requireAdmin() {
    if (!isAdmin()) {
        redirect(pageUrl('login'));
    }
}

/* =====================================================
   CART SESSION
===================================================== */

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/* =====================================================
   FORM HANDLERS / BACKEND
===================================================== */

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf'],
        $_POST['csrf'] ?? ''
    )) {
        die("Invalid security token. Please refresh the page.");
    }

    $action = $_POST['action'] ?? '';

    /* CUSTOMER REGISTRATION */

    if ($action === 'register') {

        $name = trim($_POST['name'] ?? '');
        $email = filter_var(
            $_POST['email'] ?? '',
            FILTER_VALIDATE_EMAIL
        );
        $password = $_POST['password'] ?? '';

        if (!$name || !$email || strlen($password) < 8) {

            $error = "Enter valid details. Password must be at least 8 characters.";

        } else {

            try {

                $stmt = $pdo->prepare("
                    INSERT INTO users (name,email,password)
                    VALUES (?,?,?)
                ");

                $stmt->execute([
                    $name,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT)
                ]);

                $success = "Registration successful! Please login.";

            } catch (PDOException $e) {

                $error = "This email may already be registered.";
            }
        }
    }

    /* LOGIN */

    if ($action === 'login') {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare(
            "SELECT * FROM users WHERE email=?"
        );

        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify(
            $password,
            $user['password']
        )) {

            session_regenerate_id(true);

            $_SESSION['user'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role']
            ];

            redirect(pageUrl('home'));

        } else {

            $error = "Incorrect email or password.";
        }
    }

    /* LOGOUT */

    if ($action === 'logout') {

        $_SESSION = [];
        session_destroy();

        redirect(pageUrl('home'));
    }

    /* ADD TO CART */

    if ($action === 'add_cart') {

        $id = (int)($_POST['product_id'] ?? 0);

        $quantity = max(
            1,
            min(20, (int)($_POST['quantity'] ?? 1))
        );

        $stmt = $pdo->prepare("
            SELECT id, stock FROM products WHERE id=?
        ");

        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if ($product && $product['stock'] > 0) {

            $current = $_SESSION['cart'][$id] ?? 0;

            $_SESSION['cart'][$id] = min(
                $product['stock'],
                $current + $quantity
            );

            $success = "Product added to your cart!";

        } else {

            $error = "Product is unavailable.";
        }
    }

    /* UPDATE CART */

    if ($action === 'update_cart') {

        foreach ($_POST['qty'] ?? [] as $id => $qty) {

            $id = (int)$id;
            $qty = max(0, min(20, (int)$qty));

            $stmt = $pdo->prepare("
                SELECT stock FROM products WHERE id=?
            ");

            $stmt->execute([$id]);
            $product = $stmt->fetch();

            if (!$product || $qty === 0) {

                unset($_SESSION['cart'][$id]);

            } else {

                $_SESSION['cart'][$id] = min(
                    $qty,
                    $product['stock']
                );
            }
        }

        redirect(pageUrl('cart'));
    }

    /* CHECKOUT */

    if ($action === 'checkout') {

        if (!isset($_SESSION['user'])) {
            redirect(pageUrl('login'));
        }

        $address = trim($_POST['address'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (
            !$address ||
            !$phone ||
            empty($_SESSION['cart'])
        ) {

            $error = "Please provide delivery details and add products.";

        } else {

            try {

                $pdo->beginTransaction();

                $total = 0;
                $items = [];

                foreach ($_SESSION['cart'] as $id => $qty) {

                    $stmt = $pdo->prepare("
                        SELECT * FROM products
                        WHERE id=? FOR UPDATE
                    ");

                    $stmt->execute([$id]);
                    $product = $stmt->fetch();

                    if (
                        !$product ||
                        $product['stock'] < $qty
                    ) {

                        throw new Exception(
                            "Insufficient stock for " .
                            ($product['name'] ?? 'a product')
                        );
                    }

                    $total += $product['price'] * $qty;

                    $items[] = [
                        'id' => $id,
                        'name' => $product['name'],
                        'price' => $product['price'],
                        'qty' => $qty
                    ];
                }

                $stmt = $pdo->prepare("
                    INSERT INTO orders
                    (user_id,total,address,phone,payment_method)
                    VALUES (?,?,?,?,?)
                ");

                $stmt->execute([
                    $_SESSION['user']['id'],
                    $total,
                    $address,
                    $phone,
                    'Cash on Delivery'
                ]);

                $orderId = $pdo->lastInsertId();

                foreach ($items as $item) {

                    $stmt = $pdo->prepare("
                        INSERT INTO order_items
                        (order_id,product_id,product_name,quantity,price)
                        VALUES (?,?,?,?,?)
                    ");

                    $stmt->execute([
                        $orderId,
                        $item['id'],
                        $item['name'],
                        $item['qty'],
                        $item['price']
                    ]);

                    $stmt = $pdo->prepare("
                        UPDATE products
                        SET stock=stock-?
                        WHERE id=?
                    ");

                    $stmt->execute([
                        $item['qty'],
                        $item['id']
                    ]);
                }

                $pdo->commit();

                $_SESSION['cart'] = [];
                $_SESSION['last_order'] = $orderId;

                redirect(pageUrl('success'));

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error = "Order failed: " . $e->getMessage();
            }
        }
    }

    /* ADMIN ADD PRODUCT */

    if ($action === 'add_product') {

        requireAdmin();

        $name = trim($_POST['name'] ?? '');
        $price = (float)($_POST['price'] ?? 0);

        $oldPrice = ($_POST['old_price'] ?? '') !== ''
            ? (float)$_POST['old_price'] : null;

        $category = (int)($_POST['category_id'] ?? 0);
        $stock = max(0, (int)($_POST['stock'] ?? 0));

        $description = trim($_POST['description'] ?? '');
        $image = trim($_POST['image'] ?? '');

        if (
            $name &&
            $price > 0 &&
            filter_var($image, FILTER_VALIDATE_URL)
        ) {

            $stmt = $pdo->prepare("
                INSERT INTO products
                (name,price,old_price,category_id,stock,description,image)
                VALUES (?,?,?,?,?,?,?)
            ");

            $stmt->execute([
                $name,
                $price,
                $oldPrice,
                $category ?: null,
                $stock,
                $description,
                $image
            ]);

            $success = "Product added successfully!";

        } else {

            $error = "Enter a valid product name, price and image URL.";
        }
    }

    /* ADMIN DELETE PRODUCT */

    if ($action === 'delete_product') {

        requireAdmin();

        $id = (int)($_POST['id'] ?? 0);

        $stmt = $pdo->prepare(
            "DELETE FROM products WHERE id=?"
        );

        $stmt->execute([$id]);

        unset($_SESSION['cart'][$id]);

        $success = "Product deleted successfully!";
    }

    /* ADMIN UPDATE ORDER STATUS */

    if ($action === 'update_order') {

        requireAdmin();

        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';

        $allowed = [
            'Pending',
            'Processing',
            'Shipped',
            'Delivered',
            'Cancelled'
        ];

        if (in_array($status, $allowed, true)) {

            $stmt = $pdo->prepare("
                UPDATE orders SET status=? WHERE id=?
            ");

            $stmt->execute([$status, $id]);

            $success = "Order status updated.";
        }
    }
}

/* =====================================================
   PAGE DATA
===================================================== */

$page = $_GET['page'] ?? 'home';

$allowedPages = [
    'home',
    'login',
    'register',
    'cart',
    'checkout',
    'success',
    'account',
    'admin'
];

if (!in_array($page, $allowedPages, true)) {
    $page = '404';
}

if ($page === 'checkout' && !isset($_SESSION['user'])) {
    redirect(pageUrl('login'));
}

if ($page === 'account' && !isset($_SESSION['user'])) {
    redirect(pageUrl('login'));
}

if ($page === 'admin' && !isAdmin()) {
    redirect(pageUrl('login'));
}

$cartCount = array_sum($_SESSION['cart']);

$categoryList = $pdo->query("
    SELECT * FROM categories ORDER BY name
")->fetchAll();

$search = trim($_GET['search'] ?? '');
$categoryFilter = (int)($_GET['category'] ?? 0);

$sql = "
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id=c.id
    WHERE 1=1
";

$params = [];

if ($search !== '') {

    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";

    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($categoryFilter > 0) {

    $sql .= " AND p.category_id=?";

    $params[] = $categoryFilter;
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$products = $stmt->fetchAll();

/* CART PRODUCTS */

$cartProducts = [];
$cartTotal = 0;

foreach ($_SESSION['cart'] as $id => $qty) {

    $stmt = $pdo->prepare(
        "SELECT * FROM products WHERE id=?"
    );

    $stmt->execute([$id]);
    $p = $stmt->fetch();

    if ($p) {

        $p['quantity'] = $qty;
        $p['subtotal'] = $p['price'] * $qty;

        $cartTotal += $p['subtotal'];

        $cartProducts[] = $p;
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>MARTIFY | Your World. Your Choice.</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
rel="stylesheet">

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<style>

/* =====================================================
   GLOBAL DESIGN
===================================================== */

:root {
    --bg:#10121C;
    --surface:#191D2D;
    --surface2:#222840;
    --purple:#A855F7;
    --teal:#00D5C8;
    --white:#F4F2FF;
    --muted:#A9B0C8;
}

* {
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body {
    background:var(--bg);
    color:var(--white);
    font-family:Arial,sans-serif;
}

a {
    text-decoration:none;
    color:inherit;
}

/* TOP BAR */

.topbar {
    background:#090B12;
    padding:10px;
    text-align:center;
    color:var(--muted);
    font-size:12px;
}

/* HEADER */

header {
    background:rgba(25,29,45,.96);
    padding:17px 5%;
    display:flex;
    justify-content:space-between;
    align-items:center;
    flex-wrap:wrap;
    gap:18px;
    border-bottom:1px solid #33394e;
}

.logo {
    font-size:27px;
    font-weight:900;
    letter-spacing:2px;
    background:linear-gradient(90deg,var(--purple),var(--teal));
    -webkit-background-clip:text;
    color:transparent;
}

.search-box {
    display:flex;
    background:#292E43;
    border-radius:10px;
    overflow:hidden;
    max-width:500px;
    width:100%;
}

.search-box input {
    background:transparent;
    border:0;
    padding:13px;
    color:white;
    outline:none;
    width:100%;
}

.search-box button {
    background:var(--purple);
    border:0;
    padding:0 20px;
    color:white;
    cursor:pointer;
}

.header-icons {
    display:flex;
    gap:22px;
    font-size:19px;
}

.header-icons a:hover {
    color:var(--teal);
}

/* NAVIGATION */

nav {
    background:#191D2D;
    padding:15px 5%;
    display:flex;
    gap:30px;
    overflow-x:auto;
    white-space:nowrap;
    border-bottom:1px solid #292E43;
}

nav a {
    color:var(--muted);
    font-size:14px;
    font-weight:bold;
}

nav a:hover {
    color:var(--teal);
}

/* HERO */

.hero {
    padding:65px 7%;
    display:grid;
    grid-template-columns:1.1fr .9fr;
    gap:30px;
    align-items:center;

    background:
    radial-gradient(circle at 80% 40%,#44256c 0%,transparent 40%),
    linear-gradient(120deg,#111525,#1e2040);

    min-height:440px;
}

.hero h1 {
    font-size:clamp(35px,5vw,65px);
    font-weight:900;
    line-height:1.12;
}

.hero h1 span {
    background:linear-gradient(90deg,var(--purple),var(--teal));
    -webkit-background-clip:text;
    color:transparent;
}

.hero p {
    color:var(--muted);
    margin:20px 0;
    line-height:1.8;
}

.btn-primary-custom {
    display:inline-block;
    background:linear-gradient(90deg,var(--purple),#7541d8);
    padding:14px 25px;
    border-radius:9px;
    color:white;
    font-weight:bold;
    border:0;
    transition:.3s;
    cursor:pointer;
}

.btn-primary-custom:hover {
    transform:translateY(-3px);
    box-shadow:0 8px 25px #A855F755;
    color:white;
}

.hero-image {
    width:100%;
    max-height:360px;
    object-fit:contain;
    filter:drop-shadow(0 10px 30px #a855f755);
}

/* SECTIONS */

.section {
    padding:55px 6%;
}

.section-heading {
    font-size:27px;
    font-weight:800;
    margin-bottom:25px;
}

.section-heading span {
    color:var(--teal);
}

/* CATEGORY GRID */

.category-grid {
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:18px;
}

.category-card {
    background:var(--surface);
    padding:28px 15px;
    text-align:center;
    border:1px solid #30364b;
    border-radius:14px;
    transition:.3s;
}

.category-card i {
    font-size:32px;
    color:var(--purple);
    margin-bottom:15px;
}

.category-card:hover {
    transform:translateY(-7px);
    border-color:var(--teal);
    background:var(--surface2);
}

/* PRODUCT GRID */

.product-grid {
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:20px;
}

/* =====================================================
   UPDATED PRODUCT CARD CSS
===================================================== */

.product-card {
    background:var(--surface);
    border:1px solid #30364b;
    border-radius:15px;
    overflow:hidden;
    transition:.3s;
}

.product-card:hover {
    transform:translateY(-7px);
    border-color:var(--purple);
    box-shadow:0 12px 30px #0005;
}

/* UPDATED PRODUCT IMAGE */

.product-card img {
    width:100%;
    height:230px;
    object-fit:cover;
    background:#252b40;
    display:block;
    transition:transform .4s ease;
}

.product-card:hover img {
    transform:scale(1.05);
}

.product-info {
    padding:17px;
}

.product-info h3 {
    font-size:16px;
    font-weight:bold;
    min-height:40px;
}

.price {
    font-size:20px;
    color:var(--teal);
    font-weight:bold;
    margin:12px 0;
}

.old-price {
    color:var(--muted);
    font-size:13px;
    text-decoration:line-through;
    margin-left:7px;
}

.product-info button {
    width:100%;
}

/* PANELS */

.panel {
    background:var(--surface);
    padding:30px;
    border-radius:15px;
    border:1px solid #30364b;
    margin:40px auto;
    max-width:1100px;
}

/* FORMS */

.form-control-custom {
    background:#252b40;
    border:1px solid #414960;
    color:white;
    padding:13px;
    border-radius:8px;
    width:100%;
    margin:8px 0 15px;
}

.form-control-custom:focus {
    outline:1px solid var(--teal);
    background:#252b40;
    color:white;
}

.form-control-custom::placeholder {
    color:#a9b0c8;
}

select.form-control-custom option {
    background:#252b40;
    color:white;
}

/* FOOTER */

footer {
    background:#090B12;
    padding:45px 6%;
    margin-top:50px;
    color:var(--muted);
}

footer h4 {
    color:white;
}

footer a {
    display:block;
    margin:10px 0;
}

footer a:hover {
    color:var(--teal);
}

/* ADMIN */

.admin-stat {
    background:var(--surface2);
    padding:25px;
    border-radius:12px;
    border:1px solid #414960;
}

.admin-stat h2 {
    color:var(--teal);
}

/* TABLES */

.table {
    color:white;
}

.table th,
.table td {
    background:var(--surface);
    color:white;
    border-color:#414960;
    vertical-align:middle;
}

/* ALERTS */

.alert {
    margin:20px 5%;
}

/* RESPONSIVE */

@media(max-width:900px) {

    .product-grid {
        grid-template-columns:repeat(2,1fr);
    }

    .hero {
        grid-template-columns:1fr;
    }

    .category-grid {
        grid-template-columns:repeat(2,1fr);
    }
}

@media(max-width:500px) {

    header {
        justify-content:center;
    }

    .product-grid {
        grid-template-columns:1fr 1fr;
        gap:10px;
    }

    .product-card img {
        height:145px;
    }

    .product-info {
        padding:10px;
    }

    .product-info h3 {
        font-size:13px;
    }

    .section {
        padding:35px 4%;
    }

    .hero {
        padding:40px 5%;
    }
}

</style>

</head>

<body>

<!-- TOP BAR -->

<div class="topbar">
    FREE NATIONAL DELIVERY | PREMIUM QUALITY | SECURE SHOPPING
</div>

<!-- HEADER -->

<header>

    <a href="<?=h(pageUrl('home'))?>" class="logo">
        <i class="fa-solid fa-bag-shopping"></i> MARTIFY
    </a>

    <form action="<?=h(pageUrl('home'))?>"
          method="GET"
          class="search-box">

        <input type="text"
               name="search"
               placeholder="Search products, brands, categories..."
               value="<?=h($search)?>">

        <button type="submit">
            <i class="fa-solid fa-search"></i>
        </button>

    </form>

    <div class="header-icons">

        <?php if(isset($_SESSION['user'])): ?>

            <a href="<?=h(pageUrl('account'))?>" title="Account">
                <i class="fa-regular fa-user"></i>
            </a>

        <?php else: ?>

            <a href="<?=h(pageUrl('login'))?>" title="Login">
                <i class="fa-regular fa-user"></i>
            </a>

        <?php endif; ?>

        <a href="<?=h(pageUrl('cart'))?>" title="Shopping Cart">
            <i class="fa-solid fa-cart-shopping"></i>
            <sup><?= (int)$cartCount ?></sup>
        </a>

        <?php if(isAdmin()): ?>

            <a href="<?=h(pageUrl('admin'))?>" title="Admin">
                <i class="fa-solid fa-gauge"></i>
            </a>

        <?php endif; ?>

    </div>

</header>

<!-- NAVIGATION -->

<nav>

    <a href="<?=h(pageUrl('home'))?>">Home</a>

    <?php foreach($categoryList as $cat): ?>

        <a href="<?=h(pageUrl('home', ['category' => $cat['id']]))?>">
            <?=h($cat['name'])?>
        </a>

    <?php endforeach; ?>

    <a href="<?=h(pageUrl('cart'))?>">My Cart</a>

</nav>

<!-- ALERT MESSAGES -->

<?php if($error): ?>

    <div class="alert alert-danger">
        <?=h($error)?>
    </div>

<?php endif; ?>

<?php if($success): ?>

    <div class="alert alert-success">
        <?=h($success)?>
    </div>

<?php endif; ?>

<?php

/* =====================================================
   HOMEPAGE
===================================================== */

if($page === 'home'):

?>

<!-- HERO SECTION -->

<section class="hero">

    <div>

        <p style="color:var(--teal);font-weight:bold;letter-spacing:3px;">
            YOUR WORLD. YOUR CHOICE.
        </p>

        <h1>
            DISCOVER YOUR<br>
            <span>NEXT FAVORITE.</span>
        </h1>

        <p>
            Everything you love, all in one destination.
            Discover premium fashion, technology, home essentials
            and beauty products at MARTIFY.
        </p>

        <a href="#products" class="btn-primary-custom">
            EXPLORE COLLECTION
            <i class="fa-solid fa-arrow-right"></i>
        </a>

    </div>

    <div>

        <img class="hero-image"
             src="https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=900"
             alt="Martify shopping collection">

    </div>

</section>

<!-- CATEGORY SECTION -->

<section class="section">

    <h2 class="section-heading">
        SHOP BY <span>CATEGORY</span>
    </h2>

    <div class="category-grid">

        <?php

        $icons = [
            'fa-shirt',
            'fa-mobile-screen',
            'fa-couch',
            'fa-spa'
        ];

        ?>

        <?php foreach($categoryList as $i=>$cat): ?>

            <a href="<?=h(pageUrl('home', ['category' => $cat['id']]))?>"
               class="category-card">

                <i class="fa-solid <?=$icons[$i%4]?>"></i>

                <h5><?=h($cat['name'])?></h5>

                <small style="color:var(--muted)">
                    Explore Collection
                </small>

            </a>

        <?php endforeach; ?>

    </div>

</section>

<!-- DISCOVER PRODUCTS -->

<section class="section" id="products">

    <h2 class="section-heading">
        DISCOVER <span>PRODUCTS</span>
    </h2>

    <?php if($search): ?>

        <p>Search results for: <?=h($search)?></p>

    <?php endif; ?>

    <div class="product-grid">

        <?php if(empty($products)): ?>

            <p>No products available yet.</p>

        <?php endif; ?>

        <?php foreach($products as $product): ?>

            <div class="product-card">

                <!-- UPDATED IMAGE WITH FALLBACK -->

                <img
                    src="<?=h($product['image'])?>"
                    alt="<?=h($product['name'])?>"
                    loading="lazy"
                    onerror="this.onerror=null;this.src='https://placehold.co/700x500/222840/FFFFFF?text=Martify+Product';">

                <div class="product-info">

                    <small style="color:var(--teal)">
                        <?=h($product['category_name'] ?? 'Collection')?>
                    </small>

                    <h3><?=h($product['name'])?></h3>

                    <p class="price">

                        Rs. <?=number_format($product['price'])?>

                        <?php if($product['old_price']): ?>

                            <span class="old-price">
                                Rs. <?=number_format($product['old_price'])?>
                            </span>

                        <?php endif; ?>

                    </p>

                    <form method="POST">

                        <?=csrf()?>

                        <input type="hidden"
                               name="action"
                               value="add_cart">

                        <input type="hidden"
                               name="product_id"
                               value="<?=$product['id']?>">

                        <button class="btn-primary-custom"
                            <?=$product['stock']<=0?'disabled':''?>>

                            <?=$product['stock']>0?'Add to Cart':'Out of Stock'?>

                        </button>

                    </form>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

</section>

<?php

/* =====================================================
   LOGIN PAGE
===================================================== */

elseif($page === 'login'):

?>

<div class="panel" style="max-width:500px;">

    <h2 class="section-heading">
        WELCOME <span>BACK</span>
    </h2>

    <form method="POST">

        <?=csrf()?>

        <input type="hidden"
               name="action"
               value="login">

        <label>Email Address</label>

        <input class="form-control-custom"
               type="email"
               name="email"
               required>

        <label>Password</label>

        <input class="form-control-custom"
               type="password"
               name="password"
               required>

        <button class="btn-primary-custom w-100">
            LOGIN
        </button>

    </form>

    <p class="mt-4">
        Don't have an account?

        <a href="<?=h(pageUrl('register'))?>"
           style="color:var(--teal)">
            Create Account
        </a>
    </p>

</div>

<?php

/* =====================================================
   REGISTER PAGE
===================================================== */

elseif($page === 'register'):

?>

<div class="panel" style="max-width:500px;">

    <h2 class="section-heading">
        CREATE <span>ACCOUNT</span>
    </h2>

    <form method="POST">

        <?=csrf()?>

        <input type="hidden"
               name="action"
               value="register">

        <label>Full Name</label>

        <input class="form-control-custom"
               name="name"
               required
               maxlength="100">

        <label>Email</label>

        <input class="form-control-custom"
               type="email"
               name="email"
               required>

        <label>Password</label>

        <input class="form-control-custom"
               type="password"
               name="password"
               minlength="8"
               required>

        <button class="btn-primary-custom w-100">
            CREATE ACCOUNT
        </button>

    </form>

    <p class="mt-4">
        Already registered?

        <a href="<?=h(pageUrl('login'))?>"
           style="color:var(--teal)">
            Login
        </a>
    </p>

</div>

<?php

/* =====================================================
   SHOPPING CART
===================================================== */

elseif($page === 'cart'):

?>

<div class="panel">

    <h2 class="section-heading">
        YOUR <span>SHOPPING CART</span>
    </h2>

    <?php if(empty($cartProducts)): ?>

        <p>Your cart is currently empty.</p>

        <a href="<?=h(pageUrl('home'))?>"
           class="btn-primary-custom">

            START SHOPPING

        </a>

    <?php else: ?>

        <form method="POST">

            <?=csrf()?>

            <input type="hidden"
                   name="action"
                   value="update_cart">

            <div class="table-responsive">

                <table class="table">

                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                    </tr>

                    <?php foreach($cartProducts as $p): ?>

                        <tr>

                            <td><?=h($p['name'])?></td>

                            <td>
                                Rs. <?=number_format($p['price'])?>
                            </td>

                            <td>

                                <input type="number"
                                       name="qty[<?=$p['id']?>]"
                                       value="<?=$p['quantity']?>"
                                       min="0"
                                       max="<?=$p['stock']?>"
                                       style="width:65px">

                            </td>

                            <td>
                                Rs. <?=number_format($p['subtotal'])?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </table>

            </div>

            <button class="btn-primary-custom">
                UPDATE CART
            </button>

        </form>

        <h3 class="mt-4">

            Total:

            <span style="color:var(--teal)">
                Rs. <?=number_format($cartTotal)?>
            </span>

        </h3>

        <a href="<?=h(pageUrl('checkout'))?>"
           class="btn-primary-custom mt-3">

            PROCEED TO CHECKOUT

        </a>

    <?php endif; ?>

</div>

<?php

/* =====================================================
   CHECKOUT
===================================================== */

elseif($page === 'checkout'):

    if(!isset($_SESSION['user'])) {
        redirect(pageUrl('login'));
    }

?>

<div class="panel" style="max-width:650px;">

    <h2 class="section-heading">
        COMPLETE YOUR <span>ORDER</span>
    </h2>

    <h4>
        Order Total: Rs. <?=number_format($cartTotal)?>
    </h4>

    <?php if(empty($cartProducts)): ?>

        <p>Your cart is empty.</p>

        <a href="<?=h(pageUrl('home'))?>"
           class="btn-primary-custom">
            START SHOPPING
        </a>

    <?php else: ?>

        <form method="POST">

            <?=csrf()?>

            <input type="hidden"
                   name="action"
                   value="checkout">

            <label>Customer Name</label>

            <input class="form-control-custom"
                   value="<?=h($_SESSION['user']['name'])?>"
                   readonly>

            <label>Delivery Address</label>

            <textarea class="form-control-custom"
                      name="address"
                      required></textarea>

            <label>Phone Number</label>

            <input class="form-control-custom"
                   name="phone"
                   required>

            <label>Payment Method</label>

            <input class="form-control-custom"
                   value="Cash on Delivery"
                   readonly>

            <button class="btn-primary-custom w-100">
                PLACE ORDER
            </button>

        </form>

    <?php endif; ?>

</div>

<?php

/* =====================================================
   ORDER SUCCESS
===================================================== */

elseif($page === 'success'):

?>

<div class="panel text-center">

    <i class="fa-solid fa-circle-check"
       style="font-size:75px;color:var(--teal)"></i>

    <h2 class="mt-4">
        ORDER PLACED SUCCESSFULLY!
    </h2>

    <p>
        Your order number is:

        <strong>
            #<?=h($_SESSION['last_order'] ?? '')?>
        </strong>
    </p>

    <a href="<?=h(pageUrl('home'))?>"
       class="btn-primary-custom">

        CONTINUE SHOPPING

    </a>

</div>

<?php

/* =====================================================
   CUSTOMER ACCOUNT
===================================================== */

elseif($page === 'account'):

    if(!isset($_SESSION['user'])) {
        redirect(pageUrl('login'));
    }

?>

<div class="panel">

    <h2 class="section-heading">
        MY <span>ACCOUNT</span>
    </h2>

    <h4>
        <?=h($_SESSION['user']['name'])?>
    </h4>

    <p>
        <?=h($_SESSION['user']['email'])?>
    </p>

    <h4 class="mt-4">My Orders</h4>

    <?php

    $stmt = $pdo->prepare("
        SELECT * FROM orders
        WHERE user_id=?
        ORDER BY created_at DESC
    ");

    $stmt->execute([$_SESSION['user']['id']]);

    $myOrders = $stmt->fetchAll();

    ?>

    <div class="table-responsive">

        <table class="table">

            <tr>
                <th>Order ID</th>
                <th>Total</th>
                <th>Status</th>
                <th>Date</th>
            </tr>

            <?php foreach($myOrders as $order): ?>

                <tr>

                    <td>#<?=$order['id']?></td>

                    <td>
                        Rs. <?=number_format($order['total'])?>
                    </td>

                    <td>
                        <?=h($order['status'])?>
                    </td>

                    <td>
                        <?=h($order['created_at'])?>
                    </td>

                </tr>

            <?php endforeach; ?>

            <?php if(empty($myOrders)): ?>

                <tr>
                    <td colspan="4">
                        No orders found.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

    <form method="POST" class="mt-4">

        <?=csrf()?>

        <input type="hidden"
               name="action"
               value="logout">

        <button class="btn btn-danger">
            LOGOUT
        </button>

    </form>

</div>

<?php

/* =====================================================
   ADMIN DASHBOARD
===================================================== */

elseif($page === 'admin'):

    requireAdmin();

    $totalProducts = $pdo->query("
        SELECT COUNT(*) FROM products
    ")->fetchColumn();

    $totalUsers = $pdo->query("
        SELECT COUNT(*) FROM users WHERE role='customer'
    ")->fetchColumn();

    $totalOrders = $pdo->query("
        SELECT COUNT(*) FROM orders
    ")->fetchColumn();

    $totalRevenue = $pdo->query("
        SELECT COALESCE(SUM(total),0)
        FROM orders WHERE status!='Cancelled'
    ")->fetchColumn();

    $adminProducts = $pdo->query("
        SELECT p.*,c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id=c.id
        ORDER BY p.id DESC
    ")->fetchAll();

    $adminOrders = $pdo->query("
        SELECT o.*,u.name AS customer
        FROM orders o
        JOIN users u ON o.user_id=u.id
        ORDER BY o.id DESC
    ")->fetchAll();

?>

<div class="panel">

    <h2 class="section-heading">
        MARTIFY <span>ADMIN DASHBOARD</span>
    </h2>

    <p>
        Welcome, <?=h($_SESSION['user']['name'])?>
    </p>

    <!-- ADMIN STATISTICS -->

    <div class="row g-3 my-4">

        <div class="col-md-3">
            <div class="admin-stat">
                <p>Products</p>
                <h2><?=$totalProducts?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="admin-stat">
                <p>Customers</p>
                <h2><?=$totalUsers?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="admin-stat">
                <p>Orders</p>
                <h2><?=$totalOrders?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="admin-stat">
                <p>Revenue</p>
                <h2 style="font-size:23px">
                    Rs. <?=number_format($totalRevenue)?>
                </h2>
            </div>
        </div>

    </div>

    <hr>

    <!-- ADD PRODUCT -->

    <h3 class="my-4">ADD NEW PRODUCT</h3>

    <form method="POST">

        <?=csrf()?>

        <input type="hidden"
               name="action"
               value="add_product">

        <label>Product Name</label>

        <input class="form-control-custom"
               name="name"
               required>

        <label>Category</label>

        <select class="form-control-custom"
                name="category_id">

            <?php foreach($categoryList as $cat): ?>

                <option value="<?=$cat['id']?>">
                    <?=h($cat['name'])?>
                </option>

            <?php endforeach; ?>

        </select>

        <label>Price</label>

        <input class="form-control-custom"
               type="number"
               step="0.01"
               min="0.01"
               name="price"
               required>

        <label>Old Price (Optional)</label>

        <input class="form-control-custom"
               type="number"
               step="0.01"
               name="old_price">

        <label>Stock</label>

        <input class="form-control-custom"
               type="number"
               min="0"
               name="stock"
               required>

        <label>Product Image URL</label>

        <input class="form-control-custom"
               type="url"
               name="image"
               required>

        <label>Description</label>

        <textarea class="form-control-custom"
                  name="description"></textarea>

        <button class="btn-primary-custom">
            ADD PRODUCT
        </button>

    </form>

    <hr>

    <!-- MANAGE PRODUCTS -->

    <h3 class="my-4">MANAGE PRODUCTS</h3>

    <div class="table-responsive">

        <table class="table">

            <tr>
                <th>ID</th>
                <th>Product</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Action</th>
            </tr>

            <?php foreach($adminProducts as $p): ?>

                <tr>

                    <td><?=$p['id']?></td>

                    <td><?=h($p['name'])?></td>

                    <td>
                        Rs. <?=number_format($p['price'])?>
                    </td>

                    <td><?=$p['stock']?></td>

                    <td>

                        <form method="POST"
                              onsubmit="return confirm('Delete this product?')">

                            <?=csrf()?>

                            <input type="hidden"
                                   name="action"
                                   value="delete_product">

                            <input type="hidden"
                                   name="id"
                                   value="<?=$p['id']?>">

                            <button class="btn btn-danger btn-sm">
                                DELETE
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

    </div>

    <hr>

    <!-- MANAGE CUSTOMER ORDERS -->

    <h3 class="my-4">MANAGE CUSTOMER ORDERS</h3>

    <div class="table-responsive">

        <table class="table">

            <tr>
                <th>Order</th>
                <th>Customer</th>
                <th>Total</th>
                <th>Status</th>
                <th>Update</th>
            </tr>

            <?php foreach($adminOrders as $order): ?>

                <tr>

                    <td>#<?=$order['id']?></td>

                    <td><?=h($order['customer'])?></td>

                    <td>
                        Rs. <?=number_format($order['total'])?>
                    </td>

                    <td><?=h($order['status'])?></td>

                    <td>

                        <form method="POST">

                            <?=csrf()?>

                            <input type="hidden"
                                   name="action"
                                   value="update_order">

                            <input type="hidden"
                                   name="id"
                                   value="<?=$order['id']?>">

                            <select name="status"
                                    class="form-control-custom">

                                <?php foreach([
                                    'Pending',
                                    'Processing',
                                    'Shipped',
                                    'Delivered',
                                    'Cancelled'
                                ] as $status): ?>

                                    <option value="<?=$status?>"
                                        <?=$order['status']===$status?'selected':''?>>

                                        <?=$status?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <button class="btn btn-sm btn-primary">
                                UPDATE
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

    </div>

    <!-- ADMIN LOGOUT -->

    <form method="POST" class="mt-4">

        <?=csrf()?>

        <input type="hidden"
               name="action"
               value="logout">

        <button class="btn btn-danger">
            ADMIN LOGOUT
        </button>

    </form>

</div>

<?php

/* =====================================================
   404 PAGE
===================================================== */

else:

?>

<div class="panel text-center">

    <h2>404 - PAGE NOT FOUND</h2>

    <a href="<?=h(pageUrl('home'))?>"
       class="btn-primary-custom">

        GO HOME

    </a>

</div>

<?php endif; ?>

<!-- =====================================================
     FOOTER
===================================================== -->

<footer>

    <div class="row g-4">

        <div class="col-md-4">

            <h4 class="logo">MARTIFY</h4>

            <p>
                Your world. Your choice.
                Discover everything you love in one destination.
            </p>

        </div>

        <div class="col-md-4">

            <h4>QUICK LINKS</h4>

            <a href="<?=h(pageUrl('home'))?>">
                Home
            </a>

            <a href="<?=h(pageUrl('account'))?>">
                My Account
            </a>

            <a href="<?=h(pageUrl('cart'))?>">
                Shopping Cart
            </a>

        </div>

        <div class="col-md-4">

            <h4>CUSTOMER SERVICE</h4>

            <a href="#">Contact Us</a>

            <a href="#">Privacy Policy</a>

            <a href="#">Terms & Conditions</a>

        </div>

    </div>

    <hr style="border-color:#414960">

    <p class="text-center mb-0">

        © <?=date('Y')?> MARTIFY. All Rights Reserved.

    </p>

</footer>

<!-- =====================================================
     JAVASCRIPT / JQUERY
===================================================== -->

<script>

$(document).ready(function(){

    // Smooth scrolling

    $('a[href^="#"]').on('click',function(e){

        let target = $(this).attr('href');

        if(target.length > 1 && $(target).length){

            e.preventDefault();

            $('html,body').animate({

                scrollTop:$(target).offset().top - 80

            },600);

        }

    });

    // Product card animation

    $('.product-card').each(function(){

        $(this).on('mouseenter',function(){

            $(this).css('transition','.3s');

        });

    });

});

</script>

</body>
</html>