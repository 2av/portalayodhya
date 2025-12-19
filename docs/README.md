# Ayodhya Kashi Yatra

A comprehensive PHP-based Driver, Referral, Trip, and Commission Management System that supports multi-role users and transparent commission tracking.

## Features

### 🚗 Driver Management
- Driver registration with vehicle details
- Trip assignment and completion tracking
- Fare entry and approval workflow
- Earnings tracking (trip earnings + referral commissions)

### 👥 Universal Referral System
- **Anyone can refer drivers** - drivers and non-drivers alike
- Each driver linked to one referrer
- Automatic commission calculation on completed trips
- Referral commission: 2% of trip fare

### 🗺️ Trip Management
- Admin assigns trips to drivers
- Trip lifecycle: Assigned → In Progress → Completed → Approved
- Fare approval system with audit trail

### 💰 Commission System
- **Admin Commission**: 8% of fare (2% referral commission is deducted from admin's 10%)
- **Referral Commission**: 2% of fare
- **Driver Payout**: Remaining amount (90%)
- Automatic calculation upon fare approval
- Complete transaction history

### 📊 Reporting & Analytics
- Role-based dashboards
- Commission reports
- Top referrers and drivers
- Revenue analytics

## User Roles

### Admin
- Full system control
- User management
- Trip assignment
- Fare approval
- Comprehensive reports

### Driver
- Complete assigned trips
- Enter fare amounts
- View trip earnings
- Refer other drivers
- View referral commissions

### Referrer
- Register new drivers
- View referred drivers
- Track referral commissions
- Commission history

## Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: Bootstrap 5.3, HTML5, CSS3
- **Server**: Apache (XAMPP/WAMP/LAMP)

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache web server
- XAMPP/WAMP/LAMP (recommended)

### Step 1: Database Setup

1. Open phpMyAdmin or MySQL command line
2. Import the database schema:
   ```sql
   source database/schema.sql
   ```
   Or manually execute the SQL file in phpMyAdmin

3. Default admin credentials:
   - Username: `admin`
   - Password: `admin123`

### Step 2: Configuration

1. Edit `config/database.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'ayodharefferal_db');
   ```

2. Edit `config/config.php` if needed:
   ```php
   define('BASE_URL', 'http://localhost/ayodharefferal/');
   ```

### Step 3: File Permissions

Ensure the following directories are writable (if needed):
- `uploads/` (if you add file uploads later)

### Step 4: Access the System

1. Start Apache and MySQL services
2. Navigate to: `http://localhost/ayodharefferal/`
3. Login with admin credentials or register a new account

## Commission Calculation

When a trip fare is approved:

1. **Admin Commission** = 8% of fare (2% referral commission is deducted from admin's 10%)
2. **Referral Commission** = 2% of fare (if driver has a referrer)
3. **Driver Payout** = Fare - Admin Commission - Referral Commission

Example:
- Fare: ₹1000
- Admin: ₹80 (8%)
- Referrer: ₹20 (2%)
- Driver: ₹900 (90%)

## System Workflow

### Trip Lifecycle
1. **Assigned**: Admin assigns trip to driver
2. **In Progress**: Driver starts the trip
3. **Completed**: Driver marks trip as complete
4. **Approved**: Admin approves fare → Commissions calculated automatically

### Referral Flow
1. User (any role) refers a new driver
2. Driver completes trips
3. When trip fare is approved, referrer earns 2% commission
4. All commissions tracked in real-time

## Security Features

- Password hashing (bcrypt)
- SQL injection prevention (PDO prepared statements)
- Session-based authentication
- Role-based access control
- Audit trail for fare changes

## File Structure

```
ayodharefferal/
├── admin/
│   ├── users.php          # User management
│   ├── trips.php          # Trip management
│   ├── reports.php        # Reports & analytics
│   └── add_user.php       # Add new user
├── driver/
│   ├── trips.php          # Driver's trip list
│   └── earnings.php       # Driver earnings
├── referrer/
│   └── commissions.php    # Referrer commissions
├── classes/
│   └── CommissionCalculator.php  # Commission logic
├── config/
│   ├── database.php       # Database connection
│   └── config.php         # App configuration
├── includes/
│   ├── header.php         # Page header
│   └── footer.php         # Page footer
├── database/
│   └── schema.sql         # Database schema
├── login.php              # Login page
├── register.php           # Registration page
├── referrals.php          # Refer drivers
├── profile.php            # User profile
├── index.php              # Dashboard
└── docs/README.md         # Documentation
```

## Future Enhancements

- Multi-level referral system
- Wallet system
- Automated payout
- Mobile application
- Email notifications
- SMS integration

## Support

For issues or questions, please contact the development team.

## License

This project is proprietary software.

---

**Version**: 1.0.0  
**Last Updated**: 2024


