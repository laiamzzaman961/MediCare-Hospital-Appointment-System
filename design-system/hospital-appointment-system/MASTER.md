# Design System: MediCare+ Hospital Management System (MASTER)

## Overview
This is the Master Source of Truth for the MediCare+ Hospital Management System design system, based on the **Soft UI Evolution** visual style and healthcare UI/UX intelligence from UI/UX Pro Max.

---

## 1. Visual & Aesthetic Principles

- **Primary Style**: Soft UI Evolution
- **Visual Personality**: Calming, trustworthy, professional, clean clinical light-mode
- **Card System**: White surfaces (`#FFFFFF`) with 12px border-radius, hairline borders (`0.5px solid #DEE2E6`), and subtle elevation shadows (`0 1px 2px rgba(0,0,0,0.05)`)
- **Anti-Patterns**: No purple blobs, no glowing neon borders, no dark mode by default, no emoji icons, no raw hex values in component code

---

## 2. Color Palette & Semantic Tokens

```css
:root {
  /* Brand & Role Colors */
  --color-primary: #4A90E2;          /* Soft Blue - Primary CTAs, active states */
  --color-primary-hover: #378ADD;    /* Hover blue */
  --color-secondary: #7ED321;        /* Sage Green - Highlights, success badges */
  --color-success: #28A745;          /* Green - Available, confirmed, paid */
  --color-warning: #FFC107;          /* Amber - Pending, in-visit, waiting */
  --color-error: #DC3545;            /* Red - Cancelled, urgent, errors */
  
  /* Neutral Surfaces & Text */
  --color-background: #F8F9FA;       /* Page canvas background */
  --color-surface: #FFFFFF;          /* Card & container surfaces */
  --color-surface-hover: #F1F3F5;    /* Row hover background */
  --color-sidebar: #1B315E;          /* Deep Navy - Navigation sidebar */
  --color-text-primary: #212529;     /* Body text */
  --color-text-secondary: #6C757D;   /* Muted labels & subtitles */
  --color-border: #DEE2E6;           /* 0.5px hairline dividers */
  --color-border-strong: #CED4DA;    /* Active focus rings */
}
```

---

## 3. Typography Hierarchy

- **Headings Font**: `Cormorant Garamond`, serif (weight 600) — used for section titles and page headers to evoke clinical trust
- **Body & UI Font**: `Montserrat` or `Anthropic Sans`, sans-serif (weight 400 & 500) — clean, highly legible
- **Base Size**: `16px` (accessibility minimum)
- **Scale**:
  - H1: `2.5rem` (40px)
  - H2: `2.0rem` (32px)
  - H3: `1.5rem` (24px)
  - Body: `1.0rem` (16px, line-height 1.5)
  - Small / Meta: `0.875rem` (14px)
  - Tiny / Badge: `0.75rem` (12px)

---

## 4. Role-Based Navigation & Workspace Rules

1. **Patient Portal**:
   - Navigation: Home, Appointments, Medical History, Prescriptions, Payment, Profile
   - Restricted: No access to doctor schedules or admin tools

2. **Receptionist Desk (Universal Floor Dashboard)**:
   - Navigation: Floor Overview, Doctor Switcher, Serial Queue, Walk-In Register, Payments, Daily Reports
   - Features: Doctor Switcher Bar, Live Patient Serial Queue (#01, #02...), Walk-in Token Generator
   - Restricted: No patient medical histories or doctor clinical prescription tools

3. **Doctor Workspace**:
   - Navigation: Schedule, Patients, Medical Records, Prescription Builder, Availability Toggle
   - Features: Shift availability toggle, appointment queue, prescription builder with medication search
   - Restricted: No front-desk walk-in registration or admin user CRUD

4. **Admin Console**:
   - Navigation: Overview, User Management, Doctor Management, Department Management, Reports, System Settings
   - Features: Executive KPIs, appointment trends chart, department breakdown pie chart, CRUD tables

---

## 5. Accessibility & Quality Checklist

- [x] All text meets WCAG AA contrast (4.5:1 minimum)
- [x] Min 44×44px touch targets on mobile
- [x] Visible keyboard focus outlines on all controls
- [x] Inline form validation messages
- [x] Icon fallback aria-labels
- [x] Responsive layout across 375px, 768px, 1024px, 1440px viewports