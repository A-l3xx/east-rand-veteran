-- OPTIONAL FICTIONAL construction dataset. Only for a new test database.
-- No actual company track record or identifiable client details are represented.
-- Demo accounts disabled, credentials intentionally not supplied; do not use in production.
USE rgpms;
INSERT INTO users (id,role_id,full_name,email,phone,password_hash,is_active) VALUES
(101,1,'Demo Project Administrator','demo.admin@example.test',NULL,'$2y$12$IaEgjmOxpw2Ku1J5KelazOwbaGNxWDQdWdl3WfeSy6TDQC0hejoxe',0),
(102,2,'Demo Site Supervisor','demo.supervisor@example.test',NULL,'$2y$12$IaEgjmOxpw2Ku1J5KelazOwbaGNxWDQdWdl3WfeSy6TDQC0hejoxe',0),
(103,3,'Demo Residential Client','demo.homeowner@example.test',NULL,'$2y$12$IaEgjmOxpw2Ku1J5KelazOwbaGNxWDQdWdl3WfeSy6TDQC0hejoxe',0),
(104,3,'Demo Commercial Client','demo.commercial@example.test',NULL,'$2y$12$IaEgjmOxpw2Ku1J5KelazOwbaGNxWDQdWdl3WfeSy6TDQC0hejoxe',0);
INSERT INTO clients (id,user_id,company_name,contact_person,email,address) VALUES
(101,103,'Private homeowner (sample)','Demo Residential Client','demo.homeowner@example.test','Pretoria, Gauteng'),
(102,104,'Example Properties (demo)','Demo Commercial Client','demo.commercial@example.test','Midrand, Gauteng');
INSERT INTO projects (id,client_id,project_manager_id,name,build_type,square_meters,location,start_date,target_deadline,status,progress_percent,budget,description) VALUES
(101,101,101,'Contemporary Three-Bedroom House','Residential',185.00,'Pretoria, Gauteng','2026-09-01','2027-03-31','in_progress',28.00,1650000.00,'Sample single-storey home: three bedrooms, two bathrooms, open-plan living, covered patio and double garage.'),
(102,102,101,'Small Office Fit-out','Commercial',240.00,'Midrand, Gauteng','2026-11-02','2027-02-26','not_yet_commenced',0.00,785000.00,'Sample tenant fit-out: partitioning, electrical upgrades, reception area, accessibility and finishes.');
INSERT INTO quotations (id,project_id,quotation_number,issue_date,valid_until,vat_rate,status,notes,created_by) VALUES
(101,101,'SAMPLE-RGQ-101','2026-08-18','2026-09-18',15.00,'approved','Illustrative estimate only; quantities and rates require survey and pricing.',101),
(102,102,'SAMPLE-RGQ-102','2026-10-12','2026-11-12',15.00,'draft','Sample preliminary fit-out estimate.',101);
INSERT INTO quotation_items (quotation_id,description,quantity,unit,rate,amount) VALUES
(101,'Site preparation and foundations',1,'lot',240000,240000),
(101,'Walls and structural works',185,'m2',2600,481000),
(101,'Roof structure and covering',185,'m2',1050,194250),
(101,'Electrical and plumbing provisional allowance',1,'lot',160000,160000),
(101,'Finishing allowance',185,'m2',1900,351500),
(102,'Partitioning and ceilings',240,'m2',850,204000),
(102,'Electrical and lighting allowance',1,'lot',165000,165000),
(102,'Floor coverings',240,'m2',480,115200);
INSERT INTO personnel (id,user_id,name,type,role,speciality) VALUES
(101,102,'Demo Site Supervisor','internal','Site Supervisor','Quality, safety and daily reports');
INSERT INTO project_personnel (project_id,personnel_id) VALUES (101,101);
INSERT INTO materials (id,name,unit,stock_quantity) VALUES
(101,'Cement 50 kg','bag',150),(102,'Clay stock bricks','each',9000),(103,'Building sand','m3',22),(104,'12 mm reinforcing steel','length',85),(105,'Ready-mix concrete','m3',0);
INSERT INTO project_stages (project_id,name,progress_percent) VALUES
(101,'Site preparation and foundations',90),(101,'Superstructure',20),(101,'Roofing',0),(101,'Services and finishes',0),
(102,'Planning and procurement',0),(102,'Construction and fit-out',0);
INSERT INTO site_reports (project_id,reported_by,report_date,period,completed_work,delays,site_notes) VALUES
(101,102,'2026-10-22','weekly','Foundation concrete complete; masonry underway.','One material delivery rescheduled.','Illustrative sample site report.');
