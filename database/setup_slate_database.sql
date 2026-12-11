/**

  slate | PostgreSQL database setup.
  
  Builds the slate data model.
	
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/slate
  
  Versions
    
  2026.10.13 | Started version tracking.
  2026.10.27 | Added sp.legend and sp.legend_item.
  2026.11.06 | Added resolution_rowid_fk to sp.signature.
  2026.11.13 | Added histogram arrays to sp.layer.
  2026.11.16 | Added sp.relationship and sp.relationship_data.
  2026.11.18 | Stored procedure updates and dropped resolution_rowid_fk from sp.signature.
  2026.11.28 | Added sp.field_set.
  2026.12.01 | Added html_color to sp.map.
  2026.12.06 | Added record status to sp.geoprocess.
  2026.12.07 | Removed sp.place_set and references.
               Removed sp.relationship_data.
               Added standard_query_rowid_fk to sp.relationship.
               Added sp.relationship_statistic.
  2026.12.08 | Added signature_model_basename to sp.place.
  2026.12.10 | Added default place set to sp.study_area.

*/

--
-- turn notices off to make the output easier to read
--
SET client_min_messages TO WARNING;

--
-- function to get the version
--
CREATE OR REPLACE FUNCTION slate_database_version() RETURNS varchar LANGUAGE SQL AS
  $$ SELECT CAST('2026.12.10' AS VARCHAR); $$;
  
--
-- add PostGIS support
--
CREATE EXTENSION postgis;
CREATE EXTENSION postgis_topology;

--
-- add algae user
--
INSERT INTO core.app_user (username) VALUES ('algae');
  
-- ============================================================================
--  ref - ref schema additions
-- ============================================================================ 

--
-- ref.geometry_type
--
DROP SEQUENCE IF EXISTS ref.geometry_type_rowid;
DROP TABLE IF EXISTS ref.geometry_type;
CREATE SEQUENCE ref.geometry_type_rowid START 1;
CREATE TABLE ref.geometry_type
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('ref.geometry_type_rowid'),
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(),
  name VARCHAR NOT NULL UNIQUE,
  sort_order INTEGER NOT NULL DEFAULT 0,
  html_color VARCHAR NOT NULL DEFAULT algae_default_color(),
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON ref.geometry_type FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
INSERT INTO ref.geometry_type (name, description) VALUES 
  ('3DPoint', 'Points.');
INSERT INTO ref.geometry_type (name, description) VALUES 
  ('3DPolylines', 'Lines.');
INSERT INTO ref.geometry_type (name, description) VALUES 
  ('3DPolygon', 'Polygons.');
  
--
-- ref.data_type
--
DROP SEQUENCE IF EXISTS ref.data_type_rowid;
DROP TABLE IF EXISTS ref.data_type;
CREATE SEQUENCE ref.data_type_rowid START 1;
CREATE TABLE ref.data_type
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('ref.data_type_rowid'),
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(),
  name VARCHAR NOT NULL UNIQUE,
  html_color VARCHAR NOT NULL DEFAULT algae_default_color(),
  sort_order INTEGER NOT NULL DEFAULT 0,
  min_value NUMERIC,
  max_value NUMERIC,
  size_bytes INTEGER,
  nodata_value NUMERIC,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON ref.data_type FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
INSERT INTO ref.data_type (name, min_value, max_value, nodata_value, size_bytes, description) VALUES 
  ('Byte', 0, 255, 255, 1, 'GDAL range: 0 | 255.');
  
INSERT INTO ref.data_type (name, min_value, max_value, nodata_value, size_bytes, description) VALUES 
  ('Int16', -32768, 32767, 32767, 2, 'GDAL range: -32,768 | 32,767.');
  
INSERT INTO ref.data_type (name, min_value, max_value, nodata_value, size_bytes, description) VALUES 
  ('UInt16', 0, 65535, 65535, 2, 'GDAL range: 0 | 65,535.');
  
INSERT INTO ref.data_type (name, min_value, max_value, nodata_value, size_bytes, description) VALUES 
  ('Int32', -2147483648, 2147483647, 2147483647, 4, 'GDAL range: -2,147,483,648 | -2,147,483,647.');
  
INSERT INTO ref.data_type (name, min_value, max_value, nodata_value, size_bytes, description) VALUES 
  ('UInt32', 0, 4294967295, 4294967295, 4, 'GDAL range: 0 | 4,294,967,295.');
  
INSERT INTO ref.data_type (name, min_value, max_value, nodata_value, size_bytes, description) VALUES 
  ('Float32', -3.4e38, 3.4e38, -99999.99, 4, 'GDAL range: -3.4E38 | 3.4E38.');
  
INSERT INTO ref.data_type (name, min_value, max_value, nodata_value, size_bytes, description) VALUES 
  ('Float64', -1.79e308, 1.79e308, -99999.99, 8, 'GDAL range: -1.79E308 | 1.79E308.');
  
INSERT INTO ref.data_type (name, description) VALUES 
  ('Shapefile', 'ESRI shapefile.');
  
--
-- ref.data_distribution
--
DROP SEQUENCE IF EXISTS ref.data_distribution_rowid;
DROP TABLE IF EXISTS ref.data_distribution;
CREATE SEQUENCE ref.data_distribution_rowid START 1;
CREATE TABLE ref.data_distribution
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('ref.data_distribution_rowid'),
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(),
  name VARCHAR NOT NULL UNIQUE,
  html_color VARCHAR NOT NULL DEFAULT algae_default_color(),
  sort_order INTEGER NOT NULL DEFAULT 0,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON ref.data_distribution FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
INSERT INTO ref.data_distribution (name, description) VALUES 
  ('Unknown', 'Generic data, unknown pattern.');
  
INSERT INTO ref.data_distribution (name, description) VALUES 
  ('Sequential', 'Ordered data that progress from low to high, see also: https://colorbrewer2.org/learnmore/schemes_full.html.');
  
INSERT INTO ref.data_distribution (name, description) VALUES 
  ('Diverging', 'Equal emphasis on mid-range critical values and extremes at both ends of the data range, see also: https://colorbrewer2.org/learnmore/schemes_full.html#diverging.');
  
INSERT INTO ref.data_distribution (name, description) VALUES 
  ('Categorical', 'Typically discrete values with no implied relationship between classes, see also: https://colorbrewer2.org/learnmore/schemes_full.html#qualitative.');

--
-- ref.data_group
--
DROP SEQUENCE IF EXISTS ref.data_group_rowid;
DROP TABLE IF EXISTS ref.data_group;
CREATE SEQUENCE ref.data_group_rowid START 1;
CREATE TABLE ref.data_group
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('ref.data_group_rowid'),
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(),
  name VARCHAR NOT NULL UNIQUE,
  html_color VARCHAR NOT NULL DEFAULT algae_default_color(),
  sort_order INTEGER NOT NULL DEFAULT 0,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON ref.data_group FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
-- 12 qualitative colors from https://colorbrewer2.org/#type=qualitative&scheme=Paired&n=12
-- ['Climatological #a6cee3',
--  '#1f78b4',
--  'Socioeconomic #b2df8a',
--  '#33a02c',
--  '#fb9a99',
--  '#e31a1c',
--  '#fdbf6f',
--  'Cultural #ff7f00',
--  '#cab2d6',
--  '#6a3d9a',
--  'Mask #ffff99',
--  'Physical #b15928']
  
INSERT INTO ref.data_group (name, html_color, description) VALUES 
  ('Other', '#bababa', 'Doesn''t fit in any other group.');

INSERT INTO ref.data_group (name, html_color, description) VALUES 
  ('Mask', '#ffff99', 'Mask, typically 1 and 0 value, for example a study area mask.');
  
INSERT INTO ref.data_group (name, html_color, description) 
  VALUES ('Physical', '#b15928', 'Physical data such as land type or proximity to water.');
  
INSERT INTO ref.data_group (name, html_color, description) 
  VALUES ('Cultural', '#ff7f00', 'Cultural data such as country or ethnic division.');
  
INSERT INTO ref.data_group (name, html_color, description) 
  VALUES ('Climatological', '#a6cee3', 'Climatological data.');
  
INSERT INTO ref.data_group (name, html_color, description) 
  VALUES ('Socioeconomic', '#b2df8a', 'Socioeconomic data.');
  
--
-- ref.units
--
DROP SEQUENCE IF EXISTS ref.units_rowid;
DROP TABLE IF EXISTS ref.units;
CREATE SEQUENCE ref.units_rowid START 1;
CREATE TABLE ref.units
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('ref.units_rowid'),
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(),
  name VARCHAR NOT NULL UNIQUE,
  abbreviation VARCHAR NOT NULL UNIQUE,
  html_color VARCHAR NOT NULL DEFAULT algae_default_color(),
  sort_order INTEGER NOT NULL DEFAULT 0,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON ref.units FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
INSERT INTO ref.units (name, abbreviation, description) 
  VALUES ('Millimeters', 'mm', '1/1000 of a meter.');
  
INSERT INTO ref.units (name, abbreviation, description) 
  VALUES ('Meters', 'm', 'A meter.');
  
INSERT INTO ref.units (name, abbreviation, description) 
  VALUES ('Kilometers', 'km', '1000 meters.');
  
INSERT INTO ref.units (name, abbreviation, description) 
  VALUES ('Degrees Celsius', '°C', 'Degrees celsius.');
  
--
-- ref.resolution
--
DROP SEQUENCE IF EXISTS ref.resolution_rowid;
DROP TABLE IF EXISTS ref.resolution;
CREATE SEQUENCE ref.resolution_rowid START 1;
CREATE TABLE ref.resolution
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('ref.resolution_rowid'),
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(),
  name VARCHAR NOT NULL UNIQUE,
  folder VARCHAR NOT NULL UNIQUE,
  cell_size_x NUMERIC NOT NULL,
  cell_size_y NUMERIC NOT NULL,
  html_color VARCHAR NOT NULL DEFAULT algae_default_color(),
  sort_order INTEGER NOT NULL DEFAULT 0,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON ref.resolution FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
INSERT INTO ref.resolution (name, folder, cell_size_x, cell_size_y, description) VALUES 
  ('100 Meters', 'r100m', 100, 100, '100 meters.');
  
INSERT INTO ref.resolution (name, folder, cell_size_x, cell_size_y, description) VALUES 
  ('1000 Meters', 'r1km', 1000, 1000, '1000 meters.');

--
-- ref.data_location
--
DROP SEQUENCE IF EXISTS ref.data_location_rowid;
DROP TABLE IF EXISTS ref.data_location;
CREATE SEQUENCE ref.data_location_rowid START 1;
CREATE TABLE ref.data_location
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('ref.data_location_rowid'),
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(),
  name VARCHAR NOT NULL UNIQUE,
  html_color VARCHAR NOT NULL DEFAULT algae_default_color(),
  sort_order INTEGER NOT NULL DEFAULT 0,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON ref.data_location FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
INSERT INTO ref.data_location (name, description) 
  VALUES ('Upload', 'Data has been uploaded and is stored in a slate directory structure.');
  
INSERT INTO ref.data_location (name, description) 
  VALUES ('Link', 'Data is accessible on the filesystem outside the slate directory structure.');
  
--
-- ref.file_group
--
DROP SEQUENCE IF EXISTS ref.file_group_rowid;
DROP TABLE IF EXISTS ref.file_group;
CREATE SEQUENCE ref.file_group_rowid START 1;
CREATE TABLE ref.file_group
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('ref.file_group_rowid'),
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(),
  name VARCHAR NOT NULL UNIQUE,
  html_color VARCHAR NOT NULL DEFAULT algae_default_color(),
  sort_order INTEGER NOT NULL DEFAULT 0,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON ref.file_group FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
INSERT INTO ref.file_group (name, description) 
  VALUES ('Raster', 'Raster data file.');
  
INSERT INTO ref.file_group (name, description) 
  VALUES ('Vector', 'Vector data file.');
  
INSERT INTO ref.file_group (name, description) 
  VALUES ('Documentation', 'Documentation.');
  
--
-- ref.file_format
--
DROP SEQUENCE IF EXISTS ref.file_format_rowid;
DROP TABLE IF EXISTS ref.file_format;
CREATE SEQUENCE ref.file_format_rowid START 1;
CREATE TABLE ref.file_format
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('ref.file_format_rowid'),
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(),
  file_group_rowid_fk INTEGER NOT NULL REFERENCES ref.file_group,
  extension VARCHAR NOT NULL UNIQUE,
  name VARCHAR,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON ref.file_format FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
INSERT INTO ref.file_format (extension, file_group_rowid_fk, name, description) VALUES 
(
  'shp', 
  (SELECT rowid FROM ref.file_group WHERE name = 'Vector'),
  'Shapefile', 
  'The shapefile format is a geospatial vector data format for geographic information system (GIS) software. It is developed and regulated by Esri as a mostly open specification for data interoperability among Esri and other GIS software products. https://en.wikipedia.org/wiki/Shapefile'
);

INSERT INTO ref.file_format (extension, file_group_rowid_fk, name, description) VALUES 
(
  'tiff', 
  (SELECT rowid FROM ref.file_group WHERE name = 'Raster'),
  'GeoTIFF', 
  'GeoTIFF is a public domain metadata standard which allows georeferencing information to be embedded within a TIFF file. https://en.wikipedia.org/wiki/GeoTIFF'
);

INSERT INTO ref.file_format (extension, file_group_rowid_fk, name, description) VALUES 
(
  'tif', 
  (SELECT rowid FROM ref.file_group WHERE name = 'Raster'),
  'GeoTIFF', 
  'GeoTIFF is a public domain metadata standard which allows georeferencing information to be embedded within a TIFF file. https://en.wikipedia.org/wiki/GeoTIFF'
);

INSERT INTO ref.file_format (extension, file_group_rowid_fk, name, description) VALUES 
(
  'PDF', 
  (SELECT rowid FROM ref.file_group WHERE name = 'Documentation'),
  'Portable Document Format',
  'Portable Document Format (PDF), standardized as ISO 32000, is a file format developed by Adobe in 1993 used to present documents, including text formatting and images, in a manner independent of application software, hardware, and operating systems. https://en.wikipedia.org/wiki/PDF'
);
  
--
-- drop anything that exists
--
DROP SCHEMA IF EXISTS sp CASCADE;
DROP SCHEMA IF EXISTS temp CASCADE;

--
-- create schemas
--
CREATE SCHEMA sp;
CREATE SCHEMA temp;

-- ============================================================================
--  sp - spatial schema
-- ============================================================================ 

--
-- sp.project
--
DROP TABLE IF EXISTS sp.project;
DROP SEQUENCE IF EXISTS sp.project_rowid;
CREATE SEQUENCE sp.project_rowid START 1;
CREATE TABLE sp.project
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.project_rowid'),
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(), 
  app_user_rowid_fk INTEGER NOT NULL REFERENCES core.app_user, 
  name VARCHAR NOT NULL UNIQUE,
  abbreviation VARCHAR NOT NULL,
  folder VARCHAR NOT NULL UNIQUE,
  public VARCHAR NOT NULL CONSTRAINT public_constraint CHECK ( public = 'Yes' OR public = 'No') DEFAULT 'Yes',
  html_color VARCHAR NOT NULL DEFAULT algae_default_color(),
  copyright VARCHAR,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  UNIQUE(app_user_rowid_fk, name)
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.project FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();  
ALTER TABLE sp.project ADD CONSTRAINT sp_project_unique_user_abbreviation UNIQUE (app_user_rowid_fk, abbreviation);

--
-- sp.source_data
--
DROP TABLE IF EXISTS sp.source_data;
DROP SEQUENCE IF EXISTS sp.source_data_rowid;
CREATE SEQUENCE sp.source_data_rowid START 1;
CREATE TABLE sp.source_data
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.source_data_rowid'),
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(),
  project_rowid_fk INTEGER NOT NULL REFERENCES sp.project,
  data_location_rowid_fk INTEGER NOT NULL REFERENCES ref.data_location,
  data_group_rowid_fk INTEGER NOT NULL REFERENCES ref.data_group,
  name VARCHAR NOT NULL,
  folder VARCHAR,
  url VARCHAR,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  UNIQUE(project_rowid_fk, name)
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.source_data FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
--
-- sp.source_file
--
DROP TABLE IF EXISTS sp.source_file;
DROP SEQUENCE IF EXISTS sp.source_file_rowid;
CREATE SEQUENCE sp.source_file_rowid START 1;
CREATE TABLE sp.source_file
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.source_file_rowid'),
  source_data_rowid_fk INTEGER NOT NULL REFERENCES sp.source_data,
  file_format_rowid_fk INTEGER REFERENCES ref.file_format,
  filename VARCHAR NOT NULL UNIQUE,
  delete_flag INTEGER,
  size_bytes BIGINT,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.source_file FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
--
-- sp.place
--
DROP TABLE IF EXISTS sp.place;
DROP SEQUENCE IF EXISTS sp.place_rowid;
CREATE SEQUENCE sp.place_rowid START 1;
CREATE TABLE sp.place
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.place_rowid'),
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(), 
  project_rowid_fk INTEGER NOT NULL REFERENCES sp.project,
  name VARCHAR NOT NULL UNIQUE,
  html_color VARCHAR NOT NULL DEFAULT algae_default_color(),
  abbreviation VARCHAR,
  signature_model_basename VARCHAR,
  location GEOGRAPHY(Point, 4326),
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  UNIQUE(project_rowid_fk, name)
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.place FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
ALTER TABLE sp.place ADD CONSTRAINT unique_abbreviation UNIQUE (project_rowid_fk, abbreviation);

--
-- sp.place_data
--
DROP TABLE IF EXISTS sp.place_data;
DROP SEQUENCE IF EXISTS sp.place_data_rowid;
CREATE SEQUENCE sp.place_data_rowid START 1;
CREATE TABLE sp.place_data
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.place_data_rowid'),
  place_rowid_fk INTEGER NOT NULL REFERENCES sp.place,
  field_rowid_fk INTEGER NOT NULL REFERENCES ref.field,
  text_val VARCHAR,
  numeric_val NUMERIC,
  integer_val BIGINT,
  datetime_val TIMESTAMP,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  UNIQUE(place_rowid_fk, field_rowid_fk)
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.place_data FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
--
-- sp.place_set
--
DROP TABLE IF EXISTS sp.place_set;
DROP SEQUENCE IF EXISTS sp.place_set_rowid;
CREATE SEQUENCE sp.place_set_rowid START 1;
CREATE TABLE sp.place_set
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.place_set_rowid'),
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(), 
  project_rowid_fk INTEGER NOT NULL REFERENCES sp.project,
  name VARCHAR NOT NULL UNIQUE,
  html_color VARCHAR NOT NULL DEFAULT algae_default_color(),
  sql VARCHAR,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  UNIQUE(project_rowid_fk, name)
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.place_set FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
--
-- sp.field_set
--
DROP TABLE IF EXISTS sp.field_set;
DROP SEQUENCE IF EXISTS sp.field_set_rowid;
CREATE SEQUENCE sp.field_set_rowid START 1;
CREATE TABLE sp.field_set
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.field_set_rowid'),
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(), 
  project_rowid_fk INTEGER NOT NULL REFERENCES sp.project,
  name VARCHAR NOT NULL UNIQUE,
  html_color VARCHAR NOT NULL DEFAULT algae_default_color(),
  sql VARCHAR,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  UNIQUE(project_rowid_fk, name)
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.field_set FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
    
--
-- sp.shapefile
--
DROP TABLE IF EXISTS sp.shapefile;
DROP SEQUENCE IF EXISTS sp.shapefile_rowid;
CREATE SEQUENCE sp.shapefile_rowid START 1;
CREATE TABLE sp.shapefile
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.shapefile_rowid'),
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(), 
  project_rowid_fk INTEGER NOT NULL REFERENCES sp.project,
  srid_fk INTEGER NOT NULL REFERENCES spatial_ref_sys,
  app_user_rowid_fk INTEGER NOT NULL REFERENCES core.app_user, 
  geometry_type_rowid_fk INTEGER NOT NULL REFERENCES ref.geometry_type,
  html_color VARCHAR NOT NULL DEFAULT algae_default_color(),
  name VARCHAR NOT NULL UNIQUE,
  extent GEOGRAPHY(Polygon),
  source_filename VARCHAR NOT NULL,
  source_url VARCHAR,
  year INTEGER NOT NULL,
  style VARCHAR,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  UNIQUE(project_rowid_fk, name)
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.shapefile FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
--
-- sp.geoprocess
--
DROP TABLE IF EXISTS sp.geoprocess;
DROP SEQUENCE IF EXISTS sp.geoprocess_rowid;
CREATE SEQUENCE sp.geoprocess_rowid START 1;
CREATE TABLE sp.geoprocess
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.geoprocess_rowid'),
  project_rowid_fk INTEGER NOT NULL REFERENCES sp.project,
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(), 
  process_rowid_fk INTEGER REFERENCES core.process,
  data_type_rowid_fk INTEGER NOT NULL REFERENCES ref.data_type,
  data_distribution_rowid_fk INTEGER NOT NULL REFERENCES ref.data_distribution,
  data_group_rowid_fk INTEGER NOT NULL REFERENCES ref.data_group,
  units_rowid_fk INTEGER REFERENCES ref.units,
  name VARCHAR NOT NULL,
  php_class VARCHAR NOT NULL,
  command VARCHAR NOT NULL,
  sequence INTEGER NOT NULL DEFAULT 100,
  parameters VARCHAR,
  num_decimals INTEGER,
  batch_parameters VARCHAR,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  UNIQUE(project_rowid_fk, name)
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.geoprocess FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
    
--
-- sp.study_area
--
DROP TABLE IF EXISTS sp.study_area;
DROP SEQUENCE IF EXISTS sp.study_area_rowid;
CREATE SEQUENCE sp.study_area_rowid START 1;
CREATE TABLE sp.study_area
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.study_area_rowid'),
  project_rowid_fk INTEGER NOT NULL REFERENCES sp.project,
  source_file_rowid_fk INTEGER NOT NULL REFERENCES sp.source_file,
  resolution_rowid_fk INTEGER NOT NULL REFERENCES ref.resolution,
  srid_fk INTEGER NOT NULL REFERENCES spatial_ref_sys,
  geoprocess_rowid_fk INTEGER REFERENCES sp.geoprocess,
  place_rowid_fk INTEGER REFERENCES sp.place,
  default_place_set_rowid_fk INTEGER REFERENCES core.standard_query,
  min_x NUMERIC NOT NULL,
  min_y NUMERIC NOT NULL,
  max_x NUMERIC NOT NULL,
  max_y NUMERIC NOT NULL,
  buffer NUMERIC NOT NULL,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  UNIQUE(project_rowid_fk)
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.study_area FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
   
--
-- sp.layer
--
DROP TABLE IF EXISTS sp.layer;
DROP SEQUENCE IF EXISTS sp.layer_rowid;
CREATE SEQUENCE sp.layer_rowid START 1;
CREATE TABLE sp.layer
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.layer_rowid'),
  geoprocess_rowid_fk INTEGER NOT NULL REFERENCES sp.geoprocess,
  resolution_rowid_fk INTEGER NOT NULL REFERENCES ref.resolution,
  filename VARCHAR NOT NULL,
  num_cols INTEGER,
  num_rows INTEGER,
  num_nodata_cells BIGINT,
  data_format VARCHAR,
  data_min NUMERIC,
  data_max NUMERIC,
  data_mean NUMERIC,
  data_stddev NUMERIC,
  data_q1 NUMERIC,
  data_median NUMERIC,
  data_q3 NUMERIC,
  sig_lower_cutoff NUMERIC,
  sig_upper_cutoff NUMERIC,
  histogram BIGINT ARRAY,
  bin_edges NUMERIC ARRAY,
  calc_begin_utc TIMESTAMP,
  calc_end_utc TIMESTAMP,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  UNIQUE(geoprocess_rowid_fk, resolution_rowid_fk)
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.layer FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
--
-- sp.signature
--
DROP TABLE IF EXISTS sp.signature;
DROP SEQUENCE IF EXISTS sp.signature_rowid;
CREATE SEQUENCE sp.signature_rowid START 1;
CREATE TABLE sp.signature
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.signature_rowid'),
  place_rowid_fk INTEGER NOT NULL REFERENCES sp.place,
  layer_rowid_fk INTEGER NOT NULL REFERENCES sp.layer,
  numeric_val NUMERIC NOT NULL,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  UNIQUE(place_rowid_fk, layer_rowid_fk)
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.signature FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
--
-- sp.relationship
--
DROP TABLE IF EXISTS sp.relationship;
DROP SEQUENCE IF EXISTS sp.relationship_rowid;
CREATE SEQUENCE sp.relationship_rowid START 1;
CREATE TABLE sp.relationship
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.relationship_rowid'),
  standard_query_rowid_fk INTEGER NOT NULL REFERENCES core.standard_query,
  layer_rowid_fk INTEGER NOT NULL REFERENCES sp.layer,
  field_rowid_fk INTEGER REFERENCES ref.field,
  total_cells BIGINT NOT NULL,
  total_signatures BIGINT NOT NULL,
  total_quantity NUMERIC,
  bin_data NUMERIC[][],
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  UNIQUE(standard_query_rowid_fk, layer_rowid_fk)
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.relationship FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
--
-- sp.relationship_statistic
-- 
-- Should the item count or quantity distinction be at the relationship level ?
--
DROP TABLE IF EXISTS sp.relationship_statistic;
DROP SEQUENCE IF EXISTS sp.relationship_statistic_rowid;
CREATE SEQUENCE sp.relationship_statistic_rowid START 1;
CREATE TABLE sp.relationship_statistic
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.relationship_statistic_rowid'),
  relationship_rowid_fk INTEGER NOT NULL REFERENCES sp.relationship,
  name VARCHAR NOT NULL,
  distribution VARCHAR NOT NULL,
  amount_type VARCHAR NOT NULL,
  val NUMERIC NOT NULL,
  bin_index BIGINT,
  bin_min NUMERIC,
  bin_max NUMERIC,
  amount NUMERIC,
  cells NUMERIC,
  amount_pct NUMERIC,
  cells_pct NUMERIC,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  UNIQUE(relationship_rowid_fk, name, distribution, amount_type)
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.relationship_statistic FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
--
-- sp.class
--
DROP TABLE IF EXISTS sp.class;
DROP SEQUENCE IF EXISTS sp.class_rowid;
CREATE SEQUENCE sp.class_rowid START 1;
CREATE TABLE sp.class
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.class_rowid'),
  layer_rowid_fk INTEGER NOT NULL REFERENCES sp.layer,
  raster_value INTEGER NOT NULL,
  num_values BIGINT NOT NULL,
  code VARCHAR NOT NULL,
  html_color VARCHAR NOT NULL DEFAULT algae_default_color(),
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  UNIQUE(layer_rowid_fk, raster_value)
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.class FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
--
-- sp.map, map, typically composed of styled layers
--
DROP TABLE IF EXISTS sp.map;
DROP SEQUENCE IF EXISTS sp.map_rowid;
CREATE SEQUENCE sp.map_rowid START 1;
CREATE TABLE sp.map
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.map_rowid'),
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(),
  project_rowid_fk INTEGER NOT NULL REFERENCES sp.project,
  name VARCHAR NOT NULL,
  html_color VARCHAR NOT NULL DEFAULT algae_default_color(),
  center GEOGRAPHY(Point),
  zoom_level INTEGER,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  UNIQUE(project_rowid_fk, name)
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.map FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
--
-- sp.map_layer, a styled layer on a map
--
DROP TABLE IF EXISTS sp.map_layer;
DROP SEQUENCE IF EXISTS sp.map_layer_rowid;
CREATE SEQUENCE sp.map_layer_rowid START 1;
CREATE TABLE sp.map_layer
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.map_layer_rowid'),
  map_rowid_fk INTEGER NOT NULL REFERENCES sp.map,
  name VARCHAR NOT NULL,
  shapefile_rowid_fk INTEGER REFERENCES sp.shapefile,
  layer_rowid_fk INTEGER REFERENCES sp.layer,
  initial_state VARCHAR NOT NULL CHECK (initial_state = 'On' OR initial_state = 'Off'),
  filter VARCHAR,
  styling VARCHAR,
  queryable VARCHAR NOT NULL CHECK ( queryable = 'Yes' OR queryable = 'No') DEFAULT 'Yes',
  query_template VARCHAR,
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  UNIQUE(map_rowid_fk, name)
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.map_layer FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
--
-- sp.legend
--
DROP TABLE IF EXISTS sp.legend;
DROP SEQUENCE IF EXISTS sp.legend_rowid;
CREATE SEQUENCE sp.legend_rowid START 1;
CREATE TABLE sp.legend
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.legend_rowid'),
  record_status_rowid_fk INTEGER NOT NULL REFERENCES ref.record_status DEFAULT algae_active_rowid(), 
  name VARCHAR NOT NULL UNIQUE,
  html_color VARCHAR NOT NULL DEFAULT algae_default_color(),
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.legend FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
DROP TABLE IF EXISTS sp.legend_item;
DROP SEQUENCE IF EXISTS sp.legend_item_rowid;
CREATE SEQUENCE sp.legend_item_rowid START 1;
CREATE TABLE sp.legend_item
(
  rowid INTEGER PRIMARY KEY DEFAULT nextval('sp.legend_item_rowid'),
  legend_rowid_fk INTEGER NOT NULL REFERENCES sp.legend,
  int_code INTEGER NOT NULL,
  text_code VARCHAR,
  sort_order INTEGER NOT NULL DEFAULT 0,
  html_color VARCHAR NOT NULL DEFAULT algae_default_color(),
  description VARCHAR,
  timestamp_loaded_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  timestamp_modified_utc TIMESTAMP NOT NULL DEFAULT current_timestamp,
  UNIQUE(legend_rowid_fk, int_code)
);
CREATE TRIGGER update_modified BEFORE UPDATE
  ON sp.legend_item FOR EACH ROW EXECUTE PROCEDURE
  algae_update_modified_column();
  
-- ============================================================================
--  views
-- ============================================================================ 
  
--
--
--
DROP VIEW IF EXISTS sp.view_study_area_lat_long_bounds;
CREATE OR REPLACE VIEW sp.view_study_area_lat_long_bounds AS 
SELECT t2.* 
  -- t2.max_long_int - min_long_int AS long_diff,
  -- t2.max_lat_int - min_lat_int AS lat_diff
FROM
(
  SELECT rowid,
    ST_X(t1.lower_left_ll) AS min_long, ST_Y(t1.lower_left_ll) AS min_lat,
  ST_X(t1.upper_right_ll) AS max_long, ST_Y(t1.upper_right_ll) AS max_lat,
    ST_X(t1.lower_left_ll_with_buffer) AS min_long_with_buffer, ST_Y(t1.lower_left_ll_with_buffer) AS min_lat_with_buffer,
  ST_X(t1.upper_right_ll_with_buffer) AS max_long_with_buffer, ST_Y(t1.upper_right_ll_with_buffer) AS max_lat_with_buffer
  -- floor(ST_X(t1.lower_left_ll)) AS min_long_int, floor(ST_Y(t1.lower_left_ll)) AS min_lat_int,
  -- ceil(ST_X(t1.upper_right_ll)) AS max_long_int, ceil(ST_Y(t1.upper_right_ll)) AS max_lat_int
  FROM
  (
	  SELECT rowid, 
	    ST_Transform(ST_GeomFromText('POINT(' || min_x || ' ' || min_y || ')', srid_fk), 4326) AS lower_left_ll,
	    ST_Transform(ST_GeomFromText('POINT(' || max_x || ' ' || max_y || ')', srid_fk), 4326) AS upper_right_ll,
	    ST_Transform(ST_GeomFromText('POINT(' || min_x - buffer || ' ' || min_y - buffer || ')', srid_fk), 4326) AS 
	      lower_left_ll_with_buffer,
	    ST_Transform(ST_GeomFromText('POINT(' || max_x + buffer || ' ' || max_y + buffer || ')', srid_fk), 4326) AS 
	      upper_right_ll_with_buffer
	  FROM sp.study_area
	  GROUP BY rowid
  ) t1
) t2;

--
-- cleanup, refresh stats
--
VACUUM ANALYZE;
  

  
  
  
  
