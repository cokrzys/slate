/**

  slate | Data model updates.

  Apply updates in sequence by date.
  
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/algae

*/

-- 2026.12.06

ALTER TABLE sp.geoprocess ADD COLUMN record_status_rowid_fk INTEGER REFERENCES ref.record_status DEFAULT algae_active_rowid();
UPDATE sp.geoprocess SET record_status_rowid_fk = algae_active_rowid();
ALTER TABLE sp.geoprocess ALTER COLUMN record_status_rowid_fk SET NOT NULL;

CREATE OR REPLACE FUNCTION slate_database_version() RETURNS varchar LANGUAGE SQL AS
  $$ SELECT CAST('2026.12.06' AS VARCHAR); $$;
  
-- 2026.12.07

-- Delete and make new verisons of sp.relationship and everything associated.
  
CREATE OR REPLACE FUNCTION slate_database_version() RETURNS varchar LANGUAGE SQL AS
  $$ SELECT CAST('2026.12.07' AS VARCHAR); $$;
  
-- 2026.12.08

ALTER TABLE sp.place ADD COLUMN signature_model_basename VARCHAR;
  
CREATE OR REPLACE FUNCTION slate_database_version() RETURNS varchar LANGUAGE SQL AS
  $$ SELECT CAST('2026.12.08' AS VARCHAR); $$;
  
-- 2026.12.10

ALTER TABLE sp.study_area ADD COLUMN default_place_set_rowid_fk INTEGER REFERENCES core.standard_query;
  
CREATE OR REPLACE FUNCTION slate_database_version() RETURNS varchar LANGUAGE SQL AS
  $$ SELECT CAST('2026.12.10' AS VARCHAR); $$;
  
-- 2026.12.14

-- Delete and make a new version of sp.map_layer.

ALTER TABLE sp.study_area ADD COLUMN significant_places_rowid_fk INTEGER REFERENCES core.standard_query;
  
CREATE OR REPLACE FUNCTION slate_database_version() RETURNS varchar LANGUAGE SQL AS
  $$ SELECT CAST('2026.12.14' AS VARCHAR); $$;
  
-- 2026.12.23

-- Delete and make a new version of slate_delete_geoprocess() function.
  
CREATE OR REPLACE FUNCTION slate_database_version() RETURNS varchar LANGUAGE SQL AS
  $$ SELECT CAST('2026.12.23' AS VARCHAR); $$;
  
  
  