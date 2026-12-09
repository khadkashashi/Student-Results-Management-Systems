# Student Results Management System
A web-based Student Results Management System developed using PHP and MySQL. The application provides separate portals for administrators, teachers, and students to manage academic activities, examinations, marks, and results.

## Overview
The Student Results Management System (SRMS) simplifies academic result management in an educational institution. It provides an organized platform for managing student records, teacher accounts, examination schedules, subjects, marks, and academic results.

## Technologies Used

- **Backend:** PHP
- **Database:** MySQL
- **Frontend:** HTML5, CSS3, JavaScript
- **Database Connectivity:** MySQLi
- **Dependency Management:** Composer
- **Excel Export:** PhpSpreadsheet
- **Local Development:** XAMPP

## Features

### Admin Module
- Admin login and dashboard
- Student registration and management
- View and manage student records
- Manage teachers and user accounts
- Manage faculties and subjects
- Examination and session management
- Assign and manage examination marks
- View and publish student results
- Manage academic notices
- Promote students between academic sessions
- Export examination routines and data

### Teacher Module
- Teacher login and registration
- Teacher dashboard
- View assigned students
- Manage examinations
- Assign marks to students
- Publish examination results
- Manage teacher profile

### Student Module
- Student login
- Student dashboard
- View examination results
- Search academic results
- Print examination results

### Additional Features
- Examination routine management
- Excel export functionality
- Academic session management
- Notice management
- Role-based application portals

## Project Structure

student-results-management-system/
│
├── uploads/
├── vendor/
│
├── adminLogin.php
├── admin_dashboard.php
├── teacherLogin.php
├── teacher_dashboard.php
├── studentLogin.php
├── studentDashboard.php
│
├── assignMarks.php
├── publishResults.php
├── manageExams.php
├── manageUsers.php
├── viewStudents.php
├── viewRoutine.php
├── notice.php
│
├── database.php
├── composer.json
├── composer.lock
├── style.css
├── dashboard.css
├── index.php
├── README.md
└── .gitignore

*Note: This is a simplified overview of the main project files.*

## Requirements
- PHP 8.1 or higher
- MySQL
- Apache Web Server
- XAMPP
- Composer
- Required PHP extensions for PhpSpreadsheet

## Installation and Setup
### 1. Clone the Repository
git clone https://github.com/khadkashashi/Student-Results-Management-Systems.git

### 2. Move the Project
Place the cloned project inside the XAMPP `htdocs` directory.
E:\xampp\htdocs\

### 3. Start XAMPP
Start the following services:
- Apache
- MySQL

### 4. Create the Database
Open phpMyAdmin: http://localhost/phpmyadmin
Create a MySQL database named: studentresult

### 5. Configure Database Connection
Configure the local database connection in `database.php` using your own development credentials.
Do not commit private database credentials.

### 6. Install Dependencies
Run the following command from the project root: composer install

### 7. Run the Application
Open your browser and visit: http://localhost/Student-Results-Management-Systems/

## Future Improvements
- Add a complete database installation script.
- Improve application security and validation.
- Implement environment-based database configuration.
- Improve responsive design and user experience.
- Add automated testing.
- Improve documentation and deployment instructions.

## Author
**Shashi Khadka**
GitHub: [@khadkashashi](https://github.com/khadkashashi)

## License
This project is currently available for viewing and learning. A formal open-source license has not yet been added.
