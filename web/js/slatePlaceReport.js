/**

  slate | Places report JavaScript support.
    
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/algae

*/

function getOptionalData() {
//--------------------------------------------------------------------------
  var place_set_rowid = $("#place_set_rowid option:selected").val();  
  // console.log('DEBUG: Selected rowid = ' + place_set_rowid.toString());
  return {'place_set_rowid':place_set_rowid};
}