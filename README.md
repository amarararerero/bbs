# 🍔 Boss Burger Solo (BBS) Food Sales System

[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.0-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)
[![JavaScript](https://img.shields.io/badge/JavaScript-ES6-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)
[![PayPal Integration](https://img.shields.io/badge/PayPal-Sandbox_API-003087?style=for-the-badge&logo=paypal&logoColor=white)](https://developer.paypal.com/)

Self-ordering and management system built for **Boss Burger Solo**. It handles customer ordering, kitchen status tracking, cashier POS checkouts, and sales reports. 

---

## 📸 System Identity
<div align="center">

  <h3>🍔 Boss Burger Solo (BBS) 🍟</h3>
  <p><i>"Eat Big • Eat Cheap • Eat Premium"</i></p>
</div>

---

## 📌 Table of Contents
1. [Modules](#-modules)
2. [Process Flow](#-process-flow)
3. [Tech Stack](#-tech-stack)
4. [Folder Structure](#-folder-structure)
5. [Database ERD](#-database-erd)
6. [Local Setup](#-local-setup)
7. [Roadmap](#-roadmap)
8. [Contributors](#-contributors)
9. [Future Updates](#-future-updates)

---

## ⚙️ Modules

Access levels are split into three user roles:

### 1. 🛒 Customer Self-Ordering Portal (`/customer`)
* **Menu Board:** Browse categories such as Gourmet Burgers, Roti John, Western Grills, and Drinks, with pricing and signature dishes highlighted.
* **Cart Updates:** Add or remove items using AJAX without refreshing the page.
* **Order Remarks:** Input details such as "Less Ice" or "Taknak Bawang" for the kitchen.
* **Payment Gateways:** Supports PayPal Sandbox payments and manual cash billing.
* **Status Tracking:** Watch status progress from Pending to Preparing, Ready, and Completed.

### 2. 🍳 Staff POS & Kitchen (`/staff`)
* **Order Board:** View order lists, dining type (Dine-in or Takeaway), items, customer details, and elapsed prep time.
* **Status Updates:** Click to advance orders using Fetch API with dynamic card animations.
* **Manage Menu:** Add or edit menu details, prices, images, and signature highlights.

### 3. 📊 Manager Dashboard (`/manager`)
* **Sales Metrics:** View daily sales, overall revenues, and total order counts.
* **Invoice Logs:** Inspect sales logs, timestamps, payment method details, and total amounts.
* **Staff Accounts:** Add and edit employee accounts and change roles.

---

## 🔄 Process Flow

System interaction flow between the Customer, Staff POS, and Manager Dashboard:

```mermaid
flowchart TD
    subgraph Customer Portal [Customer Portal]
        C1[Browse Menu & Select Category] --> C2[Add Items to Cart]
        C2 --> C3[AJAX Update Cart/Remarks]
        C3 --> C4[Checkout: Pay via PayPal or Select Cash]
    end

    subgraph Staff POS Station [Staff POS & Kitchen Station]
        S1[View Pending Orders on Live Board] --> |Start Cooking| S2[Status: Preparing]
        S2 --> |Mark Ready| S3[Status: Ready for Pickup / Table Delivery]
        S3 --> |Complete Order| S4[Complete Transaction & Generate Invoice]
    end

    subgraph Manager Dashboard [Manager Dashboard]
        M1[Monitor Real-time Sales Revenue]
        M2[Manage Menu Items & Prices]
        M3[Manage Employee Roles & Profiles]
    end

    C4 --> |New Order Entry| S1
    S4 --> |Write to Sales Ledger| M1
```

---

## 🛠️ Tech Stack

* **Backend:** PHP 8.2+
  * Database: Uses PHP Data Objects (PDO) with prepared statements to prevent SQL injections.
  * Security: Sessions validation checks role clearance before viewing dashboards.
* **Database:** MySQL 8.0 / MariaDB
  * Relational Schema: Configured with foreign keys and CASCADE constraints to keep records clean.
* **Frontend:** HTML5, CSS3, & Tailwind CSS (Utility CDN)
  * Layout: Dark-mode UI styled using Tailwind.
  * Includes: Uses reusable elements such as [sidebar.php](file:///c:/xampp/htdocs/bbs/shared/sidebar.php) to avoid code duplication.
  * Icons: Phosphor Icons library.
* **AJAX / Integration:**
  * AJAX: Fetch API calls handle cart alterations and background status updates.
  * Checkout: PayPal sandbox API configures and validates mock payments.

---

## 📁 Folder Structure

```bash
bbs/
├── assets/                    # Assets and db setup
│   ├── css/
│   │   └── style.css          # Main layout stylesheet
│   ├── image/
│   │   └── logo.png           # System logo image
│   ├── items/                 # Uploaded food item thumbnails
│   ├── config.php             # Session management and common helpers
│   └── db.php                 # PDO database configuration
├── customer/                  # Customer ordering features
│   ├── ajax_cart.php          # Cart actions
│   ├── confirm_order.php      # Checkout invoice & payment
│   ├── track_status.php       # Live order tracker
│   └── view_menu.php          # Self-ordering menu
├── staff/                     # Kitchen/POS views
│   ├── edititem.php           # Add/edit single food item
│   ├── editmenu.php           # Inventory list management
│   └── pos.php                # Live kitchen POS
├── manager/                   # Analytics and controls
│   ├── dashboard.php          # Overall sales statistics
│   └── sale.php               # Detailed invoice logs
├── shared/
│   └── sidebar.php            # Common office navigation panel
├── index.php                  # Customer landing entry page
├── login.php                  # Authenticator for patrons & staff
├── logout.php                 # End current session
└── bbs_food_sales_system.sql  # Database schema setup file
```

---

## 🗄️ Database ERD

```mermaid
erDiagram
    CUSTOMER {
        varchar Customer_Phone PK
        varchar Customer_Name
    }
    EMPLOYEE {
        varchar Employee_ID PK
        varchar Employee_Name
        varchar Employee_Contact
        varchar Employee_Role
    }
    MENU_CATEGORY {
        decimal Category_ID PK
        varchar Category_Name
    }
    MENU_ITEM {
        varchar Item_ID PK
        varchar Item_Name
        decimal Category_ID FK
        decimal Item_Price
        text Item_Description
        varchar Item_Image
        tinyint IS_Signature
    }
    ORDERS {
        varchar Order_ID PK
        datetime Order_Datetime
        varchar Order_Type
        varchar Customer_Phone FK
        varchar Employee_ID FK
        varchar Order_Status
    }
    ORDER_DETAIL {
        varchar Order_ID PK, FK
        varchar Item_ID PK, FK
        decimal Quantity
        decimal Subtotal
        varchar Remark
    }
    SALES {
        varchar Sales_ID PK
        varchar Order_ID FK
        datetime Sales_Datetime
        decimal Total_Sales_Amount
        string Payment_Method
    }

    MENU_CATEGORY ||--o{ MENU_ITEM : "categorizes"
    CUSTOMER ||--o{ ORDERS : "places"
    EMPLOYEE ||--o{ ORDERS : "manages"
    ORDERS ||--|{ ORDER_DETAIL : "contains"
    MENU_ITEM ||--o{ ORDER_DETAIL : "included_in"
    ORDERS ||--o| SALES : "records_in"
```

---

## 🚀 Local Setup

### Requirements
* XAMPP / WampServer (PHP 8.0+ & MySQL)
* A modern web browser

### Installation
1. Move the repository folder into your local web root:
   ```bash
   C:\xampp\htdocs\bbs
   ```
2. Set up database:
   * Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
   * Create database named `bbs_food_sales_system`
   * Import `bbs_food_sales_system.sql` from your project folder
3. Verify connection settings in [db.php](file:///c:/xampp/htdocs/bbs/assets/db.php):
   ```php
   $servername = "localhost";
   $username = "root";
   $password = "";
   $dbname = "bbs_food_sales_system";
   ```
4. Access the web app: [http://localhost/bbs](http://localhost/bbs)

---

## 📅 Roadmap

```mermaid
gantt
    title BBS Food Sales System Roadmap
    dateFormat  YYYY-MM-DD
    axisFormat  %b %d
    
    section Planning
    Requirements Definition     :active, p1, 2026-05-04, 2026-05-15
    
    section Design
    Database & Flow Mapping     :p2, 2026-05-16, 2026-06-01
    
    section Development
    System Programming & APIs   :p3, 2026-06-02, 2026-06-20
    
    section Testing
    Debugging & UAT             :p4, 2026-06-21, 2026-06-30
    
    section Closure
    Presentation & Deployment   :p5, 2026-07-01, 2026-07-10
```

---

## 👥 Contributors

<div align="center">
  <table>
    <tr>
      <td align="center">
        <a href="https://github.com/amarararerero">
          <img src="https://github.com/amarararerero.png" width="80px;" alt="amarararerero" style="border-radius: 50%;" />
          <br />
          <sub><b>amarararerero</b></sub>
        </a>
      </td>
      <td align="center">
        <a href="https://github.com/notyourstepdad">
          <img src="https://github.com/notyourstepdad.png" width="80px;" alt="notyourstepdad" style="border-radius: 50%;" />
          <br />
          <sub><b>notyourstepdad.</b></sub>
        </a>
      </td>
      <td align="center">
        <a href="https://github.com/kylokai">
          <img src="https://github.com/kylokai.png" width="80px;" alt="kylokai" style="border-radius: 50%;" />
          <br />
          <sub><b>kylokai</b></sub>
        </a>
      </td>
      <td align="center">
        <span>
          <img src="https://i.pinimg.com/736x/bc/fb/e7/bcfbe72ef4a6fca4d71c29a9be4978e0.jpg" width="80px;" alt="developer" style="border-radius: 50%; object-fit: cover; height: 80px;" />
          <br />
          <sub><b>z4kwan</b></sub>
        </span>
      </td>
    </tr>
  </table>
</div>

---
