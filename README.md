# Hostel Management System (PHP and MySQL)

A PHP and MySQL web application for hostel management: student registration, room allocation, electricity meter readings, fee vouchers and financial records.

## Overview

This is a plain PHP application with no framework and no build step. Pages talk to a MySQL database named `zumar` through `mysqli`. Staff log in with a username and password, then manage students, rooms, meter and sub-meter readings, rent and bill collection, expenses, and printable vouchers.

## Features

- Login and logout with PHP sessions and `admin` or `staff` roles
- Student registration with personal, guardian, institution, rent, security and room details, plus a registration voucher
- Students data listing and student information update
- Room status, students per room, and room changes recorded in a history table
- Student leaving records
- Main meter readings and per-student sub-meter readings, with units consumed
- Financial records: add, edit, delete and fetch income and expense entries covering rent, bills, previous dues, security and pending balance
- Fee vouchers and a hostel account summary

## Tech stack

- PHP with `mysqli`
- MySQL or MariaDB
- HTML, CSS (`style.css`) and JavaScript inside the pages
- XAMPP, WAMP or any Apache and PHP stack for local use

## Project structure

```
Hostel-Project/
  index.php                      Login page
  Logout.php                     Ends the session
  db_connection.php              Shared mysqli connection
  database.sql                   Database schema and seed data
  StudentsData.php               Dashboard and student list
  SRegistration.php              New student registration form
  process_registration.php       Saves a registration
  updateStudent.php              Edit student details
  changeRoom.php                 Move a student between rooms
  RoomStatus.php, RoomsStatus.php, rooms.php, StudentsInRoom.php
                                 Room occupancy views
  MeterReadings.php              Room meter readings
  StudentReadings.php            Student sub-meter readings
  FinancialRecords.php           Rent, bill and expense records
  HostelAccountSummery.php       Account summary
  fee_voucher.php, registration_voucher.php
                                 Printable vouchers
  add_*.php, edit_*.php, update_*.php, delete_*.php, save_expense.php
                                 Form handlers for create, update and delete
  fetch_*.php, get_*.php, check_rent_month.php
                                 Lookup endpoints used by the pages
  style.css, test.jpg            Styles and an image
```

## Prerequisites

- PHP 7.4 or newer with the `mysqli` extension
- MySQL 5.7+ or MariaDB (the dump uses `int(11)` types and `utf8mb4`)
- Apache (for example via XAMPP) or PHP's built-in server

## Database setup

`database.sql` drops and recreates a database named `zumar` and creates these tables:

- `users`
- `students`
- `rooms`
- `room_changes`
- `student_leaving_records`
- `meter_readings`
- `student_readings`
- `financialrecords`

The file also inserts seed rows into `students` and `users`. Review them and change or remove the seeded login before using the app anywhere other than your own machine.

Import it with:

```
mysql -u root -p < database.sql
```

or through phpMyAdmin's Import tab. The connection settings (`localhost`, user `root`, database `zumar`) are set in `db_connection.php`, and `index.php` and some other pages define their own connection at the top of the file. If your MySQL user, password or database name differ, update them in each file that opens a connection.

## How to build and run

There is nothing to build.

With XAMPP, copy the project folder into `htdocs` (for example `htdocs/Hostel-Project`), start Apache and MySQL, import `database.sql`, then open `http://localhost/Hostel-Project/`.

With PHP's built-in server:

```
php -S localhost:8000
```

then open `http://localhost:8000/`.

## Usage

- Open `index.php` and sign in with a user from the `users` table. You are redirected to `StudentsData.php`.
- From the dashboard, open Student Registration to add a student, then print the registration voucher.
- Use Room Status and Students In Room to see occupancy, and Change Room to move a student.
- Record main meter readings in Meter Readings and per-student readings in Student Readings.
- Add rent, bill and expense entries under Financial Records, print a fee voucher, and review totals in the Hostel Account Summary.
- Log out with the Logout link.

Note: login compares the submitted password with the stored value directly, so passwords in `users` are stored in plain text. Treat this as a learning project and add password hashing before real use.
