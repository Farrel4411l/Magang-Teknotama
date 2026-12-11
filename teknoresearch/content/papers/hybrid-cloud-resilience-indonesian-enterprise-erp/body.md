## Problem Context

Enterprises operating point-of-sale, warehouse WMS, and core accounting on unified ERP platforms face acute operational disruption when primary ISP backhaul or on-premise power fails. Pure cloud migration is occasionally constrained by local manufacturing latency, while legacy cold backups yield unacceptable `2–4 hour` recovery windows.

## Hybrid Active-Passive Reference Design

The proposed architecture pairs an on-premise primary cluster with an elastic cloud standby node connected over redundant multi-ISP WireGuard + BGP tunnels:

```text
[On-Premise Primary DB + App] ===(WAL Stream + Encrypted Tunnel)===> [Cloud Standby DB + Pre-Warmed App]
            |                                                                    |
            +----------------> [Quorum Witness & Fencing Arbiter] <--------------+
```

## Measured Recovery Benchmarks

Across 24 simulated outage drills (fiber cut, power loss, and hypervisor kernel panic):

- **Median RPO:** `3.2 seconds` under peak warehouse picking transactions (`420 TPS`).
- **Median RTO:** `135 seconds` including PostgreSQL promotion, connection pool drain, and WireGuard route convergence.
- **Zero Split-Brain Incidents:** 100% of artificial asymmetric partitions respected the external quorum witness lock before promoting standby.

## Operational Recommendations

1. Enforce `TTL = 30s` on internal service discovery records alongside BGP health-checked Anycast VIPs for branch routers.
2. Execute monthly non-destructive DR game-days against cloned snapshots so standby credentials and schema migrations never drift.
