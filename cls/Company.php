<?php

include_once('DbAccessor.php');

class Company
{
    private static $instance = null;
    private static $result = null;

    private function __construct()
    {
    }

    public static function getInstance()
    {
        if (is_null(self::$instance)) {
            self::$instance = new self;
        }

        return self::$instance;
    }


    function __destruct()
    {
        
    }

    public static function init()
    {
        if (is_null(self::$result))
        {
            self::$result = self::getCompnay();
        }
    }

    public static function getCompnayList()
    {
        return  self::$result;
    }

    public static function setCompnayList()
    {
        return  self::$result = getCompnay();
    }

    private static function getCompnay()
    {
        $retResult = array();

        try { 
            $dba = new DbAccessor();
            $dba->initialize();

            $result = $dba->getData('SELECT *
                                     FROM M_COMPANY
                                     ORDER BY COMPANY_CD'
                                   );

            while ($data = $dba->getFetchArray($result))
            {
                array_push($retResult, $data);
            }
            $dba->close();
            return $retResult;
        }
        catch (Exception $e)
        {
            $dba->close();
            return $retResult;
        }
    }
}
?>
