-- Import this once in cPanel > phpMyAdmin (select your database, then Import).
CREATE TABLE IF NOT EXISTS parkings (
  id      CHAR(24)     NOT NULL PRIMARY KEY,      -- random ticket code, used in the QR link
  name    VARCHAR(100) NOT NULL,
  phone   VARCHAR(15)  NOT NULL,                  -- country code + mobile, digits only, e.g. 919876543210
  plate   VARCHAR(20)  NOT NULL,                  -- e.g. TS 09 AB 1234
  vtype   ENUM('2-wheeler','3-wheeler','4-wheeler') NOT NULL,
  in_at   INT UNSIGNED NOT NULL,                  -- check-in time (Unix seconds)
  out_at  INT UNSIGNED NULL,                      -- check-out time, NULL while parked
  plan    VARCHAR(10)  NULL,                      -- 'daily', 'monthly', or NULL = not set yet
  due_at  INT UNSIGNED NULL,                      -- monthly: next payment due date (local midnight)
  pay_status VARCHAR(20) NULL,                    -- monthly: upcoming, due_sent, reminder_sent, paid
  INDEX idx_plate (plate),
  INDEX idx_in (in_at),
  INDEX idx_out (out_at),
  INDEX idx_plan (plan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
