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