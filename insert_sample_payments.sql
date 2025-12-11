USE school_db;

-- Insert sample payment data for cashier module demonstration
INSERT INTO payments (student_id, amount, payment_type, reference_no, payment_date, cashier_id, notes) VALUES
(1, 5000.00, 'Tuition Fee', 'OR-2025-001', CURDATE(), 3, 'Full payment for semester'),
(2, 3500.00, 'Tuition Fee', 'OR-2025-002', CURDATE(), 3, 'Partial payment'),
(3, 1200.00, 'Laboratory Fee', 'OR-2025-003', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 3, 'Lab equipment fee'),
(4, 2500.00, 'Miscellaneous Fee', 'OR-2025-004', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 3, 'School activities'),
(5, 4000.00, 'Tuition Fee', 'OR-2025-005', DATE_SUB(CURDATE(), INTERVAL 2 DAY), 3, 'Tuition payment'),
(6, 800.00, 'Library Fee', 'OR-2025-006', DATE_SUB(CURDATE(), INTERVAL 2 DAY), 3, 'Library card renewal'),
(7, 3000.00, 'Tuition Fee', 'OR-2025-007', DATE_SUB(CURDATE(), INTERVAL 3 DAY), 3, 'Monthly installment'),
(8, 1500.00, 'Laboratory Fee', 'OR-2025-008', DATE_SUB(CURDATE(), INTERVAL 4 DAY), 3, 'Computer lab fee'),
(9, 2000.00, 'Miscellaneous Fee', 'OR-2025-009', DATE_SUB(CURDATE(), INTERVAL 5 DAY), 3, 'Student activities'),
(10, 3500.00, 'Tuition Fee', 'OR-2025-010', DATE_SUB(CURDATE(), INTERVAL 6 DAY), 3, 'Tuition payment'),
(1, 1000.00, 'Other Fees', 'OR-2025-011', DATE_SUB(CURDATE(), INTERVAL 6 DAY), 3, 'ID card replacement'),
(2, 2200.00, 'Laboratory Fee', 'OR-2025-012', DATE_SUB(CURDATE(), INTERVAL 7 DAY), 3, 'Science lab materials'),
(4, 3800.00, 'Tuition Fee', 'OR-2025-013', DATE_SUB(CURDATE(), INTERVAL 10 DAY), 3, 'Previous month payment'),
(5, 1500.00, 'Miscellaneous Fee', 'OR-2025-014', DATE_SUB(CURDATE(), INTERVAL 15 DAY), 3, 'Field trip fee'),
(6, 4500.00, 'Tuition Fee', 'OR-2025-015', DATE_SUB(CURDATE(), INTERVAL 20 DAY), 3, 'Full semester payment');
