# Product Requirements Document (PRD): Military Roster Auto-Scheduler

## 1. System Overview

A dynamic, constraint-based scheduling system for military reserve units. The system automates the assignment of soldiers to various tasks (guard duty, standby, patrols) while balancing fairness, required roles, and minimum rest periods. 

It prioritizes rapid adaptation to field changes (e.g., late arrivals) by recalculating future schedules on the fly. 

The system is fully localized in Hebrew (UI and exports) for seamless use by field officers.


## 2. Tech Stack & Architecture

* **Backend:** Laravel (PHP), MVC Architecture.

* **Frontend:** Laravel Blade templates (HTML/CSS/JS) with native Right-to-Left (RTL) layout and Hebrew localization. Vanilla JS for dynamic interactions.

* **Database:** MySQL / PostgreSQL (Must support UTF-8 for Hebrew characters).

* **Export:** `html2canvas` (or similar JS library) to render the HTML schedule table as a downloadable image for WhatsApp distribution. 

* **User Roles:** * **Admin (Officers):** Full access to create tasks, manage users, log absences, and generate/edit the schedule.
    * **Soldiers:** No system access. They receive the schedule via exported images.


## 3. Core Database Entities (Models)

1.  **User (Soldier):**
    * Attributes: Name (Hebrew string), Roles (e.g., Commander, Medic, Fighter). 
    * Note: A user can hold multiple roles.

2.  **Task Template:**
    * Attributes: Name, Duration, Is_Recurring, Required_Roles.

3.  **Shift (Instance of a Task):**
    * Attributes: Task_ID, Start_Time (`DATETIME`), End_Time (`DATETIME`).
    * Supports both 24/7 repeating blocks and specific one-off tasks.

4.  **Shift_Assignment:**
    * Maps a `User` to a `Shift` under a specific `Role`.

5.  **Absence / Unavailability:**
    * Logs when a soldier is off-base or unavailable. This duration does NOT count as rest.


## 4. The Scheduling Engine (Algorithm Rules)

The core logic is a greedy assignment algorithm based on constraint satisfaction and a fairness scoring system.

### Hard Constraints (Must not be violated)

* **Role Matching:** A shift must be filled by users possessing the required roles.

* **Availability:** User cannot be assigned if they have an active `Absence` record or are already assigned to overlapping hours.

* **Minimum Rest (Absolute):** A user cannot be assigned if the rest period is less than 4 hours.

* **Continuous Timeframe (No Weekly Reset):** The algorithm must not reset its logic at the start of a new week. When generating a schedule for Sunday, it must query the database for Saturday's actual shifts to ensure minimum rest requirements are maintained across week boundaries (e.g., preventing a Saturday night guard from being assigned to Sunday morning).

### Soft Constraints & Fairness (Optimization)

When multiple valid soldiers are available, the algorithm selects the one with the lowest "fatigue score". 

The assignment function evaluates users by minimizing the cost function using a **Rolling Historical Window** (e.g., analyzing the last 14 days, not just the current week's draft):

Cost = (W1 * H_total) + (W2 * H_night) - (W3 * R_current)

* **H_total:** Total hours worked in the analyzed period.
* **H_night:** Total night shift hours (weighted higher to reflect difficulty).
* **R_current:** Current consecutive rest hours (longer rest reduces the cost).

* **Rule:** Avoid assigning the same soldier to consecutive night shifts or identical hours day after day.
* **Warning Trigger:** If the algorithm assigns a user with exactly 4 hours of rest, flag the shift with a UI warning.


## 5. Key Features & User Flows

### A. Dynamic Task Management
Admins define required roles and exact `Start_Time` and `End_Time` down to the minute resolution.

### B. Live Updates & Cascading Recalculation
If an Admin updates a shift, the system asks: *"Recalculate schedule from [Current Time] onwards?"*
* **Action:** The system freezes all shift assignments prior to T_current.
* **Result:** It deletes all future assignments and re-runs the Scheduling Engine from T_current onwards, automatically resolving cascading conflicts.

### C. Smart Manual Override
* If the algorithm leaves a "hole" or an Admin wants to change a shift, clicking the slot opens a modal with a ranked list of available soldiers.
* **Ranking:** Sorted by the "fatigue score" (Least worked / Most rested at the top).

### D. Reporting & Analytics
Admins can generate a historical fairness report.


## 6. Guidelines for the AI Agent

* **Strict MVC:** Keep the scheduling logic in dedicated Action or Service classes.

* **Time Handling:** Use `Carbon` for all date/time manipulations. Always compare exact DateTime timestamps to flawlessly handle the weekend overlapping logic.

* **UI/UX & Export:** * Ensure the UI is strictly Right-to-Left (dir="rtl") with Hebrew text. 
    * The schedule view must be highly readable, displaying Hebrew names clearly with large enough fonts.
    * The exported image (via `html2canvas`) must perfectly capture the RTL layout, names, and exact times without CSS breakage so it looks good on a WhatsApp mobile screen.