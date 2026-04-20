# Smart Church Finance - Setup Guide

This guide will help you get the system up and running on your local machine.

## Prerequisites
- **Web Server**: Apache or Nginx (XAMPP/WAMP/Laragon recommended).
- **PHP**: 7.4 or higher.
- **MySQL/MariaDB**: 5.7 or higher.

## Installation Steps

### 1. Database Setup
1. Open your database management tool (e.g., **phpMyAdmin**).
2. Create a new database named `church_finance`.
3. Import the SQL file located at: `database/install.sql`.
   - This will create all necessary tables and some default data.

### 2. Configuration
1. Locate the `.env.example` file in the root directory.
2. Rename it to `.env`.
3. Open `.env` and update the database credentials to match your local setup:
   ```env
   DB_HOST=localhost
   DB_NAME=church_finance
   DB_USER=root
   DB_PASS=your_password
   ```

### 3. Default Login Credentials
You can log in using the following accounts:

| Role  | Email              | Password    |
|-------|--------------------|-------------|
| Admin | admin@church.com   | password123 |
| Staff | staff@church.com   | password123 |
| Member| member@gmail.com   | password123 |

## Troubleshooting
- **Connection Errors**: Check your `.env` file for correct credentials and ensure MySQL is running.
- **Missing Images**: Ensure the `uploads/` folder is present and has write permissions.

## Features Included
- Dashboard with real-time statistics.
- Collection encoding wizard (Cash & Online).
- Member management.
- Financial reports & exports.
- Dark mode / Light mode support.
