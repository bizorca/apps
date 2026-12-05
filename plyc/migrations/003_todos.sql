-- PLYC Helm: the Rear Commodore's own tasks and things to keep an eye on (2026-12-04).
CREATE TABLE IF NOT EXISTS ph_todos (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(255)  NOT NULL,
  kind        VARCHAR(10)   NOT NULL DEFAULT 'task',   -- task, watch
  due_date    DATE          NULL,
  event_id    INT           NULL,
  notes       TEXT          NULL,
  done_at     DATETIME      NULL,
  created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ph_todo_event FOREIGN KEY (event_id) REFERENCES ph_events (id) ON DELETE SET NULL,
  INDEX idx_ph_todo_due (done_at, due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
