<?php

/**

  slate | Generic page support.
  
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/slate

*/

class slatePage
{
  
  /**
   * Constructor.
   */
  public function __construct()
  // --------------------------------------------------------------------------
  {
  }
  
  public function show()
  // --------------------------------------------------------------------------
  {
    if (isset($_REQUEST['class']))
    {
      $o = new $_REQUEST['class']();
      if (isset($o))
      {
        $o->showHomepage();
      }
    }
  }
  
}