# ☕ Fingan Coffee Club & Web Platform
To run it locally :
The setup, from the repo root:


copy .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build



[![Laravel Version](https://img.shields.io/badge/Laravel-11.x-FF2D20?style=flat-square&logo=laravel)](https://laravel.com)
[![Bootstrap Version](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=flat-square&logo=bootstrap)](https://getbootstrap.com)
[![jQuery Version](https://img.shields.io/badge/jQuery-3.7-0769AD?style=flat-square&logo=jquery)](https://jquery.com)
[![License](https://img.shields.io/badge/License-MIT-green?style=flat-square)](LICENSE)

A premium, production-ready, fully responsive marketing website and membership web application designed for **Fingan Coffee House (فنجان)**—an oriental/Arabic coffee brand blending modern coffee experiences with traditional Syrian coffee heritage.

---

## ✨ Features

### 🌐 Public Website (Front-End)
- **Dual-Language & RTL Native:** Dynamic localization support (Arabic as default, English as secondary) with seamless dynamic RTL/LTR rendering.
- **Interactive Menu:** Smooth, fast coffee and pastry menu catalog categorized using optimized jQuery tabs.
- **Cozy Oriental UI/UX:** Premium design with custom color synchronization (Deep Luxury Blue & Warm Cream Accent) inspired by the brand identity.

### 🔐 Authentication & Security
- **Role-Based Access Control (RBAC):** Strict multi-role separation (`Admin`, `Staff`, and `Member`).
- **Secure Architecture:** Protection against SQL injection, XSS, and CSRF vulnerabilities using Laravel's native Eloquent ORM and strict middleware rules.

### 👤 Member Dashboard (Loyalty Portal)
- Personalized member lounge showcasing real-time digital loyalty card details.
- Loyalty points tracker and rewards milestone visual progression.
- Profile and account settings management.

### 📊 Admin Control Panel
- Clean, responsive analytic cards tracking overall registrations, top products, and point activities.
- **Member Management System:** Full CRUD dashboard to query, filter, and adjust member points manually.
- **Dynamic Menu Manager:** CRUD engine to scale menu items (pricing, availability, images, translations).

---

## 🛠️ Tech Stack & Architecture

- **Backend Framework:** Laravel (Latest Stable Version)
- **Frontend Architecture:** Blade Templating Engine, Bootstrap 5, jQuery
- **Database Architecture:** MySQL / PostgreSQL optimized relational indexing
- **Design Principles:** DRY (Don't Repeat Yourself), SOLID Principles, Minimal Clean Architecture

---

## 🚀 Installation & Local Setup

Follow these structured instructions to clone and spin up the project locally:

### 1. Clone the Repository
```bash
git clone [https://github.com/YusufAAslan/Finjan.git](https://github.com/YusufAAslan/Finjan.git)
cd Finjan
