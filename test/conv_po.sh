PATH=$PATH:/usr1/client
export PATH

IFS="|"
xdoc=""
f=0
output="conv/un.txt"
cat /tmp/po.txt | while read doc vend ptype pdate line_num p_l part_num qty;do
if [ "$doc" != "$xdoc" ]
then
 xdoc=$doc
 f=`expr $f + 1`
 output="conv/Iic$f.txt"
 echo "processing $doc to $output"
 hdr="POH!1!$doc!$ptype!$vend!$pdate!0!0!$pdate! !$pdate!0!0! ! ! ! ! " 
 echo $hdr >$output
 
fi
 dtl="POD!$doc!$line_num!$pl!$part_num! !EA!$qty!0.00!0.00! !EA!1!0! ! ! ! ! "
 echo $dtl >> $output

done
unset IFS

cd conv
for i in *;do
 mv $i x$i
 echo $i
 sed -e"s/!/|/g" x$i | sqeeze - > $i
 rm x$i
done


