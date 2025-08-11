# Client Profile Manager

A minimal, lightweight web application for managing client profiles and tasks. Designed for small teams working with client data that includes personal information, identification details, and business information.

## Features

- **Client Profile Management**: Complete client information including personal details, multiple ID types (Driver Licence, Passport, Medicare), and business information
- **Task Management**: Assign tasks to team members with status tracking
- **User Authentication**: Secure email/password login system
- **Minimal Resource Usage**: Designed for efficiency and low server resource consumption
- **Search & Filter**: Quick search across client profiles and task filtering

## Requirements

- PHP 8.1 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx) with PHP support
- Modern web browser

## Installation

### 1. Upload Files

Upload all files to your web server directory (e.g., `public_html/profile_manager/`)

### 2. Database Configuration

Edit `includes/config.php` and update the database settings:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_database_name');
define('DB_USER', 'your_db_username');
define('DB_PASS', 'your_db_password');
```

### 3. Run Installation

Visit `your-domain.com/profile_manager/install/setup.php` in your web browser and follow the installation wizard to:

- Create the database tables
- Set up admin user account
- Optionally create a second user account

### 4. Security

After installation:
- Delete the `install` folder for security
- Ensure your database credentials are secure
- Consider enabling HTTPS for production use

## Usage

### Login

Navigate to `your-domain.com/profile_manager/` and login with the credentials you created during installation.

### Managing Clients

1. **Add New Client**: Click "New Client" from the navigation menu
2. **View/Edit Client**: Click "View" or "Edit" from the client list
3. **Search Clients**: Use the search box on the dashboard

### Managing Tasks

1. **Create Task**: Go to Tasks > Add New Task
2. **Assign Tasks**: Select client and user when creating tasks
3. **Track Progress**: Update task status (Pending, In Progress, Completed, Blocked)
4. **Filter Tasks**: Filter by status, assigned user, or client

### Client Profile Fields

**Personal Information:**
- Full Name (required)
- Date of Birth (required) 
- Current Address (required)
- Previous Addresses (optional)
- Mobile Number (required)
- eSim Location (required)
- Primary Email (required)

**Identification:**
- Primary ID Type (required): Driver Licence or Passport
- Secondary/Tertiary ID Types (optional): Driver Licence, Passport, Medicare, or None
- Driver Licence: State, Number, Expiry, Card Number
- Passport: Number, Issue Date, Expiry Date, Place of Birth
- Medicare: Number, INR, Name on Card, Expiry Date

**Business Information:**
- ABN Type (required): Company or Sole Prop
- ABN Number (required)
- ABN Name (required)
- GST Registration (required): Yes or No
- Registered Address (required)
- Principal Place of Business (required)
- Industry (optional)
- Registered Domain Name (optional)
- Domain Email (optional)
- MYOB Status (required): Not Started, Applied, Bank Statement sent, Client ID complete, Live

## File Structure

```
profile_manager/
├── includes/
│   ├── config.php          # Database and app configuration
│   ├── auth.php           # Authentication functions
│   ├── database.php       # Database connection and methods
│   └── functions.php      # Utility functions
├── css/
│   └── style.css          # Application styles
├── js/
│   └── app.js             # JavaScript functionality
├── install/
│   └── setup.php          # Installation script
├── index.php              # Login page
├── dashboard.php          # Main dashboard
├── profile.php            # Client profile management
├── tasks.php              # Task management
├── logout.php             # Logout handler
└── README.md              # This file
```

## Security Features

- Password hashing using PHP's `password_hash()` function
- SQL injection protection using prepared statements
- Session management with timeout
- Input sanitization and validation
- CSRF protection through session validation

## Customization

The application is designed to be easily customizable:

- **Styling**: Edit `css/style.css` to modify the appearance
- **Fields**: Add new database fields and form elements as needed
- **Validation**: Extend validation rules in the respective PHP files
- **Dropdown Options**: Modify options in `includes/functions.php`

## Browser Compatibility

- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+

## Support

This is a custom application built for specific client management needs. For modifications or support, refer to the source code comments and structure.

## License

Custom application - all rights reserved.