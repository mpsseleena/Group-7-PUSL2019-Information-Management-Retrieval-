# AI TaskSpace

A freelancing platform for AI projects and services. Clients post projects, freelancers submit proposals, and the platform handles assignments, payments and reviews.

Developed as coursework (C1) for PUSL2019 Information Management and Retrieval.

## Contents

- [Tech Stack](#tech-stack)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)

## Tech Stack

- PHP (set up with 8.2)
- Microsoft SQL Server (T-SQL)
- Apache (XAMPP or WAMP)

## Requirements

- XAMPP, WAMP or another server running PHP (8.2 recommended)
- Microsoft SQL Server
- SQL Server Management Studio (SSMS)
- Microsoft ODBC Driver for SQL Server
- Microsoft Drivers for PHP for SQL Server, matching your PHP version (see step 2)

## Installation

### 1. Get the project

Place the project folder (`Group-7-PUSL2019-Information-Management-Retrieval-`) in your web server's root directory, for example `C:\xampp\htdocs\`.

### 2. Enable the SQL Server extensions

This project was set up with PHP 8.2 (thread safe, x64):

```ini
extension=php_sqlsrv_82_ts_x64.dll
extension=php_pdo_sqlsrv_82_ts_x64.dll
```

If you use a different PHP version, download the matching Microsoft Drivers
for PHP for SQL Server and change the file names accordingly. Run `phpinfo()`
to check your version, thread safety and architecture.

To run `phpinfo()`, create a file named `info.php` in `C:\xampp\htdocs\` containing:

```php
<?php phpinfo();
```

Open `http://localhost/info.php`, note the values, then delete the file.

Copy the two driver DLLs into `C:\xampp\php\ext`, add the matching `extension=` lines to `C:\xampp\php\php.ini`, and restart Apache.

### 3. Set up the database

Run the scripts in SSMS in this order:

1. `AIFreelanceServicesdb.sql` creates the database, tables and constraints.
2. `InsertSampleData.sql` loads sample users, projects and proposals.
3. The scripts in `SQL_Views_Procedures_Functions_Triggers/` (such as `Admin_DB_Upgrade.sql` and `Client_DB_Upgrade.sql`) create the views, stored procedures, functions and triggers. The application depends on these, so run all of them.

### 4. Configure the connection

Open `db.php` in the project root and set the server name to match your SQL Server instance:

```php
$server = 'localhost\SQLEXPRESS';   // change to your instance name
$database = 'AIFreelanceServicesdb';
```

## Usage

Start Apache and SQL Server, then open:

```
http://localhost/Group-7-PUSL2019-Information-Management-Retrieval-/
```

### Test accounts

These accounts are created by the sample data script.

| Role       | Email                   | Password      |
|------------|-------------------------|---------------|
| Admin      | admin1@gmail.com        | `Admin@123`   |
| Manager    | manager1@gmail.com      | `Manager@123` |
| Client     | emilycarter@gmail.com   | `Emily482`    |
| Freelancer | sarahfernando@gmail.com | `Sarah482`    |
