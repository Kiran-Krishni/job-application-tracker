# Job Application Tracker
A web app to keep track of job and internship applications in one place.

## Features
- Register, log in and log out
- Add, edit and delete applications
- Search and filter by status
- Dashboard with statistics, charts and follow-up alerts
- Export to CSV
- Dark blue theme

## Tech used
PHP, MySQL, HTML, CSS, Bootstrap

## Security
- Passwords are stored as hashes
- Prepared statements protect against SQL injection
- Output escaping protects against XSS
- CSRF tokens protect forms

## Screenshots
### Login
![Login page](Screenshots/Login.png)

### Dashboard
![Dashboard statistics and charts](Screenshots/Dashboard_1.png)

### Applications
![Applications list](Screenshots/Dashboard_2.png)

## How to run (XAMPP)
1. Copy the `job-application-tracker` folder into `htdocs`.
2. Start Apache and MySQL.
3. In phpMyAdmin, import `database.sql`.
4. Copy `config.example.php` to `config.php`.
5. Open http://localhost/job-application-tracker

## Future improvements
- Follow-up email reminders
- Job link field
- Change password
- Limit repeated login attempts
