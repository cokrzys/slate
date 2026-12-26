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
  
  const HOMEPAGE = 'h';
  const EDITPAGE = 'e';
  const REPORTPAGE = 'r';
  
  const CLASSTAG = 'c';
  const PAGETYPETAG = 'p';
  const ROWIDTAG = 'rowid';  # TODO: change when source pages are updated
  
  const BASEPAGE = 'sp.php';
  
  /**
   * Constructor.
   */
  public function __construct()
  // --------------------------------------------------------------------------
  {
  }
  
  public static function getPage($class, $type, $rowid = null)
  // --------------------------------------------------------------------------
  {
    $p = slatePage::BASEPAGE; 
    $p .= '?' . slatePage::CLASSTAG . '=' . get_class($class);;
    $p .= '&' . slatePage::PAGETYPETAG . '=' . $type;
    if ($rowid != null)
    {
      $p .= '&' . slatePage::ROWIDTAG . '=' . $rowid;
    }
    return $p;
  }
  
  protected function start($title, $role)
  // --------------------------------------------------------------------------
  {
    global $app;
    //
    // ----- check login and rights
    //
    algaeAccess::isLoggedIn();
    $app->readRoles();
    $app->isSufficientRights($role, $app->config->app_name);
    //
    //
    //
    $app->startPage($title);
    $app->showHeader($title);
  }
  
  protected function end()
  // --------------------------------------------------------------------------
  {
    global $app;
    $app->showFooter();
    $app->closePage();
  }
  
  public function load()
  // --------------------------------------------------------------------------
  {
    //
    //
    //
    if ( (isset($_REQUEST[slatePage::CLASSTAG])) && (isset($_REQUEST[slatePage::PAGETYPETAG])) )
    {
      if (class_exists($_REQUEST[slatePage::CLASSTAG]))
      {
        $o = new $_REQUEST[slatePage::CLASSTAG]();
        if (isset($o))
        {
          $page_type = $_REQUEST[slatePage::PAGETYPETAG];
          //
          // ----- homepage
          //
          if ($page_type == slatePage::HOMEPAGE)
          {
            $this->start($o->itemName, algaeAccess::ROLE_READ);
            echo $this->getPage($o, slatePage::HOMEPAGE), '<p />';
            $o->showHomepage();
            $this->end();
          }
          else 
          {
            echo 'Unsupported page type.<p />';
          }
        }
      }
      else 
      {
        echo 'Object does not exist.<p />';
      }
    }
    else 
    {
      echo 'Missing required parameters.<p />';
    }
  }
  
}