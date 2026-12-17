"""

 Slate | Class and sp.class support.
 
 A layer is a reference to a raster and associated metadata.

 @author    Brian Krzys (brian.krzys@rtspatial.com)
 @copyright (c) 2026 RTSpatial Ltd.
 @license   SPDX-License-Identifier: MIT
 @link      https://github.com/cokrzys/slate

"""

import sys

from algaedb import algaeDB
from algaetblbase import algaeTblBase

from slateworker import slateWorker

class slateCompositeISModel(slateWorker):

    def __init__(self, db, args):
    #------------------------------------------------------------------------------
        """
        Constructor.
        """
        super().__init__(db, args)
        
    def run(self):
    #------------------------------------------------------------------------------
        """
        Build the model.
        """
        if self.load_prerequisites():
            print('TODO: Keep going.')
        
    
    
    
    