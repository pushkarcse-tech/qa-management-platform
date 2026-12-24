# QA Bug Ticketing & Collaboration System — Project Pack

**Purpose:** A professional, implementation-ready planning pack for the application described in `APP PROJECT.pdf`.

## Start here

1. Read `DECISIONS.md` (single source of truth for confirmed decisions).
2. Read `01_product/01_PRODUCT_REQUIREMENTS.md`.
3. Read `01_product/02_GAP_ANALYSIS_AND_DECISIONS.md`.
4. Read `02_architecture/01_TECHNICAL_ARCHITECTURE.md`.
5. Read `03_data/01_LOGICAL_DATA_MODEL.md`.
6. Read `04_security/01_SECURITY_REQUIREMENTS.md`.
7. Give the AI agent `06_ai_agent/01_MASTER_AGENT_INSTRUCTIONS.md`.
8. Implement only the phase defined in `05_delivery/01_IMPLEMENTATION_ROADMAP.md`.

## Source baseline and confirmed version decision

The source PRD specifies PHP 8.2+, Laravel 11 and MySQL 8. As of 24 December 2026, Laravel's official release table says Laravel 11 security support ended on 12 March 2026; Laravel 12 security support ends 24 February 2027; Laravel 13 security support ends 17 March 2028 and requires PHP 8.3+. **Owner confirmed:** build with **Laravel 13 + PHP 8.3+ + MySQL 8** in `~/Downloads/qa-bug-collaboration`. Hosting decisions are deferred until deployment planning.

Official source: https://laravel.com/docs/releases

## Document conventions

- **[SOURCE]** means explicitly present in the uploaded PRD.
- **[RECOMMENDATION]** means professional engineering detail added to make the requirements buildable and safer.
- **[DECISION REQUIRED]** means the owner must approve a product rule before implementation.
- Do not convert unresolved decisions into assumptions without recording them.
- The pack is a planning baseline, not a claim that the application has been implemented, penetration-tested, or certified.

## Proposed top-level project structure

```text
qa-bug-collaboration/
├── app/
│   ├── Actions/
│   ├── Enums/
│   ├── Events/
│   ├── Exceptions/
│   ├── Http/Controllers/
│   ├── Http/Requests/
│   ├── Jobs/
│   ├── Listeners/
│   ├── Models/
│   ├── Notifications/
│   ├── Policies/
│   ├── Services/
│   └── Support/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── docs/                 # Keep this project pack in the repository
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
├── routes/
├── storage/
├── tests/
│   ├── Feature/
│   ├── Unit/
│   └── Architecture/
├── .env.example
├── composer.json
└── README.md
```

The final structure must follow the selected Laravel version's conventions. Avoid creating a custom framework inside Laravel.
