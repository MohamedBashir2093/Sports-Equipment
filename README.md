# Sports Management System

A web-based application for managing sports equipment borrowing and returning transactions. Built with PHP, MySQL, HTML, CSS, and JavaScript.

## Features

- **Equipment Management**: Add, edit, delete, and view sports equipment inventory
- **Borrower Management**: Register and manage borrowers
- **Transaction Tracking**: Record borrowing and returning of equipment
- **User Authentication**: Secure login/logout system
- **Dashboard**: Overview of system status and recent activities

## Requirements

- PHP 7.0 or higher
- MySQL 5.6 or higher
- Web server (Apache recommended, e.g., XAMPP)

## Installation

1. **Clone or Download**: Place the project files in your web server's document root (e.g., `htdocs/sports_management` for XAMPP).

2. **Database Setup**:
   - Create a MySQL database
   - Import the `database.sql` file to set up tables and initial data

3. **Configuration**:
   - Update database connection settings in `includes/db.php` if necessary
   - Ensure the web server has write permissions for necessary directories

4. **Access the Application**:
   - Open your browser and navigate to `http://localhost/sports_management`
   - Log in with default credentials (if set) or register a new user

## Usage

- **Login**: Use the login page to access the system
- **Dashboard**: View summary and navigate to different sections
- **Equipment**: Manage equipment inventory
- **Borrowers**: Add and manage borrower information
- **Transactions**: Handle borrowing and returning processes

## File Structure

- `borrowers/`: Borrower management pages
- `equipment/`: Equipment management pages
- `transactions/`: Transaction handling pages
- `includes/`: Common includes (authentication, database, header/footer)
- `css/`: Stylesheets
- `js/`: JavaScript files
- `database.sql`: Database schema and initial data

## Contributing

Feel free to submit issues and pull requests for improvements.

## License

This project is open-source. 