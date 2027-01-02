<?php

/**

  slate | Generic XY graph.
  
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/slate

*/

class slateGraphXY extends algaeGraphXY
{
  
  CONST PARAMETERS_PREFIX = 'xyGraph';
  
  /**
   * Constructor.
   */
  public function __construct()
  // --------------------------------------------------------------------------
  {
    parent::__construct();
    
    $this->itemName = 'XY Graph';
    
    $this->mainTitle = algaeForm::getDefaultValue('main_title', '', slateGraphXY::PARAMETERS_PREFIX . 'MainTitle');
    $this->width = algaeForm::getDefaultValue('width', $this->width, slateGraphXY::PARAMETERS_PREFIX . 'Width');
    $this->height = algaeForm::getDefaultValue('height', $this->height, slateGraphXY::PARAMETERS_PREFIX . 'Height');
    $this->xAxis->title = algaeForm::getDefaultValue('x_axis_title', $this->xAxis->title, 
      slateGraphXY::PARAMETERS_PREFIX . 'XAxisTitle');
    $this->yAxis->title = algaeForm::getDefaultValue('y_axis_title', $this->yAxis->title,
      slateGraphXY::PARAMETERS_PREFIX . 'YAxisTitle');
    
    $this->xAxis->manualMin = algaeForm::getDefaultValue('x_axis_manual_min', '',
      slateGraphXY::PARAMETERS_PREFIX . 'XAxisManualMin');
    $this->xAxis->manualMax = algaeForm::getDefaultValue('x_axis_manual_max', '',
      slateGraphXY::PARAMETERS_PREFIX . 'XAxisManualMax');
    
    $this->yAxis->manualMin = algaeForm::getDefaultValue('y_axis_manual_min', '',
      slateGraphXY::PARAMETERS_PREFIX . 'YAxisManualMin');
    $this->yAxis->manualMax = algaeForm::getDefaultValue('y_axis_manual_max', '',
      slateGraphXY::PARAMETERS_PREFIX . 'YAxisManualMax');
    
    if ( ($this->xAxis->manualMin != null) && ($this->xAxis->manualMax != null) )
    {
      $this->xAxis->scaleSetup = algaeGraph::GRAPH_MANUAL;
    }
    
    if ( ($this->yAxis->manualMin != null) && ($this->yAxis->manualMax != null) )
    {
      $this->yAxis->scaleSetup = algaeGraph::GRAPH_MANUAL;
    }
    
    // $this->xAxis->type = algaeGraphAxis::AXIS_TYPE_LOG;
    // $this->yAxis->type = algaeGraphAxis::AXIS_TYPE_LOG;
    
    
    $this->sql = algaeForm::getDefaultValue('sql', '', slateGraphXY::PARAMETERS_PREFIX . 'SQL');
    
    
    
    $this->showMouseCoordinateX = True;
    $this->showMouseCoordinateY = True;
    /*
    $this->xAxis->varNum = 0;
    $this->xAxis->title = 'Distance (meters)';
    $this->yAxis->varNum = 1;
    $this->yAxis->title = 'Cumulative %';
    $this->marginBottom += 5;
    $this->marginLeft += 5;
    $this->marginTop += 10;
    $this->legendPosition = algaeGraph::LEGEND_LOWER_RIGHT;
    */
  }
  
  /**
   * Show options form typically above the graph tabs.
   */
  protected function showForm()
  // --------------------------------------------------------------------------
  {
    global $app;
    $f = new algaeForm();
    $f->startOptionsForm(algaeForm::getDefaultToken($this));
    echo '<p />';
    //
    //
    //
    $options_tabs_id = 'options_tabs';
    algaeForm::startTabs(array(
      array('#overview_tab', 'Overview'),
      array('#sql_tab', 'SQL')
    ), $options_tabs_id);
    //
    //
    //
    echo '<div id="overview_tab">';
    algaeTable::start('formTable', 'algae_form_table', '');
    algaeTable::writeHeader(array(), False);
    
    algaeTable::writeTwoColumns('Main Title',
      algaeForm::inputText('main_title', $this->mainTitle, 60), False);
  
    algaeTable::writeTwoColumns('X-Axis Title',
      algaeForm::inputText('x_axis_title', $this->xAxis->title, 60), False);
    algaeTable::writeTwoColumns('Y-Axis Title',
      algaeForm::inputText('y_axis_title', $this->yAxis->title, 60), False);
    
    algaeTable::writeTwoColumns('Width',
      algaeForm::inputText('width', $this->width, 15), False);
    algaeTable::writeTwoColumns('Height',
      algaeForm::inputText('height', $this->height, 15), False);
    
    $note = 'Leave blank for automatic scaling.';
    
    algaeTable::writeTwoColumns('X-Axis Scale',
      algaeForm::inputText('x_axis_manual_min', $this->xAxis->manualMin, 15) . ' | ' .
      algaeForm::inputText('x_axis_manual_max', $this->xAxis->manualMax, 15) .
      $app->getDetailString($note), 
      False);
    
    algaeTable::writeTwoColumns('Y-Axis Scale',
      algaeForm::inputText('y_axis_manual_min', $this->yAxis->manualMin, 15) . ' | ' .
      algaeForm::inputText('y_axis_manual_max', $this->yAxis->manualMax, 15) .
      $app->getDetailString($note),
      False);
    
    $this->addOptionItems();
    algaeTable::end();
    echo '</div>';
    //
    //
    //
    echo '<div id="sql_tab">';
    echo '<textarea name="sql" id="sql" class="fullwidth" cols="110" rows="18">', algaeCore::toHtml($this->sql), '</textarea><p />';
    algaeCore::addJavaScript("algaefw.makeTextareaCodeMirror('sql', 'sql', 500);");
    echo '</div>';
    //
    //
    //
    algaeForm::endTabs($options_tabs_id);
    echo '<p />';
    $f->endOptionsForm(True);
    echo '<p />';
  }
  
  protected function addOptionItems()
  // --------------------------------------------------------------------------
  {    
  }
  
}






