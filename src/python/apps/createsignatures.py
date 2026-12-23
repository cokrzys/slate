#!/usr/bin/python3

"""

 slate | Create signatures for one or more places.

 @author    Brian Krzys (brian.krzys@rtspatial.com)
 @copyright (c) 2026 RTSpatial Ltd.
 @license   SPDX-License-Identifier: MIT
 @link      https://github.com/cokrzys/slate

"""

from osgeo import gdal
import sys
# import re  # to split on command but not within quoted strings
import json
import builtins

from algaecore import algaeCore
from algaeapp import algaeApp
from algaedb import algaeDB

app = algaeApp(False, False)
sys.path.append(app.config.getAppConfigParameter('slate', 'pythonModulesPath'))

from slateapp import slateApp
from slateplace import slatePlace
from slatestudyarea import slateStudyArea
from slatecreatesignatures import slateCreateSignatures

import math
import argparse

#
# ----- setup command line arguments
#
parser = argparse.ArgumentParser(description='Create signatures for one or more places.')
parser.add_argument("--place_rowid_fk", type=int, help="Rowid of place.")
parser.add_argument("--project_rowid_fk", type=int, help="Rowid of project from sp.project.", required=True)
parser.add_argument("--layer_rowid_fk", type=int, help="Rowid of a layer to create signatures for a single layer.", default=None)
parser.add_argument("--places_sql_rowid", type=int, help="Rowid from the standard queries table that selects a set of places to create signatures for.")
parser.add_argument("--layers_sql_rowid", type=int, help="Rowid from the standard queries table that selects a set of layers to create signatures for.", default=None)
parser.add_argument("--where", help="SQL WHERE clause to select places to create signatures for.", default=None)
parser.add_argument("--resolution_rowid_fk", required=True, help="Rowid of resolution from ref.resolution.")
parser.add_argument("--process_rowid_fk", type=int, help="Rowid from core.process that started the run.", default=None)
parser.add_argument("-bm", "--build_model", help="Build signature models.", action="store_true")
parser.add_argument("--max_to_run", type=int, help="Maximum number of items to run.", default=None)
parser.add_argument("-debug", help="Debug messages.", action="store_true")
args = parser.parse_args()

#==============================================================================
# Application start
#
#==============================================================================

app = slateApp()
builtins.app = app
gdal.DontUseExceptions() # prevents warning re: future exceptions use by default

#
# ----- open database
#
db = algaeDB()
if db.open(app.config.app_database, app.config.database_port, app.config.database_username,
           app.config.database_password):
    print('')
    print('Database ' + app.config.app_database + ' opened.')
    #
    #
    #
    signatures = slateCreateSignatures(db, args)
    signatures.run()
    #
    # ----- close database
    #
    db.close()
    print('')




