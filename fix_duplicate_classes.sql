-- Fix duplicate classes
USE school_db;

-- Step 1: Check for duplicates (run this first to see what will be removed)
SELECT class_name, teacher_id, COUNT(*) as count, GROUP_CONCAT(id) as ids
FROM classes
GROUP BY class_name, teacher_id
HAVING count > 1;

-- Step 2: Remove duplicate entries (keeps the one with the lowest ID)
-- Before running this, make sure to backup or check which students belong to which class
-- DELETE c1 FROM classes c1
-- INNER JOIN classes c2
-- WHERE c1.class_name = c2.class_name
--   AND c1.teacher_id = c2.teacher_id
--   AND c1.id > c2.id;

-- Step 3: Add unique constraint to prevent future duplicates
ALTER TABLE classes
ADD UNIQUE KEY unique_class_per_teacher (class_name, teacher_id);
