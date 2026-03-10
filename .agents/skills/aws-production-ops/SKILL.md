---
name: aws-production-ops
description: >-
  Plans and executes AWS production operations for this project, including
  EC2/EBS provisioning, private networking and security groups, AWS Backup
  snapshot policy, EventBridge/SNS chat alerting, and restore drills. Activate
  when users ask for AWS infrastructure setup, migration, backup, alerting,
  disaster recovery, or production runbook tasks.
---

# AWS Production Ops

## When to Apply

Activate this skill when working on:

- AWS infrastructure provisioning for production workloads
- EC2, EBS, VPC, subnet, and security group changes
- Backup planning and implementation (AWS Backup, snapshots, retention)
- EventBridge/SNS/Slack alerting for operational failures
- Restore drills and operational readiness checks

## Project Defaults

- Read `.ai/aws-ops.md` first for project-specific operational baseline.
- Default profile: `unlocking`
- Default region: `ap-northeast-1`
- Use explicit env vars in commands:

```bash
export AWS_PROFILE=unlocking
export AWS_REGION=ap-northeast-1
aws sts get-caller-identity
```

## Required Planning Flow

1. Validate account/region identity before any mutation.
2. Use AWS Knowledge MCP for documentation and regional availability checks.
3. Discover existing resources and reuse where possible.
4. Apply least-privilege networking and private-subnet defaults.
5. Enforce production tags (`Environment`, `Service`, `Backup`, `Name`).
6. Add or verify backup and alerting coverage.
7. Run post-change validation and report concrete resource IDs.

## AWS Knowledge MCP Usage

Before implementing non-trivial AWS changes, query:

- `aws___search_documentation` for best practices and service behavior
- `aws___get_regional_availability` for feature/resource support in target region
- `aws___read_documentation` when exact procedural details matter

## Validation Checklist

- Service health endpoint works from allowed source.
- Disallowed source cannot connect to protected ports.
- Backup plan exists and on-demand backup reaches `COMPLETED`.
- Alert pipeline is wired (EventBridge -> SNS -> chat endpoint).
- At least one restore drill path is documented and periodically executed.

## Output Requirements

When reporting completion, always include:

- Resource identifiers (EC2/SG/EBS/Backup/SNS/EventBridge)
- Key policy values (retention, schedule, ingress source SGs)
- Validation evidence (health checks, backup job states, alert test)
- Remaining risks or follow-up actions
