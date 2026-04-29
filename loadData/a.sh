IFS="|"
cat a1..  | while read w1 w2 w3;do
#echo "$w1 | $w2"
echo 'update WHSEQTY set primary_bin ="'$w1'" where ms_company = 1 and ms_shadow ='$w2';'
if [ "$w1" != "$w3" ]
then
echo 'update WHSELOC set whs_location ="'$w3'" where whs_location ="'$w1'";'
fi
done


