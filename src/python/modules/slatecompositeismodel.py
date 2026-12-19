"""

 Slate | Class and sp.class support.
 
 A layer is a reference to a raster and associated metadata.

 @author    Brian Krzys (brian.krzys@rtspatial.com)
 @copyright (c) 2026 RTSpatial Ltd.
 @license   SPDX-License-Identifier: MIT
 @link      https://github.com/cokrzys/slate

"""

import sys
import os

import numpy as np

from algaeapp import algaeApp
from algaedb import algaeDB
from algaetblbase import algaeTblBase
from algaetblcorestandardquery import algaeTblCoreStandardQuery

from slateapp import slateApp
from slateplace import slatePlace
from slateworker import slateWorker
from slatelayer import slateLayer

class slateCompositeISModel(slateWorker):

    def __init__(self, db, args):
    #------------------------------------------------------------------------------
        """
        Constructor.
        """
        super().__init__(db, args)
        self.model_layer = slateLayer()
        self.num_layers_added = 0
        self.value_sum = 0.0
        
    def add_to_model(self, layer, value):
    #------------------------------------------------------------------------------
        """
        """
        #
        # ----- create layer with zeros if model data not initialized
        #
        if self.model_layer.data is None:
            self.model_layer.create_zero_raster_from_layer(self.mask_layer, np.float32)
        #
        #
        #
        min = np.nanmin(layer.data)
        max = np.nanmax(layer.data)
        print('Adding is model with min %r and max %r' % (min, max))
        #
        #
        #
        if self.args.combination_method == 'equal_weight':
            self.model_layer.data += layer.data
            self.num_layers_added += 1
        elif self.args.combination_method == 'value_weighted':
            self.model_layer.data += (layer.data * value)
            self.value_sum += value
        else:
            algaeApp.error_message('Combination method ' + self.args.combination_method + ' not supported.')
            
    def finalize_model(self):
    #------------------------------------------------------------------------------
        """
        """
        if self.model_layer.data.any():
            if self.args.combination_method == 'equal_weight':
                self.model_layer.data /= float(self.num_layers_added)
            elif self.args.combination_method == 'value_weighted':
                self.model_layer.data /= self.value_sum
            #
            #    
            #
            self.model_layer.data[self.mask_layer.data == self.mask_layer.nodata_value] = slateApp.NODATA_FLOAT32
                
    def write_model(self):
    #------------------------------------------------------------------------------
        """
        """
        if self.model_layer.write_raster(self.model_layer.get_fully_pathed_filename(), 6, slateApp.NODATA_FLOAT32):
            print('Model written to ' + self.model_layer.get_fully_pathed_filename() + '.')
        
    def loop_through_places(self, sql):
    #------------------------------------------------------------------------------
        """
        """
        places = self.db.get_all(sql, ())
        if len(places) > 0:
            if self.debug: print(str(len(places)) + ' place(s) read.')
            #
            #
            #
            if self.args.combination_method == 'value_weighted' and \
                self.args.weight_column_number > len(places[0]) - 1:
                algaeApp.error_message('Weighting column number ' + str(self.args.weight_column_number) + 
                                       ' is larger than the number of columns read.')
                return
            #
            # ----- process individual models from each place
            #
            for row in places:
                place = slatePlace()
                place.read_row_from_database_with_rowid(self.db, row[0])
                if place.rowid != None:
                    #
                    # ----- make value easier to read and messaging per combination method
                    #
                    value = 1  # TODO: use default value for equal weighted also
                    if self.args.combination_method == 'value_weighted':
                        if row[self.args.weight_column_number] != None:
                            value = float(row[self.args.weight_column_number])
                        else:
                            value = 0.1  # TODO: is this the best approach
                        print('Processing ' + place.name + ' with a value of ' + str(value) + '.')
                    else:
                        print('Processing ' + place.name + '.')
                    #
                    # ----- continue if model exists
                    #
                    if place.signature_model_basename != None:
                        filename = place.get_model_filename(self.resolution)
                        if os.path.exists(filename):
                            #
                            # ----- setup dummy layer with alternate filename to read is models that are not layers
                            #
                            l = slateLayer()
                            l.alternate_filename = filename
                            if l.read_data(True):
                                if l.ok_to_use(self.study_area, self.mask_layer):
                                    if self.debug: print('Individual model for ' + place.name + ' is ok to use.')
                                    if l.read_data():
                                        self.add_to_model(l, value)
                                else:
                                    algaeApp.error_message('Individual model ' + filename + ' is not ok to use.')
                        else:
                            algaeApp.error_message('Signature model ' + filename + ' does not exist.')
                    else:
                        algaeApp.error_message('Signature model basename does not exist for ' + place.name)
                else:
                    algaeApp.error_message('Could not read place for rowid ' + str(row[0]))
        else:
            algaeApp.error_message('No places found to model.')
        
    def run(self):
    #------------------------------------------------------------------------------
        """
        Build model.
        """
        if self.load_prerequisites():
            pq = algaeTblCoreStandardQuery()
            pq.read_row_from_database_with_rowid(self.db, self.args.places_sql_rowid)
            if pq.rowid != None:
                if self.debug: print('Building model with places from ' + pq.name + '.')
                #
                # ----- open model layer
                #
                self.model_layer.read_row_from_database_with_rowid(self.db, self.args.model_layer_rowid_fk)
                if self.model_layer.rowid != None:
                    #
                    # ----- build model
                    #
                    self.loop_through_places(pq.sql)
                    self.finalize_model()
                    self.write_model()
                else:
                    algaeApp.error_message('Unable to open a model layer with rowid ' + 
                                       str(self.args.model_layer_rowid_fk))
            else:
                algaeApp.error_message('Problem loading places SQL with standard query rowid ' + 
                                       str(self.args.places_sql_rowid))
        
    
    
    
    