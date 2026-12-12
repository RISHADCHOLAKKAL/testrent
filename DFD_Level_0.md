# DFD Level 0 – Context Diagram (Smart Home System)

- **System:** `0.0 Smart Home Property Rental & Management System`
- **External Entities (9):** Guest/Public Seeker, Tenant, Property Owner, Service Provider, Administrator, OpenStreetMap Nominatim & Leaflet, Razorpay Gateway (Test Mode), Python Flask ML Service (`:5001`), Daily Cron Scheduler.

```mermaid
flowchart LR
    E_GUEST["Guest / Public Seeker"]
    E_TENANT["Tenant"]
    E_OWNER["Property Owner"]
    E_SP["Service Provider"]
    E_ADMIN["Administrator"]
    E_GEO["OpenStreetMap Nominatim & Leaflet"]
    E_RZP["Razorpay Gateway (Test Mode)"]
    E_ML["Python Flask ML Service (:5001)"]
    E_CRON["Daily Cron Scheduler"]

    SYS(("0.0<br/>Smart Home<br/>Property Rental &<br/>Management System"))

    E_GUEST -->|"Search filters, NL query, compare IDs, calculator inputs"| SYS
    SYS -->|"Listings, maps, fair rent & hazard check, recommendations"| E_GUEST

    E_TENANT -->|"Registration, login, ID docs, visit requests, applications, Q&A, chat, quality checks, e-signature, rent/advance payments, maintenance tickets, roommate bills"| SYS
    SYS -->|"Verification status, visit approvals, agreement PDF, HRA receipts, trust score, notices, notifications, chat replies"| E_TENANT

    E_OWNER -->|"Registration, ID/ownership docs, property + KSEB no. + images, visit/app decisions, quality confirm, e-signature, rent verification, complaints, quote approval, reviews, notices"| SYS
    SYS -->|"Listing status, 15-day expiry alerts, applications, agreement PDF, service receipts, income reports, notifications"| E_OWNER

    E_SP -->|"Provider registration, license docs, job accept/reject, quotations, job status updates"| SYS
    SYS -->|"Assigned complaints, owner contact, payment confirmations, earnings, customer reviews"| E_SP

    E_ADMIN -->|"User/provider/ID moderation, property/KSEB approval, complaint assignment, report resolution, locality verification, settings"| SYS
    SYS -->|"KPI analytics, Chart.js reports, CSV exports, audit logs, ML telemetry"| E_ADMIN

    SYS -->|"Address/landmark geocode query"| E_GEO
    E_GEO -->|"Latitude, longitude, map tiles"| SYS

    SYS -->|"Service order & HMAC verification payload"| E_RZP
    E_RZP -->|"Order/payment confirmation & signature"| SYS

    SYS -->|"Property features, user ID, NL search query"| E_ML
    E_ML -->|"Fair rent, hazard risk, recommendations, parsed filters"| SYS

    E_CRON -->|"Daily expiry, overdue rent & agreement trigger"| SYS
    SYS -->|"Hidden expired listings & reminder notifications"| E_CRON
```

