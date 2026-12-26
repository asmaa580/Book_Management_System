CREATE DATABASE Bookstore;
CREATE TABLE Publishers(
    publisher_id int PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    address VARCHAR(270) NOT NULL,
    telephone_number VARCHAR(20) NOT NULL
);

CREATE TABLE Authors(
    author_id int PRIMARY KEY AUTO_INCREMENT,
    author_name VARCHAR(150) NOT NULL
);

CREATE TABLE Books(
    ISBN VARCHAR(20) PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    publication_year int NOT NULL CHECK (publication_year > 0),
    selling_price DECIMAL(10,2) NOT NULL CHECK (selling_price > 0),
    stock_quantity int NOT NULL  CHECK (stock_quantity >= 0),
    min_stock_threshold int NOT NULL CHECK (min_stock_threshold >= 0),
    category VARCHAR(20) NOT NULL CHECK(category IN ('Science','Art','Religion','History','Geography')),
    publisher_id int NOT NULL,
    FOREIGN KEY (publisher_id) REFERENCES Publishers(publisher_id) 
);

CREATE TABLE Book_Authors(
    ISBN VARCHAR(20),
    author_id int,
    PRIMARY KEY (ISBN,author_id),
    FOREIGN KEY (ISBN) REFERENCES Books(ISBN),
    FOREIGN KEY (author_id) REFERENCES Authors(author_id)
);

CREATE TABLE Users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    shipping_address VARCHAR(300),
    role VARCHAR(20) NOT NULL DEFAULT 'customer'
);

CREATE TABLE Carts (
    cart_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(user_id)
);

CREATE TABLE Cart_Items (
    cart_id INT NOT NULL,
    ISBN VARCHAR(20) NOT NULL,
    quantity INT NOT NULL CHECK (quantity > 0),
    PRIMARY KEY (cart_id, ISBN),
    FOREIGN KEY (cart_id) REFERENCES Carts(cart_id),
    FOREIGN KEY (ISBN) REFERENCES Books(ISBN)
);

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

CREATE TABLE Publisher_Orders (
    publisher_order_id INT AUTO_INCREMENT PRIMARY KEY,
    publisher_id INT NOT NULL,
    ISBN VARCHAR(20) NOT NULL,
    quantity INT NOT NULL CHECK (quantity > 0),
    status VARCHAR(20) NOT NULL DEFAULT 'Pending'
        CHECK (status IN ('Pending', 'Confirmed', 'Cancelled')),
    order_date DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (publisher_id) REFERENCES Publishers(publisher_id),
    FOREIGN KEY (ISBN) REFERENCES Books(ISBN)
);