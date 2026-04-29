
# Set PATH environment variable
PATH="/usr/lib/git-core:/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin"
export PATH

# Define script variables
homedir="wms/daemons"
cd /var/www/$homedir

wmsDir=`php getVars.php 1`
Top=`php getVars.php 2`
sleeptime=`php getVars.php 4`

# Define directories and log files
tmpDir="/tmp"
logfile="$tmpDir/createInvCount.log"
lockfile="$tmpDir/createInvCount.lck"
stopfile="$tmpDir/AllStop"
xlogfile="$tmpDir/xcreateInvCount.log"
rm -f $xlogfile

# Rotate log file if it exists
if [ -s "$logfile" ]; then
    mv $logfile $xlogfile
fi

echo " WMS Running createInvCount \c" > $logfile
date >> $logfile

phpserver="localhost"
# phpdir="$Top/Inbound"

# Check if the script is already running
if [ ! -f $lockfile ]; then
    rm -f $stopfile
    echo " WMS Running createInvCount \c"
    echo $$ > $lockfile
    ok=1
    while [ $ok -eq 1 ]; do
        # Execute the PHP script via Lynx (headless browser)
        lynx -dump http://$phpserver/$homedir/createInvCount.php >>$logfile 2>&1

        # Remove temporary files
        rm -f /tmp/all*

        # Check for stop file
        if [ -f $stopfile ]; then
            echo "Exiting..."
            rm -f $lockfile $stopfile
            ok=0
            exit
        fi

        # Sleep for configured time (if necessary)
        # sleep $sleeptime
        ok=1
    done
else
    a=`cat $lockfile`
    echo "createInvCount is already running on PID $a"
    exit
fi
