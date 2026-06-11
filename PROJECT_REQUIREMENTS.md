# AI-Powered Animated Learning Platform for Students

## Project Overview

The platform is a web-based learning system designed to help school students, NEET aspirants, JEE Main students, and government exam aspirants. Students will register, log in, ask subject-wise questions, and receive animation-based explanations powered by AI.

---

## 1. Technology Stack Requirements

### Frontend
- HTML5
- CSS3
- Tailwind CSS (for fast UI design)
- JavaScript (Vanilla JS, no frameworks)
- Responsive design for mobile, tablet, and desktop

### Backend
- PHP (Core PHP or simple MVC structure)
- MySQL Database (using XAMPP)
- Session-based authentication

### AI Integration
- External AI APIs (OpenAI, Gemini, Claude, etc.)
- PHP cURL to send requests to AI APIs
- Admin-configurable API keys

### Animation
- JavaScript animations (custom)
- CSS animations (Tailwind + custom)
- SVG animations (optional)
- Optional integration with animation APIs (Lottie, Animaker, etc.)

---

## 2. User Roles

### 2.1 Student/User
- Can register and log in
- Can access personal dashboard
- Can select class/category (School / NEET / JEE / Govt Exam)
- Can select a subject
- Can ask questions (text input; optional image upload)
- Can view animated + AI-generated explanations for their question
- Can view history of previously asked questions

### 2.2 Admin
- Can log in only with admin credentials
- Can manage students (view, block, delete)
- Can manage AI model API keys
- Can integrate/modify animation tools
- Can view all asked questions and answers
- Can control the platform content

---

## 3. Functional Requirements

### 3.1 Authentication System
- User registration with:
  - Name
  - Email
  - Phone (optional)
  - Password
  - Role = User
- Admin registration is restricted (manual creation)
- Login system with session authentication
- Forgot password + Reset password functionality
- Email verification (optional)

### 3.2 Student Dashboard Features
- Profile section (view & update)
- Select exam category:
  - School Students
  - NEET
  - JEE Main
  - Government Exams
- Choose subject inside category (e.g., Physics, Math, Chemistry, Biology, etc.)
- Ask a question (text input; optional image upload)
- View AI-generated answers
- View animation-based explanation
- History of previously asked questions

### 3.3 Question Handling Workflow
1. User submits a question
2. Backend sends question → AI Model (using Admin-set API key)
3. AI model returns:
   - Explanation
   - Steps
   - Examples
   - Correct concepts
4. Animation generator converts explanation into:
   - Short animations
   - Visual diagrams
   - Step-by-step motion graphics
5. Final output delivered to user:
   - Animated video or interactive animation
   - Text explanation
   - Optional audio narration

### 3.4 Animation Engine Integration
- Platform supports integration with:
  - Custom JavaScript/CSS animations
  - SVG animations
  - External animation tools (Lottie files, etc.)
- Admin can configure:
  - Animation style
  - Animation templates
  - Animation API keys (if using external services)

### 3.5 AI Model Management
- Admin can:
  - Add API keys for AI models (OpenAI, Gemini, Claude, etc.)
  - Select which model to use for answers
  - Set rules for:
    - Explanation depth
    - Tone
    - Output format (animation, text, steps)
  - View usage analytics (optional)

### 3.6 Admin Dashboard
- Manage user accounts
- View all asked questions
- Configure AI settings
- Manage animation tools integration
- View system logs & analytics
- Approve/remove content

---

## 4. Database Design

### 4.1 Users Table
- id (Primary Key)
- name
- email (Unique)
- phone
- password (Hashed)
- role (User/Admin)
- status (Active/Blocked)
- created_at

### 4.2 Categories Table
- id (Primary Key)
- name (School, NEET, JEE, Govt Exams)
- status

### 4.3 Subjects Table
- id (Primary Key)
- category_id (Foreign Key)
- name (Physics, Chemistry, Math, etc.)
- status

### 4.4 Questions Table
- id (Primary Key)
- user_id (Foreign Key)
- category_id (Foreign Key)
- subject_id (Foreign Key)
- question_text
- question_image (optional)
- ai_response
- animation_data
- created_at

### 4.5 AI Settings Table
- id (Primary Key)
- api_provider (OpenAI, Gemini, etc.)
- api_key (Encrypted)
- model_name
- is_active

### 4.6 Animation Settings Table
- id (Primary Key)
- animation_type
- api_key (if using external service)
- template_settings
- is_active

---

## 5. Non-Functional Requirements

### 5.1 Performance
- Responses should load within 3–5 seconds after AI returns output
- Animation generation should not exceed 20–30 seconds
- Optimized database queries

### 5.2 Security
- Session-based authentication
- Passwords stored using PHP password_hash()
- Admin panel protected with role-based authorization
- API keys encrypted in database
- SQL injection prevention
- XSS attack prevention

### 5.3 Scalability
- Modular code structure
- Database indexing for performance
- Caching mechanism for frequently accessed data
- Cloud storage integration for animation files (future scope)

### 5.4 Compatibility
- Website must be responsive for:
  - Mobile devices
  - Tablets
  - Desktop computers
- Cross-browser compatibility (Chrome, Firefox, Safari, Edge)

### 5.5 Reliability
- Use cloud storage for animation files (future scope)
- Maintain logs for AI responses
- Database backups
- Error handling and logging

---

## 6. System Modules Summary

1. **Authentication Module**
   - User Registration
   - User Login/Logout
   - Password Reset
   - Session Management

2. **Student Dashboard Module**
   - Profile Management
   - Category Selection
   - Subject Selection
   - Question Submission
   - Answer Viewing
   - History Tracking

3. **Question Processing Module**
   - Question Submission Form
   - Image Upload Handling
   - AI Request Processing
   - Response Formatting

4. **AI Model Integration Module**
   - API Key Management
   - Provider Selection
   - Request/Response Handling
   - Response Parsing

5. **Animation Generation Module**
   - Animation Template Selection
   - CSS/JS Animation Creation
   - Animation Rendering
   - Output Delivery

6. **Admin Dashboard Module**
   - User Management
   - Content Management
   - AI Settings Management
   - Animation Tool Integration
   - Analytics Dashboard

7. **Content Management & Logs**
   - Question/Answer Storage
   - System Logging
   - Audit Trails

8. **User History & Analytics**
   - Question History
   - Usage Statistics
   - Performance Metrics

---

## 7. User Interface Wireframes

### 7.1 Homepage
- Navigation bar with logo, login/register links
- Hero section explaining platform benefits
- Features showcase
- Testimonials
- Footer with contact information

### 7.2 Registration Page
- Registration form with validation
- Role selection (Student/Admin)
- Terms and conditions acceptance
- Register button

### 7.3 Login Page
- Email and password fields
- Remember me option
- Forgot password link
- Login button

### 7.4 Student Dashboard
- Welcome message with user name
- Profile section
- Category selection cards
- Recent questions history
- Logout button

### 7.5 Question Asking Page
- Category and subject dropdowns
- Text area for question
- File upload for images
- Submit button
- Preview of submitted questions

### 7.6 Answer Display Page
- Original question display
- AI-generated text explanation
- Animation display area
- Download/share options
- Back to dashboard button

### 7.7 Admin Dashboard
- Sidebar navigation menu
- User management section
- AI settings management
- Animation tools configuration
- Question analytics
- System logs

---

## 8. Development Phases

### Phase 1: Foundation
- Database design and creation
- Authentication system (registration, login, logout)
- Basic user and admin dashboards
- Session management

### Phase 2: Core Functionality
- Category and subject management
- Question submission system
- AI integration module
- Basic response handling

### Phase 3: Animation Features
- Animation template system
- CSS/JS animation integration
- Animation rendering engine
- Output delivery to users

### Phase 4: Admin Panel
- User management
- AI settings management
- Animation tools configuration
- Analytics dashboard

### Phase 5: Enhancement & Optimization
- Performance optimization
- Security enhancements
- Mobile responsiveness improvements
- Bug fixes and testing

---

## 9. Future Scope (Optional Add-ons)

1. Voice-based question asking
2. 3D animations
3. Practice tests and quizzes
4. Doubt-clearing live classes
5. AI tutor chatbot
6. Progress tracking and certificates
7. Gamification elements
8. Offline mode for downloaded content
9. Multi-language support
10. Parent/Guardian dashboard for school students

---

## 10. Deployment Requirements

### Server Requirements
- Apache web server (XAMPP/WAMP)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- phpMyAdmin for database management

### PHP Extensions Required
- cURL (for AI API integration)
- GD Library (for image processing)
- OpenSSL (for encryption)
- mbstring (for text processing)

### Folder Structure
```
project-root/
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── includes/
│   ├── db.php
│   ├── auth.php
│   └── functions.php
├── admin/
├── student/
├── animations/
└── uploads/
```

---

## 11. Testing Requirements

### Functional Testing
- User registration and login
- Question submission and retrieval
- AI response generation
- Animation rendering
- Admin panel functionality

### Security Testing
- SQL injection attempts
- XSS attack prevention
- Authentication bypass attempts
- Data encryption validation

### Performance Testing
- Page load times
- Database query performance
- Animation rendering speed
- Concurrent user handling

### Compatibility Testing
- Browser compatibility
- Device responsiveness
- Operating system compatibility