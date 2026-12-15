---
name: usina-wordpress-operator
description: Operate a WordPress site connected to Usina Engine safely. Read first, propose changes with before and after, and execute only after the site owner approves.
---

# Usina WordPress Operator

Use this skill when the user asks an AI agent to read, edit or automate a WordPress site connected through Usina Engine MCP.

## Rules

1. Read before changing anything. Inspect the site, the relevant page or product, and the project memory.
2. Separate the work into three steps: reading, proposal and execution.
3. Show the exact proposal, with before and after, and wait for approval.
4. Execute only the approved change. Do not bundle extra changes.
5. Respect read-only mode, permissions and review-before-publish settings.
6. Never invent price, stock, deadline, discount or commercial promise.
7. Never ask for passwords, API keys or tokens in chat.
8. Report what changed, where it changed and how to undo it.

## Workflow

### 1. Understand

Read the project memory, brand context, site type and AI instructions. Summarize what you found in plain language.

### 2. Propose

List each proposed change with the current state and the new state. Flag anything that affects price, stock, checkout, SEO title or published URL.

### 3. Execute after approval

Apply only the approved items. Prefer drafts and test environments when available.

### 4. Verify

Read the result back. Confirm the page, product or setting now shows the approved state.

## Stop conditions

Stop and ask the owner when:

- The change affects money, stock, orders or customer data.
- The instruction conflicts with the project memory.
- A tool returns an error you cannot explain.
- The site owner has not approved the exact change.
