# 📁 COMPLETE SETUP GUIDE FOR VS CODE & HTDOCS

## STEP 1: CREATE EXACT FOLDER STRUCTURE

### Windows Users (Most Common)

```
C:\xampp\htdocs\
└── acamms\
    ├── index.html
    ├── about.html
    ├── services.html
    ├── access-policy.html
    ├── request-access.html
    ├── login.html
    ├── dashboard.html
    ├── analytics.html
    ├── reports.html
    ├── users.html
    ├── settings.html
    ├── review.html
    ├── .htaccess
    │
    ├── assets/
    │   ├── css/
    │   │   ├── style.css
    │   │   ├── responsive.css
    │   │   ├── dashboard.css
    │   │   └── forms.css
    │   ├── js/
    │   │   ├── app.js
    │   │   ├── request-access.js
    │   │   ├── dashboard.js
    │   │   ├── analytics.js
    │   │   └── review.js
    │   └── images/
    │       ├── logo.svg
    │       └── hero-banner.jpeg
    │
    ├── api/
    │   ├── authenticate.php
    │   ├── logout.php
    │   ├── submit-visitor.php
    │   ├── mark-exit.php
    │   ├── get-dashboard.php
    │   ├── get-visitors.php
    │   ├── get-analytics.php
    │   ├── get-reports.php
    │   ├── submit-review.php
    │   ├── get-users.php
    │   ├── update-user.php
    │   ├── delete-user.php
    │   ├── get-settings.php
    │   └── update-settings.php
    │
    ├── classes/
    │   ├── config.php
    │   ├── db.php
    │   ├── Security.php
    │   ├── User.php
    │   ├── Visitor.php
    │   ├── Vehicle.php
    │   ├── Reference.php
    │   ├── QRCode.php
    │   ├── AuditLog.php
    │   ├── Analytics.php
    │   └── Report.php
    │
    ├── database/
    │   └── database_schema.sql
    │
    └── docs/
        ├── README.md
        ├── INSTALL.md
        ├── CHANGELOG.md
        ├── ACAMMS_SRS_Architecture.md
        └── PROJECT_SUMMARY.md
```

### Mac Users
```
/Applications/XAMPP/xamppfiles/htdocs/
└── acamms/
    ├── [same structure as above]
```

### Linux Users
```
/opt/lampp/htdocs/
└── acamms/
    ├── [same structure as above]
```

---

## STEP 2: CREATE FOLDERS MANUALLY (Windows File Explorer)

### Quick Method (Follow These Steps):

1. **Open File Explorer** (Windows Key + E)

2. **Navigate to:** `C:\xampp\htdocs`

3. **Right-click → New → Folder** → Name it: `acamms`

4. **Inside acamms/, create these folders:**
   - `assets` (for CSS, JS, images)
   - `api` (for PHP endpoints)
   - `classes` (for PHP backend)
   - `database` (for SQL file)
   - `docs` (for documentation)

5. **Inside assets/, create:**
   - `css` (for stylesheets)
   - `js` (for JavaScript)
   - `images` (for graphics)

---

## STEP 3: COPY ALL 12 HTML FILES

### The 12 HTML Files:

All these files go in the **ROOT** of your acamms folder (`C:\xampp\htdocs\acamms\`):

```
1.  index.html              → ROOT
2.  about.html              → ROOT
3.  services.html           → ROOT
4.  access-policy.html      → ROOT
5.  request-access.html     → ROOT
6.  login.html              → ROOT
7.  dashboard.html          → ROOT
8.  analytics.html          → ROOT
9.  reports.html            → ROOT
10. users.html              → ROOT
11. settings.html           → ROOT
12. review.html             → ROOT
```

### How to Copy Files:

**Option A: Download from `/mnt/user-data/outputs/`**
1. Go to the outputs folder
2. Select all `.html` files (Ctrl+Click)
3. Copy (Ctrl+C)
4. Paste in `C:\xampp\htdocs\acamms\`

**Option B: Open in VS Code & Copy**
1. Open VS Code
2. File → Open Folder → `C:\xampp\htdocs\acamms`
3. Create new files and paste code

---

## STEP 4: WHERE EACH FILE TYPE GOES

### HTML Files (12 files) ⭐
```
C:\xampp\htdocs\acamms\
├── index.html
├── about.html
├── services.html
├── access-policy.html
├── request-access.html
├── login.html
├── dashboard.html
├── analytics.html
├── reports.html
├── users.html
├── settings.html
└── review.html
```

### CSS Files (4 files)
```
C:\xampp\htdocs\acamms\assets\css\
├── style.css
├── responsive.css
├── dashboard.css
└── forms.css
```

### JavaScript Files (5 files)
```
C:\xampp\htdocs\acamms\assets\js\
├── app.js
├── request-access.js
├── dashboard.js
├── analytics.js
└── review.js
```

### PHP Backend Classes (11 files)
```
C:\xampp\htdocs\acamms\classes\
├── config.php
├── db.php
├── Security.php
├── User.php
├── Visitor.php
├── Vehicle.php
├── Reference.php
├── QRCode.php
├── AuditLog.php
├── Analytics.php
└── Report.php
```

### PHP API Endpoints (14 files)
```
C:\xampp\htdocs\acamms\api\
├── authenticate.php
├── logout.php
├── submit-visitor.php
├── mark-exit.php
├── get-dashboard.php
├── get-visitors.php
├── get-analytics.php
├── get-reports.php
├── submit-review.php
├── get-users.php
├── update-user.php
├── delete-user.php
├── get-settings.php
└── update-settings.php
```

### Database (1 file)
```
C:\xampp\htdocs\acamms\database\
└── database_schema.sql
```

### Configuration
```
C:\xampp\htdocs\acamms\
└── .htaccess
```

---

## STEP 5: QUICK VS CODE SETUP

### Open in VS Code:

1. **Open VS Code**

2. **File → Open Folder**

3. **Navigate to:** `C:\xampp\htdocs\acamms` → Click **Select Folder**

4. **VS Code will show folder structure** on left side

5. **Create folders** using the New Folder button:
   - Right-click in Explorer → New Folder

6. **Copy HTML code into files**

---

## QUICK FILE REFERENCE TABLE

| # | Filename | Size | Folder | Purpose |
|---|----------|------|--------|---------|
| 1 | index.html | 9.1 KB | ROOT | Homepage |
| 2 | about.html | 18 KB | ROOT | About page |
| 3 | services.html | 19 KB | ROOT | Services list |
| 4 | access-policy.html | 18 KB | ROOT | Policies |
| 5 | request-access.html | 14 KB | ROOT | Visitor registration form |
| 6 | login.html | 5.8 KB | ROOT | Staff login |
| 7 | dashboard.html | 8.2 KB | ROOT | Operations dashboard |
| 8 | analytics.html | 6.8 KB | ROOT | Analytics page |
| 9 | reports.html | 5.1 KB | ROOT | Reports page |
| 10 | users.html | 6.4 KB | ROOT | User management |
| 11 | settings.html | 11 KB | ROOT | Settings page |
| 12 | review.html | 14 KB | ROOT | Feedback form |

---

## COPY-PASTE INSTRUCTIONS FOR EACH HTML FILE

### File #1: index.html
- **Location:** `C:\xampp\htdocs\acamms\index.html`
- **Size:** 9.1 KB
- **Content:** Homepage with hero banner, stats, features
- **Code Source:** `/mnt/user-data/outputs/index.html`

### File #2: about.html
- **Location:** `C:\xampp\htdocs\acamms\about.html`
- **Size:** 18 KB
- **Content:** Company information, facilities, team stats
- **Code Source:** `/mnt/user-data/outputs/about.html`

### File #3: services.html
- **Location:** `C:\xampp\htdocs\acamms\services.html`
- **Size:** 19 KB
- **Content:** 8 services with descriptions
- **Code Source:** `/mnt/user-data/outputs/services.html`

### File #4: access-policy.html
- **Location:** `C:\xampp\htdocs\acamms\access-policy.html`
- **Size:** 18 KB
- **Content:** Safety requirements, PPE, policies
- **Code Source:** `/mnt/user-data/outputs/access-policy.html`

### File #5: request-access.html ⭐ MAIN FORM
- **Location:** `C:\xampp\htdocs\acamms\request-access.html`
- **Size:** 14 KB
- **Content:** 3-step visitor registration form
- **Code Source:** `/mnt/user-data/outputs/request-access.html`

### File #6: login.html
- **Location:** `C:\xampp\htdocs\acamms\login.html`
- **Size:** 5.8 KB
- **Content:** Staff authentication (admin/Admin@123456)
- **Code Source:** `/mnt/user-data/outputs/login.html`

### File #7: dashboard.html
- **Location:** `C:\xampp\htdocs\acamms\dashboard.html`
- **Size:** 8.2 KB
- **Content:** Real-time operations dashboard
- **Code Source:** `/mnt/user-data/outputs/dashboard.html`

### File #8: analytics.html
- **Location:** `C:\xampp\htdocs\acamms\analytics.html`
- **Size:** 6.8 KB
- **Content:** Analytics with Chart.js
- **Code Source:** `/mnt/user-data/outputs/analytics.html`

### File #9: reports.html
- **Location:** `C:\xampp\htdocs\acamms\reports.html`
- **Size:** 5.1 KB
- **Content:** Report generation interface
- **Code Source:** `/mnt/user-data/outputs/reports.html`

### File #10: users.html
- **Location:** `C:\xampp\htdocs\acamms\users.html`
- **Size:** 6.4 KB
- **Content:** User management panel
- **Code Source:** `/mnt/user-data/outputs/users.html`

### File #11: settings.html
- **Location:** `C:\xampp\htdocs\acamms\settings.html`
- **Size:** 11 KB
- **Content:** System configuration
- **Code Source:** `/mnt/user-data/outputs/settings.html`

### File #12: review.html
- **Location:** `C:\xampp\htdocs\acamms\review.html`
- **Size:** 14 KB
- **Content:** Visitor feedback with star ratings
- **Code Source:** `/mnt/user-data/outputs/review.html`

---

## SIMPLE COPY STEPS

### Method 1: Direct Copy (Fastest)

1. Download all files from `/mnt/user-data/outputs/`
2. Copy all `.html` files
3. Paste into `C:\xampp\htdocs\acamms\`
4. Done! ✅

### Method 2: VS Code Open

1. Open `C:\xampp\htdocs\acamms` in VS Code
2. Drag and drop HTML files from downloads folder
3. VS Code will copy them
4. Done! ✅

### Method 3: Manual Copy-Paste

For each file:
1. Open file in VS Code
2. Select All (Ctrl+A)
3. Copy (Ctrl+C)
4. Create New File in acamms folder
5. Paste (Ctrl+V)
6. Save

---

## VERIFICATION CHECKLIST

After copying, verify you have:

```
C:\xampp\htdocs\acamms\
├── ✅ index.html
├── ✅ about.html
├── ✅ services.html
├── ✅ access-policy.html
├── ✅ request-access.html
├── ✅ login.html
├── ✅ dashboard.html
├── ✅ analytics.html
├── ✅ reports.html
├── ✅ users.html
├── ✅ settings.html
├── ✅ review.html
├── ✅ assets/css/ (4 files)
├── ✅ assets/js/ (5 files)
├── ✅ api/ (14 files)
├── ✅ classes/ (11 files)
├── ✅ database/ (1 file)
└── ✅ .htaccess
```

---

## TEST IT

1. Open XAMPP Control Panel
2. Start Apache & MySQL (both green)
3. Open browser
4. Go to: `http://localhost/acamms`
5. You should see the homepage! ✅

---

**That's it! All 12 HTML files are now in place and ready!**

