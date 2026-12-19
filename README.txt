SCHOLARSYNC - IMPLEMENTATION PACKAGE

REQUIREMENTS
- XAMPP (Apache + MySQL), PHP 8.0+
- Web browser and VS Code

INSTALLATION (Windows / XAMPP)
1. Extract the ScholarSync folder into C:\xampp\htdocs\
2. Open XAMPP Control Panel and start Apache and MySQL.
3. Open http://localhost/phpmyadmin
4. Select Import, choose database.sql from this folder, then click Import/Go.
   This creates the scholarsync database and all required tables.
5. Check config/db.php. Default XAMPP settings are localhost, username root,
   blank password. Change these values if your MySQL setup differs.
6. Open http://localhost/ScholarSync/
7. Create an account. Choose Student or Teacher. Teacher accounts can post
   notes, opportunities, assignments and institute-wide schedule events.

FEATURES
- Student/Teacher registration and role-aware navigation
- Study notes library: subject filters, keyword search, PDF upload/download
- Scholarships and internships board: eligibility, organisation, location,
  deadline and official apply URL
- Schedule: personal study sessions plus teacher-published institute events
- Assignments and due dates
- Dashboard with latest opportunities and upcoming schedule

IMPORTANT ABOUT OPPORTUNITY UPDATES
The opportunities board is a structured noticeboard. Teachers post new listings
and students see them immediately. It does NOT scrape external websites or
provide automatic live alerts in this version. Always verify deadlines and
eligibility on the official provider page. To add automatic feeds/email alerts,
a trusted source/API and scheduled server task would need to be configured.

SECURITY / NOTES
- Passwords are stored using PHP password_hash.
- Database queries use PDO prepared statements.
- Note uploads are PDF-only and limited to 10 MB.
- For public deployment, configure HTTPS, restrict teacher account creation,
  add backups and review upload permissions.


NEW: TEST PREPARATION HUB
- Open Test preparation from the student sidebar.
- Includes revision guides for Data Structures, Prompt Writing and Problem Solving.
- Also includes extra practice for Logical & Analytical Reasoning and Programming Fundamentals. These extra tracks are not claimed to be official NSCT syllabus sections.
- The mixed self-check quiz gives instant scores and explanations and can be reset for another attempt.
- No extra database tables are required for this module.


DEMO ACCOUNTS
After importing database.sql, use these ready-made accounts on the Sign in page:
Student: demo.student@scholarsync.test
Teacher: demo.teacher@scholarsync.test
Password for both: Demo@123
The login page also has Fill Student Demo and Fill Teacher Demo buttons.
Click the required button to fill the email and password automatically, then click Sign in.
If you already imported the old database.sql before receiving this update, import the updated database.sql again in phpMyAdmin to add the demo accounts. Existing records are preserved; demo users are inserted only if their email addresses do not already exist.
