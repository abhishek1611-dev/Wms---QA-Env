IFS="|"
cat c1. | while read bin aisle sec;do
#head c. | while read bin aisle sec;do


echo 'update WHSEBINS set wb_zone=" ", wb_aisle = "'$aisle'", wb_section="'$sec'"'
echo 'where wb_company = 1 and wb_location = "'$bin'";'

#echo "$bin a=$aisle, s=$sec."

done

