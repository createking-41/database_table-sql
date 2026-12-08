STUDENT DATABASE PROJECT (PHP + MySQL)

FEATURES
- Responsive student management interface
- MySQL database with departments, courses, students and enrollments tables
- Add student records and optionally enroll them in a course
- View student list and course enrollments
- Delete student records
- PDO prepared statements for database operations

REQUIREMENTS
- XAMPP (Apache + MySQL) or another PHP 8+ and MySQL/MariaDB setup

SETUP
1. Start Apache and MySQL in XAMPP.
2. Open phpMyAdmin: http://localhost/phpmyadmin
3. Import database.sql using the Import tab.
4. Copy the project folder student_database_app into your htdocs folder.
5. If your MySQL username/password differs, update config.php.
6. Open http://localhost/student_database_app/

DATABASE TABLES
- departments: department master data
- courses: course information; optionally linked to a department
- students: student personal/contact details
- enrollments: many-to-many link between students and courses, including status and marks

NOTE
This is a learning/demo project. For production, add authentication, CSRF protection,
role-based access control, audit logging, and stronger validation.
