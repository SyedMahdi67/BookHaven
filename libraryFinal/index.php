<?php

/**
 * Library Management System – Single-file PHP Dashboard (with Search + Pagination)
 * -------------------------------------------------------------------------------
 * Stack: Raw PHP 8+, MySQL (PDO), TailwindCSS
 * Additions in this version:
 *  - Search bars for Books, Authors, Users, Active Loans, Returned Loans
 *  - Server-side pagination (page & per-page) for each listing section
 *  - Admin authentication and pre-booking management
 */

//----------------------------------------------------
// 0) CONFIG
//----------------------------------------------------
declare(strict_types=1);
session_start();

// Check if user is logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Update these for your environment
const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'book_haven';
const DB_USER = 'root';
const DB_PASS = '';

//----------------------------------------------------
// 1) UTILITIES: DB, CSRF, FLASH, HELPERS
//----------------------------------------------------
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

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function check_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $t = $_POST['csrf'] ?? '';
        if (!hash_equals($_SESSION['csrf'] ?? '', $t)) {
            http_response_code(419);
            die('CSRF token mismatch.');
        }
    }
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

// Query helpers
function get_int(string $key, int $default, int $min, int $max): int
{
    $v = isset($_GET[$key]) ? (int)$_GET[$key] : $default;
    return max($min, min($max, $v));
}
function get_str(string $key, string $default = ''): string
{
    return trim((string)($_GET[$key] ?? $default));
}
function like_term(string $q): string
{
    return '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
}
function build_query(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    // Remove empty/null
    foreach ($params as $k => $v) {
        if ($v === null || $v === '') unset($params[$k]);
    }
    return http_build_query($params);
}
function paginate_ui(int $page, int $pages, string $prefix = '?'): string
{
    if ($pages <= 1) return '';
    $html = '<div class="flex items-center gap-2 mt-4">';
    $prev = max(1, $page - 1);
    $next = min($pages, $page + 1);
    $html .= '<a class="px-3 py-1 rounded-lg bg-slate-800 ring-1 ring-slate-700" href="' . $prefix . build_query(['p' => $prev]) . '">Prev</a>';
    $html .= '<span class="text-slate-400">Page ' . $page . ' of ' . $pages . '</span>';
    $html .= '<a class="px-3 py-1 rounded-lg bg-slate-800 ring-1 ring-slate-700" href="' . $prefix . build_query(['p' => $next]) . '">Next</a>';
    $html .= '</div>';
    return $html;
}


//----------------------------------------------------
// 3) ACTION HANDLERS
//----------------------------------------------------

// Set $page and $validPages early so it's available in action handlers
$page = $_GET['page'] ?? 'dashboard';
$validPages = ['dashboard', 'books', 'authors', 'users', 'lend', 'return', 'migrate'];
if (!in_array($page, $validPages, true)) {
    $page = 'dashboard';
}

check_csrf();
$db = null;
try {
    $db = pdo();
} catch (Throwable $e) { /* handled later in UI */
}

// Support export to CSV for each main table
if (isset($_GET['export']) && $db) {
    $export = $_GET['export'];
    $filename = $export . '_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    $output = fopen('php://output', 'w');
    if ($export === 'books') {
        fputcsv($output, ['ID', 'Title', 'Author', 'ISBN', 'Genre', 'Description', 'Total Copies', 'Available Copies', 'Created At']);
        $rows = $db->query('SELECT b.id, b.title, a.name as author, b.isbn, b.genre, b.description, b.total_copies, b.available_copies, b.created_at FROM books b JOIN authors a ON a.id=b.author_id ORDER BY b.created_at DESC')->fetchAll();
        foreach ($rows as $r) fputcsv($output, $r);
    } elseif ($export === 'authors') {
        fputcsv($output, ['ID', 'Name', 'Bio', 'Created At']);
        $rows = $db->query('SELECT id, name, bio, created_at FROM authors ORDER BY created_at DESC')->fetchAll();
        foreach ($rows as $r) fputcsv($output, $r);
    } elseif ($export === 'users') {
        fputcsv($output, ['ID', 'Name', 'Email', 'Phone', 'Role', 'Subscription Paid Until', 'Subscription Fee', 'Reference', 'Created At']);
        $rows = $db->query('SELECT id, name, email, phone, role, subscription_paid_until, subscription_fee, subscription_reference, created_at FROM users ORDER BY created_at DESC')->fetchAll();
        foreach ($rows as $r) fputcsv($output, $r);
    } elseif ($export === 'loans') {
        fputcsv($output, ['ID', 'Book', 'User', 'Loan Date', 'Due Date', 'Return Date', 'Status', 'Overdue Fee']);
        $rows = $db->query('SELECT l.id, b.title, u.name, l.loan_date, l.due_date, l.return_date, l.status, l.overdue_fee FROM loans l JOIN books b ON b.id=l.book_id JOIN users u ON u.id=l.user_id ORDER BY l.created_at DESC')->fetchAll();
        foreach ($rows as $r) fputcsv($output, $r);
    } elseif ($export === 'payments') {
        fputcsv($output, ['ID', 'User', 'Amount', 'Type', 'Description', 'Created At']);
        $rows = $db->query('SELECT p.id, u.name, p.amount, p.type, p.description, p.created_at FROM payments p JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC')->fetchAll();
        foreach ($rows as $r) fputcsv($output, $r);
    }
    fclose($output);
    exit;
}

$action = $_POST['action'] ?? '';
if ($db && $action) {
    try {
        if ($action === 'migrate') {

            // Add 'completed' status to pre_bookings if it doesn't exist
            try {
                $db->exec("ALTER TABLE pre_bookings MODIFY COLUMN status ENUM('pending','approved','rejected','cancelled','completed') NOT NULL DEFAULT 'pending'");
                flash('success', 'Database migrations executed successfully. Pre-bookings status updated.');
            } catch (Exception $e) {
                flash('success', 'Database migrations executed successfully. Pre-bookings status already up to date.');
            }
        }

        if ($action === 'add_author') {
            $name = trim($_POST['name'] ?? '');
            $bio  = trim($_POST['bio'] ?? '');
            if ($name === '') throw new RuntimeException('Author name is required.');
            $stmt = $db->prepare('INSERT INTO authors(name, bio) VALUES(?,?)');
            $stmt->execute([$name, $bio ?: null]);
            flash('success', 'Author added.');
        }

        if ($action === 'add_user') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $password = $_POST['password'] ?? '';
            if ($name === '' || $email === '' || $password === '') throw new RuntimeException('Name, email, and password are required.');
            if (strlen($password) < 6) throw new RuntimeException('Password must be at least 6 characters.');
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $subscription_fee = 1000.00; // BDT 1000 annual fee
            $paid_until = date('Y-m-d', strtotime('+1 year'));
            $subscription_reference = trim($_POST['subscription_reference'] ?? '');
            if ($subscription_reference === '') throw new RuntimeException('Payment reference number is required.');
            $stmt = $db->prepare('INSERT INTO users(name, email, phone, password, role, subscription_paid_until, subscription_fee, subscription_reference) VALUES(?,?,?,?,?,?,?,?)');
            $stmt->execute([$name, $email, $phone ?: null, $hash, 'user', $paid_until, $subscription_fee, $subscription_reference]);
            $user_id = $db->lastInsertId();
            // Record payment
            $stmt = $db->prepare('INSERT INTO payments(user_id, amount, type, description) VALUES(?,?,?,?)');
            $stmt->execute([$user_id, $subscription_fee, 'subscription', 'Initial annual subscription fee, Ref: ' . $subscription_reference]);
            flash('success', 'User added and subscription fee paid.');
        }

        // Add Librarian
        if ($action === 'add_librarian') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $password = $_POST['password'] ?? '';
            if ($name === '' || $email === '' || $password === '') throw new RuntimeException('Name, email, and password are required.');
            if (strlen($password) < 6) throw new RuntimeException('Password must be at least 6 characters.');
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $subscription_fee = 0.00; // Librarians do not pay subscription
            $paid_until = date('Y-m-d', strtotime('+10 year'));
            $stmt = $db->prepare('INSERT INTO users(name, email, phone, password, role, subscription_paid_until, subscription_fee) VALUES(?,?,?,?,?,?,?)');
            $stmt->execute([$name, $email, $phone ?: null, $hash, 'librarian', $paid_until, $subscription_fee]);
            $user_id = $db->lastInsertId();
            flash('success', 'Librarian added.');
        }

        if ($action === 'add_book') {
            $title = trim($_POST['title'] ?? '');
            $author_id = (int)($_POST['author_id'] ?? 0);
            $isbn = trim($_POST['isbn'] ?? '');
            $genre = trim($_POST['genre'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $total = max(1, (int)($_POST['total_copies'] ?? 1));

            if ($title === '' || $author_id <= 0) throw new RuntimeException('Title and author are required.');

            // Handle cover image upload
            $cover_image = null;
            if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = 'covers/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $file_info = pathinfo($_FILES['cover_image']['name']);
                $extension = strtolower($file_info['extension']);

                // Validate file type
                $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                if (!in_array($extension, $allowed_types)) {
                    throw new RuntimeException('Invalid file type. Allowed: JPG, PNG, GIF, WebP');
                }

                // Validate file size (5MB max)
                $max_size = 5 * 1024 * 1024; // 5MB
                if ($_FILES['cover_image']['size'] > $max_size) {
                    throw new RuntimeException('File size too large. Maximum size: 5MB');
                }

                // Generate unique filename
                $filename = 'book_' . time() . '_' . uniqid() . '.' . $extension;
                $filepath = $upload_dir . $filename;

                if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $filepath)) {
                    $cover_image = $filename;
                } else {
                    throw new RuntimeException('Failed to upload cover image.');
                }
            }

            $stmt = $db->prepare('INSERT INTO books(title, author_id, isbn, genre, description, cover_image, total_copies, available_copies) VALUES(?,?,?,?,?,?,?,?)');
            $stmt->execute([$title, $author_id, $isbn ?: null, $genre ?: null, $description ?: null, $cover_image, $total, $total]);
            flash('success', 'Book added successfully.');
        }

        if ($action === 'update_copies') {
            $book_id = (int)($_POST['book_id'] ?? 0);
            $new_copies = (int)($_POST['new_copies'] ?? 0);

            if ($book_id <= 0 || $new_copies <= 0) {
                throw new RuntimeException('Book and valid copy number required.');
            }

            // Fetch current copies
            $stmt = $db->prepare('SELECT total_copies, available_copies FROM books WHERE id = ?');
            $stmt->execute([$book_id]);
            $book = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$book) {
                throw new RuntimeException('Book not found.');
            }

            $updated_total = $book['total_copies'] + $new_copies;
            $updated_available = $book['available_copies'] + $new_copies;

            // Update both values
            $stmt = $db->prepare('UPDATE books SET total_copies = ?, available_copies = ? WHERE id = ?');
            $stmt->execute([$updated_total, $updated_available, $book_id]);

            flash('success', 'Copies updated successfully.');
        }

        if ($action === 'lend_book') {
            $book_id = (int)($_POST['book_id'] ?? 0);
            $user_id = (int)($_POST['user_id'] ?? 0);
            $loan_date = $_POST['loan_date'] ?? date('Y-m-d');
            $due_date  = $_POST['due_date']  ?? date('Y-m-d', strtotime('+14 days'));
            $pre_booking_id = (int)($_POST['pre_booking_id'] ?? 0);

            if ($book_id <= 0 || $user_id <= 0) throw new RuntimeException('Book and user are required.');

            $db->beginTransaction();

            // If this is from a pre-booking, get the details
            if ($pre_booking_id > 0) {
                $pre_booking = $db->prepare('SELECT pb.id, pb.user_id, pb.book_id, pb.status FROM pre_bookings pb WHERE pb.id = ? AND pb.status = "approved" FOR UPDATE');
                $pre_booking->execute([$pre_booking_id]);
                $pb = $pre_booking->fetch();

                if (!$pb) throw new RuntimeException('Pre-booking not found or not approved.');
                if ($pb['user_id'] != $user_id || $pb['book_id'] != $book_id) throw new RuntimeException('Pre-booking details mismatch.');

                // Update pre-booking status to completed (or cancelled if completed doesn't exist)
                $db->prepare('UPDATE pre_bookings SET status = "completed", updated_at = NOW() WHERE id = ?')->execute([$pre_booking_id]);
            }

            $book = $db->prepare('SELECT available_copies FROM books WHERE id = ? FOR UPDATE');
            $book->execute([$book_id]);
            $row = $book->fetch();
            if (!$row) throw new RuntimeException('Book not found.');
            if ((int)$row['available_copies'] <= 0) throw new RuntimeException('No available copies.');

            $db->prepare('UPDATE books SET available_copies = available_copies - 1 WHERE id = ?')->execute([$book_id]);
            $db->prepare('INSERT INTO loans(book_id, user_id, loan_date, due_date, status) VALUES(?,?,?,? ,"on_loan")')->execute([$book_id, $user_id, $loan_date, $due_date]);
            $db->commit();

            if ($pre_booking_id > 0) {
                flash('success', 'Book lent successfully from pre-booking.');
            } else {
                flash('success', 'Book lent successfully.');
            }
        }

        if ($action === 'return_book') {
            $loan_id = (int)($_POST['loan_id'] ?? 0);
            if ($loan_id <= 0) throw new RuntimeException('Loan ID is required.');
            $db->beginTransaction();
            $loan = $db->prepare('SELECT id, book_id, status FROM loans WHERE id = ? FOR UPDATE');
            $loan->execute([$loan_id]);
            $l = $loan->fetch();
            if (!$l) throw new RuntimeException('Loan not found.');
            if ($l['status'] === 'returned') throw new RuntimeException('Loan already returned.');
            $today = date('Y-m-d');
            // Check if overdue
            $loan = $db->prepare('SELECT due_date, user_id FROM loans WHERE id = ?');
            $loan->execute([$loan_id]);
            $loan_row = $loan->fetch();
            $overdue_fee = 0.00;
            $overdue_reference = trim($_POST['overdue_reference'] ?? '');
            if ($loan_row && $today > $loan_row['due_date']) {
                $days_overdue = ceil((strtotime($today) - strtotime($loan_row['due_date'])) / 86400);
                $overdue_fee = round($days_overdue * 10.00, 2); // 10 per day
                if ($overdue_fee > 0 && $overdue_reference === '') {
                    throw new RuntimeException('Payment reference for overdue penalty is required.');
                }
                // Record payment
                $stmt = $db->prepare('INSERT INTO payments(user_id, amount, type, description) VALUES(?,?,?,?)');
                $stmt->execute([$loan_row['user_id'], $overdue_fee, 'overdue', "Overdue fee for loan #$loan_id, Ref: $overdue_reference"]);
            }
            $db->prepare('UPDATE loans SET status = "returned", return_date = ?, overdue_fee = ? WHERE id = ?')->execute([$today, $overdue_fee, $loan_id]);
            $db->prepare('UPDATE books SET available_copies = available_copies + 1 WHERE id = ?')->execute([$l['book_id']]);
            $db->commit();
            if ($overdue_fee > 0) {
                flash('success', 'Book returned. Overdue fee charged: ' . number_format($overdue_fee, 2));
            } else {
                flash('success', 'Book returned successfully.');
            }
        }

        // Approve extension request
        if ($action === 'approve_extension_request') {
            $request_id = (int)($_POST['request_id'] ?? 0);
            if ($request_id <= 0) throw new RuntimeException('Request ID is required.');
            $db->beginTransaction();
            // Get extension request and loan
            $stmt = $db->prepare('SELECT er.*, l.due_date, l.id as loan_id FROM extension_request er JOIN loans l ON er.loan_id = l.id WHERE er.id = ? AND er.status = "pending" FOR UPDATE');
            $stmt->execute([$request_id]);
            $er = $stmt->fetch();
            if (!$er) throw new RuntimeException('Extension request not found or already processed.');
            // Update loan due date
            $db->prepare('UPDATE loans SET due_date = ? WHERE id = ?')->execute([$er['new_due_date'], $er['loan_id']]);
            // Mark request as approved
            $db->prepare('UPDATE extension_request SET status = "approved", updated_at = NOW() WHERE id = ?')->execute([$request_id]);
            $db->commit();
            flash('success', 'Extension request approved and due date updated.');
        }

        // Reject extension request
        if ($action === 'reject_extension_request') {
            $request_id = (int)($_POST['request_id'] ?? 0);
            if ($request_id <= 0) throw new RuntimeException('Request ID is required.');
            $db->beginTransaction();
            $stmt = $db->prepare('SELECT id FROM extension_request WHERE id = ? AND status = "pending" FOR UPDATE');
            $stmt->execute([$request_id]);
            $er = $stmt->fetch();
            if (!$er) throw new RuntimeException('Extension request not found or already processed.');
            $db->prepare('UPDATE extension_request SET status = "rejected", updated_at = NOW() WHERE id = ?')->execute([$request_id]);
            $db->commit();
            flash('success', 'Extension request rejected.');
        }

        // ...existing code...
        if ($action === 'approve_pre_booking') {
            $pendingExtensionRequests = [];
            if ($db && ($page === 'lend')) {
                try {
                    $pendingExtensionRequests = $db->query('SELECT er.*, u.name as user_name, l.due_date as current_due_date, b.title as book_title FROM extension_request er JOIN loans l ON er.loan_id = l.id JOIN users u ON er.user_id = u.id JOIN books b ON l.book_id = b.id WHERE er.status = "pending" ORDER BY er.requested_extension_date ASC')->fetchAll();
                } catch (Throwable $e) {
                }
            }
            $pre_booking_id = (int)($_POST['pre_booking_id'] ?? 0);
            if ($pre_booking_id <= 0) throw new RuntimeException('Pre-booking ID is required.');

            $db->beginTransaction();
            $pre_booking = $db->prepare('SELECT pb.id, pb.user_id, pb.book_id, b.title, b.available_copies FROM pre_bookings pb JOIN books b ON b.id = pb.book_id WHERE pb.id = ? AND pb.status = "pending" FOR UPDATE');
            $pre_booking->execute([$pre_booking_id]);
            $pb = $pre_booking->fetch();

            if (!$pb) throw new RuntimeException('Pre-booking not found or already processed.');
            if ($pb['available_copies'] <= 0) throw new RuntimeException('Book is not available.');

            // Update pre-booking status to approved
            $db->prepare('UPDATE pre_bookings SET status = "approved", updated_at = NOW() WHERE id = ?')->execute([$pre_booking_id]);
            $db->commit();
            flash('success', 'Pre-booking approved successfully.');
        }

        if ($action === 'reject_pre_booking') {
            $pre_booking_id = (int)($_POST['pre_booking_id'] ?? 0);
            if ($pre_booking_id <= 0) throw new RuntimeException('Pre-booking ID is required.');

            $db->beginTransaction();
            $pre_booking = $db->prepare('SELECT id FROM pre_bookings WHERE id = ? AND status = "pending" FOR UPDATE');
            $pre_booking->execute([$pre_booking_id]);
            $pb = $pre_booking->fetch();

            if (!$pb) throw new RuntimeException('Pre-booking not found or already processed.');

            // Update pre-booking status to rejected
            $db->prepare('UPDATE pre_bookings SET status = "rejected", updated_at = NOW() WHERE id = ?')->execute([$pre_booking_id]);
            $db->commit();
            flash('success', 'Pre-booking rejected successfully.');
        }
    } catch (Throwable $e) {
        if ($db && $db->inTransaction()) {
            $db->rollBack();
        }
        flash('error', $e->getMessage());
    }
}

//----------------------------------------------------
// 4) QUERIES WITH SEARCH + PAGINATION
//----------------------------------------------------
$page = $_GET['page'] ?? 'dashboard';
$validPages = ['dashboard', 'books', 'authors', 'users', 'lend', 'return', 'migrate'];
if (!in_array($page, $validPages, true)) {
    $page = 'dashboard';
}

$PER_PAGE = get_int('pp', 10, 5, 50); // default 10 per page
$P = get_int('p', 1, 1, 1000000);
$OFFSET = ($P - 1) * $PER_PAGE;



$counts = ['books' => 0, 'authors' => 0, 'users' => 0, 'on_loan' => 0];
$authorsList = $usersList = $booksList = $loansRecent = $pendingExtensionRequests = [];
$totalFines = 0.00;
$totalSubscriptions = 0.00;

if ($db) {
    try {
        // Dashboard counts
        $counts['books']   = (int)$db->query('SELECT COUNT(*) FROM books')->fetchColumn();
        $counts['authors'] = (int)$db->query('SELECT COUNT(*) FROM authors')->fetchColumn();
        $counts['users']   = (int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $counts['on_loan'] = (int)$db->query("SELECT COUNT(*) FROM loans WHERE status='on_loan'")->fetchColumn();

        // Total fines (overdue payments)
        $totalFines = (float)$db->query("SELECT IFNULL(SUM(amount),0) FROM payments WHERE type='overdue'")->fetchColumn();
        // Total subscription fees
        $totalSubscriptions = (float)$db->query("SELECT IFNULL(SUM(amount),0) FROM payments WHERE type='subscription'")->fetchColumn();

        // Recent loans (dashboard small table – not paginated, latest 10)
        $loansRecent = $db->query('SELECT l.id, b.title, u.name AS user, l.loan_date, l.due_date, l.return_date, l.status FROM loans l JOIN books b ON b.id=l.book_id JOIN users u ON u.id=l.user_id ORDER BY l.created_at DESC LIMIT 10')->fetchAll();

        // For forms dropdowns
        $authorsList = $db->query('SELECT id, name FROM authors ORDER BY name ASC')->fetchAll();
        $usersList   = $db->query('SELECT id, name FROM users ORDER BY created_at DESC LIMIT 100')->fetchAll();

        // Always fetch pending extension requests for admin dashboard
        $pendingExtensionRequests = $db->query('SELECT er.*, u.name as user_name, l.due_date as current_due_date, b.title as book_title FROM extension_request er JOIN loans l ON er.loan_id = l.id JOIN users u ON er.user_id = u.id JOIN books b ON l.book_id = b.id WHERE er.status = "pending" ORDER BY er.requested_extension_date ASC')->fetchAll();
    } catch (Throwable $e) {
        flash('error', 'DB error: ' . $e->getMessage());
    }
}

//----------------------------------------------------
// 5) HTML (Tailwind + minimal JS)
//----------------------------------------------------
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Library Management Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        :root {
            --bg: #0f172a;
            --panel: #0b1220;
            --muted: #94a3b8;
        }

        body {
            font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, Noto Sans, "Apple Color Emoji", "Segoe UI Emoji";
        }

        .glass {
            backdrop-filter: blur(12px);
            background: rgba(255, 255, 255, 0.04);
        }

        .searchbar input {
            background: rgb(15 23 42 / 0.6);
        }

        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        /* File input styling */
        input[type="file"]::-webkit-file-upload-button {
            background: rgb(99 102 241);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            margin-right: 1rem;
        }

        input[type="file"]::-webkit-file-upload-button:hover {
            background: rgb(99 102 241 / 0.8);
        }
    </style>
</head>

<body class="bg-slate-950 text-slate-100">
    <div class="min-h-screen">
        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 w-72 bg-slate-900/80 glass border-r border-slate-800 hidden md:flex md:flex-col">
            <div class="h-20 flex items-center gap-3 px-6 border-b border-slate-800">
                <div class="h-10 w-10 rounded-2xl bg-indigo-600 flex items-center justify-center shadow-lg">📚</div>
                <div>
                    <div class="text-xl font-bold">Book Haven</div>
                    <div class="text-xs text-slate-400">Management Dashboard</div>
                </div>
            </div>
            <nav class="p-4 space-y-2">
                <?php $nav = [
                    'dashboard' => ['Dashboard', 'layout-dashboard'],
                    'books'     => ['Books', 'book-open'],
                    'authors'   => ['Authors', 'pen-tool'],
                    'users'     => ['Users', 'users'],
                    'lend'      => ['Lend Book', 'handshake'],
                    'return'    => ['Return Book', 'undo-2'],
                ];
                foreach ($nav as $key => [$label, $icon]):
                    $active = $page === $key ? 'bg-indigo-600/20 text-indigo-300 ring-1 ring-inset ring-indigo-500/30' : 'hover:bg-slate-800/70 text-slate-300';
                ?>
                    <a href="?page=<?= $key ?>"
                        class="flex items-center gap-3 px-3 py-3 rounded-xl transition <?= $active ?>">
                        <i data-lucide="<?= $icon ?>" class="w-5 h-5"></i>
                        <span class="font-medium"><?= h($label) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="mt-auto p-4 text-xs text-slate-500">© <?= date('Y') ?>Book Haven</div>
        </aside>

        <!-- Main -->
        <main class="md:pl-72">
            <!-- Top Bar -->
            <header class="sticky top-0 z-30 bg-slate-900/70 glass border-b border-slate-800">
                <div class="h-20 flex items-center justify-between px-4 md:px-8">
                    <div class="flex items-center gap-3">
                        <button class="md:hidden"
                            onclick="document.getElementById('mobileNav').classList.toggle('hidden')">
                            <i data-lucide="menu" class="w-6 h-6"></i>
                        </button>
                        <h1 class="text-2xl font-extrabold tracking-tight"><?= ucfirst($page) ?></h1>
                    </div>
                    <div class="flex items-center gap-4 text-slate-400">
                        <span class="hidden sm:inline">Welcome, <?= h($_SESSION['user_name']) ?></span>
                        <a href="login.php?logout=1"
                            class="bg-slate-700 hover:bg-slate-600 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                            Logout
                        </a>
                    </div>
                </div>
            </header>

            <!-- Flash Messages -->
            <div class="px-4 md:px-8 mt-4 space-y-2">
                <?php foreach (flashes() as $f): ?>
                    <?php $cls = $f['type'] === 'success' ? 'bg-emerald-500/10 text-emerald-300 ring-1 ring-emerald-500/30' : 'bg-rose-500/10 text-rose-300 ring-1 ring-rose-500/30'; ?>
                    <div class="rounded-xl px-4 py-3 <?= $cls ?>"><?= h($f['msg']) ?></div>
                <?php endforeach; ?>
                <?php if (!$db): ?>
                    <div class="rounded-xl px-4 py-3 bg-amber-500/10 text-amber-300 ring-1 ring-amber-500/30">Could not
                        connect to database. Check credentials at the top of the file.</div>
                <?php endif; ?>
            </div>

            <!-- Content Switcher -->
            <section class="px-4 md:px-8 py-6">
                <?php if ($page === 'dashboard'): ?>
                    <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
                        <div class="rounded-2xl p-5 bg-slate-900 ring-1 ring-slate-800">
                            <div class="text-slate-400 text-xs">Total Books</div>
                            <div class="text-3xl font-bold mt-1"><?= (int)$counts['books'] ?></div>
                        </div>
                        <div class="rounded-2xl p-5 bg-slate-900 ring-1 ring-slate-800">
                            <div class="text-slate-400 text-xs">Authors</div>
                            <div class="text-3xl font-bold mt-1"><?= (int)$counts['authors'] ?></div>
                        </div>
                        <div class="rounded-2xl p-5 bg-slate-900 ring-1 ring-slate-800">
                            <div class="text-slate-400 text-xs">Users</div>
                            <div class="text-3xl font-bold mt-1"><?= (int)$counts['users'] ?></div>
                        </div>
                        <div class="rounded-2xl p-5 bg-slate-900 ring-1 ring-slate-800">
                            <div class="text-slate-400 text-xs">On Loan</div>
                            <div class="text-3xl font-bold mt-1"><?= (int)$counts['on_loan'] ?></div>
                        </div>
                        <div class="rounded-2xl p-5 bg-slate-900 ring-1 ring-slate-800">
                            <div class="text-slate-400 text-xs">Total Fines Collected</div>
                            <div class="text-3xl font-bold mt-1">৳<?= number_format($totalFines, 2) ?></div>
                        </div>
                        <div class="rounded-2xl p-5 bg-slate-900 ring-1 ring-slate-800">
                            <div class="text-slate-400 text-xs">Total Subscription Fees</div>
                            <div class="text-3xl font-bold mt-1">৳<?= number_format($totalSubscriptions, 2) ?></div>
                        </div>
                    </div>

                    <div class="mt-8 grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- Analytical Charts -->
                        <div class="col-span-1 rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6">
                            <h2 class="text-lg font-semibold mb-4">Books per Genre</h2>
                            <canvas id="booksGenreChart" height="180"></canvas>
                        </div>
                        <div class="col-span-1 rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6">
                            <h2 class="text-lg font-semibold mb-4">Loans per Month</h2>
                            <canvas id="loansMonthChart" height="180"></canvas>
                        </div>
                        <div class="rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6">
                            <div class="flex items-center justify-between">
                                <h2 class="text-lg font-semibold">Recent Loans</h2>
                            </div>
                            <div class="mt-4 overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="text-slate-400">
                                        <tr>
                                            <th class="text-left py-2">Book</th>
                                            <th class="text-left py-2">User</th>
                                            <th class="text-left py-2">Loan</th>
                                            <th class="text-left py-2">Due</th>
                                            <th class="text-left py-2">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-800">
                                        <?php foreach ($loansRecent as $r): ?>
                                            <tr>
                                                <td class="py-2 pr-4"><?= h($r['title']) ?></td>
                                                <td class="py-2 pr-4 text-slate-300"><?= h($r['user']) ?></td>
                                                <td class="py-2 pr-4 text-slate-400"><?= h($r['loan_date']) ?></td>
                                                <td class="py-2 pr-4 text-slate-400"><?= h($r['due_date']) ?></td>
                                                <td class="py-2">
                                                    <?php $status = $r['status'];
                                                    $badge = 'bg-slate-700 text-slate-200';
                                                    if ($status === 'on_loan') $badge = 'bg-indigo-600/20 text-indigo-300';
                                                    if ($status === 'returned') $badge = 'bg-emerald-600/20 text-emerald-300';
                                                    if ($status === 'overdue') $badge = 'bg-rose-600/20 text-rose-300'; ?>
                                                    <span
                                                        class="px-2 py-1 rounded-lg text-xs <?= $badge ?>"><?= h($status) ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6">
                            <h2 class="text-lg font-semibold">Low Stock Books</h2>
                            <div class="mt-4 grid grid-cols-1 gap-3">
                                <?php if ($db): $low = $db->query('SELECT title, available_copies FROM books WHERE available_copies < 2 ORDER BY available_copies ASC, created_at DESC LIMIT 8')->fetchAll();
                                    foreach ($low as $b): ?>
                                        <div class="flex items-center justify-between rounded-xl bg-slate-800/60 px-4 py-3">
                                            <div class="font-medium"><?= h($b['title']) ?></div>
                                            <div class="text-sm text-amber-300">Available: <?= (int)$b['available_copies'] ?></div>
                                        </div>
                                <?php endforeach;
                                endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($page === 'books'): ?>
                    <?php
                    $q = get_str('q');
                    $where = '';
                    $params = [];
                    if ($q !== '') {
                        $where = "WHERE (b.title LIKE :q OR b.isbn LIKE :q OR b.genre LIKE :q OR b.description LIKE :q OR a.name LIKE :q)";
                        $params[':q'] = like_term($q);
                    }
                    $sqlCount = 'SELECT COUNT(*) FROM books b JOIN authors a ON a.id=b.author_id ' . $where;
                    $stmt = $db->prepare($sqlCount);
                    $stmt->execute($params);
                    $total = (int)$stmt->fetchColumn();
                    $pages = max(1, (int)ceil($total / $PER_PAGE));
                    $sql = 'SELECT b.id, b.title, b.isbn, b.genre, b.description, b.cover_image, b.total_copies, b.available_copies, a.name AS author
                    FROM books b JOIN authors a ON a.id=b.author_id ' . $where . ' ORDER BY b.created_at DESC LIMIT :limit OFFSET :offset';
                    $stmt = $db->prepare($sql);
                    foreach ($params as $k => $v) $stmt->bindValue($k, $v, PDO::PARAM_STR);
                    $stmt->bindValue(':limit', $PER_PAGE, PDO::PARAM_INT);
                    $stmt->bindValue(':offset', $OFFSET, PDO::PARAM_INT);
                    $books = $stmt->execute() ? $stmt->fetchAll() : [];
                    ?>
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <div class="lg:col-span-1 rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6">
                            <h2 class="text-lg font-semibold">Add Book</h2>
                            <form method="post" enctype="multipart/form-data" class="mt-4 space-y-3">
                                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="add_book">

                                <label class="block text-sm">Title
                                    <input name="title"
                                        class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                        required />
                                </label>

                                <label class="block text-sm">Author
                                    <select name="author_id"
                                        class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2"
                                        required>
                                        <option value="">Select author</option>
                                        <?php foreach ($authorsList as $a): ?>
                                            <option value="<?= (int)$a['id'] ?>"><?= h($a['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>

                                <label class="block text-sm">ISBN
                                    <input name="isbn"
                                        class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2" />
                                </label>

                                <label class="block text-sm">Genre
                                    <input name="genre"
                                        class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2" />
                                </label>

                                <label class="block text-sm">Description
                                    <textarea name="description" rows="3"
                                        class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2"
                                        placeholder="Enter book description..."></textarea>
                                </label>

                                <label class="block text-sm">Cover Image
                                    <input name="cover_image" type="file" accept="image/*"
                                        class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-500" />
                                    <p class="text-xs text-slate-400 mt-1">Supported: JPG, PNG, GIF, WebP (max 5MB)</p>
                                </label>

                                <label class="block text-sm">Total Copies
                                    <input name="total_copies" type="number" min="1" value="1"
                                        class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2" />
                                </label>

                                <button
                                    class="w-full mt-2 bg-indigo-600 hover:bg-indigo-500 rounded-xl px-4 py-2 font-semibold">Add
                                    Book</button>
                            </form>

                            <!-- Update Copies Form -->
                            <div class="mt-8">
                                <h2 class="text-lg font-semibold">Update Copies</h2>
                                <form method="post" class="mt-4 space-y-3">
                                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="update_copies">
                                    <label class="block text-sm">Book (Available Copies)
                                        <select name="book_id"
                                            class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2"
                                            required>
                                            <option value="">Select book</option>
                                            <?php $bookOptions = $db ? $db->query('SELECT id, title, available_copies FROM books ORDER BY title ASC')->fetchAll() : [];
                                            foreach ($bookOptions as $b): ?>
                                                <option value="<?= (int)$b['id'] ?>">
                                                    <?= h($b['title']) ?> (<?= (int)$b['available_copies'] ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </label>
                                    <label class="block text-sm">New Copy Number
                                        <input name="new_copies" type="number" min="0"
                                            class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2"
                                            required />
                                    </label>
                                    <button
                                        class="w-full mt-2 bg-amber-600 hover:bg-amber-500 rounded-xl px-4 py-2 font-semibold">Update</button>
                                </form>
                            </div>
                        </div>

                        <div class="lg:col-span-2 rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6">
                            <div class="flex items-center justify-between gap-3 flex-wrap mb-2">
                                <h2 class="text-lg font-semibold">Books</h2>
                                <a href="?page=books&export=books" class="bg-emerald-700 hover:bg-emerald-600 text-white px-3 py-2 rounded-xl text-sm font-medium">Export to CSV</a>
                            </div>
                            <div class="flex items-center justify-between gap-3 flex-wrap">
                                <form class="searchbar flex items-center gap-2" method="get">
                                    <input type="hidden" name="page" value="books" />
                                    <input name="q" value="<?= h($q) ?>"
                                        placeholder="Search by title, author, genre, description, ISBN"
                                        class="rounded-xl px-3 py-2 border border-slate-700" />
                                    <button class="bg-slate-800 ring-1 ring-slate-700 rounded-xl px-3 py-2">Search</button>
                                </form>
                            </div>
                            <div class="mt-4 overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="text-slate-400">
                                        <tr>
                                            <th class="text-left py-2">Cover</th>
                                            <th class="text-left py-2">Title</th>
                                            <th class="text-left py-2">Author</th>
                                            <th class="text-left py-2">Genre</th>
                                            <th class="text-left py-2">ISBN</th>
                                            <th class="text-left py-2">Copies</th>
                                            <th class="text-left py-2">Available</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-800">
                                        <?php foreach ($books as $b): ?>
                                            <tr>
                                                <td class="py-2 pr-4">
                                                    <?php if ($b['cover_image']): ?>
                                                        <img src="covers/<?= h($b['cover_image']) ?>" alt="<?= h($b['title']) ?>"
                                                            class="w-12 h-16 object-cover rounded-lg"
                                                            onerror="this.style.display='none'">
                                                    <?php else: ?>
                                                        <div
                                                            class="w-12 h-16 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-lg flex items-center justify-center text-white text-xs">
                                                            📖
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-2 pr-4">
                                                    <div class="font-medium"><?= h($b['title']) ?></div>
                                                    <?php if ($b['description']): ?>
                                                        <div class="text-xs text-slate-400 mt-1 line-clamp-2">
                                                            <?= h(substr($b['description'], 0, 100)) ?><?= strlen($b['description']) > 100 ? '...' : '' ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-2 pr-4 text-slate-300"><?= h($b['author']) ?></td>
                                                <td class="py-2 pr-4">
                                                    <?php if ($b['genre']): ?>
                                                        <span
                                                            class="px-2 py-1 rounded-full text-xs bg-indigo-600/20 text-indigo-300">
                                                            <?= h($b['genre']) ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-slate-500 text-xs">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-2 pr-4 text-slate-400"><?= h($b['isbn']) ?: '-' ?></td>
                                                <td class="py-2 pr-4"><?= (int)$b['total_copies'] ?></td>
                                                <td class="py-2 pr-4">
                                                    <span
                                                        class="<?= (int)$b['available_copies'] > 0 ? 'text-emerald-300' : 'text-rose-300' ?>">
                                                        <?= (int)$b['available_copies'] ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?= paginate_ui($P, $pages, '?') ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($page === 'authors'): ?>
                    <?php
                    $q = get_str('q');
                    $where = '';
                    $params = [];
                    if ($q !== '') {
                        $where = "WHERE (name LIKE :q)";
                        $params[':q'] = like_term($q);
                    }
                    $sqlCount = 'SELECT COUNT(*) FROM authors ' . $where;
                    $stmt = $db->prepare($sqlCount);
                    $stmt->execute($params);
                    $total = (int)$stmt->fetchColumn();
                    $pages = max(1, (int)ceil($total / $PER_PAGE));
                    $sql = 'SELECT a.id, a.name, a.created_at, COUNT(b.id) as book_count, GROUP_CONCAT(b.title ORDER BY b.title SEPARATOR ", ") as book_titles FROM authors a LEFT JOIN books b ON b.author_id = a.id ' . $where . ' GROUP BY a.id ORDER BY a.created_at DESC LIMIT :limit OFFSET :offset';
                    $stmt = $db->prepare($sql);
                    foreach ($params as $k => $v) $stmt->bindValue($k, $v, PDO::PARAM_STR);
                    $stmt->bindValue(':limit', $PER_PAGE, PDO::PARAM_INT);
                    $stmt->bindValue(':offset', $OFFSET, PDO::PARAM_INT);
                    $rows = $stmt->execute() ? $stmt->fetchAll() : [];
                    ?>
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <div class="rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6">
                            <h2 class="text-lg font-semibold">Add Author</h2>
                            <form method="post" class="mt-4 space-y-3">
                                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="add_author">
                                <label class="block text-sm">Name
                                    <input name="name"
                                        class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2"
                                        required />
                                </label>
                                <label class="block text-sm">Bio
                                    <textarea name="bio" rows="4"
                                        class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2"></textarea>
                                </label>
                                <button
                                    class="w-full mt-2 bg-indigo-600 hover:bg-indigo-500 rounded-xl px-4 py-2 font-semibold">Add
                                    Author</button>
                            </form>
                        </div>

                        <div class="lg:col-span-2 rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6">
                            <div class="flex items-center justify-between gap-3 flex-wrap mb-2">
                                <h2 class="text-lg font-semibold">Authors</h2>
                                <a href="?page=authors&export=authors" class="bg-emerald-700 hover:bg-emerald-600 text-white px-3 py-2 rounded-xl text-sm font-medium">Export to CSV</a>
                            </div>
                            <div class="flex items-center justify-between gap-3 flex-wrap">
                                <form class="searchbar flex items-center gap-2" method="get">
                                    <input type="hidden" name="page" value="authors" />
                                    <input name="q" value="<?= h($q) ?>" placeholder="Search by name or genre"
                                        class="rounded-xl px-3 py-2 border border-slate-700" />
                                    <button class="bg-slate-800 ring-1 ring-slate-700 rounded-xl px-3 py-2">Search</button>
                                </form>
                            </div>
                            <div class="mt-4 overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="text-slate-400">
                                        <tr>
                                            <th class="text-left py-2">Name</th>
                                            <th class="text-left py-2">Books</th>
                                            <th class="text-left py-2">Created</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-800">
                                        <?php foreach ($rows as $r): ?>
                                            <tr>
                                                <td class="py-2 pr-4 font-medium">
                                                    <span class="author-modal-btn" data-books="<?= h($r['book_titles']) ?>" data-author="<?= h($r['name']) ?>" style="cursor: help; border-bottom: 1px dotted #888; background:none; color:inherit; padding:0;">
                                                        <?= h($r['name']) ?>
                                                    </span>
                                                </td>
                                                <td class="py-2 pr-4 text-slate-400"><?= (int)$r['book_count'] ?></td>
                                                <td class="py-2 pr-4 text-slate-400"><?= h($r['created_at']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?= paginate_ui($P, $pages, '?') ?>
                        </div>
                        <!-- Author Books Modal -->
                        <div id="authorBooksModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40">
                            <div class="bg-slate-900 rounded-2xl shadow-xl p-8 max-w-lg w-full relative">
                                <button id="closeAuthorModal" class="absolute top-3 right-3 text-slate-400 hover:text-white text-xl">&times;</button>
                                <h3 id="authorModalTitle" class="text-lg font-bold mb-4"></h3>
                                <div id="authorModalBooks" class="text-slate-200 text-sm"></div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($page === 'users'): ?>
                    <?php
                    $q = get_str('q');
                    $where = '';
                    $params = [];
                    if ($q !== '') {
                        $where = "WHERE (name LIKE :q OR email LIKE :q OR phone LIKE :q)";
                        $params[':q'] = like_term($q);
                    }
                    $sqlCount = 'SELECT COUNT(*) FROM users ' . $where;
                    $stmt = $db->prepare($sqlCount);
                    $stmt->execute($params);
                    $total = (int)$stmt->fetchColumn();
                    $pages = max(1, (int)ceil($total / $PER_PAGE));
                    $sql = 'SELECT id, name, email, phone, created_at FROM users ' . $where . ' ORDER BY created_at DESC LIMIT :limit OFFSET :offset';
                    $stmt = $db->prepare($sql);
                    foreach ($params as $k => $v) $stmt->bindValue($k, $v, PDO::PARAM_STR);
                    $stmt->bindValue(':limit', $PER_PAGE, PDO::PARAM_INT);
                    $stmt->bindValue(':offset', $OFFSET, PDO::PARAM_INT);
                    $rows = $stmt->execute() ? $stmt->fetchAll() : [];
                    ?>
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                        <div class="rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6">
                            <h2 class="text-lg font-semibold">Add User</h2>
                            <form method="post" class="mt-4 space-y-3">
                                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="add_user">
                                <div class="mb-2 p-2 bg-yellow-100/10 text-yellow-400 rounded">Annual subscription fee: <b>BDT 1000</b> (required). Please collect payment and enter the reference number below.</div>
                                <label class="block text-sm">Name
                                    <input name="name" class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2" required />
                                </label>
                                <label class="block text-sm">Email
                                    <input name="email" type="email" class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2" required />
                                </label>
                                <label class="block text-sm">Phone
                                    <input name="phone" class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2" />
                                </label>
                                <label class="block text-sm">Password
                                    <input name="password" type="password" minlength="6" class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2" required />
                                </label>
                                <label class="block text-sm">Payment Reference Number
                                    <input name="subscription_reference" class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2" required placeholder="Enter payment reference number" />
                                </label>
                                <button class="w-full mt-2 bg-indigo-600 hover:bg-indigo-500 rounded-xl px-4 py-2 font-semibold">Add User</button>
                            </form>
                        </div>

                        <div class="rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6">
                            <h2 class="text-lg font-semibold">Add Librarian</h2>
                            <form method="post" class="mt-4 space-y-3">
                                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="add_librarian">
                                <label class="block text-sm">Name
                                    <input name="name" class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2" required />
                                </label>
                                <label class="block text-sm">Email
                                    <input name="email" type="email" class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2" required />
                                </label>
                                <label class="block text-sm">Phone
                                    <input name="phone" class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2" />
                                </label>
                                <label class="block text-sm">Password
                                    <input name="password" type="password" minlength="6" class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2" required />
                                </label>
                                <button class="w-full mt-2 bg-emerald-600 hover:bg-emerald-500 rounded-xl px-4 py-2 font-semibold">Add Librarian</button>
                            </form>
                        </div>

                        <div class="lg:col-span-2 rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6">
                            <div class="flex items-center justify-between gap-3 flex-wrap mb-2">
                                <h2 class="text-lg font-semibold">Users</h2>
                                <a href="?page=users&export=users" class="bg-emerald-700 hover:bg-emerald-600 text-white px-3 py-2 rounded-xl text-sm font-medium">Export to CSV</a>
                            </div>
                            <div class="flex items-center justify-between gap-3 flex-wrap">
                                <form class="searchbar flex items-center gap-2" method="get">
                                    <input type="hidden" name="page" value="users" />
                                    <input name="q" value="<?= h($q) ?>" placeholder="Search by name, email or phone"
                                        class="rounded-xl px-3 py-2 border border-slate-700" />
                                    <button class="bg-slate-800 ring-1 ring-slate-700 rounded-xl px-3 py-2">Search</button>
                                </form>
                            </div>
                            <div class="mt-4 overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="text-slate-400">
                                        <tr>
                                            <th class="text-left py-2">Name</th>
                                            <th class="text-left py-2">Email</th>
                                            <th class="text-left py-2">Phone</th>
                                            <th class="text-left py-2">Joined</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-800">
                                        <?php foreach ($rows as $r): ?>
                                            <tr>
                                                <td class="py-2 pr-4 font-medium"><?= h($r['name']) ?></td>
                                                <td class="py-2 pr-4 text-slate-400"><?= h($r['email']) ?></td>
                                                <td class="py-2 pr-4 text-slate-400"><?= h($r['phone']) ?></td>
                                                <td class="py-2 pr-4 text-slate-400"><?= h($r['created_at']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?= paginate_ui($P, $pages, '?') ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($page === 'lend'): ?>
                    <!-- Extension Requests Panel -->
                    <div class="rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6 mb-8">
                        <h2 class="text-lg font-semibold mb-4">Pending Extension Requests</h2>
                        <?php if (empty($pendingExtensionRequests)): ?>
                            <p class="text-slate-400 text-sm">No pending extension requests.</p>
                        <?php else: ?>
                            <div class="space-y-3">
                                <?php foreach ($pendingExtensionRequests as $er): ?>
                                    <div class="p-4 rounded-xl bg-slate-800 flex flex-col md:flex-row md:items-center md:justify-between gap-2">
                                        <div>
                                            <div class="font-semibold text-white">Book: <?= h($er['book_title']) ?></div>
                                            <div class="text-slate-300 text-sm">User: <?= h($er['user_name']) ?></div>
                                            <div class="text-slate-400 text-xs">Current Due: <?= h($er['current_due_date']) ?> | Requested: <?= h($er['new_due_date']) ?></div>
                                            <?php if ($er['reason']): ?><div class="text-xs text-slate-400">Reason: <?= h($er['reason']) ?></div><?php endif; ?>
                                        </div>
                                        <form method="post" class="flex gap-2 items-center">
                                            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                            <input type="hidden" name="request_id" value="<?= (int)$er['id'] ?>">
                                            <button name="action" value="approve_extension_request" class="px-3 py-1 rounded-full text-xs bg-emerald-600/20 text-emerald-300 hover:bg-emerald-600/40 transition-colors">Approve</button>
                                            <button name="action" value="reject_extension_request" class="px-3 py-1 rounded-full text-xs bg-rose-600/20 text-rose-300 hover:bg-rose-600/40 transition-colors">Reject</button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php
                    $q = get_str('q');
                    $where = "WHERE l.status='on_loan'";
                    $params = [];
                    if ($q !== '') {
                        $where .= " AND (b.title LIKE :q OR u.name LIKE :q)";
                        $params[':q'] = like_term($q);
                    }
                    $sqlCount = 'SELECT COUNT(*) FROM loans l JOIN books b ON b.id=l.book_id JOIN users u ON u.id=l.user_id ' . $where;
                    $stmt = $db->prepare($sqlCount);
                    $stmt->execute($params);
                    $total = (int)$stmt->fetchColumn();
                    $pages = max(1, (int)ceil($total / $PER_PAGE));
                    $sql = 'SELECT l.id, b.title, u.name AS user, l.due_date, l.status FROM loans l JOIN books b ON b.id=l.book_id JOIN users u ON u.id=l.user_id '
                        . $where . ' ORDER BY l.due_date ASC LIMIT :limit OFFSET :offset';
                    $stmt = $db->prepare($sql);
                    foreach ($params as $k => $v) $stmt->bindValue($k, $v, PDO::PARAM_STR);
                    $stmt->bindValue(':limit', $PER_PAGE, PDO::PARAM_INT);
                    $stmt->bindValue(':offset', $OFFSET, PDO::PARAM_INT);
                    $activeLoans = $stmt->execute() ? $stmt->fetchAll() : [];

                    // Get pre-booking requests
                    $preBookings = $db->query("
            SELECT pb.id, pb.status, pb.requested_date, b.title, b.available_copies, u.name as user_name, u.email, u.id as user_id, b.id as book_id
            FROM pre_bookings pb
            JOIN books b ON pb.book_id = b.id
            JOIN users u ON pb.user_id = u.id
            WHERE pb.status = 'pending'
            ORDER BY pb.requested_date ASC
          ")->fetchAll();

                    // Get approved pre-booking requests
                    $approvedPreBookings = $db->query("
            SELECT pb.id, pb.user_id, pb.book_id, pb.requested_date, pb.updated_at,
                   b.title, b.available_copies, u.name as user_name, u.email
            FROM pre_bookings pb
            JOIN books b ON pb.book_id = b.id
            JOIN users u ON pb.user_id = u.id
            WHERE pb.status = 'approved'
            ORDER BY pb.updated_at DESC
          ")->fetchAll();

                    // Debug: Check if query worked and what data we got
                    if ($db) {
                        echo "<!-- Debug: Query executed successfully -->\n";
                        echo "<!-- Debug: Found " . count($approvedPreBookings) . " approved pre-bookings -->\n";
                        if (!empty($approvedPreBookings)) {
                            echo "<!-- Debug: First item - ID: " . $approvedPreBookings[0]['id'] . ", User: " . $approvedPreBookings[0]['user_name'] . ", Book: " . $approvedPreBookings[0]['title'] . " -->\n";
                        }
                    }
                    ?>
                    <div class="space-y-6">
                        <!-- First Row: Pre-booking Requests and Lend Book Form -->
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            <!-- Pre-booking Requests -->
                            <div class="rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6">
                                <h2 class="text-lg font-semibold mb-4">Pre-booking Requests</h2>
                                <?php if (empty($preBookings)): ?>
                                    <p class="text-slate-400 text-sm">No pending pre-booking requests.</p>
                                <?php else: ?>
                                    <div class="space-y-3">
                                        <?php foreach ($preBookings as $pb): ?>
                                            <div class="bg-slate-800/50 rounded-xl p-4 border border-slate-700">
                                                <div class="flex justify-between items-start mb-2">
                                                    <h3 class="font-medium text-white"><?= h($pb['title']) ?></h3>
                                                    <span class="text-xs text-amber-300 bg-amber-600/20 px-2 py-1 rounded-full">
                                                        Pending
                                                    </span>
                                                </div>
                                                <p class="text-slate-300 text-sm mb-2">Requested by: <?= h($pb['user_name']) ?></p>
                                                <p class="text-slate-400 text-xs mb-3">Available:
                                                    <?= (int)$pb['available_copies'] ?>
                                                    copies</p>
                                                <div class="flex gap-2">
                                                    <form method="post" class="flex-1">
                                                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                                        <input type="hidden" name="action" value="approve_pre_booking">
                                                        <input type="hidden" name="pre_booking_id" value="<?= (int)$pb['id'] ?>">
                                                        <button type="submit"
                                                            class="w-full bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-medium py-2 px-3 rounded-lg transition-colors">
                                                            Approve
                                                        </button>
                                                    </form>
                                                    <form method="post" class="flex-1">
                                                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                                        <input type="hidden" name="action" value="reject_pre_booking">
                                                        <input type="hidden" name="pre_booking_id" value="<?= (int)$pb['id'] ?>">
                                                        <button type="submit"
                                                            class="w-full bg-rose-600 hover:bg-rose-500 text-white text-xs font-medium py-2 px-3 rounded-lg transition-colors">
                                                            Reject
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Lend Book Form -->
                            <div class="rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6">
                                <h2 class="text-lg font-semibold">Lend Book</h2>
                                <form method="post" class="mt-4 space-y-3">
                                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="lend_book">
                                    <label class="block text-sm">Book
                                        <select name="book_id"
                                            class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2"
                                            required>
                                            <option value="">Select book</option>
                                            <?php
                                            $bookOptions = $db->query('SELECT id, title, available_copies FROM books ORDER BY title ASC LIMIT 500')->fetchAll();
                                            foreach ($bookOptions as $b): ?>
                                                <option value="<?= (int)$b['id'] ?>"
                                                    <?= ((int)$b['available_copies'] <= 0) ? 'disabled' : '' ?>>
                                                    <?= h($b['title']) ?> (Avail: <?= (int)$b['available_copies'] ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </label>
                                    <label class="block text-sm">User
                                        <select name="user_id"
                                            class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2"
                                            required>
                                            <option value="">Select user</option>
                                            <?php foreach ($usersList as $u): ?>
                                                <option value="<?= (int)$u['id'] ?>"><?= h($u['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </label>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <label class="block text-sm">Loan Date
                                            <input name="loan_date" type="date" value="<?= date('Y-m-d') ?>"
                                                class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2"
                                                required />
                                        </label>
                                        <label class="block text-sm">Due Date
                                            <input name="due_date" type="date"
                                                value="<?= date('Y-m-d', strtotime('+14 days')) ?>"
                                                class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2"
                                                required />
                                        </label>
                                    </div>
                                    <button
                                        class="w-full mt-2 bg-indigo-600 hover:bg-indigo-500 rounded-xl px-4 py-2 font-semibold">Lend</button>
                                </form>
                            </div>
                        </div>

                        <!-- Second Row: Approved Pre-bookings and Active Loans -->
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            <!-- Approved Pre-bookings -->
                            <div class="rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6">
                                <h2 class="text-lg font-semibold mb-4">Approved Pre-bookings</h2>

                                <?php if (empty($approvedPreBookings)): ?>
                                    <p class="text-slate-400 text-sm">No approved pre-booking requests.</p>
                                <?php else: ?>
                                    <div class="space-y-3">
                                        <?php foreach ($approvedPreBookings as $pb): ?>
                                            <div class="bg-slate-800/50 rounded-xl p-4 border border-slate-700">
                                                <div class="flex justify-between items-start mb-3">
                                                    <h3 class="font-medium text-white line-clamp-2"><?= h($pb['title']) ?></h3>
                                                    <span class="text-xs text-emerald-300 bg-emerald-600/20 px-2 py-1 rounded-full">
                                                        Approved
                                                    </span>
                                                </div>
                                                <div class="space-y-2 mb-4">
                                                    <p class="text-slate-300 text-sm">
                                                        <span class="text-slate-400">User:</span> <?= h($pb['user_name']) ?>
                                                    </p>
                                                    <p class="text-slate-300 text-sm">
                                                        <span class="text-slate-400">Available:</span>
                                                        <span
                                                            class="<?= (int)$pb['available_copies'] > 0 ? 'text-emerald-300' : 'text-rose-300' ?>">
                                                            <?= (int)$pb['available_copies'] ?> copies
                                                        </span>
                                                    </p>
                                                    <p class="text-slate-400 text-xs">
                                                        Approved: <?= date('M j, Y', strtotime($pb['updated_at'])) ?>
                                                    </p>
                                                </div>

                                                <?php if ((int)$pb['available_copies'] > 0): ?>
                                                    <form method="post" class="space-y-3">
                                                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                                        <input type="hidden" name="action" value="lend_book">
                                                        <input type="hidden" name="pre_booking_id" value="<?= (int)$pb['id'] ?>">
                                                        <input type="hidden" name="book_id" value="<?= (int)$pb['book_id'] ?>">
                                                        <input type="hidden" name="user_id" value="<?= (int)$pb['user_id'] ?>">

                                                        <div class="grid grid-cols-2 gap-3">
                                                            <label class="block text-sm">
                                                                Loan Date
                                                                <input name="loan_date" type="date" value="<?= date('Y-m-d') ?>"
                                                                    class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                                                    required />
                                                            </label>
                                                            <label class="block text-sm">
                                                                Due Date
                                                                <input name="due_date" type="date"
                                                                    value="<?= date('Y-m-d', strtotime('+14 days')) ?>"
                                                                    class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                                                    required />
                                                            </label>
                                                        </div>

                                                        <button type="submit"
                                                            class="w-full bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium py-2 px-4 rounded-lg transition-colors">
                                                            Confirm Lending
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <div class="text-center py-3 text-slate-400 text-sm">
                                                        No copies available for lending
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Active Loans -->
                            <div class="rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6">
                                <div class="flex items-center justify-between gap-3 flex-wrap">
                                    <h2 class="text-lg font-semibold">Active Loans</h2>
                                    <form class="searchbar flex items-center gap-2" method="get">
                                        <input type="hidden" name="page" value="lend" />
                                        <input name="q" value="<?= h($q) ?>" placeholder="Search by book or user"
                                            class="rounded-xl px-3 py-2 border border-slate-700" />

                                        <button
                                            class="bg-slate-800 ring-1 ring-slate-700 rounded-xl px-3 py-2">Search</button>
                                    </form>
                                </div>
                                <div class="mt-4 overflow-x-auto">
                                    <table class="min-w-full text-sm">
                                        <thead class="text-slate-400">
                                            <tr>
                                                <th class="text-left py-2">Book</th>
                                                <th class="text-left py-2">User</th>
                                                <th class="text-left py-2">Due</th>
                                                <th class="text-left py-2">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-800">
                                            <?php foreach ($activeLoans as $r): ?>
                                                <tr>
                                                    <td class="py-2 pr-4 font-medium"><?= h($r['title']) ?></td>
                                                    <td class="py-2 pr-4 text-slate-300"><?= h($r['user']) ?></td>
                                                    <td class="py-2 pr-4 text-slate-400"><?= h($r['due_date']) ?></td>
                                                    <td class="py-2"><span
                                                            class="px-2 py-1 rounded-lg text-xs bg-indigo-600/20 text-indigo-300"><?= h($r['status']) ?></span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?= paginate_ui($P, $pages, '?') ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($page === 'return'): ?>
                    <?php
                    $q = get_str('q');
                    $where = "WHERE l.status='returned'";
                    $params = [];
                    if ($q !== '') {
                        $where .= " AND (b.title LIKE :q OR u.name LIKE :q)";
                        $params[':q'] = like_term($q);
                    }
                    $sqlCount = 'SELECT COUNT(*) FROM loans l JOIN books b ON b.id=l.book_id JOIN users u ON u.id=l.user_id ' . $where;
                    $stmt = $db->prepare($sqlCount);
                    $stmt->execute($params);
                    $total = (int)$stmt->fetchColumn();
                    $pages = max(1, (int)ceil($total / $PER_PAGE));
                    $sql = 'SELECT l.id, b.title, u.name AS user, l.return_date FROM loans l JOIN books b ON b.id=l.book_id JOIN users u ON u.id=l.user_id '
                        . $where . ' ORDER BY l.return_date DESC LIMIT :limit OFFSET :offset';
                    $stmt = $db->prepare($sql);
                    foreach ($params as $k => $v) $stmt->bindValue($k, $v, PDO::PARAM_STR);
                    $stmt->bindValue(':limit', $PER_PAGE, PDO::PARAM_INT);
                    $stmt->bindValue(':offset', $OFFSET, PDO::PARAM_INT);
                    $returned = $stmt->execute() ? $stmt->fetchAll() : [];

                    // For return dropdown (active loans only)
                    $returnOptions = $db->query("SELECT l.id, b.title, u.name AS user FROM loans l JOIN books b ON b.id=l.book_id JOIN users u ON u.id=l.user_id WHERE l.status='on_loan' ORDER BY l.created_at DESC LIMIT 200")->fetchAll();
                    ?>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div class="rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6">
                            <div class="flex items-center justify-between gap-3 flex-wrap mb-2">
                                <h2 class="text-lg font-semibold">Recent Loans</h2>
                                <a href="?page=dashboard&export=loans" class="bg-emerald-700 hover:bg-emerald-600 text-white px-3 py-2 rounded-xl text-sm font-medium">Export to CSV</a>
                            </div>
                            <!-- Optionally, add export for payments table if needed -->
                            <!--
                        <div class="rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6 mt-6">
                            <div class="flex items-center justify-between gap-3 flex-wrap mb-2">
                                <h2 class="text-lg font-semibold">Payments</h2>
                                <a href="?page=dashboard&export=payments" class="bg-emerald-700 hover:bg-emerald-600 text-white px-3 py-2 rounded-xl text-sm font-medium">Export to CSV</a>
                            </div>
                        </div>
                        -->
                            <h2 class="text-lg font-semibold">Return Book</h2>
                            <form method="post" class="mt-4 space-y-3" id="returnBookForm">
                                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="return_book">
                                <label class="block text-sm">Loan
                                    <select name="loan_id" id="loanSelect"
                                        class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2"
                                        required>
                                        <option value="">Select active loan</option>
                                        <?php foreach ($returnOptions as $r): ?>
                                            <option value="<?= (int)$r['id'] ?>"><?= h($r['title']) ?> — <?= h($r['user']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <div id="overduePenaltyBox" class="hidden">
                                    <div class="mb-2 p-2 bg-yellow-100/10 text-yellow-400 rounded" id="overduePenaltyMsg"></div>
                                    <label class="block text-sm">Overdue Payment Reference
                                        <input name="overdue_reference" id="overdueReferenceInput" class="mt-1 w-full rounded-xl bg-slate-800 border border-slate-700 px-3 py-2" placeholder="Enter payment reference for penalty" />
                                    </label>
                                </div>
                                <button
                                    class="w-full mt-2 bg-indigo-600 hover:bg-indigo-500 rounded-xl px-4 py-2 font-semibold">Return</button>
                            </form>
                            <script>
                                // Fetch due date and show penalty if overdue
                                document.addEventListener('DOMContentLoaded', function() {
                                    const loanSelect = document.getElementById('loanSelect');
                                    const penaltyBox = document.getElementById('overduePenaltyBox');
                                    const penaltyMsg = document.getElementById('overduePenaltyMsg');
                                    const refInput = document.getElementById('overdueReferenceInput');
                                    const form = document.getElementById('returnBookForm');
                                    let loanDueDates = {};
                                    <?php
                                    // Preload due dates for all returnOptions
                                    $dueDates = [];
                                    $dueQuery = $db->query("SELECT id, due_date FROM loans WHERE status='on_loan'");
                                    foreach ($dueQuery->fetchAll() as $row) {
                                        $dueDates[(int)$row['id']] = $row['due_date'];
                                    }
                                    ?>
                                    loanDueDates = <?= json_encode($dueDates) ?>;
                                    loanSelect.addEventListener('change', function() {
                                        const loanId = loanSelect.value;
                                        if (!loanId || !loanDueDates[loanId]) {
                                            penaltyBox.classList.add('hidden');
                                            refInput.required = false;
                                            return;
                                        }
                                        const due = loanDueDates[loanId];
                                        const today = new Date().toISOString().slice(0, 10);
                                        if (today > due) {
                                            const days = Math.ceil((new Date(today) - new Date(due)) / (1000 * 60 * 60 * 24));
                                            const fee = days * 10;
                                            penaltyMsg.textContent = `Overdue penalty: ${fee} TK (for ${days} day(s) late). Please collect payment and enter the reference number below.`;
                                            penaltyBox.classList.remove('hidden');
                                            refInput.required = true;
                                        } else {
                                            penaltyBox.classList.add('hidden');
                                            refInput.required = false;
                                        }
                                    });
                                    // On submit, check if penalty required and reference entered
                                    form.addEventListener('submit', function(e) {
                                        const loanId = loanSelect.value;
                                        if (!loanId || !loanDueDates[loanId]) return;
                                        const due = loanDueDates[loanId];
                                        const today = new Date().toISOString().slice(0, 10);
                                        if (today > due && !refInput.value) {
                                            alert('Please enter payment reference for overdue penalty.');
                                            e.preventDefault();
                                        }
                                    });
                                });
                            </script>
                        </div>

                        <div class="rounded-2xl bg-slate-900 ring-1 ring-slate-800 p-6">
                            <div class="flex items-center justify-between gap-3 flex-wrap">
                                <h2 class="text-lg font-semibold">Recently Returned</h2>
                                <form class="searchbar flex items-center gap-2" method="get">
                                    <input type="hidden" name="page" value="return" />
                                    <input name="q" value="<?= h($q) ?>" placeholder="Search by book or user"
                                        class="rounded-xl px-3 py-2 border border-slate-700" />
                                    <button class="bg-slate-800 ring-1 ring-slate-700 rounded-xl px-3 py-2">Search</button>
                                </form>
                            </div>
                            <div class="mt-4 overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="text-slate-400">
                                        <tr>
                                            <th class="text-left py-2">Book</th>
                                            <th class="text-left py-2">User</th>
                                            <th class="text-left py-2">Returned</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-800">
                                        <?php foreach ($returned as $r): ?>
                                            <tr>
                                                <td class="py-2 pr-4 font-medium"><?= h($r['title']) ?></td>
                                                <td class="py-2 pr-4 text-slate-300"><?= h($r['user']) ?></td>
                                                <td class="py-2 pr-4 text-slate-400"><?= h($r['return_date']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?= paginate_ui($P, $pages, '?') ?>
                        </div>
                    </div>
                <?php endif; ?>


            </section>
        </main>
    </div>



    <!-- Mobile Drawer -->
    <div id="mobileNav" class="fixed inset-0 z-40 hidden">
        <div class="absolute inset-0 bg-black/60" onclick="this.parentElement.classList.add('hidden')"></div>
        <div class="absolute inset-y-0 left-0 w-72 bg-slate-900 border-r border-slate-800 p-4">
            <div class="flex items-center justify-between">
                <div class="text-lg font-bold">Book Haven</div>
                <button onclick="document.getElementById('mobileNav').classList.add('hidden')"><i data-lucide="x"
                        class="w-5 h-5"></i></button>
            </div>
            <div class="mt-4 space-y-2">
                <?php foreach ($nav as $key => [$label, $icon]): ?>
                    <a href="?page=<?= $key ?>"
                        class="flex items-center gap-3 px-3 py-3 rounded-xl hover:bg-slate-800/70 text-slate-300"
                        onclick="document.getElementById('mobileNav').classList.add('hidden')">
                        <i data-lucide="<?= $icon ?>" class="w-5 h-5"></i>
                        <span class="font-medium"><?= h($label) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        lucide.createIcons();





        // Books per Genre (example: fetch from DB in production)
        <?php
        $genreData = $db ? $db->query("SELECT genre, COUNT(*) as count FROM authors a JOIN books b ON a.id = b.author_id GROUP BY genre ORDER BY count DESC LIMIT 6")->fetchAll() : [];
        $genreLabels = [];
        $genreCounts = [];
        foreach ($genreData as $g) {
            $genreLabels[] = $g['genre'] ?: 'Unknown';
            $genreCounts[] = (int)$g['count'];
        }
        ?>
        const booksGenreChart = document.getElementById('booksGenreChart').getContext('2d');
        new Chart(booksGenreChart, {
            type: 'bar',
            data: {
                labels: <?= json_encode($genreLabels) ?>,
                datasets: [{
                    label: 'Books',
                    data: <?= json_encode($genreCounts) ?>,
                    backgroundColor: 'rgba(99, 102, 241, 0.7)',
                    borderRadius: 8,
                }]
            },
            options: {
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            color: '#a5b4fc'
                        },
                        grid: {
                            color: '#1e293b'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: '#a5b4fc'
                        },
                        grid: {
                            color: '#1e293b'
                        }
                    }
                }
            }
        });

        // Loans per Month (example: fetch from DB in production)
        <?php
        $loansMonthData = $db ? $db->query("SELECT DATE_FORMAT(loan_date, '%Y-%m') as month, COUNT(*) as count FROM loans GROUP BY month ORDER BY month DESC LIMIT 6")->fetchAll() : [];
        $loansMonthLabels = [];
        $loansMonthCounts = [];
        foreach (array_reverse($loansMonthData) as $l) {
            $loansMonthLabels[] = $l['month'];
            $loansMonthCounts[] = (int)$l['count'];
        }
        ?>
        const loansMonthChart = document.getElementById('loansMonthChart').getContext('2d');
        new Chart(loansMonthChart, {
            type: 'line',
            data: {
                labels: <?= json_encode($loansMonthLabels) ?>,
                datasets: [{
                    label: 'Loans',
                    data: <?= json_encode($loansMonthCounts) ?>,
                    borderColor: 'rgba(16, 185, 129, 0.8)',
                    backgroundColor: 'rgba(16, 185, 129, 0.2)',
                    tension: 0.4,
                    fill: true,
                    pointRadius: 5,
                    pointBackgroundColor: 'rgba(16, 185, 129, 1)'
                }]
            },
            options: {
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            color: '#6ee7b7'
                        },
                        grid: {
                            color: '#1e293b'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: '#6ee7b7'
                        },
                        grid: {
                            color: '#1e293b'
                        }
                    }
                }
            }
        });
    </script>
    <script>
        // Author modal logic (show on hover)
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('authorBooksModal');
            const modalTitle = document.getElementById('authorModalTitle');
            const modalBooks = document.getElementById('authorModalBooks');
            const closeBtn = document.getElementById('closeAuthorModal');
            let modalTimeout = null;
            document.querySelectorAll('.author-modal-btn').forEach(btn => {
                btn.addEventListener('mouseenter', function() {
                    clearTimeout(modalTimeout);
                    const author = btn.getAttribute('data-author');
                    const books = btn.getAttribute('data-books');
                    modalTitle.textContent = `Books by ${author}`;
                    if (books && books.trim()) {
                        modalBooks.innerHTML = books.split(',').map(b => `<div class='py-1'>${b.trim()}</div>`).join('');
                    } else {
                        modalBooks.innerHTML = '<div class="text-slate-400">No books found.</div>';
                    }
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    // Position modal near mouse
                    const rect = btn.getBoundingClientRect();
                    modal.style.alignItems = 'flex-start';
                    modal.style.justifyContent = 'flex-start';
                    modal.style.top = (window.scrollY + rect.bottom + 8) + 'px';
                    modal.style.left = (window.scrollX + rect.left) + 'px';
                    modal.style.position = 'absolute';
                });
                btn.addEventListener('mouseleave', function() {
                    modalTimeout = setTimeout(() => {
                        modal.classList.add('hidden');
                        modal.classList.remove('flex');
                        modal.style.position = '';
                        modal.style.top = '';
                        modal.style.left = '';
                        modal.style.alignItems = '';
                        modal.style.justifyContent = '';
                    }, 200);
                });
            });
            modal.addEventListener('mouseenter', function() {
                clearTimeout(modalTimeout);
            });
            modal.addEventListener('mouseleave', function() {
                modalTimeout = setTimeout(() => {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    modal.style.position = '';
                    modal.style.top = '';
                    modal.style.left = '';
                    modal.style.alignItems = '';
                    modal.style.justifyContent = '';
                }, 200);
            });
            closeBtn.addEventListener('click', function() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                modal.style.position = '';
                modal.style.top = '';
                modal.style.left = '';
                modal.style.alignItems = '';
                modal.style.justifyContent = '';
            });
        });
    </script>
</body>

</html>