Act as a senior Laravel software architect and full-stack developer.

I want to build a professional photography contest listing website using Laravel. The website will collect, manage, and display photography contests, awards, grants, open calls, exhibitions, and submission opportunities from around the world.

Technology stack:

- Laravel 12
- vue
- MySQL
- Blade
- AdminLTE for admin dashboard
- Bootstrap/Tailwind-compatible responsive frontend
- Laravel Spatie Permission for role and permission management
- Laravel Scheduler/Queue for automated scraping
- SEO-friendly structure

Main goal:
Create a fully dynamic, mobile-first, SEO-friendly, subscription-based photography contest listing platform.

Core features:

1. Frontend Website
   The frontend must be fully responsive for:

- Mobile
- Tablet
- Laptop
- Large desktop
- Square screen
- Ultra-wide screen

Frontend pages:

- Home page
- Contest listing page
- Contest details page
- Category wise contests
- Country wise contests
- Free contests
- Paid contests
- Deadline soon contests
- Blog/news page
- About us
- Contact us
- Pricing/subscription page
- Login/register page
- User dashboard

The design must be clean, professional, fast-loading, modern, and photography-focused.

2. Contest Management
   Admin can manage:

- Contest title
- Organizer
- Category
- Country
- Entry fee
- Prize
- Deadline
- Submission link
- Official website link
- Description
- Rules
- Eligibility
- Image/banner
- Tags
- SEO title
- SEO description
- SEO keywords
- Status: pending, published, archived, rejected

3. Daily Scraping System
   The system should scrape contest data every day from selected source websites.

Important:

- Scraped data will not be published directly.
- New scraped contests will go to pending status.
- Admin will review and publish manually.
- Duplicate entries must be prevented.

Duplicate checking logic:
Create a unique hash using:

- Contest title
- Organizer
- Deadline
- Source URL

Use Laravel updateOrCreate or firstOrCreate to prevent duplicate entries.

4. Admin Dashboard
   Use AdminLTE for the full admin panel.

Admin dashboard must include:

- Total contests
- Published contests
- Pending scraped contests
- Expired contests
- Total users
- Active subscribers
- Revenue summary
- Subscription package summary
- Today’s scraped contests
- Recent user activity

Admin can manage:

- Users
- Roles
- Permissions
- Contests
- Categories
- Countries
- Tags
- Scraping sources
- Subscription packages
- Payment settings
- SEO settings
- Website menus
- Pages
- Blog posts
- Homepage sections
- Footer content
- Contact info
- Social media links
- Google Analytics
- Google Tag Manager
- Google Search Console verification
- Facebook Pixel
- Facebook Messenger chat plugin

5. Role and Permission System
   Use Laravel Spatie Permission.

Roles:

- Super Admin
- Admin
- Editor
- Moderator
- Subscriber
- Free User

Permissions:

- Manage users
- Manage roles
- Manage contests
- Publish contests
- Manage subscriptions
- Manage settings
- Manage SEO
- Manage scraping sources
- View reports

6. User System
   Users can:

- Register
- Login
- Update profile
- View contests
- Save favorite contests
- Track viewed contests
- Subscribe to package
- View subscription history

7. Free View Limit
   Each free user can view a limited number of contest submission links per day.

Example:

- A free user can view 2 contest links per day.
- After reaching the limit, the user will see a subscription message.
- The daily free limit must be configurable from the admin panel.

Admin can set:

- Daily free link view limit
- Whether guest users can view links or not
- Free user access rules

8. Subscription Package System
   Admin can create and manage packages.

Package fields:

- Package name
- Price
- Duration
- Daily link view limit
- Monthly link view limit
- Unlimited access option
- Featured badge
- Status

User subscription:

- Active
- Expired
- Cancelled
- Pending payment

9. Payment System
   The system should be ready for:

- Manual payment
- bKash
- Nagad
- Stripe
- PayPal

For manual payment:

- User submits transaction ID
- Admin verifies payment
- Subscription activates after approval

10. SEO System
    The full website must be SEO friendly.

SEO features:

- Dynamic meta title
- Dynamic meta description
- Dynamic keywords
- Open Graph tags
- Twitter card tags
- Canonical URL
- Sitemap XML
- Robots.txt
- Schema markup for contest/event pages
- SEO-friendly URLs
- Slug-based routing

11. Tracking and Marketing Setup
    Admin can manage:

- Google Analytics tracking ID
- Google Tag Manager code
- Google Search Console verification meta tag
- Facebook Pixel ID
- Facebook Messenger chat plugin code

All tracking scripts must be dynamically managed from the admin panel.

12. Menu and Content Management
    Admin can manage all website content dynamically.

Admin can manage:

- Header menu
- Footer menu
- Homepage banners
- Homepage sections
- Static pages
- About page
- Contact page
- Terms and conditions
- Privacy policy
- FAQ
- Advertisement banners

13. Responsive Requirement
    The website must be perfectly responsive on:

- 320px mobile
- 375px mobile
- 414px mobile
- 768px tablet
- 1024px laptop
- 1366px desktop
- 1440px large screen
- 1920px full HD screen
- Square screen layouts

No horizontal scrolling should appear.

14. Performance Requirement
    The website must be optimized for:

- Fast loading
- Lazy loading images
- Cached settings
- Optimized database queries
- Pagination
- Sitemap generation
- Queue-based scraping
- Cron job scheduling

15. Required Laravel Modules
    Create complete structure for:

- Migrations
- Models
- Controllers
- Form Requests
- Services
- Policies
- Middleware
- Routes
- Blade views
- AdminLTE layouts
- Seeder
- Factory
- Queue jobs
- Scheduler commands

16. Suggested Database Tables
    Create database schema for:

- users
- roles
- permissions
- contests
- categories
- countries
- tags
- contest_tag
- contest_sources
- scraped_logs
- link_view_logs
- subscription_packages
- user_subscriptions
- payments
- pages
- menus
- menu_items
- site_settings
- seo_settings
- tracking_settings
- blog_posts
- contact_messages
- advertisements

17. Security
    Implement:

- CSRF protection
- XSS protection
- Role-based access control
- Admin route protection
- Rate limiting
- Secure scraping request headers
- Validation for all forms
- Safe external link handling

18. Final Output Needed
    Please provide:

- Full project architecture
- Database design
- Migration structure
- Model relationships
- AdminLTE dashboard structure
- Frontend page structure
- Route structure
- Controller list
- Service class list
- Scraping system logic
- Duplicate prevention logic
- Subscription access logic
- SEO implementation plan
- Responsive UI plan
- Step-by-step development roadmap

Make the full plan production-ready, scalable, clean, and professional.
