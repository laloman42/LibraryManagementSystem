<?php
// Keep detailed PHP errors in server logs, not in the public page.
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);

require_once "config.php";

/*
|--------------------------------------------------------------------------
| Library Management System - Home Page
|--------------------------------------------------------------------------
| This page displays library statistics and recent books from MySQL.
*/

$totalTitles = 0;
$availableCopies = 0;
$totalMembers = 0;
$borrowedBooks = 0;
$recentBooks = [];

try {
    $totalTitles = (int) $pdo->query(
        "SELECT COUNT(*) FROM books"
    )->fetchColumn();

    $availableCopies = (int) $pdo->query(
        "SELECT COALESCE(SUM(available_copies), 0) FROM books"
    )->fetchColumn();

    $totalMembers = (int) $pdo->query(
        "SELECT COUNT(*) FROM members"
    )->fetchColumn();

    $borrowedBooks = (int) $pdo->query(
        "SELECT COUNT(*) FROM borrowings WHERE status = 'borrowed'"
    )->fetchColumn();

    $recentBooks = $pdo->query(
        "SELECT id, title, author, category, available_copies, total_copies
         FROM books
         ORDER BY id DESC
         LIMIT 6"
    )->fetchAll();

} catch (PDOException $e) {
    error_log("Library home page query failed: " . $e->getMessage());
    http_response_code(500);
    exit("Unable to load library information. Please check the database tables.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Library Management System</title>

    <meta name="description"
          content="A library management system for organizing books, members, borrowing, and returns.">

    <style>
        :root {
            --background: #080e1b;
            --surface: #111c2e;
            --surface-light: #16243a;
            --border: #26374d;
            --blue: #38bdf8;
            --blue-light: #7dd3fc;
            --text: #f8fafc;
            --muted: #94a3b8;
            --green: #34d399;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
            scroll-padding-top: 90px;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: var(--background);
            color: var(--text);
            line-height: 1.7;
        }

        a {
            text-decoration: none;
        }

        .container {
            width: 88%;
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Header and navigation */

        .site-header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(8, 14, 27, 0.96);
            border-bottom: 1px solid var(--border);
            backdrop-filter: blur(12px);
        }

        .nav-container {
            min-height: 76px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 11px;
            color: var(--text);
            font-size: 19px;
            font-weight: 800;
            white-space: nowrap;
        }

        .brand-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 43px;
            height: 43px;
            border: 1px solid rgba(56, 189, 248, 0.4);
            border-radius: 12px;
            background: rgba(56, 189, 248, 0.09);
            color: var(--blue);
            font-size: 23px;
        }

        .brand span:last-child span {
            color: var(--blue);
        }

        .main-nav {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 25px;
        }

        .main-nav a {
            color: #cbd5e1;
            font-size: 14px;
            transition: color 0.2s ease;
        }

        .main-nav a:hover {
            color: var(--blue);
        }

        .nav-admin {
            padding: 10px 16px;
            background: var(--blue);
            color: #061321 !important;
            border-radius: 9px;
            font-weight: 800;
        }

        .nav-admin:hover {
            background: var(--blue-light);
        }

        /* Hero */

        .hero {
            position: relative;
            overflow: hidden;
            padding: 90px 0 80px;
            background:
                radial-gradient(
                    ellipse at 80% 20%,
                    rgba(56, 189, 248, 0.15),
                    transparent 45%
                ),
                linear-gradient(135deg, #0b1629, #080e1b);
            border-bottom: 1px solid var(--border);
        }

        .hero-grid {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            align-items: center;
            gap: 55px;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 22px;
            color: var(--blue);
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 2px;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            background: var(--green);
            border-radius: 50%;
        }

        .hero h1 {
            max-width: 700px;
            margin-bottom: 22px;
            color: var(--text);
            font-size: clamp(38px, 5vw, 62px);
            line-height: 1.12;
            letter-spacing: -1.5px;
        }

        .gradient-text {
            background: linear-gradient(90deg, var(--blue), #818cf8);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero-description {
            max-width: 600px;
            margin-bottom: 30px;
            color: var(--muted);
            font-size: 16px;
            line-height: 1.9;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 13px;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            min-height: 46px;
            padding: 12px 20px;
            border: 1px solid transparent;
            border-radius: 9px;
            font-size: 14px;
            font-weight: 800;
            transition: transform 0.2s ease, background 0.2s ease;
        }

        .button:hover {
            transform: translateY(-2px);
        }

        .button-primary {
            background: var(--blue);
            color: #061321;
        }

        .button-primary:hover {
            background: var(--blue-light);
        }

        .button-secondary {
            background: var(--surface);
            border-color: var(--border);
            color: var(--text);
        }

        .button-secondary:hover {
            border-color: var(--blue);
        }

        /* Decorative book panel */

        .hero-visual {
            min-height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px;
            background: linear-gradient(145deg, #13233a, #0c1423);
            border: 1px solid #31465e;
            border-radius: 24px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.2);
        }

        .book-stack {
            width: min(100%, 310px);
            display: flex;
            flex-direction: column;
            gap: 13px;
            transform: rotate(-3deg);
        }

        .book {
            min-height: 62px;
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 9px;
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.18);
        }

        .book:nth-child(1) {
            background: linear-gradient(100deg, #075985, #0e7490);
        }

        .book:nth-child(2) {
            margin-left: 17px;
            background: linear-gradient(100deg, #3730a3, #4f46e5);
        }

        .book:nth-child(3) {
            margin-right: 17px;
            background: linear-gradient(100deg, #065f46, #047857);
        }

        .book-number {
            font-size: 12px;
            font-weight: 800;
            opacity: 0.8;
        }

        .book-title {
            font-size: 15px;
            font-weight: 800;
        }

        .book-subtitle {
            display: block;
            font-size: 11px;
            font-weight: 400;
            opacity: 0.8;
        }

        /* Statistics */

        .stats-section {
            position: relative;
            z-index: 2;
            margin-top: -1px;
            padding: 30px 0;
            background: #0b1220;
            border-bottom: 1px solid var(--border);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
        }

        .stat-card {
            padding: 23px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
        }

        .stat-label {
            display: block;
            margin-bottom: 7px;
            color: var(--muted);
            font-size: 12px;
        }

        .stat-value {
            display: block;
            color: var(--blue);
            font-size: 31px;
            font-weight: 800;
            line-height: 1.3;
        }

        /* Catalog */

        .catalog-section {
            padding: 80px 0;
        }

        .section-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 25px;
            margin-bottom: 30px;
        }

        .section-kicker {
            margin-bottom: 10px;
            color: var(--blue);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 2px;
        }

        .section-heading h2 {
            color: var(--text);
            font-size: clamp(28px, 3vw, 38px);
            line-height: 1.25;
        }

        .section-description {
            max-width: 400px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.8;
        }

        .book-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .book-card {
            min-width: 0;
            padding: 23px;
            background: linear-gradient(145deg, #111c2e, #0c1423);
            border: 1px solid var(--border);
            border-radius: 15px;
            transition: transform 0.2s ease, border-color 0.2s ease;
        }

        .book-card:hover {
            transform: translateY(-4px);
            border-color: var(--blue);
        }

        .book-card-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 45px;
            height: 45px;
            margin-bottom: 20px;
            background: rgba(56, 189, 248, 0.09);
            border: 1px solid rgba(56, 189, 248, 0.25);
            border-radius: 12px;
            color: var(--blue);
            font-size: 23px;
        }

        .book-category {
            margin-bottom: 7px;
            color: var(--blue);
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1.3px;
            overflow-wrap: anywhere;
        }

        .book-card h3 {
            margin-bottom: 8px;
            color: var(--text);
            font-size: 18px;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }

        .book-author {
            margin-bottom: 17px;
            color: var(--muted);
            font-size: 13px;
            overflow-wrap: anywhere;
        }

        .availability {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 9px;
            color: #a7f3d0;
            background: rgba(52, 211, 153, 0.08);
            border: 1px solid rgba(52, 211, 153, 0.2);
            border-radius: 7px;
            font-size: 11px;
            font-weight: 700;
        }

        .unavailable {
            color: #fecaca;
            background: rgba(248, 113, 113, 0.08);
            border-color: rgba(248, 113, 113, 0.2);
        }

        .empty-state {
            grid-column: 1 / -1;
            padding: 40px 25px;
            color: var(--muted);
            text-align: center;
            background: var(--surface);
            border: 1px dashed #3b506b;
            border-radius: 15px;
        }

        .empty-state h3 {
            margin-bottom: 8px;
            color: var(--text);
        }

        /* Features */

        .features-section {
            padding: 75px 0;
            background: #0b1220;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .feature-card {
            padding: 26px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 15px;
        }

        .feature-icon {
            margin-bottom: 16px;
            color: var(--blue);
            font-size: 27px;
        }

        .feature-card h3 {
            margin-bottom: 9px;
            color: var(--text);
            font-size: 17px;
        }

        .feature-card p {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.8;
        }

        /* Call to action */

        .cta-section {
            padding: 70px 0;
        }

        .cta-panel {
            padding: 38px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
            background:
                radial-gradient(
                    circle at 90% 10%,
                    rgba(56, 189, 248, 0.13),
                    transparent 45%
                ),
                var(--surface);
            border: 1px solid #31465e;
            border-radius: 18px;
        }

        .cta-panel h2 {
            margin-bottom: 9px;
            color: var(--text);
            font-size: 27px;
        }

        .cta-panel p {
            max-width: 600px;
            color: var(--muted);
            font-size: 14px;
        }

        /* Footer */

        .site-footer {
            padding: 25px 0;
            background: #060b14;
            border-top: 1px solid var(--border);
        }

        .footer-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            color: var(--muted);
            font-size: 12px;
        }

        .footer-links {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
        }

        .footer-links a {
            color: var(--muted);
        }

        .footer-links a:hover {
            color: var(--blue);
        }

        /* Responsive */

        @media (max-width: 950px) {
            .hero-grid {
                grid-template-columns: 1fr;
                gap: 35px;
            }

            .hero-visual {
                min-height: 250px;

            }

            .book-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 650px) {
            .container {
                width: 90%;
            }

            .nav-container {
                padding: 15px 0;
                align-items: flex-start;
                flex-direction: column;
                gap: 15px;
            }

            .main-nav {
                width: 100%;
                gap: 10px 17px;
            }

            .hero {
                padding: 62px 0;
            }

            .hero h1 {
                font-size: 39px;
            }

            .hero-description {
                font-size: 14px;
            }

            .hero-visual {
                min-height: 230px;
                padding: 22px;
            }

            .stats-grid {
                gap: 12px;
            }

            .stat-card {
                padding: 17px;
            }

            .stat-value {
                font-size: 26px;
            }

            .catalog-section,
            .features-section {
                padding: 55px 0;
            }

            .section-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .book-grid,
            .features-grid {
                grid-template-columns: 1fr;
            }

            .cta-panel {
                align-items: flex-start;
                flex-direction: column;
                padding: 25px;
            }

            .cta-panel h2 {
                font-size: 23px;
            }

            .footer-content {
                align-items: flex-start;
                flex-direction: column;
            }

            .footer-links {
                gap: 12px;
            }
        }
    </style>
</head>

<body>
    <header class="site-header">
        <div class="container nav-container">
            <a class="brand" href="#home">
                <span class="brand-icon">📚</span>
                <span>Library<span>Hub</span></span>
            </a>

            <nav class="main-nav">
                <a href="#home">Home</a>
                <a href="#catalog">Books</a>
                <a href="#features">Features</a>
                <a class="nav-admin" href="admin_login.php">Admin Login</a>
            </nav>
        </div>
    </header>

    <main>
        <section class="hero" id="home">
            <div class="container hero-grid">
                <div>
                    <div class="eyebrow">
                        <span class="status-dot"></span>
                        SMART LIBRARY MANAGEMENT
                    </div>

                    <h1>
                        Knowledge begins with
                        <span class="gradient-text">a good book.</span>
                    </h1>

                    <p class="hero-description">
                        Manage your library books, members, borrowing,
                        and returns in one simple place.
                    </p>

                    <div class="hero-actions">
                        <a href="#catalog" class="button button-primary">
                            Explore Books →
                        </a>
                        <a href="admin_login.php"
                           class="button button-secondary">
                            Admin Login
                        </a>
                    </div>
                </div>

                <div class="hero-visual">
                    <div class="book-stack">
                        <div class="book">
                            <span class="book-number">01</span>
                            <span class="book-title">
                                Computer Science
                                <span class="book-subtitle">Technology and innovation</span>
                            </span>
                        </div>

                        <div class="book">
                            <span class="book-number">02</span>
                            <span class="book-title">
                                Programming
                                <span class="book-subtitle">Learn by building</span>
                            </span>
                        </div>

                        <div class="book">
                            <span class="book-number">03</span>
                            <span class="book-title">
                                Knowledge
                                <span class="book-subtitle">Discover something new</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="stats-section">
            <div class="container stats-grid">
                <div class="stat-card">
                    <span class="stat-label">Book Titles</span>
                    <span class="stat-value"><?= (int)$totalTitles ?></span>
                </div>

                <div class="stat-card">
                    <span class="stat-label">Available Copies</span>
                    <span class="stat-value"><?= (int)$availableCopies ?></span>
                </div>

                <div class="stat-card">
                    <span class="stat-label">Registered Members</span>
                    <span class="stat-value"><?= (int)$totalMembers ?></span>
                </div>

                <div class="stat-card">
                    <span class="stat-label">Books Borrowed</span>
                    <span class="stat-value"><?= (int)$borrowedBooks ?></span>
                </div>
            </div>
        </section>

        <section class="catalog-section" id="catalog">
            <div class="container">
                <div class="section-heading">
                    <div>
                        <div class="section-kicker">OUR COLLECTION</div>
                        <h2>Recently Added Books</h2>
                    </div>

                    <p class="section-description">
                        Explore the latest books available in our library.
                    </p>
                </div>

                <div class="book-grid">
                    <?php if (empty($recentBooks)): ?>
                        <div class="empty-state">
                            <h3>No books added yet</h3>
                            <p>
                                Books added to the library will appear here.
                            </p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentBooks as $book): ?>
                            <article class="book-card">
                                <div class="book-card-icon">📖</div>

                                <div class="book-category">
                                    <?= e($book['category'] ?: 'GENERAL') ?>
                                </div>

                                <h3><?= e($book['title']) ?></h3>

                                <p class="book-author">
                                    By <?= e($book['author']) ?>
                                </p>

                                <?php if ((int)$book['available_copies'] > 0): ?>
                                    <span class="availability">
                                        ● Available:
                                        <?= (int)$book['available_copies'] ?>
                                    </span>
                                <?php else: ?>
                                    <span class="availability unavailable">
                                        Currently unavailable
                                    </span>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="features-section" id="features">
            <div class="container">
                <div class="section-heading">
                    <div>
                        <div class="section-kicker">LIBRARY SERVICES</div>
                        <h2>Everything in One Place</h2>
                    </div>
                </div>

                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon">📚</div>
                        <h3>Book Management</h3>
                        <p>
                            Organize book titles, authors, categories,
                            and available copies.
                        </p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-icon">👥</div>
                        <h3>Member Management</h3>
                        <p>
                            Keep library member information organized
                            in one place.
                        </p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-icon">🔄</div>
                        <h3>Borrow and Return</h3>
                        <p>
                            Track borrowed books, due dates,
                            and returned books.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section class="cta-section">
            <div class="container">
                <div class="cta-panel">
                    <div>
                        <h2>Manage Your Library</h2>
                        <p>
                            Sign in as an administrator to manage books,
                            members, and borrowing records.
                        </p>
                    </div>

                    <a href="admin_login.php"
                       class="button button-primary">
                        Go to Admin Login →
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-content">
            <p>© <?= date('Y') ?> LibraryHub. Library Management System.</p>

            <div class="footer-links">
                <a href="#home">Home</a>
                <a href="#catalog">Books</a>
                <a href="#features">Features</a>
            </div>
        </div>
    </footer>
</body>
</html>