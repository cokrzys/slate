<?php

/**

  slate | Create a generic GeoProcess.

  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/slate
 
*/

class slateGeoProcGeneric extends slateGeoProcess
{
  
  public $parameters_from_config;
  public $unique_id;
  
  /**
   * Constructor.
   */
  public function __construct()
  // --------------------------------------------------------------------------
  {
    parent::__construct();
    $this->init();
  }
  
  public function init()
  // --------------------------------------------------------------------------
  {
    parent::init();
    $this->mainTabName = 'Parameters';
    $this->parameters_from_config = null;
    $this->unique_id = null;
    $this->initFromURLProcessName();
  }
  
  protected function initFromParameters()
  // --------------------------------------------------------------------------
  {
    global $app;
    $a = json_decode($this->parameters, true);
    if ($a != null)
    {
      if (array_key_exists('unique_id', $a))
      {
        $this->unique_id = $a['unique_id'];
        foreach ($app->config->geoprocesses_json as $item)
        {
          if ($item->uniqueId == $this->unique_id)
          {
            $this->initFromConfig($item);
            $this->decodeParameters();
            break;
          }
        }
      }
    }
  }
  
  protected function initFromURLProcessName()
  // --------------------------------------------------------------------------
  {
    global $app;
    $urlVar = 'process';
    if (isset($_REQUEST[$urlVar]))
    {
      $process_name = algaeForm::cleanInput($_REQUEST[$urlVar]);
      foreach ($app->config->geoprocesses_json as $item)
      {
        if ($item->name == $process_name)
        {
          $this->initFromConfig($item);
          break;
        }
      }
    }
  }
  
  protected function initFromConfig($config)
  // --------------------------------------------------------------------------
  {
    $this->parameters_from_config = $config->parameters;
    $this->mainTabName = $config->name;
    $this->command = $config->command;
    $this->unique_id = $config->uniqueId;
    if ($this->parameters_from_config != null)
    {
      //
      // ----- dynamically add variables to the class for each parameter
      //
      foreach ($this->parameters_from_config as $parameter)
      {
        $this->{$parameter->controlId} = null;
      }
    }
  }
  
  /**
   * Add derived fields to form.
   * {@inheritDoc}
   * @see slateGeoprocess::addDerivedFieldsToForm()
   */
  protected function addDerivedFieldsToForm()
  // --------------------------------------------------------------------------
  {
    global $app;
    parent::addDerivedFieldsToForm();
    if ( ($this->parameters_from_config != null) && (count($this->parameters_from_config) > 0) )
    {
      echo '<p />'; 
      foreach ($this->parameters_from_config as $parameter)
      {
        $default = $this->{$parameter->controlId};
        if ( (! isset($default)) && (property_exists($parameter, 'default')) )
        {
          $default = $parameter->default;
        }
        $note = null;
        if (property_exists($parameter, 'note'))
        {
          $note = $parameter->note;
        }
        # TODO: Replace all $this->{$parameter->controlId} defaults with $default
        //
        //
        //
        if ($parameter->type == 'textInput')
        {
          algaeTable::writeTwoColumns($parameter->prompt, 
            algaeForm::inputText($parameter->controlId, $default, 60) .
              $app->getDetailString($note), False);
        }
        elseif ($parameter->type == 'outputPrefix')
        {
          algaeTable::writeTwoColumns($parameter->prompt,
            algaeForm::inputText($parameter->controlId, $this->{$parameter->controlId}, 60) .
            $app->getDetailString($app->getFilenameTemplate()), False);
        }
        elseif ($parameter->type == 'selectDataset') 
        {
          algaeTable::writeTwoColumns($parameter->prompt,
            slateSourceData::selectSourceData($parameter->controlId, $this->{$parameter->controlId}) .
              $app->getDetailString($note), False);
        }
        elseif ($parameter->type == 'selectPlace')
        {
          algaeTable::writeTwoColumns($parameter->prompt,
            slatePlace::selectPlace($parameter->controlId, $this->{$parameter->controlId}) .
            $app->getDetailString($note), False);
        }
        elseif ($parameter->type == 'selectPlaceSet')
        {
          algaeTable::writeTwoColumns($parameter->prompt,
            algaeTblCoreStandardQuery::selectForApplication('PlaceSet', $parameter->controlId,
              $this->{$parameter->controlId}, True, 500) .
            $app->getDetailString($note), False);
        }
        elseif ($parameter->type == 'selectLayerSet')
        {
          algaeTable::writeTwoColumns($parameter->prompt,
            algaeTblCoreStandardQuery::selectForApplication('LayerSet', $parameter->controlId,
              $this->{$parameter->controlId}, True, 500) .
              $app->getDetailString($note), False);
        }
        elseif ($parameter->type == 'selectFromList')
        {
          algaeTable::writeTwoColumns($parameter->prompt,
            algaeForm::selectWithArray($parameter->controlId, $default, $parameter->list) .
              $app->getDetailString($note), False);
        }
        elseif ($parameter->type == 'selectField')
        {
          $field = new algaeTblField();
          algaeTable::writeTwoColumns($parameter->prompt,
            $field->selectNumericFields($parameter->controlId, $default) .
            $app->getDetailString($note), False);
        }
      }
    }
  }
  
  /**
   * Decode parameters.
   * {@inheritDoc}
   * @see slateGeoprocess::decodeParameters()
   */
  protected function decodeParameters()
  // --------------------------------------------------------------------------
  {
    $a = json_decode($this->parameters, true);
    if ($a != null)
    {
      foreach ($this->parameters_from_config as $parameter)
      {        
        if (array_key_exists($parameter->controlId, $a))
        {
          $this->{$parameter->controlId} = $a[$parameter->controlId];
        }
      }
    }
  }
  
  /**
   * Write parameters to JSON so they can be saved generically with the geoprocess.
   */
  protected function encodeParameters()
  // --------------------------------------------------------------------------
  {
    $a = array();
    $a['unique_id'] = $this->unique_id;
    foreach ($this->parameters_from_config as $parameter)
    {
      $a[$parameter->controlId] = $this->{$parameter->controlId};
    }
    $this->parameters = json_encode($a, JSON_NUMERIC_CHECK | JSON_PRETTY_PRINT);
  }
  
  /**
   * Process derived variables.
   * {@inheritDoc}
   * @see algaeTblBase::processDerivedVariables()
   */
  protected function processDerivedVariables()
  // --------------------------------------------------------------------------
  {
    parent::processDerivedVariables();
    //
    // the single quotes do not need to be escaped with trim(pg_escape_string($str))
    // in the algaeForm::cleanInput() call below, seems like this is different from the paramaterized
    // newer logic vs writing in-line sql like before
    //
    if (property_exists($this, 'sql'))
    {
      $this->sql = $_POST['sql'];
    }
    $this->encodeParameters();
  }
  
  /**
   * Override stored parameters with URL parameters.  Used to support a link to run a singular geoprocess
   * like creating an IS model for a single place.  Typically uses a "System" geoprocess.
   */
  protected function overrideFromURLParameters()
  // --------------------------------------------------------------------------
  {
    $parameters_to_check = array('place_rowid_fk', 'layer_rowid_fk');
    $num_updated = 0;
    foreach ($parameters_to_check as $ptc)
    {
      if ($this->debug) { echo 'DEBUG: Checking URL parameter ', $ptc, '<p />'; }
      if (isset($_REQUEST[$ptc]))
      {
        if (property_exists($this, $ptc))
        {
          $this->{$ptc} = $_REQUEST[$ptc];
          if ($this->debug) { echo 'DEBUG: Overriding URL parameter ', $ptc, ' with ', $_REQUEST[$ptc], '<p />'; }
          $num_updated += 1;
        }
      }
    }
    if ($num_updated > 0)
    {
      $this->encodeParameters();
      $this->update();
    }
  }
  
  public function run()
  // --------------------------------------------------------------------------
  {
    $this->overrideFromURLParameters();
    parent::run();
  }
  
}





