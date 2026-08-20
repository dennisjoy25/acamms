# ACAMMS - Software Requirements Specification & System Architecture

**Dubai Shipbuilding & Engineering LLC**  
**Access Control & Asset Movement Management System**

---

## 1. EXECUTIVE SUMMARY

ACAMMS is an enterprise-grade, web-based visitor management, access control, and asset tracking platform designed for marine shipyard operations. It manages visitors, contractors, suppliers, employees, vehicles, equipment, and marine asset movements across dry dock, slipway, and jetty operations.

**Deployment Target:** XAMPP/Apache/Linux servers with PHP 7.4+ and MySQL 5.7+  
**Design Philosophy:** Premium, industrial, corporate aesthetic (Microsoft, Tesla, Apple, Siemens inspired)  
**Security Level:** Enterprise-grade with role-based access, audit logging, CSRF/XSS protection  

---

## 2. FUNCTIONAL REQUIREMENTS

### 2.1 Core Modules

| Module | Purpose | Users |
|--------|---------|-------|
| **Home** | Landing page with hero, stats, announcements | Public |
| **Visitor Registration** | Capture visitor details, generate reference | Public |
| **Vehicle Registration** | Track vehicles entering facility | Public |
| **Access Policy** | PPE, safety, photography rules (downloadable PDF) | Public |
| **Security Dashboard** | Live occupancy, activity, real-time counters | Security Officers+ |
| **Exit Management** | Mark visitor departure, track duration | Security Officers+ |
| **Review System** | Optional feedback on visit experience | Public |
| **Reports** | Daily/Weekly/Monthly PDF/Excel/CSV exports | Operations Manager+ |
| **Analytics** | Peak hours, contractor trends, vessel stats | Operations Manager+ |
| **User Management** | Create/edit/delete users, assign roles | Administrator+ |
| **Audit Logs** | Track all system actions with timestamps | Administrator+ |
| **System Settings** | Configuration, notifications, alerts | Administrator+ |

### 2.2 Data Capture - Visitor Registration

**Required Fields:**
- Reference Number (auto-generated: DSBE-YYYYMMDD-HHMMSS-XXXX)
- Full Name
- Phone Number
- Email (optional)
- Nationality
- Company/Organization
- Purpose (dropdown: Meeting, Inspection, Delivery, Collection, Workshop, Slipway Up/Down, Jetty, Dry Dock, Emergency, Maintenance, Training, Other)
- Destination
- Arrival Mode
- Expected Duration
- Host Employee Name
- Visit Date (auto-filled)
- Arrival Time (auto-timestamp)
- Declaration Checkbox

**Unique Reference Format:**  
`DSBE-YYYYMMDD-HHMMSS-[XXXX]` where XXXX is sequential counter reset daily. System prevents collisions across multiple simultaneous registrations.

### 2.3 Data Capture - Vehicle Registration

**Fields:**
- Vehicle Type (Car, SUV, Pickup, Truck, Bus, Motorcycle, Forklift, Crane, Trailer, Other)
- Vehicle Registration/License Plate
- Driver License (optional)
- Driver Name
- Visitor Category (Employee, Contractor, Supplier, Visitor)
- Expected Duration
- Host Employee
- GPS Location (placeholder for future integration)

### 2.4 Data Capture - Vessel Details (Marine Operations)

**Fields:**
- Vessel Name / IMO / Registration Number
- Vessel Owner
- Vessel Length (meters)
- Service Type (Slipway Up/Down, Dry Dock, Jetty, Repair, Other)
- Remarks/Notes

### 2.5 Data Capture - Delivery/Collection

**Fields:**
- Item Category
- Description
- Quantity

### 2.6 Access Workflow

1. **Visitor submits form** → Client-side validation
2. **Server validates** → Duplicate check, rate limiting
3. **Generate reference** → DSBE-YYYYMMDD-HHMMSS-XXXX (collision-proof)
4. **Store in database** → Record all details + timestamp + IP address
5. **Confirmation page** → Display reference, QR code, visit summary
6. **1-minute correction window** → Allow visitor to correct details
7. **Email confirmation** (optional) → Send reference and access instructions
8. **Log any corrections** → Audit trail of changes

### 2.7 QR Code Generation

Every visitor receives:
- Unique QR code (encodes reference number)
- Reference number (text)
- Visit summary card (name, purpose, arrival time)
- Printable format

### 2.8 Security Dashboard

**Real-time Counters:**
- Visitors currently on-site
- Vehicles on-site
- Daily arrivals (cumulative)
- Departures (cumulative)
- Active contractors
- Slipway operations active
- Jetty operations active

**Features:**
- Search by reference, visitor name, company, phone, vehicle, purpose, date
- Filters by purpose, status (active/exited), date range
- Live activity feed (last 50 actions)
- Exit management interface (mark exit, record time, officer name, remarks)
- Automatic duration calculation

### 2.9 Reports & Analytics

**Report Types:**
- Daily summary (visitor count, vehicles, categories)
- Weekly trends (busiest days, peak hours)
- Monthly analytics (contractor frequency, peak periods)
- Custom date range reports
- Vessel service analytics (slipway ops, dry dock ops)
- Workshop activity reports

**Export Formats:** PDF, Excel (XLSX), CSV  
**Charts:** Bar, Line, Pie graphs for trend analysis

### 2.10 Review System

**Optional visitor feedback (post-visit):**
- Reference Number (optional lookup)
- Email (optional)
- Experience Rating (1-5 stars)
- Category ratings: Facilities, Safety, Staff, Process, Communication
- Comments/Feedback
- Submission timestamp
- Admin review dashboard (approve/delete reviews)

---

## 3. USER ROLES & PERMISSIONS

| Role | Permissions |
|------|-------------|
| **Public** | Register visitor, submit review, view access policy |
| **Security Officer** | View dashboard, mark exits, search, view logs (read-only) |
| **Supervisor** | All Security Officer + manage minor settings, generate daily reports |
| **Operations Manager** | All Supervisor + analytics, monthly reports, contractor management |
| **Administrator** | All Operations Manager + user management, system settings, audit logs, advanced configuration |
| **Managing Director** | Read-only access to all dashboards and reports |

---

## 4. NON-FUNCTIONAL REQUIREMENTS

### 4.1 Security

- **Authentication:** Username/password with role-based access control (RBAC)
- **Session Management:** 30-minute timeout, automatic logout
- **Password Security:** bcrypt hashing (cost factor 12), minimum 8 characters
- **CSRF Protection:** Token-based on all state-changing requests
- **XSS Prevention:** Output escaping, Content Security Policy headers
- **SQL Injection Prevention:** Prepared statements for all queries
- **Input Validation:** Whitelist-based validation on all inputs
- **Audit Logging:** Every action logged (user, timestamp, action, IP, result)
- **Secure Cookies:** HttpOnly, Secure, SameSite flags
- **Two-Factor Authentication:** Placeholder architecture for future implementation
- **Data Encryption:** Optional SSL/TLS for sensitive data in transit

### 4.2 Performance

- Page load time: <2 seconds
- Dashboard responsiveness: <1 second for all queries
- Report generation: <5 seconds for monthly reports
- Caching: Browser caching + server-side query caching
- Database indexing: All frequently searched columns indexed
- Lazy loading: Images and data tables load progressively
- Pagination: 50 records per page, AJAX loading
- Optimized SQL: Minimal queries per page, JOIN optimization

### 4.3 Scalability

- Database normalization (3rd normal form)
- Foreign key constraints
- Indexing strategy for growth
- Modular PHP architecture (no monolithic files)
- Stateless API design for future scaling
- Support for connection pooling

### 4.4 Reliability

- Error handling: Graceful degradation with user-friendly messages
- Database backups: Automated daily backups recommended
- Logging: Comprehensive error logging to files
- Data validation: Client + server validation
- Recovery procedures: Documented in INSTALL.md

### 4.5 Accessibility

- WCAG 2.1 AA compliance
- Semantic HTML (h1-h6, nav, main, article)
- ARIA labels on form fields
- Keyboard navigation support
- Color contrast 4.5:1 minimum
- Mobile-responsive layout

### 4.6 Responsiveness

- Desktop (1920px+)
- Laptop (1366px)
- Tablet (768px)
- Mobile (375px)
- Ultra-wide (2560px+)

---

## 5. SYSTEM ARCHITECTURE

```
┌─────────────────────────────────────────────────────────────┐
│                     CLIENT LAYER                             │
│  HTML5 | CSS3 | JavaScript ES6 | Responsive Layout          │
└──────────────────────┬──────────────────────────────────────┘
                       │ HTTPS
┌──────────────────────▼──────────────────────────────────────┐
│                  API LAYER (PHP)                             │
│  RESTful endpoints | Route handling | Request validation     │
├─────────────────────────────────────────────────────────────┤
│                  BUSINESS LOGIC LAYER                        │
│  Authentication | Authorization | Visitor management        │
│  Report generation | Analytics | Audit logging              │
├─────────────────────────────────────────────────────────────┤
│                 DATA ACCESS LAYER                            │
│  PDO prepared statements | Query builders | Transactions    │
└──────────────────────┬──────────────────────────────────────┘
                       │
┌──────────────────────▼──────────────────────────────────────┐
│              DATABASE LAYER (MySQL)                          │
│  Normalized schema | Indexes | Foreign keys | Audit tables  │
└─────────────────────────────────────────────────────────────┘
```

### 5.1 Technology Stack

- **Frontend:** HTML5, CSS3, Vanilla JavaScript (ES6)
- **Backend:** PHP 7.4+ (procedural with OOP patterns)
- **Database:** MySQL 5.7+ / MariaDB
- **Web Server:** Apache 2.4+ with mod_rewrite
- **Libraries:** 
  - QR Code generation (phpqrcode or similar)
  - PDF export (TCPDF or similar)
  - Chart.js for analytics visualization
  - Minimal jQuery for DOM manipulation (optional)

### 5.2 Directory Structure

```
ACAMMS/
├── index.html                    # Landing page
├── about.html                    # Company overview
├── services.html                 # Service showcase
├── access-policy.html            # Safety policies (downloadable)
├── request-access.html           # Visitor registration form
├── review.html                   # Feedback form
├── login.html                    # Security login
├── dashboard.html                # Security dashboard (logged in)
├── analytics.html                # Analytics & trends
├── reports.html                  # Report builder
├── users.html                    # User management (admin)
├── settings.html                 # System settings (admin)
│
├── assets/
│   ├── css/
│   │   ├── style.css             # Main global styles
│   │   ├── responsive.css        # Media queries
│   │   ├── dashboard.css         # Dashboard-specific
│   │   └── forms.css             # Form styling
│   │
│   ├── js/
│   │   ├── app.js                # Main app initialization
│   │   ├── request-access.js     # Form validation & submission
│   │   ├── dashboard.js          # Dashboard interactivity
│   │   ├── analytics.js          # Chart rendering
│   │   ├── utils.js              # Utility functions
│   │   └── api.js                # API client wrapper
│   │
│   └── images/
│       ├── logo.svg              # Company logo
│       ├── hero-bg.jpg           # Hero banner
│       ├── (generated backgrounds and ship/dock imagery)
│
├── php/
│   ├── config.php                # Database & app config
│   ├── db.php                    # Database connection (PDO)
│   ├── auth.php                  # Authentication class
│   ├── User.php                  # User management class
│   ├── Visitor.php               # Visitor management class
│   ├── Vehicle.php               # Vehicle management class
│   ├── Reference.php             # Reference number generation
│   ├── QRCode.php                # QR code generation
│   ├── AuditLog.php              # Audit logging
│   ├── Report.php                # Report generation
│   ├── Analytics.php             # Analytics calculations
│   ├── Security.php              # Security utilities (CSRF, XSS)
│   │
│   ├── api/
│   │   ├── login.php             # POST: authenticate user
│   │   ├── logout.php            # POST: end session
│   │   ├── submit-visitor.php    # POST: register visitor
│   │   ├── mark-exit.php         # POST: mark visitor exit
│   │   ├── get-dashboard.php     # GET: dashboard data
│   │   ├── get-visitors.php      # GET: search/filter visitors
│   │   ├── get-reports.php       # GET: generate reports
│   │   ├── get-analytics.php     # GET: analytics data
│   │   ├── submit-review.php     # POST: visitor review
│   │   ├── get-users.php         # GET: user list (admin)
│   │   ├── update-user.php       # POST: update user (admin)
│   │   ├── delete-user.php       # POST: delete user (admin)
│   │   └── get-settings.php      # GET: system settings (admin)
│
├── database/
│   └── schema.sql                # Complete database schema
│
├── docs/
│   ├── README.md                 # Project overview & quick start
│   ├── INSTALL.md                # Deployment instructions
│   ├── CHANGELOG.md              # Version history
│   ├── API.md                    # API documentation
│   └── ARCHITECTURE.md           # Technical architecture details
│
└── config/
    └── .htaccess                 # Apache rewrite rules
```

---

## 6. DATABASE SCHEMA OVERVIEW

### Core Tables

**users** - System users with authentication  
**visitors** - Registered visitor records  
**vehicles** - Vehicle registrations  
**deliveries** - Delivery/collection items  
**vessels** - Marine asset records  
**reviews** - Visitor feedback  
**audit_logs** - System activity tracking  
**sessions** - Active session management  
**settings** - System configuration  

**Normalization:** 3rd Normal Form (3NF)  
**Relationships:** Foreign keys on all related tables  
**Audit Trail:** Created/updated timestamps + user tracking on core tables  
**Indexing:** Primary key + foreign key + frequently searched columns (name, phone, date, status)  

---

## 7. SECURITY MEASURES

### 7.1 Authentication & Authorization
- Bcrypt password hashing (cost 12)
- Role-based access control (RBAC)
- Session tokens with expiration
- Login attempt rate limiting (5 attempts/15 minutes)

### 7.2 Input/Output Handling
- Prepared statements (all database queries)
- Whitelist input validation
- HTML entity escaping on output
- File upload validation (if enabled)

### 7.3 HTTP Security
- CSRF tokens on all forms
- Secure cookie flags (HttpOnly, Secure, SameSite=Strict)
- Content Security Policy headers
- X-Frame-Options: DENY
- X-Content-Type-Options: nosniff

### 7.4 Logging & Monitoring
- Audit log for all security-relevant actions
- Error logging to server (not displayed to users)
- Admin dashboard alerts for suspicious activity

---

## 8. DESIGN SYSTEM

### 8.1 Color Palette
- **Primary:** Maroon (#8B0000)
- **Secondary:** Emerald Green (#27AE60)
- **Neutral:** Black (#000000), White (#FFFFFF)
- **Accent:** Grey (#505050)
- **Error:** Red (#E74C3C)
- **Success:** Green (#27AE60)

### 8.2 Typography
- **Headlines:** Professional sans-serif (system default or web font)
- **Body:** High-contrast, readable sans-serif, 14-16px base size
- **Code:** Monospace for technical sections

### 8.3 Visual Elements
- Hero banner with animated gradient overlay
- Card-based layout for modules
- Minimal icon set (FontAwesome or inline SVGs)
- Smooth transitions (0.3s ease)
- Consistent padding & spacing (8px grid)

### 8.4 Photography & Imagery
- Real maritime shipyard photography
- Heavy equipment, dry dock, slipway operations
- UAE flag & maritime themes
- HD background images (generated/optimized for web)
- Animated transitions on page load

---

## 9. IMPLEMENTATION ROADMAP

### Phase 1 (MVP - Week 1)
- ✅ Database schema & tables
- ✅ Admin authentication (login/logout)
- ✅ Homepage with hero banner
- ✅ Visitor registration form
- ✅ Security dashboard (basic)
- ✅ Visitor search/filter

### Phase 2 (Week 2)
- ✅ Vehicle registration
- ✅ Exit management
- ✅ Daily/Weekly reports (PDF export)
- ✅ Analytics charts
- ✅ User management (CRUD)
- ✅ Audit logs

### Phase 3 (Week 3)
- ✅ Advanced analytics
- ✅ Review system
- ✅ Access policy page
- ✅ Email notifications
- ✅ System settings
- ✅ Mobile optimization

### Phase 4 (Future)
- Gate pass management
- QR code scanning interface
- Visitor badge printing
- Contractor induction module
- CCTV integration placeholder
- ANPR integration placeholder
- RFID access control placeholder
- Mobile app (native)
- REST API v1
- Cloud synchronization

---

## 10. DEPLOYMENT CHECKLIST

- [ ] PHP 7.4+ with mysqli/PDO extensions
- [ ] MySQL 5.7+ with InnoDB
- [ ] Apache with mod_rewrite enabled
- [ ] .htaccess properly configured
- [ ] Database schema imported
- [ ] Admin user created
- [ ] File permissions set (uploads folder writable)
- [ ] SSL certificate installed (recommended)
- [ ] Database backup procedure scheduled
- [ ] Error logging configured
- [ ] SMTP configured (for email notifications)

---

## 11. PERFORMANCE TARGETS

| Metric | Target | Measurement |
|--------|--------|-------------|
| Page Load | <2s | Lighthouse audit |
| Dashboard Query | <1s | MySQL query time |
| Report Generation | <5s | 1000+ records |
| Search Response | <500ms | 10,000+ visitor records |
| Database Size | <500MB | Year 1 projection |
| Concurrent Users | 50+ | Apache mod_php |

---

## 12. FUTURE EXTENSIBILITY

ACAMMS is designed with modular architecture enabling:
- Plugin system for custom modules
- Event-based architecture (visitor check-in/out events)
- REST API for mobile/third-party integration
- Webhook support for external systems
- Role customization system
- Custom field builder for forms
- Template system for reports
- Integration with ERP systems (SAP, Oracle, Dynamics)

---

**Document Version:** 1.0  
**Created:** August 2026  
**Status:** Ready for Development  
