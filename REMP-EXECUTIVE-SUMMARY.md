# REMP v2.0 + SaaS — Executive Summary

**National Rural Electrification Needs Assessment and Planning Platform**  
*Prepared for Commissioners, Agency Directors, Development Partners, and Funders*

---

## 1. What REMP Is

The **National Rural Electrification Needs Assessment and Planning Platform (REMP v2.0)** is a unified, government-grade digital platform built to solve Nigeria's rural electrification planning gap across **36 States + FCT, 774 Local Government Areas (LGAs), ~8,812 Wards, and 100,000+ rural communities**.

Instead of fragmented spreadsheets and unverified project lists, REMP turns raw community power reports into **field-verified data, engineering load assessments, right-sized technical recommendations, transparent Naira CAPEX estimates, ranked investment plans, and funder-ready dossiers** — all inside one multi-tenant platform where every State's data is strictly isolated.

---

## 2. Who Uses REMP

REMP operates on a four-tier national governance hierarchy (**Super Admin > Federal > State > LGA**):

- **Platform Super Admin:** Operates the SaaS platform, manages tenant workspaces, subscription plans, payments, and dynamic role permissions.
- **Federal Planners (Federal Ministry of Power / REA):** View national demand and funding gaps across all 37 States, compare States side by side, run national prioritisation with equity boosts for the lowest-electrification States, and generate National Top 500 reports.
- **State Electrification Agencies (State Admin & Energy Analysts):** Manage their isolated State workspace, calibrate State solar profiles and cost templates, calculate community energy demand and Final Rural Demand (FRD) scores, approve recommendations, and publish budget-capped Investment Plans.
- **LGA Officers & Field Collectors:** Verify citizen reports in their assigned LGAs, conduct offline-capable field visits with GPS and photo evidence, and bulk-import field surveys.
- **Development Partners, Donors & Mini-Grid Developers:** Access **strictly anonymised** investment pipelines via Excel/CSV exports or the rate-limited Partner REST API (zero personal reporter contact data; rounded coordinates).
- **Citizens & Community Leaders:** Submit power-need reports in under 3 minutes via mobile web or SMS (no login required) and track verification progress using a unique tracking code (e.g., `NG-KG-2026-000123`).

---

## 3. How REMP Works (4 Transparent Steps)

1. **Report:** Communities submit power challenges, outage frequency, household counts, and institutional needs (schools, clinics, water pumps, markets) via mobile web or SMS, with automatic 24-hour duplicate protection.
2. **Verify:** Assigned LGA Officers and Field Collectors verify reports on site, recording household counts, distance to existing grid lines, terrain, security status, and evidence photos — even offline.
3. **Assess & Cost:** REMP's engineering engine computes diversified community load (kW), daily/annual energy (kWh), and an objective **0–100 FRD Need Score**, then recommends the optimal solution (Solar Hybrid Mini-Grid, Solar Home Systems, Institutional Solar, Solar Water Pumping, Productive-Use Solar, or Grid Extension Study) with an inflation-indexed, terrain-adjusted Naira CAPEX estimate.
4. **Prioritise & Fund:** Planners rank communities across five transparent criteria (Need 30%, Population 25%, Institutions 20%, Cost-Effectiveness 15%, Feasibility 10%, plus optional National Equity Modifier), generate phased Phase 1–3 Investment Plans under a budget cap, and export official PDF Community Dossiers, State/National reports, and anonymised Partner Pipelines.

---

## 4. SaaS Pricing Model

All tiers begin with a **14-day Free Trial** (no card required), billed in Nigerian Naira via Paystack (monthly or yearly with 10% discount):

| Plan | Monthly Price | Capacity & Scope | Target Organisation |
| :--- | :--- | :--- | :--- |
| **Free Trial** | &#8358;0 (14 days) | 5 users, 100 communities, 1 State | Pilot evaluation |
| **State Basic** | &#8358;250,000 / mo | 20 users, 5,000 communities, GIS + Costing | State agency starting rollout |
| **State Pro** *(Most Popular)* | &#8358;500,000 / mo | 50 users, unlimited communities, Prioritisation, Plans, PDF/Excel Reports, Comparison | State agency ready to fund projects |
| **Federal Enterprise** | &#8358;2,500,000 / mo | 200 users, all 37 States + FCT, National Prioritisation, Partner API, Dedicated SLA | Federal Ministry / REA |

---

## 5. What Is Live Today

- **All 12 Engineering & SaaS Milestones Complete:** Multi-tenant isolation, 37 States & 774 LGAs seeded, Kogi State pilot (Okene, Idah, Kabba/Bunu) populated end to end on MySQL.
- **Verified Quality:** **84 automated tests (596 assertions)** passing — including a full end-to-end test from citizen report to Community Dossier PDF — with zero static analysis errors.
- **Launch-Ready Public & Compliance Pages:** `/`, `/pricing`, `/register-tenant`, `/report`, `/track`, `/api-docs`, `/terms`, `/privacy`, `/cookies`, and `/health`.
- **Privacy by Design:** Personal reporter contacts are never exposed in Partner Pipeline exports or Partner API feeds.

---

## 6. What Comes Next (Immediate Pre-Launch & Post-Launch Priorities)

**Before Public Production Cutover (1–2 Weeks):**
1. Enable live Paystack keys, production SMTP email, `APP_DEBUG=false`, and background queue workers (Supervisor/Horizon) with daily automated MySQL dump backups.
2. Add self-service password reset (`/forgot-password`) and Two-Factor Authentication (2FA) for Super Admins and State Admins.
3. Seed baseline State electrification rates across all 37 States so the National Equity Modifier is immediately active nationwide.

**Post-Launch Roadmap (Months 1–3):**
- Live Nigerian SMS/USSD & WhatsApp reporting gateway (Termii / Africa's Talking).
- Hausa, Yoruba, Igbo, and Pidgin language support on the citizen reporting portal.
- Official OSM/INEC Ward and LGA boundary polygons and a read-only Funder Portal.
