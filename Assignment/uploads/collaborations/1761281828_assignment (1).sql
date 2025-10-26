-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 23, 2025 at 11:59 PM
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
-- Database: `assignment`
--

-- --------------------------------------------------------

--
-- Table structure for table `goals`
--

CREATE TABLE `goals` (
  `goal_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `description` text NOT NULL,
  `type` enum('short','long') NOT NULL,
  `due_date` date NOT NULL,
  `due_time` time NOT NULL,
  `reminder_days` int(11) DEFAULT 1,
  `related_task` int(11) DEFAULT NULL,
  `related_project` int(11) DEFAULT NULL,
  `status` enum('pending','completed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `goals`
--

INSERT INTO `goals` (`goal_id`, `user_id`, `description`, `type`, `due_date`, `due_time`, `reminder_days`, `related_task`, `related_project`, `status`, `created_at`) VALUES
(1, 16, 'complete all projects', 'short', '2025-10-23', '01:30:00', 2, 1, 7, 'completed', '2025-10-23 17:31:44'),
(3, 16, 'whatahwh', 'long', '2025-10-10', '13:00:00', 1, NULL, 6, 'pending', '2025-10-23 17:58:01'),
(4, 16, 'new goal', 'short', '2025-10-17', '02:50:00', 1, NULL, NULL, 'completed', '2025-10-23 18:47:14'),
(5, 16, 'test remind', 'short', '2025-10-02', '05:51:00', 1, NULL, NULL, 'completed', '2025-10-23 18:51:32'),
(6, 16, 'testetst', 'short', '2025-10-23', '02:58:00', 1, NULL, NULL, 'completed', '2025-10-23 18:54:53'),
(7, 16, 'sound tectonic plates', 'short', '2025-10-21', '03:23:00', 1, NULL, NULL, 'completed', '2025-10-23 19:21:11');

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `project_name` varchar(255) NOT NULL,
  `deadline` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `projects`
--

INSERT INTO `projects` (`id`, `user_id`, `project_name`, `deadline`) VALUES
(1, 1, 'ds', '2025-09-10'),
(2, 1, 'www', '2025-09-10'),
(3, 1, 'new by u', '2025-09-04'),
(4, 1, 'new test', '2025-09-10'),
(5, 1, 'is user id correct?', '2025-10-08'),
(6, 16, 'test2', '2025-10-15'),
(7, 16, 'efff', '2025-10-07'),
(8, 16, 'new ', '0000-00-00'),
(9, 15, 'new pro', '2025-10-14');

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `task_id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `task_name` varchar(255) NOT NULL,
  `deadline` date DEFAULT NULL,
  `done` tinyint(1) NOT NULL DEFAULT 0,
  `pinned` tinyint(1) NOT NULL DEFAULT 0,
  `time_spent` int(11) NOT NULL DEFAULT 0,
  `position` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` varchar(255) DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tasks`
--

INSERT INTO `tasks` (`task_id`, `project_id`, `task_name`, `deadline`, `done`, `pinned`, `time_spent`, `position`, `created_at`, `updated_at`, `status`) VALUES
(1, 6, 'huh', '2025-10-09', 0, 0, 13, NULL, '2025-10-02 10:33:44', '2025-10-23 21:55:27', 'pending'),
(2, 9, 'newnew', '2025-10-21', 0, 0, 0, NULL, '2025-10-23 15:38:41', '2025-10-23 15:38:41', 'pending'),
(10, 9, 'huh', '2025-10-14', 0, 0, 6, NULL, '2025-10-23 16:45:00', '2025-10-23 17:01:03', 'pending'),
(11, 6, 'new', '2025-10-15', 0, 0, 0, NULL, '2025-10-23 20:44:30', '2025-10-23 21:56:26', 'pending');

-- --------------------------------------------------------

--
-- Table structure for table `task_collaborators`
--

CREATE TABLE `task_collaborators` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `shared_by` int(11) NOT NULL,
  `permission` enum('view','edit') DEFAULT 'edit',
  `shared_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','accepted','completed') DEFAULT 'pending',
  `files_submitted` varchar(255) DEFAULT NULL,
  `time_spent` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `task_collaborators`
--

INSERT INTO `task_collaborators` (`id`, `task_id`, `user_id`, `shared_by`, `permission`, `shared_at`, `status`, `files_submitted`, `time_spent`) VALUES
(5, 1, 15, 16, 'edit', '2025-10-23 20:04:56', 'pending', NULL, 5),
(6, 1, 17, 16, 'edit', '2025-10-23 20:54:46', 'pending', NULL, 0),
(7, 11, 15, 16, 'edit', '2025-10-23 21:17:34', 'pending', NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `task_comments`
--

CREATE TABLE `task_comments` (
  `comment_id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `collaborator_id` int(11) DEFAULT NULL,
  `comment_text` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `profile_img` varchar(255) DEFAULT 'https://cdn-icons-png.flaticon.com/512/847/847969.png'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `profile_img`) VALUES
(10, 'a', 'a', 'admin', NULL),
(15, 'wassup', 'u', 'user', 'uploads/1759206090_VERNIAS_FACE.webp'),
(16, 'u', 'u', 'user', 'uploads/1759196041_photo_2024-06-10_23-09-47.jpg'),
(17, 'hihh', 'hhih', 'user', 'https://cdn-icons-png.flaticon.com/512/847/847969.png');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `goals`
--
ALTER TABLE `goals`
  ADD PRIMARY KEY (`goal_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `related_task` (`related_task`),
  ADD KEY `related_project` (`related_project`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`task_id`),
  ADD KEY `idx_tasks_project` (`project_id`);

--
-- Indexes for table `task_collaborators`
--
ALTER TABLE `task_collaborators`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_task` (`task_id`),
  ADD KEY `fk_user` (`user_id`);

--
-- Indexes for table `task_comments`
--
ALTER TABLE `task_comments`
  ADD PRIMARY KEY (`comment_id`),
  ADD KEY `task_id` (`task_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `goals`
--
ALTER TABLE `goals`
  MODIFY `goal_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `task_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `task_collaborators`
--
ALTER TABLE `task_collaborators`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `task_comments`
--
ALTER TABLE `task_comments`
  MODIFY `comment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `goals`
--
ALTER TABLE `goals`
  ADD CONSTRAINT `goals_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `goals_ibfk_2` FOREIGN KEY (`related_task`) REFERENCES `tasks` (`task_id`),
  ADD CONSTRAINT `goals_ibfk_3` FOREIGN KEY (`related_project`) REFERENCES `projects` (`id`);

--
-- Constraints for table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `fk_tasks_projects` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `task_collaborators`
--
ALTER TABLE `task_collaborators`
  ADD CONSTRAINT `fk_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`task_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `task_comments`
--
ALTER TABLE `task_comments`
  ADD CONSTRAINT `task_comments_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`task_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `task_comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
