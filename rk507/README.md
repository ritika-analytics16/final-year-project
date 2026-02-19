[comment]: # (You may find the following markdown cheat sheet useful: https://www.markdownguide.org/cheat-sheet/. You may also consider using an online Markdown editor such as StackEdit or makeareadme.) 

## Project title: *An Automated System for Local GPs


### Student name:Ritika Karthikeyan

### Student email:rk507@student.le.ac.uk

#  Automated System for local GPs
A web-based system developed using PHP and MySQL that facilitates appointment booking, prescription handling, lab test scheduling, and secure communication between patients, doctors, lab technicians, and administrators.

---

## Project Structure

- `/` – Root folder containing all PHP files and assets
- `/prescriptions/` – Stores generated PDF prescriptions
- `/qrcodes/` – Stores generated QR codes
- `gp_appointment_system-2.sql` – Database dump file
- `README.md` – Setup instructions

---

##  Requirements

- Local server environment (XAMPP, MAMP, or WAMP)
- PHP 7.4+
- MySQL
- phpMyAdmin
- Browser (Chrome/Firefox recommended)

---

## Installation Instructions

### 1. Clone the Repository or Copy Files

```bash
git clone https://campus.cs.le.ac.uk/gitlab/pgt_project/24_25_spring/rk507

```
Or download the ZIP and extract to your web root (`htdocs` in XAMPP or `www` in MAMP).

---

### 2. Import the Database

1. Open **phpMyAdmin**
2. Create a new database named: `gp_system`
3. Click **Import**, and upload the file: gp_appointment_system-2.sql`

---

### 3. Configure Database Connection

Edit the file `includes/config.php` or `db_connection.php`:

```php
$host = "localhost";
$username = "root";
$password = "";
$database = "gp_system";
```

---

### 4. Run the Project

Start Apache and MySQL in XAMPP (or MAMP), then open in browser:

```
http://localhost/your_project_folder/index.php
```

---

##  Sample User Credentials

GP LOGIN : gp@gmail.com
           pwd :gp123
           
Adminlogin: gpadmin@gmail.com
            pwd : admin123

---

## Features

- Appointment booking and cancellation
- Doctor availability scheduling
- Prescription upload & email to pharmacy
- Lab test scheduling and report upload
- FAQ-based chatbot
- Report generation and data filtering
- Secure login & session management





-
