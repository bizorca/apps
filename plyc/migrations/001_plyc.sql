-- PLYC Helm: the Rear Commodore's private event desk for the Port Ludlow Yacht Club.
-- Admin-only (tl_require_admin on every page). Tables are ph_-prefixed.

CREATE TABLE IF NOT EXISTS ph_settings (
  k  VARCHAR(64)  NOT NULL PRIMARY KEY,
  v  TEXT         NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Officers, coordinators, hosts and volunteers. Not the member roster: only
-- the people the Rear Commodore works with, entered by hand.
CREATE TABLE IF NOT EXISTS ph_people (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  name             VARCHAR(120) NOT NULL,
  role             VARCHAR(160) NOT NULL DEFAULT '',
  email            VARCHAR(190) NOT NULL DEFAULT '',
  phone            VARCHAR(40)  NOT NULL DEFAULT '',
  is_contact       TINYINT(1)   NOT NULL DEFAULT 0,   -- officer or coordinator you send things to
  on_call          TINYINT(1)   NOT NULL DEFAULT 0,   -- OK'd being emailed at the last moment
  on_call_roles    VARCHAR(160) NOT NULL DEFAULT '',  -- comma list: supervisor,cashier,bartender,helper,grillmeister
  knows_operation  TINYINT(1)   NOT NULL DEFAULT 0,   -- can run the whole Wreck Room night
  notes            TEXT         NULL,
  active           TINYINT(1)   NOT NULL DEFAULT 1,
  created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ph_people_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ph_events (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  event_date      DATE          NOT NULL,
  start_time      VARCHAR(10)   NOT NULL DEFAULT '17:00',
  end_time        VARCHAR(10)   NOT NULL DEFAULT '20:00',
  name            VARCHAR(190)  NOT NULL,
  type            VARCHAR(20)   NOT NULL DEFAULT 'club',       -- club, private, meeting, training, closed
  size            VARCHAR(10)   NOT NULL DEFAULT 'smaller',    -- big, smaller
  size_manual     TINYINT(1)    NOT NULL DEFAULT 0,
  status          VARCHAR(20)   NOT NULL DEFAULT 'host_needed',-- host_needed, info_needed, sent_mb, on_calendar, private, held, cancelled, closed
  hosts           VARCHAR(255)  NOT NULL DEFAULT '',
  host_email      VARCHAR(190)  NOT NULL DEFAULT '',
  host_phone      VARCHAR(40)   NOT NULL DEFAULT '',
  blurb           TEXT          NULL,
  menu            TEXT          NULL,
  cocktail        VARCHAR(190)  NOT NULL DEFAULT '',
  special_needs   TEXT          NULL,
  fee             DECIMAL(8,2)  NULL,
  guest_cap       INT           NULL,
  reg_deadline    DATE          NULL,
  est_guests      INT           NULL,
  est_revenue     DECIMAL(10,2) NULL,
  est_expense     DECIMAL(10,2) NULL,
  registered      INT           NULL,
  attendance      INT           NULL,
  revenue         DECIMAL(10,2) NULL,
  expense         DECIMAL(10,2) NULL,
  bar_sales       DECIMAL(10,2) NULL,
  slots           VARCHAR(255)  NOT NULL DEFAULT '',            -- JSON {"supervisor":1,...}
  sponsor         VARCHAR(190)  NOT NULL DEFAULT '',            -- private events
  staffing_note   TEXT          NULL,                           -- the stay-open or close decision
  notes           TEXT          NULL,
  source          VARCHAR(190)  NOT NULL DEFAULT '',
  created_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_ph_events_date (event_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ph_event_volunteers (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  event_id   INT          NOT NULL,
  role       VARCHAR(20)  NOT NULL,                 -- supervisor, cashier, bartender, helper, grillmeister, chef, host
  person_id  INT          NULL,
  name       VARCHAR(120) NOT NULL,
  confirmed  TINYINT(1)   NOT NULL DEFAULT 1,
  CONSTRAINT fk_ph_vol_event FOREIGN KEY (event_id) REFERENCES ph_events (id) ON DELETE CASCADE,
  INDEX idx_ph_vol_person (person_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The master checklist. days_before is counted back from the event date;
-- negative means after it. applies: all, big, private.
CREATE TABLE IF NOT EXISTS ph_checklist_template (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  label        VARCHAR(255) NOT NULL,
  days_before  INT          NOT NULL DEFAULT 30,
  applies      VARCHAR(10)  NOT NULL DEFAULT 'all',
  item_key     VARCHAR(30)  NOT NULL DEFAULT '',
  sort         INT          NOT NULL DEFAULT 0,
  active       TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ph_event_checklist (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  event_id   INT          NOT NULL,
  label      VARCHAR(255) NOT NULL,
  due_date   DATE         NULL,
  item_key   VARCHAR(30)  NOT NULL DEFAULT '',
  sort       INT          NOT NULL DEFAULT 0,
  done_at    DATETIME     NULL,
  CONSTRAINT fk_ph_chk_event FOREIGN KEY (event_id) REFERENCES ph_events (id) ON DELETE CASCADE,
  INDEX idx_ph_chk_due (due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- What was drafted for whom. Helm never sends mail; Jassen pastes into Gmail.
CREATE TABLE IF NOT EXISTS ph_comms (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  event_id    INT          NULL,
  kind        VARCHAR(30)  NOT NULL,
  to_text     VARCHAR(500) NOT NULL DEFAULT '',
  subject     VARCHAR(255) NOT NULL DEFAULT '',
  body        TEXT         NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ph_comms_event (event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ph_stats_monthly (
  month       CHAR(7)       NOT NULL PRIMARY KEY,   -- YYYY-MM
  signins     INT           NULL,
  members     INT           NULL,
  guests      INT           NULL,
  visiting    INT           NULL,
  volunteers  INT           NULL,
  bar_sales   DECIMAL(10,2) NULL,
  notes       VARCHAR(255)  NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ph_stats_yearly (
  year               INT           NOT NULL PRIMARY KEY,
  bar_sales          DECIMAL(10,2) NULL,
  volunteers         INT           NULL,
  signins            INT           NULL,
  visits_per_member  DECIMAL(6,2)  NULL,
  notes              VARCHAR(255)  NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ph_reimbursements (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  event_id      INT           NULL,
  payee         VARCHAR(120)  NOT NULL,
  amount        DECIMAL(10,2) NOT NULL DEFAULT 0,
  purpose       VARCHAR(255)  NOT NULL DEFAULT '',
  received_on   DATE          NULL,
  sent_on       DATE          NULL,     -- sent to the Treasurer
  paid_on       DATE          NULL,
  check_no      VARCHAR(30)   NOT NULL DEFAULT '',
  notes         VARCHAR(255)  NOT NULL DEFAULT '',
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The Rear Commodore's month-by-month task list.
CREATE TABLE IF NOT EXISTS ph_duties (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  month   TINYINT      NOT NULL,          -- 1..12, 0 = every month
  label   VARCHAR(255) NOT NULL,
  sort    INT          NOT NULL DEFAULT 0,
  active  TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ph_duty_done (
  duty_id  INT      NOT NULL,
  period   CHAR(7)  NOT NULL,              -- YYYY-MM
  done_at  DATETIME NOT NULL,
  PRIMARY KEY (duty_id, period),
  CONSTRAINT fk_ph_duty FOREIGN KEY (duty_id) REFERENCES ph_duties (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Repairs, inventory, supplies, vendors.
CREATE TABLE IF NOT EXISTS ph_upkeep (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  kind        VARCHAR(20)   NOT NULL DEFAULT 'repair',   -- repair, inventory, supply, vendor
  title       VARCHAR(190)  NOT NULL,
  vendor      VARCHAR(120)  NOT NULL DEFAULT '',
  cost        DECIMAL(10,2) NULL,
  item_date   DATE          NULL,
  status      VARCHAR(20)   NOT NULL DEFAULT 'open',     -- open, done
  notes       TEXT          NULL,
  created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ph_board_meetings (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  meet_date   DATE   NOT NULL,
  notes       TEXT   NULL,
  report      TEXT   NULL,
  UNIQUE KEY uq_ph_board_date (meet_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ph_board_items (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  meeting_id  INT          NULL,
  kind        VARCHAR(10)  NOT NULL DEFAULT 'action',   -- agenda, action
  text        VARCHAR(500) NOT NULL,
  owner       VARCHAR(120) NOT NULL DEFAULT '',
  done_at     DATETIME     NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── seed: the master checklist (from the club's planning form and procedures) ──
INSERT INTO ph_checklist_template (label, days_before, applies, item_key, sort) VALUES
('Date set and the Wreck Room reserved', 90, 'all', 'reserved', 10),
('Host found', 90, 'all', 'host', 20),
('Marked as a big or smaller event', 90, 'all', 'size', 30),
('Sponsoring member confirmed', 60, 'private', '', 35),
('Chef or caterer confirmed', 60, 'big', '', 38),
('Planning form back from the host: menu, blurb, specialty cocktail, guest cap, costs', 45, 'all', 'info', 40),
('Fee and estimated profit or loss checked', 45, 'all', '', 50),
('Volunteers lined up: supervisor, cashier, bartenders, helpers', 30, 'all', 'volunteers', 60),
('Details sent to Mary Beth for the calendar and the member announcement', 30, 'all', 'sent_mb', 70),
('Registration set up with Peggy', 30, 'all', '', 80),
('$500 rental fee received', 30, 'private', '', 85),
('Décor planned', 30, 'big', '', 88),
('Mentioned in the Jib Sheet column', 30, 'big', '', 89),
('Confirmed on Squarespace', 21, 'all', 'on_calendar', 90),
('Bar special arranged with Geoff (if any)', 21, 'all', '', 100),
('Registration closed on the deadline', 7, 'all', '', 110),
('Banquet permit copy received (if alcohol is served)', 7, 'private', '', 115),
('Final headcount sent to the host or chef', 5, 'all', '', 120),
('Special needs confirmed: serving pieces, signage, table setup', 5, 'all', '', 130),
('Staffing check: 10 or more registered, and someone there who knows the whole operation', 3, 'all', 'staffing', 140),
('Supervisor''s write-up received: attendee count and volunteer names', -1, 'all', 'writeup', 150),
('Sign-in sheet photo sent to Kathleen and Peggy', -1, 'all', '', 160),
('Reimbursement requests in and sent to Paul', -7, 'all', '', 170),
('Actual revenue, expenses, and profit or loss entered', -10, 'all', 'actuals', 180),
('Event closed out', -14, 'all', 'closed', 190);

-- ── seed: the Rear Commodore's task list (2025 officers' task duties) ──
INSERT INTO ph_duties (month, label, sort) VALUES
(0, 'Contribute the monthly Jib Sheet article (due around the 20th)', 10),
(0, 'Train Wreck Room volunteers and keep the training documents current', 20),
(0, 'Check in with the Wreck Room managers, coordinators, and the Scheduler', 30),
(12, 'Coordinate the schedule of events with the Scheduler and the Commodore', 10),
(1, 'Finalize the activity calendar for the Schedule of Events', 10),
(2, 'Coordinate the Training Day lunch with the Vice Commodore', 10),
(3, 'Advertise and plan the Wreck Room Spring Cleaning work party', 10),
(3, 'Coordinate the Opening Day lunch with the Port Captain', 20),
(4, 'Plan the New Member Brunch, including board members', 10),
(4, 'Run the Spring Cleaning work party (first Monday in April); burgers and dogs for the crew', 20),
(5, 'Recruiting table at Opening Day with brochures; recruit past officers to staff it', 10),
(7, 'Set up and advertise the Open House to recruit new members', 10),
(8, 'Run the Open House', 10),
(9, 'Review the Wreck Room lease: renew, extend, or renegotiate', 10),
(10, 'Extend or renegotiate the Wreck Room lease', 10),
(10, 'Plan the meal for the Annual Meeting and election', 20),
(10, 'Assign directors their Member Directory, Board Task Sequence, and Records Retention reviews', 30),
(10, 'Prepare the slide on next year''s dues renewal for the Annual Meeting', 40);

-- ── seed: who gets what (from agendas, input sheets, and minutes, 2026) ──
INSERT INTO ph_people (name, role, is_contact) VALUES
('Mary Beth Butkovic', 'Scheduler: event calendar, Squarespace, and member communications about Wreck Room events', 1),
('Peggy Kulm', 'Reservations Manager: registration; gets the sign-in sheet photo', 1),
('Kathleen Taylor', 'Wreck Room statistics: gets the sign-in sheet photo', 1),
('Liz Healy', 'Communication Officer: outside publicity, bulletin boards, The Voice', 1),
('Geoff Charlton', 'Bar Manager', 1),
('Bill McGrath', 'Jib Sheet editor: articles due around the 20th', 1),
('Paul Harrington', 'Treasurer: reimbursements and refunds', 1),
('Doug Fett', 'Commodore', 1),
('Corey Wilkerson', 'Vice Commodore; previous Rear Commodore', 1),
('Jason Wright', 'Secretary', 1),
('Cathy Anderson', 'Past Commodore', 1),
('Michael Heikka', 'Legal / Risk Officer', 1),
('Jill Voeller', 'Fleet Captain', 1),
('Derek du Nann', 'Sail Captain', 1),
('Jorge Concepcion', 'Port Captain', 1),
('Debra Richtmeyer', 'Property Officer', 1);

UPDATE ph_people SET knows_operation = 1 WHERE name = 'Corey Wilkerson';

INSERT INTO ph_settings (k, v) VALUES
('horizon_days', '90'),
('open_threshold', '10'),
('from_email', 'jassen.bowman@gmail.com'),
('signature', 'Jassen Bowman\nRear Commodore, Port Ludlow Yacht Club');
