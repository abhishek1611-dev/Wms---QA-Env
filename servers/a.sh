cat a. | while read srv action;do

echo 'insert ignore into DATA_SERVERS (actionName,serverName) values ("'$action'","'$srv'");'

done
