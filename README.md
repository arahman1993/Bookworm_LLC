# BookWorm LLC — Bookstore Database Management System

A role-based Bookstore Database Management System (DBMS) web application built with **PHP 8.3**, **MariaDB / MySQL**, and **Bootstrap**, originally created as a team software engineering project (`COMP 5423: Software Engineering Processes`, Fall 2020) and modernized for security, PHP 8 compatibility, and one-command Docker execution.

---

## Screenshots

| Manager Dashboard | Inventory Management |
| :---: | :---: |
| ![Manager Dashboard](docs/screenshots/manager-dashboard.png) | ![Inventory Management](docs/screenshots/inventory.png) |

| Monthly Audit Report | Catalog Search |
| :---: | :---: |
| ![Monthly Audit Report](docs/screenshots/audit-report.png) | ![Catalog Search](docs/screenshots/search.png) |

<details>
<summary>View Login Screen</summary>

![Employee Login](docs/screenshots/login.png)

</details>

---

## Features by Role

| Capability | Manager (`M`) | Employee (`B`) | Customer (`C`) |
| :--- | :---: | :---: | :---: |
| Role-specific dashboard & live KPIs | ✅ | ✅ | ✅ |
| Search catalog by Title, ISBN, Author, or Genre | ✅ | ✅ | ✅ |
| Record in-store sales (assignable to customer or walk-in `C00`) | ✅ | ✅ | — |
| Place online book orders (logged under customer & online sentinel `E00`) | — | — | ✅ |
| View personal recent purchase history | — | — | ✅ |
| View inventory, add new books, and update stock counts | ✅ | ✅ | — |
| Generate monthly revenue & transaction audit reports | ✅ | — | — |
| View employee directory & onboard staff by branch | ✅ | — | — |

---

## Database Schema (ER Diagram)

The relational database ([`database/BookwormLLC.sql`](database/BookwormLLC.sql)) models a small bookstore across five normalized InnoDB tables with foreign-key constraints:

```mermaid
erDiagram
    Branch ||--o{ Employee : employs
    Book ||--o{ Transactions : sold_in
    Customer ||--o{ Transactions : places
    Employee ||--o{ Transactions : processes

    Branch {
        char(3) BID PK
        varchar(30) city
        int zip
        varchar(40) street
    }

    Employee {
        char(3) EID PK
        varchar(15) fname
        varchar(15) lname
        char(1) type "M=Manager, B=Employee, N=Online"
        decimal salary
        varchar(20) phone
        char(3) BID FK
    }

    Book {
        char(10) ISBN PK
        varchar(50) title
        varchar(30) Author
        varchar(30) Publisher
        varchar(45) Edition
        decimal price
        smallint count
        varchar(30) genre
    }

    Customer {
        char(3) CID PK
        varchar(15) fname
        varchar(15) lname
        varchar(30) city
        int zip
        varchar(20) phone
    }

    Transactions {
        varchar(10) TID PK
        char(10) ISBN FK
        char(3) CID FK
        char(3) EID FK
        date date
    }
```

**Sentinel records in seed data:**
- `Customer.CID = 'C00'` (`Unregistered Customer`) represents walk-in in-store purchases.
- `Employee.EID = 'E00'` (`Online User`, `type = 'N'`) represents self-service online customer purchases. Both sentinel accounts are blocked from signing in through the login portals.

---

## Tech Stack

- **Backend:** PHP 8.3 (`mysqli` prepared statements & transactions)
- **Database:** MariaDB 10.11 / MySQL (InnoDB, `utf8mb4`)
- **Frontend:** Server-rendered HTML5, Bootstrap 4.6, custom CSS, vanilla JavaScript (native `<dialog>`)
- **Containerization:** Docker & Docker Compose (`php:8.3-apache` + `mariadb:10.11`)

---

## Quick Start

### Option 1: Docker Compose (Recommended)

Requires [Docker](https://docs.docker.com/get-docker/) with Compose v2.

```bash
git clone https://github.com/arahman1993/Bookworm_LLC.git
cd Bookworm_LLC
docker compose up --build
```

MariaDB automatically imports [`database/BookwormLLC.sql`](database/BookwormLLC.sql) on first startup. Once healthy, open:

- **Employee / Manager Portal:** `http://localhost:8080/index.php`
- **Customer Portal:** `http://localhost:8080/customerLogin.php`

To reset the database back to the initial seed state:

```bash
docker compose down -v && docker compose up --build
```

### Option 2: Local Apache + MySQL / XAMPP

1. Create a database named `BookwormLLC` and import [`database/BookwormLLC.sql`](database/BookwormLLC.sql).
2. Copy [`config.example.php`](config.example.php) to `config.php` and update your local database credentials.
3. Point your Apache virtual host (or PHP built-in server) at the `public/` directory:

```bash
php -S localhost:8080 -t public
```

---

## Demo Credentials

Inputs are **case-sensitive** and match the seeded rows in [`database/BookwormLLC.sql`](database/BookwormLLC.sql):

| Role | Portal | First Name | Last Name |
| :--- | :--- | :--- | :--- |
| **Manager** | Employee Login (`/index.php`) | `Kyle` | `Smith` |
| **Employee** | Employee Login (`/index.php`) | `Randy` | `Lee` |
| **Customer** | Customer Login (`/customerLogin.php`) | `John` | `Doe` |
| **Customer** | Customer Login (`/customerLogin.php`) | `Sally` | `Hill` |

---

## Project Structure

```text
Bookworm_LLC/
├── database/
│   └── BookwormLLC.sql       # Relational schema, FK constraints, and seed data
├── docs/
│   └── screenshots/          # Live UI screenshots
├── public/                   # Web document root
│   ├── assets/
│   │   ├── app.css           # Accessible layout, responsive tables, modal styles
│   │   └── app.js            # Native <dialog> interactions for inventory updates
│   ├── index.php             # Employee & Manager login
│   ├── customerLogin.php     # Customer login
│   ├── logout.php            # CSRF-protected POST logout
│   ├── dashboardM.php        # Manager dashboard
│   ├── dashboardB.php        # Employee dashboard
│   ├── dashboardC.php        # Customer dashboard & recent orders
│   ├── bookpurchase.php      # In-store sales (Manager / Employee)
│   ├── purchasebookcustomer.php # Online purchases (Customer)
│   ├── search.php            # Unified catalog search (GET, allowlisted columns)
│   ├── inventory.php         # Catalog listing, add book, & stock count updates
│   ├── employees.php         # Staff directory & onboarding (Manager only)
│   └── audit.php             # Monthly sales & revenue reports (Manager only)
├── src/
│   ├── db.php                # Shared mysqli connection & transaction ID generator
│   ├── auth.php              # Session management, RBAC guards, HTML escaping
│   ├── csrf.php              # CSRF token generation & verification
│   └── layout.php            # Shared navigation header & footer templates
├── config.example.php        # Non-Docker local DB config template
├── Dockerfile                # PHP 8.3 Apache image with mysqli
├── docker-compose.yml        # App + MariaDB stack with auto-seeding
└── LICENSE                   # MIT License
```

---

## Modernization & Security Improvements

Compared to the original 2020 classroom submission, this showcase version resolves key engineering and security issues while keeping the authentic PHP + MySQLi + Bootstrap stack and 5-table schema:

- **Parameterized Queries Everywhere:** Eliminated SQL injection vectors in catalog search (with strict column allowlisting), inventory updates, and monthly audit filtering.
- **Server-Side Role Enforcement (RBAC):** Protected every dashboard and feature route with `require_roles()` returning HTTP `403` for unauthorized role access, and blocked sentinel accounts (`E00`, `C00`) from signing in.
- **CSRF & XSS Protection:** Added per-session CSRF tokens on all state-changing `POST` forms and consistent `htmlspecialchars` output escaping.
- **Atomic Sales Transactions:** Wrapped stock decrements (`WHERE ISBN = ? AND count > 0`) and `Transactions` inserts inside database transactions, and widened `Transactions.TID` to `varchar(10)` with monotonic ID generation.
- **PHP 8.3 & Accessible UI:** Fixed legacy PHP 7 bugs (e.g., unquoted `M` constant, output before headers), added navigation & logout, and replaced `window.prompt()` with a native `<dialog>` modal.

### Scope Notes
- To stay faithful to the original 5-table DBMS schema, authentication uses first/last name lookup against `Employee` and `Customer` rather than adding password hash columns. A production deployment would add email/password authentication with `password_hash()`.
- `Transactions` does not store a unit-price snapshot at sale time, so monthly audit revenue totals reflect current `Book.price` values.
- `Branch` and `Customer` creation/editing remain schema-level (seeded via SQL) rather than full admin CRUD pages.

---

## Original Team (Fall 2020)

- Muhammad Ghazi *(Team Lead)*
- Ahmadur Rahman
- Umair Malik
- Jamil Ahmed
- Bernard Nyarko
- Ifeanyi Okoye
- Uchenna Nwanyanwu

---

## License

This project is licensed under the MIT License — see [`LICENSE`](LICENSE) for details.
