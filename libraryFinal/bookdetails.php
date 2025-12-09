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

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_review') {
    $book_id = (int)($_POST['book_id'] ?? 0);
    $user_id = $_SESSION['user_id'];
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($book_id > 0 && $rating >= 1 && $rating <= 5) {
        try {
            $db = pdo();

            // Check if user has already reviewed this book
            $stmt = $db->prepare('SELECT id FROM book_reviews WHERE user_id = ? AND book_id = ?');
            $stmt->execute([$user_id, $book_id]);

            if ($stmt->fetch()) {
                // Update existing review
                $stmt = $db->prepare('UPDATE book_reviews SET rating = ?, comment = ?, updated_at = NOW() WHERE user_id = ? AND book_id = ?');
                $stmt->execute([$rating, $comment, $user_id, $book_id]);
                flash('success', 'Review updated successfully!');
            } else {
                // Create new review
                $stmt = $db->prepare('INSERT INTO book_reviews (user_id, book_id, rating, comment, created_at) VALUES (?, ?, ?, ?, NOW())');
                $stmt->execute([$user_id, $book_id, $rating, $comment]);
                flash('success', 'Review submitted successfully!');
            }
        } catch (Exception $e) {
            flash('error', 'Error: ' . $e->getMessage());
        }
    } else {
        flash('error', 'Please provide a valid rating (1-5).');
    }
}

// Get book ID from URL
$book_id = (int)($_GET['id'] ?? 0);

if ($book_id <= 0) {
    header('Location: user_dashboard.php');
    exit;
}

// Fetch book details
$book = null;
$reviews = [];

$user_review = null;
$average_rating = 0;
$user_can_review = false;

try {
    $db = pdo();

    // Get book details with author information
    $stmt = $db->prepare("
        SELECT b.*, a.name as author_name, a.bio as author_bio, b.genre
        FROM books b 
        JOIN authors a ON b.author_id = a.id 
        WHERE b.id = ?
    ");
    $stmt->execute([$book_id]);
    $book = $stmt->fetch();

    if (!$book) {
        header('Location: user_dashboard.php');
        exit;
    }

    // Get book reviews
    $stmt = $db->prepare("
        SELECT r.*, u.name as user_name
        FROM book_reviews r
        JOIN users u ON r.user_id = u.id
        WHERE r.book_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$book_id]);
    $reviews = $stmt->fetchAll();


    // Get user's existing review
    $stmt = $db->prepare("
        SELECT * FROM book_reviews 
        WHERE user_id = ? AND book_id = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $book_id]);
    $user_review = $stmt->fetch();

    // Check if user has borrowed (lent) this book (loan status: on_loan, returned, or overdue)
    $stmt = $db->prepare("
        SELECT COUNT(*) FROM loans WHERE user_id = ? AND book_id = ? AND status IN ('on_loan', 'returned', 'overdue')
    ");
    $stmt->execute([$_SESSION['user_id'], $book_id]);
    $user_can_review = $stmt->fetchColumn() > 0;

    // Calculate average rating
    if (!empty($reviews)) {
        $total_rating = array_sum(array_column($reviews, 'rating'));
        $average_rating = round($total_rating / count($reviews), 1);
    }
} catch (Exception $e) {
    flash('error', 'Database error: ' . $e->getMessage());
    $book = null;
}

if (!$book) {
    header('Location: user_dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($book['title']) ?> - Book Details | Library Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        .star-rating {
            display: inline-flex;
            gap: 2px;
        }

        .star-rating input[type="radio"] {
            display: none;
        }

        .star-rating label {
            cursor: pointer;
            font-size: 24px;
            color: #6b7280;
            transition: color 0.2s;
        }

        .star-rating input[type="radio"]:checked~label {
            color: #fbbf24;
        }

        .star-rating label:hover,
        .star-rating label:hover~label {
            color: #fbbf24;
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
                    <a href="user_dashboard.php" class="text-slate-400 hover:text-white transition-colors">
                        <i data-lucide="arrow-left" class="w-5 h-5"></i>
                        <span class="ml-2">Back to Dashboard</span>
                    </a>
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
        <!-- Book Details -->
        <div class="bg-white/10 backdrop-blur-lg rounded-2xl border border-white/20 p-8 mb-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Book Cover -->
                <div class="lg:col-span-1">
                    <div class="aspect-[3/4] relative overflow-hidden rounded-2xl">
                        <?php
                        $cover_path = 'covers/' . $book['cover_image'];
                        $has_cover = $book['cover_image'] && file_exists($cover_path) && is_file($cover_path);
                        ?>

                        <?php if ($has_cover): ?>
                            <img src="<?= h($cover_path) ?>" alt="<?= h($book['title']) ?>"
                                class="w-full h-full object-cover">
                        <?php else: ?>
                            <div
                                class="w-full h-full bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center relative">
                                <div class="absolute inset-0 bg-black/20"></div>
                                <div class="relative z-10 text-center p-4">
                                    <div class="text-8xl mb-4">📖</div>
                                    <div class="text-white font-semibold text-lg leading-tight"><?= h($book['title']) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Book Information -->
                <div class="lg:col-span-2">
                    <h1 class="text-4xl font-bold text-white mb-4"><?= h($book['title']) ?></h1>
                    <p class="text-xl text-slate-300 mb-4">by <?= h($book['author_name']) ?></p>

                    <!-- Rating -->
                    <div class="flex items-center gap-4 mb-6">
                        <div class="flex items-center gap-2">
                            <div class="flex items-center">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i data-lucide="star"
                                        class="w-5 h-5 <?= $i <= $average_rating ? 'text-yellow-400 fill-current' : 'text-slate-400' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="text-white font-medium"><?= $average_rating ?></span>
                        </div>
                        <span class="text-slate-400">(<?= count($reviews) ?> reviews)</span>
                    </div>

                    <!-- Book Details -->
                    <div class="grid grid-cols-2 gap-6 mb-6">
                        <div>
                            <span class="text-slate-400">ISBN:</span>
                            <span class="text-white ml-2"><?= h($book['isbn']) ?></span>
                        </div>
                        <div>
                            <span class="text-slate-400">Genre:</span>
                            <span class="text-white ml-2"><?= h($book['genre']) ?></span>
                        </div>
                        <div>
                            <span class="text-slate-400">Available Copies:</span>
                            <span class="text-white ml-2"><?= (int)$book['available_copies'] ?></span>
                        </div>
                        <div>
                            <span class="text-slate-400">Total Copies:</span>
                            <span class="text-white ml-2"><?= (int)$book['total_copies'] ?></span>
                        </div>
                    </div>

                    <!-- Description -->
                    <?php if ($book['description']): ?>
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-white mb-3">Description</h3>
                            <p class="text-slate-300 leading-relaxed"><?= nl2br(h($book['description'])) ?></p>
                        </div>
                    <?php endif; ?>

                    <!-- Author Bio -->
                    <?php if ($book['author_bio']): ?>
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-white mb-3">About the Author</h3>
                            <p class="text-slate-300 leading-relaxed"><?= nl2br(h($book['author_bio'])) ?></p>
                        </div>
                    <?php endif; ?>

                    <!-- Pre-Book Button -->
                    <div class="mt-6">
                        <form method="post" class="inline-block">
                            <input type="hidden" name="action" value="pre_book">
                            <input type="hidden" name="book_id" value="<?= (int)$book['id'] ?>">
                            <button type="submit"
                                class="bg-indigo-600 hover:bg-indigo-500 text-white font-semibold py-3 px-8 rounded-xl transition-colors text-lg">
                                Pre-Book This Book
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Reviews Section -->
        <div class="bg-white/10 backdrop-blur-lg rounded-2xl border border-white/20 p-8">
            <h2 class="text-2xl font-bold text-white mb-6">Reviews & Ratings</h2>

            <!-- Submit Review Form -->
            <div class="bg-white/5 backdrop-blur-lg rounded-xl border border-white/10 p-6 mb-8">
                <h3 class="text-lg font-semibold text-white mb-4">Write a Review</h3>
                <?php if ($user_can_review): ?>
                    <form method="post" class="space-y-4">
                        <input type="hidden" name="action" value="submit_review">
                        <input type="hidden" name="book_id" value="<?= (int)$book['id'] ?>">

                        <!-- Rating -->
                        <div>
                            <label class="block text-slate-300 text-sm mb-2">Rating</label>
                            <div class="star-rating">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <input type="radio" name="rating" value="<?= $i ?>" id="star<?= $i ?>"
                                        <?= ($user_review && $user_review['rating'] == $i) ? 'checked' : '' ?> required>
                                    <label for="star<?= $i ?>">★</label>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <!-- Comment -->
                        <div>
                            <label for="comment" class="block text-slate-300 text-sm mb-2">Comment</label>
                            <textarea name="comment" id="comment" rows="4"
                                placeholder="Share your thoughts about this book..."
                                class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                required><?= $user_review ? h($user_review['comment']) : '' ?></textarea>
                        </div>

                        <button type="submit"
                            class="bg-emerald-600 hover:bg-emerald-500 text-white font-semibold py-2 px-6 rounded-xl transition-colors">
                            <?= $user_review ? 'Update Review' : 'Submit Review' ?>
                        </button>
                    </form>
                <?php else: ?>
                    <div class="text-slate-400 text-sm">You can only review this book after you have borrowed it.</div>
                <?php endif; ?>
            </div>

            <!-- Reviews List -->
            <?php if (!empty($reviews)): ?>
                <div class="space-y-4">
                    <?php foreach ($reviews as $review): ?>
                        <div class="bg-white/5 backdrop-blur-lg rounded-xl border border-white/10 p-6">
                            <div class="flex items-start justify-between mb-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-indigo-600/20 rounded-full flex items-center justify-center">
                                        <span
                                            class="text-indigo-400 font-semibold"><?= strtoupper(substr($review['user_name'], 0, 1)) ?></span>
                                    </div>
                                    <div>
                                        <h4 class="text-white font-semibold"><?= h($review['user_name']) ?></h4>
                                        <div class="flex items-center gap-1">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i data-lucide="star"
                                                    class="w-4 h-4 <?= $i <= $review['rating'] ? 'text-yellow-400 fill-current' : 'text-slate-400' ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                </div>
                                <span class="text-slate-400 text-sm">
                                    <?= date('M j, Y', strtotime($review['created_at'])) ?>
                                </span>
                            </div>

                            <?php if ($review['comment']): ?>
                                <p class="text-slate-300 leading-relaxed"><?= nl2br(h($review['comment'])) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <div class="w-20 h-20 bg-slate-700/50 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i data-lucide="message-circle" class="w-10 h-10 text-slate-400"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-white mb-2">No reviews yet</h3>
                    <p class="text-slate-400">Be the first to review this book!</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        lucide.createIcons();
    </script>
</body>

</html>