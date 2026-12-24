# Test Strategy & Acceptance Criteria

## Test pyramid
1. Unit tests: state machine rules, metric formulas, permission resolution, workflow condition evaluation.
2. Feature tests: HTTP/Livewire actions, DB persistence, notifications, authorization and validation.
3. Integration tests: mail/queue/storage adapters using fakes or controlled test services.
4. Browser tests: critical user journeys and responsive layouts.
5. Security tests: direct endpoint abuse, IDOR, XSS, upload spoofing, channel access.
6. Load tests: realistic concurrency and data volumes before performance claims.

## Critical acceptance journeys

### A. QA raises and closes a valid bug
- QA member of project creates ticket with required fields.
- Project ticket number is unique.
- Configured approval is applied.
- Eligible developer picks ticket; simultaneous competing pick fails safely.
- Developer marks valid; status becomes In Progress.
- Developer resolves with note/build.
- Original QA tester reverifies and passes.
- Ticket closes; complete history records actor/time/comment.

### B. Invalid ticket decision
- Developer marks invalid with mandatory reason.
- Raiser and QA Head receive notifications.
- QA Head accepts invalid or sends back.
- Each action has correct permission and audit history.
- Metrics classify invalid outcome consistently with approved definition.

### C. Reverification failure
- QA tester fails reverification with comment/evidence.
- Ticket reopens and reopen count increments exactly once.
- Same developer is notified.
- Assignment history remains accurate.

### D. Project-scoped permission isolation
- User is Developer in Project A and read-only in Project B.
- User can perform developer actions in A only.
- Hidden controls are absent in B.
- Direct requests to developer endpoints in B return 403.
- User cannot fetch B's private attachment by guessing its ID/path.

### E. Workflow versioning
- Workflow version 1 is used by a ticket.
- Admin publishes version 2.
- In-flight ticket continues with version 1.
- New ticket uses version 2.
- Audit history records publication.

### F. Group discussion privacy (v1 simple polling)
- Member can view group and poll new plain-text messages.
- Non-member cannot load history or post messages.
- Removed member immediately loses access to all past and future messages.
- Removed-and-re-added member only sees messages sent after rejoining.
- Removing a user from the project immediately revokes access to the project's tickets, attachments, releases, and discussion groups.
- Ticket reference card reveals only tickets the viewer is authorized to see.

### G. Release-to-ticket analytics
- Developer creates draft release and publishes it.
- QA receives notification.
- QA raises ticket from release.
- Ticket is linked to release and appears in release dashboard.
- Time-to-first-bug and release ticket counts match independently calculated fixtures.

## Performance acceptance
The PRD targets:
- Paginated list pages <2 seconds.
- Chat delivery latency <1 second.
- Dashboards <3 seconds at 100k tickets.
- 500 concurrent users and 1M chat messages.

Specify measurement environment, percentile (recommend p95), data distribution, cache state and network conditions before testing. Do not use a single local-machine stopwatch as proof.

## QA artifacts
For every release, produce:
- Test plan and scope.
- Build/commit identifier.
- Environment and test data.
- Test cases and expected/actual results.
- Evidence references.
- Defects found.
- Passed/failed/blocked counts.
- Known risks and release recommendation.
