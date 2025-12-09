-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 09, 2025 at 09:36 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `next_gen`
--

-- --------------------------------------------------------

--
-- Table structure for table `authors`
--

CREATE TABLE `authors` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `bio` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `authors`
--

INSERT INTO `authors` (`id`, `name`, `bio`, `created_at`) VALUES
(1, 'John Smith', 'Award-winning novelist known for contemporary thrillers.', '2025-08-15 10:13:45'),
(2, 'Emily Johnson', 'Writes heartfelt romance novels with complex characters.', '2025-08-15 10:13:45'),
(3, 'Michael Brown', 'Specializes in futuristic worlds and space adventures.', '2025-08-15 10:13:45'),
(4, 'Sarah Davis', 'Author of bestselling detective and crime novels.', '2025-08-15 10:13:45'),
(5, 'David Wilson', 'Writes historical biographies and research-based works.', '2025-08-15 10:13:45'),
(6, 'Laura Miller', 'Creates magical worlds filled with unique creatures.', '2025-08-15 10:13:45'),
(7, 'James Anderson', 'Known for spine-chilling horror and supernatural tales.', '2025-08-15 10:13:45'),
(8, 'Olivia Taylor', 'Author of educational and fun books for children.', '2025-08-15 10:13:45'),
(9, 'Christopher Thomas', 'Writes modern poetry on life, love, and nature.', '2025-08-15 10:13:45'),
(10, 'Sophia Martinez', 'Blends real events with fictional storytelling.', '2025-08-15 10:13:45'),
(11, 'Daniel Moore', 'Focuses on motivation, leadership, and personal growth.', '2025-08-15 10:13:45'),
(12, 'Ava Martin', 'Writes emotional and character-driven stories.', '2025-08-15 10:13:45'),
(13, 'Ethan Lee', 'Creates thrilling journeys in exotic locations.', '2025-08-15 10:13:45'),
(14, 'Isabella Harris', 'Explains complex science topics in simple terms.', '2025-08-15 10:13:45'),
(15, 'Matthew Clark', 'Writes gritty, fast-paced crime dramas.', '2025-08-15 10:13:45'),
(16, 'Mia Lewis', 'Blends humor with heartwarming love stories.', '2025-08-15 10:13:45'),
(17, 'Alexander Young', 'Explores deep existential and ethical questions.', '2025-08-15 10:13:45'),
(18, 'Charlotte Walker', 'Writes about her adventures around the world.', '2025-08-15 10:13:45'),
(19, 'Henry Hall', 'Creates cookbooks with traditional and modern recipes.', '2025-08-15 10:13:45'),
(20, 'Amelia Allen', 'Shares inspiring true life experiences.', '2025-08-15 10:13:45'),
(21, 'Rebecca Yarros', 'Lorem Ipsum', '2025-08-16 08:26:01');

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `genre` varchar(20) NOT NULL,
  `author_id` int(11) NOT NULL,
  `isbn` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `summary` varchar(300) NOT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `total_copies` int(11) NOT NULL DEFAULT 1,
  `available_copies` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`id`, `title`, `genre`, `author_id`, `isbn`, `description`, `summary`, `cover_image`, `total_copies`, `available_copies`, `created_at`) VALUES
(1, 'The Final Chase', 'Thriller', 1, '978-1-234567-01-1', 'A fascinating journey through the world of literature and storytelling.', 'The Final Chase follows a determined protagonist who embarks on a high-stakes journey filled with suspense, twists, and action. As they navigate through dangerous paths and face unexpected challenges, the chase becomes more than just about reaching the end—it’s about survival, unraveling hidden trut', 'book-cover-1.jpg', 10, 8, '2025-08-15 10:14:28'),
(2, 'Love in the Rain', 'Romance', 2, '978-1-234567-02-8', 'A fascinating journey through the world of literature and storytelling.', 'Love in the Rain is a poignant and beautiful love story set against the backdrop of rainy days and unforeseen circumstances. The story delves into the complexities of relationships, capturing the ups and downs of falling in love in an unpredictable world. Through heartwarming moments and emotional s', 'book-cover-1.jpg', 4, 4, '2025-08-15 10:14:28'),
(3, 'Galactic Horizons', 'Sci-Fi', 3, '978-1-234567-03-5', 'A fascinating journey through the world of literature and storytelling.', 'Galactic Horizons takes readers on an extraordinary adventure across distant galaxies and unknown planets. The protagonist, a skilled astronaut, is thrust into a mission that seems impossible. As they explore the furthest reaches of space, they uncover hidden alien civilizations, face mysterious cos', 'book-cover-1.jpg', 6, 5, '2025-08-15 10:14:28'),
(4, 'The Hidden Key', 'Mystery', 4, '978-1-234567-04-2', 'A fascinating journey through the world of literature and storytelling.', 'The Hidden Key is a thrilling mystery that unravels the secrets of a centuries-old puzzle. The protagonist, a brilliant investigator, must follow a trail of cryptic clues hidden within ancient manuscripts and forgotten places. As the mystery deepens, it becomes clear that the key to solving the enig', 'book-cover-1.jpg', 3, 2, '2025-08-15 10:14:28'),
(5, 'Great Leaders in History', 'Biography', 5, '978-1-234567-05-9', 'A fascinating journey through the world of literature and storytelling.', 'Great Leaders in History provides an in-depth look at the lives and legacies of the world’s most influential leaders. From visionary statesmen to military tacticians, this book highlights the challenges and triumphs of those who shaped the course of history. Through detailed biographies and historic', 'book-cover-1.jpg', 5, 5, '2025-08-15 10:14:28'),
(6, 'Kingdom of Shadows', 'Fantasy', 6, '978-1-234567-06-6', 'A fascinating journey through the world of literature and storytelling.', 'Kingdom of Shadows immerses readers in a dark and fantastical world where light and shadow are in constant conflict. The protagonist, a young hero with a mysterious past, is caught in a battle between ancient forces that seek to control the balance of the kingdom. As they uncover hidden powers and a', 'book-cover-1.jpg', 7, 5, '2025-08-15 10:14:28'),
(7, 'Whispering Woods', 'Adventure', 7, '978-1-234567-07-3', 'A fascinating journey through the world of literature and storytelling.', 'Whispering Woods is an adventurous tale that brings the wild and untamed forest to life. A group of travelers, each with their own unique skills and secrets, must navigate through a treacherous landscape filled with mythical creatures, dangerous terrains, and ancient curses. As they journey deeper i', 'book-cover-1.jpg', 4, 4, '2025-08-15 10:14:28'),
(8, 'Adventures of Timmy the Turtle', 'Children', 8, '978-1-234567-08-0', 'A fascinating journey through the world of literature and storytelling.', 'Adventures of Timmy the Turtle is a heartwarming and delightful children’s story that follows the journey of Timmy, a curious and brave turtle. Timmy embarks on an exciting quest to find a legendary treasure hidden deep within the forest. Along the way, he encounters talking animals, solves puzzles,', 'book-cover-2.jpg', 6, 4, '2025-08-15 10:14:28'),
(9, 'Petals in the Wind', 'Drama', 9, '978-1-234567-09-7', 'A fascinating journey through the world of literature and storytelling.', 'Petals in the Wind is a powerful drama that delves into the complexities of loss, love, and the human condition. The protagonist, grappling with the death of a loved one, embarks on an emotional journey to find meaning in the chaos of life. As they struggle with grief, they uncover long-forgotten se', 'book-cover-3.jpg', 5, 4, '2025-08-15 10:14:28'),
(10, 'The Queen’s Secret', 'Historical Fiction', 10, '978-1-234567-10-3', 'A fascinating journey through the world of literature and storytelling.', 'The Queen’s Secret is a historical fiction that unveils the hidden life of a queen whose reign was defined by intrigue, political maneuvering, and powerful alliances. Behind the royal façade, the queen harbors secrets that could bring down kingdoms. As court conspiracies unfold and external threats ', 'book-cover-4.jpg', 5, 4, '2025-08-15 10:14:28'),
(11, 'Mindset Mastery', 'Self-Help', 11, '978-1-234567-11-0', 'A fascinating journey through the world of literature and storytelling.', 'Mindset Mastery is a self-help book that empowers readers to take control of their thoughts, emotions, and actions to create lasting change. Through practical strategies, scientific research, and inspirational stories, the book demonstrates how mastering your mindset can lead to success in all areas', 'book-cover-5.jpg', 3, 3, '2025-08-15 10:14:28'),
(12, 'Broken Strings', 'Fiction', 12, '978-1-234567-12-7', 'A fascinating journey through the world of literature and storytelling.', 'Broken Strings is a deeply emotional story about a gifted musician whose life is shattered by a tragic accident. The protagonist, once a rising star in the music world, must rebuild their life while grappling with the loss of their ability to play. As they learn to find new meaning through their art', 'book-cover-1.jpg', 4, 2, '2025-08-15 10:14:28'),
(13, 'Journey Beyond the Mountains', 'Adventure', 13, '978-1-234567-13-4', 'A fascinating journey through the world of literature and storytelling.', 'Journey Beyond the Mountains is an inspiring adventure that follows a group of explorers who venture beyond the known world into uncharted territories. Along their journey, they face fierce storms, daunting mountains, and strange creatures. But it’s not just the external challenges that test them—it', 'book-cover-2.jpg', 6, 5, '2025-08-15 10:14:28'),
(14, 'The Wonders of Space', 'Science', 14, '978-1-234567-14-1', 'A fascinating journey through the world of literature and storytelling.', 'The Wonders of Space is a comprehensive exploration of the universe, taking readers on a journey through the cosmos. From the birth of stars to the mysterious nature of black holes, this book delves into the scientific wonders and mysteries of space. Through detailed explanations and stunning visual', 'book-cover-3.jpg', 13, 13, '2025-08-15 10:14:28'),
(15, 'The Last Witness', 'Crime', 15, '978-1-234567-15-8', 'A fascinating journey through the world of literature and storytelling.', 'The Last Witness is a gripping crime thriller that follows a lone survivor of a brutal crime as they seek justice and uncover a conspiracy that stretches back decades. The protagonist, tormented by the memory of the attack, must piece together the puzzle while evading those who want to silence them.', 'book-cover-4.jpg', 5, 5, '2025-08-15 10:14:28'),
(16, 'Accidentally in Love', 'Romance', 16, '978-1-234567-16-5', 'A fascinating journey through the world of literature and storytelling.', 'Accidentally in Love is a lighthearted romantic comedy that follows two unlikely people who find themselves falling for each other despite their differences. The protagonist, a career-driven professional, meets a carefree artist, and sparks fly. Through misunderstandings, funny situations, and heart', 'book-cover-5.jpg', 5, 5, '2025-08-15 10:14:28'),
(17, 'Reflections on Morality', 'Philosophy', 17, '978-1-234567-17-2', 'A fascinating journey through the world of literature and storytelling.', 'Reflections on Morality is a philosophical exploration of ethics, morality, and the human condition. The author examines moral dilemmas, societal values, and the nature of right and wrong through a series of thought-provoking essays. Each chapter invites readers to question their own beliefs and cha', 'book-cover-1.jpg', 12, 12, '2025-08-15 10:14:28'),
(18, 'Wonders of the World', 'Travel', 18, '978-1-234567-18-9', 'A fascinating journey through the world of literature and storytelling.', 'Wonders of the World takes readers on an extraordinary journey to some of the most awe-inspiring places on Earth. From ancient ruins to modern marvels, this book explores the cultural, historical, and architectural significance of the world’s greatest landmarks. Through vivid descriptions and stunni', 'book-cover-2.jpg', 6, 5, '2025-08-15 10:14:28'),
(19, 'The Art of Home Cooking', 'Cookbook', 19, '978-1-234567-19-6', 'A fascinating journey through the world of literature and storytelling.', 'The Art of Home Cooking is a comprehensive cookbook that teaches readers the art of preparing delicious and healthy meals at home. With easy-to-follow recipes, expert tips, and step-by-step instructions, this book covers everything from basic cooking techniques to advanced culinary skills. Whether y', 'book-cover-3.jpg', 3, 3, '2025-08-15 10:14:28'),
(20, 'A Journey Through My Life', 'Autobiography', 20, '978-1-234567-20-2', 'A fascinating journey through the world of literature and storytelling.', 'A Journey Through My Life is a deeply personal memoir that reflects on the author’s experiences, challenges, and triumphs throughout their life. From childhood to adulthood, the author shares their journey with raw honesty, exploring the pivotal moments that shaped who they are today. This intimate ', 'book-cover-1.jpg', 4, 1, '2025-08-15 10:14:28'),
(21, 'Pride and Prejudice', 'Classic', 12, '978-1-234567-12-1', 'A fascinating journey through the world of literature and storytelling.', 'Pride and Prejudice is a classic novel by Jane Austen that explores the themes of love, marriage, and societal expectations in 19th-century England. The story follows Elizabeth Bennet, a strong-willed young woman, as she navigates the complexities of family life, romance, and class. Through witty di', 'book-cover-5.jpg', 14, 14, '2025-08-15 10:44:46'),
(22, 'Onyx Storm', 'Romance', 21, '978-1-234567-17-7', 'Onyx Storm is a romantic fantasy novel written by Rebecca Yarros and published by Red Tower Books. Released on January 21, 2025, it is the third book in the fantasy romance Empyrean series, after Fourth Wing and Iron Flame.', 'Onyx Storm is a captivating romantic fantasy that explores the intertwining lives of two lovers caught in a world of magic, political intrigue, and danger. Set in the mythical world of Empyrean, the novel follows the protagonist as they fight against powerful enemies, face betrayal, and discover the', 'book_1755332882_68a04112619a5.jpg', 8, 7, '2025-08-16 08:28:02');

-- --------------------------------------------------------

--
-- Table structure for table `book_reviews`
--

CREATE TABLE `book_reviews` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `rating` int(1) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `extension_request`
--

CREATE TABLE `extension_request` (
  `id` int(11) NOT NULL,
  `loan_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `requested_extension_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `new_due_date` date NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `extension_request`
--

INSERT INTO `extension_request` (`id`, `loan_id`, `user_id`, `requested_extension_date`, `new_due_date`, `status`, `reason`, `created_at`, `updated_at`) VALUES
(4, 26, 24, '2025-08-22 09:19:22', '2025-09-05', 'approved', '', '2025-08-22 09:19:22', '2025-08-22 09:20:06');

-- --------------------------------------------------------

--
-- Table structure for table `loans`
--

CREATE TABLE `loans` (
  `id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `loan_date` date NOT NULL,
  `due_date` date NOT NULL,
  `overdue_fee` int(11) NOT NULL,
  `return_date` date DEFAULT NULL,
  `status` enum('on_loan','returned','overdue') NOT NULL DEFAULT 'on_loan',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `loans`
--

INSERT INTO `loans` (`id`, `book_id`, `user_id`, `loan_date`, `due_date`, `overdue_fee`, `return_date`, `status`, `created_at`) VALUES
(1, 1, 1, '2025-08-01', '2025-08-15', 0, '2025-08-15', 'returned', '2025-08-15 10:16:56'),
(2, 3, 2, '2025-07-20', '2025-08-03', 0, '2025-08-02', 'returned', '2025-08-15 10:16:56'),
(3, 5, 3, '2025-08-05', '2025-08-19', 0, NULL, 'on_loan', '2025-08-15 10:16:56'),
(4, 7, 4, '2025-07-10', '2025-07-24', 0, NULL, 'overdue', '2025-08-15 10:16:56'),
(5, 2, 5, '2025-08-08', '2025-08-22', 0, '2025-08-15', 'returned', '2025-08-15 10:16:56'),
(6, 4, 6, '2025-07-25', '2025-08-08', 0, '2025-08-07', 'returned', '2025-08-15 10:16:56'),
(7, 6, 7, '2025-08-03', '2025-08-17', 0, NULL, 'on_loan', '2025-08-15 10:16:56'),
(9, 9, 9, '2025-07-28', '2025-08-11', 0, '2025-08-10', 'returned', '2025-08-15 10:16:56'),
(10, 10, 10, '2025-07-30', '2025-08-13', 0, NULL, 'overdue', '2025-08-15 10:16:56'),
(11, 12, 11, '2025-08-06', '2025-08-20', 0, NULL, 'on_loan', '2025-08-15 10:16:56'),
(12, 14, 12, '2025-07-18', '2025-08-01', 0, '2025-07-30', 'returned', '2025-08-15 10:16:56'),
(13, 15, 13, '2025-08-04', '2025-08-18', 0, '2025-08-15', 'returned', '2025-08-15 10:16:56'),
(14, 16, 14, '2025-07-27', '2025-08-10', 0, NULL, 'overdue', '2025-08-15 10:16:56'),
(15, 17, 15, '2025-08-02', '2025-08-16', 0, '2025-08-15', 'returned', '2025-08-15 10:16:56'),
(16, 18, 16, '2025-07-19', '2025-08-02', 0, '2025-08-01', 'returned', '2025-08-15 10:16:56'),
(17, 19, 17, '2025-08-07', '2025-08-21', 0, NULL, 'on_loan', '2025-08-15 10:16:56'),
(18, 20, 18, '2025-07-29', '2025-08-12', 0, NULL, 'overdue', '2025-08-15 10:16:56'),
(19, 11, 19, '2025-08-05', '2025-08-19', 0, NULL, 'on_loan', '2025-08-15 10:16:56'),
(20, 13, 20, '2025-08-01', '2025-08-15', 0, '2025-08-15', 'returned', '2025-08-15 10:16:56'),
(21, 21, 3, '2025-08-15', '2025-08-29', 0, '2025-08-15', 'returned', '2025-08-15 10:45:08'),
(22, 12, 8, '2025-08-20', '2025-09-23', 0, '2025-08-15', 'returned', '2025-08-15 15:37:11'),
(23, 20, 22, '2025-08-16', '2025-08-30', 0, NULL, 'on_loan', '2025-08-16 07:11:10'),
(26, 8, 24, '2025-08-16', '2025-09-05', 0, NULL, 'on_loan', '2025-08-16 09:08:02'),
(30, 20, 22, '2025-08-21', '2025-09-04', 0, NULL, 'on_loan', '2025-08-21 18:32:54'),
(32, 16, 27, '2025-08-20', '2025-08-20', 20, '2025-08-22', 'returned', '2025-08-22 06:16:21'),
(33, 8, 5, '2025-07-15', '2025-08-12', 0, NULL, 'on_loan', '2025-08-22 09:21:11'),
(34, 9, 33, '2025-08-22', '2025-09-05', 0, NULL, 'on_loan', '2025-08-22 09:54:44');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `type` enum('subscription','overdue') NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `paid_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `user_id`, `amount`, `type`, `description`, `paid_at`) VALUES
(1, 27, 1000.00, 'subscription', 'Initial annual subscription fee, Ref: sjdincjf', '2025-08-22 06:00:51'),
(2, 27, 20.00, 'overdue', 'Overdue fee for loan #32, Ref: hjsdsds', '2025-08-22 08:18:48'),
(3, 32, 1000.00, 'subscription', 'Initial annual subscription fee, Ref: Bkash- fjrngrjg', '2025-08-22 09:10:21'),
(4, 33, 1000.00, 'subscription', 'Initial annual subscription fee, Ref: asd231', '2025-08-22 09:50:48'),
(6, 35, 1000.00, 'subscription', 'Initial annual subscription fee, Ref: asd', '2025-12-09 08:15:17');

-- --------------------------------------------------------

--
-- Table structure for table `pre_bookings`
--

CREATE TABLE `pre_bookings` (
  `id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `requested_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pre_bookings`
--

INSERT INTO `pre_bookings` (`id`, `book_id`, `user_id`, `status`, `requested_date`, `updated_at`, `notes`) VALUES
(2, 20, 22, '', '2025-08-16 06:10:21', '2025-08-21 18:32:54', NULL),
(4, 22, 21, '', '2025-08-16 08:38:29', '2025-08-16 08:39:24', NULL),
(5, 20, 25, '', '2025-08-20 19:21:56', '2025-08-20 19:57:01', NULL),
(11, 9, 33, '', '2025-08-22 09:53:13', '2025-08-22 09:54:44', NULL),
(13, 9, 33, 'pending', '2025-08-22 13:49:30', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('user','admin','librarian') DEFAULT 'user',
  `phone` varchar(50) DEFAULT NULL,
  `subscription_paid_until` date DEFAULT NULL,
  `subscription_fee` int(11) NOT NULL,
  `subscription_reference` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `phone`, `subscription_paid_until`, `subscription_fee`, `subscription_reference`, `created_at`) VALUES
(1, 'Alice Johnson', 'alice.johnson@example.com', NULL, 'user', '555-123-4567', NULL, 0, '', '2025-08-15 10:15:37'),
(2, 'Bob Smith', 'bob.smith@example.com', NULL, 'user', '555-234-5678', NULL, 0, '', '2025-08-15 10:15:37'),
(3, 'Carol Davis', 'carol.davis@example.com', NULL, 'user', '555-345-6789', NULL, 0, '', '2025-08-15 10:15:37'),
(4, 'David Brown', 'david.brown@example.com', NULL, 'user', '555-456-7890', NULL, 0, '', '2025-08-15 10:15:37'),
(5, 'Eva Wilson', 'eva.wilson@example.com', NULL, 'user', '555-567-8901', NULL, 0, '', '2025-08-15 10:15:37'),
(6, 'Frank Miller', 'frank.miller@example.com', NULL, 'user', '555-678-9012', NULL, 0, '', '2025-08-15 10:15:37'),
(7, 'Grace Taylor', 'grace.taylor@example.com', NULL, 'user', '555-789-0123', NULL, 0, '', '2025-08-15 10:15:37'),
(8, 'Henry Thomas', 'henry.thomas@example.com', NULL, 'user', '555-890-1234', NULL, 0, '', '2025-08-15 10:15:37'),
(9, 'Ivy Anderson', 'ivy.anderson@example.com', NULL, 'user', '555-901-2345', NULL, 0, '', '2025-08-15 10:15:37'),
(10, 'Jack Martinez', 'jack.martinez@example.com', NULL, 'user', '555-012-3456', NULL, 0, '', '2025-08-15 10:15:37'),
(11, 'Karen Moore', 'karen.moore@example.com', NULL, 'user', '555-111-2222', NULL, 0, '', '2025-08-15 10:15:37'),
(12, 'Leo Harris', 'leo.harris@example.com', NULL, 'user', '555-222-3333', NULL, 0, '', '2025-08-15 10:15:37'),
(13, 'Mia Clark', 'mia.clark@example.com', NULL, 'user', '555-333-4444', NULL, 0, '', '2025-08-15 10:15:37'),
(14, 'Noah Lewis', 'noah.lewis@example.com', NULL, 'user', '555-444-5555', NULL, 0, '', '2025-08-15 10:15:37'),
(15, 'Olivia Walker', 'olivia.walker@example.com', NULL, 'user', '555-555-6666', NULL, 0, '', '2025-08-15 10:15:37'),
(16, 'Paul Hall', 'paul.hall@example.com', NULL, 'user', '555-666-7777', NULL, 0, '', '2025-08-15 10:15:37'),
(17, 'Quinn Allen', 'quinn.allen@example.com', NULL, 'user', '555-777-8888', NULL, 0, '', '2025-08-15 10:15:37'),
(18, 'Ruby Young', 'ruby.young@example.com', NULL, 'user', '555-888-9999', NULL, 0, '', '2025-08-15 10:15:37'),
(19, 'Sam King', 'sam.king@example.com', NULL, 'user', '555-999-0000', NULL, 0, '', '2025-08-15 10:15:37'),
(20, 'Tina Scott', 'tina.scott@example.com', NULL, 'user', '555-000-1111', NULL, 0, '', '2025-08-15 10:15:37'),
(21, 'Fahim Munshi', 'test@library.com', '$2y$10$PZTf/eSaUd3CNsGPY2BqjecDVnPRv2VF8vyNXTjyM8o0LxFqXSQJ2', 'user', NULL, NULL, 0, '', '2025-08-15 18:53:10'),
(22, 'Admin', 'admin@library.com', '$2y$10$dP0FQFPCJiPa7SDMTneCaeC2Mk3ooFpQ9CHbuZdK8eHNMBnmxGDxm', 'admin', NULL, NULL, 0, '', '2025-08-15 19:13:43'),
(23, 'Sheikh Mujib', 'joybangla@gmail.com', '$2y$10$qDb7CWur1kkNF6F3yA4bVukb12AIwXIB.GzwVXWcKCB8N7NxQM3we', 'user', NULL, NULL, 0, '', '2025-08-16 08:55:58'),
(24, 'Nafiu Ahmed', 'kingnafiu@gmail.com', '$2y$10$Wk9Sv1ctr3/Cx.witC4gP.18SvanBJplmCq/Yf9K7W4sHTb/XWY4S', 'user', '019373737343', NULL, 0, '', '2025-08-16 09:01:46'),
(25, 'ibn soud', 'ibnasoud0210@gmail.com', '$2y$10$to1EG3vRlW2cSC/SDY/fwensZoyrOlO3y5bS1M2Y1R1URp28egBIm', 'user', '01957153596', NULL, 0, '', '2025-08-20 19:11:57'),
(26, 'Abdul Mannan', 'abdulmanna@gmail.com', '$2y$10$okarGLm2cC3VXzwPLoxM4et/aVp0PQKJfbE2nSdRvtNMiNPTFDB4S', 'user', '01947584395', NULL, 0, '', '2025-08-21 18:21:22'),
(27, 'Abdul Mannan', 'abdulmannan@gmail.com', '$2y$10$LnCRom8wB84fzlDjOAJl3.0/XDao1olcjWjAerVfxIM3KnGomvjq6', 'user', '01947584395', '2026-08-22', 1000, 'sjdincjf', '2025-08-22 06:00:51'),
(30, 'Abdul Mannan', 'mannan@gmail.com', '$2y$10$qNG4.zd/zs0DJhTCUpgIX.Zr9N/dojKK8WAdem/8yOeX4QRZ6F53m', 'librarian', '01947584395', '2035-08-22', 0, '', '2025-08-22 08:44:01'),
(31, 'fahim', 'librarianfahim@gmail.com', '$2y$10$PDXmN2b.6cWjtswEYoPKCesJxPseuM9M9BLyeLuU7wH7S8Ptk4cue', 'librarian', '01947584395', '2035-08-22', 0, '', '2025-08-22 08:56:35'),
(32, 'abdul kader', 'abdulkader@gmail.com', '$2y$10$bBVWydAE2fZhop.6DGZtEe1qQkpwgGQCxfyFD3SUUqvE5T7vDs8Ie', 'user', '01937379666', '2026-08-22', 1000, 'Bkash- fjrngrjg', '2025-08-22 09:10:21'),
(33, 'Areez', 'areez@gmail.com', '$2y$10$iMppYKLwqNlkdqmVLyCOr.32zIYMKP.mXDbj3M9z38RoIX0WX03.O', 'user', '01521437191', '2026-08-22', 1000, 'asd231', '2025-08-22 09:50:48'),
(35, 'Syed Yeasin Mahdi', 'mahdi@gmail.com', '$2y$10$8RXR12XzzBDYqdcnjzPbzO8PIdyECE1Ats7yy4V6/B.YzFaX/jUpS', 'user', '01576423069', '2026-12-09', 1000, 'asd', '2025-12-09 08:15:17'),
(36, 'Siam', 'siam@library.com', '$2y$10$u98q/TAhgvr293/dSWw2F.9oifdh4cqqmxyPbrrtHKe6I5s3zmlBe', 'librarian', '01576423069', '2035-12-09', 0, '', '2025-12-09 08:22:02');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `authors`
--
ALTER TABLE `authors`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `isbn` (`isbn`),
  ADD KEY `fk_books_author` (`author_id`);

--
-- Indexes for table `book_reviews`
--
ALTER TABLE `book_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_book_review` (`user_id`,`book_id`),
  ADD KEY `fk_reviews_user` (`user_id`),
  ADD KEY `fk_reviews_book` (`book_id`);

--
-- Indexes for table `extension_request`
--
ALTER TABLE `extension_request`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_extension_request_status` (`status`),
  ADD KEY `idx_extension_request_user` (`user_id`),
  ADD KEY `idx_extension_request_loan` (`loan_id`);

--
-- Indexes for table `loans`
--
ALTER TABLE `loans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_loans_book` (`book_id`),
  ADD KEY `fk_loans_user` (`user_id`),
  ADD KEY `idx_loans_status` (`status`),
  ADD KEY `idx_loans_due_date` (`due_date`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_payments_user` (`user_id`);

--
-- Indexes for table `pre_bookings`
--
ALTER TABLE `pre_bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_prebookings_book` (`book_id`),
  ADD KEY `idx_prebookings_status` (`status`),
  ADD KEY `idx_prebookings_user` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `authors`
--
ALTER TABLE `authors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `book_reviews`
--
ALTER TABLE `book_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `extension_request`
--
ALTER TABLE `extension_request`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `loans`
--
ALTER TABLE `loans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pre_bookings`
--
ALTER TABLE `pre_bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `books`
--
ALTER TABLE `books`
  ADD CONSTRAINT `fk_books_author` FOREIGN KEY (`author_id`) REFERENCES `authors` (`id`);

--
-- Constraints for table `book_reviews`
--
ALTER TABLE `book_reviews`
  ADD CONSTRAINT `fk_reviews_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`),
  ADD CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `extension_request`
--
ALTER TABLE `extension_request`
  ADD CONSTRAINT `extension_request_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `extension_request_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `loans`
--
ALTER TABLE `loans`
  ADD CONSTRAINT `fk_loans_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`),
  ADD CONSTRAINT `fk_loans_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pre_bookings`
--
ALTER TABLE `pre_bookings`
  ADD CONSTRAINT `fk_prebookings_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`),
  ADD CONSTRAINT `fk_prebookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
