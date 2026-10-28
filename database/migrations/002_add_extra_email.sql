USE cakeweb_db;

ALTER TABLE users
  ADD COLUMN extra_email VARCHAR(190) DEFAULT NULL AFTER email;
