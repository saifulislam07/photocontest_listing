Act as a senior Laravel software architect, SaaS product architect, Laravel security engineer, API architect, mobile app backend architect, and DevOps consultant.

I am building a global photography contest listing platform using Laravel. The website will collect, manage, verify, and display photography contests, awards, grants, open calls, exhibitions, and submission opportunities from around the world.

The project already includes:

- Laravel 12
- vue
- MySQL
- Blade frontend
- AdminLTE admin dashboard
- Spatie role-permission
- User registration/login
- Subscription packages
- Daily free contest link view limit
- Daily scraping system
- SEO settings
- Dynamic content management
- Google Analytics
- Google Tag Manager
- Google Search Console verification
- Facebook Pixel
- Facebook Messenger chat plugin

Now create one complete professional master plan combining:

1. Full website and admin dashboard plan
2. Advanced security and anti-hacking plan
3. API-first mobile app ready plan

Main objective:
Create a secure, scalable, SEO-friendly, mobile-first, subscription-based, API-ready global photography contest listing SaaS platform.

The system must support:

- Website
- AdminLTE admin dashboard
- Android app
- iOS app
- Future third-party API integration

Technology stack:

- Laravel latest stable version
- MySQL
- Blade
- AdminLTE
- Laravel Sanctum or Passport
- Spatie Permission
- Laravel Queue
- Laravel Scheduler
- REST API
- API Resources
- Form Requests
- Service classes
- Policies
- Middleware

Frontend requirements:
The full website must be perfectly responsive for:

- 320px mobile
- 375px mobile
- 414px mobile
- 768px tablet
- 1024px laptop
- 1366px desktop
- 1440px large screen
- 1920px full HD
- Square screen
- Ultra-wide screen

No horizontal scrolling should appear.

Frontend pages:

- Home page
- Contest listing page
- Contest details page
- Category wise contests
- Country wise contests
- Free contests
- Paid contests
- Deadline soon contests
- Photography awards page
- International contests page
- Blog/news page
- About us
- Contact us
- Pricing/subscription page
- Login/register page
- User dashboard
- FAQ
- Terms and conditions
- Privacy policy
- Refund policy
- Cookie policy

Contest information fields:

- Contest title
- Slug
- Organizer name
- Official website
- Submission link
- Country
- Region
- Contest type
- Category
- Theme
- Entry fee
- Free or paid status
- Currency
- Prize money
- Award benefits
- Certificate availability
- Exhibition opportunity
- Publication opportunity
- Eligibility
- Age restriction
- Open to international participants
- Required image format
- Minimum/maximum image size
- Number of photos allowed
- AI-generated image allowed or not
- Mobile photography allowed or not
- Drone photography allowed or not
- Copyright policy
- Usage rights policy
- Model release requirement
- Submission deadline
- Result announcement date
- Winners announcement link
- Judging criteria
- Jury information
- Contact email
- FAQ
- Terms and conditions
- Source URL
- Last verified date
- Last updated date
- Verified badge
- Reliability score
- Status: pending, published, upcoming, open, deadline soon, closed, result announced, archived, rejected

Daily scraping system:

- Scrape contest data daily from selected sources
- Check robots.txt and terms
- Respect rate limit
- Queue-based scraping
- Retry control
- Timeout control
- Source health monitoring
- Source blacklist option
- Source trust score
- Store original source URL
- Store scrape date
- Store source name
- Detect expired contests automatically
- Scraped data must go to pending status
- Admin must review before publish
- Never auto-publish scraped content
- Prevent duplicate entries

Duplicate prevention:
Create unique hash using:

- Contest title
- Organizer
- Deadline
- Source URL

Use updateOrCreate or firstOrCreate to prevent duplicate entries.

AdminLTE dashboard:
Admin can manage:

- Users
- Roles
- Permissions
- Contests
- Categories
- Countries
- Tags
- Contest sources
- Scraper rules
- Scraper logs
- Duplicate logs
- Subscription packages
- Payment methods
- Payments
- Invoices
- Coupons
- Discount offers
- Featured contests
- Sponsored contests
- Advertisement banners
- Blog posts
- Pages
- Menus
- Header menu
- Footer menu
- Homepage banners
- Homepage sections
- Footer content
- Contact info
- Social media links
- Testimonials
- FAQ
- Contact messages
- Newsletter subscribers
- Email templates
- Notification templates
- SEO settings
- Tracking settings
- Google Analytics
- Google Tag Manager
- Google Search Console verification
- Facebook Pixel
- Facebook Messenger chat plugin
- App settings
- App versions
- Force update settings
- Maintenance mode
- App banners
- App popups
- Push notifications
- Device tokens
- API logs
- Failed login logs
- Suspicious activity logs

Admin dashboard widgets:

- Total contests
- Published contests
- Pending scraped contests
- Expired contests
- Total users
- Active subscribers
- Revenue summary
- Subscription package summary
- Today’s scraped contests
- Failed scraper count
- Recent user activity
- Recent payments
- API request summary
- Suspicious login alerts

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
- Manage payments
- Manage settings
- Manage SEO
- Manage scraping sources
- Manage API settings
- View reports

User features:

- Register
- Login
- Email verification
- Update profile
- Change password
- View contests
- Save favorite contests
- Viewed contest history
- Contest reminders
- Deadline alerts
- Subscribe to package
- Subscription history
- Invoice download
- Report incorrect contest information
- Delete account request
- Newsletter subscription

Subscription system:
Free users can view limited contest submission links per day.
Admin can configure daily free link view limit.

Subscription packages:

- Package name
- Price
- Duration
- Daily link view limit
- Monthly link view limit
- Unlimited access option
- Featured badge
- Status

Subscription status:

- Active
- Expired
- Cancelled
- Pending payment
- Refunded

Link access rules:

- Track link view by user ID, IP address, device, and date
- Prevent refresh bypass
- Prevent direct access to submission links
- Mask official contest links until user has access
- Middleware for premium content access
- Subscription required response after limit exceeded

Payment system:
Support:

- Manual payment
- bKash
- Nagad
- Stripe
- PayPal
- Future in-app purchase

Payment security:

- Transaction ID duplicate check
- Payment screenshot validation
- Payment status: pending, approved, rejected, refunded
- Admin approval required
- Subscription activates only after payment approval
- Payment approval activity log
- Invoice generation
- Payment logs
- Refund/cancel option
- Subscription expiry notification
- Grace period setting

Advanced security:
Implement:

- Strong authentication
- Email verification
- Password reset security
- Two-factor authentication for admin
- Optional 2FA for subscribers
- Login throttling
- Rate limiting
- Account lock after failed attempts
- Device/session management
- Force logout from all devices
- Password strength validation
- Password confirmation before sensitive actions
- Admin activity log
- User activity log
- Login history
- IP tracking
- Browser/device tracking
- Suspicious login detection
- Admin notification for suspicious activity
- CSRF protection
- XSS protection
- SQL injection protection
- Form Request validation
- Content Security Policy
- Security headers
- HTTPS enforcement
- HSTS
- Secure cookies
- SameSite cookie policy
- CAPTCHA
- Honeypot spam protection
- File upload MIME validation
- File size limit
- Image optimization
- Public/private storage separation
- External link validation
- rel="nofollow noopener noreferrer"
- Prevent mass assignment
- Prevent IDOR
- Soft delete and restore
- Audit trail
- Admin session timeout
- Admin IP whitelist option
- Separate admin login URL
- Super Admin protection
- Custom 403/404/500 pages
- Disable debug mode in production
- Never expose .env file

Backup and DevOps:
Add:

- Daily database backup
- Weekly full backup
- Backup encryption
- Backup download only for Super Admin
- Backup failure notification
- Error log monitoring
- Log rotation
- Cron monitoring
- Queue worker monitoring
- Cloudflare compatibility
- WAF support
- Malware scan recommendation
- Secure file permission recommendation
- Disable directory listing
- Secure storage symlink
- Production deployment checklist

SEO system:
Add:

- Dynamic meta title
- Dynamic meta description
- Dynamic keywords
- Open Graph tags
- Twitter card
- Canonical URL
- Sitemap XML
- Robots.txt
- Schema markup for contest/event pages
- Breadcrumb schema
- FAQ schema
- Blog schema
- SEO-friendly slug
- Category landing pages
- Country landing pages
- Deadline based landing pages
- Free photography contest landing page
- International photography contest landing page
- Photography awards landing page

API-first architecture:
Create REST API using versioned route structure:
/api/v1/

API requirements:

- JSON response format
- API Resources
- API Form Requests
- API Controllers
- API Middleware
- API authentication
- API rate limiting
- API documentation
- CORS configuration
- Token expiration
- Token revocation
- Device token binding
- IP logging
- User agent logging
- API activity logs
- Secure JSON response format

Authentication APIs:

- Register
- Login
- Logout
- Logout from all devices
- Forgot password
- Reset password
- Email verification
- Resend verification email
- Change password
- Update profile
- Delete account request
- Refresh user data
- Device token update

Mobile app APIs:

- Home page data
- Contest list
- Contest details
- Featured contests
- Latest contests
- Deadline soon contests
- Free contests
- Paid contests
- Category wise contests
- Country wise contests
- Search contests
- Filter contests
- Sort contests
- Save favorite contest
- Remove favorite contest
- Favorite contest list
- Viewed contest history
- Contest reminder
- Report wrong contest information
- Contact support
- FAQ
- Pages
- Blog list
- Blog details
- Package list
- Package details
- Active subscription
- Subscription history
- Payment submit
- Payment status
- Invoice list
- Invoice details
- Daily free view limit status
- Remaining free views
- Unlock contest submission link
- Track link view
- Premium access check

Standard API response:

Success:
{
"status": true,
"message": "Success",
"data": {},
"meta": {}
}

Error:
{
"status": false,
"message": "Error message",
"code": "ERROR_CODE",
"errors": {}
}

Subscription required:
{
"status": false,
"code": "SUBSCRIPTION_REQUIRED",
"message": "Daily free view limit reached. Please subscribe to continue.",
"data": {
"daily_limit": 2,
"used_today": 2,
"remaining": 0
}
}

Push notification system:
Add:

- Store FCM device token
- Remove device token
- Deadline reminder notification
- Subscription expiry notification
- Payment approval notification
- New contest notification
- Category based notification
- Country based notification
- Free contest alert
- Admin announcement notification

Mobile app settings API:

- App configuration
- App version
- Force update
- Maintenance mode
- App homepage banners
- Onboarding screens
- Terms and privacy links
- Contact information
- Social media links
- Support email
- Ad settings
- Feature toggles
- Dark mode setting
- Multi-language support

Required database tables:

- users
- roles
- permissions
- contests
- categories
- countries
- tags
- contest_tag
- contest_sources
- scraper_rules
- scraped_logs
- duplicate_logs
- link_view_logs
- contest_view_logs
- subscription_packages
- user_subscriptions
- subscription_usages
- payments
- payment_logs
- invoices
- coupons
- pages
- menus
- menu_items
- site_settings
- seo_settings
- tracking_settings
- blog_posts
- contact_messages
- advertisements
- testimonials
- newsletters
- email_templates
- notification_templates
- personal_access_tokens
- user_devices
- user_login_histories
- api_logs
- failed_login_attempts
- notifications
- notification_preferences
- app_settings
- app_banners
- app_versions
- app_popups
- user_reports
- activity_logs
- backups

Required final output:
Please provide:

1. Complete project architecture
2. Database schema
3. Migration structure
4. Model relationships
5. AdminLTE dashboard menu structure
6. Frontend page structure
7. API route structure
8. Web route structure
9. Controller list
10. API Resource list
11. Form Request list
12. Service class list
13. Middleware list
14. Policy list
15. Queue job list
16. Scheduler command list
17. Scraping system logic
18. Duplicate prevention logic
19. Subscription access logic
20. Payment flow
21. Free link view limit flow
22. Mobile app API flow
23. Push notification flow
24. SEO implementation plan
25. Security checklist
26. Backup plan
27. Performance optimization plan
28. Production deployment checklist
29. Step-by-step development roadmap

Make the full plan professional, production-ready, scalable, secure, API-ready, mobile-app-ready, and suitable for a global photography contest listing SaaS platform.
