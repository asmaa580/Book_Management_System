
USE Bookstore;

-- =========================
-- 1. PUBLISHERS
-- =========================

INSERT INTO Publishers (name, address, telephone_number)
VALUES
('Nile Publications', 'Alexandria, Egypt', '01012345678'),
('Knowledge House', 'Cairo, Egypt', '01123456789');

SET @pub1 = (
    SELECT publisher_id FROM Publishers
    WHERE name = 'Nile Publications'
    LIMIT 1
);

SET @pub2 = (
    SELECT publisher_id FROM Publishers
    WHERE name = 'Knowledge House'
    LIMIT 1
);


-- =========================
-- 2. AUTHORS
-- =========================

INSERT INTO Authors (author_name)
VALUES
('Ahmed Hassan'),
('Sara Mohamed'),
('Omar Ali'),
('Mona Ibrahim'),
('Youssef Khaled'),
('Laila Samir');

SET @a1 = (SELECT author_id FROM Authors WHERE author_name = 'Ahmed Hassan' LIMIT 1);
SET @a2 = (SELECT author_id FROM Authors WHERE author_name = 'Sara Mohamed' LIMIT 1);
SET @a3 = (SELECT author_id FROM Authors WHERE author_name = 'Omar Ali' LIMIT 1);
SET @a4 = (SELECT author_id FROM Authors WHERE author_name = 'Mona Ibrahim' LIMIT 1);
SET @a5 = (SELECT author_id FROM Authors WHERE author_name = 'Youssef Khaled' LIMIT 1);
SET @a6 = (SELECT author_id FROM Authors WHERE author_name = 'Laila Samir' LIMIT 1);


-- =========================
-- 3. BOOKS
-- =========================

INSERT INTO Books
(ISBN, title, publication_year, selling_price,
 stock_quantity, min_stock_threshold, category, publisher_id)
VALUES
('9780000000001', 'Introduction to Physics', 2022, 150.00, 30, 5, 'Science', @pub1),
('9780000000002', 'Advanced Mathematics', 2023, 200.00, 25, 5, 'Science', @pub1),
('9780000000003', 'Computer Science Basics', 2024, 250.00, 40, 10, 'Science', @pub2),
('9780000000004', 'Modern Art', 2021, 120.00, 20, 5, 'Art', @pub2),
('9780000000005', 'Drawing Techniques', 2022, 100.00, 15, 5, 'Art', @pub1),
('9780000000006', 'World History', 2020, 180.00, 35, 10, 'History', @pub2);


-- =========================
-- 4. BOOK AUTHORS
-- =========================

INSERT INTO Book_Authors (ISBN, author_id)
VALUES
('9780000000001', @a1),
('9780000000002', @a2),
('9780000000003', @a3),
('9780000000004', @a4),
('9780000000005', @a5),
('9780000000006', @a6);
