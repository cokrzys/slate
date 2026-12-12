<?php

/**

  slate | Color palette.
  
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/slate

*/

class algaePalette extends algaeTblNamedObjectBase
{
  
  public $colors;
  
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
    $this->table_name = 'core.palette';
    $this->homepage = 'palette.php';
    $this->editpage = 'edit_palette.php';
    $this->browsepage = 'browse_palettes.php';
    $this->deletepage = 'delete_palette.php';
    $this->itemName = 'Palette';
    $this->colors = array();
  }
  
  public static function select($id, $default, $required = False)
  // --------------------------------------------------------------------------
  {
    $sl = new slateLegend();
    return algaeForm::selectWithTableAndFieldWithRowid($sl->table_name, 'name', $id, $default, $required, [], 600);
  }
  
  public function read_colors()
  // --------------------------------------------------------------------------
  {
    $items_table = 'core.palette_item';
    $sql = "SELECT html_color FROM $items_table WHERE palette_rowid_fk = $1 ORDER BY sort_order";
    $colors_array = algaeDB::getArray($sql, array($this->rowid));
    $this->colors = array();
    foreach ($colors_array as $row)
    {
      $this->colors[] = $row[0];
    }
  }
  
}