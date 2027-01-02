<?php

/**

  slate | Application base class.
  
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/slate

*/

class slateApp extends algaeApp
{
  
  const CURRENT_PROJECT_ROWID_PARAMETER_NAME = 'currentProjectRowidParameterName';
  
  const RESOLUTION_OBJECT = 0;
  const RESOLUTION_ROWID = 1;
  const RESOLUTION_NAME = 2;
  const RESOLUTION_FOLDER = 3;
  const RESOLUTION_X = 4;
  const RESOLUTION_Y = 5;
  
  const DEFAULT_PLACE_SET_NAME = 0;
  const DEFAULT_PLACE_SET_SQL = 1;
  
  /**
   * Constructor.
   */
  public function __construct($load_detailed_config = True, $debug = False)
  // --------------------------------------------------------------------------
  {
    //
    // ----- order is important
    //
    // __construct(False) | framework app init, config loaded but not detailed
    // addAppSpecificClasses() | loads slateConfig class
    // $this->config = new slateConfig(); | read all framework and app config
    //
    parent::__construct(False);
    $this->addAppSpecificClasses();
    $this->config = new slateConfig();
  }
  
  /**
   * Add application specific classes.
   */
  protected function addAppSpecificClasses()
  // --------------------------------------------------------------------------
  {
    parent::addAppSpecificClasses();
    require_once 'slateConfig.php';
    require_once 'refDataDistribution.php';
    require_once 'refDataGroup.php';
    require_once 'refDataLocation.php';
    require_once 'refDataType.php';
    require_once 'refResolution.php';
    require_once 'refGeometryType.php';
    require_once 'refUnits.php';
    require_once 'refFileGroup.php';
    require_once 'refFileFormat.php';
    require_once 'slateLegend.php';
    require_once 'slateFolder.php';
    require_once 'slateProject.php';
    require_once 'slateSourceData.php';
    require_once 'slateSourceFile.php';
    require_once 'slateStudyArea.php';
    require_once 'slateGeoProcess.php';
    require_once 'slateGeoProcMask.php';
    require_once 'slateGeoProcImportRaster.php';
    require_once 'slateGeoProcProximity.php';
    require_once 'slateGeoProcProximityFromPostGIS.php';
    require_once 'slateGeoProcSignatures.php';
    require_once 'slateGeoProcCategorical.php';
    require_once 'slateGeoProcGeneric.php';
    require_once 'slateLayer.php';
    require_once 'slateClass.php';
    require_once 'slatePlace.php';
    require_once 'slatePlaceData.php';
    require_once 'slateSignature.php';
    require_once 'slateMapLayer.php';
    require_once 'slateMap.php';
    
    require_once 'algaePalette.php';
  }
  
  /**
   * Application level menu.
   */
  protected function addMenu()
  // --------------------------------------------------------------------------
  {
    echo $this->getPageLink($this->getURLBase() . 'home.php', 'slate', algaeAccess::ROLE_READ, $this->config->app_name);
    echo $this->getPageLink($this->getURLBase() . 'project.php', 'Project', algaeAccess::ROLE_READ, $this->config->app_name);
    echo $this->getPageLink($this->getURLBase() . 'browse_source_data.php', 'Data', algaeAccess::ROLE_READ, $this->config->app_name);
    echo $this->getPageLink($this->getURLBase() . 'browse_places.php', 'Places', algaeAccess::ROLE_READ, $this->config->app_name);
    echo $this->getPageLink($this->getURLBase() . 'browse_geoprocesses.php', 'GeoProcesses', algaeAccess::ROLE_READ, $this->config->app_name);
    echo $this->getPageLink($this->getURLBase() . 'browse_layers.php', 'Layers', algaeAccess::ROLE_READ, $this->config->app_name);
    // echo $this->getPageLink($this->getURLBase() . 'browse_maps.php', 'Maps', algaeAccess::ROLE_READ, $this->config->app_name);
    echo $this->getPageLink($this->getURLBase() . 'graphs.php', 'Graphs', algaeAccess::ROLE_READ, $this->config->app_name);
    echo $this->getPageLink($this->getURLBase() . 'reports.php', 'Reports', algaeAccess::ROLE_READ, $this->config->app_name);
    echo $this->getPageLink($this->getURLBase() . 'utilities.php', 'Utilities', algaeAccess::ROLE_READ, $this->config->app_name);
    echo $this->getPageLink($this->getURLBase() . 'edit_setup.php', 'Setup', algaeAccess::ROLE_READ, $this->config->app_name, '');
    echo '<p />';
  }
  
  /**
   * Graphs menu.
   */
  public function graphsMenu()
  // --------------------------------------------------------------------------
  {
    echo '<ul>';
    echo '<li>', $this->getPageLink($this->getURLBase() . 'graph_proximity.php', 'Proximity', algaeAccess::ROLE_READ, $this->config->app_name, ''), '</li>';
    
    echo '<li>', $this->getPageLink($this->getURLBase() . algaePage::getPage('slateGraphXY', algaePage::GRAPHPAGE), 'XY', algaeAccess::ROLE_READ, $this->config->app_name, ''), '</li>';
    echo '</ul>';
  }
  
  /**
   * Reports menu.
   */
  public function reportsMenu()
  // --------------------------------------------------------------------------
  {
    echo '<ul>';
    echo '<li>', $this->getPageLink($this->getURLBase() . 'browse_inactive_geoprocesses.php', 'InActive GeoProcesses', algaeAccess::ROLE_READ, $this->config->app_name, ''), '</li>';
    echo '<li>', $this->getPageLink($this->getURLBase() . 'report_processes.php', 'Processes', algaeAccess::ROLE_READ, $this->config->app_name, ''), '</li>';
    echo '</ul>';
  }
  
  /**
   * Utilities menu.
   */
  public function utilitiesMenu()
  // --------------------------------------------------------------------------
  {
    echo '<ul>';
    echo '<li>', $this->getPageLink($this->getURLBase() . 'edit_geoprocesses_batch.php', 'Setup and Run a Batch of GeoProcesses', algaeAccess::ROLE_WRITE, $this->config->app_name, ''), '</li>';
    echo '</ul>';
    echo '<div style="margin-left:1em;">Add or Edit<p /></div>';
    echo '<ul>';
    echo '<li>', $this->getPageLink($this->getURLBase() . 'edit_data_distribution.php', 'Data Distributions', algaeAccess::ROLE_WRITE, 
      $this->config->app_name, ''), $this->getDetailString('Categorical, Sequential'), '</li>';
    
    echo '<li>', $this->getPageLink($this->getURLBase() . 'edit_data_group.php', 'Data Groups', algaeAccess::ROLE_WRITE, 
      $this->config->app_name, ''), $this->getDetailString('Geology, Geophysics, Cultural'), '</li>';
  
    echo '<li>', $this->getPageLink($this->getURLBase() . 'edit_data_type.php', 'Data Type', algaeAccess::ROLE_WRITE, 
      $this->config->app_name, ''), $this->getDetailString('Byte, Float32, Shapefile'), '</li>';
    
      echo '<li>', $this->getPageLink($this->getURLBase() . 'edit_field.php', 'Fields', algaeAccess::ROLE_WRITE,
        $this->config->app_name, ''), $this->getDetailString('Custom Data Fields'), '</li>';
  
    echo '<li>', $this->getPageLink($this->getURLBase() . 'edit_file_format.php', 'File Format', algaeAccess::ROLE_WRITE,
      $this->config->app_name, ''), $this->getDetailString('shp, tiff, csv'), '</li>';
  
    echo '<li>', $this->getPageLink($this->getURLBase() . 'edit_file_group.php', 'File Group', algaeAccess::ROLE_WRITE, 
      $this->config->app_name, ''), $this->getDetailString('Raster, Vector, Documentation'), '</li>';
  
    echo '<li>', $this->getPageLink($this->getURLBase() . 'edit_resolution.php', 'Resolutions', algaeAccess::ROLE_WRITE, 
      $this->config->app_name, ''), $this->getDetailString('Cell Size | 50 Meters, 1000 Meters'), '</li>';
    
    echo '<li>', $this->getPageLink($this->getURLBase() . 'edit_standard_query.php', 'SQL', algaeAccess::ROLE_WRITE,
      $this->config->app_name, ''), $this->getDetailString('Standard Queries'), '</li>';
  
    echo '<li>', $this->getPageLink($this->getURLBase() . 'edit_units.php', 'Units', algaeAccess::ROLE_WRITE, 
      $this->config->app_name, ''), $this->getDetailString('Meters | Kilometers'), '</li>';
    echo '</ul>';
  }
  
  /**
   * Get the current project as a rowid.
   * @return string Rowid as a string or null.
   */
  public function getCurrentProjectRowid($showErrorMessage = True)
  // --------------------------------------------------------------------------
  {
    $rowid = algaeTblCoreUserParameter::get_parameter(slateApp::CURRENT_PROJECT_ROWID_PARAMETER_NAME);
    if (($rowid <= 0) || ($rowid == null))
    {
      $this->errorMessage('Current project is not defined.');
    }
    return $rowid;
  }
  
  public function getCurrentProjectName()
  // --------------------------------------------------------------------------
  {
    $rowid = algaeTblCoreUserParameter::get_parameter(slateApp::CURRENT_PROJECT_ROWID_PARAMETER_NAME);
    if (isset($rowid))
    {
      $o = new slateProject();
      $o->read_row_from_database_with_rowid($rowid);
      return $o->name;
    }
    return null;
  }
  
  public function getResolutionParameter($parameter_name)
  // --------------------------------------------------------------------------
  {
    $sql = "SELECT r.rowid
            FROM sp.study_area sa
            INNER JOIN ref.resolution r ON sa.resolution_rowid_fk = r.rowid
            WHERE project_rowid_fk = $1";
    $rowid = algaeDB::getScalarInteger($sql, array($this->getCurrentProjectRowid()), null);
    if ($rowid != null)
    {
      $res = new refResolution();
      $res->read_row_from_database_with_rowid($rowid);
      if ($res->name != null)
      {
        if ($parameter_name == slateApp::RESOLUTION_OBJECT) {
          return $res;
        }
        if ($parameter_name == slateApp::RESOLUTION_ROWID) {
          return $res->rowid;
        }
        if ($parameter_name == slateApp::RESOLUTION_NAME) {
          return $res->name;
        }
        elseif ($parameter_name == slateApp::RESOLUTION_FOLDER) {
          return $res->folder;
        }
        elseif ($parameter_name == slateApp::RESOLUTION_X) {
          return $res->cell_size_x;
        }
        elseif ($parameter_name == slateApp::RESOLUTION_Y) {
          return $res->cell_size_y;
        }
        else {
          algaeApp::errorMessage('Unknown resolution parameter ' . $parameter_name . '.');
        }
      }
    }
    return null;
  }
  
  /**
   * Get the default resolution name.
   */
  public function getResolutionName()
  // --------------------------------------------------------------------------
  {
    return $this->getResolutionParameter(slateApp::RESOLUTION_NAME);
  }
  
  /**
   * Get the default resolution rowid.
   */
  public function getResolutionRowid()
  // --------------------------------------------------------------------------
  {
    return $this->getResolutionParameter(slateApp::RESOLUTION_ROWID);
  }
  
  public function getResolutionFolder()
  // --------------------------------------------------------------------------
  {
    return $this->getResolutionParameter(slateApp::RESOLUTION_FOLDER);
  }
  
  /**
   * Get the default resolution.
   * @return integer|number
   */
  public function getResolution()
  // --------------------------------------------------------------------------
  {
    return $this->getResolutionParameter(slateApp::RESOLUTION_X);
  }
  
  public function getFilenameTemplate()
  // --------------------------------------------------------------------------
  {
    $project_rowid_fk = $this->getCurrentProjectRowid(False);
    if ($project_rowid_fk != null)
    {
      $sql = "SELECT p.abbreviation || '_data_description_rs_' || sa.srid_fk
              FROM sp.study_area sa
              INNER JOIN sp.project p ON sa.project_rowid_fk = p.rowid
              WHERE project_rowid_fk = $1";
      return algaeDB::getScalarString($sql, array($project_rowid_fk));
    }
  }
  
  public function getDefaultPlaceSetParameter($parameter)
  // --------------------------------------------------------------------------
  {
    $project_rowid_fk = $this->getCurrentProjectRowid();
    if ( ($project_rowid_fk != null) && ($project_rowid_fk > 0) )
    {
      $sa = new slateStudyArea();
      $sa->readRowFromDatabaseWithProjectRowid($project_rowid_fk);
      if ( ($sa->rowid != null) && ($sa->rowid > 0) )
      {
        if ($sa->default_place_set->sql != null)
        {
          if ($parameter == slateApp::DEFAULT_PLACE_SET_SQL)
          {
            return slatePlace::getPlaceSetRowidsSQL($sa->default_place_set->sql);
          }
          elseif ($parameter == slateApp::DEFAULT_PLACE_SET_NAME)
          {
            return $sa->default_place_set->name;
          }
          else 
          {
            algaeApp::errorMessage('Unsupported parameter ' + strval($parameter) + '.');
          }
        }
      }
    }
    return null;
  }
  
  public function getDefaultPlaceSetName()
  // --------------------------------------------------------------------------
  {
    return $this->getDefaultPlaceSetParameter(slateApp::DEFAULT_PLACE_SET_NAME);
  }
  
  public function getDefaultPlaceSetSQL()
  // --------------------------------------------------------------------------
  {
    return $this->getDefaultPlaceSetParameter(slateApp::DEFAULT_PLACE_SET_SQL);
  }
  
}




