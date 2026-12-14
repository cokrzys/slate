<?php

/**

  slate | A GeoProcess and support for the sp.geoprocess table.

  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/slate
 
*/

class slateGeoProcess extends algaeTblBase
{
  
  CONST SYSTEM_LEVEL_SEQUENCE_START = 10000;
  
  public $project;
  public $process;
  public $name;
  public $mainTabName;
  public $php_class;
  public $command;
  public $parameters;
  public $batch_parameters;
  public $description;
  public $num_dependencies;
  public $data_type;
  public $set_vars_script;
  public $select_geoprocess_page;
  public $available_geoprocesses;
  public $data_group;
  public $data_distribution;
  public $units;
  public $num_decimals;
  public $showBatchParametersTab;
  public $showAddLink;
  public $sequence;
  public $record_status;
  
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
    global $app;
    parent::init();
    $this->itemName = 'GeoProcess';
    $this->itemNamePlural = 'GeoProcesses';
    $this->table_name = 'sp.geoprocess';
    $this->mainTabName = 'TODO: Set mainTabName in derived class.';
    $this->homepage = 'geoprocess.php';
    $this->editpage = 'edit_geoprocess.php';
    $this->deletepage = 'delete_geoprocess.php';
    $this->select_geoprocess_page = 'select_geoprocess.php';
    $this->browsepage = 'browse_geoprocesses.php';
    $this->canCopy = True;
    $this->showBatchParametersTab = False;
    $this->showAddLink = True;
    $this->project = new slateProject();
    $this->record_status = new algaeTblRecordStatus();
    $this->process = new algaeTblCoreProcess();
    $this->data_type = new refDataType();
    $this->data_group = new refDataGroup();
    $this->data_distribution = new refDataDistribution();
    $this->units = new refUnits();
    $this->data_type->name = 'Float32';
    $this->name = '';
    $this->php_class = get_class($this);
    $this->command = '';
    $this->parameters = '';
    $this->description = '';
    $this->batch_parameters = '';
    $this->num_dependencies = 0;
    $this->num_decimals = 2;
    $this->sequence = 100;
    $this->set_vars_script = $app->getScriptsPath('set_common_vars.sh');
    $this->available_geoprocesses = array();
    // $this->available_geoprocesses[] = array('Categorical Layer', 'edit_categorical.php');
    $this->available_geoprocesses[] = array('Categorical from Shapefile', 'edit_categorical_from_shapefile.php');
    $this->available_geoprocesses[] = array('Create Mask', 'edit_mask.php');
    $this->available_geoprocesses[] = array('Create Signatures', 'edit_create_signatures.php');
    $this->available_geoprocesses[] = array('Import Raster', 'edit_import_raster.php');
    // $this->available_geoprocesses[] = array('Overlay Raster', 'edit_overlay.php');
    $this->available_geoprocesses[] = array('Proximity from PostGIS', 'edit_proximity_from_postgis.php');
    $this->available_geoprocesses[] = array('Proximity from Raster', 'edit_proximity_from_raster.php');
    $this->available_geoprocesses[] = array('Proximity from Shapefile', 'edit_proximity_from_vector.php');
    $this->available_geoprocesses[] = array('Quantify Relationships', 'edit_quantify_relationships.php');
    // $this->available_geoprocesses[] = array('Re-Project Shapefile', 'edit_reproject_shapefile.php');
    // $this->available_geoprocesses[] = array('Similarity Model', 'edit_similarity_model.php');
    // $this->available_geoprocesses[] = array('Subset Shapefile', 'edit_subset_shapefile.php');
    foreach ($app->config->geoprocesses_json as $item)
    {
      $this->available_geoprocesses[] = array($item->name, 'edit_generic_geoprocess.php');
    }
    sort($this->available_geoprocesses);
  }
    
  /**
   * 
   * @return NULL|string
   */
  public function getDirectory($resolution_folder = null)
  # ---------------------------------------------------------------------------
  {
    global $app;
    if ($resolution_folder == null)
    {
      $resolution_folder = $app->getResolutionFolder();
    }
    return $this->project->getItemDirectory($resolution_folder, $app->config->geoprocesses_folder, $this->rowid);
  }
  
  public function isCategorical()
  // --------------------------------------------------------------------------
  {
    return $this->data_distribution->isCategorical();
  }
  
  /**
   * Decode parameters stored in $this->parameters.  Implemented in a derived
   * class if needed.
   */
  protected function decodeParameters()
  // --------------------------------------------------------------------------
  {
  }
  
  public function getRunLink($addMenuSeparator = True, $label = 'Run', $extra_parameters = '', $openInNewTab = False)
  // --------------------------------------------------------------------------
  {
    global $app;
    $html = '';
    if ($addMenuSeparator) { $html .= $app->config->menu_separator; }
    $html .= $app->getPageLink('run_geoprocess.php?rowid=' . $this->rowid . $extra_parameters, 
      $label, algaeAccess::ROLE_WRITE, $app->config->app_name, '', $openInNewTab);
    return $html;
  }
  
  /**
   * Get links to act on the item.
   * @return string  HTML string with the links.
   */
  public function getActionLinks($openInNewTab = False, $includeDelete = True)
  // --------------------------------------------------------------------------
  {
    $html = parent::getActionLinks($openInNewTab, $includeDelete);
    $html .= $this->getRunLink();
    return $html;
  }
  
  /**
   * Update the process rowid.
   * @return boolean
   */
  protected function updateProcessRowid()
  // --------------------------------------------------------------------------
  {
    if ( ($this->process->rowid > 0) && ($this->rowid > 0) )
    {
      $sql = "UPDATE $this->table_name SET process_rowid_fk = $1 WHERE rowid = $2";
      return algaeDB::executeQuery($sql, array($this->process->rowid, $this->rowid));
    }
    return False;
  }
  
  /**
   * Report overall details for the object.
   */
  protected function reportOverallDetails()
  // --------------------------------------------------------------------------
  {
    global $app;
    echo $this->getActionLinks(False), '<p />';
    algaeTable::start('geoprocessDetailsTable', 'algae_table', 'width:60%');
    algaeTable::writeHeader(array(), False);
    algaeTable::writeTwoColumns('Name', '<b>' . $this->name . '</b>', False);
    algaeTable::writeTwoColumns('Data Group', algaeCore::getColorBlock($this->data_group->html_color, True, $this->data_group->name), False);
    algaeTable::writeTwoColumns('Data Distribution', algaeCore::getColorBlock($this->data_distribution->html_color, True, $this->data_distribution->name), False);
    algaeTable::writeTwoColumns('Data Type', $this->data_type->name);
    
    $units = '-';
    if ( ($this->units->name != null) && (strlen($this->units->name) > 0) )
    {
      $units = $this->units->name . ' (' . $this->units->abbreviation . ')';
    }
    algaeTable::writeTwoColumns('Units', $units, False);
    $decStr = strval($this->num_decimals);
    if (strlen($decStr) == 0) { $decStr = '0'; }
    algaeTable::writeTwoColumns('Num Decimals', $decStr, False);
    algaeTable::writeTwoColumns('Command', $this->command, False);
    algaeTable::writeTwoColumns('Project', $this->project->getHomepageLink(), False);
    algaeTable::writeTwoColumns('Status', $this->process->getStatusMessage(), False);
    algaeTable::writeTwoColumns('Process', $this->process->getHomepageLink(
      'Process ' . strval($this->process->rowid)), False);
    algaeTable::writeTwoColumns('Process Homepage', $this->process->homepage, False);
    algaeTable::writeTwoColumns('Sequence', $this->sequence, False);
    // algaeTable::writeTwoColumns('Results', $this->process->getResultsLink(), False);
    // algaeTable::writeTwoColumns('Parameters', $this->parameters);
    algaeTable::writeTwoColumns('Folder', $this->getDirectory());
    algaeTable::writeTwoColumns('Notes', $this->description);
    algaeTable::writeTwoColumns('PHP Class', $this->php_class, False);
    $this->record_status->writeAsTwoColumns();
    algaeTable::writeTwoColumns('Created', $this->timestamp_loaded_utc);
    algaeTable::writeTwoColumns('Modified', $this->timestamp_modified_utc);
    algaeTable::writeTwoColumns('Rowid', $this->rowid);
    algaeTable::end();
  }
  
  /**
   * Report details for the object.
   * {@inheritDoc}
   * @see algaeTblBase::reportDetails()
   */
  public function reportDetails()
  // --------------------------------------------------------------------------
  {
    //
    // ----- read process details if they exist
    //
    /*
    if ($this->process->rowid > 0)
    {
      $this->process->read_row_from_database_with_rowid($this->process->rowid);
    }
    */
    //
    // ----- initial tabs setup
    //
    algaeForm::startTabs(array(
      array('#overview_tab', 'Overview'),
      array('#parameters_tab', 'Parameters'),
      array('#log_tab', 'Log'),
      array('#files_tab', 'Files')
    ));
    //
    // ----- overview_tab
    //
    echo '<div id="overview_tab">';
    $this->reportOverallDetails();
    echo '</div>';
    //
    // ----- parameters_tab
    //
    echo '<div id="parameters_tab">';
    $parms_file = algaeCore::getFullPath($this->getDirectory(), 'parameters.json');
    if (file_exists($parms_file))
    {
      algaeFile::showTextFile($parms_file);
    }
    echo '</div>';
    //
    // ----- log tab
    //
    echo '<div id="log_tab">';
    if (file_exists($this->process->logfile))
    {
      algaeFile::showTextFile($this->process->logfile);
    }
    else
    {
      echo 'Process has not been run.<p />';
    }
    echo '</div>';
    //
    // ----- files_tab
    //
    echo '<div id="files_tab">';
    slateFolder::reportFiles($this->getDirectory());
    echo '</div>';
    //
    // ----- end of all tabs div
    //
    algaeForm::endTabs();
  }
  
  /**
   * Report a table of records.
   * {@inheritDoc}
   * @see algaeTblBase::reportRecords()
   */
  public function reportRecords($tableId = 'slateGeoProcessingTable', $whereClause = '', $maxRecords = 10000)
  // --------------------------------------------------------------------------
  {
    global $app;
    $add_link = $app->getPageLink($this->select_geoprocess_page,
      'Add a GeoProcess', algaeAccess::ROLE_WRITE, $app->config->app_name, '') . '<p />';
    $sql = $this->get_sql(True);
    $sql .= $whereClause;
    if ($this->showAddLink) { echo $add_link; }
    //
    // ----- run the query
    //
    $data = algaeDB::getArray($sql, array());
    if (count($data) > 0)
    {
      //
      // ----- initial the table
      //
      $tableId = $this->getDefaultRecordsTableId($tableId);
      algaeTable::initTablesorterJavascript($tableId, '[[2,0],[3,0]]');
      algaeTable::start($tableId, 'tablesorter', 'width:100%;');
      //
      // ----- table header
      //
      $header_array = array(
        array('Action', '10%'),
        array('Rowid', '8%'),
        array('Sequence', '8%'),
        array('Name', '20%'),
        array('Data Group', '12%'),
        array('Data Distribution', '10%'),
        array('Data Type', '10%'),
        array('Notes', '12%')
        // array('Status', '10%'),
      );
      algaeTable::writeHeader($header_array, True);
      //
      // ----- loop through the results
      //
      $p = new slateGeoProcess();
      foreach ($data as $row)
      {
        $p->init();
        $p->showBrowsePageLink = False;
        $p->read_row_from_database_with_rowid($row[0]);
        echo '<tr>';
        algaeTable::writeData($p->getActionLinks(False, False), False);
        algaeTable::writeData($p->rowid, False);
        algaeTable::writeData($p->sequence, False);
        algaeTable::writeData($p->getHomepageLink(), False);
        algaeTable::writeData(algaeCore::getColorBlock($p->data_group->html_color, True, $p->data_group->name), False);
        algaeTable::writeData($p->data_distribution->name);
        algaeTable::writeData($p->data_type->name);
        algaeTable::writeData(algaeCore::getStringWithLinks($p->description), False);
        // algaeTable::writeData($p->process->getStatusMessage(), False);
        echo '</tr>';
      }
      algaeTable::end();
    }
  }
  
  /**
   * Report records for the current project.
   */
  public function reportRecordsForCurrentProject($showAddLink = True, $type = algaeTblRecordStatus::ACTIVE)
  // --------------------------------------------------------------------------
  {
    global $app;
    $this->project->rowid = $app->getCurrentProjectRowid();
    if ($this->project->rowid > 0)
    {
      $savedShowLink = $this->showAddLink;
      $this->showAddLink = $showAddLink;
      $where = ' WHERE project_rowid_fk = ' . $this->project->rowid;
      $where .= " AND " . algaeTblRecordStatus::getFilter($type);
      $this->reportRecords('slateGeoProcessingTable', $where);
      $this->showAddLink = $savedShowLink;
    }
  }
  
  /**
   * Report InActive geoprocesses for the current project.
   * @param string $title Tab title
   */
  public static function reportInActiveForCurrentProject($title)
  // --------------------------------------------------------------------------
  {
    algaeForm::startSingleTab($title);
    $p = new slateGeoprocess();
    $p->reportRecordsForCurrentProject(False, algaeTblRecordStatus::INACTIVE);
    algaeform::endSingleTab();
  }
  
  /**
   * Get the number of processing steps in a project.
   * @param integer $project_rowid_fk The project rowid.
   * @return integer The number of steps.
   */
  public function getNumStepsForProject($project_rowid_fk)
  // --------------------------------------------------------------------------
  {
    $sql = "SELECT COUNT(ps.rowid)
            FROM $this->table_name ps
            INNER JOIN sp.study_area sa ON ps.study_area_rowid_fk = sa.rowid
            WHERE sa.project_rowid_fk = $1";
    return algaeDB::getScalarInteger($sql, array($project_rowid_fk), 0);
  }
  
  /**
   * Report the processing steps for a project.
   * @param integer $project_rowid_fk The project rowid.
   */
  public function reportForProject($project_rowid_fk)
  // --------------------------------------------------------------------------
  {
    if ( ($this->getNumStepsForProject($project_rowid_fk) > 0) && 
       ($this->study_area->readRowFromDatabaseWithProjectRowid($project_rowid_fk)) )
    {
      $this->reportRecords('slateGeoProcessingTable', ' WHERE sp.project.rowid = ' . $project_rowid_fk);
    }
    else
    {
      echo 'TODO: Upload a shapefile and setup the study area.<p />';
      # $s = new slateShapefile();
      # echo '<a href="', $s->selectpage, '?project_rowid_fk=', $project_rowid_fk, '">Upload a Shapefile</a> and setup the Study Area before adding Processing.<p />';
    }
  }
  
  /**
   * Build a parameters filename.
   */
  protected function buildParametersFilename()
  // --------------------------------------------------------------------------
  {
    if (strlen($this->process->logfile_root) > 0)
    {
      return $this->process->logfile_root . date('Ymd_Hms') . '_' . $this->process->application . '.json';
    }
    else
    {
      global $app;
      $app->errorMessage('Root not defined in ' . get_class($this) . '::' . __FUNCTION__ . '().');
    }
  }
  
  /**
   * Check before running, typically handled in the derived class.
   * @return boolean True or False.
   */
  protected function okToRun()
  // --------------------------------------------------------------------------
  {
    return True;
  }
  
  protected function runBatchProcess($parent_geoprocess)
  // --------------------------------------------------------------------------
  {
    
  }
  
  protected function addURLParameters()
  // --------------------------------------------------------------------------
  {
    $parameters = '';
    $parameters_to_check = array('place_rowid_fk');
    foreach ($parameters_to_check as $ptc)
    {
      if (isset($_REQUEST[$ptc]))
      {
        $parameters .= ' --' . $ptc . ' ' . $_REQUEST[$ptc];
      }
    }
    return $parameters;
  }
  
  /**
   * Run the process.
   */
  public function run()
  // --------------------------------------------------------------------------
  {
    global $app;
    if ($this->okToRun())
    {
      echo 'Running ', $this->name, '.<p />';
      $this->process = new algaeTblCoreProcess();
      $this->process->application = pathinfo($this->command, PATHINFO_FILENAME);
      $this->process->logfile_root = $this->getDirectory();
      $this->process->starting_url = 'run_geoprocess.php?rowid=' . $this->rowid;
      $this->process->result_url = $this->homepage . '?rowid=' . $this->rowid;
      $this->process->parmsfile = algaeCore::getFullPath($this->getDirectory(), 'parameters.json');
      if ($this->process->createProcess())
      {
        $this->updateProcessRowid();
        //
        //
        //
        if (strlen($this->batch_parameters) > 0)
        {
          $gp = new $this->php_class();
          $gp->runBatchProcess($this);
        }
        else
        {
          echo $this->process->checkStatusButton();
          
          $command = $app->getPythonAppsPath('rungeoprocesses.py') . 
            ' --geoprocess_rowid_fk ' . strval($this->rowid) . 
            ' --process_rowid_fk ' . strval($this->process->rowid) . 
            ' --resolution_rowid_fk ' . strval($app->getResolutionParameter(slateApp::RESOLUTION_ROWID));
          
          // $command .= $this->addURLParameters();
          
          $this->process->startInBackground($command, 'show_progress.php');
        }
      }
    }
  }
  
  protected function initFromParameters()
  // --------------------------------------------------------------------------
  {
  }
  
  /**
   * Read parameters with a geoprocess rowid on the URL.
   */
  public function readFromURLWithRowid()
  // --------------------------------------------------------------------------
  {
    global $app;
    $urlVar = 'rowid';
    if (isset($_REQUEST[$urlVar]))
    {
      $this->rowid = algaeForm::cleanInput($_REQUEST[$urlVar]);
      if ($this->rowid > 0)
      {
        $this->read_row_from_database_with_rowid($this->rowid);
        $this->initFromParameters();
        if (strlen($this->command) > 0)
        {
          $this->project->read_row_from_database_with_rowid($this->project->rowid);
          return True;
        }
        else
        {
          $app->errorMessage('Problem reading the details for rowid ' . $this->rowid . ' from ' . $this->table_name . '.');
        }
      }
      else
      {
        $app->errorMessage($urlVar . ' specified on the URL is not > 0.');
      }
    }
    else
    {
      $app->errorMessage($urlVar . ' not specified on the URL.');
    }
    return False;
  }
  
  /**
   * Delete the geoprocess.
   * {@inheritDoc}
   * @see algaeTblBase::delete()
   */
  public function delete()
  // --------------------------------------------------------------------------
  {
    global $app;
    //
    // ----- delete files and folders
    //
    algaeFile::deleteDirectory($this->getDirectory());
    //
    // ----- delete the geoprocess
    //
    $rowid = $this->rowid;
    algaeDB::executeQuery('CALL slate_delete_geoprocess($1)', array($rowid));
    $num_rows = algaeDB::getScalarInteger("SELECT COUNT(*) FROM $this->table_name WHERE rowid = $1", array($rowid), 0);
    if ($num_rows == 0)
    {
      $app->successMessage('GeoProcess ' . $this->name . ' deleted from ' . $this->table_name . '.');
      echo 'Goto the ', $app->getPageLink($this->browsepage, 'GeoProcesses', algaeAccess::ROLE_READ, $app->config->app_name, ''), ' page.<p />';
      $this->deleted = True;
    }
    else 
    {
      algaeApp::errorMessage('GeoProcess not deleted.');
    }
  }
  
  /**
   * Process a form to select a new geoprocess.
   */
  public function processSelectForm()
  // --------------------------------------------------------------------------
  {
    if (isset($_POST['submit']))
    {
      if (algaeForm::validTokens(algaeForm::getDefaultToken($this)))
      {
        $geoprocess = algaeForm::cleanInput($_POST['geoprocess']);
        //
        //
        //
        if (strlen($geoprocess) > 0)
        {
          foreach ($this->available_geoprocesses as $gp)
          {
            if ($gp[0] == $geoprocess)
            {
              header("Location: " . $gp[1] . '?process=' . urlencode($gp[0]));
            }
          }
        }
      }
    }
    return False;
  }
  
  /**
   * Show form to select a geoprocess.
   */
  public function showSelectForm()
  // --------------------------------------------------------------------------
  {
    global $app;
    //
    // ----- initial tabs setup
    //
    algaeForm::startTabs(array(
      array('#geoprocess_tab', 'Geoprocess')
    ));
    echo '<div id="geoprocess_tab">';
    $this->project->rowid = $app->getCurrentProjectRowid();
    if ($this->project->rowid > 0)
    {
      $this->project->read_row_from_database_with_rowid($this->project->rowid);
      $f = new algaeForm();
      echo 'Add a GeoProcess to ', $this->project->getHomepageLink(), '.</p>';
      //
      // ----- start the form
      //
      $f->startForm(algaeForm::getDefaultToken($this));
      // TODO: Hidden input no longer needed?
      // echo 'DEBUG: ', $this->study_area->rowid, '<p />';
      // echo '<input type="hidden" name="study_area_rowid_fk" value="', $this->study_area->rowid, '" />';
      echo algaeForm::selectWithArray('geoprocess', '', 
        array_column($this->available_geoprocesses, 0), algaeForm::REQUIRED, 500);
      //
      // ----- end form
      //
      echo '<p />';
      $f->endForm('Add', False);
      echo '<p /><br />';
    }
    echo '</div>';
    algaeForm::endTabs();
  }
  
  /**
   * Show what's being deleted.
   * {@inheritDoc}
   * @see algaeTblBase::showWhatsBeingDeleted()
   */
  public function showWhatsBeingDeleted()
  // --------------------------------------------------------------------------
  {
    echo 'GeoProcess ', $this->getHomepageLink(), ' and records from all linked tables.<p />';
    /*
    $num_layers = algaeDB::getScalarInteger("SELECT COUNT(rowid) FROM sp.layer WHERE geoprocess_rowid_fk = $1", array($this->rowid), 0);
    if ($num_layers > 0)
    {
      echo $num_layers, ' layer(s)<p />';
    }
    //
    //
    //
    $sql = "SELECT s.rowid
            FROM sp.signature s
            INNER JOIN sp.layer l ON s.layer_rowid_fk = l.rowid
            WHERE l.geoprocess_rowid_fk = $1";
    $count_sql = "SELECT COUNT(*) FROM (" . $sql . ") t";
    $num_signatures = algaeDB::getScalarInteger($count_sql, array($this->rowid), 0);
    if ($num_signatures > 0)
    {
      echo $num_signatures, ' signature(s)<p />';
    }
    */
    //
    // ----- geoprocess folder
    //
    echo 'The folder ', $this->getDirectory() . ' and all files and sub-directories.<p />';
  }
  
  /**
   * Show form to edit a record.
   */
  protected function showMainTabForm($id, $form)
  // --------------------------------------------------------------------------
  {
    global $app;
    echo '<div id="', $id, '">';
    $this->project->rowid = $app->getCurrentProjectRowid();
    if ($this->project->rowid > 0)
    {
      $this->project->read_row_from_database_with_rowid($this->project->rowid);
      //
      // ----- get data if editing
      //
      /*
      if (isset($_REQUEST['rowid']))
      {
        echo 'DEBUG A2<p />';
        $this->debug = True;
        $this->read_row_from_database_with_rowid($_REQUEST['rowid']);
      }
      echo 'DEBUG B<p />';
      */
      //
      // ----- 
      //
      // $form->startForm(algaeForm::getDefaultToken($this)); # now done in the caller
      echo '<input type="hidden" name="project_rowid_fk" value="', $this->project->rowid, '" />';
      if ($this->rowid > 0)
      {
        echo '<input type="hidden" name="rowid" value="', $this->rowid, '" />';
      }
      //
      // ----- table to keep items aligned
      //
      algaeTable::start('formTable', 'algae_form_table', '');
      algaeTable::writeHeader(array(), False);
      //
      // ----- name
      //
      algaeTable::writeTwoColumns('Name', algaeForm::inputText('name', $this->name, 100, algaeForm::REQUIRED), False);
      //
      // ----- data group and type
      //
      algaeTable::writeTwoColumns('Data Group', 
        algaeForm::selectWithTableAndFieldWithRowid($this->data_group->table_name, 'name', 
          $this->get_control_id('data_group_rowid_fk'), $this->data_group->name, True, [], null, True), False);
      algaeTable::writeTwoColumns('Data Distribution',
        algaeForm::selectWithTableAndFieldWithRowid($this->data_distribution->table_name, 'name', 
          $this->get_control_id('data_distribution_rowid_fk'), $this->data_distribution->name, True, [], null, True), False);
      algaeTable::writeTwoColumns('Data Type',
        algaeForm::selectWithTableAndFieldWithRowid($this->data_type->table_name, 'name', 
          $this->get_control_id('data_type_rowid_fk'), $this->data_type->name, True, [], null, True), False);
      //
      //
      //
      algaeTable::writeTwoColumns('Units',
        algaeForm::selectWithTableAndFieldWithRowid($this->units->table_name, 'name', 
          $this->get_control_id('units_rowid_fk'), $this->units->name, False), False);
      algaeTable::writeTwoColumns('Num Decimals', algaeForm::inputText('num_decimals', $this->num_decimals, 10), False);
      algaeTable::writeTwoColumns('Sequence', algaeForm::inputText('sequence', $this->sequence, 10), False);
      //
      // ----- derived class fields
      //
      $this->addDerivedFieldsToForm();
      //
      // ----- description
      //
      algaeTable::writeTwoColumns('Notes', '', False);
      echo '<tr><td colspan="2">';
      echo '<textarea name="description" cols="83" rows="7">', algaeCore::toHtml($this->description), '</textarea><p />';
      echo '</td></tr>';
      //
      // ----- record status
      //
      algaeTable::writeTwoColumns('Status', $this->record_status->getControl($this), False);
      algaeTable::end();
      //
      // ----- save button
      //
      echo '<p />';
      $form->submitButton('Save', False);
    }
    echo '</div>';
  }
  
  protected function showSQLTab($id, $form)
  // --------------------------------------------------------------------------
  {
    echo '<div id="', $id, '">';
    echo '<textarea name="sql" id="sql" class="fullwidth" cols="110" rows="18">', algaeCore::toHtml($this->sql), '</textarea><p />';
    algaeCore::addJavaScript("algaefw.makeTextareaCodeMirror('sql', 'sql', 500);");
    echo '</div>';
  }
  
  /**
   * Show batch parameters tab.
   */
  protected function showBatchParametersTab($id)
  // --------------------------------------------------------------------------
  {
    echo '<div id="', $id, '">';
    echo '<textarea name="batch_parameters" id="batch_parameters" class="fullwidth" cols="110" rows="18">', algaeCore::toHtml($this->batch_parameters), '</textarea><p />';
    algaeCore::addJavaScript("algaefw.makeTextareaCodeMirror('batch_parameters', 'javascript', 500);");
    echo '</div>';
  }
  
  /**
   * Show existing records tab.
   */
  protected function showExistingRecordsTab($id)
  // --------------------------------------------------------------------------
  {
    echo '<div id="', $id, '">';
    $this->reportRecordsForCurrentProject(False);
    echo '</div>';
  }
  
  public function showForm()
  // --------------------------------------------------------------------------
  {
    $f = new algaeForm();
    $mainTabId = 'main_tab';
    $batchParametersId = 'batch_parameters_tab';
    $existingRecordsId = 'existing_records_tab';
    $sqlTabId = 'sql_tab';
    
    if (isset($_REQUEST['rowid']))
    {
      $this->read_row_from_database_with_rowid($_REQUEST['rowid']);
      $this->decodeParameters();
      if ( (isset($_REQUEST['copy'])) && ($_REQUEST['copy'] == 'True') )
      {
        $this->rowid = null;
        $this->name .= ' (copy)';
      }
    }
    
    // $this->decodeParameters();
    //
    // ----- setup tabs
    //
    $tabs_array = array(array('#' . $mainTabId, $this->mainTabName));
    
    if (property_exists($this, 'sql'))
    {
      $tabs_array[] = array('#' . $sqlTabId, 'SQL');
    }
    if ($this->showBatchParametersTab)
    {
      $tabs_array[] = array('#' . $batchParametersId, 'Batch Parameters');
    }
    $tabs_array[] = array('#' . $existingRecordsId, 'Existing GeoProcesses');
    
    $f->startForm(algaeForm::getDefaultToken($this));
    
    algaeForm::startTabs($tabs_array);
    
    //
    //
    //
    $this->showMainTabForm($mainTabId, $f);
    if (property_exists($this, 'sql'))
    {
      $this->showSQLTab($sqlTabId, $f);
    }
    if ($this->showBatchParametersTab)
    {
      $this->showBatchParametersTab($batchParametersId);
    }
    $this->showExistingRecordsTab($existingRecordsId);
    //
    // ----- end tabs
    //
    algaeForm::endTabs();
    //
    // ----- end form
    //
    echo '</form>';
    echo '<p />';
    echo '<p /><br />';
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
        parent::post_control_data();
        
        $this->project->rowid = algaeForm::cleanInput($_POST['project_rowid_fk']);
        $this->project->read_row_from_database_with_rowid($this->project->rowid);
        
        /**
        if (isset($_POST['rowid']))
        {
          $this->rowid = algaeForm::cleanInput($_POST['rowid']);
        }
        $this->project->rowid = algaeForm::cleanInput($_POST['project_rowid_fk']);
        $this->project->read_row_from_database_with_rowid($this->project->rowid);
        $this->name = algaeForm::cleanInput($_POST['name']);
        $this->data_group->name = algaeForm::cleanInput($_POST['data_group']);
        $this->data_distribution->name = algaeForm::cleanInput($_POST['data_distribution']);
        $this->data_type->name = algaeForm::cleanInput($_POST['data_type']);
        $this->units->name = algaeForm::cleanInput($_POST['units']);
        $this->num_decimals = algaeForm::cleanInput($_POST['num_decimals']);
        if (strlen($this->num_decimals) == 0)
        {
          $this->num_decimals = 0;
        }
        $this->sequence = algaeForm::cleanInput($_POST['sequence']);
        $this->description = algaeForm::cleanInput($_POST['description']);
        if (isset($_POST['batch_parameters']))
        {
          $this->batch_parameters = algaeForm::cleanInput($_POST['batch_parameters']);
        }
        */
        $this->processDerivedVariables();
        //
        // ----- 
        //
        if ( (isset($_REQUEST['rowid'])) && (! isset($_REQUEST['copy'])) )
        {
          # $this->debug = true;
          if ($this->ok_to_update())
          {
            if ($this->update())
            {
              header("Location: {$this->homepage}?rowid=" . strval($this->rowid) . "&message=" . urlencode('GeoProcess ' . $this->name . ' updated.'));
            }
            else
            {
              $app->errorMessage('Problem updating the GeoProcess.');
            }
          }
        }
        else
        {
          if ($this->ok_to_insert())
          {
            if ($this->insert())
            {
              header("Location: {$this->homepage}?rowid=" . strval($this->rowid) . "&message=" . urlencode('GeoProcess ' . $this->name . ' added.'));
            }
            else
            {
              $app->errorMessage('Problem adding the GeoProcess.');
            }
          }
        }
      }
    }
    $this->showForm();
    return False;
  }
  
  /**
   * Get a layer file associated with the geoprocess.
   * @param integer $resolution Resolution, default project resolution if not specified.
   * @return string Fully qualified filename or null.
   */
  public function getLayerFilename($resolution)
  // --------------------------------------------------------------------------
  {
    global $app;
    if ($this->rowid > 0)
    {
      $this->readRowFromDatabaseWithRowid($this->rowid);
      if ($resolution == null)
      {
        $resolution = $app->getResolution();
        $sql = "SELECT l.filename
                FROM sp.layer l
                WHERE l.geoprocess_rowid_fk = $1 AND l.resolution = $2";
        $filename = algaedB::getScalarString($sql, array($this->rowid, $resolution));
        if (strlen($filename) > 0)
        {
          return $this->getDirectory() . $filename;
        }
      }
      
    }
    return null;
  }
  
  /**
   * Get SQL that selects all InActive geoprocess rowids for a project.
   * @param integer $project_rowid_fk Project rowid.
   * @return string Complete SQL query with the rowids to exclude.
   */
  public static function getInActiveSQL($project_rowid_fk)
  // --------------------------------------------------------------------------
  {
    $gp = new slateGeoProcess();
    $sql = "SELECT rowid
            FROM $gp->table_name
            WHERE project_rowid_fk = $project_rowid_fk 
              AND ";
    $sql .= algaeTblRecordStatus::getFilter(algaeTblRecordStatus::INACTIVE);
    return $sql;
  }
  
}




