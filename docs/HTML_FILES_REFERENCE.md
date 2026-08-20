# ACAMMS - ALL 12 HTML FILES REFERENCE

## Complete List of Application Pages (12 Files)

---

### 1. **index.html** (9.1 KB)
**Purpose:** Homepage / Landing Page
**Location:** Root folder
**Key Features:**
- Hero banner with company branding
- Live stats section (4 counters: Visitors, Active, Vehicles, Exits)
- Features grid (6 items)
- Services preview section
- Announcements section
- Call-to-action button
- Footer with contact info

**Access URL:** `http://localhost/acamms/index.html`

**Key Buttons:**
- Register (→ request-access.html)
- Learn More (→ about.html)
- Services (→ services.html)
- Login (→ login.html)

---

### 2. **about.html** (18 KB)
**Purpose:** Company Information & Overview
**Location:** Root folder
**Key Features:**
- Company overview section
- Facilities grid (6 facilities displayed)
- Health & Safety statistics
- Security features showcase
- Team statistics
- Experience metrics
- Contact information
- Photo gallery placeholder

**Access URL:** `http://localhost/acamms/about.html`

**Information Displayed:**
- 50+ Engineers on staff
- 20+ Years of experience
- 1000+ Vessels serviced
- Multiple facility locations

---

### 3. **services.html** (19 KB)
**Purpose:** Services Offered by DSBE
**Location:** Root folder
**Key Features:**
- 8 service cards with descriptions:
  1. Ship Repair
  2. Slipway Operations
  3. Wet Berth Services
  4. Dry Dock Services
  5. Emergency Support
  6. Jetty Operations
  7. Engineering Services
  8. Maintenance Services
- Capacity grid
- Why Choose Us section
- Service details and benefits

**Access URL:** `http://localhost/acamms/services.html`

**Service Categories:**
- Marine Repair
- Vessel Operations
- Emergency Response
- Infrastructure Support

---

### 4. **access-policy.html** (18 KB)
**Purpose:** Access Requirements & Safety Policies
**Location:** Root folder
**Key Features:**
- Visitor registration requirements
- PPE requirements details:
  - Hard hat
  - Safety shoes
  - Safety vest
  - Eye/Hearing protection
- Access areas information
- Marine safety guidelines
- Environmental protection rules
- Emergency procedures
- Prohibited items list
- Contractor requirements
- Liability information
- Download policy button

**Access URL:** `http://localhost/acamms/access-policy.html`

**Critical Sections:**
- Safety Requirements
- Prohibited Items
- Emergency Contact Procedures
- Liability Disclaimer

---

### 5. **request-access.html** (14 KB) ⭐ MAIN VISITOR FORM
**Purpose:** Visitor Registration Form (3-Step Workflow)
**Location:** Root folder
**Key Features:**
- Step 1: Personal Information
  - Name, Email, Phone, Nationality, Company
- Step 2: Visit Details
  - Purpose (13 dropdown options)
  - Destination, Host, Date, Duration, Arrival Mode
- Step 3: Declaration & Review
  - Summary review table
  - Declaration checkbox
  - Photo consent option
- Success Response:
  - Reference number (DSBE-YYYYMMDD-HHMMSS-XXXX)
  - QR Code display
  - 1-minute correction timer
  - Copy/Print/Download buttons

**Access URL:** `http://localhost/acamms/request-access.html`

**Form Validation:**
- Real-time field validation
- Required field checking
- Email verification
- Phone format validation
- Date/time picker

**Success Features:**
- Reference number generation
- QR code generation
- Printer-friendly pass
- Download as image

---

### 6. **login.html** (5.8 KB) 🔑 STAFF LOGIN
**Purpose:** Staff Authentication Portal
**Location:** Root folder
**Key Features:**
- Username field
- Password field
- Remember Me checkbox
- Login button
- Demo credentials display
- Role-based redirect (after login)
- Error message handling
- Inline JavaScript handling

**Access URL:** `http://localhost/acamms/login.html`

**Default Credentials:**
- Username: `admin`
- Password: `Admin@123456`

**Sidebar Information:**
- Feature list
- System capabilities
- Quick start guide

---

### 7. **dashboard.html** (8.2 KB) 📊 OPERATIONS DASHBOARD
**Purpose:** Real-Time Staff Dashboard
**Location:** Root folder
**Key Features:**
- Sticky left navigation (250px)
  - Links to: Dashboard, Analytics, Reports, Users, Settings
- 4 Counter Cards:
  - Total Visitors
  - Active Visitors
  - Vehicles Onsite
  - Exits Today
- Search Bar + Status Filter
- 3 Tabs:
  - Active Visitors (table view)
  - Recent Activities (log view)
  - Peak Hours (Chart.js chart)
- Exit Modal Dialog
- Chart.js integration
- Auto-refresh every 30 seconds
- Last Update timestamp

**Access URL:** `http://localhost/acamms/dashboard.html` (requires login)

**Key Interactions:**
- Real-time counter updates
- Search visitors by name/reference
- Filter by status
- Mark visitor exit
- View detailed activities
- Peak hours visualization

---

### 8. **analytics.html** (6.8 KB) 📈 ANALYTICS DASHBOARD
**Purpose:** Advanced Analytics & Trending
**Location:** Root folder
**Key Features:**
- Date range picker (from/to)
- Generate button
- Chart.js visualizations:
  1. Visitor Trends (Last 30 Days) - Line chart
  2. Peak Hours Today - Bar chart
  3. Visit Purpose Distribution - Doughnut chart
  4. Vehicle Types - Horizontal bar chart
- Top 10 Companies table
- Statistics Summary (4 stat boxes):
  - Total Visitors
  - Average Duration
  - Unique Companies
  - Peak Hour

**Access URL:** `http://localhost/acamms/analytics.html` (requires login)

**Chart Types:**
- Line chart (trends)
- Bar charts (hourly/types)
- Doughnut chart (distribution)
- Statistics boxes

---

### 9. **reports.html** (5.1 KB) 📋 REPORT GENERATION
**Purpose:** Generate & Export Reports
**Location:** Root folder
**Key Features:**
- Report Type selector:
  - Daily Report
  - Weekly Report
  - Monthly Report
  - Custom Date Range
- Date From/To pickers
- Export Format selector:
  - PDF Document
  - Excel Spreadsheet
  - CSV File
- Generate button
- Recent Reports table:
  - Date, Type, Format, Download link

**Access URL:** `http://localhost/acamms/reports.html` (requires login)

**Export Capabilities:**
- PDF export
- Excel export (.xlsx format)
- CSV export (multi-section)

**Report Sections:**
- Summary statistics
- Purpose breakdown
- Company breakdown
- Visitor details table

---

### 10. **users.html** (6.4 KB) 👥 USER MANAGEMENT
**Purpose:** User Administration & Role Management
**Location:** Root folder
**Key Features:**
- Users table:
  - Name, Email, Phone, Role, Status, Actions
- Add New User button
- User CRUD Operations:
  - Add user modal
  - Edit user
  - Delete user
- Role assignment:
  - Security Officer
  - Supervisor
  - Operations Manager
  - Administrator
- User status management
- Search & pagination

**Access URL:** `http://localhost/acamms/users.html` (requires admin/manage_users permission)

**Modal Features:**
- Full Name input
- Email input
- Phone input
- Role dropdown
- Password field
- Save/Cancel buttons

---

### 11. **settings.html** (11 KB) ⚙️ SYSTEM CONFIGURATION
**Purpose:** System Settings & Configuration
**Location:** Root folder
**Key Features:**
- Tab Navigation:
  1. General Settings
  2. Security Settings
  3. Email Configuration
  4. Feature Toggles

**General Tab:**
- Company Name
- Location
- Phone
- Email

**Security Tab:**
- Session Timeout (minutes)
- Correction Window (minutes)
- Failed Login Attempts
- Lockout Duration

**Email Tab:**
- SMTP Host
- SMTP Port
- SMTP Username
- SMTP Password
- From Email Address

**Features Tab:**
- Enable Visitor Registration (toggle)
- Enable Vehicle Tracking (toggle)
- Enable QR Code Generation (toggle)
- Enable Visitor Feedback (toggle)
- Enable Analytics Dashboard (toggle)

**Access URL:** `http://localhost/acamms/settings.html` (requires admin role)

---

### 12. **review.html** (14 KB) ⭐ FEEDBACK FORM
**Purpose:** Visitor Feedback & Rating System
**Location:** Root folder
**Key Features:**
- Reference Number input (optional)
- Email Address input (optional)
- 6-Dimension Star Rating System:
  1. Overall Experience
  2. Facilities & Cleanliness
  3. Safety & Security
  4. Staff Professionalism
  5. Registration Process
  6. Communication & Clarity
- Comments section (max 2000 chars)
- Character counter
- Submit Feedback button
- Success message
- Info cards explaining importance

**Access URL:** `http://localhost/acamms/review.html`

**Star Rating Features:**
- Interactive hover effects
- Click to select rating
- Visual feedback (stars turn yellow/gold)
- Hidden input storage
- Validation before submit

**Success Response:**
- Thank you message
- Confirmation text
- Return to home button

---

## PLUS: 13th FILE - Tutorial

### **ACAMMS_Tutorial.html** (25 KB)
**Purpose:** Complete Deployment & Installation Guide
**Location:** Root folder
**Key Features:**
- Table of contents
- 10 detailed sections
- Step-by-step instructions
- Code examples
- Folder structure diagrams
- Troubleshooting guide
- Print-friendly styling
- CSS styling included

**Access URL:** Open directly in browser (no server needed)

---

## QUICK NAVIGATION MAP

```
PUBLIC PAGES (No Login Required)
├── index.html ...................... Homepage
├── about.html ...................... About company
├── services.html ................... Services
├── access-policy.html .............. Policies
├── request-access.html ............. Visitor registration
├── review.html ..................... Feedback form
└── login.html ...................... Staff login

ADMIN/STAFF PAGES (Login Required)
├── dashboard.html .................. Operations dashboard
├── analytics.html .................. Analytics & charts
├── reports.html .................... Report generation
├── users.html ...................... User management
└── settings.html ................... System configuration

EDUCATIONAL
└── ACAMMS_Tutorial.html ............ Installation guide
```

---

## FILE SIZE SUMMARY

| File | Size | Type | Purpose |
|------|------|------|---------|
| index.html | 9.1 KB | Public | Homepage |
| about.html | 18 KB | Public | Company info |
| services.html | 19 KB | Public | Services listing |
| access-policy.html | 18 KB | Public | Policies |
| request-access.html | 14 KB | Public | Visitor form |
| login.html | 5.8 KB | Public | Staff login |
| dashboard.html | 8.2 KB | Admin | Operations |
| analytics.html | 6.8 KB | Admin | Analytics |
| reports.html | 5.1 KB | Admin | Reports |
| users.html | 6.4 KB | Admin | User mgmt |
| settings.html | 11 KB | Admin | Config |
| review.html | 14 KB | Public | Feedback |
| ACAMMS_Tutorial.html | 25 KB | Guide | Tutorial |
| **TOTAL** | **178 KB** | — | — |

---

## DIRECTORY STRUCTURE

```
/mnt/user-data/outputs/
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
├── ACAMMS_Tutorial.html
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
├── database/
│   └── database_schema.sql
├── docs/
│   ├── README.md
│   ├── INSTALL.md
│   ├── CHANGELOG.md
│   ├── ACAMMS_SRS_Architecture.md
│   └── PROJECT_SUMMARY.md
├── .htaccess
└── [Configuration files]
```

---

## HOW TO ORGANIZE THEM

When you set up your XAMPP installation:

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
├── review.html
└── [other files in folders]
```

All 12 HTML files go in the ROOT of the acamms folder!

---

## VERIFICATION CHECKLIST

Check all files exist:

- [ ] index.html ✓
- [ ] about.html ✓
- [ ] services.html ✓
- [ ] access-policy.html ✓
- [ ] request-access.html ✓
- [ ] login.html ✓
- [ ] dashboard.html ✓
- [ ] analytics.html ✓
- [ ] reports.html ✓
- [ ] users.html ✓
- [ ] settings.html ✓
- [ ] review.html ✓

**Total: 12 Files** ✅

---

**Created:** August 9, 2026
**Version:** 1.0.0
**Status:** Complete & Ready

