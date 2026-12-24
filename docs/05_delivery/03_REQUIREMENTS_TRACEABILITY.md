# Requirements Traceability Matrix

| Source PRD section | Requirement area | Main design file | Test evidence |
|---|---|---|---|
| 1–3 | Vision, goals, non-goals | 01_product/01_PRODUCT_REQUIREMENTS.md | Product scope review |
| 4 | Default roles | Product requirements; RBAC design | Role seed tests |
| 5.1 | Authentication/users | Security requirements; roadmap | Auth feature tests |
| 5.2 | Dynamic RBAC | Architecture; security | Phase 1–2 implemented: `PermissionIsolationTest`, `ProjectMembershipAndMatrixTest` |
| 5.3 | Projects | Data model; roadmap | Phase 2 implemented: `ProjectManagementTest`, `ProjectMembershipAndMatrixTest` |
| 5.4 | Chat | Architecture; security | Channel/membership tests |
| 5.5 | Tickets | Architecture; data model | Phase 3 core implemented: `TicketCoreTest` (attachments & rich-text held out of pass) |
| 5.6 | Approval hierarchy | Architecture; gap analysis | Workflow mode/version tests |
| 5.7 | Notifications | Architecture; roadmap | Recipient/delivery tests |
| 5.8 | Release notes | Data model; roadmap | Publish/link tests |
| 5.9 | Analytics | Architecture; test strategy | Metric fixture tests |
| 5.10 | Audit | Security; data model | Audit creation/immutability tests |
| 6 | Status flow | Architecture | State transition tests |
| 7 | Data model | Logical data model | Migration/constraint tests |
| 8 | Technical architecture | Technical architecture | Integration tests |
| 9 | Non-functional requirements | Security; test strategy | Load/security/restore reports |
| 10 | Permission matrix | Product requirements; RBAC | Permission tests |
| 11 | Screens | Product requirements; roadmap | Browser/UAT tests |
| 12 | Success metrics | Product requirements; analytics | Baseline and KPI reports |
