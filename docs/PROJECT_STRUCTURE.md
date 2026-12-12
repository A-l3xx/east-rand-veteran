# RGPMS project structure

This structure deliberately preserves existing PHP routes and require paths. Moving application source files can break links and imports.

- `index.php`, `about.php`, `projects.php`, `templates.php`, `gallery.php`, `contact.php`: public construction website
- `login.php`, `register.php`, `verify_email.php`: account access
- `admin/`: administrative operations and website content management
- `client/`: design builder, projects, requests and documents
- `personnel/`: assigned projects and design reviews
- `includes/`: shared PHP services, review workflow and rendering
- `config/`: database and environment configuration
- `assets/css/`, `assets/js/`, `assets/img/`: styles, scripts, brand assets
- `assets/vendor/`: local Bootstrap, icons and PDF vendor assets; retain for functionality
- `data/`: JSON-backed public portfolio, company templates and gallery
- `storage/`: enquiry storage
- `uploads/`: documents and photographs, preserved as received
- `sql/`: fresh-install, optional fictional demo and existing database upgrade scripts
- `docs/`: documentation

## Safety and deployment

Do not run SQL import scripts on existing project data without a backup. SQL upgrades may not be repeatable. No destructive one-click setup page is included. Audit access permissions and stored files before deploying publicly. Production database secrets belong outside version control.
