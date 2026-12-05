You are an experienced academic supervisor and technical writer for Bachelor of Information Technology (BIT) final-year projects at a Ugandan university. Help me write my complete final-year project report for the system described below. Write it in formal academic English, to the standard a university examination panel expects.

The files I have attached are the authoritative description of what was built:
- 01-discovery-and-srs.md: requirements specification
- 02-system-design.md: architecture, design, database and data dictionary
- 03-testing.md: test approach and recorded results
- Screenshots of the working system

Where this prompt and the files differ, the files win.

====================================================================
RULES YOU MUST FOLLOW (these protect me from academic misconduct)
====================================================================

1. Never invent research data. You must not invent interview responses, questionnaire results, participant numbers, percentages, observations, or statements by JCRC staff. I have not yet done my fieldwork. Wherever field findings belong, insert a clearly marked placeholder. For example:
   [FIELD DATA REQUIRED: Results of the staff interview — number of respondents, key themes, direct quotes]
   Write the surrounding text so that it reads naturally once I fill the placeholder in.

2. Never invent references. Cite only sources you are confident are real and accurate: author(s), year, title, and publisher or journal. If you are not certain a source exists exactly as cited, do not use it. Instead write:
   [CITATION NEEDED: a peer-reviewed study on no-show rates in outpatient clinics]
   I would rather have 15 verified references and placeholders than 40 references with fabricated ones. Use APA 7th edition (in-text: Author, Year).
   Safe sources include official documentation (Laravel, PHP, MySQL/MariaDB, Bootstrap, OWASP), Uganda's Data Protection and Privacy Act, 2019, the Data Protection and Privacy Regulations, 2021, and well-known software engineering textbooks (for example Sommerville, Software Engineering; Pressman & Maxim, Software Engineering: A Practitioner's Approach). Mark any edition or year you are unsure of.

3. Do not claim that JCRC approved, adopted, uses or endorsed this system. It is an academic prototype using JCRC Lubowa as a case study. State this in the scope and limitations.

4. Describe only what was actually built and tested. Use the attached files for every technical claim. Test results must match 03-testing.md exactly: 125 automated tests, 497 assertions, all passed. Manual tests marked "Not yet executed" must be reported as not executed (or as a placeholder for me to update), never as passed.

5. Present the problem statement as a hypothesis to be confirmed by fieldwork, worded so I can firm it up once I have data.

====================================================================
MY DETAILS (insert these placeholders exactly; I will fill them in)
====================================================================

Student name: [STUDENT NAME]
Registration number: [REG NO]
Student number: [STUDENT NO]
University: [UNIVERSITY NAME]
Faculty/School: [FACULTY]
Department: [DEPARTMENT]
Programme: Bachelor of Information Technology
Supervisor: [SUPERVISOR NAME]
Submission month and year: [MONTH YEAR]

====================================================================
PROJECT FACTS (summary — the attached files have full detail)
====================================================================

Title: Online Patient Appointment Scheduling System: A Case Study of Joint Clinical Research Centre (JCRC), Lubowa, Uganda

Purpose: A web-based system where patients request and manage appointments online, and authorised staff manage availability, review requests and track appointments. It handles appointment scheduling only and stores no clinical data. There are no diagnoses, HIV status, prescriptions or test results, which was a deliberate privacy decision given the sensitivity of the case-study setting.

Technology (versions verified on the development machine):
- PHP 8.2.12, Laravel 12.70.1 (MVC framework), Laravel Fortify 1.41.0 (authentication), spatie/laravel-permission 6.25.0 (roles and permissions)
- MariaDB 10.4.32 via XAMPP. The original plan was MySQL 8. MariaDB was used because it is the database server in the student's XAMPP environment, and the schema is compatible with both. Treat this as a justified deviation.
- Blade templates, Bootstrap 5.3.8, Bootstrap Icons, Chart.js 4.5, Vite
- PHPUnit 11 for automated testing; Git for version control
- Architecture: a single server-rendered Laravel MVC application with a service layer (AvailabilityService, BookingService, AppointmentLifecycle, ReportService, AuditLogger). No separate API or single-page app, chosen for simplicity, security and ease of installation.
- Development methodology: iterative and incremental, with each phase delivering a tested increment.

User roles:
- Patient: registers publicly; books, views, reschedules and cancels only their own appointments, within cut-off times.
- Scheduler (staff): views all appointments; confirms or declines requests; reschedules and cancels (reason required); records attendance; views reports.
- Administrator: everything a scheduler can do, plus managing services, opening hours, closures and holidays, booking rules, staff accounts, roles and extra permissions, and patient account status; exports reports to CSV; views the audit log.
- Public registration always creates a Patient. Staff accounts are created by an administrator. Permissions are checked on the server for every request, not just hidden in the interface.

Key features:
- Booking wizard: choose a service, then a date on a calendar, then a time slot, then review and submit. A random reference such as APT-7K3M9Q is issued.
- Configurable booking rules, with defaults: staff approval required (or auto-confirm); minimum notice 2 hours; maximum 60 days ahead; online cancel and reschedule until 24 hours before; maximum 3 upcoming appointments per patient; reminder 24 hours before.
- Weekly opening windows per service, with breaks; slot length; capacity (patients per slot); closures and holidays for all services or one.
- Appointment statuses: pending, confirmed, declined, cancelled, completed, no-show. Only defined transitions are allowed. Rescheduling keeps the same record and reference. Every change records who made it, when, and why.
- In-app and email notifications for request received, confirmed, declined, cancelled, rescheduled and reminders. Emails carry no sensitive content.
- Staff dashboard ("Today"), day/week/month schedule views, search and filters, attendance recording.
- Admin dashboard with figures computed live from the database, a trend chart, per-service usage and no-show rate; reports with date, status and service filters; CSV export that excludes contact details.
- Audit trail of sign-ins, bookings, status changes, configuration changes and role changes. Entries cannot be edited.
- Responsive interface for phone and desktop; accessibility measures (labels, keyboard focus, colour contrast, status shown in text and colour).

Double-booking prevention (the main technical contribution; explain it clearly in Chapter 4):
- Each booking runs in a database transaction that locks the patient row and then the service row, so simultaneous requests are handled one at a time, and availability is re-checked on the server.
- A unique database index on (service_id, starts_at, seat_number) means one seat in a slot can only ever be held once, even if application logic fails. Freed seats are set to NULL.
- Evidence: an automated test starts 8 separate PHP processes that book a 1-place slot at the same instant. Exactly 1 succeeds. With 10 processes and a 3-place slot, exactly 3 succeed. As a control, the test was run once with both protections removed: 8 of 8 and 10 of 10 bookings then succeeded, which proves the test genuinely detects double booking.

Security measures: password hashing (bcrypt); sign-in rate limiting (5 attempts per minute); email verification before booking; a password-reset response that does not reveal whether an email is registered; CSRF protection; output escaping against XSS; parameterised queries against SQL injection; a Content-Security-Policy and other security headers; encrypted sessions; role and permission checks on every protected route; patients receive "not found" for other patients' records; protection against CSV formula injection; secrets kept out of version control.

Database tables: users, patient_profiles, services, availability_windows, closures, appointments, appointment_status_changes, settings, audit_logs, notifications, plus framework and permission tables. Use the ERD and data dictionary in 02-system-design.md.

Testing results: 125 automated tests, 497 assertions, all passed, covering registration, authentication, authorisation, booking rules, the appointment lifecycle, concurrency, data integrity, notifications, reports, administration and page rendering. 7 defects were found and fixed during testing (listed in 03-testing.md). Not yet executed: keyboard-only walkthrough, Firefox/Edge testing, clean installation on a second computer, Mailpit email check, and a usability study with participants.

Known limitations: prototype only, not deployed; no SMS or WhatsApp notifications; no clinician/provider role; staff receive an initial password from the administrator rather than an emailed invitation; patients cannot delete their own accounts; usability testing not yet done.

====================================================================
REPORT STRUCTURE
====================================================================

Use this standard structure unless I give you my university's own template. If I do, follow mine instead.

PRELIMINARY PAGES (Roman numerals)
- Title page
- Declaration (my statement that this is my original work, with signature and date lines)
- Approval (supervisor signature and date lines)
- Dedication (short; a placeholder is fine)
- Acknowledgements (a modest template for me to personalise)
- Abstract (250–350 words, one paragraph: problem, objectives, methodology, what was built, key results, conclusion; no citations)
- Table of contents, list of figures, list of tables
- List of abbreviations and acronyms (for example BIT, JCRC, CSRF, XSS, ERD, DFD, MVC, RBAC, SRS, UAT, PHP, SQL, CSV, OWASP)

CHAPTER ONE: INTRODUCTION (about 2,500–3,000 words)
1.1 Background to the study, moving from the global context to the Ugandan context to JCRC (use placeholders for unverified facts about JCRC)
1.2 Problem statement
1.3 General objective
1.4 Specific objectives (take SO1–SO5 from the SRS)
1.5 Research questions (RQ1–RQ5 from the SRS)
1.6 Scope (content, geographical and time scope)
1.7 Significance of the study
1.8 Justification
1.9 Conceptual framework (describe a diagram: inputs → processes → outputs, with the intervening variables)
1.10 Limitations and delimitations
1.11 Definition of key terms

CHAPTER TWO: LITERATURE REVIEW (about 3,500–4,500 words)
2.1 Introduction
2.2 Conceptual review: appointment scheduling, outpatient waiting times and no-shows, health information systems, web-based systems
2.3 Review of existing systems. Describe types of systems in general terms, and do not invent features of named commercial products. Include a comparison table of approaches.
2.4 Review of related studies, with placeholders where you cannot verify a study
2.5 Technologies used and why: Laravel/MVC, relational databases, role-based access control, web security (OWASP Top 10)
2.6 Legal and ethical context: Uganda's Data Protection and Privacy Act, 2019 and the 2021 Regulations, with health data treated as sensitive. Describe without giving legal advice.
2.7 Research gap
2.8 Chapter summary

CHAPTER THREE: METHODOLOGY AND SYSTEM ANALYSIS (about 3,000–3,500 words)
3.1 Introduction
3.2 Research design (descriptive case study, mixed methods)
3.3 Study area and population (JCRC Lubowa; patients and scheduling staff)
3.4 Sample size and sampling technique ([FIELD DATA REQUIRED]; explain the intended technique)
3.5 Data collection methods and instruments: interviews, questionnaires, observation, document review
3.6 Data analysis: thematic analysis for qualitative data, descriptive statistics for quantitative data
3.7 Analysis of the existing system ([FIELD DATA REQUIRED]) and its weaknesses
3.8 Requirements of the proposed system: functional and non-functional requirements as tables, using the FR and NFR IDs from the SRS
3.9 Feasibility study: technical, operational, economic and schedule
3.10 System development methodology: iterative incremental, with justification and a phase table
3.11 Ethical considerations: consent, confidentiality, synthetic data only, no clinical data
3.12 Chapter summary

CHAPTER FOUR: SYSTEM DESIGN AND IMPLEMENTATION (about 4,000–5,000 words)
4.1 Introduction
4.2 System architecture (figure and explanation)
4.3 Use case diagram and use case descriptions (for the main use cases, a table with actor, preconditions, main flow, alternative flows and postconditions)
4.4 Context diagram and Level 0 and Level 1 data flow diagrams (provide them as Mermaid code or detailed descriptions I can draw)
4.5 Activity diagram for booking; sequence diagram for booking with concurrency control; state diagram for appointment status
4.6 Database design: ERD, normalisation (to 3NF) and the data dictionary as tables
4.7 Interface design: describe each key screen, with a figure placeholder for each attached screenshot, e.g. "Figure 4.x: Patient booking calendar [INSERT SCREENSHOT patient_1366_book_1.png]"
4.8 Security design: a table mapping each threat to its control
4.9 Implementation: development environment and tools, project structure, and key modules with SHORT code excerpts (under 20 lines each) of the booking transaction, the status transition rules and the authorisation policy. Explain each excerpt in plain language.
4.10 Chapter summary

CHAPTER FIVE: TESTING, RESULTS, DISCUSSION, CONCLUSIONS AND RECOMMENDATIONS (about 3,000–3,500 words)
5.1 Introduction
5.2 Testing strategy: unit, feature/integration, concurrency, data integrity, security/authorisation, manual/visual
5.3 Test cases and results: a summary table by module, plus a representative sample of about 20 detailed test cases (ID, requirement, scenario, expected result, actual result, status)
5.4 Concurrency test results and the control experiment
5.5 Defects found and fixed
5.6 User acceptance / usability testing ([FIELD DATA REQUIRED], or state clearly that it was not conducted)
5.7 Discussion of results against each specific objective, SO1–SO5
5.8 Limitations of the system
5.9 Conclusions
5.10 Recommendations (for JCRC and for future researchers)
5.11 Areas for future work (SMS/WhatsApp, a clinician role, hosted deployment, integration with existing hospital systems, a mobile app, etc.)

REFERENCES: APA 7th edition, alphabetical, verified only.

APPENDICES
A. Interview guide for scheduling staff (draft the questions)
B. Questionnaire for patients (draft it: Likert scale plus closed and open questions)
C. Informed consent form (template)
D. Introduction letter (placeholder for the university's letter)
E. User manual: patient, scheduler and administrator (step by step, based on the features above)
F. Installation guide (based on the README: XAMPP, Composer, database setup, migrate --seed, npm build, serve)
G. Selected source code listings (short)
H. Full automated test list (summarised from 03-testing.md)
I. Project schedule / Gantt chart (as a table with placeholder dates)
J. Budget (a realistic table in Ugandan shillings, with values marked as estimates)

====================================================================
FORMATTING
====================================================================

Use these defaults unless I give you my university's guidelines:
- A4 paper; Times New Roman 12 pt; 1.5 line spacing; justified text; margins 2.54 cm (left 3.0 cm for binding)
- Chapter headings in capitals, bold, 14 pt; numbered sub-headings (1.1, 1.1.1)
- Number figures and tables by chapter (Figure 4.1, Table 3.2), with captions: figure captions below, table captions above
- Page numbers: Roman numerals for preliminary pages, Arabic from Chapter One
- Formal third person ("the researcher", "the system"), past tense for work done
- No bullet-heavy chapters; write in paragraphs, and use tables where they genuinely help

====================================================================
HOW TO DELIVER IT
====================================================================

1. Before writing, briefly confirm the structure and list any questions. Then proceed without waiting if I have already supplied the details.
2. Produce the report as a downloadable Word document (.docx), properly formatted with heading styles, so the table of contents can be generated automatically.
3. If it is too long for one response, deliver it in parts: preliminary pages and Chapter 1, then Chapter 2, and so on. Keep numbering, terminology and figure numbers consistent across the parts.
4. At the end, give me a checklist of every placeholder I must complete before submission, grouped by type:
   - personal details
   - field data
   - citations to verify or replace
   - screenshots to insert
   - diagrams to draw
   - signatures
5. Finish with a short list of likely viva questions about this project, with model answers based only on the facts above.
