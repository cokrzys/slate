"""

 Slate | Create signatures.
 
 @author    Brian Krzys (brian.krzys@rtspatial.com)
 @copyright (c) 2026 RTSpatial Ltd.
 @license   SPDX-License-Identifier: MIT
 @link      https://github.com/cokrzys/slate

"""

import sys
import os
import math
import subprocess
import datetime
import string

import numpy as np

from algaecore import algaeCore
from algaeapp import algaeApp
from algaedb import algaeDB
from algaetblcoreprocess import algaeTblCoreProcess
from algaetblcorestandardquery import algaeTblCoreStandardQuery
from algaetblrecordstatus import algaeTblRecordStatus

from slateapp import slateApp
from refresolution import refResolution
from slateplace import slatePlace
from slatestudyarea import slateStudyArea
from slatelayer import slateLayer
from slatesignature import slateSignature
from lxml.ElementInclude import include

class slateCreateSignatures:
    
    def __init__(self, db, args):
    #------------------------------------------------------------------------------
        """
        Constructor.
        """
        self.db = db
        self.args = args
        self.place_rowids = None
        self.layer_rowids = None
        self.places_with_cell_coords = None
        self.study_area = slateStudyArea()
        self.mask_layer = slateLayer()
        self.model_layer = slateLayer()
        self.trans_pt = None
        self.cell_coords = None
        self.num_model_layers = 0
        
        self.core_process = None # an instance of algaeTblCoreProcess if it's used
        self.resolution = refResolution()
        self.debug = args.debug
        
    def get_colored_filename(self, source_filename):
    #------------------------------------------------------------------------------
        """
        """
        filename = os.path.basename(source_filename)
        filename_parts = os.path.splitext(filename)
        suffix = app.config.colored_suffix + '.png'
        return os.path.join(os.path.dirname(source_filename), filename_parts[0] + suffix)
    
    def get_temp_filename(self, source_filename, suffix, extension):
    #------------------------------------------------------------------------------
        filename = os.path.basename(source_filename)
        filename_parts = os.path.splitext(filename)
        return os.path.join(os.path.dirname(source_filename), filename_parts[0] + suffix + extension)
    
    def get_annotated_filename(self, source_filename):
    #------------------------------------------------------------------------------
        filename = os.path.basename(source_filename)
        filename_parts = os.path.splitext(filename)
        suffix = app.config.annotated_suffix + '.png'
        return os.path.join(os.path.dirname(source_filename), filename_parts[0] + suffix)
    
    def get_overlay_filename(self, db, project_rowid_fk, resolution_rowid_fk):
    #------------------------------------------------------------------------------
        l = slateLayer()
                        
        sql = u"""SELECT l.rowid
                    FROM sp.layer l
                    INNER JOIN sp.geoprocess gp ON l.geoprocess_rowid_fk = gp.rowid
                    WHERE gp.project_rowid_fk = %(project_rowid_fk)s
                        AND gp.data_type_rowid_fk = (SELECT rowid FROM ref.data_type WHERE name = 'Overlay')
                        AND l.resolution_rowid_fk = %(resolution_rowid_fk)s"""
                        
        parms = {'project_rowid_fk': project_rowid_fk, 'resolution_rowid_fk': resolution_rowid_fk}
        l.rowid = db.get_scalar_integer(sql, parms)
        if l.rowid != None:
            l.read_row_from_database_with_rowid(db, l.rowid, True)
            print(l.filename)
            overlay_filename = l.get_fully_pathed_overlay_filename()
            if overlay_filename != None:
                if os.path.exists(overlay_filename):
                    return overlay_filename
                else:
                    algaeApp.error_message('Overlay file ' + overlay_filename + ' does not exist.')
            else:
                algaeApp.error_message('Unable to parse and build the overlay filename for ' + l.filename + '.')
        return None
            
    def make_colored_raster(self, source_filename, palette_file):
    #------------------------------------------------------------------------------
        """
        
        gdaldem color-relief \
        -alpha \
        /dat/slate/bsed/pl/000/003/sim_w_wc_bio_13_100000.tiff \
        qgis_spectral_5_color.txt \
        bio13_test_colored.tiff
        
        """
        print('Coloring %s with %s.' % (source_filename, palette_file))
        colored_filename = self.get_colored_filename(source_filename)
        subprocess.run(["gdaldem", "color-relief", "-alpha", source_filename, palette_file, colored_filename]) 
    
    def make_annotated_raster(self, source_filename, layer, resolution, northwest_text = None, northeast_text = None):
    #------------------------------------------------------------------------------
        """
        convert \
        bio13_test_colored.tiff \
        -gravity SouthWest \
        -pointsize 12 \
        -fill black \
        -font "Arial" \
        -annotate +15+15 \
        "nSignature for Denver\nBIO13 Precipitation of Wettest Month (mm)" \
        bio13_test_colored_and_annotated.tiff
        """
                
        now_str = datetime.datetime.today().strftime("%d-%b-%Y %H:%M:%S UTC")
        
        colored_filename = self.get_colored_filename(source_filename)
        annotated_filename = self.get_annotated_filename(source_filename)
        overlay_filename = self.get_overlay_filename(self.db, self.place.project.rowid, resolution.rowid)
        temp_filename = self.get_temp_filename(source_filename, '_t1', '.png')
        
        if overlay_filename != None:
            command = ['composite']
            command.append(overlay_filename)
            command.append(colored_filename)
            command.append(temp_filename)
            subprocess.run(command)
        
        command = ['convert']
        if os.path.exists(temp_filename):
            command.append(temp_filename)
        else:
            command.append(colored_filename)
            
        #
        # ----- upper area
        #
        
        aa_ysize = 37
        str_xmax = str(self.mask_layer.xsize - 1)
        str_ymax = str(self.mask_layer.ysize - 1)
        
        command.append('-stroke')
        command.append('none')
        command.append('-fill')
        command.append('#FFFFFFCC')
        command.append('-draw')
        command.append('rectangle 0,0 ' + str_xmax + ',' + str(aa_ysize))
        
        command.append('-gravity')
        command.append('NorthWest')
        command.append('-fill')
        command.append('black')
        command.append('-pointsize')
        command.append('12')
        command.append('-annotate')
        command.append('+10+14')
        
        text = self.place.project.name + ' | ' + layer.geoprocess.name
        if northwest_text != None: text = northwest_text
        
        command.append(text)
        
        command.append('-gravity')
        command.append('NorthEast')
        command.append('-fill')
        command.append('black')
        command.append('-pointsize')
        command.append('12')
        command.append('-annotate')
        command.append('+10+14')
        
        text = 'Signature for ' + self.place.name
        if northeast_text != None: text = northeast_text
        
        command.append(text)
        
#        presentation version
#         command.append('-gravity')
#         command.append('North')
#         command.append('-pointsize')
#         command.append('20')
#         command.append('-fill')
#         command.append('black')
#         command.append('-annotate')
#         command.append('+15+15')
#         command.append(self.place.project.name + ' ' + layer.geoprocess.name + '\nSignature for ' + self.place.name)
        
        #
        # ----- lower area
        #
        
        command.append('-stroke')
        command.append('none')
        command.append('-fill')
        command.append('#FFFFFFCC')
        command.append('-draw')
        command.append('rectangle 0,' + str(self.mask_layer.ysize - aa_ysize) + ' ' + str_xmax + ',' + str_ymax)
        
        command.append('-gravity')
        command.append('SouthWest')
        command.append('-fill')
        command.append('black')
        command.append('-pointsize')
        command.append('12')
        command.append('-annotate')
        command.append('+10+11')
        command.append(os.path.basename(annotated_filename) + ' | ' + now_str)
        
        command.append('-gravity')
        command.append('SouthEast')
        command.append('-fill')
        command.append('black')
        command.append('-pointsize')
        command.append('12')
        command.append('-annotate')
        command.append('+10+11')
        command.append('Copyright © 2026' + self.place.project.copyright)
        
        command.append('-stroke')
        command.append('black')
        command.append('-fill')
        command.append('yellow')
        command.append('-strokewidth')
        command.append('1')
        center = str(self.cell_coords[0]) + ',' + str(self.cell_coords[1])
        command.append('-draw')
        command.append('translate ' + center + ' circle 0,0 6,0')
        
        command.append(annotated_filename)    
        subprocess.run(command)
        
        if os.path.exists(temp_filename):
            os.remove(temp_filename)
            
    def add_to_model(self, signature_layer, layer, resolution, place):
    #------------------------------------------------------------------------------
        """
        """
        if self.model_layer.data is None:
            self.model_layer.create_zero_raster_from_layer(self.mask_layer, np.float32)
        #
        #
        #
        # if len(self.model_layer.data) > 0:
        if self.model_layer.data is not None:
            if layer.geoprocess.data_group.name != 'Model':
                if self.debug: print('Adding layer ' + signature_layer.filename + ' to the model.')
                self.model_layer.data = self.model_layer.data + signature_layer.data.astype(np.float32)
                self.num_model_layers += 1
            else:
                print('Skipping model layer ' + layer.geoprocess.name + '.')
            
            # incremental_model = slateLayer()
            # incremental_model.create_zero_raster_from_layer(self.mask_layer, np.float32)
            # incremental_model.data = self.model_layer.data / self.num_model_layers
            
            # output_file = place.get_directory(resolution.folder) + place.get_abbreviation()
            # output_file += '_sig_model_' + str(self.num_model_layers).zfill(3) + '_layers.tiff'
            # if self.debug: print('DEBUG: ' + output_file)
            
            # incremental_model.data[self.mask_layer.data == self.mask_layer.nodata_value] = slateApp.NODATA_FLOAT32
            # incremental_model.write_raster(output_file, 6, slateApp.NODATA_FLOAT32)
            
            # self.make_colored_raster(output_file, app.config.model_palette_file)
            
            # northwest_text = place.project.name + ' | ' + place.name + ' Signature Model'
            # northeast_text = str(self.num_model_layers).zfill(3) + ' Layer(s)'
            
            # self.make_annotated_raster(output_file, layer, resolution, northwest_text, northeast_text)
            
        
    def create_signature_raster(self, signature, layer, place):
    #------------------------------------------------------------------------------
        """
        """
        place.create_directory(self.resolution.folder)
        #
        #
        #
        signature_layer = slateLayer()
        if signature_layer.create_zero_raster_from_layer(self.mask_layer, np.float32):
            
            if layer.geoprocess.data_distribution.name == 'Categorical':
                signature_layer.data[layer.data == signature.numeric_val] = 1
            else:
                #
                #
                #
                data_range = None
                if layer.sig_lower_cutoff != None and layer.sig_upper_cutoff != None and layer.sig_lower_cutoff != layer.sig_upper_cutoff:
                    data_range = float(layer.sig_upper_cutoff - layer.sig_lower_cutoff)
                elif layer.data_q3 != None and layer.data_q1 != None and layer.data_q3 != layer.data_q1:
                    data_range = float(layer.data_q3 - layer.data_q1)
                elif layer.data_min != None and layer.data_max != None:
                    data_range = float(layer.data_min - layer.data_max)
                else:
                    data_range = 0
                    
                if self.debug: print('data_range = %r' % data_range)
                #
                # similarity = 1 - (abs(signature - val) / range) when abs(signature - val) < range
                # similarity = 0 when abs(signature - val) >= range
                #
                if data_range != 0:
                    signature_layer.data = (1 - (abs(signature.numeric_val - layer.data) / data_range)).astype(np.float32)
                    signature_layer.data[abs(signature.numeric_val - layer.data) >= data_range] = 0
                else:
                    slateApp.error_message('Zero range for layer ' + layer.geoprocess.name + '.')
                
                
                if self.debug:
                    offset = 10
                    val_p2 = layer.get_data_value(self.cell_coords[0] + offset, self.cell_coords[1] + offset)
                    print('Value at (%r, %r) = %r' % (self.cell_coords[0] + offset, self.cell_coords[1] + offset, val_p2))
                    test_val = signature_layer.get_data_value(self.cell_coords[0], self.cell_coords[1])
                    print('Test val = %r, it should be 1.' % (test_val))
                    second_val = 1 - (abs(signature.numeric_val - val_p2) / data_range)
                    test_val = signature_layer.get_data_value(self.cell_coords[0] + offset, self.cell_coords[1] + offset)
                    print('Second test val = %r, it should not be %r.' % (test_val, second_val))
                
            #
            # ----- apply the mask layer
            #
            signature_layer.data[self.mask_layer.data == self.mask_layer.nodata_value] = slateApp.NODATA_FLOAT32
            
            if self.debug: print(layer.filename)
            
            #
            #
            #
            filename_parts = os.path.splitext(os.path.basename(layer.filename))
            output_file = place.get_directory(self.resolution.folder) + filename_parts[0]
            output_file += '_' + signature.place.get_abbreviation() + '_sig' + filename_parts[1]
            
            if self.debug: print(output_file)
            
            # don't need to write signature layer
            # signature_layer.write_raster(output_file, 6, slateApp.NODATA_FLOAT32) # 6 = gdal float32 code
            signature_layer.filename = output_file
            
            # self.make_colored_raster(output_file, app.config.model_palette_file)
            
            # self.make_annotated_raster(output_file, layer, resolution)
            
            #
            #
            #
            if self.args.build_model:
                self.add_to_model(signature_layer, layer, self.resolution, place)
        
    def create_signature(self, layer, place_coords, place):
    #------------------------------------------------------------------------------
        """
        """
        val = layer.get_data_value(place_coords['ix'], place_coords['iy'])
        if val != None:
            if self.debug:
                if layer.is_nodata(val):
                    print('Signature for %s is NoData.' % (layer.get_fully_pathed_filename()))
                else:
                    print('Signature for %s is %r.' % (layer.get_fully_pathed_filename(), round(val, layer.geoprocess.num_decimals)))
            #
            #
            #
            if not layer.is_nodata(val):
                sig = slateSignature()
                # sig.place.rowid = self.place.rowid
                # sig.place = self.place # TODO: Does this copy everything SEEMS NOT
                sig.place.rowid = place_coords['rowid']
                sig.layer.rowid = layer.rowid
                sig.numeric_val = float(val)
                sig.write(self.db)
                #
                # ----- build model
                #
                if self.args.build_model and place != None:
                    self.create_signature_raster(sig, layer, place)
    
    def get_model_filename(self, place, include_res_ext = True):
    # ------------------------------------------------------------------------------
        """
        Get filename for individual signatures model.
        """
        # dir = self.place.get_directory(resolution.folder)
        # print('DEBUG: Output directory = ' + dir)
        filename = place.project.abbreviation + '_'
        filename += algaeCore.get_valid_filename(place.name)
        filename += '_is_model_rs_' + str(self.study_area.srid_fk)
        if include_res_ext: filename += '_' + self.resolution.folder + '.tiff'
        print(filename)
        return filename
                
    def calc_place_cell_coords(self):
    #------------------------------------------------------------------------------
        """
        """
        self.places_with_cell_coords = []
        for rowid in self.place_rowids:
            place = slatePlace()
            place.read_row_from_database_with_rowid(self.db, rowid)
            if place.rowid != None:
                #
                # ----- transform place location to project coordinate system
                #
                print(place.name + " XY (EPSG:4326) = %r, %r" % (place.longitude, place.latitude))
                trans_pt = slateApp.transform_pt(self.db, place.longitude, place.latitude, 4326, self.study_area.srid_fk)
                if trans_pt != None and len(trans_pt) == 2:
                    print(place.name + " XY (EPSG:" + str(self.study_area.srid_fk) + ") = %r, %r" % (trans_pt))
                    
                #
                # ----- get raster coordinates for world coordinates
                #
                cell_coords = self.mask_layer.get_cell_coords(trans_pt[0], trans_pt[1])
                print('Cell coordinates (ix, iy) = (%r, %r)' % cell_coords)
                #
                # ----- make sure place is within the study area
                #
                val = self.mask_layer.get_data_value(cell_coords[0], cell_coords[1])
                if val != None:
                    if not self.mask_layer.is_nodata(val):
                        d = dict()
                        d['rowid'] = place.rowid
                        d['name'] = place.name
                        d['ix'] = cell_coords[0]
                        d['iy'] = cell_coords[1]
                        self.places_with_cell_coords.append(d)
                    else:
                        algaeApp.error_message(place.name + ' is not in the study area.')
                else:
                    algaeApp.error_message('Unable to get a data value from the mask.')
                    
    def load_prerequisites(self):
    #------------------------------------------------------------------------------
        """
        """
        #
        # ----- study area
        #
        self.study_area.read_row_from_database_with_project_rowid(self.db, self.args.project_rowid_fk, True)
        if self.study_area.srid_fk != None:
            if self.debug:
                print('Project coordinate system = EPSG:' + str(self.study_area.srid_fk))
                print('Study area GeoProcess rowid = ' + str(self.study_area.geoprocess.rowid))
            self.resolution = refResolution()
            self.resolution.read_row_from_database_with_rowid(self.db, self.args.resolution_rowid_fk)
            if self.resolution.folder != None:  # TODO: Better way to determine if read ok.
                if self.debug: print('Resolution (cell size x) is ' + str(self.resolution.cell_size_x))
                #
                # ----- mask layer
                #
                self.mask_layer.read_row_from_database_with_geoprocess_and_resolution(self.db, self.study_area.geoprocess.rowid, 
                                                                                      self.resolution.rowid, True)
                if self.mask_layer.rowid != None and self.mask_layer.rowid > 0:
                    if self.mask_layer.read_data():
                        if self.mask_layer.ok_to_use(self.study_area, self.mask_layer):
                            return True
                else:
                    algaeApp.error_message('Unable to load the mask layer for geoprocess ' + self.study_area.geoprocess.name +
                                           ' and resolution ' + str(self.resolution.cell_size_x) + '.')
        return False
    
    def load_layer_rowids(self):
    #------------------------------------------------------------------------------
        """
        """
        self.layer_rowids = []
        if self.args.layer_rowid_fk != None:
            self.layer_rowids.append(self.args.layer_rowid_fk)
        elif self.args.layers_sql_rowid != None:
            lq = algaeTblCoreStandardQuery()
            lq.read_row_from_database_with_rowid(self.db, self.args.layers_sql_rowid)
            if lq.rowid != None:
                data = self.db.get_all(lq.sql, ())
                if len(data) > 0:
                    for row in data:
                        self.layer_rowids.append(row[0])
                else:
                    algaeApp.error_message('Standard Query ' + lq.name + ' returned no layer rowids')
            else:
                algaeApp.error_message('Problem reading a layer set Standard Query for rowid ' + str(self.args.layers_sql_rowid))
        else:
            self.layer_rowids = self.mask_layer.get_layers_for_project(self.db, self.args.project_rowid_fk, self.args.resolution_rowid_fk)
        if self.layer_rowids != None and len(self.layer_rowids) > 0:
            print('%r layers.' % len(self.layer_rowids))
            if self.args.max_to_run != None:
                self.layer_rowids = self.layer_rowids[:self.args.max_to_run]
                print('Running with %r layer(s).' % len(self.layer_rowids))
                            
    def load_place_rowids(self):
    #------------------------------------------------------------------------------
        """
        """
        place = slatePlace()
        ok = True
        #
        # ----- read resolution
        #
        self.resolution.read_row_from_database_with_rowid(self.db, self.args.resolution_rowid_fk)
        if self.resolution.folder != None and len(self.resolution.folder) > 0:
            print('Running at a resolution of ' + self.resolution.name + '.')
        else:
            algaeApp.error_message('Resolution not setup.')
            return
        #
        # ----- setup sql to read single item or multiple
        #
        sql = "SELECT rowid FROM " + place.table_name + " ";
        parms = {}
        if self.args.place_rowid_fk != None:
            #
            # ----- signature for a single place
            #
            sql += "WHERE rowid = %(place_rowid_fk)s"
            parms = {'place_rowid_fk': self.args.place_rowid_fk}
        elif self.args.where != None:
            #
            # ----- run with a where clause
            #       project_rowid_fk is required
            #
            sql += "WHERE project_rowid_fk = %(project_rowid_fk)s AND "
            sql += self.args.where
            sql += " ORDER BY name ASC"
            parms = {'project_rowid_fk': self.args.project_rowid_fk}
        elif self.args.places_sql_rowid != None:
            #
            # ----- set of places
            #
            ps = algaeTblCoreStandardQuery()
            ps.read_row_from_database_with_rowid(self.db, self.args.places_sql_rowid)
            if ps.rowid != None:
                sql += "WHERE rowid IN (SELECT rowid FROM (" + ps.sql + ") sqps)"
            else:
                algaeApp.error_message('Problem reading standard SQL for rowid ' + str(self.args.places_sql_rowid))
        elif self.args.project_rowid_fk != None:
            #
            # ----- run everything for a project
            #
            sql += "WHERE project_rowid_fk = %(project_rowid_fk)s ORDER BY name ASC"
            parms = {'project_rowid_fk': self.args.project_rowid_fk}
        else:
            algaeApp.error_message('Run criteria not specified.')
            ok = False
        #
        # ----- loop through one or multiple items
        #
        if ok:
            if self.args.max_to_run != None:
                sql += ' LIMIT ' + str(self.args.max_to_run)
            data = self.db.get_all(sql, parms)
            if data != None:
                print('%r place(s) to process.' % len(data))
                self.place_rowids = []
                for row in data:
                    self.place_rowids.append(int(row[0]))
#                 num_finished = 0
#                 for row in data:
#                     self.create(int(row[0]))
#                     num_finished += 1
#                     pct_finished = float(num_finished) / float(len(data)) * 100.0
#                     if self.core_process != None:
#                         self.core_process.update_progress(self.db, pct_finished)
#                         if pct_finished == 100.0:
#                             msg = 'Finished creating signatures for ' + str(len(data)) + ' place(s).'
#                             self.core_process.update_message(self.db, msg)

    def run_by_places(self):
    #------------------------------------------------------------------------------
        """
        """
        num_finished = 0
        for p in self.places_with_cell_coords:
            self.model_layer.data = None
            self.num_model_layers = 0
            place = slatePlace()
            place.read_row_from_database_with_rowid(self.db, p['rowid'])
            if place.rowid != None:
                print('Processing ' + place.name + '.')
                for rowid in self.layer_rowids:
                    l = slateLayer()
                    l.read_row_from_database_with_rowid(self.db, rowid)
                    if l.rowid != None:
                        l.read_data(True) # metadata only
                        if l.ok_to_use(self.study_area, self.mask_layer):
                            l.read_data() # all data
                            self.create_signature(l, p, place)
                #
                #
                #
                if self.args.build_model and self.model_layer.data.any():
                    print('DEBUG: Writing model with ' + str(self.num_model_layers) + ' layer(s).')
                    dir = place.get_directory(self.resolution.folder)
                    print('DEBUG: Output directory = ' + dir)
                    f = self.get_model_filename(place)
                    
                    output_file = os.path.join(dir, f)
                    print(output_file)
                    
                    self.model_layer.data = np.round(self.model_layer.data / self.num_model_layers, 4)
                    self.model_layer.write_raster(output_file, 6, slateApp.NODATA_FLOAT32)
                    
                    place.signature_model_basename = self.get_model_filename(place, False)
                    place.update(self.db)
            #
            #
            #
            num_finished += 1
            pct_finished = float(num_finished) / float(len(self.places_with_cell_coords)) * 100.0
            if self.core_process != None:
                self.core_process.update_progress(self.db, pct_finished)
                if pct_finished == 100.0:
                    msg = 'Finished creating signatures by place for ' + str(len(self.places_with_cell_coords)) + ' place(s).'
                    self.core_process.update_message(self.db, msg)
                            
    def run_by_layers(self):
    #------------------------------------------------------------------------------
        """
        """
        num_finished = 0
        for rowid in self.layer_rowids:
            l = slateLayer()
            l.read_row_from_database_with_rowid(self.db, rowid)
            if l.rowid != None:
                print('Processing ' + l.geoprocess.name)
                l.read_data(True) # metadata only
                if l.ok_to_use(self.study_area, self.mask_layer):
                    l.read_data() # all data
                    for p in self.places_with_cell_coords:
                        print('Creating signature for ' + p['name'] + '.')
                        self.create_signature(l, p, None)
            num_finished += 1
            pct_finished = float(num_finished) / float(len(self.layer_rowids)) * 100.0
            if self.core_process != None:
                self.core_process.update_progress(self.db, pct_finished)
                if pct_finished == 100.0:
                    msg = 'Finished creating signatures by layer for ' + str(len(self.layer_rowids)) + ' layer(s).'
                    self.core_process.update_message(self.db, msg)
        
    def run(self):
    #------------------------------------------------------------------------------
        """
        """
        #
        # ----- connect to the core process log
        #
        if self.args.process_rowid_fk != None:
            self.core_process = algaeTblCoreProcess()
            self.core_process.read_row_from_database_with_rowid(self.db, self.args.process_rowid_fk)
            if self.core_process.rowid != None and self.core_process.rowid > 0:
                if self.debug: print('Process logging with command ' + self.core_process.command)
            else:
                self.core_process = None  # remove instance so it's not used
        #
        #
        #
        self.load_prerequisites()
        self.load_place_rowids()
        self.load_layer_rowids()
        self.calc_place_cell_coords()
        #
        #
        #
        if self.args.build_model:
            self.run_by_places()
        else:
            self.run_by_layers()
        
        
        