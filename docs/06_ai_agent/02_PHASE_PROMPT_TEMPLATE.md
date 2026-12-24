# PHASE IMPLEMENTATION PROMPT TEMPLATE

Use this prompt for one phase or one small feature at a time.

You are implementing **[PHASE / FEATURE NAME]** in the QA Bug Ticketing & Collaboration System.

## Before implementation
1. Read the relevant project-pack documents.
2. Inspect the existing Laravel project and current Git status.
3. Confirm this task belongs to the current approved roadmap phase.
4. List unresolved decisions that affect this task.
5. Describe the implementation plan and files expected to change.

## Requirements
[Paste the exact approved requirements and acceptance criteria here.]

## Constraints
- Preserve existing working functionality.
- Follow Laravel conventions and current installed versions.
- Enforce server-side authorization and project scope.
- Validate all input server-side.
- Use transactions for multi-record business operations.
- Keep files private and authorize downloads.
- Add automated tests for happy path, invalid input, unauthorized access and relevant edge cases.
- Do not invent behavior not specified in approved requirements.

## Completion report
After implementation:
- List changed/created files.
- Explain the behavior in beginner-friendly language.
- List database migrations and rollback implications.
- Give exact test/quality commands run and their results.
- Identify untested paths and remaining risks.
- Do not claim completion if tests fail or a core requirement is missing.
