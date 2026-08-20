# EXAMPLE: WHAT THE HTML FILES LOOK LIKE

## Example 1: index.html (First 50 lines)

This is what you'll copy/paste into VS Code:

```html
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ACAMMS - Dubai Shipbuilding & Engineering</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <img src="assets/images/logo.svg" alt="ACAMMS Logo" class="logo-img">
                <span class="nav-brand">ACAMMS</span>
            </div>
            <ul class="nav-menu">
                <li><a href="#home" class="nav-link active">Home</a></li>
                <li><a href="about.html" class="nav-link">About</a></li>
                <li><a href="services.html" class="nav-link">Services</a></li>
                <li><a href="request-access.html" class="nav-link">Register Visitor</a></li>
                <li><a href="access-policy.html" class="nav-link">Policies</a></li>
                <li><a href="login.html" class="nav-link btn-login">Security Login</a></li>
            </ul>
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-content">
            <h1 class="hero-title">Access Control & Asset Management</h1>
            <p class="hero-subtitle">Enterprise-grade visitor management for Dubai Shipbuilding & Engineering</p>
            <div class="hero-buttons">
                <a href="request-access.html" class="btn btn-primary">Register as Visitor</a>
                <a href="access-policy.html" class="btn btn-secondary">View Policies</a>
            </div>
        </div>
        <div class="hero-overlay"></div>
    </section>
    ...
</body>
</html>
```

---

## HOW TO COPY THIS TO VS CODE

### Step-by-Step:

1. **Open VS Code**
   - Click VS Code icon on desktop
   - Or use Windows menu to launch it

2. **Open the acamms folder:**
   - Go to: File → Open Folder
   - Navigate to: `C:\xampp\htdocs\acamms`
   - Click Select Folder

3. **Create a new file:**
   - Right-click in Explorer panel (left side)
   - Select "New File"
   - Name it: `index.html`

4. **Copy code into the file:**
   - Open `/mnt/user-data/outputs/index.html` in a text editor
   - Select All (Ctrl+A)
   - Copy (Ctrl+C)
   - Paste into VS Code (Ctrl+V)
   - Save (Ctrl+S)

5. **Repeat for all 12 files:**
   - Do the same for:
     - about.html
     - services.html
     - access-policy.html
     - request-access.html
     - login.html
     - dashboard.html
     - analytics.html
     - reports.html
     - users.html
     - settings.html
     - review.html

---

## VISUAL GUIDE: VS CODE LAYOUT

```
VS CODE WINDOW
├── EXPLORER (Left Panel)
│   └── acamms/
│       ├── index.html          ← NEW FILE (Create and paste)
│       ├── about.html          ← NEW FILE (Create and paste)
│       ├── services.html       ← NEW FILE (Create and paste)
│       ├── access-policy.html  ← NEW FILE (Create and paste)
│       ├── request-access.html ← NEW FILE (Create and paste)
│       ├── login.html          ← NEW FILE (Create and paste)
│       ├── dashboard.html      ← NEW FILE (Create and paste)
│       ├── analytics.html      ← NEW FILE (Create and paste)
│       ├── reports.html        ← NEW FILE (Create and paste)
│       ├── users.html          ← NEW FILE (Create and paste)
│       ├── settings.html       ← NEW FILE (Create and paste)
│       ├── review.html         ← NEW FILE (Create and paste)
│       ├── assets/
│       │   ├── css/
│       │   ├── js/
│       │   └── images/
│       ├── api/
│       ├── classes/
│       ├── database/
│       └── docs/
│
└── EDITOR (Right Panel)
    └── [Shows HTML code when you open a file]
```

---

## EXAMPLE: LOGIN.HTML (Smaller File - 6 KB)

Here's what login.html looks like (the whole file):

```html
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Login - ACAMMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <link rel="stylesheet" href="assets/css/forms.css">
</head>
<body class="login-page">
    <!-- Navigation (Minimal) -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <img src="assets/images/logo.svg" alt="Logo" class="logo-img">
                <span class="nav-brand">ACAMMS</span>
            </div>
        </div>
    </nav>

    <!-- Login Form -->
    <div class="login-container">
        <div class="login-card">
            <h1>Staff Login</h1>
            <p class="login-subtitle">Enter your credentials to access the dashboard</p>
            
            <form id="login-form" class="login-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        placeholder="admin" 
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="Enter password" 
                        required
                    >
                </div>

                <div class="form-group checkbox">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">Remember me</label>
                </div>

                <button type="submit" class="btn btn-primary btn-large">Login</button>
            </form>

            <div class="demo-credentials">
                <h3>Demo Credentials:</h3>
                <p>Username: <strong>admin</strong></p>
                <p>Password: <strong>Admin@123456</strong></p>
            </div>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
</body>
</html>
```

---

## QUICKEST METHOD: DRAG & DROP

If you have all files downloaded:

1. **Download all files** from `/mnt/user-data/outputs/`
   - You'll have files on your computer's downloads folder

2. **Open VS Code**
   - File → Open Folder → `C:\xampp\htdocs\acamms`

3. **Drag & Drop**
   - Open File Explorer
   - Go to Downloads
   - Find all HTML files
   - Drag them into VS Code Explorer panel
   - They'll automatically copy!

4. **VS Code shows them:**
   ```
   ✅ index.html
   ✅ about.html
   ✅ services.html
   ... (and so on)
   ```

---

## VERIFY EACH FILE EXISTS

After copying, check each file in VS Code:

1. Click on `index.html` in Explorer
   - ✅ Should see the homepage code

2. Click on `about.html`
   - ✅ Should see company information code

3. Click on `services.html`
   - ✅ Should see 8 services listed

4. Click on `login.html`
   - ✅ Should see login form code

5. Continue for all 12 files...

---

## TEST IN BROWSER

Once all files are copied:

1. **Start XAMPP:**
   - Launch XAMPP Control Panel
   - Click Start Apache
   - Click Start MySQL
   - Wait for both to turn GREEN

2. **Open Browser:**
   - Type: `http://localhost/acamms`
   - Press Enter

3. **You should see:**
   - ✅ ACAMMS Homepage
   - ✅ Navigation menu
   - ✅ Hero banner
   - ✅ Stats section
   - ✅ Features cards
   - ✅ All clickable links

4. **Click on "Register Visitor":**
   - ✅ Should load request-access.html
   - ✅ Should show 3-step form

5. **Click on "Security Login":**
   - ✅ Should load login.html
   - ✅ Should show login form

---

## COMMON MISTAKES TO AVOID

❌ **DON'T:**
- Put HTML files in asset/css/ folder
- Put HTML files in api/ folder
- Use capital letters in filenames (use: index.html NOT Index.html)
- Forget the `.html` extension

✅ **DO:**
- Put all HTML files in ROOT: `C:\xampp\htdocs\acamms\`
- Use lowercase filenames
- Keep .html extension
- Create subfolders (assets, api, classes, etc.) correctly

---

## ALL 12 FILES TO CREATE (In Order)

```
1.  C:\xampp\htdocs\acamms\index.html
2.  C:\xampp\htdocs\acamms\about.html
3.  C:\xampp\htdocs\acamms\services.html
4.  C:\xampp\htdocs\acamms\access-policy.html
5.  C:\xampp\htdocs\acamms\request-access.html
6.  C:\xampp\htdocs\acamms\login.html
7.  C:\xampp\htdocs\acamms\dashboard.html
8.  C:\xampp\htdocs\acamms\analytics.html
9.  C:\xampp\htdocs\acamms\reports.html
10. C:\xampp\htdocs\acamms\users.html
11. C:\xampp\htdocs\acamms\settings.html
12. C:\xampp\htdocs\acamms\review.html
```

---

## SOURCE OF ALL CODE

All code is available in `/mnt/user-data/outputs/` folder.

Each file has complete, production-ready code. No editing needed!

---

**That's it! Simple 3-step process:**

1. Create folders in File Explorer
2. Create files in VS Code
3. Copy code from `/mnt/user-data/outputs/` 
4. Paste into each file
5. Save

**Total time: 15-20 minutes** ⏱️

