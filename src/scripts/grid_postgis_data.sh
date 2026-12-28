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
DEST_BASE=`basename $DEST .tiff`
DEST_COLORED=$WORKING_FOLDER$DEST_BASE"_colored.png"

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

#
# ----- setup buffered extents for initial grid
#       helps eliminate edge effects if the data extends out far enough
#
XMIN_BUFFERED=$(echo "$XMIN - $BUFFER" | bc)
XMAX_BUFFERED=$(echo "$XMAX + $BUFFER" | bc)
YMIN_BUFFERED=$(echo "$YMIN - $BUFFER" | bc)
YMAX_BUFFERED=$(echo "$YMAX + $BUFFER" | bc)

echo 'Buffered extents for initial grid:'
echo 'xmin-xmax '$XMIN_BUFFERED' - '$XMAX_BUFFERED
echo 'ymin-ymax '$YMIN_BUFFERED' - '$YMAX_BUFFERED

#
# ----- main grid with gdal_calc
#
echo -e "\nCalculating main grid."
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
# ----- warp to final extents
# 
echo -e "\nWarping to final extents."
gdalwarp \
  -t_srs 'EPSG:'$SRID \
  -te $XMIN $YMIN $XMAX $YMAX \
  -tr $RESOLUTION $RESOLUTION \
  -ot $(jq -r '.outputDataType' $PARMS) \
  -dstnodata $OUTPUT_NODATA \
  -overwrite \
  -r $(jq -r '.resampling_method' $PARMS) \
  $WORKING_FOLDER"_t1.tiff" \
  $WORKING_FOLDER"_t2.tiff"
  
#
# ----- apply study area mask
#
echo -e "\nApplying study area mask."
"$SLATE_PYTHON_APPS_FOLDER"mask.py \
  $(jq -r '.maskFilename' $PARMS) \
  $WORKING_FOLDER"_t2.tiff" \
  "$DEST" \
  -mv $NODATA_BYTE \
  -ov $OUTPUT_NODATA \
  -nodata $OUTPUT_NODATA
  
#
# ----- stats, color breaks, write stats to layer in database
#
echo -e "\nInitial stats and color breaks."
"$SLATE_PYTHON_APPS_FOLDER"rasterstats.py \
  -ccb \
  --cutoff_units Percentile \
  --lower_cutoff 10 \
  --upper_cutoff 90 \
  -t \
  -lrowid $(jq -r '.layerRowid' $PARMS) \
  -ws

#
# ----- build and save histogram
#
echo -e "\nBuilding histogram for raster values."
"$SLATE_PYTHON_APPS_FOLDER"proximitystats.py \
--layer_rowid_fk $(jq -r '.layerRowid' $PARMS)

#
# ----- colored version
#
echo -e "\nMaking colored version."
gdaldem color-relief \
  -alpha \
  "$DEST" \
  $WORKING_FOLDER"color_breaks.txt" \
  "$DEST_COLORED"
  
#
# ----- thumbnails
#
echo -e "\nMaking thumbnails."
if [ -f "$DEST" ]; then
  "$SLATE_SCRIPTS_FOLDER"make_thumbnails.sh $PARMS "$DEST" "$DEST_COLORED"
fi

#
# ----- delete temporary files
#
"$SLATE_SCRIPTS_FOLDER"delete_temporary_files.sh $WORKING_FOLDER

#
# ----- update layer calc end timestamp
#
"$SLATE_PYTHON_APPS_FOLDER"updatelayerfiledates.py \
  --layer_rowid_fk $(jq -r '.layerRowid' $PARMS) \
  --column end

#
# ----- show environment
#
"$SLATE_SCRIPTS_FOLDER"show_environment.sh $PARMS


 
