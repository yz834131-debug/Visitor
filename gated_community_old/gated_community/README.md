# GatedPass — Gated Community Visitor Management System
## Installation Guide for XAMPP

---

### Requirements
- XAMPP (PHP 8.0+ with MySQL / MariaDB)
- Web browser (Chrome/Firefox recommended for camera QR scanning)

---

### Step 1 — Copy project files
1. Extract the ZIP file
2. Copy the `gated_community` folder into:
   ```
   C:\xampp\htdocs\gated_community\
   ```

### Step 2 — Import the database
1. Start **XAMPP Control Panel** → Start **Apache** and **MySQL**
2. Open your browser → `http://localhost/phpmyadmin`
3. Click **Import** tab
4. Click **Choose File** → select `gated_community/database.sql`
5. Click **Go** → database `gated_community` will be created automatically

### Step 3 — Configure DB credentials (if needed)
Open `includes/config.php` and update if your XAMPP MySQL has a password:
```php
define('DB_USER', 'root');
define('DB_PASS', '');          // ← add your password here if set
```

### Step 4 — Access the system
Open your browser: `http://localhost/gated_community/`

---

### Default Login Credentials

| Role  | Email               | Password    |
|-------|---------------------|-------------|
| Admin | admin@gated.com     | Admin@1234  |

The admin can create **Owner** and **Guard** accounts from the dashboard.

---

### Workflow

1. **Admin** logs in → creates Owner & Guard accounts
2. **Owner** logs in → adds visitors (name, phone, vehicle, visit time)
3. **Owner** clicks **QR** button → QR code generated (valid 2 hours)
4. Owner shares QR image/code with visitor
5. **Guard** presses **Check-In** → scans/pastes QR → reviews info → presses **APPROVE**
6. QR is now single-use — cannot check in again
7. When visitor leaves, **Guard** presses **Check-Out** → scans same QR → confirms
8. Guard dashboard shows:
   - 🟡 Yellow dot = visitor still inside (on time)
   - 🔴 Red dot = overstaying (past planned visit end)
   - 🟢 Green dot = checked out
9. **Chat**: Guards and Owners can message each other via the Chat menu

---

### Folder Structure
```
gated_community/
├── index.php            ← redirects to login
├── login.php
├── logout.php
├── history.php          ← visit history (all roles)
├── database.sql         ← import this into phpMyAdmin
├── includes/
│   ├── config.php       ← DB config, helpers
│   ├── header.php
│   └── footer.php
├── admin/
│   ├── dashboard.php
│   └── owners.php       ← create/delete owner & guard accounts
├── owner/
│   ├── dashboard.php
│   ├── visitors.php     ← add visitors
│   ├── visitor_qr.php   ← generate & display QR
│   └── my_qr.php        ← owner personal gate QR
├── guard/
│   ├── dashboard.php    ← live visitor status with dots
│   └── scan.php         ← camera + manual QR scan
├── chat/
│   └── inbox.php        ← guard ↔ owner messaging
├── api/
│   ├── chat_poll.php    ← AJAX new message polling
│   └── verify_qr.php   ← JSON QR verification
└── assets/
    ├── css/style.css
    └── js/app.js
```

---

### Security Notes
- Passwords are hashed with bcrypt (cost 12)
- QR tokens are 32-byte random hex strings
- QR expires 2 hours after generation
- Once checked in, QR cannot be used for a second entry
- Sessions regenerated on login

---

### Troubleshooting

**Camera not working on scan page?**
- Use Chrome or Firefox
- Must be served over `localhost` or HTTPS (camera requires secure context)
- Grant camera permission when prompted

**QR code not showing?**
- Ensure internet access for CDN libraries (qrcodejs, html5-qrcode, Font Awesome)
- Or download and serve locally

**Database error on import?**
- Ensure MySQL is running in XAMPP
- Check `config.php` credentials match your XAMPP setup
