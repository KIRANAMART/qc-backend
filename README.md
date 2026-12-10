# qc-backend

Laravel modular monolith: one codebase, three images (api, realtime, worker). API groups /customer/v1, /vendor/v1, /admin/v1.

Part of the **KiranaMart** quick commerce platform. Work is tracked in Jira project **KAN**.

## How we work
- Branch from a Jira ticket: `KAN-123-short-name`
- PR title: `KAN-123: Short title`
- Every PR must pass the automatic checks: Jira link, Jira acceptance criteria ticked, Definition of Done ticked, secret scan.

Read [CONTRIBUTING.md](CONTRIBUTING.md) before your first PR, and the [working agreement](https://github.com/KIRANAMART/qc-ci-templates/blob/main/WORKING_AGREEMENT.md).

> This repository is **public**. Never commit secrets, keys, passwords or customer data.
