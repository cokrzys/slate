<?php

/**

  slate | Setup.
  
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/slate

*/

class slateSetup
{
  
  /**
   * Constructor.
   */
  public function __construct()
  // --------------------------------------------------------------------------
  {
  }
  
  public function processForm()
  // --------------------------------------------------------------------------
  {
    global $app;
    if (isset($_POST['submit']))
    {
      if (algaeForm::validTokens(algaeForm::getDefaultToken($this)))
      {
        $project_name = algaeForm::cleanInput($_POST['project']);
        $project_rowid = algaeDB::getScalarInteger('SELECT rowid FROM sp.project WHERE name = $1 AND app_user_rowid_fk = $2', 
          array($project_name, algaeTblCoreAppUser::getAppUserRowidForLoggedInUser()), null);
        if ($project_rowid > 0)
        {
          if (algaeTblCoreUserParameter::save_parameter(slateApp::CURRENT_PROJECT_ROWID_PARAMETER_NAME, $project_rowid))
          {
            header("Location: home.php?message=" . urlencode('Current project set to ' . $project_name . '.'));
          }
        }
        else
        {
          $app->errorMessage('Unable to get the rowid for project ' . $project_name . '.'); 
        }
      }
    }
    return False;
  }
  
  public function showForm()
  // --------------------------------------------------------------------------
  {
    global $app;
    $f = new algaeForm();
    $f->startForm(algaeForm::getDefaultToken($this));
    
    $app_user_rowid_fk = algaeTblCoreAppUser::getAppUserRowidForLoggedInUser();
    if ($app_user_rowid_fk != null)
    {
      algaeTable::start('formTable', 'algae_form_table', '');
      algaeTable::writeHeader(array(), False);
      $sql = 'SELECT name FROM sp.project WHERE app_user_rowid_fk = ' . $app_user_rowid_fk;
      algaeTable::writeTwoColumns('Project', algaeForm::selectWithSQL($sql, 'project', $app->getCurrentProjectName(), True), False);
      algaeTable::end();
    }
    else 
    {
      $app->errorMessage('Unable to get information for the current user.');
    }
    echo '<p />';
    $f->endForm('Save', False);
  }
  
}




