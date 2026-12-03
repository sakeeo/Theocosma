# Graph Report - laravel-company-profile-cms  (2026-12-03)

## Corpus Check
- Corpus is ~27,927 words - fits in a single context window. You may not need a graph.

## Summary
- 215 nodes · 252 edges · 28 communities (10 shown, 18 thin omitted)
- Extraction: 92% EXTRACTED · 8% INFERRED · 0% AMBIGUOUS · INFERRED: 19 edges (avg confidence: 0.92)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Composer Package Manifest
- User Model & Core Configs
- Frontend Vite & Tailwind Setup
- Base Database Migrations
- Figma Admin Wireframe Screens
- CMS UI/UX Spec & Mockup
- PRD CMS Functional Modules
- Laravel Application Bootstrap
- Composer Lifecycle Scripts
- PHP Dev & Testing Dependencies
- Composer Plugin & Autoload Config
- Application Service Provider
- Feature Test Scaffolding
- Database Seeder Scaffolding
- Unit Test Scaffolding
- Laravel Boost Agent Guidelines
- Base HTTP Controller

## God Nodes (most connected - your core abstractions)
1. `scripts` - 9 edges
2. `User` - 8 edges
3. `require-dev` - 8 edges
4. `CompanyCMS Page Editor Screen (1440x900)` - 7 edges
5. `CompanyCMS Pages Table Screen (1440x900)` - 7 edges
6. `CompanyCMS Media Library Vault Screen (1440x900)` - 7 edges
7. `CompanyCMS Dashboard Screen (1440x900)` - 6 edges
8. `CompanyCMS Design Tokens (Zinc Neutral, Indigo Accent, Inter/JetBrains Mono)` - 6 edges
9. `CompanyCMS Contact Submissions Inbox Screen (1440x900)` - 6 edges
10. `AppServiceProvider` - 5 edges

## Surprising Connections (you probably didn't know these)
- `LC Project Brand Icon (64x64 Cyan)` --conceptually_related_to--> `CompanyCMS Design Tokens (Zinc Neutral, Indigo Accent, Inter/JetBrains Mono)`  [INFERRED]
  assets/icon.svg → docs/design/cms-dashboard-figma-frame.svg
- `PRD: Laravel Company Profile CMS v1.0` --conceptually_related_to--> `Laravel Company Profile CMS README`  [INFERRED]
  docs/PRD-Laravel-Company-Profile-CMS.md → README.md
- `Technical SEO, Schema.org JSON-LD & Redirects (SEO)` --conceptually_related_to--> `Public robots.txt Default Crawler Policy`  [INFERRED]
  docs/PRD-Laravel-Company-Profile-CMS.md → public/robots.txt
- `Section-Based Page Editor UI Spec` --implements--> `Section-Based Page Editor & PageSectionRegistry (SECT)`  [EXTRACTED]
  docs/design/cms-dashboard-uiux-spec.md → docs/PRD-Laravel-Company-Profile-CMS.md
- `Mockup Figma Design Tokens View` --implements--> `Figma Design Tokens (Colors, Typography, Grid)`  [INFERRED]
  docs/design/cms-dashboard-mockup.html → docs/design/cms-dashboard-uiux-spec.md

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Public Page Rendering, Hydration & SEO Pipeline** — docs_prd_laravel_company_profile_cms_page_management, docs_prd_laravel_company_profile_cms_section_page_editor, docs_prd_laravel_company_profile_cms_section_hydration_n1, docs_prd_laravel_company_profile_cms_seo_manager, docs_prd_laravel_company_profile_cms_navigation_menus [EXTRACTED 1.00]
- **Centralized Media Vault & Cross-Content Usage Tracking** — docs_prd_laravel_company_profile_cms_media_vault, docs_prd_laravel_company_profile_cms_section_page_editor, docs_prd_laravel_company_profile_cms_blog_categories, docs_prd_laravel_company_profile_cms_website_settings [EXTRACTED 1.00]
- **Admin UI/UX Specification to Interactive Prototype** — docs_prd_laravel_company_profile_cms_admin_ui_spec, docs_design_cms_dashboard_uiux_spec_design_system, docs_design_cms_dashboard_uiux_spec_design_tokens, docs_design_cms_dashboard_mockup_interactive_prototype [INFERRED 0.95]
- **CompanyCMS Admin Panel 1440x900 Screen Suite** — docs_design_cms_dashboard_figma_frame_dashboard_screen, docs_design_cms_02_page_editor_figma_page_editor_screen, docs_design_cms_03_pages_table_figma_pages_table_screen, docs_design_cms_04_media_library_figma_media_library_screen, docs_design_cms_05_contact_inbox_figma_contact_inbox_screen [INFERRED 0.95]
- **Page Authoring & Media Usage Tracking Flow** — docs_design_cms_03_pages_table_figma_pages_table_screen, docs_design_cms_02_page_editor_figma_page_editor_screen, docs_design_cms_02_page_editor_figma_seo_settings_panel, docs_design_cms_04_media_library_figma_media_library_screen, docs_design_cms_04_media_library_figma_media_inspector [INFERRED 0.85]
- **Dashboard KPI Aggregation Across CMS Modules** — docs_design_cms_dashboard_figma_frame_dashboard_screen, docs_design_cms_dashboard_figma_frame_kpi_cards, docs_design_cms_03_pages_table_figma_pages_table_screen, docs_design_cms_04_media_library_figma_media_library_screen, docs_design_cms_05_contact_inbox_figma_contact_inbox_screen [EXTRACTED 1.00]

## Communities (28 total, 18 thin omitted)

### Community 0 - "Composer Package Manifest"
Cohesion: 0.08
Nodes (23): autoload, autoload-dev, psr-4, psr-4, description, extra, laravel, keywords (+15 more)

### Community 2 - "Frontend Vite & Tailwind Setup"
Cohesion: 0.13
Nodes (20): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, optionalDependencies, @laravel/multiplex@^0.4.1 (+12 more)

### Community 3 - "Base Database Migrations"
Cohesion: 0.16
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 4 - "Figma Admin Wireframe Screens"
Cohesion: 0.19
Nodes (19): LC Project Brand Icon (64x64 Cyan), CompanyCMS Page Editor Screen (1440x900), Publishing & Attributes Sidebar (Status, Publish Date, Template, Homepage Toggle), Drag-and-Drop Page Section Builder (hero, services_grid, stats, testimonials, cta), SEO Settings Panel (Meta Title/Description Counters & OG Image Picker), Pages Management Data Table & Status Filter Pills, CompanyCMS Pages Table Screen (1440x900), Media Asset Card Grid (WebP, PNG, SVG, PDF with Usage Badges) (+11 more)

### Community 5 - "CMS UI/UX Spec & Mockup"
Cohesion: 0.15
Nodes (17): Mockup Dashboard View (/admin), Mockup Page Editor View (PRD 9.2), Interactive HTML/CSS Admin Dashboard Mockup, Mockup Figma Design Tokens View, Dashboard Overview Screen Spec, Clean Editorial Admin UI/UX Design Spec, Figma Design Tokens (Colors, Typography, Grid), Section-Based Page Editor UI Spec (+9 more)

### Community 6 - "PRD CMS Functional Modules"
Cohesion: 0.25
Nodes (11): Blog Posts & Hierarchical Categories (BLOG & CAT), Contact Form & Anti-Spam Inbox (CONT), Centralized Media Vault & Usage Tracking (MEDIA), Navigation Menu Management (NAV), Dynamic Page Management & Draft Preview (PAGE), Rich Text Editor & HTML Purifier Pipeline (RTE), Batch Media Hydration & N+1 Query Prevention, Section-Based Page Editor & PageSectionRegistry (SECT) (+3 more)

### Community 7 - "Laravel Application Bootstrap"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 8 - "Composer Lifecycle Scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 9 - "PHP Dev & Testing Dependencies"
Cohesion: 0.25
Nodes (8): require-dev, fakerphp/faker, laravel/pail, laravel/pao, laravel/pint, mockery/mockery, nunomaduro/collision, phpunit/phpunit

### Community 10 - "Composer Plugin & Autoload Config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

## Knowledge Gaps
- **16 isolated node(s):** `Laravel Boost Agent Guidelines (AGENTS.md)`, `Laravel Boost Agent Guidelines (CLAUDE.md)`, `Laravel Company Profile CMS README`, `Public robots.txt Default Crawler Policy`, `Modular Monolith & Service Layer Architecture` (+11 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 98 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **18 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `scripts` connect `Composer Lifecycle Scripts` to `Composer Package Manifest`?**
  _High betweenness centrality (0.015) - this node is a cross-community bridge._
- **Are the 3 inferred relationships involving `CompanyCMS Page Editor Screen (1440x900)` (e.g. with `CompanyCMS Admin Shell (240px Sidebar + 56px Topbar)` and `CompanyCMS Design Tokens (Zinc Neutral, Indigo Accent, Inter/JetBrains Mono)`) actually correct?**
  _`CompanyCMS Page Editor Screen (1440x900)` has 3 INFERRED edges - model-reasoned connections that need verification._
- **What connects `Laravel Boost Agent Guidelines (AGENTS.md)`, `Laravel Boost Agent Guidelines (CLAUDE.md)`, `Laravel Company Profile CMS README` to the rest of the system?**
  _16 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Composer Package Manifest` be split into smaller, more focused modules?**
  _Cohesion score 0.08333333333333333 - nodes in this community are weakly interconnected._
- **Why does `require-dev` connect `PHP Dev & Testing Dependencies` to `Composer Package Manifest`?**
  _High betweenness centrality (0.013) - this node is a cross-community bridge._
- **Should `User Model & Core Configs` be split into smaller, more focused modules?**
  _Cohesion score 0.11688311688311688 - nodes in this community are weakly interconnected._
- **Why does `config` connect `Composer Plugin & Autoload Config` to `Composer Package Manifest`?**
  _High betweenness centrality (0.011) - this node is a cross-community bridge._