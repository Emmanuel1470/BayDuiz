# Bay Diuz Ltd — PHP/MySQL website with admin portal

The original Bay Diuz static site (same design, fonts, colours, layout and interactions) converted into a database-driven PHP 8 + MySQL application for standard cPanel hosting. Plain PHP with PDO, no frameworks, Composer or Node.js.

See **DEPLOYMENT.md** for step-by-step installation.

## Website
* Home, Inventory, Vehicle details, Services, Financing, About, Contact — all text editable from the admin.
* Inventory: search, make/model/year/price/fuel/transmission/condition/location/category/body filters, sorting, pagination, side-by-side comparison (up to 3), favourites, recently viewed.
* Vehicle page: swipeable gallery (thumbnails, arrows, keyboard, full-screen), full specifications, features, WhatsApp/Call, inspection booking, vehicle inquiry, financing link (EMI calculator pre-filled with the price), similar vehicles.
* Homepage concierge recommendations, EMI calculator, WhatsApp live chat, floating Call/WhatsApp buttons.
* Forms (contact, vehicle, inspection, financing, import, newsletter) save to the database; AJAX with no-JavaScript fallback; CSRF, honeypot, timing check and rate limiting; email alert to the business.
* SEO: per-page titles/descriptions, canonical URLs, Open Graph/Twitter tags, `/vehicles/slug/` URLs, dynamic `/sitemap.xml`, robots.txt, JSON-LD (AutoDealer, Car + Offer, BreadcrumbList, Service), image alt text, 301 redirects from the old `.html` pages.
* Performance: responsive `srcset` thumbnails, lazy loading, server-side pagination, indexed queries, cached static assets, gzip.

## Admin portal (`/admin/`)
Dashboard · Manage Vehicles · Add New Vehicle · Vehicle Categories · Brands · Vehicle Images · Manage Homepage · Website Content · Manage Services · Financing Information · Testimonials · Customer Inquiries · Website Settings · Admin Users · Activity Log · Change Password · Logout.

* Vehicles: add/edit/delete, publish/unpublish, feature, mark Available/Reserved/Sold/Unavailable, search/filter/sort/paginate, bulk actions, SEO fields, slug, features (tick list + add new), preview of unpublished vehicles.
* Images: multi-upload with previews, drag-and-drop, browser-side resizing of large phone photos, progress bars, set main photo, drag/arrow reorder, replace, delete, alt text. Server checks extension, MIME type, size and dimensions, then re-encodes every image (removing any hidden code), creates a 640×480 thumbnail and a max-1920px display image with random file names.
* Homepage: edit every section (hero, metrics, featured, brands, about, why-choose-us, services, categories, concierge, financing CTA, testimonials, newsletter), show/hide and reorder sections, pick featured vehicles.
* Inquiries: status (New, Contacted, In Progress, Resolved, Closed), private notes, reply by email/WhatsApp/call, filters, search, date range, bulk actions, CSV export, subscriber list.
* Roles: Super Admin (everything), Administrator (everything except users), Editor (vehicles, images, inquiries, testimonials).

## Security
`password_hash()`/`password_verify()`, session ID regeneration on login, HttpOnly/SameSite/Secure cookies, idle timeout, CSRF tokens on every form, PDO prepared statements everywhere, output escaping, login rate limiting (per user+IP and per IP), POST-only logout, role checks on every admin page and action, one-time installer protected by a private key and locked after use, no default credentials, `includes/` and config blocked from the web, PHP execution disabled in `uploads/`, security headers, activity log.

## Database
15 InnoDB tables with foreign keys and indexes: `admins`, `login_attempts`, `vehicles`, `vehicle_images`, `vehicle_categories`, `brands`, `vehicle_features`, `vehicle_feature_assignments`, `inquiries`, `testimonials`, `services`, `pages`, `homepage_sections`, `website_settings`, `activity_logs`. The SQL file contains the original site's text content but **no vehicles** and **no admin users**.
