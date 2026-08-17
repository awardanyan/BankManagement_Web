-- Database: bank_db
CREATE DATABASE IF NOT EXISTS bank_db;
USE bank_db;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    passport_series VARCHAR(50) NOT NULL,
    phone_number VARCHAR(50) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Accounts / Products table (Unified)
CREATE TABLE IF NOT EXISTS accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    account_number VARCHAR(20) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    balance DECIMAL(15, 2) DEFAULT 0.00, -- Current dynamic balance
    principal_amount DECIMAL(15, 2) DEFAULT 0.00, -- Original loan or deposit amount
    type ENUM('Current', 'Savings', 'Loan', 'Card') DEFAULT 'Current',
    interest_rate DECIMAL(5, 2) DEFAULT 0.00, 
    duration_months INT DEFAULT 0,
    monthly_payment DECIMAL(15, 2) DEFAULT 0.00,
    status ENUM('Active', 'Pending', 'Closed') DEFAULT 'Active',
    expiry_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Transactions table
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_account_id INT,
    receiver_account_number VARCHAR(20) NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    purpose VARCHAR(255),
    transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_account_id) REFERENCES accounts(id)
);

-- Offers table
CREATE TABLE IF NOT EXISTS offers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    type ENUM('Deposit', 'Loan', 'Card') NOT NULL,
    rate_info VARCHAR(100) NOT NULL,
    icon VARCHAR(50) DEFAULT '💰'
);

-- Seed data for basic offers
INSERT INTO offers (title, description, type, rate_info, icon) VALUES 
('Ժամկետային Ավանդ', 'Ապահովեք Ձեր ապագան բարձր տոկոսադրույքով։', 'Deposit', 'Տարեկան 9.5%', '🏦'),
('Արագ Սպառողական Վարկ', 'Գումար վայրկյանների ընթացքում։', 'Loan', 'Տարեկան 14.5%', '⚡'),
('Հիփոթեքային Վարկ', 'Ձեր երազանքի տունը։', 'Loan', 'Տարեկան 8.2%', '🏠'),
('Elite Credit Card', 'Cashback 5% բոլոր գնումներից։', 'Card', '0% առաջին 3 ամիսը', '💳');
