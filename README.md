# DriveFlow — Vehicle Rental Management System

**Course:** CS06 — Object-Oriented Programming  
**Group:** Group 02  
**Members:**
- **Josh Reedjie Rico Benaning** (`@sjrrbenaning-design`) — User Management & RBAC, Vehicle Categories, Fleet Inventory, Fleet Utilization Report
- **Lenard Condino Sasi** (`@Lenard-Repo`) — Customer Management, Eligibility Rules, Rental Contract Lifecycle, OOP Pricing Hierarchy
- **Mark Andrey Lebaquin Sta. Romana** (`@dreyxzy`) — Return Inspections, Late/Damage Penalties, Polymorphic Payment Processors, Revenue Report, Audit Trail

---

## Architecture & OOP Highlights

- **Encapsulation:** Domain models (`Vehicle`, `Customer`, `RentalContract`, `ReturnInspection`, `Payment`, `User`) and immutable `PaymentResult` guard state transitions and throw `DomainRuleException` on invariant violations.
- **Abstraction:** Abstract class `RentalRatePolicy` defines shared rate calculation templates; `PaymentProcessorInterface` and `ReportGeneratorInterface` decouple services and controllers from concrete implementations.
- **Inheritance:** `StandardDailyRatePolicy`, `WeeklyDiscountRatePolicy`, and `CorporateRatePolicy` extend `RentalRatePolicy`; `DomainRuleException` extends `\DomainException`.
- **Polymorphism:** `RatePolicyFactory` dynamically selects pricing strategies; `PaymentService` dispatches across `CashPaymentProcessor`, `BankTransferPaymentProcessor`, and `CardPaymentProcessor`; report controllers invoke `FleetUtilizationReportGenerator` and `RevenueReportGenerator` through `ReportGeneratorInterface`.

---

## System Diagrams

- **Entity-Relationship Diagram (ERD):** `docs/diagrams/erd.png`
- **UML Class Diagram:** `docs/diagrams/uml-class-diagram.png`

---

## Local Setup

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

### Seeded Demo Accounts (`password` for all accounts)

| Role  | Name                     | Email                        | Staff ID     |
|-------|--------------------------|------------------------------|--------------|
| Admin | Josh Reedjie Benaning    | `admin@vehiclerental.test`   | GRP02-ADMIN  |
| Staff | Lenard Sasi              | `staff@vehiclerental.test`   | GRP02-STAFF1 |
| Staff | Mark Andrey Sta. Romana  | `agent@vehiclerental.test`   | GRP02-STAFF2 |

---

## Running Tests

```bash
php artisan test --compact
```
