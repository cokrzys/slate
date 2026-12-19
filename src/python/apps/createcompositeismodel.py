#!/usr/bin/python3

"""

 slate | Create a composite individual signatures model.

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
from slatecompositeismodel import slateCompositeISModel

import argparse

#
# ----- setup command line arguments
#
parser = argparse.ArgumentParser(description='Create a composite individual signatures model.')
parser.add_argument("--project_rowid_fk", type=int, help="Rowid of project from sp.project.", required=True)
parser.add_argument("--model_layer_rowid_fk", type=int, help="Rowid of the layer to write the model to.", required=True)
parser.add_argument("--resolution_rowid_fk", required=True, help="Rowid of resolution from ref.resolution.")
parser.add_argument("--places_sql_rowid", type=int, required=True, help="Rowid from the standard queries table that selects a set of places.")
parser.add_argument("-wcn", "--weight_column_number", type=int, help="Value weighting column number, zero based, default 1 if not specified.", default=1)
parser.add_argument("-cm", "--combination_method", choices=['equal_weight', 'value_weighted'],
                    default="equal_weight", help="Method to use when combining individual models.")
parser.add_argument("--process_rowid_fk", type=int, help="Rowid from core.process that started the run.", default=None)
parser.add_argument("--max_to_run", type=int, help="Maximum number of items to include.", default=None)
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
    m = slateCompositeISModel(db, args)
    m.run()
    #
    # ----- close database
    #
    db.close()
    print('')




