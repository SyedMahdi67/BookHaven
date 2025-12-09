<?php

declare(strict_types=1);
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}


// Database configuration
const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'book_haven';
const DB_USER = 'root';
const DB_PASS = '';

// Handle password update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_password') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $user_id = $_SESSION['user_id'];
    if (!$current_password || !$new_password || !$confirm_password) {
        flash('error', 'All password fields are required.');
    } elseif ($new_password !== $confirm_password) {
        flash('error', 'New passwords do not match.');
    } elseif (strlen($new_password) < 6) {
        flash('error', 'New password must be at least 6 characters.');
    } else {
        try {
            $db = pdo();
            $stmt = $db->prepare('SELECT password FROM users WHERE id = ?');
            $stmt->execute([$user_id]);
            $row = $stmt->fetch();
            if (!$row || !password_verify($current_password, $row['password'])) {
                flash('error', 'Current password is incorrect.');
            } else {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
                $stmt->execute([$new_hash, $user_id]);
                flash('success', 'Password updated successfully.');
            }
        } catch (Exception $e) {
            flash('error', 'Error: ' . $e->getMessage());
        }
    }
}

function pdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flashes(): array
{
    $l = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $l;
}

function h(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

function like_term(string $q): string
{
    return '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Handle pre-booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'pre_book') {
    $book_id = (int)($_POST['book_id'] ?? 0);
    $user_id = $_SESSION['user_id'];

    if ($book_id > 0) {
        try {
            $db = pdo();

            // Check if book exists and is available
            $stmt = $db->prepare('SELECT id, title, available_copies FROM books WHERE id = ?');
            $stmt->execute([$book_id]);
            $book = $stmt->fetch();

            if (!$book) {
                flash('error', 'Book not found.');
            } elseif ($book['available_copies'] <= 0) {
                flash('error', 'This book is currently not available for pre-booking.');
            } else {
                // Check if user already has a pre-booking for this book
                $stmt = $db->prepare('SELECT id FROM pre_bookings WHERE user_id = ? AND book_id = ? AND status = "pending"');
                $stmt->execute([$user_id, $book_id]);
                if ($stmt->fetch()) {
                    flash('error', 'You already have a pending pre-booking for this book.');
                } else {
                    // Create pre-booking
                    $stmt = $db->prepare('INSERT INTO pre_bookings (user_id, book_id, status, requested_date) VALUES (?, ?, "pending", NOW())');
                    $stmt->execute([$user_id, $book_id]);
                    flash('success', 'Pre-booking request submitted successfully!');
                }
            }
        } catch (Exception $e) {
            flash('error', 'Error: ' . $e->getMessage());
        }
    }
}

// Get search query
$search = trim($_GET['search'] ?? '');
$genre_filter = trim($_GET['genre'] ?? '');

// Pagination settings
$books_per_page = 16; // 4 rows × 4 columns
$current_page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($current_page - 1) * $books_per_page;

// Fetch books
$books = [];
$genres = [];
$total_books = 0;
try {
    $db = pdo();

    // Build query with search and filters
    $where_conditions = ["b.available_copies > 0"];
    $params = [];

    if ($search !== '') {
        $where_conditions[] = "(b.title LIKE :search OR a.name LIKE :search OR b.isbn LIKE :search)";
        $params[':search'] = like_term($search);
    }

    if ($genre_filter !== '') {
        $where_conditions[] = "b.genre = :genre";
        $params[':genre'] = $genre_filter;
    }

    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

    // First, get total count for pagination
    $count_sql = "SELECT COUNT(*) FROM books b JOIN authors a ON b.author_id = a.id $where_clause";
    $count_stmt = $db->prepare($count_sql);
    foreach ($params as $key => $value) {
        $count_stmt->bindValue($key, $value);
    }
    $count_stmt->execute();
    $total_books = $count_stmt->fetchColumn();

    // Calculate total pages
    $total_pages = ceil($total_books / $books_per_page);

    // Ensure current page is within valid range
    if ($current_page > $total_pages && $total_pages > 0) {
        $current_page = $total_pages;
        $offset = ($current_page - 1) * $books_per_page;
    }

    // Get books for current page
    $sql = "SELECT b.id, b.title, b.isbn, b.available_copies, b.total_copies, 
                   a.name as author_name, b.genre, a.bio as author_bio,
                   b.cover_image,
                   b.description
            FROM books b 
            JOIN authors a ON b.author_id = a.id 
            $where_clause 
            ORDER BY b.title ASC
            LIMIT :limit OFFSET :offset";

    $stmt = $db->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $books_per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $books = $stmt->fetchAll();

    // Get available genres for filter
    $genres = $db->query("SELECT DISTINCT genre FROM books WHERE genre IS NOT NULL AND genre != '' ORDER BY genre")->fetchAll();
} catch (Exception $e) {
    flash('error', 'Database error: ' . $e->getMessage());
}

// Get user's pre-bookings
$user_pre_bookings = [];
try {
    $stmt = $db->prepare("
        SELECT pb.id, pb.status, pb.requested_date, b.title, a.name as author_name
        FROM pre_bookings pb
        JOIN books b ON pb.book_id = b.id
        JOIN authors a ON b.author_id = a.id
        WHERE pb.user_id = ?
        ORDER BY pb.requested_date DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $user_pre_bookings = $stmt->fetchAll();
} catch (Exception $e) {
    // Handle error silently
}

// Quick aggregates + recent loans for the Total Loans hovercard
$loan_stats = ['on_loan' => 0, 'overdue' => 0, 'returned' => 0, 'next_due' => null];
$recent_loans = [];
try {
    $stmt = $db->prepare("
        SELECT 
            SUM(status='on_loan')   AS on_loan,
            SUM(status='overdue')   AS overdue,
            SUM(status='returned')  AS returned,
            MIN(CASE WHEN status='on_loan' THEN due_date END) AS next_due
        FROM loans 
        WHERE user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $loan_stats = $stmt->fetch() ?: $loan_stats;

    $stmt = $db->prepare("
        SELECT b.title, a.name AS author_name, l.due_date, l.status, l.loan_date
        FROM loans l
        JOIN books b ON l.book_id = b.id
        JOIN authors a ON b.author_id = a.id
        WHERE l.user_id = ?
        ORDER BY l.loan_date DESC
        LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $recent_loans = $stmt->fetchAll();
} catch (Exception $e) {
    // fail silently for hovercard
}

// Handle due date extension request (with new_due_date and reason)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'request_extension') {
    $loan_id = (int)($_POST['loan_id'] ?? 0);
    $user_id = $_SESSION['user_id'];
    $new_due_date = $_POST['new_due_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    if ($loan_id > 0 && $new_due_date) {
        try {
            $db = pdo();
            // Check if the loan belongs to the user and is on loan or overdue
            $stmt = $db->prepare('SELECT id, due_date FROM loans WHERE id = ? AND user_id = ? AND status IN ("on_loan", "overdue")');
            $stmt->execute([$loan_id, $user_id]);
            $loan = $stmt->fetch();
            if (!$loan) {
                flash('error', 'Invalid loan for extension request.');
            } else {
                // Check if already requested and pending
                $stmt = $db->prepare('SELECT id FROM extension_request WHERE loan_id = ? AND status = "pending"');
                $stmt->execute([$loan_id]);
                if ($stmt->fetch()) {
                    flash('error', 'You already have a pending extension request for this loan.');
                } else {
                    // Insert extension request
                    $stmt = $db->prepare('INSERT INTO extension_request (loan_id, user_id, new_due_date, reason, status, requested_extension_date, created_at, updated_at) VALUES (?, ?, ?, ?, "pending", NOW(), NOW(), NOW())');
                    $stmt->execute([$loan_id, $user_id, $new_due_date, $reason]);
                    flash('success', 'Extension request submitted. Await admin approval.');
                }
            }
        } catch (Exception $e) {
            flash('error', 'Error: ' . $e->getMessage());
        }
    } else {
        flash('error', 'Please provide a new due date.');
    }
}
// Fetch extension requests for user's loans (loan_id => [status, new_due_date, reason])
$extension_requests = [];
try {
    $stmt = $db->prepare('SELECT loan_id, status, new_due_date, reason FROM extension_request WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    foreach ($stmt->fetchAll() as $er) {
        $extension_requests[$er['loan_id']] = $er;
    }
} catch (Exception $e) {
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Library Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        .book-card {
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .book-card:hover {
            transform: translateY(-4px);
        }
    </style>
</head>

<body class="bg-gradient-to-br from-slate-900 via-purple-900 to-slate-900 min-h-screen">
    <!-- Header -->
    <header class="bg-white/10 backdrop-blur-lg border-b border-white/20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-4">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-indigo-600 rounded-xl flex items-center justify-center">
                            <span class="text-xl">📚</span>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold text-white">Book Haven</h1>
                            <p class="text-slate-400 text-sm">Welcome, <?= h($_SESSION['user_name']) ?></p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center space-x-4">
                    <button id="openPasswordModalBtn" class="text-slate-400 hover:text-white transition-colors px-3 py-2 rounded-lg border border-white/20 bg-white/10">Update Password</button>
                    <a href="?logout=1" class="text-slate-400 hover:text-white transition-colors">
                        <i data-lucide="log-out" class="w-5 h-5"></i>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Flash Messages -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
        <?php foreach (flashes() as $f): ?>
            <div
                class="mb-4 p-4 rounded-xl <?= $f['type'] === 'success' ? 'bg-emerald-500/10 text-emerald-300 ring-1 ring-emerald-500/30' : 'bg-rose-500/10 text-rose-300 ring-1 ring-rose-500/30' ?>">
                <?= h($f['msg']) ?>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <!-- Update Password Modal -->
        <div id="passwordModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40">
            <div class="bg-slate-900 rounded-2xl shadow-xl p-8 max-w-md w-full relative">
                <button id="closePasswordModalBtn" class="absolute top-3 right-3 text-slate-400 hover:text-white text-xl">&times;</button>
                <h2 class="text-xl font-bold text-white mb-4">Update Password</h2>
                <form method="post" class="space-y-4">
                    <input type="hidden" name="action" value="update_password">
                    <div>
                        <label class="block text-slate-300 mb-1">Current Password</label>
                        <input type="password" name="current_password" class="w-full px-4 py-2 rounded-xl bg-white/20 border border-white/20 text-white focus:outline-none" required>
                    </div>
                    <div>
                        <label class="block text-slate-300 mb-1">New Password</label>
                        <input type="password" name="new_password" class="w-full px-4 py-2 rounded-xl bg-white/20 border border-white/20 text-white focus:outline-none" required>
                    </div>
                    <div>
                        <label class="block text-slate-300 mb-1">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="w-full px-4 py-2 rounded-xl bg-white/20 border border-white/20 text-white focus:outline-none" required>
                    </div>
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-semibold py-2 px-4 rounded-xl transition-colors">Update Password</button>
                </form>
            </div>
        </div>
        <!-- Search and Filters -->
        <div class="mb-8">
            <form method="get" class="flex flex-col sm:flex-row gap-4">
                <div class="flex-1">
                    <div class="relative">
                        <i data-lucide="search"
                            class="absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-400 w-5 h-5"></i>
                        <input type="text" name="search" value="<?= h($search) ?>"
                            placeholder="Search books by title, author, or ISBN..."
                            class="w-full pl-10 pr-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            id="search-input">
                    </div>
                </div>

                <div class="sm:w-48">
                    <select name="genre"
                        class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        id="genre-select">
                        <option value="" class="bg-slate-800 text-white">All Genres</option>
                        <?php foreach ($genres as $genre): ?>
                            <option value="<?= h($genre['genre']) ?>"
                                <?= $genre_filter === $genre['genre'] ? 'selected' : '' ?> class="bg-slate-800 text-white">
                                <?= h($genre['genre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit"
                    class="px-6 py-3 bg-indigo-600 hover:bg-indigo-500 text-white font-semibold rounded-xl transition-colors hidden"
                    tabindex="-1">
                    Search
                </button>

                <?php if ($search || $genre_filter): ?>
                    <a href="user_dashboard.php?page=1"
                        class="px-6 py-3 bg-slate-700 hover:bg-slate-600 text-white font-semibold rounded-xl transition-colors">
                        Clear
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white/10 backdrop-blur-lg rounded-2xl p-6 border border-white/20">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-slate-400 text-sm">Available Books</p>
                        <p class="text-3xl font-bold text-white"><?= $total_books ?></p>
                    </div>
                    <div class="w-12 h-12 bg-indigo-600/20 rounded-xl flex items-center justify-center">
                        <i data-lucide="book-open" class="w-6 h-6 text-indigo-400"></i>
                    </div>
                </div>
            </div>

            <div
                class="bg-white/10 backdrop-blur-lg rounded-2xl p-6 border border-white/20 relative cursor-pointer"
                data-panel-target="#prebooking-panel-flow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-slate-400 text-sm">Your Pre-bookings</p>
                        <p class="text-3xl font-bold text-white"><?= count($user_pre_bookings) ?></p>
                    </div>
                    <div class="w-12 h-12 bg-emerald-600/20 rounded-xl flex items-center justify-center">
                        <i data-lucide="bookmark" class="w-6 h-6 text-emerald-400"></i>
                    </div>
                </div>
            </div>


            <div
                class="bg-white/10 backdrop-blur-lg rounded-2xl p-6 border border-white/20 relative cursor-pointer"
                data-panel-target="#totalloans-panel-flow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-slate-400 text-sm">Total Loans</p>
                        <p class="text-3xl font-bold text-white">
                            <?php
                            try {
                                $stmt = $db->prepare("SELECT COUNT(*) FROM loans WHERE user_id = ?");
                                $stmt->execute([$_SESSION['user_id']]);
                                echo (int)$stmt->fetchColumn();
                            } catch (Exception $e) {
                                echo '0';
                            }
                            ?>
                        </p>
                    </div>
                    <div class="w-12 h-12 bg-amber-600/20 rounded-xl flex items-center justify-center">
                        <i data-lucide="book-open" class="w-6 h-6 text-amber-400"></i>
                    </div>
                </div>
            </div>

        </div>
        <!-- Flow Panels (expand/collapse will push content down) -->
        <div id="stats-panels" class="space-y-4">
            <!-- Pre‑bookings flow panel -->
            <div id="prebooking-panel-flow"
                class="max-h-0 overflow-hidden transition-[max-height] duration-300 ease-in-out
              bg-white/10 backdrop-blur-lg rounded-2xl border border-white/20">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="text-white font-semibold text-lg">Your Pre-bookings</h4>
                        <a href="#prebookings" class="text-indigo-300 text-sm hover:underline">See all</a>
                    </div>

                    <?php if (!empty($user_pre_bookings)): ?>
                        <ul class="divide-y divide-white/10">
                            <?php foreach (array_slice($user_pre_bookings, 0, 6) as $pb): ?>
                                <?php
                                $status_colors = [
                                    'pending'  => 'bg-amber-600/20 text-amber-300',
                                    'approved' => 'bg-emerald-600/20 text-emerald-300',
                                    'rejected' => 'bg-rose-600/20 text-rose-300',
                                ];
                                $color = $status_colors[$pb['status']] ?? 'bg-slate-600/20 text-slate-300';
                                ?>
                                <li class="py-3 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-white text-sm font-medium truncate"><?= h($pb['title']) ?></p>
                                        <p class="text-slate-400 text-xs truncate">by <?= h($pb['author_name']) ?></p>
                                    </div>
                                    <div class="text-right">
                                        <span class="px-2 py-1 rounded-full text-[10px] <?= $color ?>">
                                            <?= ucfirst($pb['status']) ?>
                                        </span>
                                        <div class="text-slate-400 text-xs mt-1">
                                            <?= date('M j, Y', strtotime($pb['requested_date'])) ?>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-slate-300 text-sm">You don't have any pre-bookings yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Total Loans flow panel -->
            <div id="totalloans-panel-flow"
                class="max-h-0 overflow-hidden transition-[max-height] duration-300 ease-in-out
              bg-white/10 backdrop-blur-lg rounded-2xl border border-white/20">
                <div class="p-6">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
                        <div class="bg-white/5 rounded-lg p-3 border border-white/10">
                            <p class="text-slate-400 text-xs">On loan</p>
                            <p class="text-white font-semibold"><?= (int)($loan_stats['on_loan'] ?? 0) ?></p>
                        </div>
                        <div class="bg-white/5 rounded-lg p-3 border border-white/10">
                            <p class="text-slate-400 text-xs">Overdue</p>
                            <p class="text-rose-300 font-semibold"><?= (int)($loan_stats['overdue'] ?? 0) ?></p>
                        </div>
                        <div class="bg-white/5 rounded-lg p-3 border border-white/10">
                            <p class="text-slate-400 text-xs">Returned</p>
                            <p class="text-emerald-300 font-semibold"><?= (int)($loan_stats['returned'] ?? 0) ?></p>
                        </div>
                    </div>

                    <div class="mb-4">
                        <p class="text-slate-400 text-xs">Next due date</p>
                        <p class="text-white text-sm font-medium">
                            <?php
                            if (!empty($loan_stats['next_due'])) {
                                echo date('M j, Y', strtotime($loan_stats['next_due']));
                            } else {
                                echo '—';
                            }
                            ?>
                        </p>
                    </div>

                    <div class="flex items-center justify-between mb-2">
                        <h4 class="text-white font-semibold">Recent loans</h4>
                        <a href="#lentbooks" class="text-indigo-300 text-sm hover:underline">Go to list</a>
                    </div>

                    <?php if (!empty($recent_loans)): ?>
                        <ul class="divide-y divide-white/10">
                            <?php foreach ($recent_loans as $rl): ?>
                                <?php
                                $s = $rl['status'];
                                $pill = $s === 'returned' ? 'bg-emerald-600/20 text-emerald-300'
                                    : ($s === 'overdue' ? 'bg-rose-600/20 text-rose-300'
                                        : 'bg-blue-600/20 text-blue-300');
                                ?>
                                <li class="py-3 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-white text-sm font-medium truncate"><?= h($rl['title']) ?></p>
                                        <p class="text-slate-400 text-xs truncate">by <?= h($rl['author_name']) ?></p>
                                    </div>
                                    <div class="text-right">
                                        <span class="px-2 py-1 rounded-full text-[10px] <?= $pill ?>">
                                            <?= $s === 'on_loan' ? 'On loan' : ucfirst($s) ?>
                                        </span>
                                        <?php if (!empty($rl['due_date'])): ?>
                                            <div class="text-slate-400 text-xs mt-1">
                                                Due <?= date('M j, Y', strtotime($rl['due_date'])) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-slate-300 text-sm">No loans yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>


        <!-- Books Grid (AJAX target) -->
        <div class="mb-12" id="books-grid-section">
            <h2 class="text-2xl font-bold text-white mb-6">Available Books</h2>
            <?php if (empty($books)): ?>
                <div class="text-center py-12">
                    <div class="w-24 h-24 bg-slate-700/50 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i data-lucide="book-x" class="w-12 h-12 text-slate-400"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-white mb-2">No books found</h3>
                    <p class="text-slate-400">Try adjusting your search criteria or check back later.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    <?php foreach ($books as $book): ?>
                        <div class="book-card bg-white/10 backdrop-blur-lg rounded-2xl border border-white/20 overflow-hidden">
                            <!-- Book Cover -->
                            <div class="aspect-[3/4] relative overflow-hidden">
                                <?php
                                $cover_path = 'covers/' . $book['cover_image'];
                                $has_cover = $book['cover_image'] && file_exists($cover_path) && is_file($cover_path);
                                ?>
                                <?php if ($has_cover): ?>
                                    <!-- Actual cover image -->
                                    <img src="<?= h($cover_path) ?>" alt="<?= h($book['title']) ?>"
                                        class="w-full h-full object-cover"
                                        onerror="this.parentElement.innerHTML='<div class=\'w-full h-full bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center relative\'><div class=\'absolute inset-0 bg-black/20\'></div><div class=\'relative z-10 text-center p-4\'><div class=\'text-6xl mb-2\'>📖</div><div class=\'text-white font-semibold text-sm leading-tight\'><?= h($book['title']) ?></div></div></div>'">
                                <?php else: ?>
                                    <!-- Placeholder design -->
                                    <div
                                        class="w-full h-full bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center relative">
                                        <div class="absolute inset-0 bg-black/20"></div>
                                        <div class="relative z-10 text-center p-4">
                                            <div class="text-6xl mb-2">📖</div>
                                            <div class="text-white font-semibold text-sm leading-tight"><?= h($book['title']) ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <!-- Book Info -->
                            <div class="p-6">
                                <h3 class="text-lg font-bold text-white mb-2 line-clamp-2"><?= h($book['title']) ?></h3>
                                <p class="text-slate-300 text-sm mb-2">by <?= h($book['author_name']) ?></p>
                                <?php if ($book['genre']): ?>
                                    <span class="inline-block bg-indigo-600/20 text-indigo-300 text-xs px-2 py-1 rounded-full mb-3">
                                        <?= h($book['genre']) ?>
                                    </span>
                                <?php endif; ?>
                                <?php if ($book['description']): ?>
                                    <p class="text-slate-400 text-sm mb-4 line-clamp-3"><?= h($book['description']) ?></p>
                                <?php endif; ?>
                                <div class="flex items-center justify-between text-sm text-slate-400 mb-4">
                                    <span>Available: <?= (int)$book['available_copies'] ?></span>
                                    <span>Total: <?= (int)$book['total_copies'] ?></span>
                                </div>
                                <form method="post" class="space-y-2">
                                    <input type="hidden" name="action" value="pre_book">
                                    <input type="hidden" name="book_id" value="<?= (int)$book['id'] ?>">
                                    <div class="flex gap-2">
                                        <a href="bookdetails.php?id=<?= (int)$book['id'] ?>"
                                            class="flex-1 bg-slate-700 hover:bg-slate-600 text-white font-semibold py-2 px-4 rounded-xl transition-colors text-center">
                                            View Details
                                        </a>
                                        <button type="submit"
                                            class="flex-1 bg-indigo-600 hover:bg-indigo-500 text-white font-semibold py-2 px-4 rounded-xl transition-colors">
                                            Pre-Book
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="flex justify-center mt-8 mb-12">
                <nav
                    class="inline-flex items-center -space-x-px rounded-xl bg-white/10 backdrop-blur-lg border border-white/20">
                    <?php if ($current_page > 1): ?>
                        <a href="?search=<?= h($search) ?>&genre=<?= h($genre_filter) ?>&page=<?= $current_page - 1 ?>"
                            class="px-4 py-3 leading-tight text-slate-400 bg-white/10 hover:bg-white/20 rounded-l-lg border border-white/20 transition-colors">
                            <i data-lucide="chevron-left" class="w-4 h-4"></i>
                            <span class="ml-1">Previous</span>
                        </a>
                    <?php endif; ?>

                    <!-- Page Numbers -->
                    <div class="flex items-center">
                        <?php
                        $start_page = max(1, $current_page - 2);
                        $end_page = min($total_pages, $current_page + 2);

                        // Always show first page if not in range
                        if ($start_page > 1) {
                            echo '<a href="?search=' . h($search) . '&genre=' . h($genre_filter) . '&page=1" class="px-3 py-3 leading-tight text-slate-400 bg-white/10 hover:bg-white/20 border border-white/20 transition-colors">1</a>';
                            if ($start_page > 2) {
                                echo '<span class="px-2 py-3 text-slate-400 bg-white/10 border border-white/20">...</span>';
                            }
                        }

                        for ($i = $start_page; $i <= $end_page; $i++):
                        ?>
                            <a href="?search=<?= h($search) ?>&genre=<?= h($genre_filter) ?>&page=<?= $i ?>"
                                class="px-3 py-3 leading-tight border border-white/20 transition-colors <?= $i === $current_page ? 'text-white bg-indigo-600/20' : 'text-slate-400 bg-white/10 hover:bg-white/20' ?>">
                                <?= $i ?>
                            </a>
                        <?php endfor;

                        // Always show last page if not in range
                        if ($end_page < $total_pages) {
                            if ($end_page < $total_pages - 1) {
                                echo '<span class="px-2 py-3 text-slate-400 bg-white/10 border border-white/20">...</span>';
                            }
                            echo '<a href="?search=' . h($search) . '&genre=' . h($genre_filter) . '&page=' . $total_pages . '" class="px-3 py-3 leading-tight text-slate-400 bg-white/10 hover:bg-white/20 border border-white/20 transition-colors">' . $total_pages . '</a>';
                        }
                        ?>
                    </div>

                    <?php if ($current_page < $total_pages): ?>
                        <a href="?search=<?= h($search) ?>&genre=<?= h($genre_filter) ?>&page=<?= $current_page + 1 ?>"
                            class="px-4 py-3 leading-tight text-slate-400 bg-white/10 hover:bg-white/20 rounded-r-lg border border-white/20 transition-colors">
                            <span class="mr-1">Next</span>
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
        <?php endif; ?>

        <!-- User's Pre-bookings -->
        <?php if (!empty($user_pre_bookings)): ?>
            <div class="bg-white/10 backdrop-blur-lg rounded-2xl p-6 border border-white/20">
                <h2 class="text-2xl font-bold text-white mb-6">Your Pre-bookings</h2>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-slate-400 border-b border-slate-700">
                            <tr>
                                <th class="text-left py-3 px-4">Book</th>
                                <th class="text-left py-3 px-4">Author</th>
                                <th class="text-left py-3 px-4">Status</th>
                                <th class="text-left py-3 px-4">Requested</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-700">
                            <?php foreach ($user_pre_bookings as $booking): ?>
                                <tr>
                                    <td class="py-3 px-4 font-medium text-white"><?= h($booking['title']) ?></td>
                                    <td class="py-3 px-4 text-slate-300"><?= h($booking['author_name']) ?></td>
                                    <td class="py-3 px-4">
                                        <?php
                                        $status_colors = [
                                            'pending' => 'bg-amber-600/20 text-amber-300',
                                            'approved' => 'bg-emerald-600/20 text-emerald-300',
                                            'rejected' => 'bg-rose-600/20 text-rose-300'
                                        ];
                                        $color = $status_colors[$booking['status']] ?? 'bg-slate-600/20 text-slate-300';
                                        ?>
                                        <span class="px-2 py-1 rounded-full text-xs <?= $color ?>">
                                            <?= ucfirst($booking['status']) ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-slate-400">
                                        <?= date('M j, Y', strtotime($booking['requested_date'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- User's Lent Books -->
        <?php
        // Get user's lent books
        $user_lent_books = [];
        try {
            $stmt = $db->prepare("
                SELECT l.id, l.loan_date, l.due_date, l.return_date, l.status,
                       b.title, b.isbn, b.cover_image, b.description,
                       a.name as author_name, b.genre
                FROM loans l
                JOIN books b ON l.book_id = b.id
                JOIN authors a ON b.author_id = a.id
                WHERE l.user_id = ?
                ORDER BY l.loan_date DESC
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $user_lent_books = $stmt->fetchAll();
        } catch (Exception $e) {
            // Handle error silently
        }
        ?>

        <?php if (!empty($user_lent_books)): ?>
            <div class="bg-white/10 backdrop-blur-lg rounded-2xl p-6 border border-white/20 mt-8">
                <h2 class="text-2xl font-bold text-white mb-6">Your Lent Books</h2>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <?php foreach ($user_lent_books as $loan): ?>
                        <div class="bg-white/5 backdrop-blur-lg rounded-xl border border-white/10 p-6">
                            <!-- Book Header -->
                            <div class="flex items-start gap-4 mb-4">
                                <!-- Book Cover -->
                                <div class="w-16 h-20 flex-shrink-0">
                                    <?php
                                    $cover_path = 'covers/' . $loan['cover_image'];
                                    $has_cover = $loan['cover_image'] && file_exists($cover_path) && is_file($cover_path);
                                    ?>

                                    <?php if ($has_cover): ?>
                                        <img src="<?= h($cover_path) ?>" alt="<?= h($loan['title']) ?>"
                                            class="w-full h-full object-cover rounded-lg"
                                            onerror="this.parentElement.innerHTML='<div class=\'w-full h-full bg-gradient-to-br from-indigo-500 to-purple-600 rounded-lg flex items-center justify-center\'><div class=\'text-2xl\'>📖</div></div>'">
                                    <?php else: ?>
                                        <div
                                            class="w-full h-full bg-gradient-to-br from-indigo-500 to-purple-600 rounded-lg flex items-center justify-center">
                                            <div class="text-2xl">📖</div>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Book Info -->
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-lg font-bold text-white mb-1 line-clamp-2"><?= h($loan['title']) ?></h3>
                                    <p class="text-slate-300 text-sm mb-2">by <?= h($loan['author_name']) ?></p>

                                    <?php if ($loan['genre']): ?>
                                        <span class="inline-block bg-indigo-600/20 text-indigo-300 text-xs px-2 py-1 rounded-full">
                                            <?= h($loan['genre']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Loan Details -->
                            <div class="space-y-3 mb-4">
                                <div class="grid grid-cols-2 gap-4 text-sm">
                                    <div>
                                        <span class="text-slate-400">Loan Date:</span>
                                        <span
                                            class="text-white ml-2"><?= date('M j, Y', strtotime($loan['loan_date'])) ?></span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400">Due Date:</span>
                                        <span class="text-white ml-2"><?= date('M j, Y', strtotime($loan['due_date'])) ?></span>
                                    </div>
                                </div>

                                <?php if ($loan['return_date']): ?>
                                    <div>
                                        <span class="text-slate-400">Returned:</span>
                                        <span class="text-white ml-2"><?= date('M j, Y', strtotime($loan['return_date'])) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Status Badge and Extension Request -->
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <?php
                                $status_colors = [
                                    'on_loan' => 'bg-blue-600/20 text-blue-300',
                                    'returned' => 'bg-emerald-600/20 text-emerald-300',
                                    'overdue' => 'bg-rose-600/20 text-rose-300'
                                ];
                                $color = $status_colors[$loan['status']] ?? 'bg-slate-600/20 text-slate-300';
                                ?>
                                <span class="px-3 py-1 rounded-full text-xs font-medium <?= $color ?>">
                                    <?php
                                    switch ($loan['status']) {
                                        case 'on_loan':
                                            echo 'Currently Borrowed';
                                            break;
                                        case 'returned':
                                            echo 'Returned';
                                            break;
                                        case 'overdue':
                                            echo 'Overdue';
                                            break;
                                        default:
                                            echo ucfirst($loan['status']);
                                    }
                                    ?>
                                </span>

                                <?php
                                // Show extension request button if on_loan or overdue and not already requested/pending/approved
                                $can_request_extension = in_array($loan['status'], ['on_loan', 'overdue']);

                                $ext = $extension_requests[$loan['id']] ?? null;
                                ?>
                                <?php if ($can_request_extension): ?>
                                    <?php if ($ext && $ext['status'] === 'pending'): ?>
                                        <span class="px-3 py-1 rounded-full text-xs bg-amber-600/20 text-amber-300">Extension Pending (to <?= h($ext['new_due_date']) ?>)</span>
                                        <?php if ($ext['reason']): ?><span class="ml-2 text-xs text-slate-400">Reason: <?= h($ext['reason']) ?></span><?php endif; ?>
                                    <?php elseif ($ext && $ext['status'] === 'approved'): ?>
                                        <span class="px-3 py-1 rounded-full text-xs bg-emerald-600/20 text-emerald-300">Extension Approved (to <?= h($ext['new_due_date']) ?>)</span>
                                    <?php elseif ($ext && $ext['status'] === 'rejected'): ?>
                                        <span class="px-3 py-1 rounded-full text-xs bg-rose-600/20 text-rose-300">Extension Rejected</span>
                                    <?php elseif (!$ext): ?>
                                        <form method="post" class="inline-block m-0 p-0 flex flex-col gap-1 items-start">
                                            <input type="hidden" name="action" value="request_extension">
                                            <input type="hidden" name="loan_id" value="<?= (int)$loan['id'] ?>">
                                            <input type="date" name="new_due_date" min="<?= date('Y-m-d', strtotime($loan['due_date'] . ' +1 day')) ?>" required class="rounded px-2 py-1 text-xs mb-1">
                                            <input type="text" name="reason" placeholder="Reason (optional)" class="rounded px-2 py-1 text-xs mb-1">
                                            <button type="submit" class="px-3 py-1 rounded-full text-xs bg-indigo-600/20 text-indigo-300 hover:bg-indigo-600/40 transition-colors">Request Extension</button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <?php if ($loan['status'] === 'on_loan'): ?>
                                    <?php
                                    $due_date = new DateTime($loan['due_date']);
                                    $today = new DateTime();
                                    $days_remaining = $today->diff($due_date)->days;
                                    $is_overdue = $due_date < $today;
                                    ?>
                                    <div class="text-right">
                                        <?php if ($is_overdue): ?>
                                            <span class="text-rose-400 text-sm font-medium">
                                                <?= $days_remaining ?> day<?= $days_remaining != 1 ? 's' : '' ?> overdue
                                            </span>
                                        <?php else: ?>
                                            <span class="text-emerald-400 text-sm font-medium">
                                                <?= $days_remaining ?> day<?= $days_remaining != 1 ? 's' : '' ?> remaining
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Book Description -->
                            <?php if ($loan['description']): ?>
                                <div class="mt-4 pt-4 border-t border-white/10">
                                    <p class="text-slate-400 text-sm line-clamp-3"><?= h($loan['description']) ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="bg-white/10 backdrop-blur-lg rounded-2xl p-6 border border-white/20 mt-8">
                <h2 class="text-2xl font-bold text-white mb-6">Your Lent Books</h2>
                <div class="text-center py-8">
                    <div class="w-20 h-20 bg-slate-700/50 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i data-lucide="book-open" class="w-10 h-10 text-slate-400"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-white mb-2">No books borrowed yet</h3>
                    <p class="text-slate-400">You haven't borrowed any books from the library yet.</p>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <script>
        // Password Modal logic
        document.addEventListener('DOMContentLoaded', function() {
            const openBtn = document.getElementById('openPasswordModalBtn');
            const modal = document.getElementById('passwordModal');
            const closeBtn = document.getElementById('closePasswordModalBtn');
            if (openBtn && modal && closeBtn) {
                openBtn.addEventListener('click', function() {
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                });
                closeBtn.addEventListener('click', function() {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                });
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) {
                        modal.classList.add('hidden');
                        modal.classList.remove('flex');
                    }
                });
            }
        });
        lucide.createIcons();
    </script>
    <script>
        // AJAX search/filter for books grid only
        (function() {
            const form = document.querySelector('form[method="get"]');
            const searchInput = document.getElementById('search-input');
            const genreSelect = document.getElementById('genre-select');
            const booksGridSection = document.getElementById('books-grid-section');

            let lastSearch = searchInput ? searchInput.value : '';
            let lastGenre = genreSelect ? genreSelect.value : '';

            function fetchBooksGrid(params) {
                const url = new URL(window.location.href);
                url.search = '';
                for (const [key, value] of Object.entries(params)) {
                    if (value) url.searchParams.set(key, value);
                }
                // Always reset to page 1 on new search
                url.searchParams.set('page', '1');
                fetch(url.pathname + url.search, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(r => r.text())
                    .then(html => {
                        // Extract the books grid section from the returned HTML
                        const temp = document.createElement('div');
                        temp.innerHTML = html;
                        const newGrid = temp.querySelector('#books-grid-section');
                        if (newGrid && booksGridSection) {
                            booksGridSection.innerHTML = newGrid.innerHTML;
                            lucide.createIcons();
                            attachPaginationLinks();
                        }
                    });
            }

            function attachPaginationLinks() {
                // AJAXify pagination links
                const links = booksGridSection.querySelectorAll('.book-page-link');
                links.forEach(link => {
                    link.addEventListener('click', function(e) {
                        e.preventDefault();
                        const url = new URL(link.href, window.location.origin);
                        fetch(url.pathname + url.search, {
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            })
                            .then(r => r.text())
                            .then(html => {
                                const temp = document.createElement('div');
                                temp.innerHTML = html;
                                const newGrid = temp.querySelector('#books-grid-section');
                                if (newGrid && booksGridSection) {
                                    booksGridSection.innerHTML = newGrid.innerHTML;
                                    lucide.createIcons();
                                    attachPaginationLinks();
                                }
                            });
                    });
                });
            }

            if (form && searchInput && genreSelect && booksGridSection) {
                let debounceTimer;
                searchInput.addEventListener('input', function() {
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(() => {
                        if (searchInput.value !== lastSearch || genreSelect.value !== lastGenre) {
                            lastSearch = searchInput.value;
                            lastGenre = genreSelect.value;
                            fetchBooksGrid({
                                search: searchInput.value,
                                genre: genreSelect.value
                            });
                        }
                    }, 300);
                });
                genreSelect.addEventListener('change', function() {
                    if (searchInput.value !== lastSearch || genreSelect.value !== lastGenre) {
                        lastSearch = searchInput.value;
                        lastGenre = genreSelect.value;
                        fetchBooksGrid({
                            search: searchInput.value,
                            genre: genreSelect.value
                        });
                    }
                });
                attachPaginationLinks();
            }

            // If AJAX request, only render books grid section
            <?php if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest'): ?>
                document.body.innerHTML = document.getElementById('books-grid-section').outerHTML;
            <?php endif; ?>
        })();
    </script>
    <script>
        function openPanel(panelEl) {
            // Close others first
            document.querySelectorAll('#stats-panels > div').forEach(el => {
                if (el !== panelEl) {
                    el.style.maxHeight = '0px';
                    el.dataset.open = 'false';
                }
            });
            // Open selected
            panelEl.style.maxHeight = panelEl.scrollHeight + 'px';
            panelEl.dataset.open = 'true';
        }

        function closeAllPanels() {
            document.querySelectorAll('#stats-panels > div').forEach(el => {
                el.style.maxHeight = '0px';
                el.dataset.open = 'false';
            });
        }

        // Link cards to panels
        const cards = document.querySelectorAll('[data-panel-target]');
        cards.forEach(card => {
            const sel = card.getAttribute('data-panel-target');
            const panel = document.querySelector(sel);
            if (!panel) return;

            // When hovering the card -> open the panel
            card.addEventListener('mouseenter', () => openPanel(panel));
            // Also open on focus for keyboard users
            card.addEventListener('focusin', () => openPanel(panel));
        });

        // Keep panel open while hovering the panel itself
        document.querySelectorAll('#stats-panels > div').forEach(panel => {
            panel.addEventListener('mouseenter', () => {
                // Ensure it's open while hovering
                panel.style.maxHeight = panel.scrollHeight + 'px';
                panel.dataset.open = 'true';
            });
            // When leaving the panel, close if the mouse is not over any card
            panel.addEventListener('mouseleave', () => {
                // Delay a tick to allow moving back to a card without flicker
                setTimeout(() => {
                    const overCard = Array.from(document.querySelectorAll('[data-panel-target]'))
                        .some(card => card.matches(':hover'));
                    if (!overCard) closeAllPanels();
                }, 10);
            });
        });

        // If user leaves the stats area entirely, close panels
        const statsRegion = document.querySelector('.grid.grid-cols-1.md\\:grid-cols-3'); // your stats grid
        if (statsRegion) {
            statsRegion.addEventListener('mouseleave', () => {
                // If not hovering a panel, close
                const overPanel = Array.from(document.querySelectorAll('#stats-panels > div'))
                    .some(p => p.matches(':hover'));
                if (!overPanel) closeAllPanels();
            });
        }

        // Recompute maxHeight on resize (so it stays accurate)
        window.addEventListener('resize', () => {
            document.querySelectorAll('#stats-panels > div[data-open="true"]').forEach(panel => {
                panel.style.maxHeight = panel.scrollHeight + 'px';
            });
        });

        // Optional: collapse on Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeAllPanels();
        });
    </script>

</body>

</html>