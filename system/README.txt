==========================================================================
 DONOR-PROJECT MATCHING AND FUNDING ALLOCATION SYSTEM
 A Database-Driven Decision Support System for SDG-Aligned Donor Funding
 Allocation toward Women's Economic Empowerment
==========================================================================

 Asian University for Women - Database Management Systems (DBMS) Course
 Team: Khurshid Fayzi, Fahima, Parwana

 All names, amounts and records in the database are fictional sample
 data, made only for this course project. The sample data covers the
 years 2024, 2025 and 2026, so the year-wise reports can be compared.


--------------------------------------------------------------------------
 1. WHAT YOU NEED
--------------------------------------------------------------------------
 - XAMPP (Apache + MySQL/MariaDB, PHP 8.x)
 - A web browser
 - No internet connection is needed (no CDN, no external fonts).


--------------------------------------------------------------------------
 2. HOW TO RUN (3 steps)
--------------------------------------------------------------------------
 1) Copy the folder "donor_matching_system" into:   C:\xampp\htdocs\
 2) Open the XAMPP Control Panel and START "Apache" and "MySQL".
 3) Open this address in the browser:
        http://localhost/donor_matching_system/

 The database "donor_matching_db" is created AUTOMATICALLY the first time
 you open the website. The file database/donor_matching_db.sql is imported
 by includes/db.php. Nothing has to be done in phpMyAdmin.

 If the automatic setup does not work (for example, MySQL has a password):
   - Open http://localhost/phpmyadmin
   - Click "New", create a database named:  donor_matching_db
   - Select it, open the "Import" tab, choose
     database/donor_matching_db.sql and click "Go".
   - The MySQL login is set in includes/db.php
     (default: user "root", empty password).


--------------------------------------------------------------------------
 3. DEMO ACCOUNTS  (password for ALL accounts:  password )
--------------------------------------------------------------------------
 Role          Name shown            Email (login)
 ------------  --------------------  ---------------------------------
 Admin         Khurshid Fayzi        khurshid.fayzi@auw.edu.bd
 Donor         Ayesha Khan           ayesha.khan@globalwomen.org
               (Global Women Fund)
 Donor         Rahul Sharma          rahul.sharma@philanthropy.org
               (Education for All)
 Donor         Fatema Begum          fatema.begum@educationtrust.org
               (Future Skills Agency)
 Organization  Grameen Foundation    info@grameenfoundation.org
 Organization  Smile Foundation      contact@smilefoundation.org
 Organization  Hope Bangladesh       support@hopebangladesh.org

 New donors and organizations can also create an account on the
 "Register" page and log in right away.


--------------------------------------------------------------------------
 4. WHAT EACH ROLE SEES
--------------------------------------------------------------------------
 After login, the top bar greets the user by name ("Welcome, ...") with a
 role badge, and the menu shows only the items for that role.

 ADMIN - sees everything (8 menu items)
   Dashboard, Donors (+ Add Donor), Projects, Funding Opportunities,
   Applications, Matching & Allocation (only the admin can press
   "Allocate"), Disbursements & Outcomes (record payments and outcomes),
   Reports & Analytics with 4 charts (each with a table):
     1. Funds per Year: bars = money, line = number of projects,
        plus a pie of each year's share and co-funded projects
     2. Disbursements per Year: paid / scheduled money and the
        number of projects that received payments
     3. Funds by SDG: money and number of projects per SDG, plus a pie
        (each project counted under its primary SDG)
     4. Funding Progress: fully / partly / not yet funded projects

 DONOR - sees only its own data
   - Dashboard: own opportunities, applications received, total
     allocated, total paid out
   - My Profile (own donor details only)
   - Projects Seeking Funding (view only)
   - My Funding Opportunities (can add; the donor is filled in
     automatically)
   - Applications Received (applications sent to own opportunities)
   - My Matches (matches for this donor only, no Allocate button)
   - My Allocations & Disbursements (+ outcomes of projects it funded)
   HIDDEN: Donors list, Reports.

 ORGANIZATION - sees only its own data
   - Dashboard: own projects, own applications, funding received
   - My Projects (can add; the organization is filled in automatically)
   - Open Funding Opportunities (can apply with its own projects only)
   - My Applications
   - Disbursements & Outcomes of its own projects (can record outcomes)
   HIDDEN: Donors list, Matching, Reports.


--------------------------------------------------------------------------
 5. SECURITY
--------------------------------------------------------------------------
 - Real login: passwords are stored as hashes (password_hash /
   password_verify); a new session ID is made at login; Log Out destroys
   the session.
 - Two layers of protection:
     a) the menu shows only the allowed items, and
     b) every page checks the role, and every ?id= is checked for
        ownership. Opening a page that is not allowed shows an
        "Access Denied" card.
 - All values from users go through prepared statements, and all output
   is escaped with htmlspecialchars.
 - Saving forms (projects, opportunities, applications, registration,
   allocations, disbursements, outcomes) uses validation and transactions.


--------------------------------------------------------------------------
 6. TRY THE MAIN FEATURES
--------------------------------------------------------------------------
 - Log in as the admin, open "Matching & Allocation": two applications
   (100% match) can be funded with the "Allocate" button.
 - Log in as an organization, open "Open Funding Opportunities" and click
   "Apply".
 - Log in as a donor and type donors.php or reports.php in the address
   bar: you get "Access Denied".


--------------------------------------------------------------------------
 7. FOLDER STRUCTURE
--------------------------------------------------------------------------
 index.php                landing page (live numbers from the database)
 login.php / register.php / logout.php
 dashboard.php            numbers for the logged-in user
 donors.php, donor_details.php, add_donor.php
 projects.php, project_details.php, add_project.php
 funding.php, add_funding.php
 applications.php
 matching.php             match score (SDG 40, location 25, target
                          group 20, amount 15) and Allocate
 disbursements.php, add_disbursement.php, add_outcome.php
reports.php              4 charts + tables (admin only)
 includes/auth.php        session and role checks
 includes/db.php          database connection + automatic setup
 includes/header.php      top bar, welcome name, role menu
includes/footer.php
 includes/charts.php      draws the report charts as SVG (no internet)
 css/style.css            design (dark green + gold, mobile friendly)
 database/donor_matching_db.sql   15 tables + sample data


--------------------------------------------------------------------------
 8. RESET THE SAMPLE DATA
--------------------------------------------------------------------------
 In phpMyAdmin, delete (DROP) the database "donor_matching_db", then
 open the website again. It is rebuilt from database/donor_matching_db.sql.
s