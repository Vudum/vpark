-- Update an EXISTING Sri Venkata Chaitanya Parking database for Daily / Monthly plans.
-- Run once: cPanel > phpMyAdmin > select the database > Import > choose this file.
-- It only adds new empty columns. Existing vehicles and times are not changed;
-- they show under "Not set" until you choose Daily or Monthly for each one.
ALTER TABLE parkings
  ADD COLUMN plan       VARCHAR(10)  NULL,
  ADD COLUMN due_at     INT UNSIGNED NULL,
  ADD COLUMN pay_status VARCHAR(20)  NULL,
  ADD INDEX idx_plan (plan);
