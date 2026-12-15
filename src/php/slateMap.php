<?php

/**

  slate | A map.
  
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/slate

*/

class slateMap extends algaeTblNamedObjectBase
{
  
  public $project;
  public $layers;
  public $center_lat;
  public $center_long;
  public $zoom_level;
  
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
    $this->table_name = 'sp.map';
    $this->homepage = 'map.php';
    $this->editpage = 'edit_map.php';
    $this->deletepage = 'delete_map.php';
    $this->itemName = 'Map';
    $this->project = new slateProject();
    $this->layers = array();
    $this->center_lat = null;
    $this->center_long = null;
    $this->zoom_level = null;
  }
  
  public function getActionLinks($openInNewTab = false, $includeDelete = true)
  // --------------------------------------------------------------------------
  {
    global $app;
    $html = parent::getActionLinks($openInNewTab, $includeDelete);
    if (strlen($html) > 0) $html .= $app->config->menu_separator;
    $html .= $app->getPageLink('view_map.php?rowid=' . strval($this->rowid), 'View', algaeAccess::ROLE_READ, $app->config->app_name, '', True);
    return $html;
  }
  
  public function reportRecords($tableId = 'slateMapsTable', $whereClause = '', $maxRecords = 10000)
  // --------------------------------------------------------------------------
  {
    // $add_link = $app->getPageLink($this->editpage, 'Add a Map', algaeAccess::ROLE_WRITE, $app->settings->appName, '') . '<p />';
    // echo $add_link;
    parent::reportRecords($tableId, $whereClause, $maxRecords);
  }
  
  protected function preInsert()
  // --------------------------------------------------------------------------
  {
    global $app;
    $this->project->rowid = $app->getCurrentProjectRowid();
    $this->html_color = '#ffffff';
    $this->record_status->name = 'Active';
    $this->record_status->rowid = 1;
    $this->debug = True;
    echo 'DEBUG: ', $this->center_lat, ',  ', $this->center_long, '<p />';
    return True;
  }
  
  /**
   * Add derived fields to the form.
   * {@inheritDoc}
   * @see algaeTblBase::addDerivedFieldsToForm()
   */
  protected function addDerivedFieldsToForm()
  // --------------------------------------------------------------------------
  {
    parent::addDerivedFieldsToForm();
    $onClick = "algaeMap.showMapDialog('center_lat', 'center_long', 'zoom_level');";
    $pick_center_dialog_html = algaeForm::getClickableImage('/algae/img/map_marker_icon_32px.png', 20, 20, True, $onClick);
    algaeTable::writeTwoColumns('Center Latitude', algaeForm::inputText('center_lat', algaeCore::getFormattedNumber($this->center_lat, 5, null), 15) . $pick_center_dialog_html, False);
    algaeTable::writeTwoColumns('Center Longitude', algaeForm::inputText('center_long', algaeCore::getFormattedNumber($this->center_long, 5, null), 15). $pick_center_dialog_html, False);
    algaeTable::writeTwoColumns('Zoom Level', algaeForm::inputText('zoom_level', $this->zoom_level, 10), False);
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
      $this->reportRecords('slateMapsTable', " WHERE $this->table_name.project_rowid_fk = " . $this->project->rowid);
    }
  }
  
  /*
   * Report layers for the map.
   */
  protected function reportLayers()
  // --------------------------------------------------------------------------
  {
    global $app;
    $this->readMapLayers();
    $ml = new slateMapLayer();
    $add_link = $app->getPageLink($ml->editpage . '?map_rowid_fk=' . $this->rowid,
      'Add a Layer', algaeAccess::ROLE_WRITE, $app->settings->appName, '') . '<p />';
    echo $add_link;
    if (count($this->layers) > 0)
    {
      //
      // ----- initial the table
      //
      $tableId = 'layersTable';
      algaeTable::initTablesorterJavascript($tableId, '[[1,0]]');
      algaeTable::start($tableId, 'tablesorter', 'width:100%;');
      //
      // ----- table header
      //
      $header_array = array(
        array('Actions', '15%'),
        array('Layer', '20%'),
        array('Initial State', '10%'),
        array('Styling', '25%'),
        array('Query Template', '25%')
      );
      algaeTable::writeHeader($header_array, True);
      foreach ($this->layers as $layer)
      {
        echo '<tr>';
        algaeTable::writeData($layer->getActionLinks(), False);
        algaeTable::writeData($layer->getHomepageLink($layer->name), False);
        algaeTable::writeData($layer->initial_state);
        algaeTable::writeData('<pre>' . algaeCore::toHtml($layer->styling) . '</pre>', False);
        algaeTable::writeData('<pre>' . algaeCore::toHtml($layer->query_template) . '</pre>', False);
        echo '</tr>';
      }
      algaeTable::end();
    }
  }
  
  /**
   * Add additional fields to the overall details report.
   * {@inheritDoc}
   * @see algaeTblBase::addDerivedFieldsToOverallDetails()
   */
  protected function addDerivedFieldsToOverallDetails()
  // --------------------------------------------------------------------------
  {
    algaeTable::writeTwoColumns('Center latitude', $this->center_lat);
    algaeTable::writeTwoColumns('Center longitude', $this->center_long);
    algaeTable::writeTwoColumns('Zoom level', $this->zoom_level);
  }
  
  /**
   * Report details for the map.
   * {@inheritDoc}
   * @see algaeTblNamedObjectBase::reportDetails()
   */
  protected function reportDetails()
  // --------------------------------------------------------------------------
  {
    //
    // ----- initial tabs setup
    //
    algaeForm::startTabs(array(
      array('#overview_tab', 'Overview'),
      array('#layers_tab', 'Layers')
    ));
    //
    // ----- overview_tab
    //
    echo '<div id="overview_tab">';
    $this->reportOverallDetails();
    echo '</div>';
    //
    // ----- layers_tab
    //
    echo '<div id="layers_tab">';
    $this->reportLayers();
    echo '</div>';
    //
    // ----- end of all tabs div
    //
    algaeForm::endTabs();
  }
  
  /**
   * Read the map layers.
   */
  public function readMapLayers()
  // --------------------------------------------------------------------------
  {
    $ml = new slateMapLayer();
    $sql = $ml->get_sql();
    $sql .= " WHERE $this->table_name.rowid = " . $this->rowid;
    $sql .= " ORDER BY $ml->table_name.name";
    /*
    //
    // ----- connect to db and read layers
    //
    $db = algaeDB::connect();
    if ($db)
    {
      $parms = array();
      $result = pg_query_params($db, $sql, $parms);
      if (! $result)
      {
        algaeDB::errorWithSQL($sql, $parms);
      }
      //
      // ----- loop through the results
      //
      while ($row = pg_fetch_array($result))
      {
        $new_map_layer = new slateMapLayer();
        $new_map_layer->readRowFromDatabase($row);
        $this->layers[] = $new_map_layer;
      }
      algaeDB::close($db, $result);
    }
    */
  }
  
  public function showMap()
  // --------------------------------------------------------------------------
  {
    global $app;
    // algaeForm::startSingleTab($this->name);   
    //
    // ----- start map
    //
    $map = new algaeMap();
    if (($this->zoom_level != null) && ($this->center_lat != null) && ($this->center_long != null))
    {
      //
      // ----- center point and zoom level
      //
      $map->centerLatitude = $this->center_lat;
      $map->centerLongitude = $this->center_long;
      $map->zoom = $this->zoom_level;
    }
    else
    {
      //
      // ----- study area bounds
      //
      $study_area = new slateStudyArea();
      $study_area->readRowFromDatabaseWithProjectRowid($app->getCurrentProjectRowid());
      $study_area->setMapBounds($map);
    }
    //
    //
    //
    $this->readMapLayers();
    if (count($this->layers) > 0)
    {
      $map->startMapFile();
      foreach ($this->layers as $map_layer)
      {
        if ($map_layer->shapefile->rowid > 0)
        {
          $wms_name = strtolower($map_layer->name);
          $wms_name = str_replace(' ', '_', $wms_name);
          $map->addShapefileLayer($map_layer->shapefile->source_filename, 
            $map_layer->shapefile->geometry_type, $map_layer->name, $wms_name, 1, $map_layer->shapefile->srid_fk,
            algaeCore::getBoolean($map_layer->initial_state), $map_layer->filter, $map_layer->styling, strval($map_layer->rowid) . '.html',
            $map_layer->queryable);
          
          // $m->addShapefileLayer($this->source_filename, $this->geometry_type, 'shapefile', $this->name, 1, $this->srid_fk);
        }
        elseif ($map_layer->shapefile->rowid > 0)
        {
          echo 'TODO: Add raster layer support in slateMap.<p />';
        }
      }
      $map->endMapFile();
    }
    //
    // ----- show map
    //
    $map->show();
    // algaeForm::endSingleTab();
  }
  
  
  
}