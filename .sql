CREATE DATABASE simple_crud;
USE simple_crud;

CREATE TABLE clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- insert default admin (password is 12345 hashed with PASSWORD_DEFAULT)
INSERT INTO users (username, password) 
VALUES ('admin', '$2y$10$lxYc0.1A/VOCz1ilPdysNOUDL0H0mKed1u2OoB7VAc4nO89B1SOkm');
