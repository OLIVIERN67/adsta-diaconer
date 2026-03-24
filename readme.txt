Member Management System (MMS) - v2.0
======================================

SETUP INSTRUCTIONS
------------------
1. Extract to your web server (e.g., C:\xampp\htdocs\mms_project)
2. Ensure MariaDB/MySQL is running in XAMPP
3. Open phpMyAdmin, create database named `mms_db`
4. Import the file: sql/schema.sql
5. Open: http://localhost/mms_project/index.php

DEFAULT LOGIN
-------------
Username: admin
Password: admin123

NOTE: Passwords are now securely hashed with bcrypt (password_hash).

FEATURES (v2.0)
---------------
- Full CRUD: Members, Groups, System Users
- Member profile image upload (JPG/PNG/GIF/WEBP, max 2MB)
- Manage Users page (admin only)
- Search members by name or phone
- Transfer history log
- Role-based access (admin/user)

DATABASE TABLES
---------------
users         - System login accounts
groups        - Member groups
members       - Member records (includes profile_image column)
member_group  - Member ↔ Group relationship
transfer_logs - Transfer history

FOLDER STRUCTURE
----------------
mms_project/
├── index.php              Login page
├── admin/
│   ├── dashboard.php      Overview + stats
│   ├── members.php        Full CRUD + image upload
│   ├── groups.php         Full CRUD
│   ├── users.php          Full CRUD (admin only)
│   ├── transfer.php       Transfer + history
│   ├── logout.php
│   └── partials/
│       ├── nav.php        Shared navbar
│       └── sidebar.php    Shared sidebar
├── includes/
│   └── db.php             PDO connection
├── uploads/
│   └── members/           Profile images stored here
└── sql/
    └── schema.sql         Database schema
