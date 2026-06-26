# Complaint & Request Management System

A web-based platform built for the **Ministry of Education** that allows users to submit, track, and manage complaints and service requests online — without needing to visit in person.

---

## Features

### For Users (Students, Teachers, Employees, Guardians)
- **Multi-step registration** — select role, enter personal info, set credentials
- **Submit requests** — choose department, request type, add a title, description, and optional file attachments
- **Track request status** — view real-time status updates (Submitted → In Process → Completed / Rejected)
- **My Requests dashboard** — personal list of all submitted requests with full detail view
- **Public tracking** — look up a request by its unique code without logging in

### For Admins
- **Admin dashboard** — live stats: today's requests, pending, in-process, completed, rejected
- **Manage all requests** — view, filter, and process any submission
- **Manage users** — view and administer registered accounts
- **Manage departments** — add/edit/remove departments
- **Manage request types** — add/edit/remove request types per department
- **Update request status** — add notes, change status, full update history per request

---

## Tech Stack

| Layer      | Technology                        |
|------------|-----------------------------------|
| Backend    | PHP 7.4+ (PDO, bcrypt, sessions)  |
| Database   | MySQL 5.7+ / MariaDB              |
| Frontend   | HTML5, CSS3, Vanilla JavaScript   |
| Server     | Apache (XAMPP recommended)        |

---

## Project Structure

```
complaint_system/
├── index.php                      # Public home page
├── about.php                      # About page
├── contact.php                    # Contact page
├── login.php                      # Login page
├── register.php                   # Multi-step registration
├── user_dashboard.php             # Logged-in user overview
├── submit_request.php             # Submit new request/complaint
├── my_requests.php                # User's request list
├── request_detail.php             # Single request detail (user view)
├── track_request_public.php       # Public request tracker
├── admin_dashboard.php            # Admin overview & stats
├── admin_all_requests.php         # Admin: all requests list
├── admin_request_detail.php       # Admin: view & process a request
├── admin_manage_users.php         # Admin: user management
├── admin_manage_departments.php   # Admin: department management
├── admin_manage_request_types.php # Admin: request type management
├── php/
│   ├── config.php                 # DB connection, session, helpers
│   ├── login_process.php          # Login form handler
│   ├── logout.php                 # Session destroy & redirect
│   ├── register_process.php       # Registration form handler
│   ├── submit_request_process.php # Request submission handler
│   └── track_process_public.php   # Public tracking handler
├── css/
│   └── style.css                  # Global stylesheet
├── js/
│   └── main.js                    # Global JavaScript
├── db/
│   └── complaint_system_db.sql    # Database schema & seed data
├── uploads/                       # Uploaded attachments (writable)
└── images/                        # Static images / logos
```

---

## Database Schema

| Table             | Purpose                                              |
|-------------------|------------------------------------------------------|
| `roles`           | User roles: student, teacher, employee, guardian, admin |
| `users`           | Registered accounts with role assignment             |
| `departments`     | Ministry departments (Finance, Education, HR, etc.)  |
| `request_types`   | Request categories linked to departments             |
| `requests`        | Submitted complaints/requests with status            |
| `request_updates` | Status change history with notes per request         |
| `attachments`     | Uploaded files linked to requests                    |

---

## Installation

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) (or any Apache + PHP + MySQL stack)
- PHP 7.4 or higher
- MySQL 5.7 / MariaDB 10.3 or higher

### Steps

1. **Clone or copy** the project into your web root:
   ```
   C:\xampp\htdocs\complaint_system\
   ```

2. **Create the database**  
   Open [phpMyAdmin](http://localhost/phpmyadmin), create a new database named `complaint_system_db`, then import:
   ```
   db/complaint_system_db.sql
   ```

3. **Configure the database connection**  
   Open `php/config.php` and update the credentials if needed:
   ```php
   define('DB_SERVER',   'localhost');
   define('DB_USERNAME', 'root');
   define('DB_PASSWORD', '');       // Set your MySQL password
   define('DB_NAME',     'complaint_system_db');
   ```

4. **Set the uploads folder as writable**  
   Ensure the `uploads/` directory has write permissions so file attachments can be saved.

5. **Run the app**  
   Start Apache and MySQL in XAMPP, then open:
   ```
   http://localhost/complaint_system/
   ```

---

## Default Admin Account

| Field    | Value            |
|----------|------------------|
| Username | `admin`          |
| Password | `adminpassword`  |
| Email    | `admin@cms.com`  |

> **Change this password immediately after first login.**

---

## User Roles

| Role      | Access                                      |
|-----------|---------------------------------------------|
| Student   | Submit & track personal requests            |
| Teacher   | Submit & track personal requests            |
| Employee  | Submit & track personal requests            |
| Guardian  | Submit & track personal requests on behalf  |
| Admin     | Full system access, manage all entities     |

---

## Request Lifecycle

```
Submitted  →  In Process  →  Completed
                          →  Rejected
```

Each status change is recorded in `request_updates` with a timestamp, the admin who made the change, and optional notes.

---

## Security Notes

- Passwords are hashed with **bcrypt** (cost factor 12)
- All database queries use **PDO prepared statements** to prevent SQL injection
- User input is sanitized with `htmlspecialchars` and `trim`
- Session-based authentication with role checks on every protected page
- File uploads are restricted by type (JPG, PNG, PDF, DOC, DOCX) and size (5 MB per file)

---

## License

This project was developed for the Ministry of Education. All rights reserved © 2025.
