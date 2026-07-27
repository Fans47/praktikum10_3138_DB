# Database Schema - Entity Relationship Diagram & SQL Queries

## 📊 Entity Relationship Diagram (Mermaid)

```mermaid
erDiagram
    USERS ||--o| ORGANIZERS : belongs_to
    USERS ||--o| ORGANIZERS : verifies
    ORGANIZERS ||--o{ USERS : has
    ORGANIZERS ||--o{ EVENTS : has
    ORGANIZERS ||--o{ TRANSACTIONS : has
    ORGANIZERS ||--o{ ORGANIZER_ANALYTICS : has
    ORGANIZERS ||--o{ ORGANIZER_PAYOUTS : has
    
    EVENTS ||--o| CATEGORIES : belongs_to
    EVENTS ||--o| ORGANIZERS : belongs_to
    EVENTS ||--o{ TRANSACTIONS : has
    EVENTS ||--o{ REVIEWS : has
    
    TRANSACTIONS ||--o| EVENTS : belongs_to
    TRANSACTIONS ||--o| ORGANIZERS : belongs_to
    TRANSACTIONS ||--o| REVIEWS : has
    
    REVIEWS ||--o| TRANSACTIONS : belongs_to
    REVIEWS ||--o| EVENTS : belongs_to

    ORGANIZER_ANALYTICS ||--o| ORGANIZERS : belongs_to
    ORGANIZER_PAYOUTS ||--o| ORGANIZERS : belongs_to
    ORGANIZER_PAYOUTS ||--o| USERS : approved_by

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role
        bigint organizer_id FK
        string organizer_role
        boolean is_active
        timestamp email_verified_at
        timestamp created_at
        timestamp updated_at
    }

    ORGANIZERS {
        bigint id PK
        string name UK
        string slug UK
        text description
        string logo_path
        string email UK
        string phone
        string address
        decimal total_revenue
        int total_events
        int total_tickets_sold
        enum status
        timestamp verified_at
        bigint verified_by FK
        timestamp created_at
        timestamp updated_at
    }

    EVENTS {
        bigint id PK
        bigint category_id FK
        bigint organizer_id FK
        string title
        text description
        datetime date
        string location
        decimal price
        int stock
        string poster_path
        timestamp created_at
        timestamp updated_at
    }

    TRANSACTIONS {
        bigint id PK
        bigint event_id FK
        bigint organizer_id FK
        string order_id
        string customer_name
        string customer_email
        string customer_phone
        decimal total_price
        decimal platform_fee
        decimal organizer_revenue
        string status
        string snap_token
        enum payout_status
        timestamp payout_date
        timestamp created_at
        timestamp updated_at
    }

    ORGANIZER_ANALYTICS {
        bigint id PK
        bigint organizer_id FK
        date analytics_date UK
        int new_events
        int total_events_active
        int tickets_sold
        decimal gross_revenue
        decimal platform_fees
        decimal net_revenue
        int page_views
        int unique_visitors
        decimal conversion_rate
        int successful_transactions
        int failed_transactions
        timestamp created_at
        timestamp updated_at
    }

    ORGANIZER_PAYOUTS {
        bigint id PK
        bigint organizer_id FK
        date period_start
        date period_end
        int transaction_count
        decimal gross_amount
        decimal platform_fees
        decimal net_amount
        string bank_name
        string account_number
        string account_holder
        enum status
        text notes
        bigint approved_by FK
        timestamp approved_at
        timestamp processed_at
        timestamp created_at
        timestamp updated_at
    }

    REVIEWS {
        bigint id PK
        bigint event_id FK
        bigint transaction_id FK
        string customer_name
        string customer_email
        int rating
        text comment
        timestamp created_at
        timestamp updated_at
    }

    CATEGORIES {
        bigint id PK
        string name
        string slug
        timestamp created_at
        timestamp updated_at
    }
```

---

## 🔗 Relationship Summary

| From | Relationship | To | Notes |
|------|-------------|-----|-------|
| **users** | belongs_to | organizers | User anggota organizer (nullable) |
| **users** | verifies | organizers | Superadmin yang verify organizer |
| **organizers** | has_many | users | HIMA punya banyak user anggota |
| **organizers** | has_many | events | HIMA buat banyak event |
| **organizers** | has_many | transactions | Semua transaksi event HIMA |
| **organizers** | has_many | organizer_analytics | Daily metrics HIMA |
| **organizers** | has_many | organizer_payouts | Payout history HIMA |
| **events** | belongs_to | organizers | Event milik HIMA |
| **events** | belongs_to | categories | Event punya category |
| **events** | has_many | transactions | Event punya banyak pembeli |
| **events** | has_many | reviews | Event punya banyak review |
| **transactions** | belongs_to | organizers | Transaksi untuk organizer |
| **transactions** | has_one | reviews | Transaksi bisa punya 1 review |

---

## 🔍 Common SQL Queries

### 1. Get Organizer Dashboard Stats
```sql
SELECT 
    o.id,
    o.name,
    o.total_revenue,
    o.total_events,
    o.total_tickets_sold,
    COUNT(DISTINCT e.id) as active_events,
    SUM(CASE WHEN t.status = 'completed' THEN t.organizer_revenue ELSE 0 END) as pending_revenue
FROM organizers o
LEFT JOIN events e ON e.organizer_id = o.id AND e.date >= NOW()
LEFT JOIN transactions t ON t.organizer_id = o.id AND t.payout_status = 'pending'
WHERE o.id = ?
GROUP BY o.id, o.name, o.total_revenue, o.total_events, o.total_tickets_sold;
```

### 2. Get Revenue Summary for Period
```sql
SELECT 
    o.name,
    DATE(t.created_at) as transaction_date,
    COUNT(t.id) as transactions_count,
    SUM(t.total_price) as gross_revenue,
    SUM(t.platform_fee) as platform_fees,
    SUM(t.organizer_revenue) as net_revenue
FROM organizers o
LEFT JOIN transactions t ON t.organizer_id = o.id AND t.status = 'completed'
WHERE t.created_at BETWEEN ? AND ?
GROUP BY o.id, o.name, DATE(t.created_at)
ORDER BY transaction_date DESC;
```

### 3. Get Superadmin Monitoring Dashboard
```sql
SELECT 
    o.id,
    o.name,
    o.status,
    o.verified_at,
    COUNT(DISTINCT e.id) as total_events,
    COUNT(DISTINCT t.id) as total_transactions,
    SUM(CASE WHEN t.status = 'completed' THEN t.organizer_revenue ELSE 0 END) as total_revenue,
    COUNT(DISTINCT u.id) as team_members
FROM organizers o
LEFT JOIN events e ON e.organizer_id = o.id
LEFT JOIN transactions t ON t.organizer_id = o.id
LEFT JOIN users u ON u.organizer_id = o.id
GROUP BY o.id, o.name, o.status, o.verified_at
ORDER BY o.total_revenue DESC;
```

### 4. Get Pending Verification Organizers
```sql
SELECT 
    o.id,
    o.name,
    o.email,
    o.created_at,
    u.name as owner_name,
    u.email as owner_email
FROM organizers o
LEFT JOIN users u ON u.organizer_id = o.id AND u.organizer_role = 'owner'
WHERE o.status = 'pending_verification'
ORDER BY o.created_at ASC;
```

### 5. Get Monthly Payout Report
```sql
SELECT 
    o.id,
    o.name,
    MONTH(t.created_at) as month,
    YEAR(t.created_at) as year,
    COUNT(t.id) as transaction_count,
    SUM(t.total_price) as gross_amount,
    SUM(t.platform_fee) as platform_fees,
    SUM(t.organizer_revenue) as net_amount
FROM organizers o
LEFT JOIN transactions t ON t.organizer_id = o.id AND t.status = 'completed'
WHERE t.payout_status = 'pending'
GROUP BY o.id, o.name, MONTH(t.created_at), YEAR(t.created_at)
HAVING net_amount > 0
ORDER BY o.id, year DESC, month DESC;
```

### 6. Get Event Performance Metrics
```sql
SELECT 
    e.id,
    e.title,
    e.price,
    e.stock,
    COUNT(t.id) as tickets_sold,
    SUM(t.organizer_revenue) as total_revenue,
    ROUND(COUNT(t.id) / e.stock * 100, 2) as sold_percentage,
    AVG(r.rating) as avg_rating,
    COUNT(DISTINCT r.id) as review_count
FROM events e
LEFT JOIN transactions t ON t.event_id = e.id AND t.status = 'completed'
LEFT JOIN reviews r ON r.event_id = e.id
WHERE e.organizer_id = ?
GROUP BY e.id, e.title, e.price, e.stock;
```

### 7. Get User Activity in Organizer
```sql
SELECT 
    u.id,
    u.name,
    u.email,
    u.organizer_role,
    u.is_active,
    COUNT(DISTINCT e.id) as events_created,
    u.created_at as joined_date,
    u.updated_at as last_active
FROM users u
LEFT JOIN events e ON e.organizer_id = u.organizer_id AND e.created_by = u.id
WHERE u.organizer_id = ?
GROUP BY u.id, u.name, u.email, u.organizer_role, u.is_active, u.created_at, u.updated_at;
```

### 8. Get Top Organizers by Revenue (Last 30 Days)
```sql
SELECT 
    o.id,
    o.name,
    SUM(t.organizer_revenue) as revenue_30d,
    COUNT(t.id) as tickets_sold_30d,
    COUNT(DISTINCT e.id) as events_30d,
    o.total_revenue as all_time_revenue
FROM organizers o
LEFT JOIN transactions t ON t.organizer_id = o.id 
    AND t.status = 'completed'
    AND t.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
LEFT JOIN events e ON e.organizer_id = o.id
    AND e.date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
WHERE o.status = 'active'
GROUP BY o.id, o.name, o.total_revenue
HAVING revenue_30d > 0
ORDER BY revenue_30d DESC
LIMIT 10;
```

### 9. Get Suspended Organizers and Reason
```sql
SELECT 
    o.id,
    o.name,
    o.status,
    o.suspended_at,
    u.name as suspended_by_user,
    COUNT(DISTINCT e.id) as total_events,
    SUM(t.organizer_revenue) as total_revenue_lost
FROM organizers o
LEFT JOIN users u ON u.id = o.verified_by
LEFT JOIN events e ON e.organizer_id = o.id
LEFT JOIN transactions t ON t.organizer_id = o.id AND t.status = 'completed'
WHERE o.status = 'suspended'
GROUP BY o.id, o.name, o.status, o.suspended_at, u.name;
```

### 10. Get Payout Processing Status
```sql
SELECT 
    op.id,
    o.name,
    op.period_start,
    op.period_end,
    op.transaction_count,
    op.net_amount,
    op.status,
    op.approved_at,
    op.processed_at,
    u.name as approved_by
FROM organizer_payouts op
LEFT JOIN organizers o ON o.id = op.organizer_id
LEFT JOIN users u ON u.id = op.approved_by
ORDER BY op.created_at DESC;
```

---

## 📈 Analytics Queries

### Get Daily Revenue Trend
```sql
SELECT 
    oa.analytics_date,
    SUM(oa.net_revenue) as total_revenue,
    SUM(oa.tickets_sold) as total_tickets,
    AVG(oa.conversion_rate) as avg_conversion,
    COUNT(DISTINCT oa.organizer_id) as active_organizers
FROM organizer_analytics oa
WHERE oa.analytics_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
GROUP BY oa.analytics_date
ORDER BY oa.analytics_date DESC;
```

### Get Organizer Health Check
```sql
SELECT 
    o.id,
    o.name,
    o.status,
    DATEDIFF(NOW(), o.created_at) as days_active,
    COUNT(DISTINCT e.id) as total_events,
    SUM(CASE WHEN e.date >= NOW() THEN 1 ELSE 0 END) as upcoming_events,
    COUNT(DISTINCT t.id) as total_transactions,
    SUM(t.organizer_revenue) as total_revenue,
    CASE 
        WHEN COUNT(DISTINCT t.id) = 0 THEN 'No Activity'
        WHEN DATEDIFF(NOW(), MAX(t.created_at)) > 30 THEN 'Inactive (>30 days)'
        WHEN DATEDIFF(NOW(), MAX(t.created_at)) > 7 THEN 'Low Activity'
        ELSE 'Active'
    END as health_status
FROM organizers o
LEFT JOIN events e ON e.organizer_id = o.id
LEFT JOIN transactions t ON t.organizer_id = o.id AND t.status = 'completed'
GROUP BY o.id, o.name, o.status, o.created_at
HAVING o.status = 'active'
ORDER BY health_status, total_revenue DESC;
```

---

## 🔧 Index Reference

Indices yang dibuat otomatis untuk performa:

### organizers
- `organizer_status_index` on `status`
- `organizer_created_index` on `created_at`

### users
- Default indexes + `organizer_id`, `role`

### transactions
- `transaction_organizer_index` on `organizer_id`
- `transaction_status_index` on `status`
- `transaction_payout_status_index` on `payout_status`
- `transaction_created_index` on `created_at`

### organizer_analytics
- Unique constraint on `(organizer_id, analytics_date)`
- `analytics_organizer_index` on `organizer_id`
- `analytics_date_index` on `analytics_date`

### organizer_payouts
- `payout_organizer_index` on `organizer_id`
- `payout_status_index` on `status`
- `payout_created_index` on `created_at`

---

## 💡 Query Optimization Tips

1. **Always use indexes**: Queries pada `organizer_id`, `status`, `created_at` sudah indexed
2. **Use date filtering**: Untuk analytics, selalu gunakan date range
3. **Aggregate at DB level**: Gunakan SUM, COUNT, AVG di SQL, bukan di PHP
4. **Use EXPLAIN**: Check query plan dengan `EXPLAIN SELECT ...`
5. **Denormalize jika perlu**: Field `total_revenue`, `total_events` di organizers table

---

## ⚠️ Important Notes

- Semua revenue calculations hanya dari transactions dengan `status='completed'`
- Payout hanya untuk transactions dengan `payout_status='pending'`
- OrganizerAnalytic di-generate daily via scheduled job
- Selalu include `WHERE organizer_id = ?` untuk security saat user organizer query
- Superadmin bisa query tanpa filter organizer_id

