# Online Exam or Quiz System

An online examination and quiz management system developed using PHP and MySQL. The system provides separate modules for Admin, Teachers, and Students to manage examinations, questions, and student activities.

## Features

### Admin Module
- Admin Dashboard
- Manage the examination system

### Teacher Module
- Teacher Dashboard
- Manage Exams
- Add Topics
- Manage Questions
- Assign Questions
- Grade Examinations
- View Results
- Generate Reports
- Merit List

### Student Module
- Student Dashboard
- View Available Exams
- Start and Take Exams
- Submit Answers
- View Examination Results

### Authentication
- User Login
- User Registration
- Logout System

## Technologies Used

- PHP
- MySQL
- HTML
- CSS
- JavaScript
- XAMPP
- Visual Studio Code

## Project Structure

```text
Online_Exam_or_Quiz_System/
│
├── database/
│   └── online_exam_db.sql
│
├── documentation/
│   ├── ER_Diagram.pdf
│   └── Project_Report.pdf
│
├── online_exam/
│   ├── admin/
│   ├── assets/
│   │   └── css/
│   ├── auth/
│   ├── config/
│   ├── database/
│   ├── student/
│   ├── teacher/
│   └── index.php
│
├── presentation/
│   └── Final_Presentation.pptx
│
└── README.md
```

## Database Setup

The project uses MySQL as its database management system.

### Setup Instructions

1. Install XAMPP.
2. Start Apache and MySQL.
3. Open phpMyAdmin:

   `http://localhost/phpmyadmin/`

4. Import the SQL file:

   `database/online_exam_db.sql`

5. Configure the database connection in:

   `online_exam/config/db.php`

6. Update the database name, username, and password according to your local MySQL configuration.

## Installation & Running

### Prerequisites

- XAMPP
- PHP
- MySQL
- Web Browser
- Code Editor (VS Code recommended)

### Step 1: Clone the Repository

```bash
git clone https://github.com/ImranKiDuniya/Online_Exam-Quiz_System.git
```

### Step 2: Move Project to XAMPP

Copy the project folder into:

```text
C:\xampp\htdocs\
```

### Step 3: Configure Database

- Open phpMyAdmin.
- Import `database/online_exam_db.sql`.
- Open `online_exam/config/db.php`.
- Configure your local MySQL credentials.

### Step 4: Run the Application

1. Start Apache and MySQL from XAMPP Control Panel.
2. Open your browser.
3. Visit:

```text
http://localhost/Online_Exam_or_Quiz_System/online_exam/
```

## Documentation

- [ER Diagram](documentation/ER_Diagram.pdf)
- [Project Report](documentation/Project_Report.pdf)
- [Project Presentation](presentation/Final_Presentation.pptx)
- [Database SQL](database/online_exam_db.sql)

## Author

**ImranKiDuniya**

GitHub: https://github.com/ImranKiDuniya

## 🔗 Repository

[Online Exam or Quiz System](https://github.com/ImranKiDuniya/Online_Exam-Quiz_System)

---

*Developed as an academic project for online examination and quiz management.*
