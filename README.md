# Student AI Helper

An AI-powered animated learning platform for exam preparation (NEET, JEE, Government Exams).

## Setup Instructions

1. Install XAMPP or WAMP server
2. Clone/extract this project to your web server's root directory (htdocs for XAMPP)
3. Start Apache and MySQL services in XAMPP Control Panel
4. Import the database:
   - Open phpMyAdmin (usually at http://localhost/phpmyadmin)
   - Create a new database named `student_ai_helper`
   - Import the `database.sql` file from this project
5. Access the application at http://localhost/Student-Ai-helper

Running with PHP built-in server (quick, no Apache required)

If you have PHP installed (recommended for quick local testing) you can run the project without XAMPP's Apache using PHP's built-in web server.

- PowerShell helper (recommended on Windows):

   1. Double-click `start-server.ps1` or run in PowerShell from the project folder:

       ```powershell
       .\start-server.ps1
       ```

   2. The script opens your browser to `http://127.0.0.1:8000/login.php`.

- CMD / Batch helper:

   1. Double-click `start-server.bat` or run in cmd from the project folder:

       ```cmd
       start-server.bat
       ```

   2. The batch file starts the server at `http://127.0.0.1:8000` (open `/login.php`).

Manual command (any shell):

```powershell
php -S 127.0.0.1:8000 -t .
```

Then open: http://127.0.0.1:8000/login.php

Notes:
- The app expects a MySQL database named `student_ai_helper`. Use phpMyAdmin or the `mysql` CLI to import `database.sql`.
- If you prefer using XAMPP/Apache, place the project folder into `htdocs` and use `http://localhost/Student-Ai-helper/login.php`.

## Troubleshooting

### Database Connection Error
If you see a "No connection could be made because the target machine actively refused it" error:
1. Make sure MySQL service is running in XAMPP Control Panel
2. Check that the port (default 3306) is not blocked by firewall
3. Verify database credentials in `includes/db.php`

### Common Issues
- Ensure the project folder is named `Student-Ai-helper` in your htdocs directory
- Make sure all files have proper read permissions

## Project Overview

This is a web-based learning platform designed for students preparing for various exams including School curriculum, NEET, JEE Main, and Government Exams. The platform allows students to ask subject-wise questions and receive AI-powered animated explanations.

## Technology Stack

- **Frontend**: HTML5, CSS3, Tailwind CSS, JavaScript (Vanilla JS)
- **Backend**: PHP (Core PHP)
- **Database**: MySQL
- **AI Integration**: External AI APIs (OpenAI, Gemini, Claude, etc.)
- **Animation**: JavaScript/CSS animations

## Project Structure

```
student-ai-helper/
├── admin/
│   ├── dashboard.php
│   ├── manage_users.php
│   ├── ai_settings.php
│   └── animation_settings.php
├── assets/
│   ├── css/
│   │   └── styles.css
│   ├── js/
│   │   └── main.js
│   └── images/
├── includes/
│   ├── db.php
│   ├── auth.php
│   └── functions.php
├── student/
│   ├── dashboard.php
│   ├── ask_question.php
│   └── view_answer.php
├── index.php
├── login.php
├── register.php
├── logout.php
├── database.sql
└── PROJECT_REQUIREMENTS.md
```

## Features Implemented

### User Authentication
- User registration and login
- Session-based authentication
- Role-based access control (student/admin)
- Password hashing for security

### Student Features
- Dashboard with category selection
- Question submission with text and image support
- View AI-generated answers with explanations
- Question history tracking

### Admin Features
- User management (view, block, delete)
- AI model configuration
- Animation settings management
- Category and subject management

### AI Integration
- Modular AI service integration
- Support for multiple AI providers (OpenAI, Gemini, Claude)
- Configurable through admin panel

### Animation System
- CSS-based animations
- Extensible animation engine
- Configurable through admin panel

## Future Enhancements

1. Implement actual AI API integration
2. Add real animation generation capabilities
3. Implement image upload functionality
4. Add analytics and reporting features
5. Implement forgot password functionality
6. Add email verification
7. Implement caching for better performance
8. Add mobile app support

## Security Considerations

- Passwords are hashed using PHP's password_hash()
- Input validation and sanitization
- SQL injection prevention through prepared statements
- XSS prevention through output escaping
- Session-based authentication
- Role-based access control

## Testing

The application has been tested for basic functionality including:
- User registration and login
- Question submission and viewing
- Admin panel access and functionality
- Responsive design on different devices

For comprehensive testing, additional test cases should be implemented for:
- Security testing (SQL injection, XSS, etc.)
- Performance testing
- Compatibility testing across browsers
- Load testing for concurrent users

- 🔐 Admin Access Links
Admin Login Page:
👉 http://localhost/Student-Ai-helper/admin/login.php

Admin Dashboard:
👉 http://localhost/Student-Ai-helper/admin/dashboard.php
