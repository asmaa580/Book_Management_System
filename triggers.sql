DELIMITER $$

-- prevent negative stock
CREATE TRIGGER prevent_negative_stock_update
BEFORE UPDATE ON Books
FOR EACH ROW
BEGIN
    IF NEW.stock_quantity < 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Stock quantity cannot be negative';
    END IF;
END$$

-- auto order
CREATE TRIGGER auto_order_after_stock_update
AFTER UPDATE ON Books
FOR EACH ROW
BEGIN
    IF OLD.stock_quantity >= OLD.min_stock_threshold
       AND NEW.stock_quantity < NEW.min_stock_threshold THEN

        INSERT INTO Publisher_Orders (publisher_id, ISBN, quantity, status)
        VALUES (NEW.publisher_id, NEW.ISBN, 50, 'Pending'); -- 50 is the constant order qty

    END IF;
END$$

-- increase stock when order is confirmed
CREATE TRIGGER add_stock_after_order_confirmation
AFTER UPDATE ON Publisher_Orders
FOR EACH ROW
BEGIN
    IF OLD.status = 'Pending'
       AND NEW.status = 'Confirmed' THEN

        UPDATE Books
        SET stock_quantity = stock_quantity + NEW.quantity
        WHERE ISBN = NEW.ISBN;

    END IF;
END$$

DELIMITER ;
