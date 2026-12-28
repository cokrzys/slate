#!/bin/bash
#
#  slate | Grid data from PostGIS.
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
DEST_FILENAME=$(jq -r '.layerFilename' $PARMS)
DEST=$WORKING_FOLDER$DEST_FILENAME
DEST_BASE=`basename $DEST .tiff`DEST_FILENAME=$(jq -r '.layerFilename' $PARMS)
DEST=$WORKING_FOLDER$DEST_FILENAME
DEST_BASE=`basename $DEST .tiff`

#
# ----- show header
#
"$SLATE_SCRIPTS_FOLDER"header.sh 'Grid PostGIS Data'
echo "Output filename = "$DEST
echo "Output base = "$DEST_BASE
echo "SQL Query = "$(jq '.sql' $PARMS)

#
# ----- necessary to remove the extra set of double quotes
#       see set_common_vars.sh for more information
#
SQL=$(jq '.sql' $PARMS)
SQL=`sed -e 's/^"//' -e 's/"$//' <<<"$SQL"`

XMIN_BUFFERED=$(echo "$XMIN - $BUFFER" | bc)
XMAX_BUFFERED=$(echo "$XMAX + $BUFFER" | bc)
YMIN_BUFFERED=$(echo "$YMIN - $BUFFER" | bc)
YMAX_BUFFERED=$(echo "$YMAX + $BUFFER" | bc)
echo $XMIN_BUFFERED', '$XMAX_BUFFERED
echo $YMIN_BUFFERED', '$YMAX_BUFFERED

#
# ----- grid
#
gdal_grid \
  -ot $(jq -r '.outputDataType' $PARMS) \
  -of GTiff \
  -a_srs 'EPSG:'$SRID \
  -tr $RESOLUTION $RESOLUTION \
  -txe $XMIN_BUFFERED $XMAX_BUFFERED \
  -tye $YMIN_BUFFERED $YMAX_BUFFERED \
  PG:'host=localhost user=postgres dbname=slate' \
  -sql "$SQL" \
  -zfield 'val' \
  -a $(jq -r '.algorithim' $PARMS):nodata=$(jq -r '.outputNoDataValue' $PARMS) \
  $WORKING_FOLDER"_t1.tiff"

#
# ----- show environment
#
"$SLATE_SCRIPTS_FOLDER"show_environment.sh $PARMS


 
