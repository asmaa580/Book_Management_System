USE Bookstore;

CREATE TABLE Customer_Orders(
    order_id int PRIMARY KEY AUTO_INCREMENT, 
    user_id int NOT null, 
    order_date DATETIME DEFAULT CURRENT_TIMESTAMP, 
    total_amount DECIMAL(10,2) NOT NULL CHECK (total_amount>0),
    FOREIGN KEY (user_id) REFERENCES Users (user_id)
);

CREATE TABLE Order_Items(
    order_id int NOT null, 
    ISBN VARCHAR(20) NOT null, 
    quantity int not null CHECK (quantity>0), 
    unit_price DECIMAL(10,2) NOT NULL CHECK (unit_price>0),
    PRIMARY KEY (order_id,ISBN),
    FOREIGN KEY (order_id) REFERENCES Customer_Orders (order_id),
    FOREIGN KEY (ISBN) REFERENCES Books(ISBN)
);

CREATE TABLE Payments(
    payment_id int PRIMARY KEY AUTO_INCREMENT, 
    order_id int NOT NULL UNIQUE, 
    payment_status VARCHAR(20) NOT NULL, 
    transaction_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    card_last_four CHAR(4) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES Customer_Orders(order_id) 
);