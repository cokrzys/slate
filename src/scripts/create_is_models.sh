#!/bin/bash
#
#  slate | Create Individual Signatures Model for a set of places.
#
#  @author    Brian Krzys (brian.krzys@rtspatial.com)
#  @copyright (c) 2026 RTSpatial Ltd.
#  @license   SPDX-License-Identifier: MIT
#  @link      https://github.com/cokrzys/slate
#

#
# ----- JSON parameters file
#
PARMS=$1

#
# ----- setup common environment variables
#       note . $SETVARS makes them accessible to this environment
#
SETVARS=$(jq -r '.scriptsFolder' $PARMS)'set_common_vars.sh'
. $SETVARS $PARMS

#
# ----- variables unique to this script
#
# TODO

#
# ----- show header
#
"$SLATE_SCRIPTS_FOLDER"header.sh 'Creating Individual Signatures Model'

#
# ----- 
#
"$SLATE_PYTHON_APPS_FOLDER"createsignatures.py \
--resolution_rowid_fk $(jq -r '.resolutionRowid' $PARMS) \
--places_sql_rowid $(jq -r '.places_rowid_fk' $PARMS) \
--process_rowid_fk $(jq -r '.processRowid' $PARMS) \
--project_rowid_fk $(jq -r '.projectRowid' $PARMS) \
-bm

#
# ----- show environment
#
"$SLATE_SCRIPTS_FOLDER"show_environment.sh $PARMS


 
