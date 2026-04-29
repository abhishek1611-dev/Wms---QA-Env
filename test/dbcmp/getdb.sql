SELECT table_name,COLUMN_NAME, DATA_TYPE, IFNULL(CHARACTER_MAXIMUM_LENGTH ,"")
FROM information_schema.columns
WHERE table_schema = 'wms'
-- AND table_name = '<TABLE NAME>'
-- AND COLUMN_NAME = '<COLOMN NAME>'

;

