<?php

include_once('IniFile.php');

class DbPaging
{
    public function __construct()
    {
    }

    function __destruct()
    {
    }

    public function getData($sql, $page)
    {
        $ins = IniFile::getInstance();
        $ins->init();
        $pageRow = $ins->getValue('pageinfo', 'PAGECOUNT');

        $startPos = $pageRow * ($page - 1);
        $getCnt = $pageRow;

        return $sql . " LIMIT " . $startPos . "," . $getCnt;
    }
}
?>
