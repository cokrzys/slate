"""

  slate | Place and support for sp.place.

  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/slate
 
"""

import sys
import os
import psycopg2
import json

from algaecore import algaeCore
from algaeapp import algaeApp
from algaedb import algaeDB
from algaetblbase import algaeTblBase
from algaetblnamedobjectbase import algaeTblNamedObjectBase

from slateconfig import slateConfig
from slateapp import slateApp
from slateproject import slateProject

class slatePlace(algaeTblNamedObjectBase):

    def __init__(self):
    # ------------------------------------------------------------------------------
        """
        Constructor.
        """
        super().__init__()
        self.table_name = 'sp.place'
        self.abbreviation = None
        self.latitude = None
        self.longitude = None
        self.signature_model_basename = None
        self.project = slateProject()
    
    def get_directory(self, resolution_name):
    # ------------------------------------------------------------------------------
        """
        """        
        return self.project.get_item_directory(resolution_name, app.config.places_folder, self.rowid)
    
    def create_directory(self, resolution_name):
    # ------------------------------------------------------------------------------
        """
        """
        return self.project.create_item_directory(resolution_name, app.config.places_folder, self.rowid)
    
    def get_abbreviation(self):
    # ------------------------------------------------------------------------------
        """
        """
        if self.abbreviation != None: return self.abbreviation
        if self.rowid != None and self.rowid > 0: return str(self.rowid)
        return ''

    def get_model_filename(self, resolution):
    # ------------------------------------------------------------------------------
        """
        """
        filename = None
        if self.signature_model_basename != None:
            filename = self.signature_model_basename + '_' + resolution.folder + '.tiff'
            filename = os.path.join(self.get_directory(resolution.folder), filename)
        return filename
    
    @staticmethod
    def getPlaceSetRowidsSQL(sql):
    # ------------------------------------------------------------------------------
        """
        Get SQL to select just the place rowids for a set of places.
        
        @example sql = ' WHERE m.rowid IN (' + slatePlace.getPlaceSetRowidsFilter(sql) + ')'
        @param string sql SQL that selects a set of places.  Must include a field named rowid referring to a place and may include additional fields.
        @return string SQL to select just place rowids.
        """
        return "SELECT rowid FROM (" + sql + ") pssql"
        
            
        







