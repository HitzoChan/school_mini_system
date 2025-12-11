-- Add account approval system
USE school_db;

-- Add status column to users table for pending/approved/rejected accounts
ALTER TABLE users
ADD COLUMN status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending' AFTER role;

-- Update existing users to approved status
UPDATE users SET status = 'approved';

-- Create index for faster queries
ALTER TABLE users ADD INDEX idx_status (status);
