-- SQL Upgrade Script for Meeting Feature
-- Kumpul-Tugas v3.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

-- 1. Create the new `meetings` table
-- This table will store the details for each class meeting.
CREATE TABLE `meetings` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `class_id` INT(11) NOT NULL,
  `meeting_number` INT(3) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Add `meeting_id` to the `materials` table
-- This will link each material to a specific meeting.
-- The column is nullable to support materials not tied to a meeting.
ALTER TABLE `materials`
ADD COLUMN `meeting_id` INT(11) DEFAULT NULL AFTER `class_id`,
ADD CONSTRAINT `fk_material_meeting` FOREIGN KEY (`meeting_id`) REFERENCES `meetings`(`id`) ON DELETE SET NULL;

-- 3. Add `meeting_id` to the `assignments` table
-- This will link each assignment to a specific meeting.
-- The column is nullable to support assignments not tied to a meeting.
ALTER TABLE `assignments`
ADD COLUMN `meeting_id` INT(11) DEFAULT NULL AFTER `class_id`,
ADD CONSTRAINT `fk_assignment_meeting` FOREIGN KEY (`meeting_id`) REFERENCES `meetings`(`id`) ON DELETE SET NULL;

COMMIT;

-- Instructions for user:
-- 1. Take a backup of your current database.
-- 2. Import this SQL file into your `kumpul_tugas_db` database.
-- 3. This will add the necessary tables and columns for the "Meetings" feature.
-- 4. The application code will now be updated to use this new structure.
