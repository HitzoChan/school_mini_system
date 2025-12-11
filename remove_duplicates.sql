-- Step-by-step fix for duplicate classes
USE school_db;

-- Step 1: View all duplicates with their IDs
SELECT class_name, teacher_id, id, created_at
FROM classes
WHERE (class_name, teacher_id) IN (
    SELECT class_name, teacher_id
    FROM classes
    GROUP BY class_name, teacher_id
    HAVING COUNT(*) > 1
)
ORDER BY class_name, teacher_id, id;

-- Step 2: If any students are assigned to the duplicate class IDs,
-- move them to the class with the lowest ID
UPDATE students s
INNER JOIN classes c1 ON s.class_id = c1.id
INNER JOIN classes c2 ON c1.class_name = c2.class_name 
    AND c1.teacher_id = c2.teacher_id 
    AND c2.id < c1.id
SET s.class_id = c2.id
WHERE c1.id > c2.id;

-- Step 3: Delete duplicate classes (keeps the one with lowest ID)
DELETE c1 FROM classes c1
INNER JOIN classes c2
WHERE c1.class_name = c2.class_name
  AND c1.teacher_id = c2.teacher_id
  AND c1.id > c2.id;

-- Step 4: Now add the unique constraint
ALTER TABLE classes
ADD UNIQUE KEY unique_class_per_teacher (class_name, teacher_id);

-- Step 5: Verify - this should return empty
SELECT class_name, teacher_id, COUNT(*) as count
FROM classes
GROUP BY class_name, teacher_id
HAVING count > 1;
