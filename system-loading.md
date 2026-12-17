# System loading improvement tracker

This file tracks performance work for GarageHQ. The goal is to improve perceived and measured loading time without replacing the Laravel + Livewire application with React.

## Baseline to capture

- [ ] Record server response time for Dashboard, Work Orders, Customers, Inventory, Billing, and Reports.
- [ ] Record database query count and total query time for those pages.
- [ ] Record browser load time and largest contentful paint on local and production.
- [ ] Record production PHP, database, and web-server versions/configuration.

## In progress

- [x] Use Livewire navigation for internal sidebar and Quick access links.
- [x] Avoid recalculating the authorized Quick access module tree more than once per request.
- [x] Cache the admin tenant-health summary for 30 seconds.
- [x] Add configurable slow-request logging with query count and query time.
- [ ] Review production slow-request logs and rank the slowest pages.

## Planned improvements

### Database and backend

- [ ] Find and fix N+1 queries using query profiling.
- [ ] Replace large unbounded `get()` calls with pagination, limits, or aggregate queries.
- [ ] Add indexes based on measured slow queries and common filters.
- [ ] Cache stable shared data such as permissions, plans, settings, and navigation.
- [ ] Move heavy reports and exports to queued jobs where appropriate.

### Livewire and page rendering

- [ ] Lazy-load heavy dashboard/report sections.
- [ ] Keep polling limited to components that need live updates.
- [ ] Use lightweight query-specific view models for large tables.
- [ ] Add loading states only around the action or component being processed.

### Frontend and infrastructure

- [ ] Measure the Vite bundles and split unusually large page-only assets.
- [ ] Confirm production OPcache, config/route/view caches, compression, and browser caching.
- [ ] Confirm database connection pooling/latency and web-server keep-alive settings.

## React decision

Do not rewrite the application in React until profiling shows a browser-side rendering problem. React may be appropriate later for a highly interactive module, but it will not by itself fix slow PHP queries, database access, or server response time.
