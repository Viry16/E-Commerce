# Lapak Kita - Online Marketplace

Lapak Kita is an online marketplace application that provides a platform for buying and selling various products.

## Features

- User authentication and profile management
- Product browsing and filtering
- Shopping cart functionality
- Order management
- User addresses and payment methods
- Wishlist
- User reviews

## Installation

Follow these steps to set up the application:

### Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache, Nginx, etc.)
- Composer (optional, for dependencies)

### Setup

1. **Clone the repository**

```bash
git clone https://github.com/yourusername/Lapak-Kita.git
cd Lapak-Kita
```

2. **Set up the database**

Create a database in MySQL and import the database schema:

```bash
mysql -u username -p < new lapakkita
```

Or you can use phpMyAdmin to import the `install_db.sql` file.

3. **Configure the database connection**

Open `includes/database.php` and modify the database credentials if needed:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root'); // Replace with your actual database username
define('DB_PASS', '');     // Replace with your actual database password
define('DB_NAME', 'lapakkita');
```

4. **Start your web server**

If you're using XAMPP, place the project folder in the `htdocs` directory and start Apache and MySQL.

5. **Access the application**

Open your browser and navigate to:

```
http://localhost/Lapak-Kita/
```

## Troubleshooting

### Database Connection Issues

If you encounter database connection issues, make sure:
- MySQL server is running
- Database credentials in `includes/database.php` are correct
- The database `lapakkita` exists

### Missing Tables

If you encounter errors about missing tables, make sure you've properly imported the database schema using `install_db.sql`.

### File Upload Issues

Make sure the `img/avatars/` directory exists and has the proper write permissions.

## Directory Structure

- `/css` - Style sheets
- `/js` - JavaScript files
- `/img` - Images and media files
- `/includes` - PHP includes and helper functions
- `/vendor` - Third-party libraries (if using Composer)

## Contributing

If you'd like to contribute to this project, please fork the repository and create a pull request.

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Acknowledgments

- Bootstrap for the UI framework
- Font Awesome for icons
- jQuery for JavaScript simplicity 