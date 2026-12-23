<?php

/**

  slate | Place report.
  
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/slate

*/

class slatePlaceReport extends algaeReport
{
  
  public $place_set_query;
  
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
    $this->name = 'PlacesReport';
    $this->master_class = 'slatePlace';
    $this->data_class = 'slatePlaceData';
    $this->parent_rowid_field = 'place_rowid_fk';
    $this->results_tab_name = 'Places';
    $this->first_column_name = 'Place';
    $this->place_set_query = new algaeTblCoreStandardQuery();
  }
  
  protected function readOptionalData($data)
  // --------------------------------------------------------------------------
  {
    if ($data != null)
    {
      if ( ($data->place_set_rowid != null) && ($data->place_set_rowid > 0) )
      {
        $this->place_set_query->read_row_from_database_with_rowid($data->place_set_rowid);
      }
    }
  }
  
  /**
   * Show the options tab, override in the derived class.
   */
  protected function showOptionsTab()
  // --------------------------------------------------------------------------
  {
    algaeTable::start('formTable', 'algae_form_table', '');
    algaeTable::writeHeader(array(), False);    
    algaeTable::writeTwoColumns('Place Set: ', 
      algaeTblCoreStandardQuery::selectForApplication('PlaceSet', 'place_set_rowid', 
      $this->place_set_query->name, False, 500), False);
    algaeTable::end();
  }
    
  /**
   * Get end of SQL, typically used in a derived class to add a report level filter.
   * @return string
   */
  protected function getSQLEnd()
  // --------------------------------------------------------------------------
  {
    $sql = '';
    if ($this->place_set_query->sql != null)
    {
      $sql = ' WHERE m.rowid IN (' . slatePlace::getPlaceSetRowidsSQL($this->place_set_query->sql) . ')';
    }
    return $sql;
  }
  
}




