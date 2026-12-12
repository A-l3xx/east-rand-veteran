RGPMS FRESH ADMIN-ONLY DATABASE

WARNING: This SQL drops the rgpms database and deletes ALL old data. Back it up in phpMyAdmin (Export) first.

1. Start MySQL in XAMPP.
2. Open http://localhost/phpmyadmin and choose Import.
3. Import RGPMS_FRESH_ADMIN_ONLY.sql (it creates database rgpms).
4. Sign in with email: goliathreba@gmail.com and the password supplied in your chat.
5. Change that password after your first login.

Only the admin account is seeded. Business tables are empty but remain available for the website. No OTP tables are included.
NOTE: This SQL does not remove any email-OTP requirements from existing PHP files. Client registration/verification code needs a separate code update if it still expects OTP tables.
