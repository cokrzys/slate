"""

 Slate | Relationship between a point set and a layer.
 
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

import numpy as np

from algaecore import algaeCore
from algaeapp import algaeApp
from algaedb import algaeDB
from algaetblbase import algaeTblBase
from algaetblfield import algaeTblField
from algaetblcorestandardquery import algaeTblCoreStandardQuery


from slateapp import slateApp
from slatelayer import slateLayer

class slateRelationship(algaeTblBase):
    
    MIN = 'min'
    MAX = 'max'
    CELLS = 'cells'
    SIGNATURES = 'signatures'
    QUANTITY = 'quantity'
    
    CONTRAST = 'Contrast'
    PCT_RATIO = 'Pct Ratio'
    
    
    def __init__(self):
    #------------------------------------------------------------------------------
        """
        Constructor.
        """
        super().__init__()
        self.table_name = 'sp.relationship'
        self.bin_data = []
        self.total_cells = 0
        self.total_signatures = 0
        self.total_quantity = 0
        self.standard_query = algaeTblCoreStandardQuery()
        self.layer = slateLayer()
        self.field = algaeTblField()
        self.debug = False
        
    def write_bin_data(self, db):
    #------------------------------------------------------------------------------
        """
        """
        sql = u"""UPDATE {table} SET bin_data = %(bin_data)s
                    WHERE rowid = %(rowid)s""".format(table=self.table_name)
        
        #
        # self.bin_data is a list of dicts
        # this converts it to a list of lists which is needed to write to PostgreSQL
        # https://www.geeksforgeeks.org/python/python-convert-list-of-dictionaries-to-list-of-lists/
        #
        bin_data_list = [[value for value in d.values()] for d in self.bin_data]
                    
        if not db.execute_query(sql, {'bin_data': bin_data_list, 'rowid': self.rowid}):
            algaeApp.error_message('Unable to update histogram for layer rowid ' + str(self.rowid) + '.')
            return False
        return True
        
    def add_histogram(self, histogram):
    #------------------------------------------------------------------------------
        """
        bin, num, cumulative_num, total_num, bin_min, bin_max, pct, cumulative_pct
        """
        if len(histogram) > 0:
            self.total_cells = 0
            for row in histogram:
                self.total_cells += row[1]
                bin = dict()
                bin[slateRelationship.MIN] = row[4]
                bin[slateRelationship.MAX] = row[5]
                bin[slateRelationship.CELLS] = row[1]
                bin[slateRelationship.SIGNATURES] = 0
                bin[slateRelationship.QUANTITY] = 0
                if len(self.bin_data) == 0 or bin[slateRelationship.MIN] >= self.bin_data[-1][slateRelationship.MAX]:
                    self.bin_data.append(bin)
                else:
                    algaeApp.error_message('Bin min not >= last bin max.')
            if self.debug: print('%r items added to relationship.bin_data.' % len(self.bin_data))
        else:
            algaeApp.error_message('No data for source histogram in add_histogram().')
            
    def add_data_to_bin(self, sig, data = None):
    #------------------------------------------------------------------------------
        """
        """
        self.total_signatures += 1
        if data != None: self.total_quantity += data
        #
        #
        #
        for index, bin in enumerate(self.bin_data):
            if (sig >= bin[slateRelationship.MIN] and sig < bin[slateRelationship.MAX]) or \
                (index == len(self.bin_data) - 1 and sig >= bin[slateRelationship.MIN] and sig <= bin[slateRelationship.MAX]):
                bin[slateRelationship.SIGNATURES] += 1     
                if data != None:
                    bin[slateRelationship.QUANTITY] += data
                #
                #
                #
                if self.debug: 
                    print('Bin num_signatures is %r.' % bin[slateRelationship.SIGNATURES])
                    print('Bin quantity_sum is %r.' % bin[slateRelationship.QUANTITY])
                break
        # TODO: Message if not binned
            
    def obsolete_calc_cumulative_relationship(self, relationship_type, statistic, reverse = False):
    #------------------------------------------------------------------------------
        """
        OBSOLETE DO NOT MODIFY.
        """
        num_bins = len(self.bin_data)
        cumulative_amount = 0
        cumulative_cell_count = 0
        max_stat = None
        max_index = None
        max_amount_pct = None
        max_cells_pct = None
        
        r = range(0, num_bins)
        if reverse: r = range(num_bins - 1, -1, -1)
        
        for i in r:
            cumulative_amount += self.bin_data[i][relationship_type]
            cumulative_cell_count += self.bin_data[i][slateRelationship.CELLS]
            #
            #
            #
            if relationship_type == slateRelationship.SIGNATURES:
                amount_pct = cumulative_amount / self.total_signatures * 100
            else:
                amount_pct = cumulative_amount / self.total_quantity * 100
            cells_pct = cumulative_cell_count / self.total_cells * 100
            #
            #
            #
            if statistic == slateRelationship.CONTRAST:
                stat = amount_pct - cells_pct
            elif statistic == slateRelationship.PCT_RATIO:
                stat = amount_pct / cells_pct
            #
            #
            #
            if self.debug:
              print('Index %r cum amt %r cum cells %r amt pct %r cells %r stat %r' % 
                    (i, cumulative_amount, cumulative_cell_count, amount_pct, cells_pct, stat))
            #
            #
            #
            if max_stat == None or stat > max_stat:
                max_stat = stat
                max_index = i
                max_amount_pct = amount_pct
                max_cells_pct = cells_pct
                if self.debug: 'Max stat updated.'
                
        if max_stat != None:
            print('---')
            print('Relationship type ' + relationship_type)
            print(statistic + ' = ' + str(max_stat))
            print('Reverse %r' % reverse)
            print('Bin min %r max %r' % 
                  (self.bin_data[max_index][slateRelationship.MIN], self.bin_data[max_index][slateRelationship.MAX]))
            #
            #
            #
            
        
        
        
        
        