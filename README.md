# 🔒 SECURELY — Cyberbullying Detection Chat Application

A secure real-time chat web application with built-in **cyberbullying detection**, message flagging, admin moderation, and user management. Built with PHP, MySQL, and Tailwind CSS.

---

## 📸 Features

- 💬 **Real-time Chat** — Send text messages, images, and audio files between users
- 🚨 **Cyberbullying Detection** — Automatically flags messages containing harmful or inappropriate content using a keyword-based detection system
- 🛡️ **Admin Dashboard** — Review flagged messages, manage users, view reports
- 👤 **User Profiles** — Customizable profiles with profile pictures, bio, and privacy settings
- 🔐 **Secure Authentication** — CSRF protection, session management, password hashing (bcrypt), rate limiting on login attempts
- 📧 **Password Reset** — Email-based password reset via SMTP
- 📝 **Audit Logs** — All key actions are logged for accountability
- 🌙 **Theme Support** — Light/Dark mode toggle
- 📱 **Responsive UI** — Mobile-friendly design using Tailwind CSS

---

## 🛠️ Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP 8.x |
| Database | MySQL |
| Frontend | HTML, Tailwind CSS, JavaScript (jQuery) |
| Email | PHPMailer |
| Environment | vlucas/phpdotenv |
| Cache (optional) | Predis (Redis) |

---

## ⚙️ Installation & Setup

### Prerequisites
- PHP 8.0 or higher
- MySQL 5.7+ or MariaDB
- Composer
- A local server (XAMPP / WAMP / Laragon)

### Steps

**1. Clone the repository**
```bash
git clone https://github.com/YOUR_USERNAME/securely.git
cd securely
```

**2. Install PHP dependencies**
```bash
composer install
```

**3. Configure environment variables**
```bash
cp .env.example .env
```
Edit `.env` with your database credentials and SMTP settings.

**4. Set up the database**

Import the SQL schema into your MySQL database:
```bash
mysql -u root -p securely < database/securely.sql
```
> 💡 Make sure you create a database named `securely` first: `CREATE DATABASE securely;`

**5. Configure your local server**

Place the project folder inside your web server root:
- XAMPP: `C:/xampp/htdocs/securely`
- WAMP: `C:/wamp64/www/securely`

**6. Run the application**

Visit: `http://localhost/securely`

---

## 📁 Project Structure

```
securely/
├── admin/                  # Admin dashboard pages
│   ├── index.php
│   ├── flagged_messages.php
│   ├── messages.php
│   ├── reports.php
│   └── users.php
├── includes/               # Core backend logic
│   ├── config.php          # DB connection, session, constants
│   └── functions.php       # Auth, messaging, validation helpers
├── uploads/                # User-uploaded files (images, audio)
│   └── profile_pictures/
├── vendor/                 # Composer dependencies (not tracked in git)
├── .env.example            # Environment variable template
├── composer.json
├── index.php               # Login page
├── register.php            # Registration page
├── chat.php                # Main chat interface
├── inbox.php               # Inbox / contacts list
├── profile.php             # User profile page
├── send_messages.php       # API: send a message
├── get_messages.php        # API: fetch messages
├── flag_message.php        # API: report/flag a message
├── unsend_message.php      # API: unsend (soft-delete) a message
├── forgot_password.php     # Password reset request
├── reset_password.php      # Password reset form
└── logout.php              # Logout handler
```

---

## 🔑 Default Admin Access

After importing the database, you can log in as admin using the credentials set during registration. Set `is_admin = 1` in the `users` table for the admin account.

---

## 🤖 Cyberbullying Detection

The detection system works in two layers:

1. **Keyword Filtering** — A curated list of harmful words and phrases is checked on every message before it is stored. Flagged messages are stored but marked and hidden from regular chat view.
2. **Manual Reporting** — Users can report any message. Reports are reviewed by admins in the dashboard.

---

## 🔒 Security Features

- Passwords hashed with **bcrypt** (`password_hash`)
- **CSRF tokens** on all forms
- **Session fixation** prevention (`session_regenerate_id`)
- **Rate limiting** on login attempts (max 5 per hour)
- **Input sanitization** on all user inputs
- **Prepared statements** (PDO) to prevent SQL injection
- `.env` file for secrets — never committed to Git

---

## 📜 License

This project was built as a mini-project for academic purposes. Feel free to fork and build upon it.

---

## 👨‍💻 Author

**Merlin** — BCA Final Year Student  
St. Berchmans College  

> Built with ❤️ as part of a secure software development mini-project.
