# Book_Management_System

# Online Bookstore Management System

## Project Description
The Online Bookstore Management System is a database project developed for the Database Systems course. It provides a platform for managing books, publishers, stock, orders, sales, and customer accounts.

The system supports two types of users:
- **Admin:** Manages books, stock, publisher orders, and system reports.
- **Customer:** Can create an account, search for books, manage a shopping cart, place orders, and view purchase history.

## Features

### 1. Admin Features
- Add new books with their information and stock threshold.
- Search for and update existing books.
- Update book quantities while maintaining stock integrity.
- Automatically generate publisher orders when stock falls below the specified threshold.
- Confirm publisher orders and automatically update book quantities.
- Generate system reports:
  - Total sales within a specific time period.
  - Top 5 customers during the last 3 months.
  - Top 3 selling books in a specific category.
  - Number of publisher orders for a specific book.
  - Pending publisher orders.

### 2. Customer Features
- Create a new customer account.
- Log in and log out.
- Edit personal information and password.
- Search for books by ISBN, title, category, author, or publisher.
- Add books to the shopping cart.
- View cart items and their prices.
- Remove books from the shopping cart.
- Check out using credit card information.
- View previous orders and purchase details.

## Technologies Used
- **Frontend:** HTML, CSS
- **Backend:** PHP
- **Database:** MySQL
- **Database Management:** phpMyAdmin
- **Local Server:** XAMPP

## Database
The system uses a MySQL relational database to store and manage information about:
- Books
- Authors
- Publishers
- Users
- Shopping carts
- Cart items
- Publisher orders
- Customer orders
- Sales transactions

Database integrity is maintained using constraints, foreign keys, and triggers.