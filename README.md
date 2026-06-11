# 🎓 Student AI Helper

> An AI-powered learning platform designed for students preparing for School Exams, NEET, JEE, and Government Competitive Exams with intelligent explanations and interactive learning support.

## ✨ Features

### 👨‍🎓 Student Portal

* User Registration & Login
* Subject-wise Question Submission
* AI-Powered Answers & Explanations
* Question History Tracking
* Image-based Question Support
* Responsive Dashboard

### 👨‍💼 Admin Panel

* User Management
* AI Model Configuration
* Subject & Category Management
* Animation Settings Control
* Platform Monitoring

### 🤖 AI Integration

* OpenAI Support
* Google Gemini Support
* Claude Support
* Modular AI Provider Architecture

### 🎬 Interactive Learning

* Animated Explanations
* Dynamic Learning Experience
* Configurable Animation Engine

---

## 🏗️ Technology Stack

* **Frontend:** HTML5, CSS3, Tailwind CSS, JavaScript
* **Backend:** Core PHP
* **Database:** MySQL
* **AI Services:** OpenAI, Gemini, Claude APIs
* **Server:** Apache (XAMPP/WAMP)

---

## 📂 Project Structure

```text
student-ai-helper/
├── admin/
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── includes/
├── student/
├── index.php
├── login.php
├── register.php
├── logout.php
├── database.sql
└── README.md
```

---

## 🚀 Installation

### 1️⃣ Setup Local Server

Install:

* XAMPP
* WAMP

Start:

* Apache
* MySQL

### 2️⃣ Configure Project

Copy the project folder to:

```text
htdocs/Student-Ai-helper
```

### 3️⃣ Create Database

1. Open phpMyAdmin

```text
http://localhost/phpmyadmin
```

2. Create a database:

```sql
student_ai_helper
```

3. Import:

```text
database.sql
```

### 4️⃣ Run Application

```text
http://localhost/Student-Ai-helper
```

---

## 🔐 Security Features

* Password Hashing
* Session-Based Authentication
* Role-Based Access Control
* SQL Injection Prevention
* Input Validation & Sanitization
* XSS Protection

---

## 📚 Modules

### Student Module

* Dashboard
* Ask Questions
* View Answers
* Track History

### Admin Module

* Manage Users
* Configure AI Models
* Manage Subjects & Categories
* Configure Animations

---

## 🛠️ Troubleshooting

### Database Connection Error

If MySQL connection fails:

* Ensure MySQL is running
* Verify database credentials in:

```text
includes/db.php
```

* Check if port **3306** is available
* Confirm firewall is not blocking MySQL

### Common Issues

* Ensure folder name is:

```text
Student-Ai-helper
```

* Verify all project files have proper permissions
* Restart Apache and MySQL services

---

## 🔮 Future Enhancements

* Real AI API Integration
* Advanced Animated Explanations
* Image Upload Support
* Analytics Dashboard
* Forgot Password System
* Email Verification
* Performance Caching
* Mobile Application Support

---

## ✅ Tested Features

* User Registration & Login
* Authentication System
* Question Submission
* AI Response Display
* Admin Dashboard Functions
* Responsive User Interface

---

## 📄 License

This project is developed for educational and learning purposes.
