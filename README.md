# Miluim Scheduler Engine

![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![TailwindCSS](https://img.shields.io/badge/Tailwind_CSS-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)

An enterprise-grade, algorithm-driven military scheduling system built on Laravel. Designed to manage complex base deployments, enforce physical rest constraints, and automatically optimize fatigue distribution across a rotating 86-man infantry company.

## 🧠 Core Scheduling Engine

The scheduling heart of the application (`GenerateScheduleService.php`) utilizes a multi-tiered greedy heuristic algorithm to assign shifts chronologically. It balances absolute physical requirements (hard constraints) with long-term fairness (soft constraints).

### State Management & Linear Complexity
To avoid heavy N+1 database queries during the inner scheduling loop, the system leverages an atomic, in-memory state tracker (`$trackedCounts`). Instead of re-querying the database or filtering deeply nested Eloquent Collections on every shift iteration, `$trackedCounts` holds the live assignment tallies and increments them instantaneously. This guarantees that real-time fairness metrics (like the massive +10,000 cost penalty for back-to-back assignments) apply accurately even for simultaneous shifts, keeping memory complexity flat.

### Mid-Week Regeneration (Non-Destructive)
When a schedule must be recalculated mid-week (e.g., due to sudden absences or operational changes), the engine accepts a `regenerate_from` boundary. It freezes all historical assignments prior to this cutoff, wiping and recalculating only future shifts while continuing to factor the preserved history into the soldiers' rolling 14-day fairness and fatigue scores.

---

## ⚙️ Operational Rules & Constraints

Real-world military logistics are baked directly into the penalty pipelines.

### The 11-4 Staggered Leave Rotation
Modeled in `RealisticCompanySeeder.php`, the system natively supports the IDF "11-4" rotation format (11 days on base, 4 days at home).
- The 86-man company is distributed mathematically into 4 staggered leave cohorts.
- Leaves are executed with **12:00:00 hourly precision** instead of full-day blocks, maximizing soldier utility on travel days.

### Logistical Transition Buffers
To prevent chaotic handoffs during departure and arrival windows, we implemented severe transitional penalties:
- **Departure Buffer (Hard Constraint: +100,000):** If a soldier leaves base exactly at 12:00, they cannot be assigned a shift ending at 12:00 that morning. They are granted time to pack.
- **Arrival Buffer (Hard Constraint: +100,000):** If a soldier returns exactly at 12:00, they cannot be scheduled for a shift starting at 12:00.
- **Pre-Leave Night Shift Mitigation (Soft Constraint: +10,000):** Strongly discourages assigning an exhausting night shift (00:00 - 08:00) on the morning a soldier is scheduled to travel home, utilizing them only in absolute emergencies.

### Role Isolation & Command Exclusion
The greedy algorithm respects rank structure. Roles explicitly tagged as `מ"פ` (Company Commander), `סמ"פ` (Vice Commander), `קצין ניהול` (Management Officer), and `קצין תורן` (Duty Officer) are strictly excluded from standard guard and kitchen duties.

---

## 📊 Workload BI & Analytics

A dynamic, analytical dashboard (`WorkloadController.php`) provides the command staff with immediate visibility into the physical state of the company.

### Dynamic Date Filtering
The dashboard operates on a dynamic timeline. Users can filter workload data between any custom `$startDate` and `$endDate` via the frontend UI, or utilize a quick-action link to immediately scope all metrics and KPI cards to the current active week.

### Macro Metrics & Fairness Score
- **Algorithmic Fairness Score:** Evaluated out of 100%, the score calculates the population standard deviation (`$stdDev`) of total hours worked by all active soldiers. Using the formula `max(0, 100 - ($stdDev * 2))`, command can instantly gauge if the burden is being shared equitably.
- **Cohort & Role Averages:** Aggregated breakdowns identify if specific roles (e.g., Drivers vs. Medics) or specific leave cohorts are systematically working harder than others.

### The Fatigue Heatmap
The primary data grid utilizes Tailwind CSS conditional thresholds to highlight physical strain:
- **Low Load (0 - 12h):** `bg-green-50 text-green-700`
- **Moderate Load (13 - 24h):** `bg-yellow-50 text-yellow-700`
- **High Load (25h+):** `bg-red-50 text-red-700`

### "Quick Dispatch" Widget (Top 5 Freshest)
A dedicated sidebar widget queries real-time Absence timestamps to identify soldiers physically on base *at this exact second*. It automatically excludes command/management officers and surfaces the top 5 soldiers with the lowest workload scores. This allows the operations room to instantly pull rested soldiers for emergency, un-planned tasks without degrading the core schedule.
