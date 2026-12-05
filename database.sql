-- -----------------------------------------------------------------------------
-- Bay Diuz Ltd — database schema
-- Compatible with MySQL 5.7+ / 8.x and MariaDB 10.3+ (cPanel / phpMyAdmin).
-- Import this file into the EMPTY database you created in cPanel.
-- It is safe to re-import: tables are only created when missing and default
-- content is only inserted when missing.
-- No vehicles and no admin accounts are created by this file. The first admin
-- is created securely through /install/.
-- -----------------------------------------------------------------------------

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- Administrators ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `username` VARCHAR(60) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('super_admin','admin','editor') NOT NULL DEFAULT 'admin',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME NULL DEFAULT NULL,
  `last_login_ip` VARCHAR(45) NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_email` (`email`),
  UNIQUE KEY `uq_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Login attempts (rate limiting) -----------------------------------------------
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_address` VARCHAR(45) NOT NULL,
  `identifier` VARCHAR(190) NOT NULL DEFAULT '',
  `success` TINYINT(1) NOT NULL DEFAULT 0,
  `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_ip_time` (`ip_address`, `attempted_at`),
  KEY `idx_login_ident` (`identifier`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vehicle categories ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vehicle_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL,
  `description` VARCHAR(500) NOT NULL DEFAULT '',
  `icon` VARCHAR(20) NOT NULL DEFAULT '',
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`),
  KEY `idx_categories_active` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Brands / manufacturers --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `brands` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL,
  `logo` VARCHAR(255) NULL DEFAULT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_brands_slug` (`slug`),
  UNIQUE KEY `uq_brands_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vehicles ----------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vehicles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(190) NOT NULL,
  `title` VARCHAR(190) NOT NULL,
  `brand_id` INT UNSIGNED NULL DEFAULT NULL,
  `model` VARCHAR(120) NOT NULL DEFAULT '',
  `year` SMALLINT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NULL DEFAULT NULL,
  `price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `mileage` INT UNSIGNED NOT NULL DEFAULT 0,
  `transmission` VARCHAR(40) NOT NULL DEFAULT '',
  `fuel_type` VARCHAR(40) NOT NULL DEFAULT '',
  `engine_capacity` VARCHAR(60) NOT NULL DEFAULT '',
  `body_type` VARCHAR(40) NOT NULL DEFAULT '',
  `drivetrain` VARCHAR(40) NOT NULL DEFAULT '',
  `exterior_color` VARCHAR(60) NOT NULL DEFAULT '',
  `interior_color` VARCHAR(60) NOT NULL DEFAULT '',
  `condition_type` VARCHAR(40) NOT NULL DEFAULT 'Foreign Used',
  `vin` VARCHAR(40) NOT NULL DEFAULT '',
  `location` VARCHAR(80) NOT NULL DEFAULT '',
  `description` TEXT NULL,
  `status` ENUM('Available','Reserved','Sold','Unavailable') NOT NULL DEFAULT 'Available',
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `featured_order` INT NOT NULL DEFAULT 0,
  `is_deal` TINYINT(1) NOT NULL DEFAULT 0,
  `seo_title` VARCHAR(190) NOT NULL DEFAULT '',
  `seo_description` VARCHAR(320) NOT NULL DEFAULT '',
  `views` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `sold_at` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vehicles_slug` (`slug`),
  KEY `idx_vehicles_public` (`is_published`, `status`, `created_at`),
  KEY `idx_vehicles_featured` (`is_featured`, `featured_order`),
  KEY `idx_vehicles_brand` (`brand_id`),
  KEY `idx_vehicles_category` (`category_id`),
  KEY `idx_vehicles_price` (`price`),
  KEY `idx_vehicles_year` (`year`),
  KEY `idx_vehicles_created_by` (`created_by`),
  CONSTRAINT `fk_vehicles_brand` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_vehicles_category` FOREIGN KEY (`category_id`) REFERENCES `vehicle_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_vehicles_admin` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vehicle images ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vehicle_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vehicle_id` INT UNSIGNED NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `thumb_path` VARCHAR(255) NULL DEFAULT NULL,
  `alt_text` VARCHAR(255) NOT NULL DEFAULT '',
  `width` INT UNSIGNED NOT NULL DEFAULT 0,
  `height` INT UNSIGNED NOT NULL DEFAULT 0,
  `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_images_vehicle` (`vehicle_id`, `is_primary`, `sort_order`),
  CONSTRAINT `fk_images_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vehicle features --------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vehicle_features` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_features_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vehicle_feature_assignments` (
  `vehicle_id` INT UNSIGNED NOT NULL,
  `feature_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`vehicle_id`, `feature_id`),
  KEY `idx_fa_feature` (`feature_id`),
  CONSTRAINT `fk_fa_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_fa_feature` FOREIGN KEY (`feature_id`) REFERENCES `vehicle_features` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Customer inquiries ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `inquiries` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inquiry_type` ENUM('Contact','Vehicle','Financing','Inspection','Import','General','Newsletter') NOT NULL DEFAULT 'General',
  `vehicle_id` INT UNSIGNED NULL DEFAULT NULL,
  `vehicle_title` VARCHAR(190) NOT NULL DEFAULT '',
  `name` VARCHAR(120) NOT NULL DEFAULT '',
  `email` VARCHAR(190) NOT NULL DEFAULT '',
  `phone` VARCHAR(40) NOT NULL DEFAULT '',
  `message` TEXT NULL,
  `meta` TEXT NULL,
  `status` ENUM('New','Contacted','In Progress','Resolved','Closed') NOT NULL DEFAULT 'New',
  `admin_notes` TEXT NULL,
  `handled_by` INT UNSIGNED NULL DEFAULT NULL,
  `source_page` VARCHAR(255) NOT NULL DEFAULT '',
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
  `user_agent` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_inquiries_status` (`status`, `created_at`),
  KEY `idx_inquiries_type` (`inquiry_type`, `created_at`),
  KEY `idx_inquiries_vehicle` (`vehicle_id`),
  KEY `idx_inquiries_ip` (`ip_address`, `created_at`),
  KEY `idx_inquiries_handled` (`handled_by`),
  CONSTRAINT `fk_inquiries_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_inquiries_admin` FOREIGN KEY (`handled_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Testimonials ------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `testimonials` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `role` VARCHAR(160) NOT NULL DEFAULT '',
  `quote` TEXT NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `photo` VARCHAR(255) NULL DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_testimonials_active` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Services ----------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `services` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(160) NOT NULL,
  `icon` VARCHAR(20) NOT NULL DEFAULT '',
  `description` TEXT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `show_in_footer` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_services_active` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inner pages content -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `title` VARCHAR(190) NOT NULL DEFAULT '',
  `meta_title` VARCHAR(190) NOT NULL DEFAULT '',
  `meta_description` VARCHAR(320) NOT NULL DEFAULT '',
  `content` LONGTEXT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pages_slug` (`slug`),
  KEY `idx_pages_updated_by` (`updated_by`),
  CONSTRAINT `fk_pages_admin` FOREIGN KEY (`updated_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Homepage sections -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `homepage_sections` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `section_key` VARCHAR(60) NOT NULL,
  `title` VARCHAR(190) NOT NULL DEFAULT '',
  `content` LONGTEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_homepage_key` (`section_key`),
  KEY `idx_homepage_order` (`is_active`, `sort_order`),
  KEY `idx_homepage_updated_by` (`updated_by`),
  CONSTRAINT `fk_homepage_admin` FOREIGN KEY (`updated_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Website settings --------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `website_settings` (
  `setting_key` VARCHAR(80) NOT NULL,
  `setting_value` TEXT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Activity logs -----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NULL DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `entity_type` VARCHAR(50) NOT NULL DEFAULT '',
  `entity_id` INT UNSIGNED NULL DEFAULT NULL,
  `details` VARCHAR(1000) NOT NULL DEFAULT '',
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_admin` (`admin_id`, `created_at`),
  KEY `idx_logs_created` (`created_at`),
  CONSTRAINT `fk_logs_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



-- =============================================================================
-- Default content (from the original Bay Diuz website). Edit it in the admin portal.
-- =============================================================================

INSERT IGNORE INTO `website_settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'Bay Diuz Ltd'),
('site_tagline', 'Creating a higher standard'),
('logo', 'assets/images/bay-diuz-logo.jpg'),
('favicon', 'assets/images/bay-diuz-logo.jpg'),
('phone', '+2348032250798'),
('whatsapp', '2348032250798'),
('email', 'info@baydiuz.com'),
('notify_email', 'info@baydiuz.com'),
('address', '57 Funsho Williams Ave, Oke Ira, Lagos, Nigeria'),
('map_query', '57 Funsho Williams Ave, Oke Ira, Lagos, Nigeria'),
('business_hours', 'Mon - Sat: 8:00am - 6:00pm'),
('social_handle', '@ bay-diuz nig limited'),
('social_facebook', ''),
('social_instagram', ''),
('social_x', ''),
('social_tiktok', ''),
('social_youtube', ''),
('social_linkedin', ''),
('currency_code', 'NGN'),
('currency_symbol', 'NGN '),
('seo_title', 'Bay Diuz Ltd | Premium Cars and Vehicle Importation in Nigeria'),
('seo_description', 'Premium foreign-used and brand-new vehicles delivered across Nigeria with trusted automobile sales, vehicle importation, inspection, and fleet supply services.'),
('og_image', 'assets/images/bay-diuz-logo.jpg'),
('footer_about', 'Premium automobile sales, importation, inspection, and fleet supply for individuals and organizations across Nigeria.'),
('footer_copyright', 'Copyright {year} Bay Diuz Ltd. All rights reserved.'),
('whatsapp_message', 'Hello Bay Diuz Ltd, I am interested in this vehicle.'),
('chat_enabled', '1'),
('chat_greeting', 'Hello, welcome to Bay Diuz Ltd. Which vehicle or service can we help with today?'),
('inventory_per_page', '12'),
('show_sold', '1'),
('seo_urls', '1'),
('google_site_verification', '');

INSERT IGNORE INTO `homepage_sections` (`section_key`, `title`, `content`, `is_active`, `sort_order`) VALUES
('hero', 'Hero Banner', '{"eyebrow":"Premium automobile sales and importation","heading":"Drive Excellence With Bay Diuz Ltd","description":"Premium Foreign Used and Brand-New Vehicles Delivered Across Nigeria.","background_image":"https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=2200&q=84","cta1_text":"View Inventory","cta1_link":"inventory.php","cta2_text":"Contact Us","cta2_link":"contact.php","metrics":[{"value":"700+","label":"Vehicles sourced and delivered"},{"value":"36","label":"States served across Nigeria"},{"value":"24h","label":"Fast inquiry response time"},{"value":"4.9/5","label":"Customer satisfaction rating"}]}', 1, 10),
('featured', 'Featured Vehicles', '{"eyebrow":"Featured Cars","title":"Handpicked premium listings","copy":"Verified vehicles selected for condition, value, comfort, and strong ownership confidence.","button_text":"View All Vehicles","count":"6"}', 1, 20),
('brands', 'Featured Brands', '{"eyebrow":"Featured Brands","title":"Shop the marques our clients trust"}', 1, 25),
('about', 'About Section', '{"eyebrow":"About Bay Diuz Ltd","title":"Raising the standard for automobile sales in Nigeria.","text":"Bay Diuz Ltd is a Nigerian automobile sales and vehicle importation company focused on premium foreign-used and brand-new vehicles. We serve individuals, corporate organizations, car enthusiasts, and buyers who want a clearer path to quality vehicle ownership.","image":"https://images.unsplash.com/photo-1563720223185-11003d516935?auto=format&fit=crop&w=1600&q=82","button_text":"Learn More","button_link":"about.php"}', 0, 28),
('why_choose', 'Why Choose Us', '{"eyebrow":"Why Choose Us","title":"A dealership experience built around trust","copy":"Bay Diuz Ltd combines premium vehicle sourcing with careful inspection, transparent advice, and responsive support.","items":[{"icon":"Check","title":"Verified vehicles only","text":"Every listing is inspected for condition, documentation, history, and market value before it reaches buyers."},{"icon":"Import","title":"Importation expertise","text":"We coordinate sourcing, shipping, customs clearance, and delivery for clients importing from trusted global markets."},{"icon":"Price","title":"Transparent pricing","text":"Clear vehicle pricing, finance guidance, and no-pressure consultation help buyers make confident decisions."},{"icon":"Care","title":"After-sale support","text":"Our team stays close after purchase with inspection bookings, documentation support, and owner advisory."}]}', 1, 30),
('services', 'Services Section', '{"eyebrow":"Our Services","title":"Automobile services designed for confidence","copy":"From sourcing to delivery, Bay Diuz supports the full ownership journey.","count":"6"}', 0, 35),
('categories', 'Vehicle Categories', '{"eyebrow":"Vehicle Categories","title":"Inventory for private buyers, executives, and corporate fleets","copy":"From efficient sedans to luxury SUVs and company fleet procurement, Bay Diuz helps match each buyer with the right ownership profile."}', 1, 40),
('concierge', 'Vehicle Concierge (Recommendations)', '{"eyebrow":"AI Concierge","title":"Get a smarter vehicle shortlist","copy":"Choose your budget and driving need. Bay Diuz can turn that into a focused set of recommendations for Nigerian roads, resale value, and ownership comfort.","budgets":[{"amount":"70000000","label":"Under NGN 70m"},{"amount":"120000000","label":"Under NGN 120m"},{"amount":"180000000","label":"Under NGN 180m"},{"amount":"0","label":"Premium open budget"}]}', 1, 50),
('financing', 'Financing Call To Action', '{"eyebrow":"Financing","title":"Flexible purchase planning for high-value vehicles","copy":"Estimate monthly payments, understand eligibility, and request finance guidance before selecting a vehicle.","items":[{"icon":"EMI","title":"Transparent EMI planning"},{"icon":"Ready","title":"Eligibility guidance"},{"icon":"Test","title":"Inspection before commitment"}],"cta_badge":"Call To Action","cta_title":"Ready to secure your next vehicle?","cta_text":"Speak with Bay Diuz for availability, financing guidance, test drive booking, or import sourcing.","cta1_text":"Explore Financing","cta1_link":"financing.php","cta2_text":"Talk to Sales","cta2_link":"contact.php"}', 1, 60),
('testimonials', 'Customer Testimonials', '{"eyebrow":"Customer Testimonials","title":"Trusted by buyers who value clarity","copy":"Clients choose Bay Diuz for a calmer, more transparent vehicle purchase and importation experience."}', 1, 70),
('newsletter', 'Newsletter / Deal Alerts', '{"eyebrow":"Featured Deals","title":"Get premium inventory alerts before the market moves.","copy":"Receive curated listings, import opportunities, and finance-ready deals from Bay Diuz Ltd.","placeholder":"Email for premium vehicle alerts","button_text":"Subscribe"}', 1, 80);

INSERT IGNORE INTO `pages` (`slug`, `title`, `meta_title`, `meta_description`, `content`) VALUES
('about', 'About Page', 'About Bay Diuz Ltd | Premium Automobile Sales in Nigeria', 'Learn about Bay Diuz Ltd, a Nigerian automobile sales and vehicle importation company focused on premium foreign-used and brand-new vehicles.', '{"hero_badge":"About Bay Diuz Ltd","hero_title":"Raising the standard for automobile sales in Nigeria.","hero_text":"Bay Diuz Ltd is a Nigerian automobile sales and vehicle importation company focused on premium foreign-used and brand-new vehicles. We serve individuals, corporate organizations, car enthusiasts, and buyers who want a clearer path to quality vehicle ownership.","hero_image":"https://images.unsplash.com/photo-1563720223185-11003d516935?auto=format&fit=crop&w=1600&q=82","cards":[{"icon":"Aim","title":"Mission","text":"To help Nigerians buy and import vehicles with confidence through verified inventory, transparent guidance, and dependable service."},{"icon":"View","title":"Vision","text":"To become one of Nigeria''s most trusted premium automobile brands for vehicle sales, importation, and fleet supply."},{"icon":"Trust","title":"Promise","text":"To deliver a professional buying experience that protects the customer''s time, budget, and long-term ownership value."}],"story_eyebrow":"Company Story","story_title":"Built for customers who expect better","story_text":"Bay Diuz Ltd was created to make the vehicle purchase process feel more premium, more accountable, and easier to understand. Our team helps buyers navigate inventory choices, import costs, documentation, inspection, and delivery with a calm professional process.","stats":[{"value":"700+","label":"Vehicles sourced and delivered"},{"value":"36","label":"States served across Nigeria"},{"value":"24h","label":"Fast inquiry response time"},{"value":"4.9/5","label":"Customer satisfaction rating"}],"values_eyebrow":"Core Values","values_title":"The principles behind every transaction","values_text":"Our process is designed to protect trust before, during, and after purchase.","values":["Integrity in every transaction","Premium vehicle standards","Customer-first advisory","Transparent documentation","Long-term ownership support"],"trust_title":"Why customers trust Bay Diuz Ltd","trust_paragraphs":["We verify vehicle details, explain ownership costs, and make documentation a central part of the buying experience.","Customers can request inspection, importation support, fleet sourcing, and financing guidance without losing the premium standard expected from a serious dealership.","From Lagos to customers across Nigeria, Bay Diuz aims to make vehicle ownership feel clear, secure, and worth the investment."]}'),
('services', 'Services Page', 'Vehicle Services | Sales, Importation, Customs Clearance | Bay Diuz Ltd', 'Vehicle sales, importation, customs clearance, inspection, fleet supply and auto consultation from Bay Diuz Ltd.', '{"hero_eyebrow":"Bay Diuz Services","hero_title":"Premium vehicle services from sourcing to delivery.","hero_text":"Whether you are buying locally, importing, clearing, inspecting, or sourcing a fleet, Bay Diuz provides structured support for the full ownership journey.","hero_image":"https://images.unsplash.com/photo-1549924231-f129b911e442?auto=format&fit=crop&w=1800&q=82","list_eyebrow":"What We Do","list_title":"Automobile services designed for confidence","list_text":"Each service is built around verified information, clear expectations, and premium customer handling.","process_eyebrow":"Importation Process","process_title":"A clear route from vehicle brief to Nigerian delivery","process_text":"Bay Diuz supports customers through vehicle selection, international sourcing, payment guidance, shipping, customs clearance, inspection, and final delivery.","process_steps":["Confirm vehicle brief, budget, trim, mileage, and destination.","Source verified options from trusted international markets.","Coordinate shipping, documentation, customs, and inspection.","Deliver the vehicle with clear handover and after-sale support."],"form_title":"Vehicle Import Request","form_button":"Request Import Quote"}'),
('financing', 'Financing Page', 'Vehicle Financing & EMI Calculator | Bay Diuz Ltd', 'Estimate EMI payments, understand eligibility, and request vehicle financing guidance from Bay Diuz Ltd.', '{"hero_eyebrow":"Vehicle Financing","hero_title":"Plan your premium vehicle purchase with confidence.","hero_text":"Estimate EMI payments, understand eligibility, and request financing guidance before committing to a vehicle.","calc_title":"Financing Calculator","calc_price":"78000000","calc_down":"18000000","calc_rate":"21","calc_months":"36","calc_note":"Estimates are for planning only. Final rates, tenor and approval depend on the finance partner and your documentation.","form_title":"Loan Application","form_button":"Submit Application","income_ranges":["NGN 1m to 3m","NGN 3m to 7m","NGN 7m+"],"eligibility_eyebrow":"Eligibility","eligibility_title":"What helps your financing application move faster","eligibility_text":"Bay Diuz helps customers prepare the right documentation and match vehicle choices to practical repayment plans.","eligibility_items":[{"icon":"ID","title":"Valid means of identification"},{"icon":"Income","title":"Proof of income or business cashflow"},{"icon":"Pay","title":"Down payment readiness"},{"icon":"Check","title":"Vehicle inspection confirmation"}]}'),
('contact', 'Contact Page', 'Contact Bay Diuz Ltd | Lagos Vehicle Consultants', 'Call, message, or visit Bay Diuz Ltd for vehicle availability, importation requests, inspection bookings, and finance guidance.', '{"hero_eyebrow":"Contact Bay Diuz","hero_title":"Talk to a premium vehicle consultant.","hero_text":"Call, message, or visit Bay Diuz Ltd for vehicle availability, importation requests, inspection bookings, and finance guidance.","office_eyebrow":"Office Details","office_title":"Bay Diuz Ltd, Lagos","form_title":"Send a Message","form_text":"A Bay Diuz consultant will respond with the next best step.","form_button":"Send Message","show_map":"1"}'),
('inventory', 'Inventory Page', 'Vehicle Inventory | Premium Cars for Sale in Nigeria | Bay Diuz Ltd', 'Browse verified foreign-used and brand-new vehicles for sale in Nigeria. Filter by make, model, year, price, fuel type, transmission and condition.', '{"hero_eyebrow":"Vehicle Inventory","hero_title":"Compare, shortlist, and inquire about verified premium vehicles.","hero_text":"Use instant search and advanced filters to find the right make, model, price range, condition, location, fuel type, and transmission.","empty_title":"Let Bay Diuz source it for you","empty_text":"Adjust your filters or send an import request for your exact model, year, trim, and budget."}'),
('vehicle', 'Vehicle Details Page', '', '', '{"finance_title":"Financing Options","finance_text":"Finance consultation, down-payment planning, EMI estimates, and inspection-before-commitment support are available on request.","specs_eyebrow":"Specifications","specs_title":"Everything buyers need to assess fit","specs_text":"Key mechanical, ownership, and availability details for fast decision-making.","inquiry_eyebrow":"Vehicle Inquiry","inquiry_title":"Need more details before inspection?","inquiry_text":"Send a question and Bay Diuz will respond with availability, documentation status, and next steps."}');

INSERT IGNORE INTO `services` (`id`, `title`, `icon`, `description`, `sort_order`, `is_active`, `show_in_footer`) VALUES
(1, 'Vehicle Sales', 'Car', 'Foreign-used and brand-new cars selected for Nigerian roads, resale value, and ownership confidence.', 10, 1, 1),
(2, 'Vehicle Importation', 'Ship', 'End-to-end sourcing and import support from purchase confirmation to doorstep delivery.', 20, 1, 1),
(3, 'Customs Clearance', 'Docs', 'Documentation, duty guidance, and clearance coordination for a smoother import process.', 30, 1, 1),
(4, 'Vehicle Inspection', 'Check', 'Detailed pre-purchase inspections, roadworthiness checks, and condition reports.', 40, 1, 0),
(5, 'Fleet Supply', 'Fleet', 'Procurement and delivery programs for companies, executives, logistics teams, and institutions.', 50, 1, 1),
(6, 'Auto Consultation', 'Guide', 'Market guidance, resale advice, vehicle matching, and ownership cost planning.', 60, 1, 0);

INSERT IGNORE INTO `testimonials` (`id`, `name`, `role`, `quote`, `rating`, `sort_order`, `is_active`) VALUES
(1, 'Chinedu Okafor', 'Business owner, Lagos', 'Bay Diuz handled the process like a premium concierge. The pricing was clear, the car was clean, and the paperwork was ready.', 5, 10, 1),
(2, 'Amina Yusuf', 'Corporate fleet buyer', 'We needed reliable SUVs for senior staff. Their team delivered multiple inspected vehicles on schedule and kept every update professional.', 5, 20, 1),
(3, 'Tolu Adeyemi', 'First-time importer', 'The importation guidance was the difference. I knew the cost, timeline, and documents before paying a naira.', 5, 30, 1);

INSERT IGNORE INTO `vehicle_categories` (`name`, `slug`, `description`, `icon`, `sort_order`, `is_active`) VALUES
('Executive SUVs', 'executive-suvs', 'Premium SUVs for families and executives.', 'SUV', 10, 1),
('Luxury Sedans', 'luxury-sedans', 'Comfortable executive saloons and luxury sedans.', 'Lux', 20, 1),
('Corporate Fleets', 'corporate-fleets', 'Fleet-ready vehicles for organizations and institutions.', 'Fleet', 30, 1),
('Hybrid & Electric', 'hybrid-electric', 'Efficient hybrid and electric vehicles.', 'EV', 40, 1);

INSERT IGNORE INTO `brands` (`name`, `slug`, `is_featured`, `sort_order`) VALUES
('Toyota', 'toyota', 1, 10),
('Lexus', 'lexus', 1, 20),
('Mercedes-Benz', 'mercedes-benz', 1, 30),
('BMW', 'bmw', 1, 40),
('Honda', 'honda', 1, 50),
('Land Rover', 'land-rover', 1, 60),
('Ford', 'ford', 0, 70),
('Hyundai', 'hyundai', 0, 80),
('Kia', 'kia', 0, 90),
('Nissan', 'nissan', 0, 100),
('Audi', 'audi', 0, 110),
('Volkswagen', 'volkswagen', 0, 120),
('Peugeot', 'peugeot', 0, 130),
('Porsche', 'porsche', 0, 140),
('Acura', 'acura', 0, 150),
('Infiniti', 'infiniti', 0, 160),
('Jeep', 'jeep', 0, 170),
('Mazda', 'mazda', 0, 180),
('Mitsubishi', 'mitsubishi', 0, 190),
('Volvo', 'volvo', 0, 200);

INSERT IGNORE INTO `vehicle_features` (`name`) VALUES
('360 camera'),
('Adaptive cruise control'),
('Air suspension'),
('Ambient lighting'),
('Android Auto'),
('Apple CarPlay'),
('Blind spot monitoring'),
('Bluetooth'),
('Cooled seats'),
('Heads-up display'),
('Heated seats'),
('Keyless entry'),
('Lane assist'),
('Leather seats'),
('Navigation system'),
('Panoramic roof'),
('Parking sensors'),
('Power tailgate'),
('Premium audio'),
('Push-button start'),
('Rear entertainment'),
('Reverse camera'),
('Sunroof'),
('Third-row seating'),
('Wireless charging');

SET FOREIGN_KEY_CHECKS = 1;
