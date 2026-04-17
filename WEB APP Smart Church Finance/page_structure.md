# ICC Tithe System - Page Structure

This document outlines the page structure for the Church Finance Management System, categorized by user roles (Member, Staff, and Admin).

## ⛪ Member Features (Frontend)

Accessible to users with the `member` role.

- **My Giving History**: View past tithes and offerings.
- **Pledge Tracking**: Monitor progress on building fund or special seeds.
- **Member Profile**: Update personal details, phone, and address.
- **Online Contribution**: Link to external giving platforms or internal recording.

---

## 🏛️ Finance & Admin Pages (Dashboard)

Common workspace but with restricted views based on the `role`.

### Shared Pages (Staff & Admin)

- **Dashboard Overview**: Summary of collections by fund, contributions by category, and monthly expenses.
- **Collection Console**: Real-time recording for on-site tithes and offerings (Cash/GCash/Check).
- **Church Funds**: List all funds (Tithes, Offering, Building, Mission), update descriptions, and view current totals.
- **Contribution History**: Manage all recorded member contributions and issue receipts.
- **Expense Tracking**: Record and monitor church expenditures (Bills, Salaries, Maintenance).

### Admin Exclusive Pages

- **Member & Staff Management**: Add/Edit/Remove members and finance staff.
- **Financial Reports**: Detailed revenue/expense charts, fund balance tracking, and audit trails.
- **System Settings**: Church name, address, currency, and collection categories.
- **Activity Audit**: Track every collection entry or modification.

---

## 🛠️ Sidebar Implementation (`sidebar.php`)

The sidebar uses conditional logic to focus on church finance operations.

```php
<ul class="nav">
    <!-- Common for both Admin/Staff -->
    <li><a href="index.php">Dashboard</a></li>
    <li><a href="collections.php">Collection Console</a></li>
    <li><a href="funds.php">Church Funds</a></li>
    <li><a href="contributions.php">Contributions</a></li>
    <li><a href="expenses.php">Expenses</a></li>

    <?php if ($_SESSION['role'] == 'admin'): ?>
        <!-- Admin Only -->
        <li class="header">Administration</li>
        <li><a href="users.php">Manage Members/Staff</a></li>
        <li><a href="reports.php">Financial Reports</a></li>
        <li><a href="settings.php">System Settings</a></li>
    <?php endif; ?>

    <li><a href="logout.php">Logout</a></li>
</ul>
```

### Role Summary Table

| Feature           | Member | Staff | Admin |
| :---------------- | :----: | :---: | :---: |
| View Own Giving   |   ✅   |  ✅   |  ✅   |
| Record Collection |   ❌   |  ✅   |  ✅   |
| Manage Funds      |   ❌   |  ✅   |  ✅   |
| Record Expenses   |   ❌   |  ✅   |  ✅   |
| Manage Users      |   ❌   |  ❌   |  ✅   |
| View Audit Logs   |   ❌   |  ❌   |  ✅   |
