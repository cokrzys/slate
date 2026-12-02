<?php

/**
  Slate map layer class.
  
  @author    Brian Krzys (cokrzys@gmail.com)
  @copyright 2024 RTSpatial Ltd.
*/

class slateMapLayer extends algaeTblBase
{
  
  public $map;
  public $name;
  public $shapefile;
  public $layer;
  public $initial_state;
  public $filter;
  public $styling;
  public $queryable;
  public $query_template;
  public $description;
  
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
    $this->table_name = 'sp.map_layer';
    $this->homepage = 'map_layer.php';
    $this->editpage = 'edit_map_layer.php';
    $this->map = new slateMap();
    $this->name = null;
    $this->shapefile = new slateShapefile();
    $this->layer = new slateLayer();
    $this->initial_state = 'On';
    $this->filter = null;
    $this->styling = null;
    $this->queryable = true;
    $this->query_template = null;
    $this->description = null;
  }
  
  /**
   * Get list of fields to use in a SQL statement.
   */
  public function getFields()
  // --------------------------------------------------------------------------
  {
    $sql = parent::getFields();
    $sql .= ", $this->table_name.map_rowid_fk, $this->table_name.name,
               $this->table_name.shapefile_rowid_fk, $this->table_name.layer_rowid_fk,
               $this->table_name.initial_state, $this->table_name.filter, $this->table_name.styling,
               $this->table_name.queryable, $this->table_name.query_template,
               $this->table_name.description,
               sp.map.name";
    return $sql;
  }
  
  /**
   * Get table and joins to use in a SQL statement.
   * {@inheritDoc}
   * @see algaeTblBase::getTableAndJoins()
   */
  public function getTableAndJoins()
  // --------------------------------------------------------------------------
  {
    $sql = parent::getTableAndJoins();
    $sql .= " INNER JOIN sp.map ON $this->table_name.map_rowid_fk = sp.map.rowid";
    return $sql;
  }
  
  /**
   * Read a row from the database.
   * @param array $row The array of data from the database.
   */
  public function readRowFromDatabase($row)
  // --------------------------------------------------------------------------
  {
    $cur = parent::readRowFromDatabase($row);
    $this->map->rowid = algaeDB::cleanDataRead($row[$cur++]);
    $this->name = algaeDB::cleanDataRead($row[$cur++]);
    $this->shapefile->rowid = algaeDB::cleanDataRead($row[$cur++]);
    $this->layer->rowid = algaeDB::cleanDataRead($row[$cur++]);
    $this->initial_state = algaeDB::cleanDataRead($row[$cur++]);
    $this->filter = algaeDB::cleanDataRead($row[$cur++]);
    $this->styling = algaeDB::cleanDataRead($row[$cur++]);
    $str = algaeDB::cleanDataRead($row[$cur++]);
    $this->queryable = algaeCore::getBoolean($str);
    $this->query_template = algaeDB::cleanDataRead($row[$cur++]);
    $this->description = algaeDB::cleanDataRead($row[$cur++]);
    $this->map->name = algaeDB::cleanDataRead($row[$cur++]);
    //
    // ----- read details based on map layer type
    //
    if ($this->shapefile->rowid > 0)
    {
      $this->shapefile->readRowFromDatabaseWithRowid($this->shapefile->rowid);
    }
    if ($this->layer->rowid > 0)
    {
      $this->layer->readRowFromDatabaseWithRowid($this->layer->rowid);
    }
    return $cur;
  }
  
  /**
   * Determine if a record is ok to write.
   */
  public function okToWrite($showErrors = True)
  // --------------------------------------------------------------------------
  {
    global $app;
    $num_errors = 0;
    algaeForm::checkRequiredValue($this->name, 'Name', $num_errors, $showErrors);
    //
    // ----- make sure the name doesn't already exist
    //
    if (strlen($this->name) > 0)
    {
      $sql = 'SELECT rowid FROM ' . $this->table_name . ' WHERE name = $1';
      $rowid = algaeDB::getScalarInteger($sql, array($this->name), 0);
      if ( ($rowid > 0) && ($rowid != $this->rowid) )
      {
        $app->errorMessage(algaeCore::toHtml($this->name) . ' already exists.');
        $num_errors++;
      }
    }
    if ($num_errors > 0) return false;
    return true;
  }
  
  /**
   * Get the start of an insert statement to insert a record into $this->table_name.
   * {@inheritDoc}
   * @see algaeTblBase::getInsertStart()
   */
  protected function getInsertStart()
  // --------------------------------------------------------------------------
  {
    return "INSERT INTO $this->table_name (map_rowid_fk, name, initial_state, shapefile_rowid_fk,
            layer_rowid_fk, filter, styling, queryable, query_template, description) VALUES (";
  }
  
  /**
   * Write the query template to a template file.
   */
  public function writeQueryTemplate()
  // --------------------------------------------------------------------------
  {
    global $app;
    if (strlen($this->query_template) > 0)
    {
      if ($this->rowid > 0)
      {
        $filename = $app->settings->sessionMapsFolder . 'templates/' . $this->rowid . '.html';
        if (file_put_contents($filename, $this->query_template) === false)
        {
          $msg = 'Problem writing query template to ' . $filename . '.';
          $app->errorMessage($msg, False, True);
        }
      }
      {
        $msg = 'Map layer rowid not defined in ' . get_class($this) . '.' . __FUNCTION__ . '().';
        $app->errorMessage($msg, False, True);
      }
    }
  }
  
  /**
   * Write record to the database.
   * @return True if success, false on fail.
   */
  public function writeToDatabase()
  // --------------------------------------------------------------------------
  {
    //
    // -----SQL to insert a new record
    //
    $sql = $this->getInsertStart();
    $sql .= algaeDB::getNumericOrNull($this->map->rowid, 0, null);
    $sql .= ", " . algaeDB::getStringOrNull($this->name);
    $sql .= ", " . algaeDB::getStringOrNull($this->initial_state);
    $sql .= ", " . algaeDB::getNumericOrNull($this->shapefile->rowid, 0, null);
    $sql .= ", " . algaeDB::getNumericOrNull($this->layer->rowid, 0, null);
    $sql .= ", " . algaeDB::getStringOrNull($this->filter);
    $sql .= ", " . algaeDB::getStringOrNull($this->styling);
    $sql .= ", " . algaeDB::getStringOrNull(algaeCore::getYesNo($this->queryable));
    $sql .= ", " . algaeDB::getStringOrNull($this->query_template);
    $sql .= ", " . algaeDB::getStringOrNull($this->description);
    $sql .= ")";
    //
    // ----- insert and get the rowid for the new record
    //
    $this->rowid = algaeDB::executeInsert($sql, array());
    if ($this->rowid > 0)
    {
      $this->writeQueryTemplate();
      return True;
    }
    return False;
  }
  
  /**
   * Update the database.
   */
  public function updateDatabase()
  // --------------------------------------------------------------------------
  {
    $sql = "UPDATE $this->table_name SET ";
    $sql .= "name = " . algaeDB::getStringOrNull($this->name);
    $sql .= ", initial_state = " . algaeDB::getStringOrNull($this->initial_state);
    $sql .= ", shapefile_rowid_fk = " . algaeDB::getStringOrNull($this->shapefile->rowid);
    $sql .= ", filter = " . algaeDB::getStringOrNull($this->filter);
    $sql .= ", styling = " . algaeDB::getStringOrNull($this->styling);
    $sql .= ", queryable = " . algaeDB::getStringOrNull(algaeCore::getYesNo($this->queryable));
    $sql .= ", query_template = " . algaeDB::getStringOrNull($this->query_template);
    $sql .= ", description = " . algaeDB::getStringOrNull($this->description);
    $sql .= " WHERE rowid = $1";
    $success = algaeDB::executeQuery($sql, array($this->rowid));
    $this->writeQueryTemplate();
    return $success;
  }
  
  /**
   * Process a form that's been submitted.
   */
  public function processForm()
  // --------------------------------------------------------------------------
  {
    global $app;
    if (isset($_POST['submit']))
    {
      if (algaeForm::validTokens(algaeForm::getDefaultToken($this)))
      {
        if (isset($_POST['rowid']))
        {
          $this->rowid = algaeForm::cleanInput($_POST['rowid']);
        }
        if (isset($_POST['map_rowid_fk']))
        {
          $this->map->rowid = algaeForm::cleanInput($_POST['map_rowid_fk']);
        }
        $this->name = algaeForm::cleanInput($_POST['name']);
        $this->initial_state = algaeForm::cleanInput($_POST['initial_state']);
        $this->shapefile->rowid = algaeForm::cleanInput($_POST['shapefile_rowid_fk']);
        $this->shapefile->readRowFromDatabaseWithRowid($this->shapefile->rowid);
        $this->filter = algaeForm::cleanInput($_POST['filter']);
        $this->styling = algaeForm::cleanInput($_POST['styling']);
        $this->queryable = algaeForm::processCheckbox('queryable', True, isset($_POST['submit']));
        $this->query_template = algaeForm::cleanInput($_POST['query_template']);
        $this->description = algaeForm::cleanInput($_POST['description']);
        if ($this->okToWrite())
        {
          if (isset($_REQUEST['rowid']))
          {
            if ($this->updateDatabase())
            {
              // $this->postUpdate(); handled in updateDatabase()
              if ($this->forwardOnUpdate)
              {
                header("Location: {$this->homepage}?rowid={$this->rowid}&message=" . urlencode($this->name . ' successfully updated.'));
              }
              $app->successMessage($this->name . ' successfully updated.');
              $this->updated = True;
              return True;
            }
            else
            {
              $app->errorMessage('Problem updating ' . $this->name . '.');
            }
          }
          else
          {
            if ($this->writeToDatabase())
            {
              if ($this->forwardOnAdd)
              {
                header("Location: {$this->homepage}?rowid={$this->rowid}&message=" . urlencode($this->name . ' successfully added.'));
              }
              $app->successMessage($this->name . ' successfully added.');
              $this->added = True;
              // $this->init(); TODO: Determine if this is ok, want the rowid id for further processing.
              return True;
            }
            else
            {
              $app->errorMessage('Problem adding ' . $this->name . '.');
            }
          }
        }
      }
    }
    return False;
  }
  
  /**
   * Show layer styling, and query template examples.
   */
  protected function showExamples()
  // --------------------------------------------------------------------------
  {
    $sql = "SELECT m.rowid AS map_rowid_fk, m.name AS map_name, 
              ml.rowid AS map_layer_rowid_fk, ml.name AS map_name, ml.styling, ml.query_template
            FROM sp.map_layer ml
            INNER JOIN sp.map m ON ml.map_rowid_fk = m.rowid
            WHERE ml.styling IS NOT NULL OR ml.query_template IS NOT NULL";
    //
    // ----- read the data
    //
    $data = algaeDB::getArray($sql, array());
    if (count($data) > 0)
    {
      //
      // ----- initial the table
      //
      $tableId = 'examplesTable';
      algaeTable::initTablesorterJavascript($tableId, '[[0,0],[1,0]]');
      algaeTable::start($tableId, 'tablesorter', 'width:100%;');
      //
      // ----- setup associative array with header details
      //
      $header_array = array();
      $header_array[] = array('name'=>'Map', 'width'=>'25%');
      $header_array[] = array('name'=>'Layer', 'width'=>'25%');
      $header_array[] = array('name'=>'Styling', 'width'=>'25%');
      $header_array[] = array('name'=>'Query Template', 'width'=>'25%');
      //
      // ----- write headers
      //
      algaeTable::writeHeaderWithAssociativeArray($header_array);
      //
      // ----- loop through the results
      //
      $m = new slateMap();
      $ml = new slateMapLayer();
      foreach ($data as $row)
      {
        $m->init();
        $ml->init();
        $cur = 0;
        $m->rowid = $row[$cur++];
        $m->name = $row[$cur++];
        $ml->rowid = $row[$cur++];
        $ml->name = $row[$cur++];
        $styling = $row[$cur++];
        $query_template = $row[$cur++];
        echo '<tr>';
        algaeTable::writeData($m->getHomepageLink(), False);
        algaeTable::writeData($ml->getHomepageLink($ml->name), False);
        algaeTable::writeData('<pre>' . algaeCore::toHtml($styling) . '</pre>', False);
        algaeTable::writeData('<pre>' . algaeCore::toHtml($query_template) . '</pre>', False);
        echo '</tr>';
      }
      algaeTable::end();
    }
    else
    {
      echo 'Nothing to report.<p />';
    }
  }
  
  /**
   * Show form to edit a record.
   */
  public function showForm()
  // --------------------------------------------------------------------------
  {
    global $app;
    $f = new algaeForm();
    //
    // ----- get data if editing
    //
    if (isset($_REQUEST['rowid']))
    {
      $this->readRowFromDatabaseWithRowid($_REQUEST['rowid']);
    }
    algaeForm::startTabs(array(
      array('#overview_tab', 'Overview'),
      array('#styling_tab', 'Styling'),
      array('#query_template_tab', 'Query Template'),
      array('#examples_tab', 'Examples')
    ));
    //
    // ----- start the form
    //
    echo '<div id="overview_tab">';
    $f->startForm(algaeForm::getDefaultToken($this));
    if ($this->rowid > 0)
    {
      echo '<input type="hidden" name="rowid" value="', $this->rowid, '" />';
    }
    if (isset($_REQUEST['map_rowid_fk']))
    {
      echo '<input type="hidden" name="map_rowid_fk" value="', $_REQUEST['map_rowid_fk'], '" />';
    }
    //
    // ----- table to keep items aligned
    //
    algaeTable::start('formTable', 'algae_form_table', '');
    algaeTable::writeHeader(array(), False);
    //
    // ----- name
    //
    algaeTable::writeTwoColumns('Name', algaeForm::inputText('name', $this->name, 50, algaeForm::REQUIRED), False);
    algaeTable::writeTwoColumns('Initial State', algaeForm::selectWithArray('initial_state', $this->initial_state, array('Off', 'On')), False);
    algaeTable::writeTwoColumns('Queryable', algaeForm::checkbox('queryable', 'queryable', array(), $this->queryable), False);
    algaeTable::writeTwoColumns('Shapefile', $app->promptForShapefile('shapefile_rowid_fk', $this->shapefile->name), False);
    // algaeTable::writeTwoColumns('Filter', algaeForm::inputText('filter', algaeCore::toHtml($this->filter), 100), False);
    
    algaeTable::writeTwoColumns('Filter', algaeForm::inputTextWithSelection('filter',
      algaeCore::toHtml($this->filter), 'SELECT DISTINCT filter FROM ' . $this->table_name, 100), False);
    
    //
    // ----- description
    //
    algaeTable::writeTwoColumns('Description', '', False);
    echo '<tr><td colspan="2">';
    echo '<textarea name="description" cols="83" rows="10">', algaeCore::toHtml($this->description), '</textarea><p />';
    echo '</td></tr>';
    algaeTable::end();
    echo '<p />';
    $f->submitButton('Save', False);
    echo '</div>';
    //
    // ----- styling_tab
    //
    echo '<div id="styling_tab">';
    echo '<div id="code_tab" style="margin-top:10px;">';
    echo '<textarea name="styling" id="styling" class="fullwidth" cols="110" rows="10">', algaeCore::toHtml($this->styling), '</textarea><p />';
    algaeCore::addJavaScript("algaefw.makeTextareaCodeMirror('styling', 'text/x-sh', 500);");
    echo '</div>';
    echo '</div>';
    //
    // ----- query_template_tab
    //
    echo '<div id="query_template_tab">';
    echo '<div id="query_template_code_tab" style="margin-top:10px;">';
    echo '<textarea name="query_template" id="query_template" class="fullwidth" cols="110" rows="10">', algaeCore::toHtml($this->query_template), '</textarea><p />';
    algaeCore::addJavaScript("algaefw.makeTextareaCodeMirror('query_template', 'text/x-sh', 500);");
    echo '</div>';
    echo '</div>';
    //
    // ----- examples_tab
    //
    echo '<div id="examples_tab">';
    $this->showExamples();
    echo '</div>';
    //
    // ----- end tabs
    //
    algaeForm::endTabs('tabs');
    echo '</form>';
    echo '<p />';
    echo '<p /><br />';
  }
  
  /**
   * Report the overall details.
   */
  protected function reportOverallDetails()
  // --------------------------------------------------------------------------
  {
    echo $this->getActionLinks(), '<p />';
    algaeTable::start($this->itemName . 'DetailsTable', 'algae_table', 'width:85%');
    algaeTable::writeHeader(array(), False);
    algaeTable::writeTwoColumns('Name', '<b>' . $this->name . '</b>', False);
    algaeTable::writeTwoColumns('Initial State', $this->initial_state);
    algaeTable::writeTwoColumns('Map', $this->map->getHomepageLink($this->map->name), False);
    algaeTable::writeTwoColumns('Shapefile', $this->shapefile->getHomepageLink($this->shapefile->name), False);
    algaeTable::writeTwoColumns('Filter', $this->filter);
    algaeTable::writeTwoColumns('Raster', $this->layer->getHomepageLink($this->layer->filename), False);
    algaeTable::writeTwoColumns('Description', nl2br(algaeCore::getStringWithLinks($this->description)), False);
    algaeTable::writeTwoColumns('Added', $this->timestamp_loaded_utc);
    algaeTable::writeTwoColumns('Modified', $this->timestamp_modified_utc);
    algaeTable::writeTwoColumns('Rowid', $this->rowid);
    algaeTable::end();
  }
  
  /**
   * Report details for a layer.
   */
  public function reportDetails()
  // --------------------------------------------------------------------------
  {
    algaeForm::startTabs(array(
      array('#overview_tab', 'Overview'),
      array('#styling_tab', 'Styling'),
      array('#query_template_tab', 'Query Template')
    ));
    //
    // ----- overall details
    //
    echo '<div id="overview_tab">';
    $this->reportOverallDetails();
    echo '</div>';
    //
    // ----- styling_tab
    //
    echo '<div id="styling_tab">';
    echo '<code><pre>';
    echo $this->styling;
    echo '</pre></code>';
    echo '</div>';
    //
    // ----- query_template_tab
    //
    echo '<div id="query_template_tab">';
    echo '<code><pre>';
    echo algaeCore::toHtml($this->query_template);
    echo '</pre></code>';
    echo '</div>';
    //
    // ----- end tabs
    //
    algaeForm::endTabs('tabs');
  }

}