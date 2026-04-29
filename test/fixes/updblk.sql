update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 521300
and whs_location = "B 15 K 4"
;
delete from WHSELOC  
where whs_shadow = 521300
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "B 15 K 4"
where paud_shadow = 521300 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 2
where whs_shadow = 808150
and whs_location = "BIN 91 I"
;
delete from WHSELOC  
where whs_shadow = 808150
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "BIN 91 I"
where paud_shadow = 808150 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 808156
and whs_location = "BIN 8M"
;
delete from WHSELOC  
where whs_shadow = 808156
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "BIN 8M"
where paud_shadow = 808156 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 809657
and whs_location = "BIN 262 A"
;
delete from WHSELOC  
where whs_shadow = 809657
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "BIN 262 A"
where paud_shadow = 809657 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 849754
and whs_location = "T I 7"
;
delete from WHSELOC  
where whs_shadow = 849754
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "T I 7"
where paud_shadow = 849754 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 849994
and whs_location = "T H 61"
;
delete from WHSELOC  
where whs_shadow = 849994
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "T H 61"
where paud_shadow = 849994 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 850304
and whs_location = "T J 26"
;
delete from WHSELOC  
where whs_shadow = 850304
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "T J 26"
where paud_shadow = 850304 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 850331
and whs_location = "T J 27"
;
delete from WHSELOC  
where whs_shadow = 850331
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "T J 27"
where paud_shadow = 850331 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 851168
and whs_location = "RCK B6-9"
;
delete from WHSELOC  
where whs_shadow = 851168
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "RCK B6-9"
where paud_shadow = 851168 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 851287
and whs_location = "RCK TOP 8"
;
delete from WHSELOC  
where whs_shadow = 851287
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "RCK TOP 8"
where paud_shadow = 851287 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 2
where whs_shadow = 852176
and whs_location = "S L 108"
;
delete from WHSELOC  
where whs_shadow = 852176
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "S L 108"
where paud_shadow = 852176 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 853179
and whs_location = "N D 34"
;
delete from WHSELOC  
where whs_shadow = 853179
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "N D 34"
where paud_shadow = 853179 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 853278
and whs_location = "M I 67"
;
delete from WHSELOC  
where whs_shadow = 853278
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "M I 67"
where paud_shadow = 853278 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 854000
and whs_location = "HOSE 10-4"
;
delete from WHSELOC  
where whs_shadow = 854000
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "HOSE 10-4"
where paud_shadow = 854000 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 4
where whs_shadow = 854277
and whs_location = "E F 22"
;
delete from WHSELOC  
where whs_shadow = 854277
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "E F 22"
where paud_shadow = 854277 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 4
where whs_shadow = 854326
and whs_location = "P I 25"
;
delete from WHSELOC  
where whs_shadow = 854326
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "P I 25"
where paud_shadow = 854326 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 2
where whs_shadow = 857385
and whs_location = "T C 36"
;
delete from WHSELOC  
where whs_shadow = 857385
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "T C 36"
where paud_shadow = 857385 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 857388
and whs_location = "G J 28"
;
delete from WHSELOC  
where whs_shadow = 857388
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "G J 28"
where paud_shadow = 857388 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 2
where whs_shadow = 1209617
and whs_location = "A 19 E 1"
;
delete from WHSELOC  
where whs_shadow = 1209617
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "A 19 E 1"
where paud_shadow = 1209617 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 2
where whs_shadow = 1274289
and whs_location = "H 10 D 3"
;
delete from WHSELOC  
where whs_shadow = 1274289
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "H 10 D 3"
where paud_shadow = 1274289 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1287815
and whs_location = "H 09 D 1"
;
delete from WHSELOC  
where whs_shadow = 1287815
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "H 09 D 1"
where paud_shadow = 1287815 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1337981
and whs_location = "G 18 D 4"
;
delete from WHSELOC  
where whs_shadow = 1337981
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "G 18 D 4"
where paud_shadow = 1337981 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 3
where whs_shadow = 1514770
and whs_location = "G 03 E 3"
;
delete from WHSELOC  
where whs_shadow = 1514770
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "G 03 E 3"
where paud_shadow = 1514770 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 3
where whs_shadow = 1514794
and whs_location = "B 17 E 4"
;
delete from WHSELOC  
where whs_shadow = 1514794
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "B 17 E 4"
where paud_shadow = 1514794 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1514833
and whs_location = "BIN 236 D"
;
delete from WHSELOC  
where whs_shadow = 1514833
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "BIN 236 D"
where paud_shadow = 1514833 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 7
where whs_shadow = 1738112
and whs_location = "B 18 G 2"
;
delete from WHSELOC  
where whs_shadow = 1738112
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "B 18 G 2"
where paud_shadow = 1738112 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1838804
and whs_location = "B F 41"
;
delete from WHSELOC  
where whs_shadow = 1838804
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "B F 41"
where paud_shadow = 1838804 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1839032
and whs_location = "B F 22"
;
delete from WHSELOC  
where whs_shadow = 1839032
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "B F 22"
where paud_shadow = 1839032 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1839217
and whs_location = "B F 32"
;
delete from WHSELOC  
where whs_shadow = 1839217
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "B F 32"
where paud_shadow = 1839217 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 2
where whs_shadow = 1839667
and whs_location = "G K 72"
;
delete from WHSELOC  
where whs_shadow = 1839667
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "G K 72"
where paud_shadow = 1839667 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1842635
and whs_location = "I H E 15"
;
delete from WHSELOC  
where whs_shadow = 1842635
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "I H E 15"
where paud_shadow = 1842635 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1842684
and whs_location = "II G H 14"
;
delete from WHSELOC  
where whs_shadow = 1842684
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "II G H 14"
where paud_shadow = 1842684 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1842729
and whs_location = "I H H 13"
;
delete from WHSELOC  
where whs_shadow = 1842729
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "I H H 13"
where paud_shadow = 1842729 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1842753
and whs_location = "II I G 3"
;
delete from WHSELOC  
where whs_shadow = 1842753
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "II I G 3"
where paud_shadow = 1842753 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1842756
and whs_location = "I F D 10"
;
delete from WHSELOC  
where whs_shadow = 1842756
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "I F D 10"
where paud_shadow = 1842756 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 2
where whs_shadow = 1842757
and whs_location = "I H D 7"
;
delete from WHSELOC  
where whs_shadow = 1842757
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "I H D 7"
where paud_shadow = 1842757 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1842786
and whs_location = "II G G 16"
;
delete from WHSELOC  
where whs_shadow = 1842786
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "II G G 16"
where paud_shadow = 1842786 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1842808
and whs_location = "H K 65"
;
delete from WHSELOC  
where whs_shadow = 1842808
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "H K 65"
where paud_shadow = 1842808 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 2
where whs_shadow = 1842822
and whs_location = "F I 55"
;
delete from WHSELOC  
where whs_shadow = 1842822
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "F I 55"
where paud_shadow = 1842822 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1842824
and whs_location = "II G G 1"
;
delete from WHSELOC  
where whs_shadow = 1842824
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "II G G 1"
where paud_shadow = 1842824 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 2
where whs_shadow = 1842833
and whs_location = "II D H 15"
;
delete from WHSELOC  
where whs_shadow = 1842833
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "II D H 15"
where paud_shadow = 1842833 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1842836
and whs_location = "I H H 16"
;
delete from WHSELOC  
where whs_shadow = 1842836
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "I H H 16"
where paud_shadow = 1842836 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1842885
and whs_location = "H K 51"
;
delete from WHSELOC  
where whs_shadow = 1842885
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "H K 51"
where paud_shadow = 1842885 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1842905
and whs_location = "II D G 6"
;
delete from WHSELOC  
where whs_shadow = 1842905
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "II D G 6"
where paud_shadow = 1842905 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1842922
and whs_location = "B F 34"
;
delete from WHSELOC  
where whs_shadow = 1842922
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "B F 34"
where paud_shadow = 1842922 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1842923
and whs_location = "F I 67"
;
delete from WHSELOC  
where whs_shadow = 1842923
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "F I 67"
where paud_shadow = 1842923 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1842939
and whs_location = "F I 75"
;
delete from WHSELOC  
where whs_shadow = 1842939
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "F I 75"
where paud_shadow = 1842939 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1842983
and whs_location = "II G H 13"
;
delete from WHSELOC  
where whs_shadow = 1842983
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "II G H 13"
where paud_shadow = 1842983 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1842989
and whs_location = "I F D 9"
;
delete from WHSELOC  
where whs_shadow = 1842989
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "I F D 9"
where paud_shadow = 1842989 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1843023
and whs_location = "F I 74"
;
delete from WHSELOC  
where whs_shadow = 1843023
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "F I 74"
where paud_shadow = 1843023 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 2
where whs_shadow = 1843105
and whs_location = "I F D 4"
;
delete from WHSELOC  
where whs_shadow = 1843105
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "I F D 4"
where paud_shadow = 1843105 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1843150
and whs_location = "II G F 17"
;
delete from WHSELOC  
where whs_shadow = 1843150
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "II G F 17"
where paud_shadow = 1843150 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1843183
and whs_location = "I H D 2"
;
delete from WHSELOC  
where whs_shadow = 1843183
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "I H D 2"
where paud_shadow = 1843183 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1843185
and whs_location = "II G H 17"
;
delete from WHSELOC  
where whs_shadow = 1843185
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "II G H 17"
where paud_shadow = 1843185 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 2
where whs_shadow = 1843444
and whs_location = "NONE"
;
delete from WHSELOC  
where whs_shadow = 1843444
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "NONE"
where paud_shadow = 1843444 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1843472
and whs_location = "H K 59"
;
delete from WHSELOC  
where whs_shadow = 1843472
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "H K 59"
where paud_shadow = 1843472 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1844098
and whs_location = "H K 16"
;
delete from WHSELOC  
where whs_shadow = 1844098
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "H K 16"
where paud_shadow = 1844098 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1844201
and whs_location = "II C F 17"
;
delete from WHSELOC  
where whs_shadow = 1844201
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "II C F 17"
where paud_shadow = 1844201 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1844249
and whs_location = "I H G 10"
;
delete from WHSELOC  
where whs_shadow = 1844249
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "I H G 10"
where paud_shadow = 1844249 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1844253
and whs_location = "F I 9"
;
delete from WHSELOC  
where whs_shadow = 1844253
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "F I 9"
where paud_shadow = 1844253 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1844316
and whs_location = "F I 10"
;
delete from WHSELOC  
where whs_shadow = 1844316
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "F I 10"
where paud_shadow = 1844316 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 1
where whs_shadow = 1979975
and whs_location = "E 08 E 2"
;
delete from WHSELOC  
where whs_shadow = 1979975
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "E 08 E 2"
where paud_shadow = 1979975 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 2
where whs_shadow = 2092791
and whs_location = "BIN 204"
;
delete from WHSELOC  
where whs_shadow = 2092791
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "BIN 204"
where paud_shadow = 2092791 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 2
where whs_shadow = 2182259
and whs_location = "Bin 4"
;
delete from WHSELOC  
where whs_shadow = 2182259
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "Bin 4"
where paud_shadow = 2182259 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 2
where whs_shadow = 2186660
and whs_location = "D 09 I 2"
;
delete from WHSELOC  
where whs_shadow = 2186660
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "D 09 I 2"
where paud_shadow = 2186660 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 3
where whs_shadow = 2194318
and whs_location = "B 4"
;
delete from WHSELOC  
where whs_shadow = 2194318
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "B 4"
where paud_shadow = 2194318 and paud_tloc = ""
and paud_type = "PUT"
;
update WHSELOC set whs_qty = whs_qty + 3
where whs_shadow = 2195797
and whs_location = "G L 43"
;
delete from WHSELOC  
where whs_shadow = 2195797
and whs_location = ""
;
update PARTHIST 
set paud_tloc = "G L 43"
where paud_shadow = 2195797 and paud_tloc = ""
and paud_type = "PUT"
;
