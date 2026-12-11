## Executive Summary

Legacy enterprise campus deployments frequently rely on perimeter firewalls while leaving internal east-west traffic uninspected across shared VLAN trunks. When a single workstation, printer, or IP camera is compromised, attackers can traverse the campus backbone unobstructed. PT Teknotama Prakarsa Mulia developed a practical four-stage migration framework designed specifically for active Indonesian commercial, logistics, and manufacturing campuses.

## Reference Topology & Zone Model

Rather than enforcing an immediate forklift upgrade, traffic is partitioned into four deterministic trust zones anchored at the distribution layer:

| Trust Zone | Endpoint Profile | Enforcement Mechanism | Default East-West Policy |
| :--- | :--- | :--- | :--- |
| Zone A — Core Corporate | Managed laptops, ERP terminals | 802.1X EAP-TLS + Dynamic VLAN | Allow DNS/Auth/ERP ports only |
| Zone B — Physical Security | IP Cameras, NVR, Access Control | MAB + Switchport ACL + DHCP Snooping | Isolated from Zone A and Internet |
| Zone C — Industrial OT | PLC gateways, Scanners, BMS | Dedicated VRF-lite + Firewall Inspection | Strict allowlist to SCADA broker |
| Zone D — Guest & Contractor | BYOD phones, vendor laptops | Captive Portal + Client Isolation | Direct WAN egress only |

## Failover & Telemetry Verification

During controlled stress testing on dual 10GbE SFP+ aggregation rings with Bidirectional Forwarding Detection (BFD) enabled at `150ms x 3` intervals:

- **Core link cutover:** Mean packet loss window measured `380 ms` across simulated VoIP and ERP terminal streams.
- **Rogue DHCP mitigation:** Dynamic ARP Inspection and DHCP Snooping blocked `100%` of unauthorized lease announcements at the access switch.
- **Lateral scan containment:** Automated syslog-to-NAC quarantine isolated simulated port scans within `4.8 seconds` of threshold breach.

## Implementation Roadmap

1. **Passive Discovery (Weeks 1–2):** Collect MAC/OUI fingerprints and sFlow matrices without dropping production packets.
2. **Access Hardening (Weeks 3–4):** Enable port security, BPDU guard, and DHCP snooping per floor switch outside business hours.
3. **Zone Migration (Weeks 5–8):** Enforce VRF-lite boundaries and firewall policies with monitor-only grace periods before blocking.

## Conclusion

Zero-trust segmentation does not require greenfield infrastructure. By combining standard L3 boundary isolation, 802.1X/MAB identity mapping, and sub-second BFD failover, enterprises can substantially shrink east-west blast radius while preserving uptime SLA.
