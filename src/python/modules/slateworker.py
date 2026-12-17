"""

 Slate | Worker base class for typical processing tools.
 
 @author    Brian Krzys (brian.krzys@rtspatial.com)
 @copyright (c) 2026 RTSpatial Ltd.
 @license   SPDX-License-Identifier: MIT
 @link      https://github.com/cokrzys/slate

"""

import sys
import os
import math
import datetime
import string

import numpy as np

from algaecore import algaeCore
from algaeapp import algaeApp
from algaedb import algaeDB
from algaetblcoreprocess import algaeTblCoreProcess
from algaetblrecordstatus import algaeTblRecordStatus

from slateapp import slateApp
from refresolution import refResolution
from slateproject import slateProject
from slatestudyarea import slateStudyArea
from slatelayer import slateLayer

class slateWorker:
    
    def __init__(self, db, args):
    #------------------------------------------------------------------------------
        """
        Constructor.
        """
        self.db = db
        self.args = args
        self.project = slateProject()
        self.study_area = slateStudyArea()
        self.mask_layer = slateLayer()
        self.resolution = refResolution()
        self.core_process = None  # created if used
        self.debug = args.debug
        
    def load_prerequisites(self, loadMaskLayer = True):
    #------------------------------------------------------------------------------
        """
        Load typically required prerequisites.
        """
        num_errors = 0
        #
        # ----- project
        #
        self.project.read_row_from_database_with_rowid(self.db, self.args.project_rowid_fk, True)
        if self.project.rowid == None:
            algaeApp.error_message('Unable to load project for rowid ' + str(self.args.project_rowid_fk))
            num_errors += 1
        else:
            if self.debug: print('Project = ' + self.project.name)
        #
        # ----- study area
        #
        if self.project.rowid != None:
            self.study_area.read_row_from_database_with_project_rowid(self.db, self.project.rowid, True)
            if self.study_area.srid_fk != None:
                if self.debug:
                    print('Project coordinate system = EPSG:' + str(self.study_area.srid_fk))
                    print('Study area GeoProcess rowid = ' + str(self.study_area.geoprocess.rowid))
            else:
                algaeApp.error_message('Unable to load the study area for project ' + self.project.name)
                num_errors += 1
        #
        # ----- resolution
        #
        self.resolution.read_row_from_database_with_rowid(self.db, self.args.resolution_rowid_fk)
        if self.resolution.rowid != None:
            if self.debug: print('Resolution (cell size x) is ' + str(self.resolution.cell_size_x))
        else:
            algaeApp.error_message('Unable to load resolution for rowid ' + str(self.args.resolution_rowid_fk))
            num_errors += 1  
        #
        # ----- mask layer
        #
        if loadMaskLayer and self.resolution.rowid != None and self.study_area.rowid != None:
            if self.study_area.geoprocess.rowid != None:
                self.mask_layer.read_row_from_database_with_geoprocess_and_resolution(self.db, self.study_area.geoprocess.rowid, 
                                                                                      self.resolution.rowid, True)
                if self.mask_layer.rowid != None:
                    if self.mask_layer.read_data():
                        if not self.mask_layer.ok_to_use(self.study_area, self.mask_layer, self.mask_layer):
                            algaeApp.error_message('Data problem with the mask layer.')
                            num_errors += 1
                    else:
                        algaeApp.error_message('Problem reading the data for mask layer.')
                        num_errors += 1
                else:
                    algaeApp.error_message('Unable to load the mask layer for geoprocess ' + self.study_area.geoprocess.name +
                                           ' and resolution ' + str(self.resolution.cell_size_x))
                    num_errors += 1
            else:
                algaeApp.error_message('Study area Mask GeoProcess not setup for study area ' + self.study_area.name)
                num_errors += 1
        if num_errors == 0: return True
        return False
        
        