# Database Schema – `travel_planner`

ER diagram: `tourcraft_er_diagram.drawio` (same folder). Script: `../database/travel_planner.sql`.

| Table | Columns (PK underlined by `*`) |
|-------|-------------------------------|
| **users** | `user_id`*, name, email, password, role (ADMIN/CUSTOMER), created_at |
| **user_profiles** | `profile_id`*, user_id (FK), phone, nid, address |
| **destinations** | `destination_id`*, destination_name, description |
| **hotels** | `hotel_id`*, destination_id (FK), hotel_name, rating, price_per_night |
| **activities** | `activity_id`*, destination_id (FK), activity_name, category, base_cost |
| **packages** | `package_id`*, destination_id (FK), hotel_id (FK), package_name, trip_type, duration, base_cost, discount_name, discount_percent, discount_start_date, discount_end_date, discount_active |
| **package_activities** | package_id (FK), activity_id (FK) – many-to-many link |
| **plan_requests** | `request_id`*, user_id (FK), destination_id (FK), hotel_id (FK), start_date, days, people, budget, estimated_cost, trip_type |
| **trips** (bookings) | `trip_id`*, user_id (FK), package_id (FK), request_id (FK), destination_id (FK), start_date, days, people, original_cost, discount_percent, discount_amount, final_cost, status (CONFIRMED/CANCELLED), created_at |
| **trip_activities** | `trip_activity_id`*, trip_id (FK), activity_id (FK), day_number |

## Relationships
- users 1 — 1 user_profiles
- users 1 — N plan_requests, users 1 — N trips
- destinations 1 — N hotels, activities, packages
- hotels 1 — N packages
- packages N — M activities (via package_activities)
- plan_requests 1 — N trips; packages 1 — N trips
- trips 1 — N trip_activities; activities 1 — N trip_activities
