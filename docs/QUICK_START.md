# Quick Start Guide

## First Time Setup (5 minutes)

1. **Start Services**
   - Open XAMPP Control Panel
   - Start Apache
   - Start MySQL

2. **Import Database**
   - Open phpMyAdmin: `http://localhost/phpmyadmin`
   - Click "New" → Create database: `ayodharefferal_db`
   - Click "Import" → Select `database/schema.sql` → Click "Go"

3. **Access System**
   - Open browser: `http://localhost/ayodharefferal/`
   - Login with:
     - Username: `admin`
     - Password: `admin123`

## Common Tasks

### Register a New Driver
1. Login as any user (admin, driver, or referrer)
2. Go to "Refer Drivers" page
3. Fill in driver details and vehicle information
4. Submit form

### Assign a Trip (Admin)
1. Login as admin
2. Go to "Trips" → Click "Assign New Trip"
3. Select driver, enter pickup/destination, set date
4. Click "Assign Trip"

### Complete a Trip (Driver)
1. Login as driver
2. Go to "My Trips"
3. Click "Start Trip" when beginning
4. Click "Complete" when finished
5. Enter fare amount
6. Wait for admin approval

### Approve Fare (Admin)
1. Login as admin
2. Go to "Trips"
3. Find completed trip with fare entered
4. Click "Approve Fare"
5. Commissions are calculated automatically!

## Commission Breakdown

For a ₹1000 trip:
- **Admin**: ₹80 (8%) - Note: 2% referral commission is deducted from admin's 10%
- **Referrer**: ₹20 (2%)
- **Driver**: ₹900 (90%)

## User Roles

| Role | Can Do |
|------|--------|
| **Admin** | Everything + User management, Trip assignment, Fare approval |
| **Driver** | Complete trips, Enter fares, Refer drivers, View earnings |
| **Referrer** | Refer drivers, View commissions |

## Key Features

✅ Universal Referral System - Anyone can refer drivers  
✅ Automatic Commission Calculation  
✅ Real-time Earnings Tracking  
✅ Mobile-Friendly Interface  
✅ Complete Audit Trail  

---

**Need Help?** Check `docs/INSTALLATION.md` for detailed setup instructions.


