# 🍽️ Restaurant Management System

<p align="center">
  <img src="https://img.shields.io/badge/PHP-Backend-777BB4?style=for-the-badge&logo=php" />
  <img src="https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql" />
  <img src="https://img.shields.io/badge/Bootstrap-Frontend-7952B3?style=for-the-badge&logo=bootstrap" />
  <img src="https://img.shields.io/badge/JavaScript-ES6-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black" />
  <img src="https://img.shields.io/badge/License-MIT-green?style=for-the-badge" />
</p>

A **Restaurant Management System** designed to simplify restaurant operations by managing menu items, table reservations, customer orders, billing, inventory, staff, and sales reports from a centralized dashboard.

---

## 📖 Overview

This project provides an all-in-one solution for restaurant owners to efficiently manage daily operations. It helps reduce manual work, improve customer service, and monitor business performance through real-time analytics.

---

## ✨ Features

- 🍽️ Menu Management
- 🪑 Table Reservation
- 🛒 Order Management
- 🚚 Dine-in, Takeaway & Delivery
- 💳 Billing & Invoice Generation
- 📦 Inventory Management
- 👨‍🍳 Staff Management
- 👥 Customer Management
- 📊 Sales Reports
- 📈 Dashboard Analytics
- 🔔 Order Notifications
- 🔐 Secure Admin Login
- 📱 Responsive Design

---

## 🖥️ Dashboard Modules

- Dashboard
- Menu
- Tables
- Orders
- Customers
- Billing
- Inventory
- Staff
- Reports
- Settings

---

## 🛠️ Tech Stack

| Technology | Usage |
|------------|-------|
| HTML5 | Structure |
| CSS3 | Styling |
| Bootstrap | Responsive UI |
| JavaScript | Client-side Functionality |
| PHP | Backend Development |
| MySQL | Database |
| Apache (XAMPP/WAMP) | Local Server |

---

## 📂 Project Structure

```text
Restaurant-Management-System/
│
├── admin/
├── assets/
│   ├── css/
│   ├── js/
│   ├── images/
│
├── database/
├── includes/
├── menu/
├── orders/
├── customers/
├── inventory/
├── staff/
├── reports/
├── dashboard.php
├── login.php
├── index.php
└── README.md
```

---

## ⚙️ Installation

### 1. Clone Repository

```bash
git clone https://github.com/your-username/Restaurant-Management-System.git
```

### 2. Move Project

Copy the project folder into your **htdocs** directory.

### 3. Create Database

Create a MySQL database named:

```
restaurant_management
```

### 4. Import SQL

Import the SQL file from the `database` folder.

### 5. Configure Database

```php
<?php
$conn = mysqli_connect(
    "localhost",
    "root",
    "",
    "restaurant_management"
);
?>
```

### 6. Start Server

Start **Apache** and **MySQL** using XAMPP/WAMP.

### 7. Open Browser

```
http://localhost/Restaurant-Management-System/
```

---

## 📊 Core Functionalities

### 🍴 Menu Management

- Add menu items
- Update prices
- Categorize food
- Delete items

### 🛒 Order Management

- Create orders
- Update order status
- Generate bills
- Order history

### 🪑 Table Management

- Reserve tables
- View availability
- Manage occupancy

### 💳 Billing

- Automatic invoice generation
- Tax calculation
- Payment status

### 📦 Inventory

- Track ingredients
- Stock updates
- Low-stock alerts

### 👨‍🍳 Staff

- Staff records
- Roles
- Attendance
- Salary Management

### 📈 Reports

- Daily Sales
- Monthly Revenue
- Best Selling Items
- Customer Statistics

---

## 📸 Screenshots

Add screenshots here.

```
screenshots/
├── login.png
├── dashboard.png
├── menu.png
├── orders.png
├── billing.png
├── reports.png
```

---

## 🔒 Security

- Secure Authentication
- Session Management
- SQL Injection Prevention
- Input Validation
- Password Encryption

---

## 🚀 Future Enhancements

- Online Payment Gateway
- QR Code Ordering
- Customer Mobile App
- Email Notifications
- SMS Alerts
- AI Sales Prediction
- Cloud Deployment

---

## 🤝 Contributing

Contributions are welcome!

1. Fork the repository
2. Create a new branch

```bash
git checkout -b feature-name
```

3. Commit your changes

```bash
git commit -m "Add new feature"
```

4. Push your branch

```bash
git push origin feature-name
```

5. Open a Pull Request

---

## 📄 License

This project is licensed under the **MIT License**.

---

## 👨‍💻 Author

**Raj Giri**

**Full Stack Web Developer**

- 🌐 Portfolio: https://royalgiri.fun
- 💼 LinkedIn: https://www.linkedin.com/in/royal-raj-giri
- 💻 GitHub: https://github.com/royaldeveloper-rajgiri

---

## ⭐ Support

If you found this project useful, please **Star ⭐ the repository** and share it with others.

Happy Coding! 🚀
