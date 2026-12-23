<?php

/**

  slate | Place and sp.place support class.
  
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/slate

*/

class slatePlace extends algaeTblNamedObjectBase
{
  
  public $project;
  public $abbreviation;
  public $latitude;
  public $longitude;
  public $signature_model_basename;
  
  /**
   * Constructor.
   */
  public function __construct()
  // --------------------------------------------------------------------------
  {
    parent::__construct();
    $this->init();
  }
  
  /**
   * Initial default values.
   */
  public function init()
  // --------------------------------------------------------------------------
  {
    parent::init();
    $this->table_name = 'sp.place';
    $this->homepage = 'place.php';
    $this->editpage = 'edit_place.php';
    $this->browsepage = 'browse_places.php';
    $this->deletepage = 'delete_place.php';
    $this->itemName = 'Place';
    $this->project = new slateProject();
    $this->latitude = null;
    $this->longitude = null;
    $this->abbreviation = null;
    $this->signature_model_basename = null;
  }
  
  public function getDirectory()
  # ---------------------------------------------------------------------------
  {
    global $app;
    return $this->project->getItemDirectory($app->getResolutionFolder(), $app->config->places_folder, $this->rowid);
  }
  
  /**
   * Echo a one line link like "Goto the XYZ homepage.".
   * @param boolean $new_page True (default) to open homepage on a new tab.
   */
  public function echoOneLineHomepageLink($new_page = True)
  // --------------------------------------------------------------------------
  {
    echo 'Goto the ', $this->getHomepageLink($this->name, algaeAccess::ROLE_READ, $new_page), ' homepage.<p />';
  }
  
  /**
   * Process derived class form data.
   * {@inheritDoc}
   * @see algaeTblBase::processDerivedVariables()
   */
  protected function processDerivedVariables()
  // --------------------------------------------------------------------------
  {
    global $app;
    if ( (! isset($this->project->rowid)) || ($this->project->rowid <= 0) )
    {
      $this->project->rowid = $app->getCurrentProjectRowid();
    }
  }
  
  /**
   * Add derived class fields to the standard form.
   * {@inheritDoc}
   * @see algaeTblBase::addDerivedFieldsToForm()
   */
  protected function  addDerivedFieldsToForm()
  // --------------------------------------------------------------------------
  {
    parent::addDerivedFieldsToForm();
    $onClick = "algaeMap.showMapDialog('latitude', 'longitude', 'zoom_level');";
    $pick_center_dialog_html = algaeForm::getClickableImage('/algae/img/map_marker_icon_32px.png', 20, 20, True, $onClick);
    algaeTable::writeTwoColumns('Abbreviation', algaeForm::inputText('abbreviation', $this->abbreviation, 10, algaeForm::REQUIRED), False);
    algaeTable::writeTwoColumns('Latitude', algaeForm::inputText('latitude', algaeCore::getFormattedNumber($this->latitude, 5, null), 15) . $pick_center_dialog_html, False);
    algaeTable::writeTwoColumns('Longitude', algaeForm::inputText('longitude', algaeCore::getFormattedNumber($this->longitude, 5, null), 15). $pick_center_dialog_html, False);
  }
  
  /**
   * Add derived fields to the overall details table.
   * {@inheritDoc}
   * @see algaeTblBase::addDerivedFieldsToOverallDetails()
   */
  protected function addDerivedFieldsToOverallDetails()
  // --------------------------------------------------------------------------
  {
    algaeTable::writeTwoColumns('Project', $this->project->getHomepageLink(), False);
    algaeTable::writeTwoColumns('Abbreviation', $this->abbreviation);
    $model_filename = $this->getModelFilename();
    if (file_exists($model_filename))
    {
      algaeTable::writeTwoColumns('IS Model', algaeFile::parseFilenameFromPath($model_filename) . 
        ' | ' . algaeFile::getDownloadLink($model_filename), False);
    }
    // algaeTable::writeTwoColumns('Model Basename', $this->signature_model_basename);
    algaeTable::writeTwoColumns('Folder', $this->getDirectory());
    algaeTable::writeTwoColumns('Latitude', $this->latitude);
    algaeTable::writeTwoColumns('Longitude', $this->longitude);
  }
  
  protected function getModelFilename()
  // --------------------------------------------------------------------------
  {
    $filename = null;
    global $app;
    if ($this->signature_model_basename != null)
    {
      $filename = $this->signature_model_basename . '_' . $app->getResolutionFolder() . '.tiff';
      $filename = algaeCore::getFullPath($this->getDirectory(), $filename);
    }
    return $filename;
  }
  
  public function get_equal_intervals($min, $max, $num)
  // --------------------------------------------------------------------------
  {
    $intervals = array();
    $interval = ($max - $min) / $num;
    $p1 = $min;
    for ($i = 0; $i < $num; $i++)
    {
      $intervals[] = array($p1, $p1 + $interval);
      $p1 += $interval;
    }
    return $intervals;
  }
  
  /**
   * 
   * @param unknown $min
   * @param unknown $max
   * @param unknown $colors
   * @return string
   * 
   *     $this->writeLine('CLASS');
    $this->writeLine('EXPRESSION ([pixel] >= 0.75 AND [pixel] < 0.85)');
    $this->writeLine('STYLE');
    $this->writeLine('COLOR 235 169 19');
    $this->writeLine('END');
    $this->writeLine('END');
   */
  public function get_raster_style($min, $max, $colors, $decimals = 3)
  // --------------------------------------------------------------------------
  {
    $style_array = array();
    $intervals = $this->get_equal_intervals($min, $max, count($colors));
    foreach ($intervals as $i=>$interval)
    {
      $style = ' CLASS';
      $style .= ' EXPRESSION ([pixel] >= ' . number_format($interval[0], $decimals);
      $operator = '<';
      if ($i == count($colors) - 1) { $operator = '<='; }
      $style .= ' AND [pixel] ' . $operator . ' ' . number_format($interval[1], $decimals) . ')';
      $style .= ' STYLE';
      $style .= ' COLOR "' . strtoupper($colors[$i]) . '"';
      $style .= ' END END ';
      $style_array[] = $style;
    }
    return $style_array;
  }
  
  protected function showMap()
  // --------------------------------------------------------------------------
  {
    global $app;
    $map = new algaeMap();
    $map->addMarker = True;
    $map->centerLatitude = $this->latitude;
    $map->centerLongitude = $this->longitude;
    
    $study_area = new slateStudyArea();
    $study_area->readRowFromDatabaseWithProjectRowid($app->getCurrentProjectRowid());
    $study_area->setMapBounds($map);
    $map->startMapFile();
    
    // $study_area->addToMap($map);
    
    $model_filename = $this->getModelFilename();
    if ( ($model_filename != null) && (file_exists($model_filename)) )
    {
      $lower_palette = new algaePalette();
      $lower_palette->read_row_from_database_with_name('cols4all 5 Shade Black and White');
      $lower_palette->read_colors();
      $lower_array = $this->get_raster_style(0.0, 0.50, $lower_palette->colors);
      
      
      $upper_palette = new algaePalette();
      $upper_palette->read_row_from_database_with_name('cols4all Navy to Magenta');
      // $upper_palette->read_row_from_database_with_name('Spectral 14');
      $upper_palette->read_colors();
      $upper_array = $this->get_raster_style(0.50, 1.0, $upper_palette->colors);
      
      $style_array = array_merge($lower_array, $upper_array);
      
      $map->addRasterLayer($model_filename, 'is_model', 'Model', 1, $study_area->srid_fk, 90, $style_array);
    }
    
    $study_area->addToMap($map);
    
    $map->endMapFile();
    $map->show();
  }
    
  /**
   * Report details for the object.
   * {@inheritDoc}
   * @see algaeTblBase::reportDetails()
   */
  protected function reportDetails()
  // --------------------------------------------------------------------------
  {
    global $app;
    //
    // ----- initial tabs setup
    //
    algaeForm::startTabs(array(
      array('#overview_tab', 'Overview'),
      array('#map_tab', 'Map'),
      array('#signature_tab', 'Signature'),
      array('#files_tab', 'Files')
    ));
    //
    // ----- overview_tab
    //
    echo '<div id="overview_tab">';
    $this->reportOverallDetails();
    echo '</div>';
    //
    // ----- map_tab
    //
    echo '<div id="map_tab">';
    $this->showMap();
    echo '</div>';
    //
    // ----- signature_tab
    //
    echo '<div id="signature_tab">';
    $s = new slateSignature();
    $s->reportPlaceSignature($this);
    echo '</div>';
    //
    // ----- files_tab
    //
    echo '<div id="files_tab">';
    slateFolder::reportFiles($this->getDirectory());
    echo '</div>';
    //
    // ----- end tabs
    //
    algaeForm::endTabs();
  }
  
  public function reportExistingRecords()
  // --------------------------------------------------------------------------
  {
    $this->reportRecordsForCurrentProject();
  }
  
  /**
   * Report records for the current project.
   */
  public function reportRecordsForCurrentProject()
  // --------------------------------------------------------------------------
  {
    global $app;
    $this->project->rowid = $app->getCurrentProjectRowid();
    if ($this->project->rowid > 0)
    {
      $this->reportRecords('slatePlacesTable', ' WHERE project_rowid_fk = ' . $this->project->rowid);
    }
  }
  
  public static function selectPlace($id, $default, $required = False)
  // --------------------------------------------------------------------------
  {
    global $app;
    $project_rowid_fk = $app->getCurrentProjectRowid();
    if (($project_rowid_fk != null) && ($project_rowid_fk > 0))
    {
      $o = new slatePlace();
      if (is_numeric($default))
      {
        $o->read_row_from_database_with_rowid($default);
        $default = $o->name;
      }
      $sql = "SELECT name, rowid FROM $o->table_name WHERE project_rowid_fk = $project_rowid_fk ORDER BY 1";
      return algaeForm::selectWithSQL($sql, $id, $default, $required, [], 500);
    }
    else 
    {
      algaeApp::errorMessage('Project rowid not defined.');
    }
    return '';
  }
  
  /**
   * Get SQL to select just the place rowids for a set of places.
   * 
   * @example $sql = ' WHERE m.rowid IN (' . slatePlace::getPlaceSetRowidsFilter($this->place_set_query->sql) . ')';
   * @param string $sql SQL that selects a set of places.  Must include a field named rowid referring to a place, 
   * and may include additional fields.
   * @return string SQL to select just place rowids.
   */
  public static function getPlaceSetRowidsSQL($sql)
  // --------------------------------------------------------------------------
  {
    return "SELECT rowid FROM (" . $sql . ") pssql";
  }
  
}